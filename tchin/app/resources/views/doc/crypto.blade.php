@php
$creer = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments/9d3f7a21c4/crypto \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{ "currency": "USDT" }'
TXT;

$rep = <<<'TXT'
{
  "success": true,
  "token": "9d3f7a21c4",
  "payment_id": "edf602f8-a8cf-4d2c-aa74-af11f5715a5c",
  "status": "pending",
  "currency": "USDT",
  "network": "TRON (TRC-20)",
  "address": "TBo4CyWsNb27YGcKq9uySNfMVhwfVCJSBR",
  "amount": "8.570001",        // à envoyer EXACTEMENT
  "amount_xof": 5000,
  "expires_at": "2026-10-02T11:51:57+00:00",
  "txid": null,
  "explorer": null,
  "transaction_token": null,
  "mode": "live"
}
TXT;

$suivi = <<<'TXT'
curl https://tchin.tech/api/v1/payments/9d3f7a21c4/crypto/edf602f8-a8cf-4d2c-aa74-af11f5715a5c \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx"
TXT;

$paye = <<<'TXT'
{
  "success": true,
  "token": "9d3f7a21c4",
  "payment_id": "edf602f8-a8cf-4d2c-aa74-af11f5715a5c",
  "status": "completed",
  "currency": "USDT",
  "amount": "8.570001",
  "txid": "a48d83422c878b0d733e8fe73628b7f6aa6194ee28b351729c65e7616b1ba58a",
  "explorer": "https://tronscan.org/#/transaction/a48d8342…",
  "transaction_token": "cryptopay_edf602f8-a8cf-4d2c-aa74-af11f5715a5c",
  "mode": "live"
}
TXT;

$simuler = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments/9d3f7a21c4/crypto/edf602f8-…/simulate \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx"
TXT;

$hook = <<<'TXT'
{
  "response_code": "00",
  "status": "completed",
  "reference": "9d3f7a21c4",
  "token": "cryptopay_edf602f8-a8cf-4d2c-aa74-af11f5715a5c",
  "amount": 5000,          // en FCFA
  "fee": 100,
  "net": 4900,
  "currency": "XOF",
  "method": "crypto-usdt",
  "method_name": "USDT (TRC-20)",
  "mode": "live",
  "crypto": {
    "currency": "USDT",
    "amount":   8.570001,  // envoyé par le client
    "credited": 8.398601,  // arrivé sur votre solde crypto
    "txid":     "a48d8342…"
  },
  "timestamp": 1790000000,
  "signature": "…"
}
TXT;

$js = <<<'TXT'
// Côté serveur (Node) : le client choisit USDT sur VOTRE page.
async function payerEnCrypto(token, currency) {
  const r = await fetch(`https://tchin.tech/api/v1/payments/${token}/crypto`, {
    method: 'POST',
    headers: {
      'TCHIN-PUBLIC-KEY': process.env.TCHIN_PUBLIC_KEY,
      'TCHIN-PRIVATE-KEY': process.env.TCHIN_SECRET_KEY,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ currency }),
  });
  const d = await r.json();
  if (!d.success) throw new Error(d.message);

  // À afficher au client : le montant EXACT, le réseau, l'adresse (et son QR code).
  return { montant: d.amount, crypto: d.currency, reseau: d.network, adresse: d.address,
           expire: d.expires_at, paymentId: d.payment_id };
}
TXT;
@endphp

