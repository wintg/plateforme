@php
    // Lu en base, comme l'API : ce que voit cette page est ce que /methods répond à l'instant.
    $paysActifs = \App\Support\Pays::actifs();
    $moyensParPays = \App\Models\PaymentMethod::where('type', 'mobile_money')->where('active', true)
        ->whereIn('country', \App\Support\Pays::codes())->orderBy('position')->get()->groupBy('country');
    $cryptosDoc = collect(\App\Services\PaiementsCrypto::DEVISES)->map(fn ($d) => [
        'code'    => $d,
        'nom'     => \App\Services\DepotsCrypto::DEVISES[$d]['nom'] ?? $d,
        'reseau'  => ['USDT' => 'TRON (TRC-20)', 'TRX' => 'TRON', 'BNB' => 'BNB Smart Chain', 'SOL' => 'Solana'][$d] ?? '',
        'logo'    => \App\Services\DepotsCrypto::logo($d),
        'encaisse'=> \App\Services\DepotsCrypto::ouvert($d),
        'verse'   => \App\Services\RetraitsChaines::ouvert($d) || ($d === 'TRX' && \App\Services\RetraitsCrypto::adresse() !== null),
    ]);
    $flowLib = [
        'push'     => ['Confirmation sur le téléphone', 'Le client reçoit une demande et valide avec son code secret.'],
        'otp'      => ['Code à composer', 'Le client compose un code USSD, reçoit un code par SMS, vous le saisissez.'],
        'redirect' => ['Redirection', 'Le client valide dans l’application de son opérateur.'],
    ];
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',').' %';

$curl = <<<'TXT'
curl -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
     -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  https://tchin.tech/api/v1/methods
TXT;

$rep = <<<'TXT'
{
  "success": true,
  "countries": [
    {
      "country": "BF",
      "country_name": "Burkina Faso",
      "dial": "+226",
      "methods": [
        {
          "code": "orange-money-burkina",
          "name": "Orange Money",
          "type": "mobile_money",
          "logo": "https://tchin.tech/images/operators/orange_money.jpg",
          "flow": "otp",
          "needs_otp": true,
          "ussd": "*144*4*6*{montant}#",
          "otp_hint": "Orange Money vous envoie un code à usage unique par SMS…",
          "payin": true,
          "payout": true,
          "available": true,
          "payout_available": true,
          "payin_fee": 4,
          "payout_fee": 3.4,
          "subscription_eligible": false
        }
      ]
    }
    // … TG et BJ
  ],
  "cryptos": [                      // seulement si votre application accepte la crypto
    {
      "code": "USDT",
      "name": "USDT",
      "type": "crypto",
      "network": "TRON (TRC-20)",
      "logo": "https://tchin.tech/images/cryptos/usdt.svg",
      "available": true,
      "payout_available": true,
      "payin_fee": 2,
      "payout_fee": 1,
      "minimum": 1
    }
    // … TRX, BNB, SOL
  ],
  "app": {                          // les réglages de VOTRE application
    "accepts":   { "mobile_money": true, "crypto": true, "tchin": false },
    "fees":      { "payments": "customer", "payouts": "merchant" },
    "countries": ["TG", "BJ", "BF"]
  }
}
TXT;
@endphp

