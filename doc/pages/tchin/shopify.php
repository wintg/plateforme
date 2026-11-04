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
<p>S’il ferme la page de remerciement sans payer, le client retrouve le bloc sur la page de sa commande, dans son compte. Tchin lui renvoie aussi le lien par e-mail (voir <a href="#suivi">Rappels et annulation</a>).</p>

<h2 id="suivi">Rappels et annulation</h2>
<ul>
  <li><strong>Rappel par e-mail</strong> : si le client n’a pas payé, Tchin lui envoie le lien « Payer avec Tchin » 30 minutes après la commande, puis 24 heures après. L’e-mail est lu chez Shopify au moment d’écrire, jamais gardé.</li>
  <li><strong>Annulation</strong> : une commande jamais payée est annulée après 48 heures (au choix : jamais, 24 h, 48 h, 3 jours, 7 jours). Shopify annule la commande, remet les articles en stock et prévient le client ; le lien de paiement se ferme.</li>
  <li>Un paiement Mobile Money en cours de validation fait attendre l’annulation. Une commande réglée autrement (marquée payée à la main) n’est plus relancée.</li>
</ul>

<h2 id="installer">Installer Tchin sur votre boutique</h2>
<ol class="doc-etapes">
  <li><strong>Demandez l’app Tchin de votre boutique</strong> dans Tchin, page <a href="https://tchin.tech/api?onglet=shopify">API</a> › onglet Shopify › Brancher : l’adresse <code>votre-boutique.myshopify.com</code> (Shopify › Réglages › Domaines), puis l’application Tchin qui recevra les paiements. Shopify n’autorise cette app qu’une boutique à la fois : Wintg prépare la vôtre et vous envoie son lien d’installation par e-mail ; il apparaît aussi dans l’onglet Shopify.</li>
  <li><strong>Installez-la</strong> depuis ce lien. Shopify vous amène sur tchin.tech : connectez-vous, puis reliez la boutique à votre application Tchin (ses frais et ses moyens). Laissez le mode <strong>Test</strong>.</li>
  <li><strong>Le moyen de paiement</strong> : Réglages › Paiements › Moyens de paiement manuels › Créer un moyen personnalisé, nommé exactement « Tchin ». Dans « Instructions », par exemple : « Touchez « Payer avec Tchin » sur cette page pour régler votre commande. »</li>
  <li><strong>Les blocs</strong> : Réglages › Checkout › Personnaliser. Sur la page « Thank you », ajoutez le bloc « Payer avec Tchin » ; sur la page « Order status », le bloc « Payer avec Tchin (commande) ». Enregistrez. Si vous désinstallez puis réinstallez l’app, Shopify retire les blocs : ajoutez-les de nouveau, et reliez de nouveau la boutique sur tchin.tech.</li>
  <li><strong>La devise</strong> : Réglages › Général, franc CFA (<strong>XOF</strong>). Tchin encaisse en F CFA.</li>
  <li><strong>Un essai</strong> : passez une commande avec « Tchin », touchez « Payer avec Tchin », puis dans la page Tchin <em>Crypto</em> › « Simuler le paiement ». En mode test, seule une commande d’essai est marquée payée ; une vraie commande reçoit l’étiquette « Tchin test (non payée) ».</li>
  <li><strong>En réel</strong> : sur tchin.tech, page Shopify, passez la boutique en <strong>Réel</strong>. Avant, lisez <a href="/tchin/production">Passer en production</a>.</li>
</ol>

<h2 id="reglages">Sur tchin.tech</h2>
<p>Dans Tchin, page <strong>API › onglet Shopify</strong> : vos boutiques et vos demandes. Touchez une boutique pour ses réglages (ou pour ne plus la relier) :</p>
<?= tableau(['Réglage', 'Ce qu’il fait'], [
    ['Application Tchin', 'les frais et les moyens de paiement de cette application s’appliquent ; l’argent arrive sur votre solde Tchin.'],
    ['Mode', '<strong>Test</strong> (aucun argent réel) ou <strong>Réel</strong>.'],
    ['Nom du moyen de paiement', 'le nom du moyen manuel créé dans Shopify (« Tchin » par défaut) : seules les commandes passées avec lui sont payées par Tchin.'],
    ['Rappel par e-mail', 'Oui (par défaut) ou Non.'],
    ['Annuler une commande jamais payée', 'Jamais, 24 h, 48 h (par défaut), 3 jours ou 7 jours.'],
]) ?>

<h2 id="securite">Sécurité</h2>
<ul>
  <li>Avant d’ouvrir le paiement, tchin.tech relit la commande chez Shopify : le moyen « Tchin », le montant encore dû, la devise XOF, et qu’elle n’est ni annulée ni déjà payée. Le montant ne vient jamais du navigateur.</li>
  <li>La commande n’est marquée payée qu’après la confirmation de Tchin, relue dans la base de Tchin, et une seule fois.</li>
  <li>Les messages de Shopify (installation, commandes) sont vérifiés par leur signature ; l’accès à votre boutique est gardé chiffré et se renouvelle tout seul.</li>
  <li>L’app ne lit ni le nom, ni l’adresse, ni le téléphone de vos clients ; leur e-mail n’est lu que pour le rappel, au moment de l’envoyer, et n’est pas gardé.</li>
  <li>Désinstaller l’app coupe tout de suite son accès à la boutique et ferme les liens des commandes en attente.</li>
  <li>Une vérification toutes les 5 minutes rattrape un paiement dont l’avis se serait perdu.</li>
  <li>Les paiements des commandes sont dans vos transactions, avec le logo Shopify ; Letou peut vous les compter à part.</li>
</ul>
<?= note('Avec cette app, un paiement validé est définitif : le bouton « Rembourser » de Shopify ne renvoie pas d’argent par Tchin. Quand Tchin sera dans la caisse de Shopify, « Rembourser » rendra au client ce que vous aviez reçu pour ce paiement (les frais Tchin ne sont pas rendus), par le moyen avec lequel il a payé : son compte Tchin, son numéro Mobile Money, ou la même crypto (il donne son adresse), moins les frais de ce moyen.', 'attention') ?>

<h2 id="faq">Questions fréquentes</h2>
<h3>Pourquoi le client va-t-il sur une page Tchin ?</h3>
<p>Shopify ne laisse pas une app ouvrir un paiement dans sa page de commande : le client paie sur la page de paiement Tchin, puis revient. C’est aussi ce que Shopify imposera quand Tchin sera dans sa caisse.</p>
<h3>Ma boutique est en euros ou en dollars</h3>
<p>Tchin encaisse en franc CFA : la boutique doit être en XOF.</p>
<h3>Et WooCommerce ?</h3>
<p>Sur WordPress et WooCommerce, l’extension Tchin s’installe en un clic : voir <a href="/tchin/woocommerce">WordPress et WooCommerce</a>.</p>
