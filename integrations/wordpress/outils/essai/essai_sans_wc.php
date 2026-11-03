<?php
/**
 * Boutique d'essai : WordPress sans WooCommerce, le temps d'un essai de Tchin.
 *   couper   : garde la liste des extensions actives, puis ne laisse que celles qui ne dépendent pas de WooCommerce
 *   remettre : remet exactement la liste gardée
 *   etat     : ce qui est actif, la commande n° 45
 */
$_SERVER['HTTP_HOST'] = 'woo.tchin.tech';
$_SERVER['HTTPS']     = 'on';
require '/home/admin/domains/tchin.tech/public_html/woo/wp-load.php';

$quoi = isset( $argv[1] ) ? $argv[1] : 'etat';
if ( 'couper' === $quoi ) {
	$actives = (array) get_option( 'active_plugins' );
	if ( ! get_option( 'tchin_essai_actives' ) ) {
		update_option( 'tchin_essai_actives', $actives, false );
	}
	$restent = array_values( array_filter( $actives, function ( $p ) {
		return 0 === strpos( $p, 'tchin/' );
	} ) );
	update_option( 'active_plugins', $restent );
	echo 'Coupé. Restent : ' . implode( ', ', $restent ) . "\n";
} elseif ( 'remettre' === $quoi ) {
	$avant = get_option( 'tchin_essai_actives' );
	if ( is_array( $avant ) && $avant ) {
		update_option( 'active_plugins', $avant );
		delete_option( 'tchin_essai_actives' );
		echo 'Remis : ' . implode( ', ', $avant ) . "\n";
	} else {
		echo "Rien à remettre.\n";
	}
} else {
	echo 'Actives : ' . implode( ', ', (array) get_option( 'active_plugins' ) ) . "\n";
	echo 'WooCommerce chargé : ' . ( class_exists( 'WooCommerce' ) ? 'oui' : 'non' ) . "\n";
	if ( function_exists( 'wc_get_order' ) ) {
		$c = wc_get_order( 45 );
		echo 'Commande 45 : ' . ( $c ? $c->get_status() . ' ' . $c->get_meta( '_tchin_statut' ) . ' ' . $c->get_meta( '_tchin_moyen' ) : 'absente' ) . "\n";
	}
}
