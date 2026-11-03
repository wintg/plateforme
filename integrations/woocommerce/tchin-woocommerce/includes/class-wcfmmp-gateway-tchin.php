<?php
/**
 * Tchin comme moyen de retrait de WCFM Marketplace. WCFM l'appelle quand l'administrateur paie une demande : le lien
 * « Recevoir » est créé chez Tchin (Tchin_Vendeurs::creer) ; s'il ne peut pas l'être, la demande n'est pas marquée
 * payée et le message de Tchin est gardé dans le journal de WCFM.
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class WCFMmp_Gateway_Tchin extends WCFMmp_Abstract_Gateway {

	public $id;
	public $message = array();

	public function __construct() {
		$this->id              = 'tchin';
		$this->gateway_title   = __( 'Tchin (Mobile Money ou crypto)', 'tchin-woocommerce' );
		$this->payment_gateway = $this->id;
	}

	public function gateway_logo() {
		return esc_url( TCHIN_WC_URL . 'assets/images/tchin.svg' );
	}

	public function process_payment( $withdrawal_id, $vendor_id, $withdraw_amount, $withdraw_charges, $transaction_mode = 'auto' ) {
		$this->withdrawal_id    = $withdrawal_id;
		$this->vendor_id        = $vendor_id;
		$this->withdraw_amount  = $withdraw_amount;
		$this->currency         = get_woocommerce_currency();
		$this->transaction_mode = $transaction_mode;

		$r = Tchin_Vendeurs::creer( 'wcfm', (int) $withdrawal_id, (int) $vendor_id, (float) $withdraw_amount );
		if ( is_wp_error( $r ) ) {
			return array( array( 'message' => $r->get_error_message() ) );
		}
		global $WCFMmp;
		if ( isset( $WCFMmp->wcfmmp_withdraw ) ) {
			$WCFMmp->wcfmmp_withdraw->wcfmmp_update_withdrawal_meta( $withdrawal_id, 'withdraw_amount', $withdraw_amount );
			$WCFMmp->wcfmmp_withdraw->wcfmmp_update_withdrawal_meta( $withdrawal_id, 'currency', $this->currency );
			$WCFMmp->wcfmmp_withdraw->wcfmmp_update_withdrawal_meta( $withdrawal_id, 'tchin_token', $r->token );
		}
		return array( 'status' => true, 'message' => __( 'Lien Tchin envoyé au vendeur : il choisit où recevoir.', 'tchin-woocommerce' ) );
	}
}
