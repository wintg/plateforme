<?php
/**
 * Les réglages de Tchin, communs à WordPress et à WooCommerce : leur lecture, leur enregistrement (chaque champ
 * validé), et ce qui en découle (les clés, le mode, l'apparence de la feuille, le logo, l'adresse du webhook).
 *
 * Ils sont gardés dans l'option « tchin_reglages ». La passerelle de WooCommerce lit et écrit la même option (elle
 * active ou désactive Tchin depuis sa liste des moyens de paiement). Les boutiques qui avaient « Tchin pour
 * WooCommerce » 1.0 retrouvent leurs réglages : ils sont copiés une fois depuis « woocommerce_tchin_settings », que
 * l'ancienne extension efface quand on la supprime (ce qui ne touche donc plus aux réglages de Tchin).
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Options {

	const OPTION   = 'tchin_reglages';
	const ANCIENNE = 'woocommerce_tchin_settings';
	const MINIMUM  = 100;
	const MAXIMUM  = 100000000;

	/** Les valeurs par défaut. */
	public static function defauts() {
		return array(
			'enabled'      => 'no',
			'mode'         => 'test',
			'cle_publique' => '',
			'cle_secrete'  => '',
			// Les textes ne sont traduits qu'à partir de « init » (WordPress le demande) : rien ne les lit avant.
			'title'        => did_action( 'init' ) ? __( 'Mobile Money, crypto ou compte Tchin', 'tchin' ) : '',
			'description'  => did_action( 'init' ) ? __( 'Payez avec Yas, Moov, MTN, Orange Money ou Celtiis Cash, en crypto (USDT, TRX, BNB, SOL, GRAM) ou avec votre compte Tchin. Le paiement s’ouvre ici, sans quitter la boutique.', 'tchin' ) : '',
			'couleur'      => '',
			'accent'       => '',
			'panneau'      => '',
			'logo'         => 'orange',
			'retraits'     => 'no',
			'journal'      => 'no',
		);
	}

	/** Une seule fois : les réglages de « Tchin pour WooCommerce » 1.0 deviennent ceux de Tchin. */
	public static function migrer() {
		if ( false !== get_option( self::OPTION, false ) ) {
			return;
		}
		$ancienne = get_option( self::ANCIENNE, array() );
		add_option( self::OPTION, is_array( $ancienne ) ? $ancienne : array(), '', true );
	}

	public static function tout() {
		$r = get_option( self::OPTION, array() );
		return array_merge( self::defauts(), is_array( $r ) ? $r : array() );
	}

	public static function get( $cle ) {
		$t = self::tout();
		return isset( $t[ $cle ] ) ? $t[ $cle ] : '';
	}

	/** Qui peut régler Tchin : les gestionnaires de la boutique avec WooCommerce, sinon les administrateurs. */
	public static function capacite() {
		return class_exists( 'WooCommerce' ) ? 'manage_woocommerce' : 'manage_options';
	}

	// ------------------------------------------------------------------ l'enregistrement

	/**
	 * Valide ce que la page des réglages envoie et l'enregistre. Ce qui est faux n'est pas changé et rend un message.
	 *
	 * @return string[] Les messages d'erreur (vide : tout est enregistré).
	 */
	public static function enregistrer( array $post ) {
		$avant   = self::tout();
		$apres   = $avant;
		$erreurs = array();
		$v       = static function ( $cle ) use ( $post ) {
			return isset( $post[ $cle ] ) ? trim( (string) $post[ $cle ] ) : '';
		};

		$apres['journal'] = isset( $post['journal'] ) ? 'yes' : 'no';
		// La caisse : gardée telle quelle si la page ne la montre pas (WordPress sans WooCommerce).
		if ( isset( $post['enabled_vu'] ) ) {
			$apres['enabled'] = isset( $post['enabled'] ) ? 'yes' : 'no';
		}
		// Les retraits des vendeurs : gardés tels quels si la page ne les montre pas (pas de place de marché).
		if ( isset( $post['retraits_vu'] ) ) {
			$apres['retraits'] = isset( $post['retraits'] ) ? 'yes' : 'no';
		}
		$apres['mode'] = 'live' === $v( 'mode' ) ? 'live' : 'test';
		$apres['logo'] = in_array( $v( 'logo' ), array( 'orange', 'noir', 'accent', 'aucun' ), true ) ? $v( 'logo' ) : 'orange';

		$pk = sanitize_text_field( $v( 'cle_publique' ) );
		if ( '' === $pk || 0 === strpos( $pk, 'tchin_pk_' ) ) {
			$apres['cle_publique'] = $pk;
		} else {
			$erreurs[] = __( 'La clé publique commence par tchin_pk_ : elle n’a pas été changée.', 'tchin' );
		}
		$sk = $v( 'cle_secrete' );
		if ( '' !== $sk ) {
			if ( 0 === strpos( $sk, 'tchin_sk_' ) && strlen( $sk ) <= 200 ) {
				$apres['cle_secrete'] = Tchin_Cles::chiffrer( $sk );
			} else {
				$erreurs[] = __( 'La clé secrète commence par tchin_sk_ : elle n’a pas été changée.', 'tchin' );
			}
		}

		foreach ( array( 'couleur', 'accent', 'panneau' ) as $cle ) {
			$c = strtoupper( $v( $cle ) );
			if ( '' === $c ) {
				$apres[ $cle ] = '';
			} elseif ( preg_match( '/^#?[0-9A-F]{6}$/', $c ) ) {
				$apres[ $cle ] = '#' . ltrim( $c, '#' );
			} else {
				$erreurs[] = __( 'Une couleur s’écrit #RRGGBB, par exemple #0B6E4F : elle n’a pas été changée.', 'tchin' );
			}
		}

		$titre = sanitize_text_field( $v( 'title' ) );
		$apres['title']       = '' !== $titre ? mb_substr( $titre, 0, 80 ) : $avant['title'];
		$apres['description'] = mb_substr( sanitize_textarea_field( $v( 'description' ) ), 0, 500 );

		update_option( self::OPTION, $apres );
		return array_values( array_unique( $erreurs ) );
	}

	// ------------------------------------------------------------------ ce qui en découle

	public static function cle_secrete() {
		return Tchin_Cles::dechiffrer( (string) self::get( 'cle_secrete' ) );
	}

	public static function api() {
		return new Tchin_Api( (string) self::get( 'cle_publique' ), self::cle_secrete() );
	}

	public static function mode() {
		return 'live' === self::get( 'mode' ) ? 'live' : 'test';
	}

	/** L'adresse du webhook : l'API REST de WordPress (avec ou sans WooCommerce). */
	public static function url_webhook() {
		return rest_url( 'tchin/v1/webhook' );
	}

	/** L'apparence choisie, telle que TchinPay.open la reçoit (seulement ce qui change de Tchin). */
	public static function apparence() {
		$a = array();
		foreach ( array( 'couleur', 'accent', 'panneau' ) as $cle ) {
			$v = strtoupper( (string) self::get( $cle ) );
			if ( preg_match( '/^#[0-9A-F]{6}$/', $v ) ) {
				$a[ $cle ] = $v;
			}
		}
		if ( in_array( self::logo(), array( 'noir', 'accent', 'aucun' ), true ) ) {
			$a['logo'] = self::logo();
		}
		return $a;
	}

	public static function logo() {
		$logo = (string) self::get( 'logo' );
		return in_array( $logo, array( 'orange', 'noir', 'accent', 'aucun' ), true ) ? $logo : 'orange';
	}

	/** Le texte lisible sur une couleur : encre (#161616) ou crème (#FDF6EC), celui qui contraste le plus. */
	public static function texte_sur( $hex ) {
		$c = array_map( 'hexdec', str_split( ltrim( (string) $hex, '#' ), 2 ) );
		$l = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $poids ) {
			$x  = ( isset( $c[ $i ] ) ? $c[ $i ] : 0 ) / 255;
			$l += $poids * ( $x <= 0.03928 ? $x / 12.92 : pow( ( $x + 0.055 ) / 1.055, 2.4 ) );
		}
		return ( $l + 0.05 ) / 0.058 > 0.98 / ( $l + 0.05 ) ? '#161616' : '#FDF6EC';
	}

	/** La couleur des boutons de la page (sinon l'accent, sinon l'orange de Tchin). */
	public static function couleur_bouton() {
		$a = self::apparence();
		return isset( $a['couleur'] ) ? $a['couleur'] : ( isset( $a['accent'] ) ? $a['accent'] : '#E17A21' );
	}

	/** Le logo complet de Tchin (symbole et nom) : orange (fonds clairs) ou noir. */
	public static function logo_complet( $variante = 'orange' ) {
		return TCHIN_URL . 'assets/images/' . ( 'noir' === $variante ? 'tchin-logo-noir.svg' : 'tchin-logo-orange.svg' );
	}

	/** Le logo à afficher : une image, ou (à la couleur d'accent) une forme découpée dans le logo. Vide si masqué. */
	public static function logo_html( $classe ) {
		$logo = self::logo();
		if ( 'aucun' === $logo ) {
			return '';
		}
		if ( 'accent' === $logo ) {
			$a = self::apparence();
			$c = isset( $a['accent'] ) ? $a['accent'] : '#E17A21';
			return '<span class="' . esc_attr( $classe ) . ' tchin-wc-logo-masque" style="--tchin-wc-logo:url(' . esc_url( self::logo_complet( 'noir' ) ) . ');background-color:' . esc_attr( $c ) . '" role="img" aria-label="Tchin"></span>';
		}
		return '<img class="' . esc_attr( $classe ) . '" src="' . esc_url( self::logo_complet( $logo ) ) . '" alt="" width="112" height="30">';
	}

	public static function logos() {
		return array(
			'Yas'          => 'yas.jpg',
			'Moov'         => 'moov.png',
			'MTN'          => 'mtn.jpg',
			'Orange Money' => 'orange-money.jpg',
			'USDT'         => 'usdt.svg',
		);
	}

	/** Les pastilles des réseaux acceptés. */
	public static function pastilles() {
		$html = '<span class="tchin-wc-logos">';
		foreach ( self::logos() as $nom => $fichier ) {
			$html .= '<img src="' . esc_url( TCHIN_URL . 'assets/images/' . $fichier ) . '" alt="' . esc_attr( $nom ) . '" title="' . esc_attr( $nom ) . '" width="24" height="24" loading="lazy">';
		}
		return $html . '</span>';
	}

	/** Le nom lisible d'un moyen de paiement de Tchin (son code : moov-togo, crypto-usdt, tchin…). */
	public static function nom_moyen( $code ) {
		$noms = array(
			't-money-togo'         => 'Yas (Togo)',
			'moov-togo'            => 'Moov (Togo)',
			'mtn-benin'            => 'MTN (Bénin)',
			'moov-benin'           => 'Moov (Bénin)',
			'celtiis-benin'        => 'Celtiis Cash (Bénin)',
			'orange-money-burkina' => 'Orange Money (Burkina Faso)',
			'moov-burkina'         => 'Moov (Burkina Faso)',
			'tchin'                => __( 'compte Tchin', 'tchin' ),
		);
		if ( isset( $noms[ $code ] ) ) {
			return $noms[ $code ];
		}
		if ( 0 === strpos( $code, 'crypto-' ) ) {
			return strtoupper( substr( $code, 7 ) ) . ' (crypto)';
		}
		return $code;
	}

	/** Le journal (WooCommerce › État › Journaux, source « tchin », ou le journal de PHP sans WooCommerce). */
	public static function journal( $message, $niveau = 'info' ) {
		if ( 'error' !== $niveau && 'yes' !== self::get( 'journal' ) ) {
			return;
		}
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( $niveau, $message, array( 'source' => 'tchin' ) );
		} else {
			error_log( '[Tchin] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	/** Le kit tchin-pay.js de Tchin, avec un numéro qui change chaque jour (ses mises à jour ne restent pas en cache). */
	public static function charger_kit() {
		wp_enqueue_script( 'tchin-pay', 'https://tchin.tech/js/tchin-pay.js', array(), gmdate( 'Ymd' ), true );
	}
}
