<?php $page = ['titre' => 'WordPress et WooCommerce', 'description' => 'L’extension Tchin pour WordPress et WooCommerce : un bouton de paiement dans vos pages, Tchin à la caisse, les retraits des vendeurs avec Dokan ou WCFM, les couleurs de la feuille et les mises à jour en un clic.']; ?>
<span class="etiquette">Intégrations</span>
<h1>WordPress et WooCommerce</h1>
<p class="chapeau">Une seule extension, <strong>Tchin</strong>, pour WordPress et WooCommerce. Sur n’importe quel site WordPress, un bouton de paiement dans vos pages. Avec WooCommerce, Tchin à la caisse. Vos clients paient en Mobile Money, en crypto ou avec leur compte Tchin, dans la feuille Tchin, sans jamais quitter votre site. Rien à coder.</p>
<?= captures([
    ['woo-boutique.webp', 'La boutique de démonstration woo.tchin.tech, au design de Tchin.', 'pc'],
    ['woo-bouton.webp', 'Un bouton Tchin dans une page : le bloc « Paiement Tchin », ici à montant libre.', 'pc'],
]) ?>
<?= cartes([
    ['/telechargements/tchin/tchin.zip', 'Télécharger l’extension', 'tchin.zip, version 1.1.0 : WordPress 6.2 ou plus, PHP 7.4 ou plus. Pour la caisse : WooCommerce 7.6 ou plus.'],
    ['https://woo.tchin.tech', 'Voir la boutique de démonstration', 'woo.tchin.tech : passez une commande ou offrez une carte cadeau, en mode test, et regardez la feuille s’ouvrir.'],
]) ?>

<h2 id="ce-qu-elle-fait">Ce que fait l’extension</h2>
<ul>
  <li><strong>Un bouton de paiement dans vos pages</strong>, sur tout site WordPress : le bloc « Paiement Tchin » ou le code court <code>[tchin]</code>. Une cotisation, un billet, un don, une carte cadeau.</li>
  <li><strong>Tchin à la caisse de WooCommerce</strong> : la page de commande en blocs (WooCommerce 8.3 et après) et la page classique. Le nouveau stockage des commandes (HPOS) aussi.</li>
  <li><strong>La feuille Tchin sur votre site</strong> : elle s’ouvre par-dessus la page. Le client n’est jamais envoyé ailleurs, sur téléphone comme sur ordinateur.</li>
  <li><strong>Les frais de votre application</strong> : l’extension suit le réglage de votre application sur tchin.tech (Mobile Money 4 %, crypto 2 %, compte Tchin 0 %). Rien à régler deux fois.</li>
  <li><strong>À vos couleurs</strong> : les boutons, l’accent, le panneau et le logo de Tchin, avec un aperçu en direct.</li>
  <li><strong>Les retraits des vendeurs</strong>, avec Dokan ou WCFM Marketplace : vos vendeurs reçoivent leurs gains en Mobile Money ou en crypto.</li>
  <li><strong>Un paiement compté seulement quand Tchin le confirme</strong> : webhook signé, ou état relu chez Tchin. Jamais sur la seule parole du navigateur.</li>
  <li><strong>Les mises à jour comme les autres extensions</strong> : en un clic, ou automatiques. Chacune est signée par Wintg.</li>
</ul>

