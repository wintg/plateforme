<?php
/**
 * Boutique d'essai : la page « Carte cadeau », un bouton Tchin (bloc « Paiement Tchin », montant libre) hors de la
 * caisse de WooCommerce. Créée une fois, mise à jour ensuite.
 *   sudo -u admin php /tmp/tchin_essai_bouton.php [page|paiements]
 */
$_SERVER['HTTP_HOST'] = 'woo.tchin.tech';
$_SERVER['HTTPS']     = 'on';
require '/home/admin/domains/tchin.tech/public_html/woo/wp-load.php';
wp_set_current_user( 1 );

$quoi = isset( $argv[1] ) ? $argv[1] : 'page';

if ( 'page' === $quoi ) {
	$bloc = array(
		'titre'       => 'Carte cadeau Boutique Tchin',
		'description' => 'Choisissez le montant, puis payez en Mobile Money, en crypto ou avec votre compte Tchin.',
		'libre'       => true,
		'montant'     => 10000,
		'min'         => 1000,
		'max'         => 200000,
		'bouton'      => 'Offrir cette carte',
		'merci'       => 'Merci ! Votre carte cadeau est payée.',
	);
	$contenu = '<!-- wp:paragraph {"className":"tb-cadeau__intro"} -->' . "\n"
		. '<p class="tb-cadeau__intro">Une carte cadeau, du montant que vous voulez, à offrir en un instant. Ce bouton n’est pas la caisse de la boutique : c’est le bloc « Paiement Tchin », que l’extension Tchin ajoute à n’importe quelle page WordPress, avec ou sans WooCommerce.</p>' . "\n"
		. '<!-- /wp:paragraph -->' . "\n\n"
		. '<!-- wp:tchin/paiement ' . wp_json_encode( $bloc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->' . "\n\n"
		. '<!-- wp:paragraph {"className":"tb-cadeau__note"} -->' . "\n"
		. '<p class="tb-cadeau__note">Sur votre site : ajoutez le bloc « Paiement Tchin » dans l’éditeur, ou le code court <code>[[tchin libre="oui" min="1000" max="200000" titre="Carte cadeau"]]</code>. <a href="https://doc.wintg.group/tchin/woocommerce/">Voir le guide</a></p>' . "\n"
		. '<!-- /wp:paragraph -->';
	$page = get_page_by_path( 'carte-cadeau' );
	$id   = wp_insert_post(
		array(
			'ID'           => $page ? $page->ID : 0,
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Carte cadeau',
			'post_name'    => 'carte-cadeau',
			'post_content' => $contenu,
		),
		true
	);
	echo is_wp_error( $id ) ? 'Erreur : ' . $id->get_error_message() . "\n" : 'Page : ' . get_permalink( $id ) . "\n";
}

if ( 'paiements' === $quoi ) {
	foreach ( Tchin_Boutons::derniers( 10 ) as $p ) {
		echo $p->id . ' ' . $p->token . ' ' . $p->montant . ' F ' . $p->statut . ' ' . $p->mode . ' ' . $p->moyen . ' ' . $p->cree . "\n";
	}
	echo 'Rattrapage : AS=' . ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( 'tchin_rattraper', array(), 'tchin' ) ? 'oui' : 'non' ) . ' cron=' . ( wp_next_scheduled( 'tchin_rattraper' ) ? 'oui' : 'non' ) . "\n";
}
