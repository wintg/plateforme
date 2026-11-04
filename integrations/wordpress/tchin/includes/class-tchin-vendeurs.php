<?php
/**
 * Les retraits des vendeurs par Tchin, seulement avec une place de marché : Dokan ou WCFM Marketplace.
 *
 * Le vendeur demande un retrait de ses gains en choisissant Tchin ; quand l'administrateur valide la demande, la
 * boutique crée un lien « Recevoir » chez Tchin (POST /payouts/links) du montant dû. Tchin envoie le lien au vendeur
 * par e-mail, et il le retrouve dans son tableau de bord : il choisit lui-même où recevoir (son numéro Mobile Money
 * ou son adresse crypto). L'argent part du solde Tchin de la boutique, frais déduits du montant. Pas de remboursement :
 * un envoi vers un mauvais numéro ne revient pas, la page de Tchin le dit au vendeur avant qu'il valide.
 *
 * Les liens sont gardés dans la table {préfixe}tchin_retraits ; leur état suit le webhook signé de Tchin.
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Vendeurs {

	const VERSION_TABLE = 1;

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'tchin_retraits';
	}

	/** La table des liens (à l'activation, et à la mise à jour du module). */
	public static function installer() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			plateforme varchar(10) NOT NULL,
			retrait_id bigint(20) unsigned NOT NULL,
			vendeur_id bigint(20) unsigned NOT NULL,
			montant decimal(19,4) NOT NULL,
			token varchar(32) NOT NULL,
			url varchar(255) NOT NULL DEFAULT '',
			statut varchar(20) NOT NULL DEFAULT 'open',
			mode varchar(5) NOT NULL DEFAULT 'test',
			net decimal(19,6) NULL,
			devise varchar(8) NULL,
			cree datetime NOT NULL,
			maj datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY retrait (plateforme,retrait_id),
			KEY vendeur (vendeur_id)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'tchin_wc_table_retraits', self::VERSION_TABLE, false );
	}

	/** Branché seulement si le marchand l'a activé ET qu'une place de marché est là. */
	public static function brancher() {
		if ( is_admin() && (int) get_option( 'tchin_wc_table_retraits' ) < self::VERSION_TABLE ) {
			self::installer();
		}
		if ( 'yes' !== Tchin_Options::get( 'retraits' ) ) {
			return;
		}
		// Tout de suite (au chargement des extensions) : WCFM construit ses moyens de retrait tôt, pendant « init ».
		self::brancher_places();
	}

	public static function brancher_places() {
		$places = Tchin_Reglages::places_de_marche();
		if ( isset( $places['dokan'] ) ) {
			add_filter( 'dokan_withdraw_methods', array( __CLASS__, 'dokan_methodes' ) );
			add_filter( 'dokan_get_active_withdraw_methods', array( __CLASS__, 'dokan_actives' ) );
			add_filter( 'dokan_get_seller_active_withdraw_methods', array( __CLASS__, 'dokan_actives' ) );
			add_filter( 'dokan_withdraw_method_icon', array( __CLASS__, 'dokan_icone' ), 10, 2 );
			add_filter( 'dokan_withdraw_method_additional_info', array( __CLASS__, 'dokan_info' ), 10, 2 );
			add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'dokan_avant_validation' ), 10, 3 );
			add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'dokan_apres_validation' ), 10, 3 );
			add_action( 'dokan_withdraw_request_approved', array( __CLASS__, 'dokan_valide' ), 1 );
			add_action( 'dokan_withdraw_content_after_last_payment_section', array( __CLASS__, 'carte_vendeur' ) );
		}
		if ( isset( $places['wcfm'] ) ) {
			add_filter( 'wcfm_marketplace_withdrwal_payment_methods', array( __CLASS__, 'wcfm_methodes' ) );
			add_filter( 'wcfm_marketplace_active_withdrwal_payment_methods', array( __CLASS__, 'wcfm_methodes' ) );
			add_action( 'before_wcfm_payments', array( __CLASS__, 'carte_vendeur' ) );
			add_action( 'before_wcfm_withdrawal', array( __CLASS__, 'carte_vendeur' ) );
		}
		add_action( 'admin_post_tchin_renvoyer_retrait', array( __CLASS__, 'renvoyer' ) );
	}

	/**
	 * Renvoyer un lien n'est permis que si la place de marché a bien validé (Dokan) ou payé (WCFM) la demande, et que le
	 * lien précédent a échoué ou été annulé : jamais pour une demande qu'elle n'a pas acceptée.
	 */
	public static function peut_renvoyer( $ligne ) {
		global $wpdb;
		if ( ! $ligne || ! in_array( $ligne->statut, array( 'failed', 'cancelled' ), true ) ) {
			return false;
		}
		if ( 'dokan' === $ligne->plateforme ) {
			if ( ! function_exists( 'dokan' ) ) {
				return false;
			}
			$r = dokan()->withdraw->get( (int) $ligne->retrait_id );
			return $r && 'tchin' === $r->get_method() && (int) $r->get_status() === (int) dokan()->withdraw->get_status_code( 'approved' );
		}
		if ( 'wcfm' === $ligne->plateforme && class_exists( 'WCFMmp' ) ) {
			$etat = $wpdb->get_row( $wpdb->prepare( "SELECT withdraw_status, payment_method FROM {$wpdb->prefix}wcfm_marketplace_withdraw_request WHERE ID = %d", (int) $ligne->retrait_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de WCFM
			return $etat && 'completed' === $etat->withdraw_status && 'tchin' === $etat->payment_method;
		}
		return false;
	}

	/** L'adresse de « Renvoyer » (un lien protégé par un jeton WordPress). */
	public static function url_renvoyer( $ligne ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=tchin_renvoyer_retrait&ligne=' . (int) $ligne ), 'tchin-renvoyer-' . (int) $ligne, 'tchin_jeton' );
	}

	// ------------------------------------------------------------------ le lien « Recevoir »

	/** Le lien encore valable d'une demande de retrait (ni annulé, ni échoué, ni remplacé), s'il y en a un. */
	public static function existant( $plateforme, $retrait_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE plateforme = %s AND retrait_id = %d AND statut NOT IN ('cancelled','failed','remplace') ORDER BY id DESC LIMIT 1", self::table(), $plateforme, $retrait_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
	}

	/**
	 * Crée le lien chez Tchin pour une demande validée (une seule fois par demande).
	 *
	 * @return object|WP_Error La ligne enregistrée.
	 */
	public static function creer( $plateforme, $retrait_id, $vendeur_id, $montant ) {
		global $wpdb;
		$deja = self::existant( $plateforme, $retrait_id );
		if ( $deja ) {
			return $deja;
		}
		$api = Tchin_Options::api();
		if ( ! $api->prete() ) {
			return new WP_Error( 'tchin_retrait', __( 'Tchin n’est pas réglé (clés manquantes) : le retrait n’a pas été envoyé.', 'tchin' ) );
		}
		if ( 'XOF' !== get_woocommerce_currency() ) {
			return new WP_Error( 'tchin_retrait', __( 'Tchin paie en franc CFA : la boutique doit être en XOF.', 'tchin' ) );
		}
		$montant = round( (float) $montant );
		if ( $montant < 100 ) {
			return new WP_Error( 'tchin_retrait', __( 'Avec Tchin, un retrait est de 100 F au moins.', 'tchin' ) );
		}
		$vendeur = get_userdata( (int) $vendeur_id );
		$email   = $vendeur ? sanitize_email( $vendeur->user_email ) : '';
		$boutique = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$champs  = array(
			'amount'       => (int) $montant,
			'title'        => self::couper( sprintf( /* translators: %s: nom de la boutique */ __( 'Vos gains sur %s', 'tchin' ), $boutique ), 80 ),
			'description'  => self::couper( sprintf( /* translators: 1: numéro de la demande, 2: boutique */ __( 'Retrait n° %1$s de vos ventes sur %2$s. Choisissez où recevoir : vérifiez bien votre numéro, un envoi ne peut être ni annulé ni remboursé.', 'tchin' ), $retrait_id, $boutique ), 255 ),
			'external_ref' => 'tchin-retrait-' . $plateforme . '-' . (int) $retrait_id,
			'callback_url' => Tchin_Options::url_webhook(),
			'env'          => Tchin_Options::mode(),
		);
		// Le lien part aussi par e-mail (Tchin l'envoie), sauf vers une adresse réservée qui n'existe pas.
		if ( is_email( $email ) && ! preg_match( '/\.(invalid|test|example|localhost)$/i', $email ) ) {
			$champs['customer_email'] = $email;
		}
		$r = $api->creer_versement( $champs );
		if ( is_wp_error( $r ) ) {
			Tchin_Commandes::journal( 'Retrait ' . $plateforme . ' #' . $retrait_id . ' refusé par Tchin : ' . $r->get_error_message(), 'warning' );
			return $r;
		}
		$token = isset( $r['token'] ) ? (string) $r['token'] : '';
		if ( ! preg_match( '/^[a-z0-9]{8,32}$/i', $token ) ) {
			return new WP_Error( 'tchin_retrait', __( 'Tchin n’a pas rendu de lien. Réessayez.', 'tchin' ) );
		}
		$maintenant = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
		$wpdb->insert(
			self::table(),
			array(
				'plateforme' => $plateforme,
				'retrait_id' => (int) $retrait_id,
				'vendeur_id' => (int) $vendeur_id,
				'montant'    => $montant,
				'token'      => $token,
				'url'        => isset( $r['url'] ) ? esc_url_raw( (string) $r['url'] ) : '',
				'statut'     => 'open',
				'mode'       => Tchin_Options::mode(),
				'cree'       => $maintenant,
				'maj'        => $maintenant,
			),
			array( '%s', '%d', '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		Tchin_Commandes::journal( 'Retrait ' . $plateforme . ' #' . $retrait_id . ' : lien Tchin créé (' . $token . ').' );
		return self::par_token( $token );
	}

	public static function par_token( $token ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s', self::table(), $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
	}

	/** Le webhook signé d'un lien de retrait : son état (en cours, reçu, échoué, annulé). */
	public static function webhook( array $data ) {
		global $wpdb;
		$token  = isset( $data['token'] ) ? sanitize_text_field( (string) $data['token'] ) : '';
		$ligne  = '' !== $token ? self::par_token( $token ) : null;
		$statut = isset( $data['status'] ) ? sanitize_key( (string) $data['status'] ) : '';
		if ( ! $ligne || ! in_array( $statut, array( 'open', 'processing', 'completed', 'failed', 'cancelled' ), true ) || 'remplace' === $ligne->statut ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
		$wpdb->update(
			self::table(),
			array(
				'statut' => $statut,
				'net'    => isset( $data['net'] ) ? (float) $data['net'] : null,
				'devise' => isset( $data['payout_currency'] ) ? substr( sanitize_text_field( (string) $data['payout_currency'] ), 0, 8 ) : null,
				'maj'    => current_time( 'mysql', true ),
			),
			array( 'id' => (int) $ligne->id ),
			array( '%s', '%f', '%s', '%s' ),
			array( '%d' )
		);
		Tchin_Commandes::journal( 'Retrait ' . $ligne->plateforme . ' #' . $ligne->retrait_id . ' : ' . $statut . '.' );
	}

	/** « Renvoyer » (réglages, administrateurs) : un nouveau lien pour une demande dont le lien a échoué ou été annulé. */
	public static function renvoyer() {
		global $wpdb;
		$id = isset( $_GET['ligne'] ) ? absint( wp_unslash( $_GET['ligne'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- vérifié juste après
		if ( ! current_user_can( Tchin_Options::capacite() ) || ! check_admin_referer( 'tchin-renvoyer-' . $id, 'tchin_jeton' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'tchin' ), 403 );
		}
		$ligne = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
		$retour = admin_url( 'admin.php?page=tchin&onglet=retraits' );
		if ( ! self::peut_renvoyer( $ligne ) ) {
			set_transient( 'tchin_avis_' . get_current_user_id(), array( array( 'erreur', __( 'Ce retrait ne peut pas être renvoyé : la place de marché ne l’a pas validé.', 'tchin' ) ) ), 60 );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
			$wpdb->update( self::table(), array( 'statut' => 'remplace', 'maj' => current_time( 'mysql', true ) ), array( 'id' => $id ), array( '%s', '%s' ), array( '%d' ) );
			$r = self::creer( $ligne->plateforme, (int) $ligne->retrait_id, (int) $ligne->vendeur_id, (float) $ligne->montant );
			if ( is_wp_error( $r ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
				$wpdb->update( self::table(), array( 'statut' => $ligne->statut ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
				set_transient( 'tchin_avis_' . get_current_user_id(), array( array( 'erreur', $r->get_error_message() ) ), 60 );
			}
		}
		wp_safe_redirect( $retour );
		exit;
	}

	/** Les derniers liens (la carte « Retraits des vendeurs » des réglages). */
	public static function derniers( $nombre = 8 ) {
		global $wpdb;
		if ( (int) get_option( 'tchin_wc_table_retraits' ) < 1 ) {
			return array();
		}
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE statut <> 'remplace' ORDER BY id DESC LIMIT %d", self::table(), $nombre ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
	}

	public static function nom_statut( $statut ) {
		$noms = array(
			'open'       => __( 'Lien envoyé', 'tchin' ),
			'processing' => __( 'Envoi en cours', 'tchin' ),
			'completed'  => __( 'Reçu', 'tchin' ),
			'failed'     => __( 'Échoué', 'tchin' ),
			'cancelled'  => __( 'Annulé', 'tchin' ),
		);
		return isset( $noms[ $statut ] ) ? $noms[ $statut ] : $statut;
	}

	// ------------------------------------------------------------------ Dokan

	public static function dokan_methodes( $methodes ) {
		$methodes['tchin'] = array(
			'title'        => __( 'Tchin (Mobile Money ou crypto)', 'tchin' ),
			'callback'     => array( __CLASS__, 'dokan_reglage_vendeur' ),
			'apply_charge' => true,
		);
		return $methodes;
	}

	/** Tchin ne demande rien au vendeur : le lien part à l'e-mail de son compte. Il est donc toujours prêt. */
	public static function dokan_actives( $methodes ) {
		$methodes   = (array) $methodes;
		$methodes[] = 'tchin';
		return array_values( array_unique( array_filter( $methodes ) ) );
	}

	public static function dokan_reglage_vendeur( $reglages = array() ) {
		echo '<p class="tchin-wc-vendeur-texte">' . esc_html__( 'Rien à remplir : quand la boutique valide votre retrait, Tchin vous envoie un lien à l’adresse e-mail de votre compte. Vous choisissez alors où recevoir l’argent, sur votre numéro Mobile Money ou votre adresse crypto.', 'tchin' ) . '</p>';
	}

	public static function dokan_icone( $icone, $methode ) {
		return 'tchin' === $methode ? TCHIN_URL . 'assets/images/tchin.svg' : $icone;
	}

	public static function dokan_info( $info, $methode ) {
		return 'tchin' === $methode ? __( '(lien envoyé à l’e-mail de votre compte)', 'tchin' ) : $info;
	}

	/** Les liens créés pendant la requête en cours (annulés si Dokan échoue ensuite). */
	private static $crees = array();

	/**
	 * Juste avant que Dokan ne valide (API REST de son administration, droits déjà vérifiés) : la demande doit d'abord
	 * passer les contrôles de Dokan (solde du vendeur, minimum) ; alors seulement le lien Tchin est créé. Si Tchin
	 * refuse (solde de la boutique, clés…), la validation est arrêtée avec le message : le vendeur n'est pas marqué payé.
	 */
	public static function dokan_avant_validation( $reponse, $gestion, $requete ) {
		if ( is_wp_error( $reponse ) || ! function_exists( 'dokan' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return $reponse;
		}
		if ( ! preg_match( '#^/dokan/v[12]/withdraw/(\d+|batch)$#', $requete->get_route(), $m ) || ! in_array( $requete->get_method(), array( 'PUT', 'POST', 'PATCH' ), true ) ) {
			return $reponse;
		}
		$ids     = 'batch' === $m[1] ? array_map( 'absint', (array) $requete->get_param( 'approved' ) ) : ( 'approved' === $requete->get_param( 'status' ) ? array( (int) $m[1] ) : array() );
		$refuses = array();
		foreach ( $ids as $id ) {
			$retrait = dokan()->withdraw->get( $id );
			if ( ! $retrait || 'tchin' !== $retrait->get_method() || (int) $retrait->get_status() !== (int) dokan()->withdraw->get_status_code( 'pending' ) ) {
				continue;
			}
			// Les contrôles de Dokan d'abord (comme il le fait, statut mis de côté) : une demande refusée par Dokan
			// ne crée rien chez Tchin, Dokan rendra lui-même son message.
			$args           = $retrait->get_withdraw();
			$args['status'] = null;
			if ( is_wp_error( dokan()->withdraw->is_valid_approval_request( $args ) ) ) {
				continue;
			}
			$avant = self::existant( 'dokan', $id );
			$r     = self::creer( 'dokan', $id, $retrait->get_user_id(), $retrait->get_receivable_amount() );
			if ( is_wp_error( $r ) ) {
				if ( 'batch' !== $m[1] ) {
					return new WP_Error( 'tchin_retrait', $r->get_error_message(), array( 'status' => 400 ) );
				}
				$refuses[] = $id;
			} elseif ( ! $avant ) {
				self::$crees[ $id ] = $r->token;
			}
		}
		if ( $refuses ) {
			$requete->set_param( 'approved', array_values( array_diff( $ids, $refuses ) ) );
		}
		return $reponse;
	}

	/** Après Dokan : une demande qu'il n'a finalement pas validée garde son lien ? Non : il est annulé chez Tchin. */
	public static function dokan_apres_validation( $reponse, $gestion, $requete ) {
		if ( ! self::$crees || ! function_exists( 'dokan' ) ) {
			return $reponse;
		}
		foreach ( self::$crees as $id => $token ) {
			$retrait = dokan()->withdraw->get( $id );
			if ( $retrait && (int) $retrait->get_status() === (int) dokan()->withdraw->get_status_code( 'approved' ) ) {
				continue;
			}
			self::annuler( $token, 'Dokan n’a pas validé la demande' );
		}
		self::$crees = array();
		return $reponse;
	}

	/** Annule un lien encore ouvert chez Tchin, et le note. */
	public static function annuler( $token, $raison ) {
		global $wpdb;
		$r = Tchin_Options::api()->annuler_versement( $token );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
		$wpdb->update( self::table(), array( 'statut' => 'cancelled', 'maj' => current_time( 'mysql', true ) ), array( 'token' => $token ), array( '%s', '%s' ), array( '%s' ) );
		Tchin_Commandes::journal( 'Lien de retrait ' . $token . ' annulé (' . $raison . ')' . ( is_wp_error( $r ) ? ' : ' . $r->get_error_message() : '.' ), is_wp_error( $r ) ? 'warning' : 'info' );
	}

	/** Une validation par un autre chemin (sans l'API REST) : le lien est créé ici, une seule fois. */
	public static function dokan_valide( $retrait ) {
		if ( ! is_object( $retrait ) || 'tchin' !== $retrait->get_method() ) {
			return;
		}
		$r = self::creer( 'dokan', (int) $retrait->get_id(), (int) $retrait->get_user_id(), $retrait->get_receivable_amount() );
		if ( is_wp_error( $r ) ) {
			set_transient( 'tchin_avis_' . get_current_user_id(), array( array( 'erreur', $r->get_error_message() ) ), 300 );
		}
	}

	// ------------------------------------------------------------------ WCFM Marketplace

	public static function wcfm_methodes( $methodes ) {
		if ( class_exists( 'WCFMmp_Abstract_Gateway' ) && ! class_exists( 'WCFMmp_Gateway_Tchin' ) ) {
			require_once TCHIN_DOSSIER . 'includes/class-wcfmmp-gateway-tchin.php';
		}
		$methodes          = (array) $methodes;
		$methodes['tchin'] = __( 'Tchin (Mobile Money ou crypto)', 'tchin' );
		return $methodes;
	}

	// ------------------------------------------------------------------ le tableau de bord du vendeur

	/** « Vos retraits Tchin » : les liens du vendeur connecté, et « Recevoir mon argent » dans la feuille Tchin. */
	public static function carte_vendeur() {
		global $wpdb;
		$vendeur = get_current_user_id();
		if ( ! $vendeur || (int) get_option( 'tchin_wc_table_retraits' ) < 1 ) {
			return;
		}
		$liens = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE vendeur_id = %d AND statut <> 'remplace' ORDER BY id DESC LIMIT 10", self::table(), $vendeur ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table de l'extension, pas de cache voulu (état de paiement)
		if ( ! $liens ) {
			return;
		}
		wp_enqueue_style( 'tchin-wc', TCHIN_URL . 'assets/css/tchin.css', array(), tchin_version( 'assets/css/tchin.css' ) );
		Tchin_Options::charger_kit();
		wp_enqueue_script( 'tchin-wc-retraits', TCHIN_URL . 'assets/js/tchin-retraits.js', array( 'tchin-pay' ), tchin_version( 'assets/js/tchin-retraits.js' ), true );
		wp_localize_script( 'tchin-wc-retraits', 'tchinRetraits', array( 'apparence' => (object) Tchin_Options::apparence() ) );
		?>
		<div class="tchin-wc-retraits">
			<p class="tchin-wc-retraits__titre"><?php esc_html_e( 'Vos retraits par Tchin', 'tchin' ); ?></p>
			<ul>
				<?php foreach ( $liens as $l ) : ?>
					<li>
						<span class="tchin-wc-retraits__montant"><?php echo esc_html( number_format_i18n( (float) $l->montant ) ); ?> F</span>
						<span class="tchin-wc-retraits__etat tchin-wc-retraits__etat--<?php echo esc_attr( $l->statut ); ?>"><?php echo esc_html( self::nom_statut( $l->statut ) ); ?></span>
						<?php if ( 'test' === $l->mode ) : ?><span class="tchin-wc-retraits__test"><?php esc_html_e( 'test', 'tchin' ); ?></span><?php endif; ?>
						<?php if ( 'open' === $l->statut ) : ?>
							<button type="button" class="tchin-wc-retraits__bouton" data-tchin-recevoir="<?php echo esc_attr( $l->token ); ?>"><?php esc_html_e( 'Recevoir mon argent', 'tchin' ); ?></button>
						<?php elseif ( in_array( $l->statut, array( 'failed', 'cancelled' ), true ) ) : ?>
							<span class="tchin-wc-retraits__note"><?php esc_html_e( 'La boutique peut vous renvoyer un lien.', 'tchin' ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="tchin-wc-retraits__alerte"><?php esc_html_e( 'Vérifiez bien votre numéro ou votre adresse avant de valider : un envoi vers un mauvais numéro ne peut être ni annulé ni remboursé.', 'tchin' ); ?></p>
		</div>
		<?php
	}

	private static function couper( $texte, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $texte, 0, $max ) : substr( $texte, 0, $max );
	}
}
