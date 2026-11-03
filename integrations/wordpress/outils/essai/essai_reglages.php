<?php
/**
 * Boutique d'essai : l'enregistrement de la page Tchin par un vrai envoi du formulaire (admin-post.php), avec une
 * session ouverte pour l'essai seulement. Les réglages d'avant sont remis à la fin.
 *   sudo -u admin php /tmp/tchin_essai_reglages.php
 */
$_SERVER['HTTP_HOST'] = 'woo.tchin.tech';
$_SERVER['HTTPS']     = 'on';
require '/home/admin/domains/tchin.tech/public_html/woo/wp-load.php';

$avant  = get_option( 'tchin_reglages' );
$expire = time() + 300;
$jeton  = WP_Session_Tokens::get_instance( 1 )->create( $expire );
$cookies = array(
	SECURE_AUTH_COOKIE => wp_generate_auth_cookie( 1, $expire, 'secure_auth', $jeton ),
	LOGGED_IN_COOKIE   => wp_generate_auth_cookie( 1, $expire, 'logged_in', $jeton ),
);
$_COOKIE[ LOGGED_IN_COOKIE ] = $cookies[ LOGGED_IN_COOKIE ];
wp_set_current_user( 1 );
$nonce = wp_create_nonce( 'tchin-reglages' );

function envoyer( $champs, $cookies ) {
	$r = wp_remote_post(
		admin_url( 'admin-post.php' ),
		array( 'body' => $champs, 'cookies' => $cookies, 'redirection' => 0, 'timeout' => 20, 'sslverify' => false )
	);
	return is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r ) . ' → ' . wp_remote_retrieve_header( $r, 'location' );
}
add_filter( 'http_request_host_is_external', '__return_true' );

$champs = array(
	'action'      => 'tchin_reglages',
	'tchin_jeton' => $nonce,
	'tchin'       => array(
		'mode'         => 'test',
		'cle_publique' => $avant['cle_publique'],
		'cle_secrete'  => '',
		'couleur'      => '#5B2A86',
		'accent'       => '#F2B950',
		'panneau'      => '',
		'logo'         => 'accent',
		'enabled_vu'   => '1',
		'enabled'      => '1',
		'retraits_vu'  => '1',
		'retraits'     => '1',
		'journal'      => '1',
		'title'        => $avant['title'],
		'description'  => $avant['description'],
	),
);
echo 'Avec jeton : ' . envoyer( $champs, $cookies ) . "\n";
wp_cache_delete( 'tchin_reglages', 'options' );
wp_cache_delete( 'alloptions', 'options' );
$apres = get_option( 'tchin_reglages' );
echo '  couleur=' . $apres['couleur'] . ' accent=' . $apres['accent'] . ' logo=' . $apres['logo'] . ' clé secrète gardée=' . ( $apres['cle_secrete'] === $avant['cle_secrete'] ? 'oui' : 'NON' ) . "\n";

$faux = $champs;
$faux['tchin']['couleur'] = 'rouge';
$faux['tchin']['cle_publique'] = 'pas_une_cle';
echo 'Valeurs fausses : ' . envoyer( $faux, $cookies ) . "\n";
wp_cache_delete( 'alloptions', 'options' );
wp_cache_delete( 'tchin_reglages', 'options' );
$x = get_option( 'tchin_reglages' );
echo '  couleur=' . $x['couleur'] . ' clé publique gardée=' . ( $x['cle_publique'] === $avant['cle_publique'] ? 'oui' : 'NON' ) . "\n";

$sans = $champs;
$sans['tchin_jeton'] = 'abcdef1234';
$sans['tchin']['couleur'] = '#B91C1C';
echo 'Jeton faux : ' . envoyer( $sans, $cookies ) . "\n";
echo 'Sans session : ' . envoyer( $champs, array() ) . "\n";
wp_cache_delete( 'alloptions', 'options' );
wp_cache_delete( 'tchin_reglages', 'options' );
$y = get_option( 'tchin_reglages' );
echo '  couleur=' . $y['couleur'] . " (doit rester #5B2A86)\n";

update_option( 'tchin_reglages', $avant );
WP_Session_Tokens::get_instance( 1 )->destroy( $jeton );
echo "Réglages d'avant remis, session fermée.\n";
