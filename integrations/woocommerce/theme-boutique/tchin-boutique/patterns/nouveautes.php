<?php
/**
 * Title: Accueil : les nouveautés
 * Slug: tchin-boutique/nouveautes
 * Inserter: no
 *
 * @package Tchin_Boutique
 */

?>
<!-- wp:html -->
<section class="tb-section tb-produits">
	<div class="tb-section__tete"><h2>Nouveautés</h2><a class="tb-lien" href="<?php echo esc_url( home_url( '/boutique/' ) ); ?>">Toute la boutique →</a></div>
	<div class="woocommerce"><?php echo do_shortcode( '[products limit="8" columns="4" orderby="date" order="DESC"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
</section>
<!-- /wp:html -->
