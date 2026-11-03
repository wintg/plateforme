<?php $page = ['titre' => 'Paiements', 'description' => 'Créer un paiement, ouvrir la feuille Tchin sur votre site ou dans votre application, suivre son état, comprendre les frais et le montant reçu.']; ?>
<span class="etiquette">Encaisser</span>
<h1>Paiements</h1>
<p class="chapeau">Un paiement unique : votre serveur le crée, votre page ouvre la feuille Tchin, le client paie sans quitter votre site, et votre serveur est prévenu par un webhook signé.</p>
<?= captures([
    ['paiement-telephone.png', 'La feuille sur téléphone : elle monte du bas, à la hauteur de son contenu.', 'tel'],
    ['paiement-ordinateur.png', 'Sur ordinateur : la page de paiement entière, posée sur votre site.', 'pc'],
]) ?>

<h2 id="cycle">Le cycle d'un paiement</h2>
<ol class="doc-etapes">
  <li><strong>Création</strong> (<code>POST /api/v1/payments</code>) : le paiement existe, à l'état <code>pending</code>. Il a un <code>token</code> et une <code>payment_url</code>.</li>
  <li><strong>Ouverture</strong> : votre page ouvre la feuille avec le token. Le client choisit son moyen. Il peut fermer et rouvrir : le même token reprend le même paiement.</li>
  <li><strong>Paiement</strong> : en Mobile Money, une demande arrive sur son téléphone et il la valide avec son code secret ; en crypto, il envoie le montant exact à l'adresse donnée ; avec son compte Tchin, il tape son Tchin PIN.</li>
  <li><strong>Issue</strong> : <code>completed</code> (payé) ou <code>failed</code> (refusé : il peut réessayer dans la feuille, avec le même token). Chaque changement envoie un webhook à votre <code>callback_url</code>.</li>
</ol>
<p>Une fois payé, un token a fini son travail : pour un nouvel achat, créez un nouveau paiement.</p>

<h2 id="creer">Créer un paiement</h2>
<?= point('POST', '/api/v1/payments', 'crée un paiement et rend son token') ?>
<?= tableau(['Champ', 'Type', 'Description'], [
    ['amount', 'entier', '<strong>obligatoire</strong>. Votre prix, en F CFA, de 100 à 100 000 000. Avec les frais à la charge du client, il paiera un peu plus (voir <a href="#frais">les frais</a>).'],
    ['description', 'texte', 'ce que paie le client, affiché dans la feuille et sur son reçu (255 caractères au plus). Sans elle : « Paiement ».'],
    ['callback_url', 'URL', 'votre webhook pour CE paiement. Sans elle : l’adresse de webhook de l’application. Sans les deux : aucun webhook (lisez alors l’état).'],
    ['return_url', 'URL', 'où ramener le client après le paiement, quand il passe par la page de paiement (<code>payment_url</code>) plutôt que par la feuille.'],
    ['cancel_url', 'URL', 'où le ramener s’il abandonne sur la page de paiement.'],
    ['fees_on_customer', 'booléen', 'qui paie les frais pour CE paiement : <code>true</code> le client, <code>false</code> vous. Sans lui : le réglage de l’application.'],
    ['env', 'texte', '<code>test</code> ou <code>live</code>. Sans lui : <strong>test</strong>. Mettez <code>"env": "live"</code> pour encaisser pour de vrai.'],
]) ?>
<?= note('Un champ facultatif vide, fait d’espaces, ou resté en modèle (<code>&lt;return_url&gt;</code>, comme en envoient certains outils sans code) est simplement ignoré, et une adresse qui n’est pas une URL valide aussi : la création ne bloque pas pour ça.', 'info') ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"amount": 25000, "description": "Wintg Cloud - pack Pro",
       "callback_url": "https://wintg.group/webhook-tchin", "env": "live"}'
