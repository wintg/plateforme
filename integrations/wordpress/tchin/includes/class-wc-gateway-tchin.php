<?php
/**
 * La passerelle Tchin pour WooCommerce.
 *
 * Le parcours : le client choisit Tchin et valide sa commande ; le serveur de la boutique crée le paiement chez Tchin
 * (POST /payments, avec les clés) ; le client arrive sur la page de paiement de la boutique, où la feuille Tchin
 * s'ouvre par-dessus (Mobile Money, crypto ou compte Tchin) ; la commande n'est validée que quand Tchin le confirme
 * (webhook signé, ou état relu chez Tchin). Les réglages sont ceux de Tchin_Options (menu Tchin).
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class WC_Gateway_Tchin extends WC_Payment_Gateway {

	const MINIMUM = 100;
	const MAXIMUM = 100000000;

	public function __construct() {
		$this->id                 = 'tchin';
		$this->method_title       = __( 'Tchin', 'tchin' );
		$this->method_description = __( 'Mobile Money (Togo, Bénin, Burkina Faso), crypto et compte Tchin, dans la feuille de paiement Tchin, sans quitter votre boutique.', 'tchin' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' ); // pas de remboursement avec Tchin : un paiement validé est définitif
		$this->icon               = TCHIN_URL . 'assets/images/tchin.svg';

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = (string) Tchin_Options::get( 'title' );
		$this->description = (string) Tchin_Options::get( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'page_paiement' ) );
	}

	// ------------------------------------------------------------------ les réglages (communs : Tchin_Options)

	/** Les champs que WooCommerce connaît (il active ou désactive Tchin depuis sa liste) ; la page : menu Tchin. */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled' => array( 'type' => 'checkbox', 'default' => 'no' ),
		);
	}

	/** WooCommerce lit et écrit les réglages de Tchin (son interrupteur dans la liste des moyens de paiement). */
	public function get_option_key() {
		return Tchin_Options::OPTION;
	}

	/** Les réglages de WooCommerce pour Tchin mènent à la page Tchin (au design de Tchin, commune à tout le site). */
	public function admin_options() {
		echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=tchin' ) ) . '">' . esc_html__( 'Ouvrir les réglages de Tchin', 'tchin' ) . '</a></p>';
	}

	public function cle_secrete() {
		return Tchin_Options::cle_secrete();
	}

	public function api() {
		return Tchin_Options::api();
	}

	public function mode() {
		return Tchin_Options::mode();
	}

	public function apparence() {
		return Tchin_Options::apparence();
	}

	public function logo() {
		return Tchin_Options::logo();
	}

	public function logo_html( $classe ) {
		return Tchin_Options::logo_html( $classe );
	}

	public static function texte_sur( $hex ) {
		return Tchin_Options::texte_sur( $hex );
	}

	public static function logo_complet( $variante = 'orange' ) {
		return Tchin_Options::logo_complet( $variante );
	}

	public static function pastilles() {
		return Tchin_Options::pastilles();
	}

	public static function logos() {
		return Tchin_Options::logos();
	}

	public static function url_webhook() {
		return Tchin_Options::url_webhook();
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
		return apply_filters( 'woocommerce_gateway_icon', $html, $this->id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- le filtre de WooCommerce pour les icônes des moyens de paiement
	}

	/** Sous le logo, à la caisse classique : le rappel du mode test, puis la description (comme à la caisse en blocs). */
	public function payment_fields() {
		if ( 'test' === $this->mode() ) {
			echo '<p class="tchin-wc-description__test">' . esc_html__( 'Mode test : aucun argent réel.', 'tchin' ) . '</p>';
		}
		if ( $this->description ) {
			echo wpautop( wp_kses_post( $this->description ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtré par wp_kses_post
		}
	}

	/** Crée (ou reprend) le paiement chez Tchin, puis envoie le client payer. */
	public function process_payment( $id ) {
		$commande = wc_get_order( $id );
		if ( ! $commande ) {
			return $this->refus( __( 'Commande introuvable.', 'tchin' ) );
		}
		if ( 'XOF' !== $commande->get_currency() ) {
			return $this->refus( __( 'Tchin encaisse en franc CFA (XOF) seulement.', 'tchin' ) );
		}
		$total = (int) round( (float) $commande->get_total() );
		if ( $total < self::MINIMUM || $total > self::MAXIMUM ) {
			return $this->refus( __( 'Avec Tchin, une commande va de 100 F à 100 000 000 F.', 'tchin' ) );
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
				'description'  => self::couper( sprintf( /* translators: 1: numéro de commande, 2: nom de la boutique */ __( 'Commande n° %1$s · %2$s', 'tchin' ), $commande->get_order_number(), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), 255 ),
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
				return $this->refus( __( 'Tchin n’a pas rendu de paiement. Réessayez.', 'tchin' ) );
			}
			$commande->update_meta_data( Tchin_Commandes::META_TOKEN, $token );
			$commande->update_meta_data( Tchin_Commandes::META_MONTANT, $total );
			$commande->update_meta_data( Tchin_Commandes::META_MODE, $mode );
			$commande->update_meta_data( Tchin_Commandes::META_STATUT, 'pending' );
			$commande->update_meta_data( '_tchin_url', $url );
			$commande->add_order_note( sprintf( /* translators: 1: référence, 2: mode */ __( 'Paiement Tchin créé (référence %1$s, mode %2$s). En attente du client.', 'tchin' ), $token, 'live' === $mode ? __( 'réel', 'tchin' ) : __( 'test', 'tchin' ) ) );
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
			echo '<p>' . esc_html__( 'Ce paiement n’est pas prêt. Retournez à la commande pour réessayer.', 'tchin' ) . '</p>';
			return;
		}
		if ( $commande->is_paid() ) {
			echo '<p>' . esc_html__( 'Cette commande est déjà payée. Merci !', 'tchin' ) . '</p>';
			return;
		}

		wp_enqueue_style( 'tchin-wc', TCHIN_URL . 'assets/css/tchin.css', array(), tchin_version( 'assets/css/tchin.css' ) );
		Tchin_Options::charger_kit();
		wp_enqueue_script( 'tchin-wc', TCHIN_URL . 'assets/js/tchin-paiement.js', array( 'tchin-pay' ), tchin_version( 'assets/js/tchin-paiement.js' ), true );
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
					'attente'  => __( 'Validez le paiement sur votre téléphone : la page se met à jour toute seule.', 'tchin' ),
					'verifie'  => __( 'Paiement reçu, nous le vérifions…', 'tchin' ),
					'refuse'   => __( 'Le paiement a été refusé : réessayez, ou changez de moyen dans la fenêtre.', 'tchin' ),
					'ferme'    => __( 'Le paiement n’est pas terminé. Touchez « Payer avec Tchin » pour reprendre.', 'tchin' ),
					'long'     => __( 'La confirmation prend un peu de temps. Vous recevrez un e-mail dès que la commande sera validée.', 'tchin' ),
					'erreur'   => __( 'La fenêtre de paiement ne s’est pas ouverte. Rechargez la page.', 'tchin' ),
				),
			)
		);
		$total = (int) $commande->get_meta( Tchin_Commandes::META_MONTANT );
		// Le bouton aux couleurs choisies (sinon l'orange de Tchin), le texte lisible posé dessus.
		$bouton = Tchin_Options::couleur_bouton();
		$style  = '--tchin-wc-bouton:' . $bouton . ';--tchin-wc-bouton-texte:' . self::texte_sur( $bouton ) . ';';
		?>
		<div class="tchin-wc-paiement" data-tchin-paiement style="<?php echo esc_attr( $style ); ?>">
			<div class="tchin-wc-paiement__tete">
				<?php if ( 'aucun' !== $this->logo() ) : ?>
					<img src="<?php echo esc_url( TCHIN_URL . 'assets/images/tchin.svg' ); ?>" alt="" width="40" height="40">
				<?php endif; ?>
				<div>
					<p class="tchin-wc-paiement__etiquette"><?php echo 'aucun' === $this->logo() ? esc_html__( 'Paiement sécurisé', 'tchin' ) : esc_html__( 'Paiement sécurisé par Tchin', 'tchin' ); ?></p>
					<p class="tchin-wc-paiement__montant"><?php echo esc_html( number_format_i18n( $total ) ); ?> <span>F CFA</span></p>
				</div>
			</div>
			<?php if ( 'test' === $commande->get_meta( Tchin_Commandes::META_MODE ) ) : ?>
				<p class="tchin-wc-paiement__test"><?php esc_html_e( 'Mode test : aucun argent réel ne sera débité.', 'tchin' ); ?></p>
			<?php endif; ?>
			<p class="tchin-wc-paiement__texte" data-tchin-texte aria-live="polite"><?php esc_html_e( 'La fenêtre de paiement s’ouvre…', 'tchin' ); ?></p>
			<button type="button" class="button alt tchin-wc-bouton" data-tchin-payer><?php echo 'aucun' === $this->logo() ? esc_html__( 'Payer', 'tchin' ) : esc_html__( 'Payer avec Tchin', 'tchin' ); ?></button>
			<p class="tchin-wc-paiement__definitif"><?php esc_html_e( 'Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.', 'tchin' ); ?></p>
			<div class="tchin-wc-paiement__pied">
				<?php echo self::pastilles(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- construit et échappé dans pastilles() ?>
				<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Choisir un autre moyen de paiement', 'tchin' ); ?></a>
			</div>
		</div>
		<?php
	}
}
