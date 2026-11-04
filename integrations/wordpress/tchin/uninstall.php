<?php
/**
 * À la suppression de Tchin : ses réglages (dont la clé secrète chiffrée), ses tables (paiements des boutons, liens de
 * retrait des vendeurs) et ses tâches planifiées partent. Les commandes et leurs références Tchin restent : elles font
 * partie de l'historique de la boutique.
 *
 * @package Tchin
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'tchin_reglages', 'tchin_table_paiements', 'tchin_wc_table_retraits', 'tchin_ancienne_remplacee' ) as $tchin_option ) {
	delete_option( $tchin_option );
}
// Les réglages de « Tchin pour WooCommerce » 1.0 : seulement si elle n'est plus installée (elle les efface elle-même).
if ( ! file_exists( WP_PLUGIN_DIR . '/tchin-woocommerce/tchin-woocommerce.php' ) ) {
	delete_option( 'woocommerce_tchin_settings' );
}
delete_site_transient( 'tchin_maj_info' );
delete_transient( 'tchin_planifie' );

$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'tchin_paiements' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'tchin_retraits' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

wp_clear_scheduled_hook( 'tchin_rattraper' );
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'tchin_rattraper', array(), 'tchin' );
	as_unschedule_all_actions( 'tchin_wc_rattraper', array(), 'tchin' );
}
