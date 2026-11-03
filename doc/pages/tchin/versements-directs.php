<?php $page = ['titre' => 'Versements directs', 'description' => 'Verser directement à un numéro Mobile Money ou à une adresse crypto que vous connaissez déjà : préparer, envoyer, suivre, les frais, les erreurs et votre solde.']; ?>
<span class="etiquette">Verser</span>
<h1>Versements directs</h1>
<p class="chapeau">Vous connaissez déjà le numéro ou l'adresse (vos vendeurs, vos livreurs, vos partenaires) : versez directement depuis votre solde Tchin, sans feuille et sans rien demander au destinataire.</p>
<?= note('Pour un client qui choisit lui-même où recevoir, utilisez plutôt <a href="/tchin/recevoir">Recevoir</a> : il tape son propre numéro, et aucune erreur de destinataire n’est possible.', 'astuce') ?>
<?= note('Les versements directs n’ont pas de mode test : chaque appel réussi envoie de l’<strong>argent réel</strong>. Essayez d’abord avec un petit montant vers votre propre numéro.', 'attention') ?>

<h2 id="mobile-money">Vers un numéro Mobile Money</h2>
<p>Deux appels, pour que rien ne parte par erreur : <strong>préparer</strong> (Tchin vérifie le pays, le réseau, calcule les frais et réserve de quoi payer), puis <strong>envoyer</strong>.</p>

<h3>1. Préparer</h3>
<?= point('POST', '/api/v1/disburse/initiate', 'prépare le versement et rend un disburse_token') ?>
<?= tableau(['Champ', 'Type', 'Description'], [
    ['account_alias', 'texte', '<strong>obligatoire</strong>. Le numéro du destinataire, sans indicatif (« 90112233 »).'],
    ['amount', 'entier', '<strong>obligatoire</strong>. Le montant en F CFA, 200 minimum. Frais à votre charge : ce que le destinataire reçoit. Frais au destinataire : ce qui quitte votre solde.'],
    ['withdraw_mode', 'texte', '<strong>obligatoire</strong>. Le réseau du destinataire : <code>t-money-togo</code>, <code>moov-togo</code>, <code>mtn-benin</code>, <code>moov-benin</code>, <code>celtiis-benin</code>, <code>orange-money-burkina</code> ou <code>moov-burkina</code>. Le pays en découle.'],
    ['callback_url', 'URL', 'votre webhook pour ce versement. Sans elle : celle de l’application.'],
]) ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/disburse/initiate \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"account_alias": "90112233", "amount": 5000, "withdraw_mode": "t-money-togo",
       "callback_url": "https://wintg.group/webhook-tchin"}'
TXT,
'php' => <<<'TXT'
function tchin(string $chemin, array $corps): array
{
    $ch = curl_init('https://tchin.tech/api/v1'.$chemin);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_POSTFIELDS => json_encode($corps),
        CURLOPT_HTTPHEADER => ['TCHIN-PUBLIC-KEY: '.getenv('TCHIN_PUBLIC_KEY'), 'TCHIN-PRIVATE-KEY: '.getenv('TCHIN_PRIVATE_KEY'),
            'Content-Type: application/json', 'Accept: application/json'],
    ]);

    return json_decode(curl_exec($ch), true) ?? [];
}

$p = tchin('/disburse/initiate', ['account_alias' => '90112233', 'amount' => 5000, 'withdraw_mode' => 't-money-togo',
    'callback_url' => 'https://wintg.group/webhook-tchin']);
if (! empty($p['success'])) {
    $e = tchin('/disburse/submit', ['disburse_token' => $p['disburse_token']]); // gardez le jeton avec le versement
}
TXT,
'node' => <<<'TXT'
const tchin = (chemin, corps) => fetch('https://tchin.tech/api/v1' + chemin, {
  method: 'POST',
  headers: { 'TCHIN-PUBLIC-KEY': process.env.TCHIN_PUBLIC_KEY, 'TCHIN-PRIVATE-KEY': process.env.TCHIN_PRIVATE_KEY,
             'Content-Type': 'application/json', 'Accept': 'application/json' },
  body: JSON.stringify(corps),
}).then((r) => r.json());

const p = await tchin('/disburse/initiate', { account_alias: '90112233', amount: 5000, withdraw_mode: 't-money-togo',
  callback_url: 'https://wintg.group/webhook-tchin' });
