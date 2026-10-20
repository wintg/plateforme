@php
$exemple = <<<'TXT'
POST /votre-webhook HTTP/1.1
Content-Type: application/x-www-form-urlencoded
Tchin-Timestamp: 1786000000
Tchin-Signature: v1=b7ff5b2a4992bfb4855ae788d1c0a3f9e6c24b81f0d7a5e39c4b2168ad0f7e52

data[reference]=8f2ad91c&data[token]=inv_9d3f…&data[status]=completed
&data[amount]=18500&data[fee]=740&data[net]=17760&data[mode]=live
&data[timestamp]=1786000000&data[signature]=b7ff5b2a…
TXT;

$php = <<<'TXT'
<?php
// Vérification d'un webhook Tchin — à faire AVANT toute écriture en base.

$secret = getenv('TCHIN_SECRET_KEY');   // votre clé privée, jamais dans le code
$d      = $_POST['data'] ?? [];

// 1. L'appel est-il récent ? (on refuse au-delà de 5 minutes)
$ts = (int) ($_SERVER['HTTP_TCHIN_TIMESTAMP'] ?? $d['timestamp'] ?? 0);
if (abs(time() - $ts) > 300) {
    http_response_code(400);
    exit('horodatage hors fenêtre');
}

// 2. La signature correspond-elle au contenu reçu ?
$chaine = implode('.', [
    $ts,
    $d['reference'] ?? '',
    $d['token']     ?? '',
    $d['status']    ?? '',
    $d['amount']    ?? '',
    $d['net']       ?? '',
    $d['mode']      ?? '',
]);
$attendue = hash_hmac('sha256', $chaine, $secret);

// hash_equals : comparaison à temps constant, indispensable ici
$recue = $d['signature'] ?? '';
if (! hash_equals($attendue, $recue)) {
    http_response_code(403);
    exit('signature invalide');
}

// 3. Seulement maintenant, on traite — et une seule fois par token.
if (($d['status'] ?? '') === 'completed' && ! commandeDejaPayee($d['token'])) {
    marquerPayee($d['token'], (int) $d['net']);
}

http_response_code(200);
echo 'ok';
TXT;

$node = <<<'TXT'
// Express — vérification d'un webhook Tchin
const crypto = require('crypto');

app.post('/webhook/tchin', express.urlencoded({ extended: true }), (req, res) => {
  const d = req.body.data || {};
  const secret = process.env.TCHIN_SECRET_KEY;

  const ts = Number(req.get('Tchin-Timestamp') || d.timestamp || 0);
  if (Math.abs(Date.now() / 1000 - ts) > 300) return res.status(400).end('horodatage hors fenêtre');

  const chaine = [ts, d.reference, d.token, d.status, d.amount, d.net, d.mode].join('.');
  const attendue = crypto.createHmac('sha256', secret).update(chaine).digest('hex');

  const a = Buffer.from(attendue), b = Buffer.from(String(d.signature || ''));
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return res.status(403).end('signature invalide');

  if (d.status === 'completed') livrerCommande(d.token, Number(d.net));
  res.status(200).end('ok');
});
TXT;

$statut = <<<'TXT'
curl -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
     -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  https://tchin.tech/api/v1/payments/inv_9d3f7a21c4/status
TXT;
@endphp

