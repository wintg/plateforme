<?php
/**
 * La signature des webhooks de Tchin : HMAC-SHA256, avec la clé secrète, de
 * « timestamp.reference.token.status.amount.net.mode » (les valeurs telles que reçues, un champ absent = vide).
 * Un webhook de plus de 10 minutes est refusé : un message intercepté et rejoué plus tard ne passe pas.
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Signature {

	const FENETRE = 600;

	public static function chaine( array $d ) {
		$parts = array();
		foreach ( array( 'timestamp', 'reference', 'token', 'status', 'amount', 'net', 'mode' ) as $champ ) {
			$parts[] = isset( $d[ $champ ] ) && is_scalar( $d[ $champ ] ) ? (string) $d[ $champ ] : '';
		}
		return implode( '.', $parts );
	}

	/** Vrai seulement si la signature est bonne ET récente. Comparaison à temps constant. */
	public static function valide( array $d, $secrete, $maintenant = null ) {
		$secrete = (string) $secrete;
		$recue   = isset( $d['signature'] ) && is_string( $d['signature'] ) ? $d['signature'] : '';
		$heure   = isset( $d['timestamp'] ) ? (int) $d['timestamp'] : 0;
		if ( '' === $secrete || '' === $recue || $heure <= 0 ) {
			return false;
		}
		$maintenant = null === $maintenant ? time() : (int) $maintenant;
		if ( abs( $maintenant - $heure ) > self::FENETRE ) {
			return false;
		}
		return hash_equals( hash_hmac( 'sha256', self::chaine( $d ), $secrete ), $recue );
	}
}