if (p.success) {
  const e = await tchin('/disburse/submit', { disburse_token: p.disburse_token }); // gardez le jeton avec le versement
}
TXT,
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "disburse_token": "xRu8mZkq4Lw0p2Hn",
  "country": "TG",
  "amount": 5000,
  "fee": 170,
  "debited": 5170
}
TXT], 'Réponse') ?>
<?= tableau(['Champ', 'Description'], [
    ['disburse_token', 'l’identifiant du versement : pour l’envoyer et le suivre.'],
    ['country', 'le pays du réseau choisi.'],
    ['amount', 'ce que le destinataire va recevoir.'],
    ['fee', 'les frais de Tchin (3,4 %).'],
    ['debited', 'ce qui quittera votre solde.'],
    ['rebalanced, rebalance_fee', 'présents seulement si votre solde du pays ne suffisait pas : les transferts faits depuis vos autres soldes de pays, et leur coût.'],
]) ?>

<h3>2. Envoyer</h3>
<?= point('POST', '/api/v1/disburse/submit', '{ "disburse_token": "…" } : envoie l’argent') ?>
<?= code(['json' => <<<'TXT'
{ "success": true, "status": "success", "message": "Déboursement réussi.", "transaction_id": "PD-8812734" }
TXT], 'Réponse') ?>
<?= tableau(['status', 'Sens', 'Que faire'], [
    ['success', 'l’argent est parti : votre solde est débité de <code>debited</code>', 'rien'],
    ['pending', 'le réseau n’a pas encore répondu : le versement a pu partir', '<strong>ne renvoyez pas</strong> ; lisez l’état, ou attendez le webhook'],
    ['failed', 'refusé par le réseau (numéro inconnu, compte du destinataire plein…) : rien n’est débité', 'corriger, puis préparer un nouveau versement'],
]) ?>
<p>Rappeler <code>submit</code> avec un jeton déjà envoyé ne renvoie pas l'argent : la réponse dit « Déjà traité ».</p>

<h3>3. Suivre</h3>
<?= point('POST', '/api/v1/disburse/status', '{ "disburse_token": "…" } : l’état, lu chez le réseau') ?>
<p>La réponse donne <code>status</code> (<code>success</code>, <code>pending</code> ou <code>failed</code>) et les détails du réseau. Un versement passé à <code>success</code> entre-temps est alors finalisé sur votre solde.</p>

<h3>Les frais et ce qui quitte votre solde</h3>
<?= tableau(['Réglage de l’application', 'Vous envoyez amount = 5 000', 'Le destinataire reçoit', 'Votre solde paie'], [
    ['Frais à votre charge (par défaut)', '5 000 F', '5 000 F', '5 170 F'],
    ['Frais au destinataire', '5 000 F', '4 830 F', '5 000 F'],
]) ?>
<p>Si votre solde du pays du destinataire ne suffit pas, Tchin rassemble ce qui manque depuis vos autres soldes de pays (même monnaie), au tarif habituel du transfert entre soldes, avant de conclure. Si votre compte a été parrainé, vos premiers versements par l'API peuvent être offerts : <code>fee</code> vaut alors 0.</p>

<h3>Les erreurs</h3>
<?= tableau(['Réponse', 'Sens'], [
    ['400 « withdraw_mode non pris en charge »', 'le réseau n’existe pas ou ne sait pas verser'],
    ['400 « Pays … non pris en charge »', 'Tchin verse au Togo, au Bénin et au Burkina Faso'],
    ['400 « Solde insuffisant sur le pays … »', 'même en rassemblant vos autres soldes : la réponse donne <code>balance</code>, <code>required</code>, <code>fee</code> et <code>available_zone</code>'],
    ['422 « Après les frais… »', 'frais au destinataire : il recevrait moins de 100 F'],
    ['423', 'un contrôle de sécurité suspend les versements du compte : notre équipe vérifie, contactez le support'],
    ['404 « Déboursement introuvable »', '<code>disburse_token</code> inconnu, ou d’un autre compte'],
]) ?>

<h2 id="crypto">Vers une adresse crypto</h2>
<?= point('POST', '/api/v1/payouts/crypto', 'envoie depuis votre solde crypto, en un appel') ?>
<?= tableau(['Champ', 'Type', 'Description'], [
    ['currency', 'texte', '<strong>obligatoire</strong>. <code>USDT</code> (TRON, TRC-20), <code>TRX</code>, <code>BNB</code> (BNB Smart Chain), <code>SOL</code> ou <code>GRAM</code> (TON).'],
    ['address', 'texte', '<strong>obligatoire</strong>. L’adresse du destinataire, sur le bon réseau. Elle est vérifiée avant l’envoi.'],
    ['amount', 'nombre', '<strong>obligatoire</strong>. La quantité de crypto (au moins le minimum de la crypto, voir <a href="/tchin/moyens#crypto">les moyens</a>). Frais à votre charge : ce que l’adresse reçoit. Frais au destinataire : ce qui quitte votre solde.'],
    ['reference', 'texte', '<strong>obligatoire</strong>. Votre référence unique (100 caractères au plus) : <strong>la même référence n’envoie qu’une fois</strong>. Réessayer avec elle rend le versement déjà créé.'],
    ['callback_url', 'URL', 'votre webhook.'],
]) ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payouts/crypto \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"currency": "USDT", "address": "TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE", "amount": 50,
       "reference": "gain-0042", "callback_url": "https://wintg.group/webhook-tchin"}'
