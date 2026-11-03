<?php $page = ['titre' => 'Paiement en caisse', 'description' => 'Votre caisse envoie le montant à un écran client : le client montre son visage et tape son Tchin PIN.']; ?>
<span class="etiquette">Encaisser</span>
<h1>Paiement en caisse</h1>
<p class="chapeau">Votre logiciel de caisse termine le panier et envoie le montant à un <strong>écran client</strong> : une tablette ou un téléphone face au client. Le client montre son visage, tape son Tchin PIN, et c’est payé. Votre caisse suit le paiement ou reçoit un webhook signé.</p>
<?= note('Réservé aux comptes <strong>Business</strong> vérifiés. Le client paie depuis son compte Tchin : son visage doit y être enregistré (Paramètres › Sécurité) et le paiement par visage activé. De 200 à 500 000 FCFA par paiement.') ?>

<h2 id="etapes">Comment ça marche</h2>
<ol>
    <li><strong>Associez un écran</strong> : dans Tchin, page API › Écrans clients › Ajouter un écran. Un code à 6 chiffres s’affiche (10 minutes). Sur la tablette, ouvrez <code>tchin.tech/caisse</code> et tapez ce code. L’écran reste associé, même après un redémarrage.</li>
    <li><strong>Votre caisse envoie le montant</strong> à cet écran (<code>terminal_id</code>) par l’API.</li>
    <li><strong>L’écran client</strong> affiche le montant et ouvre la caméra. Le client montre son visage, sans geste. Tchin le reconnaît, puis lui demande son <strong>Tchin PIN</strong>.</li>
    <li><strong>Votre caisse est prévenue</strong> : webhook signé, ou lecture de l’état. Vous imprimez le ticket.</li>
</ol>
<p>Si le visage n’est pas reconnu (lumière, photo, solde…), l’écran laisse le client réessayer, jusqu’à 3 fois. Le paiement attend le client 5 minutes, puis expire.</p>

<h2 id="ecrans">Lister vos écrans</h2>
<?= point('GET', '/api/v1/terminals') ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "data": [
    { "id": "ecr_y9umcepnvrwbomtjst0f", "name": "Caisse 1", "paired": true, "online": true, "last_seen": "2026-10-20T09:12:40+00:00" }
  ]
}
TXT]) ?>

<h2 id="creer">Envoyer un paiement à un écran</h2>
<?= point('POST', '/api/v1/terminal/payments') ?>
<?= tableau(['Champ', 'Type', 'Description'], [
    ['terminal_id', 'texte', 'l’écran client (<code>ecr_…</code>), obligatoire.'],
    ['amount', 'entier', 'le montant en FCFA, de 200 à 500 000.'],
    ['reference', 'texte', 'votre référence (numéro du ticket).'],
    ['callback_url', 'URL', 'votre webhook : l’issue y arrive.'],
    ['env', 'texte', '<code>live</code> (par défaut) ou <code>test</code> : en test, l’écran propose « Simuler : payé / refusé », sans visage ni argent.'],
]) ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/terminal/payments \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_..." -H "TCHIN-PRIVATE-KEY: tchin_sk_..." \
  -H "Content-Type: application/json" \
  -d '{"terminal_id": "ecr_y9umcepnvrwbomtjst0f", "amount": 2500, "reference": "Ticket 0042", "callback_url": "https://wintg.group/webhook-tchin"}'
TXT,
'php' => <<<'TXT'
$ch = curl_init('https://tchin.tech/api/v1/terminal/payments');
curl_setopt_array($ch, [
    CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
    CURLOPT_POSTFIELDS => json_encode(['terminal_id' => 'ecr_y9umcepnvrwbomtjst0f', 'amount' => 2500,
        'reference' => 'Ticket 0042', 'callback_url' => 'https://wintg.group/webhook-tchin']),
    CURLOPT_HTTPHEADER => ['TCHIN-PUBLIC-KEY: '.getenv('TCHIN_PUBLIC_KEY'), 'TCHIN-PRIVATE-KEY: '.getenv('TCHIN_PRIVATE_KEY'),
        'Content-Type: application/json', 'Accept: application/json'],
]);
$r = json_decode(curl_exec($ch), true);
$id = $r['data']['id'];   // pvc_… : à garder avec le ticket
TXT,
'node' => <<<'TXT'
const r = await fetch('https://tchin.tech/api/v1/terminal/payments', {
  method: 'POST',
  headers: { 'TCHIN-PUBLIC-KEY': pk, 'TCHIN-PRIVATE-KEY': sk, 'Content-Type': 'application/json' },
  body: JSON.stringify({ terminal_id: 'ecr_y9umcepnvrwbomtjst0f', amount: 2500, reference: 'Ticket 0042' }),
});
const { data } = await r.json();
TXT,
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "data": {
    "id": "pvc_kqvfoxms4hn1ccvm5uwtdfou",
    "reference": "Ticket 0042",
    "terminal_id": "ecr_y9umcepnvrwbomtjst0f",
    "amount": 2500,
    "currency": "XOF",
    "status": "pending",
    "mode": "live",
    "customer": null,
    "failure_reason": null,
    "created_at": "2026-10-20T09:15:02+00:00",
    "completed_at": null
  }
}
TXT]) ?>
<p>Un écran ne montre qu’un paiement à la fois : un nouveau paiement annule celui qui attendait encore sur le même écran.</p>

