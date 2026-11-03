<?php
/**
 * Title: Accueil : les rayons
 * Slug: tchin-boutique/rayons
 * Inserter: no
 *
 * @package Tchin_Boutique
 */

$rayons = array(
	array( 'Vêtements', 'T-shirts, sweats et casquettes, brodés du symbole de Tchin.', 'vetements', 'sweat.jpg' ),
	array( 'Maison', 'Mugs, gourdes et coussins en pagne pour tous les jours.', 'maison', 'coussin-en-pagne.jpg' ),
	array( 'Accessoires', 'Le sac du marché, le carnet de bord, et le reste.', 'accessoires', 'sac-en-pagne.jpg' ),
);
?>
<!-- wp:html -->
<section class="tb-section">
	<div class="tb-section__tete"><h2>Les rayons</h2><a class="tb-lien" href="<?php echo esc_url( home_url( '/boutique/' ) ); ?>">Tout voir →</a></div>
	<div class="tb-rayons">
		<?php foreach ( $rayons as $r ) : ?>
			<a class="tb-rayon" href="<?php echo esc_url( home_url( '/categorie-produit/' . $r[2] . '/' ) ); ?>">
				<span class="tb-rayon__texte"><b><?php echo esc_html( $r[0] ); ?></b><span><?php echo esc_html( $r[1] ); ?></span><i>Découvrir →</i></span>
				<img src="<?php echo tchin_boutique_image( $r[3] ); // phpcs:ignore ?>" alt="" width="360" height="360" loading="lazy">
			</a>
		<?php endforeach; ?>
	</div>
</section>
<!-- /wp:html -->
