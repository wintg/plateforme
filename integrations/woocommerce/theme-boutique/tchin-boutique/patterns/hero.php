<?php
/**
 * Title: Accueil : la tête
 * Slug: tchin-boutique/hero
 * Inserter: no
 *
 * @package Tchin_Boutique
 */

$u = static function ( $chemin ) {
	return esc_url( home_url( $chemin ) );
};
?>
<!-- wp:html -->
<section class="tb-hero">
	<div class="tb-hero__texte">
		<p class="tb-sur">Tchin pour WooCommerce · boutique de démonstration</p>
		<h1>Achetez ici,<br>payez comme<br>chez vous.</h1>
		<p class="tb-hero__chapeau">Yas, Moov, MTN, Orange Money, Celtiis Cash, USDT, TRX ou votre compte Tchin : le paiement s’ouvre sur la boutique, sans détour ni redirection.</p>
		<div class="tb-boutons">
			<a class="tb-bouton tb-bouton--orange" href="<?php echo $u( '/boutique/' ); // phpcs:ignore ?>">Voir les produits</a>
			<a class="tb-bouton tb-bouton--contour" href="#payer">Comment on paie</a>
		</div>
		<?php echo tchin_boutique_reseaux( 'tb-reseaux tb-reseaux--sombre' ); // phpcs:ignore ?>
	</div>
	<div class="tb-hero__vitrine" aria-hidden="true">
		<a class="tb-hero__carte tb-hero__carte--1" href="<?php echo $u( '/produit/sac-en-pagne/' ); // phpcs:ignore ?>" tabindex="-1"><img src="<?php echo tchin_boutique_image( 'sac-en-pagne.jpg' ); // phpcs:ignore ?>" alt="" width="360" height="360"><span>Sac en pagne <b>10 500 F</b></span></a>
		<a class="tb-hero__carte tb-hero__carte--2" href="<?php echo $u( '/produit/t-shirt-tchin/' ); // phpcs:ignore ?>" tabindex="-1"><img src="<?php echo tchin_boutique_image( 't-shirt.jpg' ); // phpcs:ignore ?>" alt="" width="360" height="360"><span>T-shirt Tchin <b>7 500 F</b></span></a>
		<a class="tb-hero__carte tb-hero__carte--3" href="<?php echo $u( '/produit/sweat-a-capuche-tchin/' ); // phpcs:ignore ?>" tabindex="-1"><img src="<?php echo tchin_boutique_image( 'sweat.jpg' ); // phpcs:ignore ?>" alt="" width="360" height="360"><span>Sweat à capuche <b>15 000 F</b></span></a>
		<div class="tb-hero__recu">
			<span class="tb-hero__coche">✓</span>
			<p>Paiement réussi</p>
			<b>18 000 <em>FCFA</em></b>
			<small>Paiement sécurisé par <img src="<?php echo tchin_boutique_image( 'tchin-logo-orange.svg' ); // phpcs:ignore ?>" alt="Tchin" width="56" height="15"></small>
		</div>
	</div>
</section>
<!-- /wp:html -->