<h2 id="suivre">Suivre le paiement</h2>
<?= point('GET', '/api/v1/terminal/payments/{id}') ?>
<?= tableau(['status', 'Ce que ça veut dire'], [
    ['<code>pending</code>', 'l’écran attend le visage du client.'],
    ['<code>processing</code>', 'reconnaissance du visage ou paiement en cours.'],
    ['<code>awaiting_pin</code>', 'client reconnu : il tape son Tchin PIN.'],
    ['<code>completed</code>', 'payé : l’argent est sur votre solde. <code>customer</code> donne son Tchin ID et son nom.'],
    ['<code>failed</code>', 'refusé (raison dans <code>failure_reason</code>).'],
    ['<code>expired</code>', 'le client ne s’est pas présenté (5 minutes) ou n’a pas tapé son PIN (2 minutes).'],
    ['<code>canceled</code>', 'annulé par votre caisse, ou remplacé par un nouveau paiement.'],
]) ?>

<h2 id="annuler">Annuler</h2>
<?= point('POST', '/api/v1/terminal/payments/{id}/cancel') ?>
<p>Possible tant que le client n’a pas payé (<code>pending</code> ou <code>awaiting_pin</code>). Sinon : <code>409</code>.</p>

<h2 id="webhook">Le webhook</h2>
<p>À chaque issue (<code>completed</code>, <code>failed</code>, <code>expired</code>, <code>canceled</code>), Tchin envoie à votre <code>callback_url</code> les mêmes champs que la réponse, avec <code>kind = "terminal"</code> et <code>event = "terminal_payment.completed"</code> (etc.). Pour la signature, <code>token</code> est l'identifiant <code>pvc_…</code>, <code>amount</code> le montant et <code>net</code> ce qui arrive sur votre solde (0 si non payé) : elle se vérifie comme pour les paiements, voir <a href="/tchin/webhooks#signature">Webhooks et signature</a>.</p>
<?= code(['json' => <<<'TXT'
{
  "kind": "terminal",
  "event": "terminal_payment.completed",
  "token": "pvc_kqvfoxms4hn1ccvm5uwtdfou",
  "id": "pvc_kqvfoxms4hn1ccvm5uwtdfou",
  "reference": "Ticket 0042",
  "terminal_id": "ecr_y9umcepnvrwbomtjst0f",
  "amount": 2500,
  "net": 2500,
  "currency": "XOF",
  "status": "completed",
  "mode": "live",
  "customer": { "tchin_id": "koffi@tchin", "name": "koffi" },
  "failure_reason": null,
  "created_at": "2026-10-20T09:15:02+00:00",
  "completed_at": "2026-10-20T09:15:41+00:00",
  "timestamp": 1792487741,
  "signature": "77e2…"
}
TXT], 'Le contenu de data (caisse)') ?>

<h2 id="tester">Tester</h2>
<p>Avec <code>"env": "test"</code>, l'écran client affiche le montant avec deux boutons, <strong>Simuler : payé</strong> et <strong>Simuler : refusé</strong>, sans caméra ni argent. Le webhook arrive avec <code>"mode": "test"</code> : votre caisse se teste de bout en bout avant d'installer l'écran en boutique.</p>

<h2 id="erreurs">Les erreurs</h2>
<?= tableau(['Réponse', 'Sens'], [
    ['422 « réservé aux comptes Business vérifiés »', 'le compte n’est pas Business, ou son identité n’est pas vérifiée'],
    ['422 « Montant de 200 à 500000 FCFA »', 'montant hors bornes'],
    ['422 « Écran client introuvable »', '<code>terminal_id</code> inconnu, ou d’un autre compte'],
    ['422 « Cet écran n’est pas encore associé »', 'tapez son code sur <code>tchin.tech/caisse</code>'],
    ['409 à l’annulation', 'le client a déjà payé (ou le paiement est déjà terminé)'],
]) ?>

<h2 id="tpe">Et les TPE Tchin ?</h2>
<p>Les futurs TPE Tchin seront des écrans clients comme les autres : votre intégration restera la même, il suffira d’associer le TPE avec son code.</p>
