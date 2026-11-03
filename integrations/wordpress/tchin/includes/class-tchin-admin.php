<?php
/**
 * Tchin dans l'administration : le menu « Tchin », l'enregistrement de la page (jeton WordPress, droits vérifiés),
 * « Tester la connexion », « Chercher une mise à jour », les messages, et les liens de la liste des extensions.
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Admin {

	const PAGE = 'toplevel_page_tchin';

	public static function brancher() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'scripts' ) );
		add_action( 'admin_post_tchin_reglages', array( __CLASS__, 'enregistrer' ) );
		add_action( 'admin_post_tchin_maj', array( __CLASS__, 'chercher_maj' ) );
		add_action( 'wp_ajax_tchin_tester', array( __CLASS__, 'tester' ) );
		add_action( 'admin_notices', array( __CLASS__, 'avis' ) );
		add_action( 'admin_init', array( __CLASS__, 'vers_la_page' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'sans_avis_des_autres' ), 1000 );
		add_filter( 'plugin_action_links_' . plugin_basename( TCHIN_FICHIER ), array( __CLASS__, 'liens' ) );
	}

	public static function menu() {
		$icone = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="#A7AAAD" d="M12 3c5 0 9 1.6 9 3.6v2.1c0 2-4 3.6-9 3.6S3 10.7 3 8.7V6.6C3 4.6 7 3 12 3zm-9 9.5c1.6 1.4 5 2.3 9 2.3s7.4-.9 9-2.3v2.3c0 2-4 3.6-9 3.6s-9-1.6-9-3.6v-2.3z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		add_menu_page( 'Tchin', 'Tchin', Tchin_Options::capacite(), 'tchin', array( 'Tchin_Reglages', 'afficher' ), $icone, 56 );
	}

	public static function scripts( $ecran ) {
		if ( self::PAGE !== $ecran ) {
			return;
		}
		wp_enqueue_style( 'tchin-admin', TCHIN_URL . 'assets/css/tchin-admin.css', array(), tchin_version( 'assets/css/tchin-admin.css' ) );
		wp_enqueue_script( 'tchin-admin', TCHIN_URL . 'assets/js/tchin-admin.js', array(), tchin_version( 'assets/js/tchin-admin.js' ), true );
		wp_localize_script(
			'tchin-admin',
			'tchinAdmin',
			array(
				'ajax'           => admin_url( 'admin-ajax.php' ),
				'jeton'          => wp_create_nonce( 'tchin-tester' ),
				'test'           => __( 'Connexion à Tchin…', 'tchin' ),
				'reseau'         => __( 'Tchin n’a pas répondu : vérifiez la connexion du serveur.', 'tchin' ),
				'copie'          => __( 'Copié', 'tchin' ),
				'enregistrement' => __( 'Enregistrement…', 'tchin' ),
				'couleurTchin'   => __( 'Couleur de Tchin', 'tchin' ),
				'commeBoutons'   => __( 'Comme les boutons', 'tchin' ),
			)
		);
	}

	private static function dire( array $avis ) {
		set_transient( 'tchin_avis_' . get_current_user_id(), $avis, 120 );
	}

	/** Le formulaire de la page : chaque champ est validé par Tchin_Options::enregistrer(). */
	public static function enregistrer() {
		if ( ! current_user_can( Tchin_Options::capacite() ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'tchin' ), 403 );
		}
		check_admin_referer( 'tchin-reglages', 'tchin_jeton' );
		$post    = isset( $_POST['tchin'] ) && is_array( $_POST['tchin'] ) ? wp_unslash( $_POST['tchin'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validé champ par champ dans enregistrer()
		$erreurs = Tchin_Options::enregistrer( array_map( 'strval', array_filter( $post, 'is_scalar' ) ) );
		$avis    = array();
		foreach ( $erreurs as $e ) {
			$avis[] = array( 'erreur', $e );
		}
		$avis[] = array( 'bon', $erreurs ? __( 'Le reste est enregistré.', 'tchin' ) : __( 'Réglages enregistrés.', 'tchin' ) );
		self::dire( $avis );
		wp_safe_redirect( admin_url( 'admin.php?page=tchin' ) );
		exit;
	}

	/** « Chercher une mise à jour » : relit la dernière version chez Wintg, tout de suite. */
	public static function chercher_maj() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'tchin' ), 403 );
		}
		check_admin_referer( 'tchin-maj', 'tchin_jeton' );
		$i = class_exists( 'Tchin_Maj' ) ? Tchin_Maj::info( true ) : null;
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		if ( ! class_exists( 'Tchin_Maj' ) ) {
			$avis = array( 'bon', __( 'Les mises à jour de Tchin arrivent par wordpress.org, avec celles des autres extensions.', 'tchin' ) );
		} elseif ( ! $i ) {
			$avis = array( 'erreur', __( 'La dernière version n’a pas pu être lue : réessayez plus tard.', 'tchin' ) );
		} elseif ( version_compare( $i['version'], TCHIN_VERSION, '>' ) ) {
			/* translators: %s: numéro de version */
			$avis = array( 'bon', sprintf( __( 'La version %s est prête : Tableau de bord › Mises à jour, ou Extensions.', 'tchin' ), $i['version'] ) );
		} else {
			/* translators: %s: numéro de version */
			$avis = array( 'bon', sprintf( __( 'Tchin est à jour (version %s).', 'tchin' ), TCHIN_VERSION ) );
		}
		self::dire( array( $avis ) );
		wp_safe_redirect( admin_url( 'admin.php?page=tchin' ) );
		exit;
	}

	/** « Tester la connexion » : lit l'application chez Tchin avec les clés enregistrées. */
	public static function tester() {
		if ( ! current_user_can( Tchin_Options::capacite() ) || ! check_ajax_referer( 'tchin-tester', 'jeton', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Accès refusé.', 'tchin' ) ), 403 );
		}
		$r = Tchin_Options::api()->moyens();
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( array( 'message' => $r->get_error_message() ) );
		}
		$app     = isset( $r['app'] ) && is_array( $r['app'] ) ? $r['app'] : array();
		$accepte = array();
		foreach ( array( 'mobile_money' => __( 'Mobile Money', 'tchin' ), 'crypto' => __( 'crypto', 'tchin' ), 'tchin' => __( 'compte Tchin', 'tchin' ) ) as $k => $nom ) {
			if ( ! empty( $app['accepts'][ $k ] ) ) {
				$accepte[] = $nom;
			}
		}
		$reseaux = 0;
		foreach ( isset( $r['countries'] ) ? (array) $r['countries'] : array() as $pays ) {
			foreach ( isset( $pays['methods'] ) ? (array) $pays['methods'] : array() as $m ) {
				$reseaux += ! empty( $m['available'] ) ? 1 : 0;
			}
		}
		$frais = isset( $app['fees']['payments'] ) && 'customer' === $app['fees']['payments'] ? __( 'frais payés par le client', 'tchin' ) : __( 'frais à votre charge', 'tchin' );
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: moyens acceptés, 2: nombre de réseaux, 3: qui paie les frais */
					__( 'Connecté. Votre application accepte : %1$s · %2$d réseaux Mobile Money ouverts · %3$s.', 'tchin' ),
					$accepte ? implode( ', ', $accepte ) : __( 'aucun moyen coché', 'tchin' ),
					$reseaux,
					$frais
				),
			)
		);
	}

	/** Les messages hors de la page Tchin : l'ancienne extension remplacée, la devise, un retrait non créé. */
	public static function avis() {
		$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ( $ecran && self::PAGE === $ecran->id ) || ! current_user_can( Tchin_Options::capacite() ) ) {
			return;
		}
		$page = esc_url( admin_url( 'admin.php?page=tchin' ) );
		if ( get_option( 'tchin_ancienne_remplacee' ) && current_user_can( 'activate_plugins' ) ) {
			delete_option( 'tchin_ancienne_remplacee' );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Tchin remplace « Tchin pour WooCommerce », qui a été désactivée : vos clés, vos couleurs et vos commandes sont gardées. Vous pouvez supprimer l’ancienne extension.', 'tchin' ) . ' <a href="' . $page . '">' . esc_html__( 'Ouvrir Tchin', 'tchin' ) . '</a></p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $page échappé plus haut
		}
		if ( class_exists( 'WooCommerce' ) && 'yes' === Tchin_Options::get( 'enabled' ) && 'XOF' !== get_woocommerce_currency() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Tchin encaisse en franc CFA : passez la devise de la boutique en « Franc CFA (XOF) » (WooCommerce › Réglages › Général), sinon Tchin n’est pas proposé à vos clients.', 'tchin' ) . '</p></div>';
		}
		$cle = 'tchin_avis_' . get_current_user_id();
		$a   = get_transient( $cle );
		if ( is_array( $a ) ) {
			delete_transient( $cle );
			foreach ( $a as $x ) {
				if ( is_array( $x ) && isset( $x[1] ) ) {
					echo '<div class="notice notice-' . ( 'erreur' === $x[0] ? 'error' : 'success' ) . ' is-dismissible"><p><strong>Tchin :</strong> ' . esc_html( $x[1] ) . '</p></div>';
				}
			}
		}
	}

	/** Sur la page Tchin, seuls les messages de Tchin (dans la page) : ni publicités ni avis des autres extensions. */
	public static function sans_avis_des_autres() {
		$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $ecran && self::PAGE === $ecran->id ) {
			foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $crochet ) {
				remove_all_actions( $crochet );
			}
		}
	}

	/** Les réglages de Tchin dans WooCommerce › Paiements mènent à la page Tchin. */
	public static function vers_la_page() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- simple lecture de l'adresse
		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		// phpcs:enable
		if ( 'wc-settings' === $page && 'tchin' === $section && 'GET' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( admin_url( 'admin.php?page=tchin' ) );
			exit;
		}
	}

	/** « Réglages » et « Documentation » sous le nom de l'extension. */
	public static function liens( $liens ) {
		array_unshift(
			$liens,
			'<a href="' . esc_url( admin_url( 'admin.php?page=tchin' ) ) . '">' . esc_html__( 'Réglages', 'tchin' ) . '</a>',
			'<a href="https://doc.wintg.group/tchin/woocommerce/" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'tchin' ) . '</a>'
		);
		return $liens;
	}
}
