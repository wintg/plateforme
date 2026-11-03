<?php
/**
 * Boutique Tchin : le thème de la boutique de démonstration woo.tchin.tech (au design de Tchin).
 *
 * @package Tchin_Boutique
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'editor-styles' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$v = (string) filemtime( get_theme_file_path( 'style.css' ) );
		wp_enqueue_style( 'tchin-boutique', get_theme_file_uri( 'style.css' ), array(), $v );
	},
	20
);

/** Une image du thème. */
function tchin_boutique_image( $fichier ) {
	return esc_url( get_theme_file_uri( 'assets/images/' . $fichier ) );
}

/** Les pastilles des réseaux acceptés par Tchin. */
function tchin_boutique_reseaux( $classe = 'tb-reseaux' ) {
	$html = '<span class="' . esc_attr( $classe ) . '">';
	foreach ( array( 'Yas' => 'yas.jpg', 'Moov' => 'moov.png', 'MTN' => 'mtn.jpg', 'Orange Money' => 'orange-money.jpg', 'USDT' => 'usdt.svg', 'Tchin' => 'tchin.svg' ) as $nom => $f ) {
		$html .= '<img src="' . tchin_boutique_image( $f ) . '" alt="' . esc_attr( $nom ) . '" title="' . esc_attr( $nom ) . '" width="32" height="32" loading="lazy">';
	}
	return $html . '</span>';
}

// La fiche d'un produit : sous « Ajouter au panier », comment on paie ici.
add_action(
	'woocommerce_single_product_summary',
	static function () {
		echo '<div class="tb-encart"><p class="tb-encart__titre">Payez avec Tchin, sans quitter la boutique</p><p class="tb-encart__texte">Mobile Money (Togo, Bénin, Burkina Faso), crypto ou compte Tchin. Ici, tout est en mode test : aucun argent réel.</p>' . tchin_boutique_reseaux() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	35
);

// Les fiches produits : 4 colonnes, 8 produits par page, et les produits liés par 4.
add_filter( 'loop_shop_columns', static function () { return 4; } );
add_filter( 'loop_shop_per_page', static function () { return 12; } );
add_filter(
	'woocommerce_output_related_products_args',
	static function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);

// La fiche d'un produit : la description et les informations, sans les onglets des places de marché ni les avis.
add_filter(
	'woocommerce_product_tabs',
	static function ( $onglets ) {
		foreach ( array_keys( $onglets ) as $cle ) {
			if ( ! in_array( $cle, array( 'description', 'additional_information' ), true ) ) {
				unset( $onglets[ $cle ] );
			}
		}
		return $onglets;
	},
	9999
);

// Le bandeau de WooCommerce « boutique de démonstration » est remplacé par celui de l'en-tête.
add_filter( 'woocommerce_demo_store', '__return_empty_string' );
