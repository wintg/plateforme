<?php
/**
 * Plugin Name:       Tchin
 * Plugin URI:        https://doc.wintg.group/tchin/woocommerce/
 * Description:       Encaissez par Mobile Money (Togo, Bénin, Burkina Faso), crypto et compte Tchin : un bouton de paiement dans vos pages WordPress, et la caisse de WooCommerce. Vos clients paient sans quitter votre site.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Wintg
 * Author URI:        https://tchin.tech
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tchin
 * Domain Path:       /languages
 * Update URI:        https://doc.wintg.group/telechargements/tchin/
 * WC requires at least: 7.6
 * WC tested up to:   11.2
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

// Deux copies de l'extension (un second dossier) : seule la première démarre.
if ( defined( 'TCHIN_VERSION' ) ) {
	return;
}

define( 'TCHIN_VERSION', '1.1.0' );
define( 'TCHIN_FICHIER', __FILE__ );
define( 'TCHIN_DOSSIER', plugin_dir_path( __FILE__ ) );
define( 'TCHIN_URL', plugin_dir_url( __FILE__ ) );

/*
 * Le nouveau stockage des commandes de WooCommerce (HPOS) et la page de commande en blocs : compatibles.
 * Toutes les commandes sont lues et écrites par l'API WC_Order, jamais par les tables.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TCHIN_FICHIER, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TCHIN_FICHIER, true );
		}
	}
);

add_action( 'plugins_loaded', 'tchin_remplacer_ancienne', 1 );
add_action( 'plugins_loaded', 'tchin_demarrer', 11 );
add_action( 'init', 'tchin_langue' );

/**
 * « Tchin pour WooCommerce » 1.0 est remplacée par cette extension : elle ne démarre plus, elle est désactivée, et ses
 * réglages sont repris (Tchin_Options::migrer). Les deux ne tournent jamais ensemble.
 */
