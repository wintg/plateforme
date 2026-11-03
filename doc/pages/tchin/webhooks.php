<?php $page = ['titre' => 'Webhooks et signature', 'description' => 'Recevoir chaque changement d’état sur votre serveur, vérifier qu’il vient bien de Tchin, répondre, gérer les réessais et les doublons.']; ?>
<span class="etiquette">Suivre</span>
<h1>Webhooks et signature</h1>
<p class="chapeau">À chaque changement d'état, Tchin appelle votre <code>callback_url</code>. Vérifiez la signature avant de croire le contenu, répondez vite, et traitez chaque événement une seule fois.</p>

<h2 id="quand">Quand un webhook part</h2>
<?= tableau(['Opération', 'kind', 'Quand', 'reference vaut'], [
    ['Paiement', '(absent)', 'à chaque changement d’état : <code>completed</code>, <code>failed</code>, <code>cancelled</code>', 'le token du paiement'],
    ['Abonnement', '(absent), avec <code>event</code>', 'activation, échéance payée ou échouée, échéance sautée, résiliation, arrêt', 'la référence <code>sub_…</code>'],
    ['Versement direct (Mobile Money ou crypto)', '<code>payout</code>', 'quand il est confirmé ou échoue', 'le <code>disburse_token</code> (ou l’identifiant du retrait crypto)'],
    ['Recevoir', '<code>payout_link</code>', 'en cours, payé, échoué, annulé (une fois par état)', 'le token du versement'],
    ['Vérification d’identité', '<code>kyc</code>, avec <code>event</code>', 'à chaque étape, jusqu’au verdict', '(champ <code>id</code> : <code>kyc_…</code>)'],
    ['Paiement en caisse', '<code>terminal</code>, avec <code>event</code>', 'payé, refusé, expiré, annulé', '(champ <code>id</code> : <code>pvc_…</code>)'],
]) ?>
<p>L'adresse est celle donnée à la création (<code>callback_url</code>), sinon l'adresse de webhook de votre application. Sans les deux, rien ne part : lisez alors l'état vous-même.</p>

<h2 id="format">Le format</h2>
<p>Un <code>POST</code> en <code>application/x-www-form-urlencoded</code> (un formulaire), avec un champ <code>data</code> : ses sous-champs arrivent en <code>data[reference]</code>, <code>data[status]</code>, <code>data[customer][name]</code>… La plupart des frameworks les rangent tout seuls dans un tableau <code>data</code>. Deux en-têtes accompagnent chaque envoi :</p>
<?= tableau(['En-tête', 'Valeur'], [
    ['Tchin-Signature', '<code>v1=</code> suivi de la signature (aussi dans <code>data[signature]</code>)'],
    ['Tchin-Timestamp', 'l’heure de l’envoi, en secondes Unix (aussi dans <code>data[timestamp]</code>)'],
]) ?>
<?= code(['json' => <<<'TXT'
{
  "response_code": "00",
  "response_text": "Transaction completed",
  "reference": "jtkkbphr7azsn3",
  "token": "tch_9w2kq…",
  "status": "completed",
  "fail_reason": "",
  "amount": 26042,
  "fee": 1042,
  "net": 25000,
  "currency": "XOF",
  "country": "TG",
  "method": "t-money-togo",
  "method_name": "Yas",
  "mode": "live",
  "customer": { "name": "Koffi", "email": "koffi@example.com", "phone": "+22890112233" },
  "custom_data": [],
  "hash": "…",
  "timestamp": 1792432544,
  "signature": "3f1a…"
}
TXT], 'Le contenu de data (paiement)') ?>
<?= tableau(['Champ', 'Description'], [
    ['response_code', '<code>00</code> si l’opération a réussi, <code>1001</code> sinon.'],
    ['reference', 'votre clé pour retrouver l’opération : le token du paiement (voir le tableau plus haut).'],
    ['token', 'la transaction chez Tchin (ou chez le réseau).'],
    ['status', '<code>completed</code>, <code>failed</code>, <code>cancelled</code>, <code>pending</code> (et les états propres à chaque produit).'],
    ['fail_reason', 'la raison d’un échec, vide sinon.'],
    ['amount, fee, net', 'paiement : ce que le client a payé, les frais, ce que vous recevez. Versement : ce qui quitte votre solde, les frais, ce que le destinataire reçoit.'],
    ['country, method, method_name', 'le pays et le moyen utilisés (code et nom affiché).'],
    ['mode', '<code>live</code> ou <code>test</code> : ne livrez en production que sur <code>live</code>.'],
    ['customer', 'nom, e-mail et téléphone du client, tels qu’il les a donnés.'],
    ['crypto', 'payé en crypto : <code>currency</code>, <code>amount</code> (envoyé par le client), <code>credited</code> (arrivé sur votre solde), <code>txid</code>.'],
    ['timestamp, signature', 'l’heure d’envoi et la signature (voir ci-dessous).'],
    ['hash', 'champ ancien, gardé pour les intégrations d’avant : il ne prouve rien. <strong>Utilisez <code>signature</code>.</strong>'],
]) ?>
<p>Les webhooks des autres produits ajoutent leurs champs : <code>event</code> et <code>subscription</code> (<a href="/tchin/abonnements#evenements">abonnements</a>), <code>recipient</code> et <code>payout_currency</code> (<a href="/tchin/recevoir#webhook">Recevoir</a>), le résultat complet de la vérification (<a href="/tchin/kyc#webhook">identité</a>) ou du paiement en caisse (<a href="/tchin/caisse#webhook">caisse</a>).</p>

