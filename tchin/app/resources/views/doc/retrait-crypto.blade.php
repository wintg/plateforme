@php
$envoyer = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payouts/crypto \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
        "currency":     "USDT",
        "address":      "TAhiMRY4t45skgoUgDAWByxSNdoz8UdQgL",
        "amount":       25,
        "reference":    "remboursement-CMD-1042",
        "callback_url": "https://votre-site.com/webhook/tchin"
      }'
TXT;

$rep = <<<'TXT'
{
  "success": true,
  "payout_id": "da672bef-7e34-4b4b-bfb9-acaaef5e47ad",
  "reference": "remboursement-CMD-1042",
  "status": "sent",           // pending → sent → completed (ou failed)
  "currency": "USDT",
  "address": "TAhiMRY4t45skgoUgDAWByxSNdoz8UdQgL",
  "amount": 25,               // ce que l'adresse reçoit
  "debited": 27.457151,       // ce qui quitte votre solde crypto
  "fee": 2.457151,            // frais Tchin + coût du réseau
  "txid": "763fe77f…",
  "explorer": "https://tronscan.org/#/transaction/763fe77f…",
  "created_at": "2026-10-02T10:59:41+00:00"
}
TXT;

$suivre = <<<'TXT'
curl https://tchin.tech/api/v1/payouts/crypto/da672bef-7e34-4b4b-bfb9-acaaef5e47ad \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx"
TXT;

$hook = <<<'TXT'
{
  "response_code": "00",
  "kind": "payout",
  "status": "completed",
  "token": "usdtout_…",
  "amount": 15990,          // en FCFA, au cours du moment
  "fee": 1430,
  "net": 14560,
  "currency": "XOF",
  "method": "crypto-usdt",
  "mode": "live",
  "crypto": {
    "currency": "USDT",
    "sent":     25,          // ce que l'adresse reçoit
    "debited":  27.457151,   // ce qui a quitté votre solde crypto
    "address":  "TAhiMRY4t45skgoUgDAWByxSNdoz8UdQgL",
    "txid":     "763fe77f…"
  },
  "timestamp": 1790000000,
  "signature": "…"
}
TXT;
@endphp