function tchin_remplacer_ancienne() {
	if ( ! function_exists( 'tchin_wc_demarrer' ) ) {
		return;
	}
	remove_action( 'plugins_loaded', 'tchin_wc_demarrer', 11 );
	try {
		$fichier = plugin_basename( ( new ReflectionFunction( 'tchin_wc_demarrer' ) )->getFileName() );
	} catch ( ReflectionException $e ) {
		$fichier = 'tchin-woocommerce/tchin-woocommerce.php';
	}
	if ( ! function_exists( 'deactivate_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	deactivate_plugins( $fichier, true );
	update_option( 'tchin_ancienne_remplacee', 1, false );
	delete_transient( 'tchin_planifie' );
}

function tchin_langue() {
	load_plugin_textdomain( 'tchin', false, dirname( plugin_basename( TCHIN_FICHIER ) ) . '/languages' );
}

/** Démarre Tchin : le bouton de paiement partout, la caisse et les retraits des vendeurs si WooCommerce est là. */
function tchin_demarrer() {
	require_once TCHIN_DOSSIER . 'includes/class-tchin-cles.php';
	require_once TCHIN_DOSSIER . 'includes/class-tchin-api.php';
	require_once TCHIN_DOSSIER . 'includes/class-tchin-signature.php';
	require_once TCHIN_DOSSIER . 'includes/class-tchin-options.php';
	require_once TCHIN_DOSSIER . 'includes/class-tchin-boutons.php';
	require_once TCHIN_DOSSIER . 'includes/class-tchin-webhook.php';
	require_once TCHIN_DOSSIER . 'includes/class-tchin-reglages.php';

	Tchin_Options::migrer();
	Tchin_Boutons::brancher();
	Tchin_Webhook::brancher();

	if ( is_admin() ) {
		require_once TCHIN_DOSSIER . 'includes/class-tchin-admin.php';
		Tchin_Admin::brancher();
		add_action( 'admin_init', 'tchin_planifier' );
	}

	// Les mises à jour depuis Wintg (absent de la version de wordpress.org, qui fait elle-même les mises à jour).
	if ( file_exists( TCHIN_DOSSIER . 'includes/class-tchin-maj.php' ) ) {
		require_once TCHIN_DOSSIER . 'includes/class-tchin-maj.php';
		Tchin_Maj::brancher();
	}

	if ( class_exists( 'WC_Payment_Gateway' ) ) {
		tchin_woocommerce();
	}
}

/** La caisse de WooCommerce, et les retraits des vendeurs avec Dokan ou WCFM Marketplace. */
function tchin_woocommerce() {
	require_once TCHIN_DOSSIER . 'includes/class-tchin-commandes.php';
	require_once TCHIN_DOSSIER . 'includes/class-wc-gateway-tchin.php';
	require_once TCHIN_DOSSIER . 'includes/class-tchin-vendeurs.php';

	// Les retraits des vendeurs : seulement avec Dokan ou WCFM Marketplace, et s'ils sont activés dans les réglages.
	Tchin_Vendeurs::brancher();
	Tchin_Commandes::brancher();

	add_filter(
		'woocommerce_payment_gateways',
		static function ( $passerelles ) {
			$passerelles[] = 'WC_Gateway_Tchin';
			return $passerelles;
		}
	);

	/*
	 * La page de commande en blocs (WooCommerce 8.3 et après). Branché directement sur l'enregistrement des moyens :
	 * « woocommerce_blocks_loaded » est déjà passé quand Tchin démarre sur les versions récentes de WooCommerce.
	 */
	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		static function ( $registre ) {
			if ( ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
				return;
			}
			require_once TCHIN_DOSSIER . 'includes/class-tchin-blocks.php';
			$registre->register( new Tchin_Blocks() );
		}
	);

	// Au Togo, au Bénin et au Burkina Faso, il n'y a pas de code postal : la caisse ne le demande pas.
	add_filter( 'woocommerce_get_country_locale', 'tchin_pays' );

	// Le logo de Tchin à la caisse classique a besoin de sa feuille de styles.
	add_action( 'wp_enqueue_scripts', 'tchin_styles_caisse' );
}

/** La version d'un fichier de l'extension : la sienne et la date du fichier, pour qu'une mise à jour ne reste pas en cache. */
function tchin_version( $fichier ) {
	$date = @filemtime( TCHIN_DOSSIER . $fichier ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	return TCHIN_VERSION . ( $date ? '.' . $date : '' );
}

function tchin_styles_caisse() {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		wp_enqueue_style( 'tchin-wc', TCHIN_URL . 'assets/css/tchin.css', array(), tchin_version( 'assets/css/tchin.css' ) );
	}
}

/** Le code postal masqué et facultatif dans les trois pays de Tchin (WooCommerce le demande sinon). */
function tchin_pays( $pays ) {
	foreach ( array( 'TG', 'BJ', 'BF' ) as $code ) {
		$pays[ $code ]['postcode'] = array_merge(
			isset( $pays[ $code ]['postcode'] ) ? $pays[ $code ]['postcode'] : array(),
			array( 'required' => false, 'hidden' => true )
		);
	}
	return $pays;
}

/*
 * La vérification de rattrapage, toutes les 5 minutes : un paiement dont le webhook n'est pas arrivé (serveur en
 * panne, pare-feu, site en local) est quand même mis à jour. Par l'Action Scheduler de WooCommerce s'il est là,
 * sinon par WP-Cron. Revue au plus une fois par heure, et à chaque changement (activation, WooCommerce ajouté ou retiré).
 */
add_filter(
	'cron_schedules',
	static function ( $frequences ) {
		$frequences['tchin_5_minutes'] = array(
			'interval' => 300,
			'display'  => 'Tchin : toutes les 5 minutes',
		);
		return $frequences;
	}
);

function tchin_planifier() {
	$avec_as = function_exists( 'as_has_scheduled_action' );
	$etat    = $avec_as ? 'as' : 'cron';
	if ( get_transient( 'tchin_planifie' ) === $etat ) {
		return;
	}
	if ( $avec_as ) {
		wp_clear_scheduled_hook( 'tchin_rattraper' );
		if ( ! as_has_scheduled_action( 'tchin_rattraper', array(), 'tchin' ) ) {
			as_schedule_recurring_action( time() + 300, 300, 'tchin_rattraper', array(), 'tchin' );
		}
		// La tâche de « Tchin pour WooCommerce » 1.0, remplacée par celle-ci.
		if ( as_has_scheduled_action( 'tchin_wc_rattraper', array(), 'tchin' ) ) {
			as_unschedule_all_actions( 'tchin_wc_rattraper', array(), 'tchin' );
		}
	} elseif ( ! wp_next_scheduled( 'tchin_rattraper' ) ) {
		wp_schedule_event( time() + 300, 'tchin_5_minutes', 'tchin_rattraper' );
	}
	set_transient( 'tchin_planifie', $etat, HOUR_IN_SECONDS );
}

register_activation_hook( __FILE__, 'tchin_activer' );
register_deactivation_hook( __FILE__, 'tchin_desactiver' );

/**
 * À l'activation : les tables. « Tchin pour WooCommerce » 1.0 peut encore être chargée à ce moment-là : ses classes ne
 * sont pas rechargées (même nom), la table des retraits est la même.
 */
function tchin_activer() {
	if ( ! class_exists( 'Tchin_Boutons' ) ) {
		require_once TCHIN_DOSSIER . 'includes/class-tchin-boutons.php';
	}
	Tchin_Boutons::installer();
	if ( ! class_exists( 'Tchin_Vendeurs' ) ) {
		require_once TCHIN_DOSSIER . 'includes/class-tchin-vendeurs.php';
	}
	Tchin_Vendeurs::installer();
	delete_transient( 'tchin_planifie' );
}

function tchin_desactiver() {
	wp_clear_scheduled_hook( 'tchin_rattraper' );
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'tchin_rattraper', array(), 'tchin' );
	}
	delete_transient( 'tchin_planifie' );
}

// WooCommerce ajouté ou retiré : la vérification change de planificateur.
add_action(
	'activated_plugin',
	static function () {
		delete_transient( 'tchin_planifie' );
	}
);
add_action(
	'deactivated_plugin',
	static function () {
		delete_transient( 'tchin_planifie' );
	}
);
