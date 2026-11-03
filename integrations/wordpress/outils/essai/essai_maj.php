<?php
/**
 * Boutique d'essai : les mises à jour de Tchin, comme dans l'administration.
 *   verifier  : relit la dernière version (comme « Chercher une mise à jour ») et montre ce que WordPress propose
 *   details   : la fenêtre « Voir les détails »
 *   installer : met à jour comme le bouton « Mettre à jour maintenant » (bulk_upgrade, comme l'appel AJAX de WordPress)
 */
$_SERVER['HTTP_HOST'] = 'woo.tchin.tech';
$_SERVER['HTTPS']     = 'on';
define( 'WP_ADMIN', true );
require '/home/admin/domains/tchin.tech/public_html/woo/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/update.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/misc.php';
require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
wp_set_current_user( 1 );

$base = 'tchin/tchin.php';
$quoi = isset( $argv[1] ) ? $argv[1] : 'verifier';

echo 'Installée : ' . get_plugin_data( WP_PLUGIN_DIR . '/' . $base, false, false )['Version'] . ( is_plugin_active( $base ) ? ' (active)' : ' (INACTIVE)' ) . "\n";

if ( 'verifier' === $quoi ) {
	delete_site_transient( 'tchin_maj_info' );
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();
	$t = get_site_transient( 'update_plugins' );
	if ( isset( $t->response[ $base ] ) ) {
		$r = $t->response[ $base ];
		echo 'Mise à jour proposée : ' . $r->new_version . ' ← ' . $r->package . "\n";
	} elseif ( isset( $t->no_update[ $base ] ) ) {
		echo 'À jour (dernière : ' . $t->no_update[ $base ]->new_version . ")\n";
	} else {
		echo "Aucune information (info.json refusé ou illisible).\n";
	}
	echo 'Mises à jour automatiques possibles : ' . ( wp_is_auto_update_enabled_for_type( 'plugin' ) ? 'oui' : 'non' ) . "\n";
}

if ( 'details' === $quoi ) {
	$i = plugins_api( 'plugin_information', array( 'slug' => 'tchin' ) );
	if ( is_wp_error( $i ) ) {
		echo 'Erreur : ' . $i->get_error_message() . "\n";
	} else {
		echo $i->name . ' ' . $i->version . ' · requiert WP ' . $i->requires . ' · PHP ' . $i->requires_php . ' · testé ' . $i->tested . "\n";
		foreach ( $i->sections as $nom => $html ) {
			echo '  ' . $nom . ' : ' . strlen( $html ) . ' caractères · ' . mb_substr( trim( wp_strip_all_tags( $html ) ), 0, 90 ) . "…\n";
		}
	}
}

if ( 'installer' === $quoi ) {
	$peau = new WP_Ajax_Upgrader_Skin();
	$u    = new Plugin_Upgrader( $peau );
	$r    = $u->bulk_upgrade( array( $base ) );
	$res  = isset( $r[ $base ] ) ? $r[ $base ] : $r;
	if ( is_wp_error( $res ) ) {
		echo 'Refusée : ' . $res->get_error_message() . "\n";
	} elseif ( false === $res || null === $res ) {
		$e = $peau->get_errors();
		echo 'Refusée : ' . ( $e->has_errors() ? implode( ' | ', $e->get_error_messages() ) : 'raison inconnue' ) . "\n";
	} else {
		echo "Installée par la mise à jour.\n";
	}
	wp_clean_plugins_cache();
	echo 'Après : ' . get_plugin_data( WP_PLUGIN_DIR . '/' . $base, false, false )['Version'] . ( is_plugin_active( $base ) ? ' (active)' : ' (INACTIVE)' ) . "\n";
}
