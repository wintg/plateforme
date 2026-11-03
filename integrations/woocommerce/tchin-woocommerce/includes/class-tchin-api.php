<?php
/**
 * L'API de Tchin (https://tchin.tech/api/v1), appelée par le serveur de la boutique seulement.
 *
 * Les clés ne sortent jamais de ce serveur ; la page du client ne reçoit que le token du paiement.
 * Chaque réponse est soit le tableau JSON de Tchin (« success » vrai), soit une WP_Error avec le message de Tchin.
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Api {

	const BASE = 'https://tchin.tech/api/v1';

	/** @var string */
	private $publique;

	/** @var string */
	private $secrete;

	public function __construct( $publique, $secrete ) {
		$this->publique = trim( (string) $publique );
		$this->secrete  = trim( (string) $secrete );
	}

	public function prete() {
		return 0 === strpos( $this->publique, 'tchin_pk_' ) && 0 === strpos( $this->secrete, 'tchin_sk_' );
	}

	/** POST /payments : rend token et payment_url. */
	public function creer_paiement( array $champs ) {
		return $this->appel( 'POST', '/payments', $champs );
	}

	/** GET /payments/{token}/status : l'état, lu à la source. */
	public function etat_paiement( $token ) {
		if ( ! preg_match( '/^[a-z0-9]{8,32}$/i', (string) $token ) ) {
			return new WP_Error( 'tchin_token', __( 'Token de paiement invalide.', 'tchin-woocommerce' ) );
		}
		return $this->appel( 'GET', '/payments/' . rawurlencode( $token ) . '/status' );
	}

	/** GET /methods : les moyens ouverts et les réglages de l'application (sert aussi à tester les clés). */
	public function moyens() {
		return $this->appel( 'GET', '/methods' );
	}

	/** POST /payouts/links : un versement au choix du client (sert aux remboursements). */
	public function creer_versement( array $champs ) {
		return $this->appel( 'POST', '/payouts/links', $champs );
	}

	/** Annule un lien de retrait encore ouvert (rien n'a été envoyé). */
	public function annuler_versement( $token ) {
		if ( ! preg_match( '/^[a-z0-9]{10,24}$/i', (string) $token ) ) {
			return new WP_Error( 'tchin_token', __( 'Token de lien invalide.', 'tchin-woocommerce' ) );
		}
		return $this->appel( 'POST', '/payouts/links/' . rawurlencode( $token ) . '/cancel' );
	}

	private function appel( $methode, $chemin, array $corps = array() ) {
		if ( ! $this->prete() ) {
			return new WP_Error( 'tchin_cles', __( 'Les clés Tchin ne sont pas renseignées (WooCommerce › Réglages › Paiements › Tchin).', 'tchin-woocommerce' ) );
		}
		$args = array(
			'method'      => $methode,
			'timeout'     => 30,
			'redirection' => 0,
			'sslverify'   => true,
			'user-agent'  => 'TchinWooCommerce/' . TCHIN_WC_VERSION . '; ' . home_url( '/' ),
			'headers'     => array(
				'TCHIN-PUBLIC-KEY'  => $this->publique,
				'TCHIN-PRIVATE-KEY' => $this->secrete,
				'Accept'            => 'application/json',
			),
		);
		if ( 'POST' === $methode ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( (object) $corps );
		}

		$reponse = wp_remote_request( self::BASE . $chemin, $args );
		if ( is_wp_error( $reponse ) ) {
			Tchin_Commandes::journal( 'Tchin injoignable (' . $methode . ' ' . $chemin . ') : ' . $reponse->get_error_message(), 'warning' );
			return new WP_Error( 'tchin_reseau', __( 'Tchin ne répond pas pour le moment. Réessayez dans un instant.', 'tchin-woocommerce' ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $reponse );
		$json = json_decode( (string) wp_remote_retrieve_body( $reponse ), true );
		if ( $code >= 200 && $code < 300 && is_array( $json ) && ! empty( $json['success'] ) ) {
			return $json;
		}

		$message = is_array( $json ) && ! empty( $json['message'] ) ? (string) $json['message'] : sprintf( /* translators: %d: code HTTP */ __( 'Réponse inattendue de Tchin (HTTP %d).', 'tchin-woocommerce' ), $code );
		Tchin_Commandes::journal( 'Tchin a refusé ' . $methode . ' ' . $chemin . ' (HTTP ' . $code . ') : ' . $message, 'notice' );
		return new WP_Error( 'tchin_http_' . $code, $message, array( 'statut' => $code ) );
	}
}
