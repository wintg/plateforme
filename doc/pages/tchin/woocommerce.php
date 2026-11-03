<?php $page = ['titre' => 'WooCommerce', 'description' => 'Tchin pour WooCommerce : installer le module, régler les clés et les couleurs, encaisser dans la feuille Tchin, payer les retraits des vendeurs avec Dokan ou WCFM.']; ?>
<span class="etiquette">Intégrations</span>
<h1>WooCommerce</h1>
<p class="chapeau">Le module Tchin pour WooCommerce : vos clients paient en Mobile Money, en crypto ou avec leur compte Tchin, dans la feuille Tchin, sans jamais quitter votre boutique. Rien à coder.</p>
<?= captures([
    ['woo-boutique.webp', 'La boutique de démonstration woo.tchin.tech, au design de Tchin.', 'pc'],
    ['woo-caisse.webp', 'À la caisse : le logo de Tchin et les réseaux acceptés.', 'pc'],
]) ?>
<?= cartes([
    ['/telechargements/tchin-woocommerce.zip', 'Télécharger le module', 'tchin-woocommerce.zip, version 1.0.0 : WordPress 6.2 ou plus, WooCommerce 7.6 ou plus, PHP 7.4 ou plus.'],
    ['https://woo.tchin.tech', 'Voir la boutique de démonstration', 'woo.tchin.tech : passez une vraie commande, en mode test, et regardez la feuille s’ouvrir.'],
]) ?>

<h2 id="ce-qu-il-fait">Ce que fait le module</h2>
<ul>
  <li><strong>La feuille Tchin sur votre boutique</strong> : le client choisit Tchin à la caisse, la feuille s’ouvre par-dessus la page. Il n’est jamais envoyé ailleurs, sur téléphone comme sur ordinateur.</li>
  <li><strong>Les deux caisses</strong> : la page de commande en blocs (WooCommerce 8.3 et après) et la page classique. Le nouveau stockage des commandes (HPOS) aussi.</li>
  <li><strong>Les frais de votre application</strong> : le module suit le réglage de votre application sur tchin.tech (Mobile Money 4 %, crypto 2 %, compte Tchin 0 %). Rien à régler deux fois.</li>
  <li><strong>À vos couleurs</strong> : les boutons, l’accent, le panneau et le logo de Tchin se choisissent dans les réglages, avec un aperçu en direct.</li>
  <li><strong>Les retraits des vendeurs</strong>, avec Dokan ou WCFM Marketplace : vos vendeurs reçoivent leurs gains en Mobile Money ou en crypto.</li>
  <li><strong>Une commande validée seulement par Tchin</strong> : webhook signé, ou état relu chez Tchin. Jamais sur la seule parole du navigateur.</li>
</ul>

<h2 id="installer">Installer</h2>
<ol class="doc-etapes">
  <li><strong>Téléchargez</strong> <a href="/telechargements/tchin-woocommerce.zip">tchin-woocommerce.zip</a>, puis dans WordPress : Extensions › Ajouter › Téléverser une extension, choisissez le fichier, Installer, puis Activer.</li>
  <li><strong>La devise</strong> : WooCommerce › Réglages › Général, choisissez <strong>Franc CFA (XOF)</strong>. Tchin n’est proposé à vos clients qu’en XOF.</li>
  <li><strong>Les clés</strong> : WooCommerce › Réglages › Paiements › <strong>Tchin</strong>. Collez la clé publique et la clé secrète de votre application (tchin.tech, page API › votre application › Voir les clés). Voir <a href="/tchin/authentification">Clés, modes et erreurs</a>.</li>
  <li><strong>Le mode test</strong> : laissez « Test », activez Tchin, enregistrez, puis touchez « Tester la connexion » : le module dit ce que votre application accepte.</li>
  <li><strong>Une commande d’essai</strong> : passez une commande, choisissez Tchin, puis dans la feuille <em>Crypto</em> › « Simuler le paiement ». La commande passe « En cours » toute seule.</li>
  <li><strong>En réel</strong> : quand tout marche, passez le mode en « Réel ». Les mêmes clés servent aux deux modes. Avant, lisez <a href="/tchin/production">Passer en production</a>.</li>
</ol>
<?= note('Le webhook n’a rien à régler : son adresse (<code>https://votre-boutique/wc-api/tchin_webhook/</code>) part avec chaque paiement. Elle doit être en HTTPS et joignable depuis Internet. Sur un site en local, la page de paiement et la vérification toutes les 5 minutes mettent quand même les commandes à jour.', 'info') ?>

