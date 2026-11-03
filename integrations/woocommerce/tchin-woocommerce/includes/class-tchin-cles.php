<?php
/**
 * La clé secrète de l'application Tchin, chiffrée dans la base de WordPress.
 *
 * Une copie de la base (sauvegarde volée, export) ne suffit pas à la lire : la clé de chiffrement est tirée des
 * « salts » de wp-config.php, qui ne sont pas dans la base. Libsodium (PHP 7.2 et après) ; sinon AES-256-GCM.
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Cles {

	const PREFIXE_SODIUM  = 'tchin:s1:';
	const PREFIXE_OPENSSL = 'tchin:o1:';

	/** La clé de chiffrement : 32 octets, propres à ce site. */
	private static function cle() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|tchin-woocommerce', true );
	}

	public static function chiffrer( $clair ) {
		$clair = (string) $clair;
		if ( '' === $clair ) {
			return '';
		}
		if ( function_exists( 'sodium_crypto_secretbox' ) ) {
			$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			return self::PREFIXE_SODIUM . base64_encode( $nonce . sodium_crypto_secretbox( $clair, $nonce, self::cle() ) );
		}
		if ( function_exists( 'openssl_encrypt' ) ) {
			$iv     = random_bytes( 12 );
			$tag    = '';
			$chiffre = openssl_encrypt( $clair, 'aes-256-gcm', self::cle(), OPENSSL_RAW_DATA, $iv, $tag );
			if ( false !== $chiffre ) {
				return self::PREFIXE_OPENSSL . base64_encode( $iv . $tag . $chiffre );
			}
		}
		return $clair; // Ni sodium ni openssl (très rare) : gardée telle quelle, comme le font WooCommerce et ses modules.
	}

	public static function dechiffrer( $valeur ) {
		$valeur = (string) $valeur;
		if ( 0 === strpos( $valeur, self::PREFIXE_SODIUM ) && function_exists( 'sodium_crypto_secretbox_open' ) ) {
			$brut = base64_decode( substr( $valeur, strlen( self::PREFIXE_SODIUM ) ), true );
			if ( false === $brut || strlen( $brut ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
				return '';
			}
			$clair = sodium_crypto_secretbox_open( substr( $brut, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $brut, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), self::cle() );
			return false === $clair ? '' : $clair;
		}
		if ( 0 === strpos( $valeur, self::PREFIXE_OPENSSL ) && function_exists( 'openssl_decrypt' ) ) {
			$brut = base64_decode( substr( $valeur, strlen( self::PREFIXE_OPENSSL ) ), true );
			if ( false === $brut || strlen( $brut ) <= 28 ) {
				return '';
			}
			$clair = openssl_decrypt( substr( $brut, 28 ), 'aes-256-gcm', self::cle(), OPENSSL_RAW_DATA, substr( $brut, 0, 12 ), substr( $brut, 12, 16 ) );
			return false === $clair ? '' : $clair;
		}
		return $valeur;
	}

	/** tchin_sk_AbCd… → tchin_sk_AbCd••••wxyz (pour l'écran des réglages et les journaux). */
	public static function masquer( $cle ) {
		$cle = (string) $cle;
		if ( strlen( $cle ) < 16 ) {
			return '' === $cle ? '' : '••••';
		}
		return substr( $cle, 0, 13 ) . '••••' . substr( $cle, -4 );
	}
}
