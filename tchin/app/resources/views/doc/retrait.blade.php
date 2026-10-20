@php
$init = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/disburse/initiate \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
        "account_alias": "90123456",
        "amount":        10000,
        "withdraw_mode": "t-money-togo",
        "callback_url":  "https://votre-site.com/webhook/tchin"
      }'
TXT;

$initRep = <<<'TXT'
{
  "success": true,
  "disburse_token": "dsb_7f21ac93",
  "country": "TG",
  "amount":  10000,   // ce que le destinataire reçoit
  "fee":     340,     // frais Tchin
  "debited": 10340,   // ce qui quitte votre solde
  // (frais au destinataire : amount 9660, fee 340, debited 10000)

  // Présents seulement si nous avons dû puiser dans vos autres soldes
  // de la même zone monétaire pour couvrir la somme.
  "rebalanced":    ["BJ → TG : 6 000 FCFA"],
  "rebalance_fee": 91
}
TXT;

$submit = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/disburse/submit \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -d '{"disburse_token":"dsb_7f21ac93"}'
TXT;

$submitRep = <<<'TXT'
{ "success": true, "status": "success", "message": "Déboursement réussi.", "transaction_id": "…" }

// ou, si l'opérateur prend son temps :
{ "success": true, "status": "pending", "message": "Déboursement en cours, vérifiez le statut." }
TXT;

$insuffisant = <<<'TXT'
{
  "success": false,
  "message": "Solde insuffisant sur le pays TG.",
  "balance":   8000,    // le solde du pays visé, après renfort
  "required": 10340,
  "fee":        340,

  // Ce que vous pourriez réunir en tout sur la zone, frais déduits.
  "available_zone": 9100,
  // Ce que nous avons déjà rapatrié avant de renoncer.
  "rebalanced": ["BF → TG : 1 100 FCFA"]
}
TXT;

$php = <<<'TXT'
<?php
// Payer un vendeur : initier puis soumettre. Deux appels, toujours dans cet ordre.
function envoyerArgent(string $numero, int $montant, string $operateur): array
{
    $init = appelTchin('POST', '/disburse/initiate', [
        'account_alias' => $numero,
        'amount'        => $montant,      // reçu (frais à votre charge) ou débité (frais au destinataire)
        'withdraw_mode' => $operateur,
        'callback_url'  => 'https://votre-site.com/webhook/tchin',
    ]);

    if (empty($init['success'])) {
        // Solde insuffisant : $init['required'] vous dit combien il faut.
        throw new RuntimeException($init['message']);
    }

    // Rien n'est encore parti : c'est « submit » qui déclenche le virement.
    return appelTchin('POST', '/disburse/submit', [
        'disburse_token' => $init['disburse_token'],
    ]);
}
TXT;
@endphp

