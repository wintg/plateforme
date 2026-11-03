<?php
/**
 * Les mises à jour de Tchin, comme pour les autres extensions : WordPress voit la nouvelle version (Extensions, Mises à
 * jour, « Activer les mises à jour auto »), montre ses nouveautés, et l'installe en un clic.
 *
 * La version publiée est décrite par https://doc.wintg.group/telechargements/tchin/info.json : son numéro, son
 * archive, l'empreinte SHA-256 de l'archive et une signature Ed25519 de « tchin|version|empreinte ». Avant
 * d'installer, l'archive téléchargée est vérifiée : son empreinte doit être celle annoncée, et la signature doit
 * venir de la clé de Wintg (sa partie publique est ci-dessous, la partie privée ne quitte pas le serveur de Wintg).
 * Une archive changée en route, ou un fichier info.json changé sans la clé, est refusé.
 *
 * Absent de la version publiée sur wordpress.org : c'est alors wordpress.org qui fait les mises à jour.
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Maj {

	const SLUG       = 'tchin';
	const URL_INFO   = 'https://doc.wintg.group/telechargements/tchin/info.json';
	const URL_ARCHIV = 'https://doc.wintg.group/telechargements/tchin/';
	const CLE_PUBLIQ = 'G86W6+iQFo+wLaTYnaOLGBN/to8QxMWhmkkoissW3CY=';
	const CACHE      = 'tchin_maj_info';

	public static function brancher() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'verifier' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'details' ), 20, 3 );
		add_filter( 'upgrader_pre_download', array( __CLASS__, 'telecharger' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'apres' ), 10, 2 );
	}

	private static function base() {
		return plugin_basename( TCHIN_FICHIER );
	}

	/** La description de la dernière version (gardée 6 heures), ou null. */
	public static function info( $forcer = false ) {
		$i = $forcer ? false : get_site_transient( self::CACHE );
		if ( false === $i ) {
			$r = wp_remote_get( self::URL_INFO, array( 'timeout' => 10, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json' ) ) );
			$i = array();
			if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
				$j = json_decode( (string) wp_remote_retrieve_body( $r ), true );
				if ( is_array( $j ) && self::valide( $j ) ) {
					$i = $j;
				}
			}
			set_site_transient( self::CACHE, $i, $i ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		}
		return $i ? $i : null;
	}

	/** Une description bien formée, dont l'archive est chez Wintg et dont la signature est bonne. */
	private static function valide( array $j ) {
		foreach ( array( 'version', 'package', 'sha256', 'signature' ) as $cle ) {
			if ( empty( $j[ $cle ] ) || ! is_string( $j[ $cle ] ) ) {
				return false;
			}
		}
		if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $j['version'] ) || ! preg_match( '/^[a-f0-9]{64}$/', $j['sha256'] ) ) {
			return false;
		}
		if ( 0 !== strpos( $j['package'], self::URL_ARCHIV ) ) {
			return false;
		}
		return self::signature_bonne( $j['version'], $j['sha256'], $j['signature'] );
	}

	private static function signature_bonne( $version, $sha256, $signature ) {
		if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
			return false;
		}
		$sig = base64_decode( $signature, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$cle = base64_decode( self::CLE_PUBLIQ, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $sig || false === $cle || 64 !== strlen( $sig ) ) {
			return false;
		}
		try {
			return sodium_crypto_sign_verify_detached( $sig, 'tchin|' . $version . '|' . $sha256, $cle );
		} catch ( Exception $e ) {
			return false;
		}
	}

	/** La liste des mises à jour de WordPress : la nouvelle version si elle existe (sinon « à jour », pour l'auto). */
	public static function verifier( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$i = self::info();
		if ( ! $i ) {
			return $transient;
		}
		$objet = (object) array(
			'id'            => self::URL_ARCHIV,
			'slug'          => self::SLUG,
			'plugin'        => self::base(),
			'new_version'   => $i['version'],
			'url'           => 'https://doc.wintg.group/tchin/woocommerce/',
			'package'       => $i['package'],
			'tested'        => isset( $i['tested'] ) ? (string) $i['tested'] : '',
			'requires'      => isset( $i['requires'] ) ? (string) $i['requires'] : '',
			'requires_php'  => isset( $i['requires_php'] ) ? (string) $i['requires_php'] : '',
			'icons'         => array( 'svg' => TCHIN_URL . 'assets/images/tchin.svg' ),
		);
		if ( version_compare( $i['version'], TCHIN_VERSION, '>' ) ) {
			$transient->response[ self::base() ] = $objet;
		} else {
			$transient->no_update[ self::base() ] = $objet;
		}
		return $transient;
	}

	/** La fenêtre « Voir les détails » : la description, l'installation et les nouveautés. */
	public static function details( $resultat, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || self::SLUG !== $args->slug ) {
			return $resultat;
		}
		$i = self::info();
		if ( ! $i ) {
			return $resultat;
		}
		$sections = array();
		foreach ( array( 'description', 'installation', 'changelog' ) as $cle ) {
			if ( ! empty( $i['sections'][ $cle ] ) ) {
				$sections[ $cle ] = wp_kses_post( (string) $i['sections'][ $cle ] );
			}
		}
		return (object) array(
			'name'          => 'Tchin',
			'slug'          => self::SLUG,
			'version'       => $i['version'],
			'author'        => '<a href="https://tchin.tech">Wintg</a>',
			'homepage'      => 'https://doc.wintg.group/tchin/woocommerce/',
			'requires'      => isset( $i['requires'] ) ? (string) $i['requires'] : '',
			'tested'        => isset( $i['tested'] ) ? (string) $i['tested'] : '',
			'requires_php'  => isset( $i['requires_php'] ) ? (string) $i['requires_php'] : '',
			'last_updated'  => isset( $i['date'] ) ? (string) $i['date'] : '',
			'download_link' => $i['package'],
			'sections'      => $sections,
		);
	}

	/**
	 * Avant l'installation : notre archive est téléchargée ici et vérifiée (empreinte et signature). Les archives
	 * des autres extensions ne passent pas par là.
	 */
	public static function telecharger( $reponse, $package, $upgrader, $extra = array() ) {
		if ( false !== $reponse || ! is_string( $package ) || 0 !== strpos( $package, self::URL_ARCHIV ) ) {
			return $reponse;
		}
		$i = self::info( true );
		if ( ! $i || $i['package'] !== $package ) {
			return new WP_Error( 'tchin_maj', __( 'La mise à jour de Tchin n’a pas pu être vérifiée : réessayez plus tard.', 'tchin' ) );
		}
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$fichier = download_url( $package, 120 );
		if ( is_wp_error( $fichier ) ) {
			return $fichier;
		}
		if ( ! hash_equals( $i['sha256'], (string) hash_file( 'sha256', $fichier ) ) || ! self::signature_bonne( $i['version'], $i['sha256'], $i['signature'] ) ) {
			wp_delete_file( $fichier );
			Tchin_Options::journal( 'Mise à jour refusée : l’archive téléchargée ne correspond pas à celle signée par Wintg.', 'error' );
			return new WP_Error( 'tchin_maj', __( 'La mise à jour de Tchin a été refusée : l’archive ne correspond pas à celle signée par Wintg.', 'tchin' ) );
		}
		return $fichier;
	}

	/** Après une mise à jour : la description sera relue. */
	public static function apres( $upgrader, $extra ) {
		if ( isset( $extra['type'], $extra['plugins'] ) && 'plugin' === $extra['type'] && in_array( self::base(), (array) $extra['plugins'], true ) ) {
			delete_site_transient( self::CACHE );
		}
	}
}
