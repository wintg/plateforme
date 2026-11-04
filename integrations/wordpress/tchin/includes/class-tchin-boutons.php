<?php
/**
 * Le bouton de paiement Tchin, pour tout site WordPress (avec ou sans boutique) : un bloc « Paiement Tchin » et le code
 * court [tchin]. Un montant fixe (une cotisation, un billet) ou libre entre deux bornes (un don).
 *
 * La sécurité :
 * - les réglages du bouton (montant, bornes, titre) partent dans la page signés par le serveur (HMAC, clés de
 *   wp-config.php) : changer le montant dans le navigateur rend la signature fausse, rien n'est créé ;
 * - le paiement est créé par le serveur du site chez Tchin (les clés ne quittent jamais le serveur) ;
 * - il n'est noté « reçu » que d'après l'état relu chez Tchin (webhook signé, ou vérification), montant et mode
 *   comparés ; une seule fois (verrou) ;
 * - au plus 20 paiements créés par adresse IP et par 10 minutes.
 * Les paiements sont gardés dans {préfixe}tchin_paiements (menu Tchin › Paiements). Les développeurs reçoivent
 * l'action « tchin_paiement_recu » (la ligne du paiement) pour donner un accès, envoyer un billet, etc.
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Boutons {

	const VERSION_TABLE = 1;
	const PAR_IP        = 20;

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'tchin_paiements';
	}

	public static function installer() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			token varchar(32) NOT NULL,
			montant bigint(20) unsigned NOT NULL,
			titre varchar(120) NOT NULL DEFAULT '',
			page_id bigint(20) unsigned NOT NULL DEFAULT 0,
			statut varchar(20) NOT NULL DEFAULT 'pending',
			mode varchar(5) NOT NULL DEFAULT 'test',
			moyen varchar(40) NOT NULL DEFAULT '',
			cree datetime NOT NULL,
			maj datetime NOT NULL,
			verifie datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY statut (statut,cree)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'tchin_table_paiements', self::VERSION_TABLE, false );
	}

	public static function brancher() {
		if ( is_admin() && (int) get_option( 'tchin_table_paiements' ) < self::VERSION_TABLE ) {
			self::installer();
		}
		add_shortcode( 'tchin', array( __CLASS__, 'code_court' ) );
		add_action( 'init', array( __CLASS__, 'bloc' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'tchin_rattraper', array( __CLASS__, 'rattraper' ) );
	}

	// ------------------------------------------------------------------ le bloc et le code court

	public static function bloc() {
		wp_register_script( 'tchin-bloc', TCHIN_URL . 'assets/js/tchin-bloc.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ), tchin_version( 'assets/js/tchin-bloc.js' ), true );
		register_block_type(
			'tchin/paiement',
			array(
				'api_version'     => 3,
				'editor_script'   => 'tchin-bloc',
				'render_callback' => array( __CLASS__, 'rendre_bloc' ),
				'attributes'      => array(
					'titre'       => array( 'type' => 'string', 'default' => 'Paiement' ),
					'description' => array( 'type' => 'string', 'default' => '' ),
					'montant'     => array( 'type' => 'number', 'default' => 5000 ),
					'libre'       => array( 'type' => 'boolean', 'default' => false ),
					'min'         => array( 'type' => 'number', 'default' => 500 ),
					'max'         => array( 'type' => 'number', 'default' => 500000 ),
					'bouton'      => array( 'type' => 'string', 'default' => '' ),
					'merci'       => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}

	public static function rendre_bloc( $attributs ) {
		return self::rendre( (array) $attributs );
	}

	/** [tchin montant="5000" titre="Cotisation 2026"] ou [tchin libre="oui" min="500" max="100000" titre="Don"] */
	public static function code_court( $atts ) {
		$a = shortcode_atts(
			array( 'titre' => 'Paiement', 'description' => '', 'montant' => 5000, 'libre' => 'non', 'min' => 500, 'max' => 500000, 'bouton' => '', 'merci' => '' ),
			(array) $atts,
			'tchin'
		);
		$a['libre'] = in_array( strtolower( (string) $a['libre'] ), array( 'oui', 'yes', '1', 'true' ), true );
		return self::rendre( $a );
	}

	/** Les réglages d'un bouton, bornés (100 F à 100 000 000 F). */
	private static function config( array $a ) {
		$borne = static function ( $v ) {
			return max( Tchin_Options::MINIMUM, min( Tchin_Options::MAXIMUM, (int) $v ) );
		};
		$c = array(
			't' => mb_substr( sanitize_text_field( (string) ( isset( $a['titre'] ) ? $a['titre'] : '' ) ), 0, 120 ),
			'l' => ! empty( $a['libre'] ) ? 1 : 0,
			'm' => $borne( isset( $a['montant'] ) ? $a['montant'] : 0 ),
			'n' => $borne( isset( $a['min'] ) ? $a['min'] : 0 ),
			'x' => $borne( isset( $a['max'] ) ? $a['max'] : 0 ),
			'p' => (int) get_the_ID(),
		);
		if ( '' === $c['t'] ) {
			$c['t'] = __( 'Paiement', 'tchin' );
		}
		if ( $c['n'] > $c['x'] ) {
			list( $c['n'], $c['x'] ) = array( $c['x'], $c['n'] );
		}
		return $c;
	}

	private static function cle_signature() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|tchin-bouton', true );
	}

	private static function signer( $b64 ) {
		return hash_hmac( 'sha256', $b64, self::cle_signature() );
	}

	public static function rendre( array $a ) {
		$c   = self::config( $a );
		$b64 = rtrim( strtr( base64_encode( wp_json_encode( $c ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		$sig = self::signer( $b64 );
		$pret = Tchin_Options::api()->prete();

		wp_enqueue_style( 'tchin-wc', TCHIN_URL . 'assets/css/tchin.css', array(), tchin_version( 'assets/css/tchin.css' ) );
		if ( $pret ) {
			Tchin_Options::charger_kit();
			wp_enqueue_script( 'tchin-bouton', TCHIN_URL . 'assets/js/tchin-bouton.js', array( 'tchin-pay' ), tchin_version( 'assets/js/tchin-bouton.js' ), true );
			wp_localize_script(
				'tchin-bouton',
				'tchinBoutons',
				array(
					'rest'      => esc_url_raw( rest_url( 'tchin/v1/' ) ),
					'apparence' => (object) Tchin_Options::apparence(),
					'textes'    => array(
						'creation' => __( 'Ouverture du paiement…', 'tchin' ),
						'verifie'  => __( 'Paiement reçu, nous le vérifions…', 'tchin' ),
						'attente'  => __( 'Validez le paiement sur votre téléphone : cette page se met à jour toute seule.', 'tchin' ),
						'ferme'    => __( 'Le paiement n’est pas terminé. Touchez le bouton pour reprendre.', 'tchin' ),
						'montant'  => __( 'Choisissez un montant entre les bornes indiquées.', 'tchin' ),
						'erreur'   => __( 'Le paiement n’a pas pu s’ouvrir. Réessayez dans un instant.', 'tchin' ),
					),
				)
			);
		}
		$bouton = Tchin_Options::couleur_bouton();
		$style  = '--tchin-wc-bouton:' . $bouton . ';--tchin-wc-bouton-texte:' . Tchin_Options::texte_sur( $bouton ) . ';';
		$libelle = '' !== trim( (string) ( isset( $a['bouton'] ) ? $a['bouton'] : '' ) ) ? sanitize_text_field( $a['bouton'] )
			: ( 'aucun' === Tchin_Options::logo() ? __( 'Payer', 'tchin' ) : __( 'Payer avec Tchin', 'tchin' ) );
		$merci = '' !== trim( (string) ( isset( $a['merci'] ) ? $a['merci'] : '' ) ) ? sanitize_text_field( $a['merci'] ) : __( 'Merci ! Votre paiement est bien reçu.', 'tchin' );
		$description = isset( $a['description'] ) ? sanitize_text_field( (string) $a['description'] ) : '';

		ob_start();
		?>
		<div class="tchin-wc-paiement tchin-bouton" style="<?php echo esc_attr( $style ); ?>" data-tchin-bouton data-c="<?php echo esc_attr( $b64 ); ?>" data-s="<?php echo esc_attr( $sig ); ?>" data-merci="<?php echo esc_attr( $merci ); ?>">
			<div class="tchin-wc-paiement__tete">
				<?php if ( 'aucun' !== Tchin_Options::logo() ) : ?>
					<img src="<?php echo esc_url( TCHIN_URL . 'assets/images/tchin.svg' ); ?>" alt="" width="40" height="40">
				<?php endif; ?>
				<div>
					<p class="tchin-wc-paiement__etiquette"><?php echo esc_html( $c['t'] ); ?></p>
					<?php if ( $c['l'] ) : ?>
						<p class="tchin-bouton__libre">
							<input type="number" inputmode="numeric" min="<?php echo esc_attr( $c['n'] ); ?>" max="<?php echo esc_attr( $c['x'] ); ?>" step="1" value="<?php echo esc_attr( max( $c['n'], min( $c['x'], $c['m'] ) ) ); ?>" data-tchin-montant aria-label="<?php esc_attr_e( 'Montant en F CFA', 'tchin' ); ?>">
							<span>F CFA</span>
						</p>
					<?php else : ?>
						<p class="tchin-wc-paiement__montant"><?php echo esc_html( number_format_i18n( $c['m'] ) ); ?> <span>F CFA</span></p>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( '' !== $description ) : ?>
				<p class="tchin-wc-paiement__texte"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
			<?php if ( $c['l'] ) : ?>
				<p class="tchin-bouton__bornes"><?php echo esc_html( sprintf( /* translators: 1: minimum, 2: maximum */ __( 'De %1$s F à %2$s F', 'tchin' ), number_format_i18n( $c['n'] ), number_format_i18n( $c['x'] ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( 'test' === Tchin_Options::mode() ) : ?>
				<p class="tchin-wc-paiement__test"><?php esc_html_e( 'Mode test : aucun argent réel ne sera débité.', 'tchin' ); ?></p>
			<?php endif; ?>
			<?php if ( $pret ) : ?>
				<button type="button" class="button tchin-wc-bouton" data-tchin-payer><?php echo esc_html( $libelle ); ?></button>
				<p class="tchin-wc-paiement__texte" data-tchin-texte aria-live="polite"></p>
			<?php else : ?>
				<p class="tchin-wc-paiement__texte"><?php esc_html_e( 'Le paiement n’est pas encore ouvert sur ce site.', 'tchin' ); ?></p>
			<?php endif; ?>
			<p class="tchin-wc-paiement__definitif"><?php esc_html_e( 'Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.', 'tchin' ); ?></p>
			<div class="tchin-wc-paiement__pied"><?php echo Tchin_Options::pastilles(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- construit et échappé dans pastilles() ?></div>
		</div>
		<?php
		return ob_get_clean();
	}

	// ------------------------------------------------------------------ l'API du site (appelée par la page)

	public static function routes() {
		register_rest_route(
			'tchin/v1',
			'/paiement',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'creer' ),
				'permission_callback' => '__return_true', // public : la signature du bouton et la limite par IP protègent
			)
		);
		register_rest_route(
			'tchin/v1',
			'/paiement/(?P<token>[a-zA-Z0-9]{8,32})',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'etat' ),
				'permission_callback' => '__return_true', // ne rend que l'état d'un paiement dont on a le token
			)
		);
	}

	public static function creer( WP_REST_Request $requete ) {
		$b64 = (string) $requete->get_param( 'c' );
		$sig = (string) $requete->get_param( 's' );
		if ( '' === $b64 || ! preg_match( '/^[a-f0-9]{64}$/', $sig ) || ! hash_equals( self::signer( $b64 ), $sig ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Ce bouton n’est plus valable : rechargez la page.', 'tchin' ) ), 400 );
		}
		$c = json_decode( (string) base64_decode( strtr( $b64, '-_', '+/' ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( ! is_array( $c ) || ! isset( $c['m'], $c['t'], $c['l'], $c['n'], $c['x'] ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Ce bouton n’est plus valable : rechargez la page.', 'tchin' ) ), 400 );
		}
		$montant = (int) $c['m'];
		if ( $c['l'] ) {
			$montant = (int) $requete->get_param( 'montant' );
			if ( $montant < (int) $c['n'] || $montant > (int) $c['x'] ) {
				return new WP_REST_Response( array( 'message' => __( 'Choisissez un montant entre les bornes indiquées.', 'tchin' ) ), 422 );
			}
		}
		if ( $montant < Tchin_Options::MINIMUM || $montant > Tchin_Options::MAXIMUM ) {
			return new WP_REST_Response( array( 'message' => __( 'Avec Tchin, un paiement va de 100 F à 100 000 000 F.', 'tchin' ) ), 422 );
		}
		// Au plus 20 paiements créés par adresse IP et par 10 minutes.
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$cle = 'tchin_bt_' . md5( $ip );
		$n   = (int) get_transient( $cle );
		if ( $n >= self::PAR_IP ) {
			return new WP_REST_Response( array( 'message' => __( 'Trop d’essais d’un coup : patientez quelques minutes.', 'tchin' ) ), 429 );
		}
		set_transient( $cle, $n + 1, 10 * MINUTE_IN_SECONDS );

		$page = (int) $c['p'] > 0 ? get_permalink( (int) $c['p'] ) : home_url( '/' );
		$r    = Tchin_Options::api()->creer_paiement(
			array(
				'amount'       => $montant,
				'description'  => mb_substr( $c['t'] . ' · ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 0, 255 ),
				'callback_url' => Tchin_Options::url_webhook(),
				'return_url'   => $page ? $page : home_url( '/' ),
				'cancel_url'   => $page ? $page : home_url( '/' ),
				'env'          => Tchin_Options::mode(),
			)
		);
		if ( is_wp_error( $r ) ) {
			Tchin_Options::journal( 'Bouton « ' . $c['t'] . ' » : Tchin a refusé le paiement (' . $r->get_error_message() . ').', 'warning' );
			return new WP_REST_Response( array( 'message' => $r->get_error_message() ), 502 );
		}
		$token = isset( $r['token'] ) ? (string) $r['token'] : '';
		if ( ! preg_match( '/^[a-z0-9]{8,32}$/i', $token ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Tchin n’a pas rendu de paiement. Réessayez.', 'tchin' ) ), 502 );
		}
		global $wpdb;
		$maintenant = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
		$wpdb->insert(
			self::table(),
			array( 'token' => $token, 'montant' => $montant, 'titre' => $c['t'], 'page_id' => (int) $c['p'], 'statut' => 'pending', 'mode' => Tchin_Options::mode(), 'cree' => $maintenant, 'maj' => $maintenant ),
			array( '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s' )
		);
		return new WP_REST_Response( array( 'token' => $token ), 201 );
	}

	public static function etat( WP_REST_Request $requete ) {
		$p = self::par_token( (string) $requete->get_param( 'token' ) );
		if ( ! $p ) {
			return new WP_REST_Response( array( 'statut' => 'inconnu' ), 404 );
		}
		// Encore en attente : relu chez Tchin, au plus une fois toutes les 5 secondes.
		if ( 'pending' === $p->statut && ( ! $p->verifie || strtotime( $p->verifie . ' UTC' ) < time() - 5 ) ) {
			$s = self::synchroniser( $p, 'page' );
			if ( ! is_wp_error( $s ) ) {
				$p->statut = $s;
			}
		}
		return new WP_REST_Response( array( 'statut' => $p->statut ), 200 );
	}

	// ------------------------------------------------------------------ l'état, lu chez Tchin

	public static function par_token( $token ) {
		global $wpdb;
		if ( ! preg_match( '/^[a-z0-9]{8,32}$/i', (string) $token ) || (int) get_option( 'tchin_table_paiements' ) < 1 ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s', self::table(), $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
	}

	/** Relit le paiement chez Tchin et le note « reçu » une seule fois (montant et mode comparés). */
	public static function synchroniser( $p, $source ) {
		global $wpdb;
		if ( 'completed' === $p->statut ) {
			return 'completed';
		}
		$verrou = 'tchin_verrou_bt_' . (int) $p->id;
		if ( ! add_option( $verrou, time(), '', false ) ) {
			if ( (int) get_option( $verrou ) > time() - 60 ) {
				return 'pending';
			}
			update_option( $verrou, time(), false );
		}
		try {
			$e = Tchin_Options::api()->etat_paiement( $p->token );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
			$wpdb->update( self::table(), array( 'verifie' => current_time( 'mysql', true ) ), array( 'id' => (int) $p->id ), array( '%s' ), array( '%d' ) );
			if ( is_wp_error( $e ) ) {
				return $e;
			}
			if ( ! hash_equals( (string) $p->token, (string) ( isset( $e['token'] ) ? $e['token'] : '' ) ) ) {
				return new WP_Error( 'tchin_token', 'Token différent.' );
			}
			$statut = isset( $e['status'] ) ? (string) $e['status'] : 'pending';
			if ( 'completed' === $statut ) {
				$recu = isset( $e['amount'] ) ? (int) $e['amount'] : -1;
				$mode = isset( $e['env'] ) ? (string) $e['env'] : '';
				if ( $recu !== (int) $p->montant || ( '' !== $mode && $mode !== $p->mode ) ) {
					Tchin_Options::journal( 'Paiement #' . $p->id . ' : montant ou mode différent chez Tchin, rien n’a été validé.', 'error' );
					return new WP_Error( 'tchin_montant', 'Montant ou mode différent.' );
				}
				$moyen = isset( $e['method'] ) ? mb_substr( sanitize_text_field( (string) $e['method'] ), 0, 40 ) : '';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
				$fait  = $wpdb->update( self::table(), array( 'statut' => 'completed', 'moyen' => $moyen, 'maj' => current_time( 'mysql', true ) ), array( 'id' => (int) $p->id, 'statut' => 'pending' ), array( '%s', '%s', '%s' ), array( '%d', '%s' ) );
				if ( $fait ) {
					$p->statut = 'completed';
					$p->moyen  = $moyen;
					Tchin_Options::journal( 'Paiement #' . $p->id . ' reçu (' . $source . ').' );
					/**
					 * Un paiement de bouton Tchin est reçu (une seule fois).
					 *
					 * @param object $p La ligne du paiement : id, token, montant, titre, page_id, mode, moyen.
					 */
					do_action( 'tchin_paiement_recu', $p );
				}
				return 'completed';
			}
			if ( 'cancelled' === $statut ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
				$wpdb->update( self::table(), array( 'statut' => 'cancelled', 'maj' => current_time( 'mysql', true ) ), array( 'id' => (int) $p->id ), array( '%s', '%s' ), array( '%d' ) );
				return 'cancelled';
			}
			return 'pending'; // « failed » : le client peut réessayer dans la feuille, avec le même paiement
		} finally {
			delete_option( $verrou );
		}
	}

	/** Les paiements encore en attente des 48 dernières heures : relus chez Tchin (toutes les 5 minutes). */
	public static function rattraper() {
		global $wpdb;
		if ( (int) get_option( 'tchin_table_paiements' ) < 1 ) {
			return;
		}
		$liste = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE statut = 'pending' AND cree > %s ORDER BY id DESC LIMIT 25", self::table(), gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
		foreach ( $liste as $p ) {
			self::synchroniser( $p, 'vérification' );
		}
	}

	/** Les derniers paiements (menu Tchin › Paiements). */
	public static function derniers( $nombre = 50 ) {
		global $wpdb;
		if ( (int) get_option( 'tchin_table_paiements' ) < 1 ) {
			return array();
		}
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d', self::table(), $nombre ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
	}
}