<h2 id="signature">Vérifier la signature</h2>
<p>La signature est un <strong>HMAC-SHA256</strong>, avec votre <strong>clé secrète</strong>, de cette chaîne (les valeurs reçues, dans cet ordre, séparées par des points ; un champ absent compte comme vide) :</p>
<?= code(['texte' => 'timestamp.reference.token.status.amount.net.mode']) ?>
<p>Elle couvre tout ce qui engage de l'argent : qui, combien, quel état, quel mode. Refusez aussi un webhook <strong>trop ancien</strong> (plus de 10 minutes entre <code>timestamp</code> et votre horloge) : un message intercepté et rejoué plus tard ne passera pas. Les kits le font pour vous :</p>
<?= code([
'php' => <<<'TXT'
$d = $tchin->verifierWebhook($_POST['data'] ?? []);   // null si la signature est fausse ou trop ancienne
TXT,
'node' => <<<'TXT'
const d = tchin.verifierWebhook(req.body.data);       // null si la signature est fausse ou trop ancienne
TXT,
'python' => <<<'TXT'
data = {k[5:-1]: v for k, v in request.form.items() if k.startswith('data[')}
d = tchin.verifier_webhook(data)                      # None si la signature est fausse ou trop ancienne
TXT,
'java' => <<<'TXT'
boolean ok = tchin.verifierWebhook(data);             // data : les champs data[xxx] → xxx
TXT,
'go' => <<<'TXT'
ok := c.VerifierWebhook(r.PostForm)                   // après r.ParseForm()
TXT,
], 'Avec un kit') ?>
<p>Sans kit, dans n'importe quel langage :</p>
<?= code([
'php' => <<<'TXT'
$d = $_POST['data'] ?? [];
$chaine = implode('.', [$d['timestamp'] ?? '', $d['reference'] ?? '', $d['token'] ?? '', $d['status'] ?? '',
                        $d['amount'] ?? '', $d['net'] ?? '', $d['mode'] ?? '']);
$ok = hash_equals(hash_hmac('sha256', $chaine, getenv('TCHIN_PRIVATE_KEY')), (string) ($d['signature'] ?? ''))
   && abs(time() - (int) ($d['timestamp'] ?? 0)) <= 600;
if (! $ok) { http_response_code(401); exit; }
TXT,
'node' => <<<'TXT'
const crypto = require('crypto');
const d = req.body.data || {};
const chaine = [d.timestamp, d.reference, d.token, d.status, d.amount, d.net, d.mode].map((v) => v ?? '').join('.');
const attendue = crypto.createHmac('sha256', process.env.TCHIN_PRIVATE_KEY).update(chaine).digest('hex');
const ok = d.signature && attendue.length === d.signature.length
  && crypto.timingSafeEqual(Buffer.from(attendue), Buffer.from(d.signature))
  && Math.abs(Date.now() / 1000 - Number(d.timestamp)) <= 600;
if (!ok) return res.sendStatus(401);
TXT,
'python' => <<<'TXT'
import hmac, hashlib, os, time
chaine = '.'.join(str(d.get(k, '')) for k in ['timestamp', 'reference', 'token', 'status', 'amount', 'net', 'mode'])
attendue = hmac.new(os.environ['TCHIN_PRIVATE_KEY'].encode(), chaine.encode(), hashlib.sha256).hexdigest()
ok = hmac.compare_digest(attendue, d.get('signature', '')) and abs(time.time() - int(d.get('timestamp', 0))) <= 600
TXT,
'java' => <<<'TXT'
String chaine = String.join(".", d.getOrDefault("timestamp", ""), d.getOrDefault("reference", ""), d.getOrDefault("token", ""),
        d.getOrDefault("status", ""), d.getOrDefault("amount", ""), d.getOrDefault("net", ""), d.getOrDefault("mode", ""));
Mac mac = Mac.getInstance("HmacSHA256");
mac.init(new SecretKeySpec(System.getenv("TCHIN_PRIVATE_KEY").getBytes(StandardCharsets.UTF_8), "HmacSHA256"));
String attendue = HexFormat.of().formatHex(mac.doFinal(chaine.getBytes(StandardCharsets.UTF_8)));
boolean ok = MessageDigest.isEqual(attendue.getBytes(), d.getOrDefault("signature", "").getBytes())
        && Math.abs(Instant.now().getEpochSecond() - Long.parseLong(d.getOrDefault("timestamp", "0"))) <= 600;
TXT,
'go' => <<<'TXT'
f := func(k string) string { return r.PostForm.Get("data[" + k + "]") }
chaine := strings.Join([]string{f("timestamp"), f("reference"), f("token"), f("status"), f("amount"), f("net"), f("mode")}, ".")
m := hmac.New(sha256.New, []byte(os.Getenv("TCHIN_PRIVATE_KEY")))
m.Write([]byte(chaine))
ts, _ := strconv.ParseInt(f("timestamp"), 10, 64)
ok := hmac.Equal([]byte(hex.EncodeToString(m.Sum(nil))), []byte(f("signature"))) && math.Abs(float64(time.Now().Unix()-ts)) <= 600
TXT,
], 'Sans kit') ?>
<?= note('Recomposez la chaîne avec les valeurs <strong>telles que reçues</strong> (du texte), sans les convertir : <code>26042</code> reste <code>26042</code>, un champ vide reste vide. Comparez à temps constant (<code>hash_equals</code>, <code>timingSafeEqual</code>, <code>compare_digest</code>).', 'info') ?>

