<?php
/**
 * À la suppression du module : ses réglages (dont la clé secrète chiffrée) et sa tâche planifiée partent.
 * Les commandes et leurs références Tchin restent : elles font partie de l'historique de la boutique.
 *
 * @package Tchin_WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'woocommerce_tchin_settings' );
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'tchin_wc_rattraper', array(), 'tchin' );
}
