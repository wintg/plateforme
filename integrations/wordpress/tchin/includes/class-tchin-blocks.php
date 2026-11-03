<?php
/**
 * Tchin dans la page de commande en blocs (Cart & Checkout Blocks). Le paiement lui-même suit le même chemin que la
 * page classique : process_payment() crée le paiement, puis la page de paiement ouvre la feuille Tchin.
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Tchin_Blocks extends AbstractPaymentMethodType {

	protected $name = 'tchin';

	public function initialize() {
		$this->settings = Tchin_Options::tout();
	}

	public function is_active() {
		$p = Tchin_Commandes::passerelle();
		return $p && $p->is_available();
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'tchin-wc-blocks',
			TCHIN_URL . 'assets/js/tchin-blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			tchin_version( 'assets/js/tchin-blocks.js' ),
			true
		);
		wp_register_style( 'tchin-wc', TCHIN_URL . 'assets/css/tchin.css', array(), tchin_version( 'assets/css/tchin.css' ) );
		wp_enqueue_style( 'tchin-wc' );
		return array( 'tchin-wc-blocks' );
	}

	public function get_payment_method_data() {
		$p     = Tchin_Commandes::passerelle();
		$logos = array();
		foreach ( Tchin_Options::logos() as $nom => $fichier ) {
			$logos[] = array( 'nom' => $nom, 'src' => TCHIN_URL . 'assets/images/' . $fichier );
		}
		return array(
			'title'       => $p ? $p->get_title() : __( 'Mobile Money, crypto ou compte Tchin', 'tchin' ),
			'logo'        => Tchin_Options::logo(),
			'logoHtml'    => Tchin_Options::logo_html( 'tchin-wc-libelle__logo' ),
			'description' => $p ? wp_strip_all_tags( $p->get_description() ) : '',
			'logos'       => $logos,
			'test'        => 'test' === Tchin_Options::mode(),
			'texteTest'   => __( 'Mode test : aucun argent réel.', 'tchin' ),
			'supports'    => $p ? array_values( $p->supports ) : array( 'products' ),
		);
	}
}