<h2 id="repondre">Répondre</h2>
<ul>
  <li>Répondez <code>200</code> (ou tout code <code>2xx</code>) <strong>vite</strong>, en moins de 10 secondes. Faites le travail long ensuite (e-mail au client, facture…), par exemple dans une file.</li>
  <li>Tchin attend 15 secondes au plus. Sans réponse <code>2xx</code> à temps, il réessaie : <strong>5 essais en tout</strong>, tout de suite, puis 10 secondes, 1 minute, 5 minutes et 15 minutes plus tard.</li>
  <li>Une signature fausse : répondez <code>401</code> et ne faites rien. Un vrai webhook de Tchin n'aura jamais une signature fausse : c'est une erreur de clé (une autre application ?) ou une tentative de fraude.</li>
  <li>Votre adresse doit être en <strong>HTTPS</strong> et publique : les adresses locales ou privées (<code>localhost</code>, <code>192.168…</code>, <code>10…</code>) sont refusées.</li>
</ul>

<h2 id="doublons">Doublons et ordre</h2>
<ul>
  <li>Un même événement peut arriver <strong>deux fois</strong> (un réessai après une réponse trop lente, par exemple). Rendez votre traitement <strong>idempotent</strong> : avant de livrer, regardez si cette <code>reference</code> est déjà traitée.</li>
  <li>Les webhooks peuvent arriver <strong>dans le désordre</strong> : fiez-vous à <code>status</code>, pas à l'ordre d'arrivée. Un paiement <code>completed</code> ne redevient jamais <code>pending</code>.</li>
  <li>En cas de doute, ou si votre serveur était en panne plus de 20 minutes, <strong>relisez l'état</strong> (<code>GET /api/v1/payments/{token}/status</code> pour un paiement) : c'est la source de vérité.</li>
</ul>
<?= code([
'php' => <<<'TXT'
// Livrer une seule fois, même si le webhook revient (une contrainte UNIQUE sur reference suffit)
$deja = $db->prepare('SELECT 1 FROM paiements_traites WHERE reference = ?');
$deja->execute([$d['reference']]);
if ($d['status'] === 'completed' && $d['mode'] === 'live' && ! $deja->fetch()) {
    $db->prepare('INSERT INTO paiements_traites (reference, traite_le) VALUES (?, NOW())')->execute([$d['reference']]);
    livrer($d['reference']);
}
http_response_code(200);
TXT,
]) ?>

<h2 id="tester">Tester</h2>
<ul>
  <li>En mode test, chaque paiement simulé envoie un <strong>vrai webhook</strong>, signé, avec <code>"mode": "test"</code> : votre code de vérification se teste tel quel.</li>
  <li>En développement sur votre ordinateur, exposez votre serveur avec un tunnel HTTPS (ngrok, Cloudflare Tunnel…) et donnez cette adresse en <code>callback_url</code>.</li>
  <li>Le <a href="https://demo.tchin.tech/#boite" target="_blank" rel="noopener">playground</a> vous donne une boîte à webhooks : chaque webhook de vos essais y arrive en direct, avec sa signature vérifiée. Il envoie aussi un webhook signé à votre propre serveur (« Tester mon serveur »).</li>
</ul>