<h2 id="reglages">Les réglages</h2>
<p>La page des réglages est au design de Tchin : l’état de votre boutique en haut (clés, devise, mode), puis chaque réglage à sa place. Tout s’enregistre avec le bouton « Enregistrer » de la barre du haut.</p>
<?= captures([
    ['woo-reglages.webp', 'La page des réglages, dans WooCommerce › Réglages › Paiements › Tchin.', 'pc'],
    ['woo-apparence.webp', 'L’apparence : vos couleurs et le logo, avec l’aperçu de la feuille.', 'pc'],
]) ?>
<?= tableau(['Réglage', 'Ce qu’il fait'], [
    ['Proposer Tchin', 'Tchin apparaît parmi les moyens de paiement de la caisse.'],
    ['Mode', '<strong>Test</strong> (aucun argent réel, la feuille propose de simuler le paiement) ou <strong>Réel</strong>.'],
    ['Clé publique', 'elle commence par <code>tchin_pk_</code>.'],
    ['Clé secrète', 'elle commence par <code>tchin_sk_</code>. Gardée <strong>chiffrée</strong> dans votre base, jamais réaffichée : laissez le champ vide pour garder celle enregistrée.'],
    ['Nom du moyen', 'le nom dans les e-mails et les commandes. À la caisse, le logo de Tchin s’affiche à sa place.'],
    ['Description', 'le texte sous le logo, quand le client choisit Tchin.'],
    ['Apparence', 'la couleur des boutons, l’accent, le panneau, et le logo de Tchin : voir plus bas.'],
    ['Retraits des vendeurs', 'seulement avec Dokan ou WCFM Marketplace : voir plus bas.'],
    ['Journal', 'écrit le détail des échanges avec Tchin (WooCommerce › État › Journaux, source « tchin »). Les clés n’y sont jamais écrites.'],
]) ?>