<x-layouts.docs title="Retraits en crypto" lede="Décaisser">
    <h1>Envoyer de la crypto</h1>
    <p>
        Rembourser un client, payer un fournisseur ou vider votre solde vers votre propre portefeuille :
        vous envoyez de la crypto <b>depuis votre solde crypto Tchin</b> (alimenté par les paiements en
        crypto de vos clients) vers n'importe quelle adresse. En <b>USDT (TRC-20), TRON (TRX), BNB (BNB
        Smart Chain) ou Solana (SOL)</b>. Un seul appel : l'envoi part tout seul.
    </p>

    <div class="mt-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
        <p class="text-sm text-ink">
            <b>Qui paie les frais ?</b> C'est un réglage de votre application (onglet API → les frais des
            retraits). <b>À votre charge</b> : l'adresse reçoit exactement <code>amount</code>, les frais
            s'ajoutent au débit. <b>À la charge du destinataire</b> : <code>amount</code> quitte votre solde
            et l'adresse reçoit <code>amount − frais</code>.
        </p>
    </div>

    <h2 id="frais">Les frais</h2>
    <p>
        Les frais Tchin du retrait en crypto (1&nbsp;%, page Tarifs), plus <b>le vrai coût du réseau mesuré
        au moment de l'envoi</b> (+&nbsp;5&nbsp;%). Pour l'USDT, ce coût est de l'énergie TRON : quelques
        TRX (davantage si l'adresse n'a jamais reçu d'USDT), convertis en USDT. Pour le TRON, une
        adresse jamais utilisée coûte en plus son activation (environ 1,16&nbsp;TRX). BNB et Solana coûtent presque
        rien. La réponse vous donne toujours <code>amount</code>, <code>fee</code> et <code>debited</code>.
    </p>

    <h2 id="envoyer">Envoyer</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $envoyer])
    <table>
        <thead><tr><th>Champ</th><th>Obligatoire</th><th>Détail</th></tr></thead>
        <tbody>
            <tr><td><code>currency</code></td><td>oui</td><td><code>USDT</code>, <code>TRX</code>, <code>BNB</code> ou <code>SOL</code>. Si votre application accepte la crypto, <code>/methods?for=payout</code> vous dit lesquelles versent en ce moment (bloc <code>cryptos</code>).</td></tr>
            <tr><td><code>address</code></td><td>oui</td><td>L'adresse qui reçoit, sur le réseau de la crypto (TRON pour USDT et TRX).</td></tr>
            <tr><td><code>amount</code></td><td>oui</td><td>Dans la crypto (ex. <code>25</code> USDT, <code>0.01</code> BNB). Minimum : 5 USDT, 5 TRX, 0,001 BNB, 0,005 SOL.</td></tr>
            <tr><td><code>reference</code></td><td>oui</td><td><b>Votre clé d'idempotence</b> : la même référence renvoie le même retrait, jamais un deuxième envoi.</td></tr>
            <tr><td><code>callback_url</code></td><td>non</td><td>Où nous vous prévenons du résultat. Par défaut, le webhook de l'application.</td></tr>
        </tbody>
    </table>
    @include('doc._code', ['lang' => 'JSON', 'code' => $rep])

    <x-doc.try method="POST" path="/payouts/crypto" title="Essayer"
        :body='"{
  \"currency\": \"TRX\",
  \"address\": \"REMPLACEZ_PAR_UNE_ADRESSE\",
  \"amount\": 10,
  \"reference\": \"essai-1\"
}"' />

    <h2 id="statuts">Statuts</h2>
    <table>
        <thead><tr><th><code>status</code></th><th>Ce que ça veut dire</th></tr></thead>
        <tbody>
            <tr><td><code>pending</code></td><td>Débité, pas encore parti (le réseau ne répondait pas, ou notre portefeuille se recharge). Il partira tout seul.</td></tr>
            <tr><td><code>sent</code></td><td>Parti sur le réseau (<code>txid</code> et <code>explorer</code> renseignés), pas encore dans un bloc.</td></tr>
            <tr><td><code>completed</code></td><td>Dans un bloc : l'adresse l'a reçu.</td></tr>
            <tr><td><code>failed</code></td><td>Refusé par le réseau : <b>votre solde crypto est recrédité</b> du montant débité.</td></tr>
        </tbody>
    </table>

    <h2 id="suivre">Suivre</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $suivre])
    <p>Le webhook de décaissement (<code>"kind": "payout"</code>) arrive à <code>completed</code> et à <code>failed</code>, avec un bloc <code>crypto</code> :</p>
    @include('doc._code', ['lang' => 'JSON', 'code' => $hook])

    <h2 id="refus">Refus possibles</h2>
    <ul>
        <li><b>Solde insuffisant</b> — votre solde crypto dans cette crypto (voir <a href="{{ route('doc.solde') }}">Solde</a>, bloc <code>crypto</code>).</li>
        <li><b>Adresse invalide</b>, adresse de Tchin, ou (BNB) adresse de contrat.</li>
        <li><b>Plafond</b> — 1&nbsp;000&nbsp;000&nbsp;F de retraits crypto par 24 heures et par compte, toutes cryptos.</li>
        <li><b>« Momentanément indisponible »</b> — notre portefeuille se recharge : réessayez dans quelques minutes. Rien n'est débité.</li>
    </ul>

    <h2 id="garanties">Ce que nous garantissons</h2>
    <ul>
        <li><b>Jamais deux envois</b> pour une même <code>reference</code>, même si vous rappelez pendant une coupure.</li>
        <li><b>Remboursé seulement si rien n'est parti</b> : un envoi perdu par le réseau est rediffusé à l'identique avant toute autre décision.</li>
        <li><b>Une crypto envoyée est définitive</b> : vérifiez l'adresse et le réseau avant d'appeler.</li>
    </ul>
</x-layouts.docs>