<x-layouts.docs title="Webhooks" lede="Aller plus loin">
    <h1>Webhooks &amp; signature</h1>
    <p>
        Un paiement mobile money n'est jamais instantané : vous envoyez la demande, le client valide sur son
        téléphone. C'est le webhook qui vous dit ce qui s'est réellement passé. C'est la <b>seule</b> source
        à laquelle vous devez faire confiance pour livrer une commande.
    </p>

    <div class="mt-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
        <p class="text-sm text-ink">
            <b>Ne livrez jamais sur la seule réponse d'un appel API.</b> Cette réponse dit « la demande est
            partie », pas « l'argent est arrivé ». Attendez <code>status: completed</code> dans un webhook
            signé, ou vérifiez le statut vous-même.
        </p>
    </div>

    <h2 id="format">À quoi ressemble un appel</h2>
    <p>
        Nous envoyons un <code>POST</code> en <code>application/x-www-form-urlencoded</code> vers votre
        <code>callback_url</code>, avec les données sous la clé <code>data</code>. La signature est présente
        deux fois — en en-tête et dans le corps — utilisez celle qui vous arrange.
    </p>
    @include('doc._code', ['lang' => 'HTTP', 'code' => $exemple])

    <h2 id="signature">Vérifier la signature</h2>
    <p>
        Votre URL de webhook est publique : n'importe qui peut vous envoyer un faux « paiement réussi ».
        La signature est ce qui distingue un appel venant de nous d'un appel venant d'un inconnu.
        Elle est calculée avec votre <b>clé privée</b>, que vous seul et nous connaissons.
    </p>

    <p>La chaîne signée est la concaténation, séparée par des points, de sept valeurs dans cet ordre exact :</p>
    <div class="my-4 overflow-x-auto rounded-2xl bg-ink px-4 py-3.5">
        <code class="whitespace-nowrap text-xs text-brand-50">timestamp . reference . token . status . amount . net . mode</code>
    </div>
    <p>
        Puis&nbsp;: <code>HMAC-SHA256(chaîne, votre_clé_privée)</code>, en hexadécimal minuscule.
        Modifier un seul de ces champs — le montant, le statut, la référence — invalide la signature.
    </p>

    <h3>En PHP</h3>
    @include('doc._code', ['lang' => 'PHP', 'code' => $php])

    <h3>En Node.js</h3>
    @include('doc._code', ['lang' => 'JavaScript', 'code' => $node])

    <div class="mt-6 rounded-2xl border border-ink/10 bg-white p-5">
        <p class="text-sm text-ink/75">
            <b>Trois réflexes.</b> Comparez la signature avec une fonction à temps constant
            (<code>hash_equals</code>, <code>timingSafeEqual</code>) — un <code>==</code> ordinaire laisse
            fuir l'information. Refusez les horodatages de plus de 5 minutes, sinon un appel intercepté
            peut être rejoué. Et traitez chaque <code>token</code> une seule fois : un webhook peut arriver
            en double, c'est normal.
        </p>
    </div>

    <h3>Le champ <code>hash</code></h3>
    <p>
        Les anciennes intégrations lisaient un champ <code>hash</code>. Il est toujours envoyé, mais
        <b>il ne prouve rien</b> : c'est une valeur constante, identique sur tous vos webhooks, donc
        reproductible par quiconque en a vu un seul. Ne l'utilisez plus comme preuve d'authenticité —
        basculez sur <code>signature</code>.
    </p>

    <h2 id="evenements">Ce que nous envoyons</h2>
    <table>
        <thead><tr><th>Champ</th><th>Contenu</th></tr></thead>
        <tbody>
            <tr><td><code>status</code></td><td><code>completed</code> · <code>pending</code> · <code>failed</code> · <code>cancelled</code></td></tr>
            <tr><td><code>reference</code></td><td>Le token du lien ou de l'abonnement concerné.</td></tr>
            <tr><td><code>token</code></td><td>Identifiant unique de la transaction. Votre clé d'idempotence.</td></tr>
            <tr><td><code>amount</code> · <code>fee</code> · <code>net</code></td><td>Payé par le client · frais Tchin · crédité sur votre solde.</td></tr>
            <tr><td><code>country</code> · <code>method</code></td><td>Pays et opérateur utilisés (<code>crypto-usdt</code>, <code>crypto-bnb</code>… pour la crypto).</td></tr>
            <tr><td><code>kind</code></td><td><code>payout</code> pour un décaissement ou un retrait en crypto ; absent pour un encaissement.</td></tr>
            <tr><td><code>crypto</code></td><td>Seulement pour la crypto : ce qui est arrivé ou parti, dans la crypto (voir ci-dessous).</td></tr>
            <tr><td><code>customer</code></td><td>Nom, email et téléphone, quand ils sont connus.</td></tr>
            <tr><td><code>mode</code></td><td><code>live</code> ou <code>test</code>. Ne livrez rien sur du <code>test</code>.</td></tr>
            <tr><td><code>timestamp</code> · <code>signature</code></td><td>Ce qui permet la vérification ci-dessus.</td></tr>
        </tbody>
    </table>
    <p>
        Les abonnements ajoutent un champ <code>event</code> et un objet <code>subscription</code> —
        voir la page <a href="{{ route('doc.abonnements') }}">Abonnements</a>.
    </p>

    <h2 id="crypto">Paiements et retraits en crypto</h2>
    <p>
        Même webhook, même signature : <code>amount</code>, <code>fee</code> et <code>net</code> restent en
        FCFA (au cours du moment), et un bloc <code>crypto</code> s'ajoute — il n'entre pas dans la chaîne
        signée, la vérification ne change pas.
    </p>
    <table>
        <thead><tr><th>Cas</th><th>Le bloc <code>crypto</code></th></tr></thead>
        <tbody>
            <tr><td>Paiement reçu</td><td><code>currency</code>, <code>amount</code> (envoyé par le client), <code>credited</code> (arrivé sur votre solde crypto), <code>txid</code>. Voir <a href="{{ route('doc.crypto') }}#webhook">Payer en crypto</a>.</td></tr>
            <tr><td>Retrait (<code>kind: payout</code>)</td><td><code>currency</code>, <code>sent</code> (reçu par l'adresse), <code>debited</code> (sorti de votre solde crypto), <code>address</code>, <code>txid</code>. Voir <a href="{{ route('doc.retrait.crypto') }}#suivre">Retraits en crypto</a>.</td></tr>
        </tbody>
    </table>

    <h2 id="verification">Si le webhook n'arrive pas</h2>
    <p>
        Un webhook peut se perdre : votre serveur redémarre, le réseau coupe, votre pare-feu bloque.
        Nous ne vous laissons pas seul face à ça.
    </p>

    <h3>De notre côté : une vérification toutes les 5 minutes</h3>
    <p>
        Un service interroge PayDunya toutes les cinq minutes sur toutes les transactions restées en
        attente, met leur statut à jour, crédite ce qui doit l'être et <b>vous renvoie le webhook</b>.
        Vous n'avez rien à demander : si un paiement a réellement abouti, vous finirez par être prévenu.
    </p>
    <p>
        Un panier jamais payé — le client a ouvert la page et n'a rien validé — est clôturé au bout de
        deux heures et passe en <code>cancelled</code>.
    </p>

    <h3>De votre côté : interrogez le statut</h3>
    <p>
        C'est la ceinture en plus des bretelles, et c'est recommandé : quand un client revient sur votre
        site après un paiement, vérifiez vous-même plutôt que de faire confiance à l'URL de retour.
    </p>
    @include('doc._code', ['lang' => 'cURL', 'code' => $statut])

    <x-doc.try method="GET" path="/payments/REMPLACEZ_PAR_VOTRE_TOKEN/status" title="Essayer" />

    <h2 id="exigences">Ce que nous attendons de votre endpoint</h2>
    <ul>
        <li>En <b>HTTPS</b> et joignable publiquement. Nous refusons les adresses internes et le HTTP simple.</li>
        <li>Répondez <b>200</b> rapidement. Faites le travail lourd après avoir répondu.</li>
        <li>Supportez les <b>doublons</b> : même token deux fois = un seul traitement.</li>
        <li>Ne vous fiez pas à l'ordre d'arrivée : un <code>pending</code> peut suivre un <code>completed</code>.</li>
    </ul>

    <h2 id="tester">Tester sans argent</h2>
    <p>
        En mode <code>test</code>, créez un paiement puis réglez-le avec un compte PayDunya de test :
        vous recevez les mêmes webhooks, avec la même signature, et <code>GET /payments/{token}/status</code>
        suit le paiement exactement comme en réel. Simplement, aucun solde n'est crédité. Le champ
        <code>mode</code> vaut <code>test</code> — votre code doit s'en servir pour ne rien livrer pour de vrai.
    </p>
    <p>
        En crypto, aucun réseau n'est utilisé en test : <code>POST /payments/{token}/crypto/{payment_id}/simulate</code>
        (ou le bouton « Simuler le paiement » de la page de paiement) déclenche le webhook <code>completed</code>,
        avec son bloc <code>crypto</code>.
    </p>
</x-layouts.docs>