<h2 id="apparence">À vos couleurs</h2>
<p>N’importe quelle couleur : choisissez-la dans le nuancier, tirez-la dans la palette, ou tapez son code (<code>#0B6E4F</code>). Le texte posé dessus se choisit tout seul, clair ou foncé, pour rester lisible. Laissez une couleur vide pour garder celle de Tchin.</p>
<?= tableau(['Réglage', 'Dans la feuille'], [
    ['Boutons et menus', 'les boutons, l’onglet choisi et les menus (noir de Tchin par défaut).'],
    ['Accent', 'les montants, les pastilles et les voyants (orange de Tchin par défaut).'],
    ['Panneau', 'la carte de gauche sur ordinateur, ce que le client paie (par défaut : la couleur des boutons).'],
    ['Logo Tchin', '<strong>Orange</strong>, <strong>Noir</strong>, <strong>À votre couleur</strong> (l’accent) ou <strong>Masqué</strong> (ni logo ni « sécurisé par Tchin » ; à la caisse, le nom du moyen s’affiche).'],
]) ?>
<?= capture('woo-feuille.webp', 'La feuille Tchin aux couleurs d’une boutique : panneau et boutons verts, accents or.', 'pc') ?>
<p>Sur votre propre site, sans WooCommerce, c’est l’option <code>apparence</code> de <code>TchinPay.open</code> : voir <a href="/tchin/paiements/#apparence">Aux couleurs de votre site</a>. Vous pouvez l’essayer dans le <a href="https://demo.tchin.tech/">playground</a>.</p>

<h2 id="paiement">Le paiement, pas à pas</h2>
<ol class="doc-etapes">
  <li><strong>La commande</strong> : le client valide sa commande avec Tchin. Votre boutique crée le paiement chez Tchin (le montant de la commande, en XOF) et l’envoie sur sa page de paiement, sur votre boutique.</li>
  <li><strong>La feuille</strong> : elle s’ouvre toute seule. Le client paie en Mobile Money, en crypto ou avec son compte Tchin. S’il la ferme, « Payer avec Tchin » la rouvre sur le même paiement.</li>
  <li><strong>La confirmation</strong> : Tchin prévient votre boutique (webhook signé). La boutique relit le paiement chez Tchin : le montant et le mode doivent correspondre. Alors seulement la commande est payée, une seule fois, et le client voit « Commande reçue ».</li>
  <li><strong>Le rattrapage</strong> : si un webhook se perd, la boutique relit toutes les 5 minutes les commandes Tchin encore à payer des dernières 48 heures.</li>
</ol>
<?= note('Pas de remboursement : un paiement validé est définitif. Tchin ne rembourse pas, et la feuille le dit au client juste avant qu’il paie. Le bouton « Remboursement » de WooCommerce ne renvoie pas d’argent par Tchin.', 'attention') ?>

<h2 id="vendeurs">Les retraits des vendeurs (Dokan, WCFM)</h2>
<p>Avec une place de marché, <strong>Dokan</strong> ou <strong>WCFM Marketplace</strong>, Tchin peut payer les retraits de vos vendeurs. Sans l’une d’elles, ce réglage n’apparaît pas.</p>
<ol class="doc-etapes">
  <li><strong>Activez</strong> « Payer les retraits des vendeurs avec Tchin » dans les réglages. Tchin devient un moyen de retrait que vos vendeurs peuvent choisir : rien à remplir de leur côté.</li>
  <li><strong>Le vendeur demande un retrait</strong> de ses gains, comme d’habitude, en choisissant Tchin.</li>
  <li><strong>Vous validez la demande</strong> dans Dokan ou WCFM. La place de marché fait d’abord ses contrôles (solde du vendeur, minimum). Alors seulement le module crée un lien de retrait chez Tchin (<a href="/tchin/recevoir">Recevoir</a>). Si Tchin refuse (votre solde Tchin, un montant sous 100 F), la demande n’est pas marquée payée et le message s’affiche.</li>
  <li><strong>Le vendeur reçoit son argent</strong> : Tchin lui envoie le lien à l’e-mail de son compte, et il le retrouve dans son tableau de bord (« Recevoir mon argent »). Il choisit son numéro Mobile Money ou son adresse crypto, dans la feuille Tchin à vos couleurs.</li>
</ol>
<?= captures([
    ['woo-retraits-vendeur.webp', 'Le vendeur retrouve ses retraits dans son tableau de bord (ici WCFM).', 'pc'],
    ['woo-retraits-reglages.webp', 'Vos derniers retraits, dans les réglages : envoyé, en cours, reçu.', 'pc'],
]) ?>
<ul>
  <li>L’argent part de <strong>votre solde Tchin</strong>, au moment où le vendeur le reçoit. Les frais de Tchin sont déduits du montant envoyé.</li>
  <li>Un retrait n’est envoyé qu’<strong>une fois</strong> par demande. Si le lien échoue ou est annulé, « Renvoyer » en crée un nouveau, seulement pour une demande que la place de marché a bien validée.</li>
  <li>Pas de remboursement : un envoi vers un mauvais numéro ou une mauvaise adresse ne peut être ni annulé ni repris. La feuille le dit au vendeur avant qu’il valide.</li>
</ul>

<h2 id="securite">Sécurité</h2>
<ul>
  <li>La clé secrète est gardée <strong>chiffrée</strong> dans votre base (avec les clés de <code>wp-config.php</code>) et n’est jamais réaffichée.</li>
  <li>Chaque webhook est vérifié : signature HMAC-SHA256 avec votre clé secrète, envoi de moins de 10 minutes. Voir <a href="/tchin/webhooks">Webhooks et signature</a>.</li>
  <li>La commande est relue chez Tchin avant d’être payée : un montant ou un mode différent la met en attente, avec une note.</li>
  <li>Une commande n’est payée qu’une fois, même si le webhook et le client arrivent en même temps.</li>
  <li>Les réglages ne sont ouverts qu’aux gestionnaires de la boutique, et chaque action est protégée par un jeton WordPress.</li>
</ul>

<h2 id="faq">Questions fréquentes</h2>
<h3>Où arrive l’argent ?</h3>
<p>Sur votre compte Tchin : le solde du pays où le client a payé en Mobile Money, ou le solde de la crypto payée. Vous le retirez depuis votre tableau de bord Tchin.</p>
<h3>Ma boutique est en euros ou en dollars</h3>
<p>Tchin encaisse en franc CFA (XOF) : le moyen n’est proposé que si la boutique est en XOF.</p>
<h3>Le client peut-il payer sur la page de Tchin ?</h3>
<p>Non : avec WooCommerce, le paiement se fait toujours dans la feuille, sur votre boutique. C’est plus rassurant pour le client, et la commande se met à jour toute seule.</p>
<h3>Quelles versions ?</h3>
<p>WordPress 6.2 ou plus, WooCommerce 7.6 ou plus, PHP 7.4 ou plus. Essayé avec WordPress 7.1 et WooCommerce 11.2, Dokan 5.3 et WCFM 3.8.</p>
