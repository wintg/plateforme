@php
$curl = <<<'TXT'
curl -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
     -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
     -H "Accept: application/json" \
  https://tchin.tech/api/v1/balance
TXT;

$rep = <<<'TXT'
{
  "success":  true,
  "currency": "XOF",
  "total":    33000,
  "balances": [
    { "country": "TG", "name": "Togo",          "balance": 18000 },
    { "country": "BJ", "name": "Bénin",         "balance": 10000 },
    { "country": "BF", "name": "Burkina Faso",  "balance":  5000 },
    { "country": "CI", "name": "Côte d’Ivoire", "balance":     0 }
    // … les anciens pays restent listés, pour ne pas casser vos intégrations
  ],
  "crypto": {                       // votre solde crypto, dans chaque crypto
    "USDT": 42.398601,
    "TRX":  0,
    "BNB":  0.051,
    "SOL":  0
  }
}
TXT;

$php = <<<'TXT'
<?php
// Surveiller la ZONE, pas un pays isolé : un solde Togo à zéro n'empêche plus
// un versement togolais tant que le reste de l'UEMOA peut le couvrir.
const UEMOA = ['TG', 'BJ', 'BF'];

function soldeZone(array $pays): int
{
    $d = appelTchin('GET', '/balance');
    $total = 0;
    foreach ($d['balances'] as $b) {
        if (in_array($b['country'], $pays, true)) {
            $total += (int) $b['balance'];
        }
    }

    return $total;
}

// Le rapatriement coûte 1,5 % : gardez une marge au-dessus de vos besoins.
if (soldeZone(UEMOA) < 500000) {
    alerterEquipe('Trésorerie UEMOA basse : les versements du jour vont coincer.');
}

// Le solde crypto : ce que vos clients ont payé en crypto, dans chaque crypto.
$usdt = (float) (appelTchin('GET', '/balance')['crypto']['USDT'] ?? 0);
TXT;
@endphp

<x-layouts.docs title="Solde" lede="Décaisser">
    <h1>Consulter votre solde</h1>
    <p>
        Votre argent est réparti par pays : ce que vous encaissez au Togo reste sur le solde Togo, et c'est
        de lui que partiront vos déboursements togolais. À côté, votre <b>solde crypto</b> garde, dans chaque
        crypto, ce que vos clients ont payé en crypto. Cet appel vous donne le détail.
    </p>

    @include('doc._code', ['lang' => 'cURL', 'code' => $curl])
    @include('doc._code', ['lang' => 'JSON', 'code' => $rep])

    <x-doc.try method="GET" path="/balance" title="Essayer" />

    <h2 id="pourquoi">Pourquoi un solde par pays</h2>
    <p>
        Chaque opérateur détient les fonds dans son pays. Payer un vendeur béninois avec de l'argent
        encaissé au Togo suppose donc un mouvement préalable entre les deux comptes — ce n'est pas
        une écriture, c'est un vrai virement.
    </p>
    <p>
        Nos trois pays — Togo, Bénin, Burkina Faso — partagent la même monnaie, le FCFA de l'UEMOA.
        Les pays que nous ne servons plus restent dans la liste (souvent à <code>0</code>) pour que votre
        code ne casse pas.
    </p>

    <h2 id="crypto">Le solde crypto</h2>
    <p>
        Le bloc <code>crypto</code> donne votre solde en <b>USDT, TRX, BNB et SOL</b>, dans chaque crypto
        (pas en FCFA) : ce que vos clients ont payé en crypto (<a href="{{ route('doc.crypto') }}">Payer en crypto</a>),
        frais déduits. Il ne se mélange pas aux soldes en FCFA : il se retire en crypto, par
        <a href="{{ route('doc.retrait.crypto') }}">Retraits en crypto</a>, ou depuis votre espace Tchin.
    </p>

    <h2 id="partage">Vos soldes UEMOA se partagent</h2>
    <p>
        À l'intérieur de la zone UEMOA, un solde vide ne bloque plus rien. Si vous demandez un
        <a href="{{ route('doc.retrait') }}">décaissement</a> au Togo et que le solde Togo ne suffit pas,
        <b>nous rapatrions le complément depuis vos autres soldes de la zone</b>, puis le versement part
        normalement. Vous n'avez rien à demander.
    </p>
    <div class="my-6 rounded-2xl border border-ink/10 bg-white p-5">
        <p class="text-sm text-ink">Ce rapatriement est facturé {{ rtrim(rtrim(number_format(\App\Support\Tarifs::transfertSoldes(), 2, ',', ' '), '0'), ',') }}&nbsp;%</p>
        <p class="mt-1.5 text-sm leading-relaxed text-ink/60">
            C'est le même tarif que si vous aviez demandé le transfert vous-même depuis votre espace
            Tchin, parce que c'est exactement le même mouvement chez notre partenaire bancaire. Les frais
            sont retenus au passage, et chaque rapatriement apparaît dans votre historique comme une ligne
            de transfert distincte. La réponse du décaissement vous dit lesquels ont eu lieu.
        </p>
    </div>
    <p>
        Ce que <code>/balance</code> vous montre reste donc la <b>vérité pays par pays</b> : c'est ce que
        vous détenez réellement à chaque endroit. Pour savoir ce qu'un pays peut réellement payer une fois
        la zone mise à contribution, tentez le décaissement — en cas de refus, le champ
        <code>available_zone</code> vous donne le plafond exact, frais déduits.
    </p>

    <h2 id="usage">Un usage utile</h2>
    <p>
        Surveiller un pays isolé n'a plus grand sens : c'est la trésorerie de la <b>zone</b> qui décide si
        vos versements passent.
    </p>
    @include('doc._code', ['lang' => 'PHP', 'code' => $php])

    <h2 id="notes">À savoir</h2>
    <ul>
        <li>Les montants de <code>balances</code> sont des entiers en FCFA, déjà nets de nos frais ; ceux de <code>crypto</code> sont des nombres décimaux, dans chaque crypto.</li>
        <li>Un pays où vous n'avez jamais encaissé renvoie <code>0</code> — ce n'est pas une erreur.</li>
        <li>Le solde bouge en temps réel : un encaissement confirmé s'y voit immédiatement.</li>
        <li>Un décaissement peut faire baisser un <b>autre</b> solde que celui du pays visé : c'est le rapatriement de zone, et il est tracé dans votre historique.</li>
        <li>Pour déplacer de l'argent entre vos pays de votre propre initiative, passez par votre espace Tchin — ce n'est pas exposé dans l'API.</li>
    </ul>
</x-layouts.docs>
