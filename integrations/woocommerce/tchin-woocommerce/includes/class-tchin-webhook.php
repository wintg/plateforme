<?php
/**
 * Le webhook de Tchin : https://votre-boutique/wc-api/tchin_webhook/ (ou ?wc-api=tchin_webhook).
 *
 * 1. La signature (HMAC-SHA256, clé secrète, 10 minutes au plus) : sinon 401, rien n'est fait.
 * 2. Un paiement : la commande qui porte ce token est relue CHEZ TCHIN (le contenu du webhook ne suffit jamais à
 *    valider une commande), puis validée une seule fois.
 * 3. Un lien de retrait d'un vendeur (kind = payout_link, Dokan ou WCFM) : son état est noté. Tchin ne fait pas de
 *    remboursement : un paiement validé est définitif.
 * La réponse part vite (200), Tchin réessaie sinon.
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Webhook {

	public static function brancher() {
		add_action( 'woocommerce_api_tchin_webhook', array( __CLASS__, 'recevoir' ) );
	}

	public static function recevoir() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_send_json( array( 'ok' => false, 'message' => 'POST attendu.' ), 405 );
		}
		// Le webhook est signé par Tchin : il n'y a pas de jeton WordPress à vérifier ici.
		$data = isset( $_POST['data'] ) && is_array( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$passerelle = Tchin_Commandes::passerelle();
		if ( ! $passerelle || ! Tchin_Signature::valide( $data, $passerelle->cle_secrete() ) ) {
			Tchin_Commandes::journal( 'Webhook refusé : signature absente, fausse ou trop ancienne.', 'warning' );
			wp_send_json( array( 'ok' => false, 'message' => 'Signature invalide.' ), 401 );
		}

		$genre = isset( $data['kind'] ) ? sanitize_key( (string) $data['kind'] ) : '';
		if ( '' === $genre ) {
			self::paiement( $data );
		} elseif ( 'payout_link' === $genre ) {
			Tchin_Vendeurs::webhook( $data );
		}
		wp_send_json( array( 'ok' => true ), 200 );
	}

	private static function paiement( array $data ) {
		$token    = isset( $data['reference'] ) ? sanitize_text_field( (string) $data['reference'] ) : '';
		$commande = Tchin_Commandes::par_token( $token );
		if ( ! $commande ) {
			Tchin_Commandes::journal( 'Webhook pour un paiement inconnu de cette boutique (' . $token . ') : ignoré.' );
			return;
		}
		$r = Tchin_Commandes::synchroniser( $commande, 'webhook' );
		Tchin_Commandes::journal( 'Webhook commande #' . $commande->get_id() . ' : ' . ( is_wp_error( $r ) ? $r->get_error_message() : $r ) . '.' );
	}
}
