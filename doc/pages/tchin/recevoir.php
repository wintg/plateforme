<?php $page = ['titre' => 'Recevoir (feuille)', 'description' => 'Envoyer de l’argent à un client qui choisit lui-même où le recevoir, Mobile Money ou crypto, dans la feuille Tchin : création, frais, suivi, annulation et webhooks.']; ?>
<span class="etiquette">Verser</span>
<h1>Recevoir</h1>
<p class="chapeau">Des gains, un retrait de solde chez vous, les ventes d’un vendeur : vous fixez le montant, et votre client choisit où le recevoir dans la feuille Tchin, un numéro Mobile Money ou une adresse crypto. Vous n'avez rien à lui demander.</p>
<?= captures([
    ['recevoir-telephone.png', 'Sur téléphone : le pays, le réseau et le numéro ; ce que le client reçoit.', 'tel'],
    ['recevoir-ordinateur.png', 'Sur ordinateur : votre application et le montant à gauche, où recevoir à droite.', 'pc'],
]) ?>

<h2 id="quand">Recevoir ou versement direct ?</h2>
<?= tableau(['', 'Recevoir (cette page)', 'Versement direct'], [
    ['Qui choisit où l’argent arrive', 'le client, dans la feuille', 'vous, dans l’appel'],
    ['Vous devez connaître', 'seulement le montant', 'le numéro et le réseau, ou l’adresse crypto'],
    ['Erreur de numéro', 'impossible : le client tape le sien et le voit', 'à votre charge'],
    ['Idéal pour', 'gains de vos clients, retraits de portefeuille, vendeurs d’une place de marché', 'vos vendeurs, livreurs, partenaires réguliers'],
]) ?>

<h2 id="creer">Créer un versement</h2>
<?= point('POST', '/api/v1/payouts/links', 'crée le versement et rend son token') ?>
<?= tableau(['Champ', 'Type', 'Description'], [
    ['amount', 'nombre', '<strong>obligatoire</strong>. Le montant en F CFA. En Mobile Money, le client pourra recevoir de 500 à 1 500 000 F ; en crypto, il est converti au cours du moment.'],
    ['title', 'texte', 'un titre vu par le client (« Vos gains WG-1042 »), 80 caractères au plus.'],
    ['description', 'texte', 'une précision (255 caractères).'],
    ['message', 'texte', 'un mot pour le client (255 caractères).'],
    ['customer_email', 'e-mail', 'facultatif : le lien part aussi par e-mail, et le client peut le retirer plus tard, depuis n’importe quel appareil.'],
    ['external_ref', 'texte', 'votre référence (numéro de commande ou de versement), rendue partout.'],
    ['callback_url', 'URL', 'votre webhook pour ce versement. Sans elle : celle de l’application.'],
    ['env', 'texte', '<code>test</code> ou <code>live</code>. Sans lui : <strong>live</strong>.'],
]) ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payouts/links \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"amount": 15000, "title": "Vos gains WG-1042", "external_ref": "WG-1042",
       "callback_url": "https://wintg.group/webhook-tchin", "env": "live"}'