<x-layouts.docs title="Décaissement" lede="Décaisser">
    <h1>Envoyer de l'argent</h1>
    <p>
        Payer un vendeur, rembourser un client, verser une commission : vous envoyez de l'argent de votre
        solde Tchin vers un numéro Mobile Money au <b>Togo, au Bénin ou au Burkina Faso</b>. Deux appels —
        on prépare, puis on confirme. Les réseaux qui versent se lisent chez nous :
        <code>GET /methods?for=payout</code> (voir <a href="{{ route('doc.methods') }}">Moyens de paiement</a>).
    </p>
    <p>
        Pour envoyer de la <b>crypto</b> (USDT, TRX, BNB, SOL) depuis votre solde crypto, voir
        <a href="{{ route('doc.retrait.crypto') }}">Retraits en crypto</a>.
    </p>

    <div class="mt-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
        <p class="text-sm text-ink">
            <b>Qui paie les frais ? C'est un réglage de votre application</b> (espace Tchin, onglet API ;
            <code>app.fees.payouts</code> dans <code>/methods</code>).
            <b>À votre charge</b> (par défaut) : le destinataire reçoit exactement <code>amount</code>, votre
            solde est débité de <code>amount + frais</code>.
            <b>À la charge du destinataire</b> : <code>amount</code> quitte votre solde et le destinataire
            reçoit <code>amount − frais</code>. Dans les deux cas, la réponse donne <code>amount</code> (reçu),
            <code>fee</code> et <code>debited</code> ; si le solde ne suffit pas, rien n'est débité.
        </p>
    </div>

    <h2 id="zone">Le solde d'un seul pays ne vous bloque pas</h2>
    <p>
        Vous avez un solde par pays, mais le Togo, le Bénin et le Burkina Faso partagent la même monnaie
        (le franc CFA de l'UEMOA). Si vous
        demandez un décaissement au Togo et que le solde Togo ne suffit pas, <b>nous allons chercher le
        complément sur vos autres soldes de cette zone</b> avant de conclure au refus. Vous n'avez rien à
        demander : cela se fait pendant l'appel à <code>initiate</code>.
    </p>
    <p>
        Nous puisons d'abord dans les soldes les mieux garnis, pour faire le moins de mouvements possible.
    </p>
    <div class="my-6 rounded-2xl border border-ink/10 bg-white p-5">
        <p class="text-sm text-ink">Ce rapatriement est facturé</p>
        <p class="mt-1.5 text-sm leading-relaxed text-ink/60">
            C'est un vrai mouvement entre les comptes de notre partenaire bancaire, au même tarif que si
            vous aviez demandé le transfert vous-même — {{ rtrim(rtrim(number_format(\App\Support\Tarifs::transfertSoldes(), 2, ',', ' '), '0'), ',') }}&nbsp;%,
            retenus au passage. Les champs <code>rebalanced</code> et <code>rebalance_fee</code> de la
            réponse vous disent exactement ce qui a bougé, et chaque mouvement apparaît dans votre
            historique comme une ligne de transfert distincte.
        </p>
    </div>
    <p>
        Si même en réunissant toute la zone le compte n'y est pas, l'appel est refusé — voir
        <a href="#solde-insuffisant">Solde insuffisant</a> plus bas. Ce qui avait déjà été rapatrié reste
        sur le pays visé : c'est votre argent, il a simplement changé de pays.
    </p>

    <h2 id="initier">1 · Préparer</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $init])
    <table>
        <thead><tr><th>Champ</th><th>Obligatoire</th><th>Détail</th></tr></thead>
        <tbody>
            <tr><td><code>account_alias</code></td><td>oui</td><td>Le numéro qui reçoit.</td></tr>
            <tr><td><code>amount</code></td><td>oui</td><td>Entier en FCFA, minimum 200. Ce que le destinataire reçoit (frais à votre charge) ou ce qui quitte votre solde (frais au destinataire).</td></tr>
            <tr><td><code>withdraw_mode</code></td><td>oui</td><td>Le <code>code</code> d'un réseau de <code>/methods?for=payout</code> — le pays s'en déduit (Togo, Bénin, Burkina Faso).</td></tr>
            <tr><td><code>callback_url</code></td><td>non</td><td>Où <b>nous</b> vous préviendrons du résultat. Par défaut, le webhook de votre application. Voir <a href="#notification">plus bas</a>.</td></tr>
        </tbody>
    </table>

    <h3>Réponse</h3>
    @include('doc._code', ['lang' => 'JSON', 'code' => $initRep])
    <p>
        <b>Rien n'est parti à ce stade.</b> Vous pouvez montrer <code>fee</code> et <code>debited</code>
        à votre utilisateur avant qu'il confirme.
    </p>

    <h3 id="solde-insuffisant">Solde insuffisant</h3>
    <p>
        Renvoyé seulement quand la zone entière n'y suffit pas. <code>available_zone</code> vous dit ce que
        vous pourriez réunir au total, frais de rapatriement déduits — c'est le plafond honnête à afficher
        à votre utilisateur.
    </p>
    @include('doc._code', ['lang' => 'JSON — 400', 'code' => $insuffisant])

    <x-doc.try method="POST" path="/disburse/initiate" title="Essayer"
        :body='"{
  \"account_alias\": \"90123456\",
  \"amount\": 500,
  \"withdraw_mode\": \"t-money-togo\"
}"' />

    <h2 id="soumettre">2 · Confirmer</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $submit])
    @include('doc._code', ['lang' => 'JSON', 'code' => $submitRep])
    <p>
        <code>success</code> signifie que l'argent est parti. <code>pending</code> signifie que l'opérateur
        traite encore : ne renvoyez pas la requête, interrogez le statut.
    </p>

    <h2 id="statut">3 · Suivre</h2>
    <x-doc.try method="POST" path="/disburse/status" title="Vérifier un déboursement"
        :body='"{
  \"disburse_token\": \"REMPLACEZ_PAR_VOTRE_TOKEN\"
}"' />
    <p>
        Un déboursement resté en attente est <b>vérifié automatiquement toutes les deux minutes</b> de
        notre côté : nous interrogeons l'opérateur, finalisons ou remboursons votre solde, et vous
        renvoyons le webhook. Vous n'avez pas à surveiller vous-même, mais vous le pouvez.
    </p>

    <h2 id="notification">Être prévenu du résultat</h2>
    <p>
        Un décaissement ne se conclut pas toujours dans la seconde. Plutôt que d'interroger le statut en
        boucle, donnez-nous une adresse&nbsp;: nous vous appelons dès qu'il est réglé, dans un sens ou
        dans l'autre.
    </p>
    <ul>
        <li>Le <code>callback_url</code> de la requête, s'il est présent.</li>
        <li>Sinon, le webhook enregistré sur votre application, dans votre espace Tchin.</li>
    </ul>
    <p>
        La notification a la même forme et la même signature que celle d'un encaissement — vérifiez-la de
        la même façon, voir <a href="{{ route('doc.webhooks') }}">Webhooks &amp; signature</a>. Un champ
        <code>kind</code> à <code>"payout"</code> la distingue&nbsp;; <code>status</code> vaut
        <code>completed</code> ou <code>failed</code>.
    </p>
    <div class="my-6 rounded-2xl border border-ink/10 bg-white p-5">
        <p class="text-sm text-ink">Votre adresse n'a de compte à rendre qu'à nous</p>
        <p class="mt-1.5 text-sm leading-relaxed text-ink/60">
            Elle n'est jamais transmise à notre partenaire bancaire. Il vous suffit qu'elle soit joignable
            depuis nos serveurs. En cas d'échec, nous réessayons cinq fois, de plus en plus espacé&nbsp;;
            et le statut reste consultable à tout moment.
        </p>
    </div>

    <h2 id="exemple">Exemple complet</h2>
    @include('doc._code', ['lang' => 'PHP', 'code' => $php])

    <h2 id="regles">Ce qu'il faut savoir</h2>
    <ul>
        <li><b>Minimum 200 FCFA.</b> En dessous, l'opérateur refuse. Avec les frais au destinataire, il doit lui rester au moins 100 FCFA.</li>
        <li><b>Toujours en réel.</b> Le décaissement n'a pas de mode test : faites vos essais avec de petits montants.</li>
        <li><b>Un déboursement n'est pas annulable.</b> Vérifiez le numéro avant de confirmer : il n'existe pas de retour en arrière.</li>
        <li><b>Le pays vient de l'opérateur.</b> <code>moov-benin</code> débite votre solde Bénin — et, s'il ne suffit pas, vos autres soldes de la zone viennent en renfort au tarif du transfert.</li>
        <li><b>Vérifiez <code>payout_available</code> avant de proposer un opérateur.</b> Un réseau peut encaisser normalement et refuser les versements : <code>/methods?for=payout</code> ne renvoie que ceux qui versent en ce moment.</li>
        <li><b>Échec = remboursement intégral.</b> Si l'opérateur refuse, votre solde est recrédité de tout ce qui a été débité, sur le pays visé. Nos frais ne se prennent que sur un versement qui aboutit.</li>
        <li><b>Idempotence.</b> Soumettre deux fois le même <code>disburse_token</code> ne paie pas deux fois.</li>
    </ul>
</x-layouts.docs>
