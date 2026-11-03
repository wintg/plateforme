<?php
/**
 * La passerelle Tchin pour WooCommerce.
 *
 * Le parcours : le client choisit Tchin et valide sa commande ; le serveur de la boutique crée le paiement chez Tchin
 * (POST /payments, avec les clés) ; le client arrive sur la page de paiement de la boutique, où la feuille Tchin
 * s'ouvre par-dessus (Mobile Money, crypto ou compte Tchin) ; la commande n'est validée que quand Tchin le confirme
 * (webhook signé, ou état relu chez Tchin). Option : envoyer le client sur la page de paiement Tchin.
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class WC_Gateway_Tchin extends WC_Payment_Gateway {

	const MINIMUM = 100;
	const MAXIMUM = 100000000;

	public function __construct() {
		$this->id                 = 'tchin';
		$this->method_title       = __( 'Tchin', 'tchin-woocommerce' );
		$this->method_description = __( 'Mobile Money (Togo, Bénin, Burkina Faso), crypto et compte Tchin, dans la feuille de paiement Tchin, sans quitter votre boutique.', 'tchin-woocommerce' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' ); // pas de remboursement avec Tchin : un paiement validé est définitif
		$this->icon               = TCHIN_WC_URL . 'assets/images/tchin.svg';

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'page_paiement' ) );
		// Le test des clés, les scripts et les avis de l'administration : branchés dans Tchin_Commandes::brancher(),
		// car WooCommerce ne construit pas toujours les passerelles (appels AJAX, autres pages).
	}

	// ------------------------------------------------------------------ les réglages

	/** Les champs enregistrés (noms woocommerce_tchin_…), validés par type ; la page elle-même : Tchin_Reglages. */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'      => array( 'type' => 'checkbox', 'default' => 'no' ),
			'mode'         => array(
				'type'    => 'tchin_choix',
				'options' => array( 'test' => 1, 'live' => 1 ),
				'default' => 'test',
			),
			'cle_publique' => array( 'type' => 'text', 'default' => '' ),
			'cle_secrete'  => array( 'type' => 'tchin_secret', 'default' => '' ),
			'title'        => array( 'type' => 'text', 'default' => __( 'Mobile Money, crypto ou compte Tchin', 'tchin-woocommerce' ) ),
			'description'  => array( 'type' => 'textarea', 'default' => __( 'Payez avec Yas, Moov, MTN, Orange Money ou Celtiis Cash, en crypto (USDT, TRX, BNB, SOL, GRAM) ou avec votre compte Tchin. Le paiement s’ouvre ici, sans quitter la boutique.', 'tchin-woocommerce' ) ),
			'couleur'      => array( 'type' => 'color', 'default' => '' ),
			'accent'       => array( 'type' => 'color', 'default' => '' ),
			'panneau'      => array( 'type' => 'color', 'default' => '' ),
			'logo'         => array(
				'type'    => 'tchin_choix',
				'options' => array( 'orange' => 1, 'noir' => 1, 'accent' => 1, 'aucun' => 1 ),
				'default' => 'orange',
			),
			'retraits'     => array( 'type' => 'checkbox', 'default' => 'no' ),
			'journal'      => array( 'type' => 'checkbox', 'default' => 'no' ),
		);
	}

	public function validate_tchin_choix_field( $cle, $valeur ) {
		$champs = $this->get_form_fields();
		$valeur = sanitize_key( (string) $valeur );
		return isset( $champs[ $cle ]['options'][ $valeur ] ) ? $valeur : $champs[ $cle ]['default'];
	}

	/** Une couleur : #RRGGBB, ou vide (celle de Tchin). */
	public function validate_color_field( $cle, $valeur ) {
		$valeur = strtoupper( trim( (string) $valeur ) );
		if ( '' === $valeur ) {
			return '';
		}
		$valeur = '#' . ltrim( $valeur, '#' );
		if ( ! preg_match( '/^#[0-9A-F]{6}$/', $valeur ) ) {
			WC_Admin_Settings::add_error( __( 'Une couleur s’écrit #RRGGBB, par exemple #0B6E4F : elle n’a pas été changée.', 'tchin-woocommerce' ) );
			return $this->get_option( $cle );
		}
		return $valeur;
	}

	/** L'apparence choisie, telle que TchinPay.open la reçoit (seulement ce qui change de Tchin). */
	public function apparence() {
		$a = array();
		foreach ( array( 'couleur', 'accent', 'panneau' ) as $cle ) {
			$v = strtoupper( (string) $this->get_option( $cle ) );
			if ( preg_match( '/^#[0-9A-F]{6}$/', $v ) ) {
				$a[ $cle ] = $v;
			}
		}
		$logo = (string) $this->get_option( 'logo', 'orange' );
		if ( in_array( $logo, array( 'noir', 'accent', 'aucun' ), true ) ) {
			$a['logo'] = $logo;
		}
		return $a;
	}

	/** Le texte lisible sur une couleur : encre (#161616) ou crème (#FDF6EC), celui qui contraste le plus. */
	public static function texte_sur( $hex ) {
		$c = array_map( 'hexdec', str_split( ltrim( $hex, '#' ), 2 ) );
		$l = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $poids ) {
			$v  = $c[ $i ] / 255;
			$l += $poids * ( $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
		}
		return ( $l + 0.05 ) / 0.058 > 0.98 / ( $l + 0.05 ) ? '#161616' : '#FDF6EC';
	}

	public function validate_tchin_secret_field( $cle, $valeur ) {
		$valeur = trim( (string) $valeur );
		if ( '' === $valeur ) {
			return $this->get_option( $cle ); // rien tapé : on garde la clé enregistrée
		}
		if ( 0 !== strpos( $valeur, 'tchin_sk_' ) ) {
			WC_Admin_Settings::add_error( __( 'La clé secrète commence par tchin_sk_ : elle n’a pas été changée.', 'tchin-woocommerce' ) );
			return $this->get_option( $cle );
		}
		return Tchin_Cles::chiffrer( $valeur );
	}

	public function validate_cle_publique_field( $cle, $valeur ) {
		$valeur = trim( sanitize_text_field( (string) $valeur ) );
		if ( '' !== $valeur && 0 !== strpos( $valeur, 'tchin_pk_' ) ) {
			WC_Admin_Settings::add_error( __( 'La clé publique commence par tchin_pk_ : elle n’a pas été changée.', 'tchin-woocommerce' ) );
			return $this->get_option( $cle );
		}
		return $valeur;
	}

	public function cle_secrete() {
		return Tchin_Cles::dechiffrer( (string) $this->get_option( 'cle_secrete' ) );
	}

	public function api() {
		return new Tchin_Api( $this->get_option( 'cle_publique' ), $this->cle_secrete() );
	}

	public function mode() {
		return 'live' === $this->get_option( 'mode' ) ? 'live' : 'test';
	}

	public static function url_webhook() {
		return WC()->api_request_url( 'tchin_webhook' );
	}

	/** La page des réglages, entièrement au design de Tchin. */
	public function admin_options() {
		Tchin_Reglages::afficher( $this );
	}

	public function scripts_admin( $ecran ) {
		if ( 'woocommerce_page_wc-settings' !== $ecran || ! isset( $_GET['section'] ) || 'tchin' !== sanitize_key( wp_unslash( $_GET['section'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'tchin-wc-admin', TCHIN_WC_URL . 'assets/css/tchin-admin.css', array(), tchin_wc_version( 'assets/css/tchin-admin.css' ) );
		wp_enqueue_script( 'tchin-wc-admin', TCHIN_WC_URL . 'assets/js/tchin-admin.js', array(), tchin_wc_version( 'assets/js/tchin-admin.js' ), true );
		wp_localize_script(
			'tchin-wc-admin',
			'tchinAdmin',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'jeton' => wp_create_nonce( 'tchin-tester' ),
				'copie'          => __( 'Copié', 'tchin-woocommerce' ),
				'test'           => __( 'Vérification…', 'tchin-woocommerce' ),
				'reseau'         => __( 'Erreur réseau : réessayez.', 'tchin-woocommerce' ),
				'enregistrement' => __( 'Enregistrement…', 'tchin-woocommerce' ),
				'couleurTchin'   => __( 'Couleur de Tchin', 'tchin-woocommerce' ),
				'commeBoutons'   => __( 'Comme les boutons', 'tchin-woocommerce' ),
			)
		);
	}

	/** « Tester la connexion » : GET /methods avec les clés enregistrées. Réservé aux gestionnaires de la boutique. */
	public function ajax_tester() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_ajax_referer( 'tchin-tester', 'jeton', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Accès refusé.', 'tchin-woocommerce' ) ), 403 );
		}
		$r = $this->api()->moyens();
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( array( 'message' => $r->get_error_message() ) );
		}
		$app     = isset( $r['app'] ) && is_array( $r['app'] ) ? $r['app'] : array();
		$accepte = array();
		foreach ( array( 'mobile_money' => __( 'Mobile Money', 'tchin-woocommerce' ), 'crypto' => __( 'crypto', 'tchin-woocommerce' ), 'tchin' => __( 'compte Tchin', 'tchin-woocommerce' ) ) as $k => $nom ) {
			if ( ! empty( $app['accepts'][ $k ] ) ) {
				$accepte[] = $nom;
			}
		}
		$reseaux = 0;
		foreach ( isset( $r['countries'] ) ? (array) $r['countries'] : array() as $pays ) {
			foreach ( isset( $pays['methods'] ) ? (array) $pays['methods'] : array() as $m ) {
				$reseaux += ! empty( $m['available'] ) ? 1 : 0;
			}
		}
		$frais = isset( $app['fees']['payments'] ) && 'customer' === $app['fees']['payments'] ? __( 'frais payés par le client', 'tchin-woocommerce' ) : __( 'frais à votre charge', 'tchin-woocommerce' );
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: moyens acceptés, 2: nombre de réseaux, 3: qui paie les frais */
					__( 'Connecté. Votre application accepte : %1$s · %2$d réseaux Mobile Money ouverts · %3$s.', 'tchin-woocommerce' ),
					$accepte ? implode( ', ', $accepte ) : __( 'aucun moyen coché', 'tchin-woocommerce' ),
					$reseaux,
					$frais
				),
			)
		);
	}

	public function avis_admin() {
		if ( 'yes' !== $this->enabled || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( 'XOF' !== get_woocommerce_currency() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Tchin encaisse en franc CFA : passez la devise de la boutique en « Franc CFA (XOF) » (WooCommerce › Réglages › Général), sinon Tchin n’est pas proposé à vos clients.', 'tchin-woocommerce' ) . '</p></div>';
		} elseif ( ! $this->api()->prete() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Tchin est activé mais ses clés ne sont pas renseignées : il n’est pas proposé à vos clients.', 'tchin-woocommerce' ) . '</p></div>';
		}
	}

	// ------------------------------------------------------------------ à la caisse

	public function is_available() {
		if ( ! parent::is_available() || ! $this->api()->prete() || 'XOF' !== get_woocommerce_currency() ) {
			return false;
		}
		if ( WC()->cart && ! is_admin() ) {
			$total = (int) round( (float) WC()->cart->get_total( 'edit' ) );
			if ( $total > 0 && ( $total < self::MINIMUM || $total > self::MAXIMUM ) ) {
				return false;
			}
		}
		return true;
	}

	/*
	 * À la caisse classique : le logo complet de Tchin à la place du nom (le nom reste lu par les lecteurs d'écran),
	 * dans la variante choisie, puis les réseaux acceptés. Logo masqué : le nom du moyen s'affiche.
	 */
	public function get_icon() {
		$html = '<span class="tchin-wc-icone' . ( 'aucun' === $this->logo() ? ' tchin-wc-icone--nom' : '' ) . '">' . $this->logo_html( 'tchin-wc-icone__logo' ) . self::pastilles() . '</span>';
		return apply_filters( 'woocommerce_gateway_icon', $html, $this->id );
	}

	/** La variante du logo choisie dans les réglages : orange, noir, accent ou aucun. */
	public function logo() {
		$logo = (string) $this->get_option( 'logo', 'orange' );
		return in_array( $logo, array( 'orange', 'noir', 'accent', 'aucun' ), true ) ? $logo : 'orange';
	}

	/** Le logo complet de Tchin (symbole et nom) : orange (fonds clairs) ou noir. */
	public static function logo_complet( $variante = 'orange' ) {
		return TCHIN_WC_URL . 'assets/images/' . ( 'noir' === $variante ? 'tchin-logo-noir.svg' : 'tchin-logo-orange.svg' );
	}

	/** Le logo à afficher : une image, ou (à la couleur d'accent) une forme découpée dans le logo. Vide si masqué. */
	public function logo_html( $classe ) {
		$logo = $this->logo();
		if ( 'aucun' === $logo ) {
			return '';
		}
		if ( 'accent' === $logo ) {
			$a = $this->apparence();
			$c = isset( $a['accent'] ) ? $a['accent'] : '#E17A21';
			return '<span class="' . esc_attr( $classe ) . ' tchin-wc-logo-masque" style="--tchin-wc-logo:url(' . esc_url( self::logo_complet( 'noir' ) ) . ');background-color:' . esc_attr( $c ) . '" role="img" aria-label="Tchin"></span>';
		}
		return '<img class="' . esc_attr( $classe ) . '" src="' . esc_url( self::logo_complet( $logo ) ) . '" alt="" width="112" height="30">';
	}

	/** Les pastilles des réseaux acceptés. */
	public static function pastilles() {
		$html = '<span class="tchin-wc-logos">';
		foreach ( self::logos() as $nom => $fichier ) {
			$html .= '<img src="' . esc_url( TCHIN_WC_URL . 'assets/images/' . $fichier ) . '" alt="' . esc_attr( $nom ) . '" title="' . esc_attr( $nom ) . '" width="24" height="24" loading="lazy">';
		}
		return $html . '</span>';
	}

	public static function logos() {
		return array(
			'Yas'          => 'yas.jpg',
			'Moov'         => 'moov.png',
			'MTN'          => 'mtn.jpg',
			'Orange Money' => 'orange-money.jpg',
			'USDT'         => 'usdt.svg',
		);
	}

	/** Sous le logo, à la caisse classique : le rappel du mode test, puis la description (comme à la caisse en blocs). */
	public function payment_fields() {
		if ( 'test' === $this->mode() ) {
			echo '<p class="tchin-wc-description__test">' . esc_html__( 'Mode test : aucun argent réel.', 'tchin-woocommerce' ) . '</p>';
		}
		if ( $this->description ) {
			echo wpautop( wp_kses_post( $this->description ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtré par wp_kses_post
		}
	}

	/** Crée (ou reprend) le paiement chez Tchin, puis envoie le client payer. */
	public function process_payment( $id ) {
		$commande = wc_get_order( $id );
		if ( ! $commande ) {
			return $this->refus( __( 'Commande introuvable.', 'tchin-woocommerce' ) );
		}
		if ( 'XOF' !== $commande->get_currency() ) {
			return $this->refus( __( 'Tchin encaisse en franc CFA (XOF) seulement.', 'tchin-woocommerce' ) );
		}
		$total = (int) round( (float) $commande->get_total() );
		if ( $total < self::MINIMUM || $total > self::MAXIMUM ) {
			return $this->refus( __( 'Avec Tchin, une commande va de 100 F à 100 000 000 F.', 'tchin-woocommerce' ) );
		}

		$mode  = $this->mode();
		$token = (string) $commande->get_meta( Tchin_Commandes::META_TOKEN );
		$url   = (string) $commande->get_meta( '_tchin_url' );
		// Le même montant, le même mode : on reprend le paiement déjà créé (le client a fermé puis rouvert).
		$reprendre = '' !== $token && (int) $commande->get_meta( Tchin_Commandes::META_MONTANT ) === $total
			&& $commande->get_meta( Tchin_Commandes::META_MODE ) === $mode && 'cancelled' !== $commande->get_meta( Tchin_Commandes::META_STATUT );

		if ( ! $reprendre ) {
			$champs = array(
				'amount'       => $total,
				'description'  => self::couper( sprintf( /* translators: 1: numéro de commande, 2: nom de la boutique */ __( 'Commande n° %1$s · %2$s', 'tchin-woocommerce' ), $commande->get_order_number(), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), 255 ),
				'callback_url' => self::url_webhook(),
				'return_url'   => $this->get_return_url( $commande ),
				'cancel_url'   => wc_get_checkout_url(),
				'env'          => $mode,
			);
			// Les frais : ceux de l'application Tchin (rien n'est envoyé ici, le réglage de tchin.tech fait foi).
			$r = $this->api()->creer_paiement( $champs );
			if ( is_wp_error( $r ) ) {
				return $this->refus( $r->get_error_message() );
			}
			$token = isset( $r['token'] ) ? (string) $r['token'] : '';
			$url   = isset( $r['payment_url'] ) ? esc_url_raw( (string) $r['payment_url'] ) : '';
			if ( ! preg_match( '/^[a-z0-9]{8,32}$/i', $token ) ) {
				return $this->refus( __( 'Tchin n’a pas rendu de paiement. Réessayez.', 'tchin-woocommerce' ) );
			}
			$commande->update_meta_data( Tchin_Commandes::META_TOKEN, $token );
			$commande->update_meta_data( Tchin_Commandes::META_MONTANT, $total );
			$commande->update_meta_data( Tchin_Commandes::META_MODE, $mode );
			$commande->update_meta_data( Tchin_Commandes::META_STATUT, 'pending' );
			$commande->update_meta_data( '_tchin_url', $url );
			$commande->add_order_note( sprintf( /* translators: 1: référence, 2: mode */ __( 'Paiement Tchin créé (référence %1$s, mode %2$s). En attente du client.', 'tchin-woocommerce' ), $token, 'live' === $mode ? __( 'réel', 'tchin-woocommerce' ) : __( 'test', 'tchin-woocommerce' ) ) );
			$commande->save();
		}

		// Toujours sur la boutique : la page de paiement, où la feuille Tchin s'ouvre par-dessus.
		return array(
			'result'   => 'success',
			'redirect' => $commande->get_checkout_payment_url( true ),
		);
	}

	private function refus( $message ) {
		wc_add_notice( $message, 'error' );
		return array( 'result' => 'failure' );
	}

	private static function couper( $texte, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $texte, 0, $max ) : substr( $texte, 0, $max );
	}

	/** La page de paiement de la boutique : la feuille Tchin s'ouvre toute seule, par-dessus. */
	public function page_paiement( $id ) {
		$commande = wc_get_order( $id );
		$token    = $commande ? (string) $commande->get_meta( Tchin_Commandes::META_TOKEN ) : '';
		if ( ! $commande || '' === $token ) {
			echo '<p>' . esc_html__( 'Ce paiement n’est pas prêt. Retournez à la commande pour réessayer.', 'tchin-woocommerce' ) . '</p>';
			return;
		}
		if ( $commande->is_paid() ) {
			echo '<p>' . esc_html__( 'Cette commande est déjà payée. Merci !', 'tchin-woocommerce' ) . '</p>';
			return;
		}

		wp_enqueue_style( 'tchin-wc', TCHIN_WC_URL . 'assets/css/tchin.css', array(), tchin_wc_version( 'assets/css/tchin.css' ) );
		// Le kit de Tchin : un numéro qui change chaque jour, pour que ses mises à jour ne restent pas en cache.
		wp_enqueue_script( 'tchin-pay', 'https://tchin.tech/js/tchin-pay.js', array(), gmdate( 'Ymd' ), true );
		wp_enqueue_script( 'tchin-wc', TCHIN_WC_URL . 'assets/js/tchin-paiement.js', array( 'tchin-pay' ), tchin_wc_version( 'assets/js/tchin-paiement.js' ), true );
		wp_localize_script(
			'tchin-wc',
			'tchinPaiement',
			array(
				'token'    => $token,
				'commande' => $commande->get_id(),
				'cle'      => $commande->get_order_key(),
				'jeton'    => wp_create_nonce( 'tchin-confirmer-' . $commande->get_id() ),
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'apparence' => (object) $this->apparence(),
				'textes'   => array(
					'attente'  => __( 'Validez le paiement sur votre téléphone : la page se met à jour toute seule.', 'tchin-woocommerce' ),
					'verifie'  => __( 'Paiement reçu, nous le vérifions…', 'tchin-woocommerce' ),
					'refuse'   => __( 'Le paiement a été refusé : réessayez, ou changez de moyen dans la fenêtre.', 'tchin-woocommerce' ),
					'ferme'    => __( 'Le paiement n’est pas terminé. Touchez « Payer avec Tchin » pour reprendre.', 'tchin-woocommerce' ),
					'long'     => __( 'La confirmation prend un peu de temps. Vous recevrez un e-mail dès que la commande sera validée.', 'tchin-woocommerce' ),
					'erreur'   => __( 'La fenêtre de paiement ne s’est pas ouverte. Rechargez la page.', 'tchin-woocommerce' ),
				),
			)
		);
		$total = (int) $commande->get_meta( Tchin_Commandes::META_MONTANT );
		// Le bouton aux couleurs choisies (sinon l'orange de Tchin), le texte lisible posé dessus.
		$a      = $this->apparence();
		$bouton = isset( $a['couleur'] ) ? $a['couleur'] : ( isset( $a['accent'] ) ? $a['accent'] : '#E17A21' );
		$style  = '--tchin-wc-bouton:' . $bouton . ';--tchin-wc-bouton-texte:' . self::texte_sur( $bouton ) . ';';
		?>
		<div class="tchin-wc-paiement" data-tchin-paiement style="<?php echo esc_attr( $style ); ?>">
			<div class="tchin-wc-paiement__tete">
				<?php if ( 'aucun' !== $this->logo() ) : ?>
					<img src="<?php echo esc_url( TCHIN_WC_URL . 'assets/images/tchin.svg' ); ?>" alt="" width="40" height="40">
				<?php endif; ?>
				<div>
					<p class="tchin-wc-paiement__etiquette"><?php echo 'aucun' === $this->logo() ? esc_html__( 'Paiement sécurisé', 'tchin-woocommerce' ) : esc_html__( 'Paiement sécurisé par Tchin', 'tchin-woocommerce' ); ?></p>
					<p class="tchin-wc-paiement__montant"><?php echo esc_html( number_format_i18n( $total ) ); ?> <span>F CFA</span></p>
				</div>
			</div>
			<?php if ( 'test' === $commande->get_meta( Tchin_Commandes::META_MODE ) ) : ?>
				<p class="tchin-wc-paiement__test"><?php esc_html_e( 'Mode test : aucun argent réel ne sera débité.', 'tchin-woocommerce' ); ?></p>
			<?php endif; ?>
			<p class="tchin-wc-paiement__texte" data-tchin-texte aria-live="polite"><?php esc_html_e( 'La fenêtre de paiement s’ouvre…', 'tchin-woocommerce' ); ?></p>
			<button type="button" class="button alt tchin-wc-bouton" data-tchin-payer><?php echo 'aucun' === $this->logo() ? esc_html__( 'Payer', 'tchin-woocommerce' ) : esc_html__( 'Payer avec Tchin', 'tchin-woocommerce' ); ?></button>
			<p class="tchin-wc-paiement__definitif"><?php esc_html_e( 'Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.', 'tchin-woocommerce' ); ?></p>
			<div class="tchin-wc-paiement__pied">
				<?php echo self::pastilles(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- construit et échappé dans pastilles() ?>
				<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Choisir un autre moyen de paiement', 'tchin-woocommerce' ); ?></a>
			</div>
		</div>
		<?php
	}
}