<x-layouts.docs title="Moyens de paiement" lede="Démarrer">
    <h1>Moyens de paiement</h1>
    <p>
        <b>Trois pays — Togo, Bénin, Burkina Faso — et quatre cryptos.</b> La liste vient de notre base,
        exactement celle que nous utilisons nous-mêmes : un réseau ajouté, coupé ou dont le tarif change
        apparaît tout de suite dans la réponse. Construisez votre écran à partir d'elle, ne codez rien en dur.
    </p>
    <p>
        Chaque moyen porte <b>deux disponibilités</b>, une par sens : encaisser et verser sont deux
        canaux distincts, qui tombent séparément. Voir
        <a href="{{ route('doc.fonctionnement') }}">Comment ça marche</a>.
    </p>

    @include('doc._code', ['lang' => 'cURL', 'code' => $curl])
    @include('doc._code', ['lang' => 'JSON', 'code' => $rep])

    <x-doc.try method="GET" path="/methods" title="Essayer" />

    <h2 id="champs">Mobile Money : les champs qui comptent</h2>
    <table>
        <thead><tr><th>Champ</th><th>À quoi il sert</th></tr></thead>
        <tbody>
            <tr><td><code>code</code></td><td>Ce que vous envoyez dans <code>operator</code> (paiement) ou <code>withdraw_mode</code> (décaissement).</td></tr>
            <tr><td><code>logo</code></td><td>Le logo du réseau, à afficher tel quel sur votre écran.</td></tr>
            <tr><td><code>flow</code></td><td>Comment le client valide. Détermine ce que vous affichez ensuite.</td></tr>
            <tr><td><code>needs_otp</code> · <code>ussd</code> · <code>otp_hint</code></td><td>Pour les réseaux à code : le code USSD à composer (<code>{montant}</code> à remplacer) et la phrase à montrer au client.</td></tr>
            <tr><td><code>payin</code> · <code>payout</code></td><td>Ce que le réseau fait chez nous, en principe : encaisser, verser.</td></tr>
            <tr><td><code>available</code></td><td><b>Peut-il ENCAISSER en ce moment ?</b> À <code>false</code>, grisez-le sur votre page de paiement.</td></tr>
            <tr><td><code>payout_available</code></td><td><b>Peut-il RECEVOIR un versement en ce moment ?</b> À <code>false</code>, refusez-le comme destination de décaissement.</td></tr>
            <tr><td><code>payin_fee</code> · <code>payout_fee</code></td><td>Nos tarifs, en pour cent (vos tarifs personnalisés s'appliquent s'il y en a).</td></tr>
            <tr><td><code>subscription_eligible</code></td><td>Prélèvement automatique possible. Voir <a href="{{ route('doc.abonnements') }}">Abonnements</a>.</td></tr>
        </tbody>
    </table>

    <h2 id="cryptos">Crypto : le bloc <code>cryptos</code></h2>
    <p>
        Présent seulement si votre application accepte la crypto (réglage de l'application). Même logique :
        <code>available</code> pour encaisser, <code>payout_available</code> pour verser, <code>minimum</code>
        dans la crypto. Le <code>code</code> est ce que vous envoyez dans <code>currency</code> —
        voir <a href="{{ route('doc.crypto') }}">Payer en crypto</a> et
        <a href="{{ route('doc.retrait.crypto') }}">Retraits en crypto</a>.
    </p>

    <h2 id="app">Le bloc <code>app</code> : vos réglages</h2>
    <p>
        Ce que vous avez choisi en créant l'application, pour que votre code s'y adapte sans rien recopier :
    </p>
    <table>
        <thead><tr><th>Champ</th><th>Valeurs</th></tr></thead>
        <tbody>
            <tr><td><code>accepts</code></td><td>Les moyens que vos clients peuvent utiliser : <code>mobile_money</code>, <code>crypto</code>, <code>tchin</code> (de Tchin à Tchin, bientôt).</td></tr>
            <tr><td><code>fees.payments</code></td><td><code>customer</code> : le client paie les frais en plus du prix (500 → il paie 520, vous recevez 500). <code>merchant</code> : ils sont retenus sur ce que vous recevez.</td></tr>
            <tr><td><code>fees.payouts</code></td><td><code>merchant</code> : le destinataire reçoit le montant exact, les frais s'ajoutent à votre débit. <code>recipient</code> : le montant quitte votre solde et le destinataire reçoit le montant moins les frais.</td></tr>
            <tr><td><code>countries</code></td><td>Les pays ouverts à votre application.</td></tr>
            <tr><td><code>legacy_countries_until</code></td><td>Seulement pour une application créée avant le 2 octobre 2026 : voir ci-dessous.</td></tr>
        </tbody>
    </table>

    <h2 id="transition">Applications créées avant le 2 octobre 2026</h2>
    <p>
        Rien ne casse : vos codes d'opérateurs, vos champs et vos appels restent valables. Les pays que nous
        ne servons plus (Côte d'Ivoire, Sénégal, Mali, Cameroun…) restent ouverts à votre application
        <b>jusqu'au {{ \App\Models\ApiApp::finTransition()->locale('fr')->isoFormat('Do MMMM YYYY') }}</b>.
        Dans <code>/methods</code>, ils sont marqués <code>"deprecated": true</code> avec
        <code>available_until</code> : profitez-en pour les retirer de votre écran. Après cette date, un
        paiement ou un décaissement vers ces pays est refusé.
    </p>

    <h2 id="filtres">Ne demander que ce qui vous sert</h2>
    <table>
        <thead><tr><th>Appel</th><th>Ce que vous obtenez</th></tr></thead>
        <tbody>
            <tr><td><code>/methods</code></td><td>Tout, avec les deux disponibilités. Pour votre page de paiement.</td></tr>
            <tr><td><code>/methods?for=payout</code></td><td>Seulement les réseaux et cryptos qui versent <i>maintenant</i>. Pour votre écran de <a href="{{ route('doc.retrait') }}">décaissement</a>.</td></tr>
            <tr><td><code>/methods?for=subscription</code></td><td>Seulement les réseaux qui se prélèvent sans le client devant l'écran (pas de crypto). Pour vos <a href="{{ route('doc.abonnements') }}">abonnements</a>.</td></tr>
        </tbody>
    </table>

    <x-doc.try method="GET" path="/methods?for=payout" title="Voir qui verse en ce moment" />

    <h2 id="sonde">Comment nous le savons</h2>
    <p>
        Nous interrogeons <b>chaque réseau en continu</b>, dans les deux sens, sans déplacer un franc. Un
        canal qui ne répond plus passe à <code>false</code> en moins d'une minute ; dès qu'il se rétablit,
        il repasse à <code>true</code> tout seul. Vous n'avez rien à redéployer.
    </p>

    <h2 id="flux">Les façons de valider</h2>
    <div class="mt-4 space-y-3">
        @foreach ($flowLib as $cle => [$titre, $texte])
            <div class="rounded-2xl border border-ink/10 bg-white p-4">
                <div class="flex items-center gap-2.5">
                    <code class="rounded-full bg-brand-100 px-2.5 py-0.5 text-[0.7rem]">{{ $cle }}</code>
                    <p class="text-sm">{{ $titre }}</p>
                </div>
                <p class="mt-1.5 text-sm leading-relaxed text-ink/55">{{ $texte }}</p>
            </div>
        @endforeach
    </div>
    <p>
        Dans nos trois pays, tous les réseaux se valident sur le téléphone (<code>push</code>), sauf
        <b>Orange Money Burkina</b> (<code>otp</code>). <code>redirect</code> ne concerne plus que les
        anciens pays en transition (Wave…). En <a href="{{ route('doc.direct') }}">paiement direct</a>, ces
        cas correspondent aux valeurs du champ <code>action</code>. Sur la page de paiement, nous les gérons pour vous.
    </p>

    <h2 id="liste">La liste, en ce moment</h2>
    <p>
        Lue dans notre base à l'ouverture de cette page : <b>c'est ce que l'API vous répondrait à l'instant</b>.
        Rechargez pour rafraîchir.
    </p>

    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        @foreach ($paysActifs as $c)
            <div class="overflow-hidden rounded-2xl border border-ink/10 bg-white">
                <div class="flex items-center gap-2.5 border-b border-ink/10 bg-brand-50 px-4 py-2.5">
                    <img src="{{ asset('images/country/'.$c['flag']) }}" alt="" class="h-5 w-7 shrink-0 rounded object-cover">
                    <p class="text-sm">{{ $c['name'] }}</p>
                    <span class="ml-auto text-xs text-ink/40">{{ $c['code'] }} · {{ $c['dial'] }}</span>
                </div>
                <ul class="divide-y divide-ink/5">
                    @foreach ($moyensParPays[$c['code']] ?? [] as $m)
                        @php
                            $flow    = $m->flow ?: 'push';
                            $encaiss = $m->payin && \App\Services\OperatorStatus::available($m->code, true);
                            $verse   = $m->payout && \App\Services\OperatorStatus::availableForPayout($m->code);
                        @endphp
                        <li class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5 px-4 py-2.5">
                            @if ($m->img)
                                <img src="{{ asset(str_starts_with($m->img, '/') ? ltrim($m->img, '/') : 'images/operators/'.$m->img) }}" alt="" class="h-8 w-8 shrink-0 rounded-lg object-cover">
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm">{{ $m->name }}</p>
                                <code class="text-[0.7rem]">{{ $m->code }}</code>
                            </div>
                            @unless ($encaiss)
                                <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[0.7rem] text-amber-800">N’encaisse pas</span>
                            @endunless
                            @unless ($verse)
                                <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[0.7rem] text-amber-800">Ne verse pas</span>
                            @endunless
                            <span class="shrink-0 rounded-full bg-ink/[0.06] px-2.5 py-1 text-[0.7rem] text-ink/60">{{ $flowLib[$flow][0] ?? $flow }}</span>
                            <span class="shrink-0 text-[0.7rem] text-ink/45">{{ $m->payin ? $pct($m->payin_fee) : '—' }} · {{ $m->payout ? $pct($m->payout_fee) : '—' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <div class="overflow-hidden rounded-2xl border border-ink/10 bg-white">
            <div class="flex items-center gap-2.5 border-b border-ink/10 bg-brand-50 px-4 py-2.5">
                <p class="text-sm">Crypto</p>
                <span class="ml-auto text-xs text-ink/40">si votre application l'accepte</span>
            </div>
            <ul class="divide-y divide-ink/5">
                @foreach ($cryptosDoc as $k)
                    <li class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5 px-4 py-2.5">
                        <img src="{{ $k['logo'] }}" alt="" class="h-8 w-8 shrink-0 rounded-full">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm">{{ $k['nom'] }}</p>
                            <code class="text-[0.7rem]">{{ $k['code'] }}</code> <span class="text-[0.7rem] text-ink/45">{{ $k['reseau'] }}</span>
                        </div>
                        @unless ($k['encaisse'])
                            <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[0.7rem] text-amber-800">N’encaisse pas</span>
                        @endunless
                        @unless ($k['verse'])
                            <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[0.7rem] text-amber-800">Ne verse pas</span>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-ink/55">
        <span class="flex items-center gap-2"><span class="rounded-full bg-ink/[0.06] px-2.5 py-1 text-[0.7rem] text-ink/60">Gris</span> comment le client valide</span>
        <span class="flex items-center gap-2"><span class="text-[0.7rem] text-ink/45">4 % · 3,4 %</span> tarif encaissement · décaissement</span>
        <span class="flex items-center gap-2"><span class="rounded-full bg-amber-100 px-2.5 py-1 text-[0.7rem] text-amber-800">Orange</span> canal coupé en ce moment</span>
    </div>

    <h2 id="conseils">Trois conseils</h2>
    <ul>
        <li><b>Ne codez pas la liste en dur.</b> Appelez <code>/methods</code> au chargement de votre page de paiement, et gardez-la en cache quelques minutes.</li>
        <li><b>Respectez les deux drapeaux.</b> <code>available</code> pour encaisser, <code>payout_available</code> pour verser. Proposer un canal coupé, c'est un paiement perdu.</li>
        <li><b>Le réseau doit correspondre au pays.</b> <code>moov-benin</code> avec <code>country: "TG"</code> est refusé en 422.</li>
    </ul>
</x-layouts.docs>