TXT,
'php' => <<<'TXT'
$v = $tchin->creerVersement(15000, ['title' => 'Vos gains WG-1042', 'external_ref' => 'WG-1042', 'env' => 'live'], 'https://wintg.group/webhook-tchin');
// $v['token'] : ouvrez la feuille Recevoir
TXT,
'node' => "const v = await tchin.creerVersement(15000, { title: 'Vos gains WG-1042', external_ref: 'WG-1042', env: 'live' }, 'https://wintg.group/webhook-tchin');",
'python' => "v = tchin.creer_versement(15000, 'https://wintg.group/webhook-tchin', title='Vos gains WG-1042', external_ref='WG-1042', env='live')",
'java' => 'String json = tchin.creerVersement(15000, "https://wintg.group/webhook-tchin", Map.of("title", "Vos gains WG-1042", "env", "live"));',
'go' => 'v, err := c.CreerVersement(15000, "https://wintg.group/webhook-tchin", map[string]any{"title": "Vos gains WG-1042", "env": "live"})',
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "message": "Ouvrez la feuille avec ce token : TchinPay.receive({ token }).",
  "token": "wnbjhfffsnhiu8",
  "url": "https://tchin.tech/retrait/wnbjhfffsnhiu8",
  "payout": {
    "token": "wnbjhfffsnhiu8",
    "status": "open",
    "method": "choice",
    "amount": 15000,
    "currency": "XOF",
    "payout_currency": null,
    "fee": null,
    "net": null,
    "recipient": null,
    "mode": "live",
    "external_ref": "WG-1042",
    "url": "https://tchin.tech/retrait/wnbjhfffsnhiu8",
    "created_at": "2026-11-03T14:20:05+00:00",
    "paid_at": null
  }
}
TXT], 'Réponse (201)') ?>
<p>Puis, dans votre page, ouvrez la feuille <strong>Recevoir</strong> :</p>
<?= code(['html' => <<<'TXT'
<script src="https://tchin.tech/js/tchin-pay.js"></script>
<script>
  TchinPay.receive({
    token: v.token,                                   // rendu par votre serveur
    onSuccess: function () { /* l'argent est parti vers le client */ },
    onPending: function () { /* envoi en cours chez le réseau */ },
    onFailed: function () { /* échec, ou versement annulé */ },
    onClose: function () {},
    apparence: { couleur: '#0B6E4F', logo: 'noir' }  // facultatif : comme TchinPay.open
  });
</script>
TXT]) ?>
<p>Sans JavaScript, donnez le lien <code>url</code> au client (e-mail, message) : la même feuille s'ouvre en page entière. Dans une application mobile, chaque kit a sa fonction <code>receive</code>. La feuille « Recevoir » prend les mêmes couleurs que la feuille de paiement : voir <a href="/tchin/paiements/#apparence">Aux couleurs de votre site</a>.</p>
<?= note('Pas de remboursement : un envoi vers un mauvais numéro ou une mauvaise adresse ne peut être ni annulé ni repris. La feuille le dit à la personne avant qu’elle valide ; c’est à elle de vérifier son numéro ou son adresse.', 'attention') ?>
<p>Avec WooCommerce et une place de marché (Dokan ou WCFM Marketplace), les retraits des vendeurs passent par ce même lien : l’extension Tchin le crée quand vous validez la demande, et le vendeur le retrouve dans son tableau de bord (« Recevoir mon argent »).</p>

<h2 id="logique">Ce qui se passe</h2>
<h3>Mobile Money</h3>
<ol class="doc-etapes">
  <li>Le client choisit le pays, le réseau et tape son numéro. La feuille lui montre les frais et ce qu'il reçoit, avant qu'il confirme.</li>
  <li>Tchin prend sur <strong>votre solde du pays de réception</strong>. S'il ne suffit pas, vos <strong>autres soldes de pays le complètent</strong> : un transfert entre vos soldes, visible dans vos transactions.</li>
  <li>Le versement part vers le numéro, en quelques secondes. Pas assez sur tous vos soldes : refusé, rien n'est pris, et le client le voit.</li>
</ol>
<h3>Crypto</h3>
<ol class="doc-etapes">
  <li>Le client choisit sa crypto (USDT, TRX, BNB, SOL, GRAM) et colle son adresse (un bouton <strong>Coller</strong>). L'adresse est vérifiée pour le réseau choisi.</li>
  <li>Le montant est converti au cours du moment et pris sur <strong>votre solde de cette crypto</strong>. Pas assez : refusé.</li>
  <li>L'envoi part sur le réseau ; la confirmation arrive en quelques secondes à quelques minutes.</li>
</ol>
<p>Un lien ne sert qu'<strong>une fois</strong> : dès que le client a retiré, il est fermé.</p>

<h2 id="frais">Les frais</h2>
<p>Selon le réglage de votre application (<em>frais de versement</em>) :</p>
<ul>
  <li><strong>À votre charge</strong> : le client reçoit exactement <code>amount</code> ; votre solde paie le montant et les frais.</li>
  <li><strong>À la charge du client</strong> : les frais sont pris dans le montant, il reçoit un peu moins (la feuille le lui montre avant).</li>
