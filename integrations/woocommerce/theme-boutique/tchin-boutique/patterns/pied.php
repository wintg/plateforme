<?php
/**
 * Title: Pied de page de la boutique
 * Slug: tchin-boutique/pied
 * Inserter: no
 *
 * @package Tchin_Boutique
 */

?>
<!-- wp:html -->
<div class="tb-pied">
	<div class="tb-pied__haut">
		<div class="tb-pied__marque">
			<img src="<?php echo tchin_boutique_image( 'tchin-logo.svg' ); // phpcs:ignore ?>" alt="Tchin" width="120" height="32">
			<p>La boutique de démonstration de Tchin pour WooCommerce : de vrais produits, de vrais écrans, des paiements en mode test.</p>
			<?php echo tchin_boutique_reseaux( 'tb-reseaux tb-reseaux--sombre' ); // phpcs:ignore ?>
		</div>
		<nav class="tb-pied__colonnes" aria-label="Pied de page">
			<div><p class="tb-pied__titre">Boutique</p><a href="/boutique/">Tous les produits</a><a href="/categorie-produit/vetements/">Vêtements</a><a href="/categorie-produit/maison/">Maison</a><a href="/categorie-produit/accessoires/">Accessoires</a></div>
			<div><p class="tb-pied__titre">Aide</p><a href="/#payer">Comment payer</a><a href="/panier/">Mon panier</a><a href="/mon-compte/">Mon compte</a></div>
			<div><p class="tb-pied__titre">Tchin</p><a href="https://tchin.tech">tchin.tech</a><a href="https://doc.wintg.group/tchin/woocommerce/">L’extension WordPress</a><a href="https://doc.wintg.group/tchin/">Documentation</a><a href="https://demo.tchin.tech/">Playground de l’API</a></div>
		</nav>
	</div>
	<div class="tb-pied__bas">
		<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Boutique Tchin · boutique de démonstration, rien n’est vendu pour de vrai.</span>
		<span class="tb-pied__securise">Paiement sécurisé par <img src="<?php echo tchin_boutique_image( 'tchin-logo-orange.svg' ); // phpcs:ignore ?>" alt="Tchin" width="72" height="20"></span>
	</div>
</div>
<!-- /wp:html -->