<h2 id="installer">Installer</h2>
<ol class="doc-etapes">
  <li><strong>Téléchargez</strong> <a href="/telechargements/tchin/tchin.zip">tchin.zip</a>, puis dans WordPress : Extensions › Ajouter › Téléverser une extension, choisissez le fichier, Installer, puis Activer. Le menu <strong>Tchin</strong> apparaît à gauche.</li>
  <li><strong>Les clés</strong> : menu Tchin › Réglages. Collez la clé publique et la clé secrète de votre application (tchin.tech, page API › votre application › Voir les clés). Voir <a href="/tchin/authentification">Clés, modes et erreurs</a>.</li>
  <li><strong>Le mode test</strong> : laissez « Test », enregistrez, puis touchez « Tester la connexion » : l’extension dit ce que votre application accepte.</li>
  <li><strong>Sur vos pages</strong> : ajoutez le bloc « Paiement Tchin » à une page (voir <a href="#bouton">plus bas</a>). <strong>Avec WooCommerce</strong> : la devise de la boutique doit être le <strong>Franc CFA (XOF)</strong> (WooCommerce › Réglages › Général), et « Proposer Tchin à la caisse » coché.</li>
  <li><strong>Un paiement d’essai</strong> : touchez le bouton, ou passez une commande avec Tchin, puis dans la feuille <em>Crypto</em> › « Simuler le paiement ». Le paiement passe « Reçu » (la commande « En cours ») tout seul.</li>
  <li><strong>En réel</strong> : quand tout marche, passez le mode en « Réel ». Les mêmes clés servent aux deux modes. Avant, lisez <a href="/tchin/production">Passer en production</a>.</li>
</ol>
<?= note('Vous aviez « Tchin pour WooCommerce » 1.0 ? Installez Tchin et activez-la : l’ancienne extension est désactivée toute seule, vos clés, vos couleurs, vos commandes et vos retraits sont gardés. Vous pouvez ensuite la supprimer, sans rien perdre. L’ancien lien de téléchargement donne la nouvelle extension.', 'info') ?>
<?= note('Le webhook n’a rien à régler : son adresse (<code>https://votre-site/wp-json/tchin/v1/webhook</code>) part avec chaque paiement. Elle doit être en HTTPS et joignable depuis Internet. Sur un site en local, la page et la vérification toutes les 5 minutes mettent quand même les paiements à jour.', 'info') ?>

<h2 id="bouton">Un bouton de paiement dans vos pages</h2>
<p>Dans l’éditeur de WordPress, ajoutez le bloc <strong>Paiement Tchin</strong> : ses réglages sont à droite (titre, montant fixe ou libre, bornes, texte du bouton, message après le paiement), et l’aperçu au milieu. Sans l’éditeur de blocs, ou dans un widget, utilisez le code court :</p>
<?= code([
'html' => <<<'TXT'
[tchin montant="5000" titre="Cotisation 2026"]

[tchin libre="oui" min="500" max="100000" titre="Faire un don" bouton="Je donne" merci="Merci pour votre don !"]
TXT,
], 'Le code court') ?>
<?= tableau(['Réglage', 'Ce qu’il fait'], [
    ['<code>titre</code>', 'le nom du paiement, au-dessus du montant et dans la feuille (« Cotisation 2026 »).'],
    ['<code>montant</code>', 'le montant en F CFA (100 F au moins). Avec un montant libre : le montant proposé.'],
    ['<code>libre</code>', '<code>oui</code> : le client choisit le montant, entre <code>min</code> et <code>max</code> (un don, une carte cadeau).'],
    ['<code>description</code>', 'une phrase sous le montant (facultatif).'],
    ['<code>bouton</code>', 'le texte du bouton (sinon « Payer avec Tchin »).'],
    ['<code>merci</code>', 'le message affiché quand le paiement est reçu.'],
]) ?>
<ul>
  <li>Le titre, le montant et les bornes sont <strong>signés par votre site</strong> : personne ne peut les changer dans la page. Un montant hors des bornes est refusé par votre serveur, pas seulement par la page.</li>
  <li>Le paiement est compté quand Tchin le confirme ; la page dit alors « Merci » toute seule, même si le client a validé sur son téléphone.</li>
  <li>Les paiements reçus sont dans le menu <strong>Tchin › Paiements</strong>. Les commandes de la boutique restent dans WooCommerce › Commandes.</li>
