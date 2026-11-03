<?php
/**
 * Le webhook de Tchin : https://votre-site/wp-json/tchin/v1/webhook (avec ou sans WooCommerce). L'ancienne adresse
 * de WooCommerce (/wc-api/tchin_webhook/) reste ouverte pour les paiements créés avec la version 1.0.
 *
 * 1. La signature (HMAC-SHA256, clé secrète, 10 minutes au plus) : sinon 401, rien n'est fait.
 * 2. Un paiement : relu CHEZ TCHIN (le contenu du webhook ne suffit jamais), puis la commande WooCommerce ou le
 *    paiement d'un bouton est validé, une seule fois.
 * 3. Un lien de retrait d'un vendeur (kind = payout_link, Dokan ou WCFM) : son état est noté. Tchin ne fait pas de
 *    remboursement : un paiement validé est définitif.
 * La réponse part vite (200), Tchin réessaie sinon.
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Webhook {

	public static function brancher() {
		add_action( 'rest_api_init', array( __CLASS__, 'route' ) );
		add_action( 'woocommerce_api_tchin_webhook', array( __CLASS__, 'depuis_woocommerce' ) );
	}

	public static function route() {
		register_rest_route(
			'tchin/v1',
			'/webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'depuis_rest' ),
				'permission_callback' => '__return_true', // signé par Tchin : la signature est vérifiée plus bas
			)
		);
	}

	public static function depuis_rest( WP_REST_Request $requete ) {
		$data = $requete->get_param( 'data' ); // déjà sans les barres obliques ajoutées par WordPress
		$code = self::traiter( is_array( $data ) ? $data : array() );
		return new WP_REST_Response( array( 'ok' => 200 === $code ), $code );
	}

	public static function depuis_woocommerce() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_send_json( array( 'ok' => false, 'message' => 'POST attendu.' ), 405 );
		}
		// Le webhook est signé par Tchin : il n'y a pas de jeton WordPress à vérifier ici.
		$data = isset( $_POST['data'] ) && is_array( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$code = self::traiter( $data );
		wp_send_json( array( 'ok' => 200 === $code ), $code );
	}

	/** @return int Le code de réponse : 200, ou 401 si la signature est absente, fausse ou trop ancienne. */
	private static function traiter( array $data ) {
		if ( ! Tchin_Signature::valide( $data, Tchin_Options::cle_secrete() ) ) {
			Tchin_Options::journal( 'Webhook refusé : signature absente, fausse ou trop ancienne.', 'warning' );
			return 401;
		}
		$genre = isset( $data['kind'] ) ? sanitize_key( (string) $data['kind'] ) : '';
		if ( 'payout_link' === $genre ) {
			if ( class_exists( 'Tchin_Vendeurs' ) ) {
				Tchin_Vendeurs::webhook( $data );
			}
		} elseif ( '' === $genre ) {
			self::paiement( $data );
		}
		return 200;
	}

	private static function paiement( array $data ) {
		$token = isset( $data['reference'] ) ? sanitize_text_field( (string) $data['reference'] ) : '';
		// Une commande WooCommerce ?
		if ( class_exists( 'Tchin_Commandes' ) ) {
			$commande = Tchin_Commandes::par_token( $token );
			if ( $commande ) {
				$r = Tchin_Commandes::synchroniser( $commande, 'webhook' );
				Tchin_Options::journal( 'Webhook commande #' . $commande->get_id() . ' : ' . ( is_wp_error( $r ) ? $r->get_error_message() : $r ) . '.' );
				return;
			}
		}
		// Le paiement d'un bouton Tchin ?
		$paiement = Tchin_Boutons::par_token( $token );
		if ( $paiement ) {
			$r = Tchin_Boutons::synchroniser( $paiement, 'webhook' );
			Tchin_Options::journal( 'Webhook paiement #' . $paiement->id . ' : ' . ( is_wp_error( $r ) ? $r->get_error_message() : $r ) . '.' );
			return;
		}
		Tchin_Options::journal( 'Webhook pour un paiement inconnu de ce site (' . $token . ') : ignoré.' );
	}
}