TXT,
'php' => <<<'TXT'
$p = $tchin->creerPaiement(25000, 'Wintg Cloud - pack Pro', 'https://wintg.group/webhook-tchin', ['env' => 'live']);
$token = $p['token'];          // à garder avec la commande
TXT,
'node' => <<<'TXT'
const p = await tchin.creerPaiement(25000, 'Wintg Cloud - pack Pro', 'https://wintg.group/webhook-tchin', { env: 'live' });
const token = p.token;         // à garder avec la commande
TXT,
'python' => <<<'TXT'
p = tchin.creer_paiement(25000, 'Wintg Cloud - pack Pro', 'https://wintg.group/webhook-tchin', env='live')
token = p['token']             # à garder avec la commande
TXT,
'java' => <<<'TXT'
String json = tchin.creerPaiement(25000, "Wintg Cloud - pack Pro", "https://wintg.group/webhook-tchin", Map.of("env", "live"));
TXT,
'go' => <<<'TXT'
p, err := c.CreerPaiement(25000, "Wintg Cloud - pack Pro", "https://wintg.group/webhook-tchin", map[string]any{"env": "live"})
token := p["token"]
TXT,
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "token": "jtkkbphr7azsn3",
  "payment_url": "https://tchin.tech/pay/jtkkbphr7azsn3",
  "env": "live"
}
TXT], 'Réponse') ?>
<?= tableau(['Champ', 'Description'], [
    ['token', 'l’identifiant du paiement : il ouvre la feuille, sert à lire l’état, et revient dans le webhook (champ <code>reference</code>).'],
    ['payment_url', 'la page de paiement complète, à donner en lien (e-mail, message, bouton) si vous n’ouvrez pas la feuille.'],
    ['env', 'le mode du paiement : <code>test</code> ou <code>live</code>.'],
]) ?>

<h2 id="ouvrir">Ouvrir la feuille</h2>
<h3>Sur un site web</h3>
<?= code(['html' => <<<'TXT'
<script src="https://tchin.tech/js/tchin-pay.js"></script>
<script>
  TchinPay.open({
    token: 'jtkkbphr7azsn3',                         // rendu par votre serveur (la payment_url marche aussi)
    onSuccess: function (r) { /* r.token, r.status = 'success' : affichez « merci » */ },
    onPending: function (r) { /* la demande est partie sur le téléphone du client */ },
    onFailed: function (r) { /* refusé : le client peut réessayer dans la feuille */ },
    onClose: function (r) { /* r.reason : closed | success | replaced */ },
    apparence: { couleur: '#0B6E4F', accent: '#F2B950', logo: 'accent' }  // facultatif : vos couleurs
  });
</script>
TXT]) ?>
<?= tableau(['Option', 'Description'], [
    ['token', '<strong>obligatoire</strong>. Le token rendu par <code>POST /payments</code>. La <code>payment_url</code> entière est aussi acceptée.'],
    ['onSuccess(r)', 'le client a payé (<code>r.status = "success"</code>). La feuille montre « Paiement réussi » deux secondes, puis se ferme toute seule.'],
    ['onPending(r)', 'le paiement attend une action du client hors de la feuille (valider sur son téléphone).'],
    ['onFailed(r)', 'le paiement a été refusé. La feuille reste ouverte : le client peut changer de moyen ou réessayer.'],
    ['onClose(r)', 'la feuille s’est fermée. <code>r.reason</code> : <code>closed</code> (le client l’a fermée, ou a touché à côté), <code>success</code> (après un paiement réussi), <code>replaced</code> (une autre feuille a été ouverte).'],
    ['apparence', 'facultatif. Les couleurs de la feuille et le logo Tchin : voir <a href="#apparence">Aux couleurs de votre site</a>.'],
]) ?>
<?= tableau(['Fonction', 'Rôle'], [
    ['TchinPay.open(options)', 'ouvre la feuille de paiement (alias : <code>TchinPay.ouvrir</code>). Pour un paiement ou la première échéance d’un abonnement.'],
    ['TchinPay.receive(options)', 'ouvre la feuille « Recevoir », pour un versement (alias : <code>TchinPay.recevoir</code>). Voir <a href="/tchin/recevoir">Recevoir</a>.'],
    ['TchinPay.close()', 'ferme la feuille ouverte (alias : <code>TchinPay.fermer</code>).'],
]) ?>
<ul>
  <li>Sur <strong>téléphone</strong>, la feuille monte du bas et prend exactement la hauteur de son contenu : elle grandit quand le client choisit, sans jamais dépasser l'écran.</li>
  <li>Sur <strong>ordinateur</strong>, elle montre la page de paiement complète : votre application et le montant à gauche, le paiement à droite.</li>
  <li>Elle est servie par Tchin, dans un cadre isolé de votre page : seules ses couleurs et le logo se choisissent, et votre page ne voit ni le numéro, ni le code du client. Le client voit le nom et l'image de <strong>votre application</strong>.</li>
  <li>Un paiement validé est <strong>définitif</strong> : Tchin ne rembourse pas. La feuille le dit au client, juste au-dessus de « Paiement sécurisé par Tchin ».</li>
  <li>Une seule feuille à la fois : en ouvrir une autre ferme la première (<code>replaced</code>).</li>
  <li>La feuille se souvient du dernier moyen utilisé sur l'appareil du client, et Letou, l'assistant de Tchin, l'aide à chaque étape.</li>