</ul>
<?= capture('woo-paiements.webp', 'Tchin › Paiements : les paiements des boutons, leur état et le moyen payé.', 'pc') ?>
<p>Pour aller plus loin (donner un accès, envoyer un billet), l’action <code>tchin_paiement_recu</code> est appelée <strong>une fois</strong> par paiement reçu, après sa vérification chez Tchin :</p>
<?= code([
'php' => <<<'TXT'
add_action( 'tchin_paiement_recu', function ( $paiement ) {
    // $paiement->token, ->montant (F CFA), ->titre, ->page_id, ->mode (test ou live), ->moyen
    if ( 'live' === $paiement->mode ) {
        wp_mail( get_option( 'admin_email' ), 'Paiement reçu', $paiement->titre . ' : ' . $paiement->montant . ' F' );
    }
} );
TXT,
], 'functions.php de votre thème, ou une petite extension') ?>

<h2 id="reglages">Les réglages</h2>
<p>Le menu <strong>Tchin</strong> a sa propre page, au design de Tchin : l’état de votre site en haut (clés, mode, devise, version), puis chaque réglage à sa place. Tout s’enregistre avec le bouton « Enregistrer » de la barre du haut. Les onglets : <strong>Réglages</strong>, <strong>Paiements</strong> (les boutons), et <strong>Retraits des vendeurs</strong> (avec Dokan ou WCFM).</p>
<?= captures([
    ['woo-reglages.webp', 'Le menu Tchin : l’état du site, la connexion, l’apparence.', 'pc'],
    ['woo-apparence.webp', 'L’apparence : vos couleurs et le logo, avec l’aperçu de la feuille.', 'pc'],
]) ?>
<?= tableau(['Réglage', 'Ce qu’il fait'], [
    ['Mode', '<strong>Test</strong> (aucun argent réel, la feuille propose de simuler le paiement) ou <strong>Réel</strong>.'],
    ['Clé publique', 'elle commence par <code>tchin_pk_</code>.'],
    ['Clé secrète', 'elle commence par <code>tchin_sk_</code>. Gardée <strong>chiffrée</strong> dans votre base, jamais réaffichée : laissez le champ vide pour garder celle enregistrée.'],
    ['Proposer Tchin à la caisse', 'avec WooCommerce : Tchin apparaît parmi les moyens de paiement.'],
    ['Nom du moyen', 'avec WooCommerce : le nom dans les e-mails et les commandes. À la caisse, le logo de Tchin s’affiche à sa place.'],
    ['Description', 'avec WooCommerce : le texte sous le logo, quand le client choisit Tchin.'],
    ['Apparence', 'la couleur des boutons, l’accent, le panneau, et le logo de Tchin : voir plus bas.'],
    ['Retraits des vendeurs', 'seulement avec Dokan ou WCFM Marketplace : voir plus bas.'],
    ['Journal', 'écrit le détail des échanges avec Tchin (avec WooCommerce : WooCommerce › État › Journaux, source « tchin »). Les clés n’y sont jamais écrites.'],
]) ?>

