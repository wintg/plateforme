@php
$methods = <<<'TXT'
curl https://tchin.tech/api/v1/methods \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx"
TXT;

$creer = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{ "amount": 5000, "description": "Commande CMD-1042", "env": "live",
        "callback_url": "https://votre-site.com/webhook/tchin" }'
TXT;

$charge = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments/9d3f7a21c4/charge \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
        "country":        "TG",
        "operator":       "t-money-togo",
        "phone":          "90123456",
        "customer_name":  "Awa Diop",
        "customer_email": "awa@example.com"
      }'
TXT;

$push = <<<'TXT'
{
  "success": true,
  "token": "9d3f7a21c4",
  "status": "pending",
  "action": "confirm_on_phone",
  "message": "Une demande de confirmation a été envoyée au 90123456."
}
TXT;

$otp = <<<'TXT'
// HTTP 422
{
  "success": false,
  "token": "9d3f7a21c4",
  "status": "failed",
  "action": "otp_required",
  "message": "Cet opérateur exige un code de paiement (OTP). Faites composer le code USSD au client, puis renvoyez la requête avec « otp »."
}
TXT;

$otp2 = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments/9d3f7a21c4/charge \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{ "country": "BF", "operator": "orange-money-burkina",
        "phone": "70123456", "otp": "123456" }'
TXT;

$redirect = <<<'TXT'
{
  "success": true,
  "token": "9d3f7a21c4",
  "status": "pending",
  "action": "redirect",
  "redirect_url": "https://pay.wave.com/c/abc123..."
}
TXT;

$js = <<<'TXT'
// Côté serveur (Node) — le client ne quitte jamais votre site.
const TCHIN = 'https://tchin.tech/api/v1';
const entetes = {
  'TCHIN-PUBLIC-KEY': process.env.TCHIN_PUBLIC_KEY,
  'TCHIN-PRIVATE-KEY': process.env.TCHIN_SECRET_KEY,
  'Content-Type': 'application/json',
};

// 1. Votre écran : les moyens, LUS CHEZ NOUS (à garder en cache quelques minutes).
async function moyens() {
  const d = await (await fetch(`${TCHIN}/methods`, { headers: entetes })).json();
  const mobileMoney = d.countries.filter(p => !p.deprecated).map(p => ({
    pays: p.country, nom: p.country_name, indicatif: p.dial,
    reseaux: p.methods.filter(m => m.available)       // seulement ceux qui encaissent maintenant
      .map(m => ({ code: m.code, nom: m.name, logo: m.logo, flow: m.flow, ussd: m.ussd, aide: m.otp_hint })),
  }));
  const cryptos = (d.cryptos || []).filter(c => c.available);
  return { mobileMoney, cryptos, reglages: d.app };
}

// 2. La commande.
async function creerCommande(montant, reference) {
  const r = await fetch(`${TCHIN}/payments`, { method: 'POST', headers: entetes,
    body: JSON.stringify({ amount: montant, description: `Commande ${reference}`, env: 'live' }) });
  const d = await r.json();
  if (!d.success) throw new Error(d.message);
  return d.token;                                     // à garder avec la commande
}

// 3a. Le client a choisi le Mobile Money.
async function debiter(token, { country, operator, phone, otp }) {
  const r = await fetch(`${TCHIN}/payments/${token}/charge`, { method: 'POST', headers: entetes,
    body: JSON.stringify({ country, operator, phone, otp }) });
  const d = await r.json();
  switch (d.action) {
    case 'confirm_on_phone': return { ecran: 'attente', texte: 'Validez la demande sur votre téléphone.' };
    case 'otp_required':     return { ecran: 'code', texte: d.message };   // puis rappeler avec otp
    case 'redirect':         return { ecran: 'redirection', url: d.redirect_url };
    default:                 return { ecran: 'erreur', texte: d.message || 'Paiement refusé.' };
  }
}