</ul>

<h3 id="apparence">Aux couleurs de votre site</h3>
<p>Passez <code>apparence</code> à <code>TchinPay.open</code> (et à <code>TchinPay.receive</code>) : la feuille prend vos couleurs, n'importe lesquelles. Le texte posé sur une couleur se choisit tout seul, clair ou foncé, pour rester lisible. Les écrans suivants de la feuille (attente, réussite) gardent la même apparence.</p>
<?= tableau(['Clé', 'Valeur', 'Ce qui change'], [
    ['couleur', '<code>#RRGGBB</code>', 'les boutons, l’onglet choisi et les menus (noir de Tchin par défaut).'],
    ['accent', '<code>#RRGGBB</code>', 'les montants, les pastilles et les voyants (orange de Tchin par défaut).'],
    ['panneau', '<code>#RRGGBB</code>', 'la carte de gauche sur ordinateur, ce que le client paie (par défaut : <code>couleur</code>).'],
    ['logo', '<code>orange</code> · <code>noir</code> · <code>accent</code> · <code>aucun</code>', 'le logo Tchin du pied de la feuille : orange (défaut), noir, à votre couleur d’accent, ou masqué (ni logo ni « sécurisé par Tchin »).'],
]) ?>
<?= note('Déjà intégré ? Rien ne change : votre code marche tel quel, sans <code>apparence</code> la feuille garde les couleurs de Tchin. Pour vos couleurs, ajoutez seulement <code>apparence</code> à votre appel <code>TchinPay.open</code> : aucun autre changement, ni côté serveur ni dans vos clés. Essayez-le d’abord dans le <a href="https://demo.tchin.tech/">playground</a>.', 'astuce') ?>
<p>Une valeur qui n'est pas une couleur <code>#RRGGBB</code> (ou un logo hors de la liste) est simplement ignorée : la feuille garde celle de Tchin. Sur la page de paiement sans JavaScript, ajoutez les mêmes réglages à l'adresse : <code>payment_url?couleur=0B6E4F&amp;accent=F2B950&amp;logo=noir</code> (sans le <code>#</code>).</p>
<?= note('Avec WordPress ou WooCommerce, rien à coder : choisissez les couleurs et le logo dans le menu Tchin de l’extension, avec un aperçu en direct (voir <a href="/tchin/woocommerce/#apparence">WordPress et WooCommerce</a>).', 'info') ?>

<h3>Dans une application mobile</h3>
<?= code([
'kotlin' => <<<'TXT'
TchinPay.open(this, token, object : TchinPay.Ecouteur {
    override fun onSuccess(token: String) { /* demandez la confirmation à votre serveur */ }
    override fun onClose(token: String, raison: String) {}
})
TXT,
'swift' => <<<'TXT'
TchinPay.open(depuis: self, token: token,
              onSuccess: { token in /* demandez la confirmation à votre serveur */ },
              onClose: { token, raison in })
TXT,
'dart' => <<<'TXT'
final r = await TchinPay.open(context, token); // 'success' | 'closed'
TXT,
'js' => <<<'TXT'
// React Native
<TchinPay token={token} onSuccess={() => {}} onClose={() => setToken(null)} />

// Cordova, Capacitor, Ionic
TchinCordova.payer({ token: token, onSuccess: function () {}, onClose: function () {} });
TXT,
]) ?>
<p>Les kits mobiles ouvrent la même feuille dans une vue web ; les portefeuilles crypto et les applications de paiement du téléphone s'ouvrent dans le système. Ils sont sur la page <a href="/tchin/kits">Kits à télécharger</a>.</p>

<h3>Sans JavaScript : la page de paiement</h3>
<p>Pour un lien dans un e-mail, un SMS, un message WhatsApp ou un bouton simple, donnez la <code>payment_url</code> : c'est la même chose que la feuille, en page entière, sur <code>tchin.tech</code>. Après le paiement, la page affiche « Paiement réussi » puis ramène le client à votre <code>return_url</code>, avec <code>?status=success&amp;token=…</code> ajouté à l'adresse (sans <code>return_url</code> : la page d'où il venait). S'il abandonne, il revient à <code>cancel_url</code>.</p>
<?= note('Une adresse de retour se recopie et se modifie : ne livrez jamais sur la seule arrivée du client sur votre <code>return_url</code>. Relisez l’état depuis votre serveur, ou attendez le webhook.', 'attention') ?>

<h2 id="etat">Suivre l'état</h2>
<?= point('GET', '/api/v1/payments/{token}/status', 'l’état d’un paiement, lu à la source') ?>
<?= code([
'curl' => <<<'TXT'
curl https://tchin.tech/api/v1/payments/jtkkbphr7azsn3/status \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" -H "Accept: application/json"
TXT,
'php' => "\$e = \$tchin->etatPaiement('jtkkbphr7azsn3');\nif (\$e['status'] === 'completed') { /* livrez */ }",
'node' => "const e = await tchin.etatPaiement('jtkkbphr7azsn3');\nif (e.status === 'completed') { /* livrez */ }",
'python' => "e = tchin.etat_paiement('jtkkbphr7azsn3')\nif e['status'] == 'completed':\n    pass  # livrez",
'java' => 'String json = tchin.etatPaiement("jtkkbphr7azsn3");',
'go' => 'e, err := c.EtatPaiement("jtkkbphr7azsn3")',
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "token": "jtkkbphr7azsn3",
  "status": "completed",
  "amount": 25000,
  "currency": "XOF",
  "env": "live",
  "customer": { "name": "Koffi", "email": "koffi@example.com", "phone": "+22890112233" },
  "method": "t-money-togo"
}
TXT], 'Réponse') ?>
<?= tableau(['Champ', 'Description'], [
    ['status', 'l’état (tableau ci-dessous).'],
    ['amount', 'votre prix, tel que vous l’avez créé (sans les frais ajoutés au client).'],
    ['currency', 'toujours <code>XOF</code> : le prix est en F CFA, même payé en crypto.'],
    ['env', '<code>test</code> ou <code>live</code>.'],
    ['customer', 'ce que le client a donné en payant (nom, e-mail, téléphone), ou <code>null</code> s’il n’a pas encore payé.'],
    ['method', 'présent dès qu’il y a un paiement : le moyen utilisé (<code>t-money-togo</code>, <code>mtn-benin</code>, <code>crypto-usdt</code>, <code>tchin</code>…).'],
    ['crypto', 'présent seulement pour un paiement en crypto : la crypto, la quantité exacte attendue, l’adresse et l’état du virement.'],
]) ?>
<?= tableau(['Statut', 'Sens', 'Que faire'], [
    ['pending', 'en attente : pas encore payé, ou demande en cours sur le téléphone du client', 'attendre ; rouvrir la feuille si le client revient'],
    ['completed', 'payé', 'livrer, une seule fois'],
    ['failed', 'refusé (code faux, solde du client insuffisant, demande expirée)', 'proposer de réessayer : même token, ou un nouveau paiement'],
    ['cancelled', 'annulé', 'créer un nouveau paiement si le client veut toujours acheter'],
]) ?>
<p>En crypto, lire l'état regarde aussi la blockchain tout de suite : un virement arrivé est vu sans attendre.</p>

<h2 id="frais">Les frais et le montant reçu</h2>
<p>Les frais dépendent du moyen choisi par le client (Mobile Money 4 %, crypto 2 %, compte Tchin 0 %) et de qui les paie :</p>
<?= tableau(['', 'Frais à la charge du client', 'Frais à votre charge'], [
    ['Prix créé (<code>amount</code>)', '25 000 F', '25 000 F'],
    ['Le client paie (Mobile Money)', '26 042 F', '25 000 F'],
    ['Frais Tchin', '1 042 F', '1 000 F'],
    ['Vous recevez', '<strong>25 000 F</strong>', '<strong>24 000 F</strong>'],
]) ?>
<p>Avec les frais à la charge du client, le prix affiché monte pour que vous receviez exactement votre prix : <code>payé = prix ÷ (1 − taux)</code>, arrondi au franc supérieur. Avec les frais à votre charge : <code>reçu = prix − prix × taux</code>. Le webhook donne les trois nombres : <code>amount</code> (ce que le client a payé), <code>fee</code> et <code>net</code> (ce que vous recevez).</p>
<p>L'argent arrive sur <strong>votre solde du pays</strong> où le client a payé (Mobile Money), ou sur <strong>votre solde de la crypto</strong> payée (USDT sur votre solde USDT, etc., sans conversion). Payé avec un compte Tchin, il arrive sur le même solde que celui du client, sans frais. Vous le retirez ensuite depuis votre tableau de bord, vers un numéro ou une adresse.</p>
<?= note('Le badge <code>-0,25 %</code> : un moyen tiré chaque jour donne 0,25 % de réduction au client. C’est Tchin qui la paie : vous recevez la même chose.', 'astuce') ?>

<h2 id="bonnes-pratiques">Bonnes pratiques</h2>
<ul>
  <li><strong>Un paiement par commande</strong>, créé au moment où le client veut payer. Enregistrez le <code>token</code> avec la commande avant d'ouvrir la feuille.</li>
  <li><strong>Au webhook</strong>, vérifiez la signature, retrouvez la commande par <code>reference</code>, vérifiez <code>mode</code> et le montant (<code>net</code> ou <code>amount</code>), puis livrez sur <code>completed</code> seulement, une seule fois.</li>
  <li><strong>Pas de webhook reçu</strong> au bout de quelques minutes alors que le client dit avoir payé : lisez l'état. C'est toujours lui qui tranche.</li>
  <li><strong>Le client change d'avis</strong> sur le montant : créez un nouveau paiement. Un paiement garde son montant.</li>
</ul>

<h2 id="erreurs">Erreurs courantes</h2>
<?= tableau(['Réponse', 'Cause', 'Solution'], [
    ['401 « Clés API manquantes »', 'un des deux en-têtes est absent (souvent une variable d’environnement vide)', 'vérifier <code>TCHIN-PUBLIC-KEY</code> et <code>TCHIN-PRIVATE-KEY</code>'],
    ['422 sur <code>amount</code>', 'montant absent, décimal, en texte ou hors de 100 à 100 000 000', 'envoyer un entier en F CFA'],
    ['404 « Paiement introuvable »', 'le token vient d’une autre application, ou est mal recopié', 'lire l’état avec les clés de l’application qui l’a créé'],
    ['La feuille dit « Mode test »', '<code>env</code> absent : le défaut est <code>test</code>', 'ajouter <code>"env": "live"</code>'],
    ['Pas de webhook', 'ni <code>callback_url</code>, ni adresse dans l’application ; ou adresse en HTTP, locale ou injoignable', 'donner une adresse HTTPS publique'],
]) ?>
