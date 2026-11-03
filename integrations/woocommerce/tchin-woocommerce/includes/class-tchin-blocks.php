<?php
/**
 * Tchin dans la page de commande en blocs (Cart & Checkout Blocks). Le paiement lui-même suit le même chemin que la
 * page classique : process_payment() crée le paiement, puis la page de paiement ouvre la feuille Tchin.
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Tchin_Blocks extends AbstractPaymentMethodType {

	protected $name = 'tchin';

	public function initialize() {
		$this->settings = get_option( 'woocommerce_tchin_settings', array() );
	}

	public function is_active() {
		$p = Tchin_Commandes::passerelle();
		return $p && $p->is_available();
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'tchin-wc-blocks',
			TCHIN_WC_URL . 'assets/js/tchin-blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			tchin_wc_version( 'assets/js/tchin-blocks.js' ),
			true
		);
		wp_register_style( 'tchin-wc', TCHIN_WC_URL . 'assets/css/tchin.css', array(), tchin_wc_version( 'assets/css/tchin.css' ) );
		wp_enqueue_style( 'tchin-wc' );
		return array( 'tchin-wc-blocks' );
	}

	public function get_payment_method_data() {
		$p     = Tchin_Commandes::passerelle();
		$logos = array();
		foreach ( WC_Gateway_Tchin::logos() as $nom => $fichier ) {
			$logos[] = array( 'nom' => $nom, 'src' => TCHIN_WC_URL . 'assets/images/' . $fichier );
		}
		return array(
			'title'       => $p ? $p->get_title() : __( 'Mobile Money, crypto ou compte Tchin', 'tchin-woocommerce' ),
			'logo'        => $p ? $p->logo() : 'orange',
			'logoHtml'    => $p ? $p->logo_html( 'tchin-wc-libelle__logo' ) : '',
			'description' => $p ? wp_strip_all_tags( $p->get_description() ) : '',
			'logos'       => $logos,
			'test'        => $p && 'test' === $p->mode(),
			'texteTest'   => __( 'Mode test : aucun argent réel.', 'tchin-woocommerce' ),
			'supports'    => $p ? array_values( $p->supports ) : array( 'products' ),
		);
	}
}
