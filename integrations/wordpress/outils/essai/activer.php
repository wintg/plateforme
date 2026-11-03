<?php
/**
 * Sur la boutique d'essai : active l'extension Tchin (l'ancienne « Tchin pour WooCommerce » est encore active),
 * puis montre ce qui est actif et les réglages repris (sans les clés).
 *   sudo -u admin php /tmp/tchin_activer.php [activer|etat]
 */
$_SERVER['HTTP_HOST']   = 'woo.tchin.tech';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTPS']       = 'on';
define( 'WP_ADMIN', true );
require '/home/admin/domains/tchin.tech/public_html/woo/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_set_current_user( 1 );

$quoi = isset( $argv[1] ) ? $argv[1] : 'etat';
if ( 'activer' === $quoi ) {
	$r = activate_plugin( 'tchin/tchin.php' );
	echo is_wp_error( $r ) ? 'Erreur : ' . $r->get_error_message() . "\n" : "Tchin activée.\n";
}
echo 'Actives : ' . implode( ', ', array_filter( (array) get_option( 'active_plugins' ), function ( $p ) {
	return false !== strpos( $p, 'tchin' );
} ) ) . "\n";
foreach ( array( 'tchin_reglages', 'woocommerce_tchin_settings' ) as $o ) {
	$v = get_option( $o, null );
	if ( is_array( $v ) ) {
		unset( $v['cle_secrete'] );
		$v['cle_publique'] = isset( $v['cle_publique'] ) && $v['cle_publique'] ? substr( $v['cle_publique'], 0, 12 ) . '…' : '';
		unset( $v['description'] );
	}
	echo $o . ' : ' . ( null === $v ? '(absente)' : json_encode( $v, JSON_UNESCAPED_UNICODE ) ) . "\n";
}
echo 'Clé secrète lisible : ' . ( class_exists( 'Tchin_Options' ) && '' !== Tchin_Options::cle_secrete() ? 'oui' : 'non' ) . "\n";
echo 'Tables : ';
global $wpdb;
foreach ( array( 'tchin_paiements', 'tchin_retraits' ) as $t ) {
	echo $t . '=' . ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . $t ) ) ? 'oui' : 'non' ) . ' ';
}
echo "\nAncienne remplacée (avis) : " . ( get_option( 'tchin_ancienne_remplacee' ) ? 'oui' : 'non' ) . "\n";
if ( function_exists( 'as_has_scheduled_action' ) ) {
	echo 'Action Scheduler : tchin_rattraper=' . ( as_has_scheduled_action( 'tchin_rattraper', array(), 'tchin' ) ? 'oui' : 'non' ) . ' tchin_wc_rattraper=' . ( as_has_scheduled_action( 'tchin_wc_rattraper', array(), 'tchin' ) ? 'oui' : 'non' ) . "\n";
}
echo 'WP-Cron tchin_rattraper : ' . ( wp_next_scheduled( 'tchin_rattraper' ) ? 'oui' : 'non' ) . "\n";
echo 'Passerelle : ' . ( class_exists( 'WC_Gateway_Tchin' ) ? ( new WC_Gateway_Tchin() )->get_option_key() . ' enabled=' . ( new WC_Gateway_Tchin() )->enabled : 'non chargée' ) . "\n";
echo 'TCHIN_VERSION : ' . ( defined( 'TCHIN_VERSION' ) ? TCHIN_VERSION : '-' ) . "\n";