// 3b. Le client a choisi la crypto : voir « Payer en crypto ».
async function payerEnCrypto(token, currency) {
  const r = await fetch(`${TCHIN}/payments/${token}/crypto`, { method: 'POST', headers: entetes,
    body: JSON.stringify({ currency }) });
  return r.json();   // amount (exact), network, address, expires_at, payment_id
}
TXT;
@endphp

<x-layouts.docs title="Paiement direct" lede="Encaisser">
    <h1>Paiement sans redirection</h1>
    <p>
        Vous dessinez votre propre écran de paiement et déclenchez le paiement vous-même : <b>le client ne
        quitte jamais votre site</b>. Les moyens à afficher — réseaux Mobile Money, logos, cryptos — ne sont
        pas à recopier : <b>vous les lisez chez nous</b>, dans notre base, par <code>GET /methods</code>.
    </p>
    <p class="text-sm text-ink/55">
        Plus simple : la <a href="{{ route('doc.encaissement') }}">page de paiement</a> (avec redirection)
        fait tout cela pour vous en une requête.
    </p>

    <h2 id="deroule">Le déroulé</h2>
    <ol>
        <li><code>GET /methods</code> — les moyens ouverts à votre application, avec leur disponibilité du moment. Vous construisez votre écran.</li>
        <li><code>POST /payments</code> — vous créez la commande et gardez le <code>token</code> (ignorez <code>payment_url</code>).</li>
        <li>Selon le choix du client :
            <ul>
                <li><b>Mobile Money</b> : <code>POST /payments/{token}/charge</code> avec le pays, le réseau et le numéro ;</li>
                <li><b>Crypto</b> : <code>POST /payments/{token}/crypto</code> avec la crypto — voir <a href="{{ route('doc.crypto') }}">Payer en crypto</a>.</li>
            </ul>
        </li>
        <li>Vous attendez le <b>webhook</b> <code>completed</code> pour livrer.</li>
    </ol>

    <h2 id="moyens">1. Les moyens, depuis notre base</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $methods])
    <p>
        Vous recevez, par pays (Togo, Bénin, Burkina Faso), les réseaux avec <code>code</code>,
        <code>name</code>, <code>logo</code>, <code>flow</code> et <code>available</code> ; puis le bloc
        <code>cryptos</code> si votre application accepte la crypto ; puis vos réglages (<code>app</code>).
        <b>N'affichez que ce qui est <code>available</code></b> — le détail de chaque champ est sur
        <a href="{{ route('doc.methods') }}">Moyens de paiement</a>.
    </p>
    <p>
        Si votre application n'accepte que la crypto, <code>countries</code> est là mais <code>/charge</code>
        refusera : regardez <code>app.accepts</code> pour savoir quoi montrer.
    </p>

    <h2 id="commande">2. La commande</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $creer])
    <p>
        Mêmes champs que pour la <a href="{{ route('doc.encaissement') }}#creer">page de paiement</a>.
        Si les frais sont à la charge du client (réglage de l'application, ou <code>"fees_on_customer": true</code>),
        le client est débité du prix <b>plus</b> les frais et vous recevez le prix entier.
    </p>

    <h2 id="charger">3. Débiter en Mobile Money</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $charge])
    <table>
        <thead><tr><th>Champ</th><th>Obligatoire</th><th>Détail</th></tr></thead>
        <tbody>
            <tr><td><code>country</code></td><td>oui</td><td><code>TG</code>, <code>BJ</code> ou <code>BF</code> (le <code>country</code> de <code>/methods</code>).</td></tr>
            <tr><td><code>operator</code></td><td>oui</td><td>Le <code>code</code> du réseau, lu dans <code>/methods</code>. Doit appartenir au pays.</td></tr>
            <tr><td><code>phone</code></td><td>oui</td><td>Le numéro à débiter, sans indicatif.</td></tr>
            <tr><td><code>otp</code></td><td>selon</td><td>Pour un réseau à code (<code>needs_otp: true</code>), voir plus bas.</td></tr>
            <tr><td><code>password</code></td><td>en test</td><td>Le mot de passe du compte de test, en mode <code>test</code> uniquement.</td></tr>
            <tr><td><code>customer_name</code> · <code>customer_email</code></td><td>non</td><td>Repris dans vos transactions et le webhook.</td></tr>
        </tbody>
    </table>

    <h3 id="actions">Les issues possibles</h3>
    <p>
        Le champ <code>action</code> vous dit quoi afficher. Traitez chaque cas, ou une partie de vos
        clients restera bloquée.
    </p>

    <h3><code>confirm_on_phone</code> — Yas, Moov, MTN, Celtiis</h3>
    @include('doc._code', ['lang' => 'JSON', 'code' => $push])
    <p>
        Une demande est partie sur le téléphone du client. Affichez un écran d'attente et patientez jusqu'au
        webhook. N'interrogez pas le statut plus d'une fois toutes les 5 secondes.
    </p>

    <h3><code>otp_required</code> — Orange Money Burkina</h3>
    @include('doc._code', ['lang' => 'JSON', 'code' => $otp])
    <p>
        Le client <b>va chercher le code lui-même</b> : il compose le code USSD donné par <code>/methods</code>
        (<code>ussd</code>, ici <code>*144*4*6*montant#</code>, avec <b>exactement</b> le montant débité : le prix, plus les frais s'ils sont à la charge du client),
        puis reçoit un code par SMS. Montrez-lui <code>otp_hint</code> et un champ « code », puis rappelez
        <code>/charge</code> avec <code>otp</code> :
    </p>
    @include('doc._code', ['lang' => 'cURL', 'code' => $otp2])

    <h3><code>redirect</code> — anciens pays seulement</h3>
    @include('doc._code', ['lang' => 'JSON', 'code' => $redirect])
    <p>
        Ne concerne plus que les réseaux des anciens pays (Wave…) pour une application en transition
        (voir <a href="{{ route('doc.methods') }}#transition">Moyens de paiement</a>). Envoyez le client sur
        <code>redirect_url</code> ; il valide dans l'application de son opérateur.
    </p>

    <h2 id="crypto">3 bis. Payer en crypto</h2>
    <p>
        Le client a choisi une crypto du bloc <code>cryptos</code> : <code>POST /payments/{token}/crypto</code>
        vous rend le <b>montant exact</b> à envoyer et <b>votre adresse</b>. Vous les affichez (avec un QR code
        de l'adresse) et la commande passe toute seule quand le virement arrive. Tout est détaillé dans
        <a href="{{ route('doc.crypto') }}">Payer en crypto</a>.
    </p>

    <h2 id="exemple">Exemple complet</h2>
    @include('doc._code', ['lang' => 'JavaScript', 'code' => $js])

    <x-doc.try method="POST" path="/payments/REMPLACEZ_PAR_LE_TOKEN/charge" title="Essayer"
        :body='"{
  \"country\": \"TG\",
  \"operator\": \"t-money-togo\",
  \"phone\": \"90123456\"
}"' />

    <h2 id="test">En mode test</h2>
    <p>
        Créez la commande avec <code>"env": "test"</code> : le parcours est le même, aucun argent ne circule,
        et le webhook part avec <code>"mode": "test"</code>. En crypto, un appel <code>…/simulate</code> fait
        passer le paiement (voir <a href="{{ route('doc.crypto') }}#test">Payer en crypto</a>).
    </p>

    <h2 id="pieges">Les pièges</h2>
    <ul>
        <li><b>Un token, une commande.</b> Créez un nouveau paiement pour chaque commande ; ne rejouez pas un token déjà payé.</li>
        <li><b>Lisez les moyens chez nous.</b> Un réseau peut tomber ou être ajouté : <code>available</code> à <code>false</code> se grise, il ne se propose pas.</li>
        <li><b>N'annoncez jamais le succès sur la réponse.</b> <code>pending</code> veut dire « demande partie ». Le webhook tranche.</li>
        <li><b>Vos clés restent sur votre serveur.</b> Ces appels partent de chez vous ; notre API refuse d'ailleurs les appels venus d'un navigateur.</li>
    </ul>
</x-layouts.docs>