<x-layouts.docs title="Payer en crypto" lede="Encaisser">
    <h1>Encaisser en crypto</h1>
    <p>
        Vos clients peuvent payer en <b>USDT (TRC-20), TRON (TRX), BNB (BNB Smart Chain) ou Solana (SOL)</b>.
        Le prix reste en FCFA : nous le convertissons au cours du moment. La crypto arrive sur
        <b>votre solde crypto Tchin</b>, dans la crypto payée — d'où vous la retirez, en crypto, quand vous
        voulez (<a href="{{ route('doc.retrait.crypto') }}">Retraits en crypto</a>).
    </p>

    <div class="mt-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
        <p class="text-sm text-ink">
            <b>À activer dans votre application.</b> Espace Tchin, onglet <b>API</b>, votre application →
            « Vos clients paient avec… » : cochez <b>Crypto</b> (avec ou sans Mobile Money). L'appel
            <code>GET /methods</code> vous dit ensuite quelles cryptos sont ouvertes, dans le bloc <code>cryptos</code>.
        </p>
    </div>

    <h2 id="principe">Comment c'est relié à la commande</h2>
    <p>
        Pour chaque commande, nous donnons au client <b>un montant unique</b> — le prix converti, plus
        quelques millionièmes (par exemple <code>8.570001</code> USDT) — et <b>votre adresse</b> sur le
        réseau choisi. Quand un virement arrive avec exactement ce montant, la commande est payée : vous
        recevez le webhook <code>completed</code>, comme pour le Mobile Money.
    </p>
    <ul>
        <li><b>Le montant exact, au dernier chiffre.</b> Un autre montant n'est pas relié à la commande : il arrive quand même sur votre solde crypto (comme un dépôt), mais la commande reste en attente.</li>
        <li><b>Le bon réseau.</b> De l'USDT envoyé sur un autre réseau que TRON (TRC-20) n'arrive pas.</li>
        <li><b>60 minutes.</b> Le cours bouge : passé ce délai, le paiement passe en <code>expired</code>. Un virement parti à temps qui arrive en retard (jusqu'à 24 h) paie quand même la commande.</li>
        <li><b>Minimum :</b> 1 USDT, 1 TRX, 0,0001 BNB, 0,001 SOL. En dessous, la crypto est refusée pour cette commande (proposez le Mobile Money).</li>
        <li><b>Confirmé dès le premier bloc</b> (quelques secondes à une minute selon le réseau).</li>
    </ul>

    <h2 id="frais">Les frais</h2>
    <p>
        Le tarif de l'encaissement en crypto ({{ rtrim(rtrim(number_format((float) (\App\Services\DepotsCrypto::moyen('USDT')?->payin_fee ?? 2), 2, ',', ' '), '0'), ',') }}&nbsp;%)
        suit le réglage de votre application : <b>à votre charge</b>, il est retenu sur ce que vous recevez ;
        <b>à la charge du client</b>, il s'ajoute au prix qu'il envoie et vous recevez le prix entier.
        Les frais du réseau de l'envoi sont payés par le client, dans son portefeuille.
    </p>

    <h2 id="redirection">Avec redirection : la page de paiement</h2>
    <p>
        Rien de plus à coder : si votre application accepte la crypto, <b>notre page de paiement</b>
        (<a href="{{ route('doc.encaissement') }}">Page de paiement</a>) propose en haut
        « Mobile Money · Crypto ». Le client choisit sa crypto, voit le montant exact, l'adresse et un QR
        code, envoie depuis son portefeuille, et la page le renvoie chez vous dès que le virement arrive.
    </p>

    <h2 id="sans-redirection">Sans redirection : votre propre écran</h2>
    <ol>
        <li><code>GET /methods</code> — la liste des cryptos ouvertes (<code>cryptos</code>), avec logo et réseau, pour votre écran.</li>
        <li><code>POST /payments</code> — vous créez la commande et gardez le <code>token</code> (voir <a href="{{ route('doc.direct') }}">Paiement direct</a>).</li>
        <li><code>POST /payments/{token}/crypto</code> — le client a choisi sa crypto : vous obtenez le montant et l'adresse.</li>
        <li>Vous les affichez (montant, réseau, adresse, QR code de l'adresse), puis vous attendez le <b>webhook</b>.</li>
    </ol>

    <h3>Obtenir le montant et l'adresse</h3>
    @include('doc._code', ['lang' => 'cURL', 'code' => $creer])
    <table>
        <thead><tr><th>Champ</th><th>Obligatoire</th><th>Détail</th></tr></thead>
        <tbody>
            <tr><td><code>currency</code></td><td>oui</td><td><code>USDT</code>, <code>TRX</code>, <code>BNB</code> ou <code>SOL</code> — une crypto ouverte dans <code>/methods</code>.</td></tr>
        </tbody>
    </table>
    @include('doc._code', ['lang' => 'JSON', 'code' => $rep])
    <p>
        Redemandé pour la même commande et la même crypto, l'appel renvoie <b>le même paiement</b> tant
        qu'il est valable : un client qui recharge votre page ne reçoit pas un nouveau montant.
        Une autre crypto remplace la précédente.
    </p>
    @include('doc._code', ['lang' => 'JavaScript', 'code' => $js])

    <x-doc.try method="POST" path="/payments/REMPLACEZ_PAR_LE_TOKEN/crypto" title="Essayer"
        :body='"{
  \"currency\": \"USDT\"
}"' />

    <h3>Suivre le paiement</h3>
    <p>
        Le webhook vous prévient. Pour mettre à jour votre écran en attendant, interrogez le paiement
        (au plus toutes les 4 secondes) — chaque appel regarde aussi votre adresse sur le réseau :
    </p>
    @include('doc._code', ['lang' => 'cURL', 'code' => $suivi])
    @include('doc._code', ['lang' => 'JSON', 'code' => $paye])
    <p>
        <code>status</code> vaut <code>pending</code>, <code>completed</code> ou <code>expired</code>.
        <code>GET /payments/{token}/status</code> fonctionne aussi : il renvoie maintenant le moyen
        (<code>method</code>) et un bloc <code>crypto</code> quand la commande se paie en crypto.
    </p>

    <h2 id="webhook">Le webhook</h2>
    <p>
        Le même webhook que pour le Mobile Money, signé de la même façon
        (<a href="{{ route('doc.webhooks') }}">Webhooks &amp; signature</a>). Les montants principaux
        restent en FCFA ; le bloc <code>crypto</code> dit ce qui est arrivé, dans la crypto.
    </p>
    @include('doc._code', ['lang' => 'JSON', 'code' => $hook])

    <h2 id="test">En mode test</h2>
    <p>
        Créez la commande avec <code>"env": "test"</code>. Aucun réseau n'est utilisé : vous obtenez un
        montant et une adresse pour construire votre écran, puis vous déclenchez la réussite vous-même
        (le webhook part avec <code>"mode": "test"</code>, aucun solde n'est crédité). Sur la page de
        paiement, un bouton <b>Simuler le paiement</b> fait la même chose.
    </p>
    @include('doc._code', ['lang' => 'cURL', 'code' => $simuler])

    <h2 id="pieges">Les pièges</h2>
    <ul>
        <li><b>Affichez le montant tel quel</b>, sans l'arrondir : <code>8.570001</code>, pas <code>8.57</code>.</li>
        <li><b>Affichez le réseau</b> à côté de l'adresse : « USDT — réseau TRON (TRC-20) ».</li>
        <li><b>Une crypto envoyée est définitive.</b> Nous ne pouvons pas la rendre au client à votre place : un remboursement se fait par un retrait (<a href="{{ route('doc.retrait.crypto') }}">Retraits en crypto</a>).</li>
        <li><b>Livrez sur le webhook</b>, pas sur ce que dit votre écran.</li>
    </ul>
</x-layouts.docs>