TXT,
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "payout_id": "9b2f6c1e-3d4a-4f7b-a1c2-5e6f7a8b9c0d",
  "reference": "gain-0042",
  "status": "sent",
  "currency": "USDT",
  "address": "TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE",
  "amount": 50,
  "debited": 51.92,
  "fee": 1.92,
  "txid": "a3f1…",
  "explorer": "https://tronscan.org/#/transaction/a3f1…",
  "created_at": "2026-11-03T14:30:00+00:00"
}
TXT], 'Réponse') ?>
<?= tableau(['Champ', 'Description'], [
    ['payout_id', 'l’identifiant du versement : pour le suivre.'],
    ['status', '<code>pending</code> (en préparation), <code>sent</code> (parti sur le réseau), <code>completed</code> (confirmé), <code>failed</code> (échoué : votre solde est recrédité).'],
    ['amount', 'ce que l’adresse reçoit.'],
    ['debited', 'ce qui quitte votre solde crypto.'],
    ['fee', 'les frais de Tchin et du réseau (et l’activation d’une adresse TRON neuve, s’il y en a une).'],
    ['txid, explorer', 'la transaction sur le réseau et son lien public, dès qu’elle est partie.'],
    ['message', 'en cas d’échec : pourquoi.'],
]) ?>
<?= point('GET', '/api/v1/payouts/crypto/{payout_id}', 'l’état et la transaction sur le réseau') ?>
<p>Les erreurs répondent <code>422</code> avec un <code>message</code> clair : adresse invalide pour ce réseau, quantité sous le minimum, solde crypto insuffisant, réseau momentanément injoignable (réessayez avec la <strong>même</strong> <code>reference</code>).</p>
<?= note('Un envoi en crypto ne s’annule pas : vérifiez l’adresse et le réseau. De l’USDT part sur TRON (TRC-20) : une adresse Ethereum ou BNB ne le recevra pas.', 'attention') ?>

<h2 id="webhook">Le webhook</h2>
<p>Quand le versement se résout, votre <code>callback_url</code> reçoit un webhook signé avec <code>kind = "payout"</code>. Pour un versement, <code>amount</code> est ce qui a quitté votre solde (frais compris) et <code>net</code> ce que le destinataire reçoit. Un versement crypto ajoute un bloc <code>crypto</code> (<code>currency</code>, <code>sent</code>, <code>debited</code>, <code>address</code>, <code>txid</code>).</p>
<?= code(['json' => <<<'TXT'
{
  "response_code": "00",
  "response_text": "Décaissement completed",
  "reference": "xRu8mZkq4Lw0p2Hn",
  "token": "xRu8mZkq4Lw0p2Hn",
  "kind": "payout",
  "status": "completed",
  "fail_reason": "",
  "amount": 5170,
  "fee": 170,
  "net": 5000,
  "currency": "XOF",
  "country": "TG",
  "method": "t-money-togo",
  "mode": "live",
  "customer": { "name": null, "email": null, "phone": "90112233" },
  "timestamp": 1793716212,
  "signature": "c07d…"
}
TXT], 'Le contenu de data (versement)') ?>

<h2 id="solde">Votre solde</h2>
<?= point('GET', '/api/v1/balance', 'vos soldes par pays et en crypto') ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "currency": "XOF",
  "total": 418500,
  "balances": [
    { "country": "TG", "name": "Togo", "balance": 250000 },
    { "country": "BJ", "name": "Bénin", "balance": 168500 },
    { "country": "BF", "name": "Burkina Faso", "balance": 0 }
  ],
  "crypto": { "USDT": 120.5, "TRX": 2400, "BNB": 0.12, "SOL": 1.4, "GRAM": 35 }
}
TXT], 'Réponse') ?>
<?= tableau(['Champ', 'Description'], [
    ['total', 'la somme de vos soldes en F CFA.'],
    ['balances', 'un solde par pays : le Togo, le Bénin et le Burkina Faso (et un ancien pays seulement s’il vous y reste de l’argent).'],
    ['crypto', 'vos soldes en crypto, en quantité de chaque crypto.'],
]) ?>
<p>Lisez-le avant une série de versements : si un solde manque, rechargez-le depuis votre tableau de bord Tchin (Mobile Money ou crypto).</p>
