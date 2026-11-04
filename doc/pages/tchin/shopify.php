<?php $page = ['titre' => 'Shopify', 'description' => 'Tchin sur Shopify : vos clients paient leur commande en Mobile Money, en crypto ou avec leur compte Tchin, et la commande est marquée payée toute seule.']; ?>
<span class="etiquette">Intégrations</span>
<h1>Shopify</h1>
<p class="chapeau">Sur votre boutique Shopify, vos clients choisissent « Tchin » à la caisse, puis paient leur commande en Mobile Money (Togo, Bénin, Burkina Faso), en crypto ou avec leur compte Tchin. Quand Tchin reçoit le paiement, la commande passe « Payée » toute seule dans Shopify.</p>
<?= captures([
    ['shopify-payer.webp', 'Après la commande : le bloc « Payer avec Tchin » sur la page de remerciement.', 'pc'],
    ['shopify-paye.webp', 'Une fois payé : « Paiement reçu », sans recharger la page.', 'pc'],
]) ?>
<?= note('Shopify n’ajoute un moyen de paiement à sa caisse qu’avec son accord (programme « Payments Partner ») : la demande de Tchin est en cours. En attendant, l’app Tchin passe par un moyen de paiement manuel « Tchin » et un bloc « Payer avec Tchin » après la commande. Pour vos clients, le paiement est le même.', 'info') ?>

<h2 id="parcours">Le parcours de votre client</h2>
<ol class="doc-etapes">
  <li><strong>À la caisse</strong>, il choisit « Tchin » parmi les moyens de paiement, puis valide sa commande.</li>
  <li><strong>Sur la page de remerciement</strong>, le bloc « Payer avec Tchin » s’affiche. Il le touche : la page de paiement Tchin s’ouvre, avec le montant de la commande.</li>
  <li><strong>Il paie</strong> en Mobile Money, en crypto ou avec son compte Tchin, avec les frais et les moyens de votre application Tchin.</li>
  <li><strong>La commande est payée</strong> : Tchin prévient votre boutique, la commande passe « Payée » dans Shopify avec l’étiquette « Tchin », et le bloc affiche « Paiement reçu ».</li>
</ol>
<?= captures([
    ['shopify-merci.webp', 'Après le paiement, sur tchin.tech : le client peut fermer l’onglet.', 'pc'],
    ['shopify-admin.webp', 'Dans votre administration Shopify : la commande est « Paid ».', 'pc'],
]) ?>
<p>S’il ferme la page de remerciement sans payer, le client retrouve le bloc sur la page de sa commande, dans son compte.</p>

<h2 id="installer">Installer Tchin sur votre boutique</h2>
<ol class="doc-etapes">
  <li><strong>Demandez l’app Tchin de votre boutique</strong> sur <a href="https://wa.me/22873384990">WhatsApp</a>, avec l’adresse <code>votre-boutique.myshopify.com</code>. Shopify n’autorise cette app qu’une boutique à la fois : Wintg prépare la vôtre et vous envoie son lien d’installation.</li>
  <li><strong>Installez-la</strong> depuis ce lien. Shopify vous amène sur tchin.tech : connectez-vous, puis reliez la boutique à votre application Tchin (ses frais et ses moyens). Laissez le mode <strong>Test</strong>.</li>
  <li><strong>Le moyen de paiement</strong> : Réglages › Paiements › Moyens de paiement manuels › Créer un moyen personnalisé, nommé exactement « Tchin ». Dans « Instructions », par exemple : « Touchez « Payer avec Tchin » sur cette page pour régler votre commande. »</li>
  <li><strong>Les blocs</strong> : Réglages › Checkout › Personnaliser. Sur la page « Thank you », ajoutez le bloc « Payer avec Tchin » ; sur la page « Order status », le bloc « Payer avec Tchin (commande) ». Enregistrez.</li>
  <li><strong>La devise</strong> : Réglages › Général, franc CFA (<strong>XOF</strong>). Tchin encaisse en F CFA.</li>
  <li><strong>Un essai</strong> : passez une commande avec « Tchin », touchez « Payer avec Tchin », puis dans la page Tchin <em>Crypto</em> › « Simuler le paiement ». En mode test, seule une commande d’essai est marquée payée ; une vraie commande reçoit l’étiquette « Tchin test (non payée) ».</li>
  <li><strong>En réel</strong> : sur tchin.tech, page Shopify, passez la boutique en <strong>Réel</strong>. Avant, lisez <a href="/tchin/production">Passer en production</a>.</li>
</ol>

<h2 id="reglages">Sur tchin.tech</h2>
<p>La page <strong>Shopify</strong> de votre compte (tchin.tech/shopify) montre vos boutiques reliées et leurs dernières commandes. Pour chaque boutique :</p>
<?= tableau(['Réglage', 'Ce qu’il fait'], [
    ['Application Tchin', 'les frais et les moyens de paiement de cette application s’appliquent ; l’argent arrive sur votre solde Tchin.'],
    ['Mode', '<strong>Test</strong> (aucun argent réel) ou <strong>Réel</strong>.'],
    ['Nom du moyen de paiement', 'le nom du moyen manuel créé dans Shopify (« Tchin » par défaut) : seules les commandes passées avec lui sont payées par Tchin.'],
]) ?>

<h2 id="securite">Sécurité</h2>
<ul>
  <li>Avant d’ouvrir le paiement, tchin.tech relit la commande chez Shopify : le moyen « Tchin », le montant encore dû, la devise XOF, et qu’elle n’est ni annulée ni déjà payée. Le montant ne vient jamais du navigateur.</li>
  <li>La commande n’est marquée payée qu’après la confirmation de Tchin, relue dans la base de Tchin, et une seule fois.</li>
  <li>Les messages de Shopify (installation, commandes) sont vérifiés par leur signature ; l’accès à votre boutique est gardé chiffré et se renouvelle tout seul.</li>
  <li>L’app ne lit ni le nom, ni l’adresse, ni le téléphone de vos clients.</li>
  <li>Une vérification toutes les 5 minutes rattrape un paiement dont l’avis se serait perdu.</li>
</ul>
<?= note('Pas de remboursement : un paiement validé est définitif. Le bouton « Rembourser » de Shopify ne renvoie pas d’argent par Tchin.', 'attention') ?>

<h2 id="faq">Questions fréquentes</h2>
<h3>Pourquoi le client va-t-il sur une page Tchin ?</h3>
<p>Shopify ne laisse pas une app ouvrir un paiement dans sa page de commande : le client paie sur la page de paiement Tchin, puis revient. C’est aussi ce que Shopify imposera quand Tchin sera dans sa caisse.</p>
<h3>Ma boutique est en euros ou en dollars</h3>
<p>Tchin encaisse en franc CFA : la boutique doit être en XOF.</p>
<h3>Et WooCommerce ?</h3>
<p>Sur WordPress et WooCommerce, l’extension Tchin s’installe en un clic : voir <a href="/tchin/woocommerce">WordPress et WooCommerce</a>.</p>