<h2 id="apparence">À vos couleurs</h2>
<p>N’importe quelle couleur : choisissez-la dans le nuancier, tirez-la dans la palette, ou tapez son code (<code>#0B6E4F</code>). Le texte posé dessus se choisit tout seul, clair ou foncé, pour rester lisible. Laissez une couleur vide pour garder celle de Tchin. Les mêmes couleurs servent aux boutons de vos pages et à la caisse.</p>
<?= tableau(['Réglage', 'Dans la feuille'], [
    ['Boutons et menus', 'les boutons, l’onglet choisi et les menus (noir de Tchin par défaut).'],
    ['Accent', 'les montants, les pastilles et les voyants (orange de Tchin par défaut).'],
    ['Panneau', 'la carte de gauche sur ordinateur, ce que le client paie (par défaut : la couleur des boutons).'],
    ['Logo Tchin', '<strong>Orange</strong>, <strong>Noir</strong>, <strong>À votre couleur</strong> (l’accent) ou <strong>Masqué</strong> (ni logo ni « sécurisé par Tchin » ; à la caisse, le nom du moyen s’affiche).'],
]) ?>
<?= capture('woo-feuille.webp', 'La feuille Tchin aux couleurs d’une boutique : panneau et boutons verts, accents or.', 'pc') ?>
<p>Sur votre propre site, sans WordPress, c’est l’option <code>apparence</code> de <code>TchinPay.open</code> : voir <a href="/tchin/paiements/#apparence">Aux couleurs de votre site</a>. Vous pouvez l’essayer dans le <a href="https://demo.tchin.tech/">playground</a>.</p>

<h2 id="paiement">À la caisse, pas à pas</h2>
<?= capture('woo-caisse.webp', 'À la caisse : le logo de Tchin et les réseaux acceptés.', 'pc') ?>
<ol class="doc-etapes">
  <li><strong>La commande</strong> : le client valide sa commande avec Tchin. Votre boutique crée le paiement chez Tchin (le montant de la commande, en XOF) et l’envoie sur sa page de paiement, sur votre boutique.</li>
  <li><strong>La feuille</strong> : elle s’ouvre toute seule. Le client paie en Mobile Money, en crypto ou avec son compte Tchin. S’il la ferme, « Payer avec Tchin » la rouvre sur le même paiement.</li>
  <li><strong>La confirmation</strong> : Tchin prévient votre boutique (webhook signé). La boutique relit le paiement chez Tchin : le montant et le mode doivent correspondre. Alors seulement la commande est payée, une seule fois, et le client voit « Commande reçue ».</li>
  <li><strong>Le rattrapage</strong> : si un webhook se perd, le site relit toutes les 5 minutes les paiements Tchin encore en attente des dernières 48 heures (commandes et boutons).</li>
</ol>
<?= note('Pas de remboursement : un paiement validé est définitif. Tchin ne rembourse pas, et la feuille le dit au client juste avant qu’il paie. Le bouton « Remboursement » de WooCommerce ne renvoie pas d’argent par Tchin.', 'attention') ?>

<h2 id="vendeurs">Les retraits des vendeurs (Dokan, WCFM)</h2>
<p>Avec une place de marché, <strong>Dokan</strong> ou <strong>WCFM Marketplace</strong>, Tchin peut payer les retraits de vos vendeurs. Sans l’une d’elles, ce réglage n’apparaît pas.</p>
<ol class="doc-etapes">
  <li><strong>Activez</strong> « Payer les retraits des vendeurs avec Tchin » dans les réglages. Tchin devient un moyen de retrait que vos vendeurs peuvent choisir : rien à remplir de leur côté.</li>
  <li><strong>Le vendeur demande un retrait</strong> de ses gains, comme d’habitude, en choisissant Tchin.</li>
  <li><strong>Vous validez la demande</strong> dans Dokan ou WCFM. La place de marché fait d’abord ses contrôles (solde du vendeur, minimum). Alors seulement l’extension crée un lien de retrait chez Tchin (<a href="/tchin/recevoir">Recevoir</a>). Si Tchin refuse (votre solde Tchin, un montant sous 100 F), la demande n’est pas marquée payée et le message s’affiche.</li>
  <li><strong>Le vendeur reçoit son argent</strong> : Tchin lui envoie le lien à l’e-mail de son compte, et il le retrouve dans son tableau de bord (« Recevoir mon argent »). Il choisit son numéro Mobile Money ou son adresse crypto, dans la feuille Tchin à vos couleurs.</li>
</ol>
<?= captures([
    ['woo-retraits-vendeur.webp', 'Le vendeur retrouve ses retraits dans son tableau de bord (ici WCFM).', 'pc'],
    ['woo-retraits-reglages.webp', 'Tchin › Retraits des vendeurs : envoyé, reçu, annulé.', 'pc'],
]) ?>
<ul>
  <li>L’argent part de <strong>votre solde Tchin</strong>, au moment où le vendeur le reçoit. Les frais de Tchin sont déduits du montant envoyé.</li>
  <li>Un retrait n’est envoyé qu’<strong>une fois</strong> par demande. Si le lien échoue ou est annulé, « Renvoyer » en crée un nouveau, seulement pour une demande que la place de marché a bien validée.</li>
  <li>Pas de remboursement : un envoi vers un mauvais numéro ou une mauvaise adresse ne peut être ni annulé ni repris. La feuille le dit au vendeur avant qu’il valide.</li>
</ul>

<h2 id="mises-a-jour">Les mises à jour</h2>
<p>Comme les autres extensions : quand une nouvelle version de Tchin sort, WordPress la montre dans Extensions et dans Tableau de bord › Mises à jour. Un clic sur « Mettre à jour maintenant », ou « Activer les mises à jour auto » pour ne plus y penser. Vos réglages, vos paiements et vos commandes restent.</p>
<?= capture('woo-maj.webp', 'Extensions : une nouvelle version de Tchin est prête, à installer en un clic.', 'pc') ?>
<ul>
  <li>Chaque version est <strong>signée par Wintg</strong> (Ed25519). Avant d’installer, l’extension vérifie l’empreinte de l’archive et la signature : une archive changée en route, ou annoncée sans la clé de Wintg, est refusée.</li>
  <li>L’archive ne vient que de <code>doc.wintg.group</code>. Votre site lit la dernière version au plus toutes les 6 heures ; menu Tchin › « Chercher une mise à jour » la relit tout de suite.</li>
  <li>Rien de votre site n’est envoyé pour savoir s’il y a une mise à jour.</li>
</ul>

<h2 id="securite">Sécurité</h2>
<ul>
  <li>La clé secrète est gardée <strong>chiffrée</strong> dans votre base (avec les clés de <code>wp-config.php</code>) et n’est jamais réaffichée.</li>
  <li>Chaque webhook est vérifié : signature HMAC-SHA256 avec votre clé secrète, envoi de moins de 10 minutes. Voir <a href="/tchin/webhooks">Webhooks et signature</a>.</li>
  <li>Le paiement est relu chez Tchin avant d’être compté : un montant ou un mode différent le laisse en attente (une commande reçoit une note).</li>
  <li>Un paiement n’est compté qu’une fois, même si le webhook et le client arrivent en même temps.</li>
  <li>Les boutons ne créent pas plus de 20 paiements par visiteur en 10 minutes.</li>
  <li>Les réglages ne sont ouverts qu’aux administrateurs (aux gestionnaires de la boutique avec WooCommerce), et chaque action est protégée par un jeton WordPress.</li>
</ul>

<h2 id="faq">Questions fréquentes</h2>
<h3>Faut-il WooCommerce ?</h3>
<p>Non. Sans WooCommerce, Tchin ajoute le bloc et le code court de paiement. Avec WooCommerce, il ajoute aussi Tchin à la caisse, et les retraits des vendeurs avec Dokan ou WCFM. C’est la même extension.</p>
<h3>Où arrive l’argent ?</h3>
<p>Sur votre compte Tchin : le solde du pays où le client a payé en Mobile Money, ou le solde de la crypto payée. Vous le retirez depuis votre tableau de bord Tchin.</p>
<h3>Ma boutique est en euros ou en dollars</h3>
<p>Tchin encaisse en franc CFA (XOF) : à la caisse, Tchin n’est proposé que si la boutique est en XOF. Les boutons de vos pages sont toujours en F CFA.</p>
<h3>Le client peut-il payer sur la page de Tchin ?</h3>
<p>Non : avec l’extension, le paiement se fait toujours dans la feuille, sur votre site. C’est plus rassurant pour le client, et le paiement se met à jour tout seul.</p>
<h3>Quelles versions ?</h3>
<p>WordPress 6.2 ou plus, PHP 7.4 ou plus ; pour la caisse, WooCommerce 7.6 ou plus. Essayé avec WordPress 7.1 et WooCommerce 11.2, Dokan 5.3 et WCFM 3.8.</p>