</ul>
<p>Mobile Money : 3,4 %, plus le transfert entre vos soldes de pays s'il en faut un. Crypto : 1 % plus le coût réel du réseau (et 1,1 TRX la première fois qu'une adresse TRON reçoit des TRX).</p>

<h2 id="suivre">Suivre et annuler</h2>
<?= point('GET', '/api/v1/payouts/links/{token}', 'l’état du versement') ?>
<?= point('POST', '/api/v1/payouts/links/{token}/cancel', 'l’annuler, tant que le client n’a pas retiré') ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "payout": {
    "token": "wnbjhfffsnhiu8",
    "status": "completed",
    "method": "mobile_money",
    "country": "TG",
    "currency": "XOF",
    "payout_currency": "XOF",
    "amount": 15000,
    "fee": 528,
    "net": 15000,
    "recipient": { "moyen": "momo", "pays": "TG", "methode": "t-money-togo", "telephone": "90112233" },
    "mode": "live",
    "external_ref": "WG-1042",
    "fail_reason": null,
    "url": "https://tchin.tech/retrait/wnbjhfffsnhiu8",
    "created_at": "2026-11-03T14:20:05+00:00",
    "paid_at": "2026-11-03T14:22:11+00:00"
  }
}
TXT], 'Réponse') ?>
<?= tableau(['Champ', 'Description'], [
    ['status', 'l’état (tableau ci-dessous).'],
    ['method', '<code>choice</code> tant que le client n’a pas choisi, puis <code>mobile_money</code> ou <code>crypto</code>.'],
    ['amount, currency', 'le montant que vous avez créé, en F CFA.'],
    ['payout_currency', 'la monnaie de ce qui part vers le client : <code>XOF</code> en Mobile Money, la crypto choisie sinon. <code>fee</code> et <code>net</code> sont dans cette monnaie.'],
    ['fee, net', 'les frais, et ce que le client a reçu.'],
    ['recipient', 'où l’argent est parti : pays, réseau et numéro, ou crypto et adresse.'],
    ['fail_reason', 'la raison d’un échec, en clair.'],
    ['paid_at', 'quand l’argent est parti.'],
]) ?>
<?= tableau(['Statut', 'Sens'], [
    ['open', 'le client n’a pas encore choisi : vous pouvez annuler'],
    ['processing', 'l’envoi est en cours chez le réseau'],
    ['completed', 'l’argent est arrivé'],
    ['failed', 'échec : rien n’a été perdu, l’argent est revenu sur vos soldes'],
    ['cancelled', 'annulé par vous'],
]) ?>

<h2 id="webhook">Le webhook</h2>
<p>À chaque changement d'état (sauf <code>open</code>), une seule fois par état, votre <code>callback_url</code> reçoit un webhook signé avec <code>kind = "payout_link"</code> :</p>
<?= code(['json' => <<<'TXT'
{
  "response_code": "00",
  "response_text": "Décaissement completed",
  "reference": "wnbjhfffsnhiu8",
  "token": "wnbjhfffsnhiu8",
  "kind": "payout_link",
  "status": "completed",
  "fail_reason": "",
  "amount": 15000,
  "fee": 528,
  "net": 15000,
  "currency": "XOF",
  "payout_currency": "XOF",
  "country": "TG",
  "method": "t-money-togo",
  "mode": "live",
  "recipient": { "moyen": "momo", "pays": "TG", "methode": "t-money-togo", "telephone": "90112233" },
  "external_ref": "WG-1042",
  "timestamp": 1793715731,
  "signature": "51be…"
}
TXT], 'Le contenu de data (Recevoir)') ?>

<h2 id="tester">Tester</h2>
<p>Avec <code>"env": "test"</code>, la feuille Recevoir fonctionne comme en vrai, mais aucun argent ne part et aucun solde ne bouge : le versement passe tout de suite à <code>completed</code>, et le webhook arrive avec <code>"mode": "test"</code>.</p>
