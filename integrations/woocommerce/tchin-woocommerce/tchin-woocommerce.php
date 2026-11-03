<?php
/**
 * Plugin Name:       Tchin pour WooCommerce
 * Plugin URI:        https://doc.wintg.group/tchin/woocommerce/
 * Description:       Encaissez par Mobile Money (Togo, Bénin, Burkina Faso), crypto (USDT, TRX, BNB, SOL, GRAM) et compte Tchin, sans que vos clients quittent votre boutique.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Wintg
 * Author URI:        https://tchin.tech
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tchin-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 7.6
 * WC tested up to:   9.6
 * Requires Plugins:  woocommerce
 *
 * @package Tchin_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'TCHIN_WC_VERSION', '1.0.0' );
define( 'TCHIN_WC_FICHIER', __FILE__ );
define( 'TCHIN_WC_DOSSIER', plugin_dir_path( __FILE__ ) );
define( 'TCHIN_WC_URL', plugin_dir_url( __FILE__ ) );

/*
 * Le nouveau stockage des commandes de WooCommerce (HPOS) et la page de commande en blocs : compatibles.
 * Toutes les commandes sont lues et écrites par l'API WC_Order, jamais par les tables.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TCHIN_WC_FICHIER, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TCHIN_WC_FICHIER, true );
		}
	}
);

add_action( 'plugins_loaded', 'tchin_wc_demarrer', 11 );

/** Démarre le module, seulement si WooCommerce est là. */
function tchin_wc_demarrer() {
	load_plugin_textdomain( 'tchin-woocommerce', false, dirname( plugin_basename( TCHIN_WC_FICHIER ) ) . '/languages' );

	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', 'tchin_wc_avis_sans_woocommerce' );
		return;
	}

	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-cles.php';
	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-api.php';
	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-signature.php';
	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-commandes.php';
	require_once TCHIN_WC_DOSSIER . 'includes/class-wc-gateway-tchin.php';
	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-webhook.php';
	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-reglages.php';
	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-vendeurs.php';

	// Les retraits des vendeurs : seulement avec Dokan ou WCFM Marketplace, et s'ils sont activés dans les réglages.
	Tchin_Vendeurs::brancher();

	// La page des réglages de Tchin : son propre design (les morceaux de WooCommerce y sont masqués).
	add_filter( 'admin_body_class', array( 'Tchin_Reglages', 'classe_body' ) );

	add_filter(
		'woocommerce_payment_gateways',
		static function ( $passerelles ) {
			$passerelles[] = 'WC_Gateway_Tchin';
			return $passerelles;
		}
	);

	Tchin_Webhook::brancher();
	Tchin_Commandes::brancher();

	/*
	 * La page de commande en blocs (WooCommerce 8.3 et après). Branché directement sur l'enregistrement des moyens :
	 * « woocommerce_blocks_loaded » est déjà passé quand ce module démarre sur les versions récentes de WooCommerce.
	 */
	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		static function ( $registre ) {
			if ( ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
				return;
			}
			require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-blocks.php';
			$registre->register( new Tchin_Blocks() );
		}
	);

	// Au Togo, au Bénin et au Burkina Faso, il n'y a pas de code postal : la caisse ne le demande pas.
	add_filter( 'woocommerce_get_country_locale', 'tchin_wc_pays' );

	// Le logo de Tchin à la caisse classique a besoin de sa feuille de styles.
	add_action( 'wp_enqueue_scripts', 'tchin_wc_styles_caisse' );

	add_filter( 'plugin_action_links_' . plugin_basename( TCHIN_WC_FICHIER ), 'tchin_wc_liens' );
}

/** La version d'un fichier du module : celle du module et la date du fichier, pour qu'une mise à jour ne reste pas en cache. */
function tchin_wc_version( $fichier ) {
	$date = @filemtime( TCHIN_WC_DOSSIER . $fichier ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	return TCHIN_WC_VERSION . ( $date ? '.' . $date : '' );
}

function tchin_wc_styles_caisse() {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		wp_enqueue_style( 'tchin-wc', TCHIN_WC_URL . 'assets/css/tchin.css', array(), tchin_wc_version( 'assets/css/tchin.css' ) );
	}
}

/** Le code postal masqué et facultatif dans les trois pays de Tchin (WooCommerce le demande sinon). */
function tchin_wc_pays( $pays ) {
	foreach ( array( 'TG', 'BJ', 'BF' ) as $code ) {
		$pays[ $code ]['postcode'] = array_merge(
			isset( $pays[ $code ]['postcode'] ) ? $pays[ $code ]['postcode'] : array(),
			array( 'required' => false, 'hidden' => true )
		);
	}
	return $pays;
}

/** « Réglages » et « Documentation » sous le nom du module, dans la liste des extensions. */
function tchin_wc_liens( $liens ) {
	$reglages = '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=tchin' ) ) . '">' . esc_html__( 'Réglages', 'tchin-woocommerce' ) . '</a>';
	$doc      = '<a href="https://doc.wintg.group/tchin/woocommerce/" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'tchin-woocommerce' ) . '</a>';
	array_unshift( $liens, $reglages, $doc );
	return $liens;
}

function tchin_wc_avis_sans_woocommerce() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Tchin pour WooCommerce a besoin de WooCommerce : installez et activez WooCommerce.', 'tchin-woocommerce' ) . '</p></div>';
}

/*
 * La vérification de rattrapage (toutes les 5 minutes, par l'Action Scheduler de WooCommerce) : une commande dont le
 * webhook n'est pas arrivé (serveur en panne, pare-feu, site en local) est quand même mise à jour.
 */
register_activation_hook( __FILE__, 'tchin_wc_activer' );
register_deactivation_hook( __FILE__, 'tchin_wc_desactiver' );

function tchin_wc_activer() {
	require_once TCHIN_WC_DOSSIER . 'includes/class-tchin-vendeurs.php';
	Tchin_Vendeurs::installer(); // la table des liens de retrait des vendeurs
	if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( 'tchin_wc_rattraper' ) ) {
		as_schedule_recurring_action( time() + 300, 300, 'tchin_wc_rattraper', array(), 'tchin' );
	}
}

function tchin_wc_desactiver() {
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'tchin_wc_rattraper', array(), 'tchin' );
	}
}
