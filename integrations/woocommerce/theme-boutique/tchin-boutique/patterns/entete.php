<?php
/**
 * Title: En-tête de la boutique
 * Slug: tchin-boutique/entete
 * Inserter: no
 *
 * @package Tchin_Boutique
 */

?>
<!-- wp:html -->
<div class="tb-bandeau"><p><span class="tb-bandeau__pastille">Démonstration</span> Les paiements passent par Tchin en mode test : aucun argent réel ne bouge. <a href="https://doc.wintg.group/tchin/woocommerce/">Installer Tchin sur votre boutique →</a></p></div>
<!-- /wp:html -->

<!-- wp:group {"className":"tb-entete","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group tb-entete">
<!-- wp:html -->
<a class="tb-marque" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo tchin_boutique_image( 'tchin.svg' ); // phpcs:ignore ?>" alt="" width="36" height="30"><span>Boutique <b>Tchin</b></span></a>
<!-- /wp:html -->

<!-- wp:navigation {"overlayMenu":"mobile","className":"tb-menu","layout":{"type":"flex","justifyContent":"center"}} -->
<!-- wp:navigation-link {"label":"Tous les produits","url":"/boutique/","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Vêtements","url":"/categorie-produit/vetements/","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Maison","url":"/categorie-produit/maison/","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Accessoires","url":"/categorie-produit/accessoires/","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Carte cadeau","url":"/carte-cadeau/","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Comment payer","url":"/#payer","kind":"custom","isTopLevelLink":true} /-->
<!-- /wp:navigation -->

<!-- wp:group {"className":"tb-entete__actions","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group tb-entete__actions">
<!-- wp:woocommerce/customer-account {"displayStyle":"icon_only","iconStyle":"line","iconClass":"wc-block-customer-account__account-icon"} /-->
<!-- wp:woocommerce/mini-cart {"hasHiddenPrice":true} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
