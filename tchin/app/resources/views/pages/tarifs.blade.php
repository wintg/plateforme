@php
    use App\Support\Neobanque;
    use App\Support\Tarifs;

    /*
     * La page Tarifs v2 (20 oct. 2026), avec les effets de l'accueil : défilement infini des moyens, puis
     * des cartes qui s'empilent au défilement, une par famille. Tous les réseaux d'une famille ont le
     * même tarif : un seul chiffre par sens. Rien n'est écrit en dur (App\Support\Tarifs, VerificationsApi).
     */
    $listePays = \App\Support\Pays::actifs();
    $publies   = Tarifs::parPays();
    $resume    = Tarifs::resume();
    $crypto    = Tarifs::resume('crypto');
    $tous      = collect($publies)->flatMap(fn ($p) => $p['types']);
    $moyens    = fn (string $type) => $tous->where('type', $type)->flatMap(fn ($t) => $t['moyens'])->unique('nom')->values()->all();
    $mm        = $moyens('mobile_money');
    $cryptos   = $moyens('crypto');
    $compte    = Tarifs::pourcent(Tarifs::compte());
    $prixKyc   = \App\Services\VerificationsApi::prix();
    $f         = fn ($n) => number_format((float) $n, 0, ',', "\u{202F}");

    $cartes = [];
    if ($mm) {
        $cartes[] = ['titre' => 'Mobile Money', 'texte' => 'Le même tarif sur tous les réseaux, '.\App\Support\Pays::phrase('a').'. Les frais sont pris sur le montant, ou laissés à vos clients si vous le voulez.',
            'prix' => [[$resume['encaissement'], 'pour recevoir'], [$resume['decaissement'], 'pour retirer']], 'logos' => $mm];
    }
    if ($cryptos) {
        $cartes[] = ['titre' => 'Crypto', 'texte' => 'Le même tarif pour toutes les cryptos. Au retrait, le coût du réseau s’ajoute : il est affiché avant que vous validiez.',
            'prix' => [[$crypto['encaissement'], 'pour recevoir'], [$crypto['decaissement'], 'pour retirer']], 'logos' => $cryptos];
    }
    $cartes[] = ['titre' => 'Compte Tchin', 'texte' => 'Recevoir d’un compte Tchin, envoyer à un compte Tchin, déplacer entre vos soldes pays : l’argent ne quitte pas Tchin, rien n’est prélevé.',
        'prix' => [[$compte, 'entre comptes'], [Tarifs::pourcent(Tarifs::transfertSoldes()), 'entre vos soldes']], 'logos' => []];
    if (Neobanque::active()) {
        $cartes[] = ['titre' => 'Le coffre', 'etiquette' => 'Banque Tchin', 'texte' => 'Mettez une somme de côté et n’y touchez plus. Le coffre se remplit et se vide uniquement par Mobile Money, aux mêmes frais que vos paiements.',
            'prix' => [[$resume['encaissement'], 'pour déposer'], [$resume['decaissement'], 'pour retirer']], 'logos' => $mm];
    }
    $cartes[] = ['titre' => 'Vérification d’identité', 'etiquette' => 'API KYC', 'texte' => 'Pris sur votre solde quand votre client envoie son dossier, qu’il soit accepté ou refusé. Rien pour une vérification jamais envoyée, et gratuit en mode test.',
        'prix' => [[$f($prixKyc)."\u{00A0}F", 'par dossier'], [Tarifs::pourcent(0), 'en mode test']], 'logos' => []];

    // Le défilement : les réseaux sur une ligne, les cryptos et le compte Tchin sur l'autre, en sens contraires.
    $lignes = array_values(array_filter([
        array_map(fn ($m) => $m + ['taux' => $resume['encaissement']], $mm),
        array_map(fn ($m) => $m + ['taux' => $crypto['encaissement']], $cryptos),
    ]));

    $inclus = ['Ouverture de compte', 'Tableau de bord', 'Liens de paiement', 'API et webhooks', 'Environnement de test', 'Assistance WhatsApp 24h/24'];

    $description = 'Tarifs Tchin : un seul tarif par moyen de paiement, sans abonnement ni frais caché.'
        .($resume['encaissement'] ? ' Mobile Money : '.$resume['encaissement'].' pour recevoir, '.$resume['decaissement'].' pour retirer.' : '')
        .' Entre comptes Tchin : '.$compte.'. Vérification d’identité : '.$f($prixKyc).' F.';
@endphp

<x-layouts.vitrine title="Tarifs" :description="$description">

    {{-- ===== La tête ===== --}}
    <section class="panneau panneau--nuit panneau--motif tarifs-tete" aria-labelledby="titre-tarifs">
        <div class="tarifs-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Tarifs</p>
            <h1 id="titre-tarifs">
                <span class="ligne"><span class="entree" style="--i: 1">Un seul tarif par</span></span>
                <span class="ligne"><span class="entree" style="--i: 2"><span class="cadre">moyen de paiement.<i></i><i></i><i></i><i></i><span class="curseur" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M2.5 1.8 21 9.2l-7.6 2.6-3.3 7.8z"/></svg><span>Kofi</span></span></span></span></span>
            </h1>
            <p class="tarifs-tete__chapeau entree" style="--i: 3">Vous payez un pourcentage sur chaque opération, et rien d’autre : ni abonnement, ni frais d’ouverture, ni frais caché.</p>
        </div>

        <ul class="heros__faits tarifs-tete__faits" aria-label="Les tarifs en bref">
            @if ($resume['encaissement'])<li><strong>{{ $resume['encaissement'] }}</strong><span>pour recevoir en Mobile Money</span></li>@endif
            @if ($resume['decaissement'])<li><strong>{{ $resume['decaissement'] }}</strong><span>pour retirer en Mobile Money</span></li>@endif
            <li><strong>{{ $compte }}</strong><span>entre comptes Tchin</span></li>
            <li><strong>{{ $f($prixKyc) }}&nbsp;F</strong><span>par vérification d’identité</span></li>
        </ul>
    </section>

    {{-- ===== Tous les moyens défilent, d'un bord à l'autre, en sens contraires ===== --}}
    @if ($lignes)
        <section class="defile2 tarifs-defile" aria-label="Les moyens de paiement">
            <div class="defile2__entete apparait">
                <p class="etiquette">{{ count($mm) + count($cryptos) }} moyens, {{ $listePays->count() }} pays</p>
                <h2 class="titre-section">Le même prix pour tous.</h2>
            </div>
            @foreach ($lignes as $l => $ligne)
                @php $passes = (int) max(2, ceil(8 / max(1, count($ligne)))); @endphp
                <div @class(['defile2__ligne', 'defile2__ligne--inverse' => $l === 1])>
                    <ul class="defile2__piste">
                        @foreach ([1, 2] as $moitie)
                            @for ($k = 0; $k < $passes; $k++)
                                @foreach ($ligne as $m)
                                    <li @if ($moitie === 2 || $k > 0) aria-hidden="true" @endif>
                                        <span class="tarifs-pastille">
                                            <span class="tarifs-pastille__logo">@if ($m['img'])<img src="{{ $m['img'] }}" alt="" loading="lazy" decoding="async">@endif</span>
                                            <span class="tarifs-pastille__nom">{{ $m['nom'] }}</span>
                                            <b>{{ $m['taux'] }}</b>
                                        </span>
                                    </li>
                                @endforeach
                            @endfor
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>
    @endif

    {{-- ===== Les tarifs : le titre reste à gauche, les cartes s'empilent à droite au défilement ===== --}}
    <section class="section" aria-labelledby="titre-grille">
        <div class="pile">
            <div class="pile__gauche">
                <p class="etiquette">Nos tarifs</p>
                <h2 id="titre-grille" class="titre-section">Un chiffre par sens, rien de plus.</h2>
                <p class="pile__texte">Recevoir, retirer, garder de côté ou vérifier une identité : chaque opération a son prix, le même sur tous les réseaux.</p>
                <a class="lien-fleche" href="{{ route('contact') }}">Une question sur un tarif <span aria-hidden="true">→</span></a>
            </div>
            <div class="pile__cartes">
                @foreach ($cartes as $n => $c)
                    <article @class(['carte-pile', 'tarifs-carte-pile', 'carte-pile--nuit' => $n % 2 === 1]) style="--n: {{ $n }}">
                        <div class="carte-pile__haut">
                            <span class="carte-pile__numero">{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            @if (! empty($c['etiquette']))<span class="tarifs-badge">{{ $c['etiquette'] }}</span>@endif
                        </div>
                        <h3>{{ $c['titre'] }}</h3>
                        <div class="tarifs-prix">
                            @foreach ($c['prix'] as [$valeur, $libelle])
                                <div><strong>{{ $valeur ?? '-' }}</strong><span>{{ $libelle }}</span></div>
                            @endforeach
                        </div>
                        <p>{{ $c['texte'] }}</p>
                        @if ($c['logos'])
                            <span class="tarifs-logos">
                                @foreach ($c['logos'] as $m)
                                    <span title="{{ $m['nom'] }}">@if ($m['img'])<img src="{{ $m['img'] }}" alt="{{ $m['nom'] }}" loading="lazy">@endif</span>
                                @endforeach
                            </span>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== Inclus, et sur mesure ===== --}}
    <section class="panneau panneau--orange tarifs-inclus" aria-label="Inclus et tarif sur mesure">
        <div class="apparait">
            <p class="etiquette etiquette--sur-orange">Inclus</p>
            <h2 class="titre-section">Tout le reste ne coûte rien.</h2>
            <ul class="tarifs-pastilles">
                @foreach ($inclus as $element)
                    <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>{{ $element }}</li>
                @endforeach
            </ul>
        </div>
        <div class="tarifs-inclus__mesure apparait">
            <p class="etiquette etiquette--sur-orange">Gros volume</p>
            <h2 class="tarifs-titre">Un tarif sur mesure</h2>
            <p class="tarifs-inclus__texte">À partir d’un certain montant encaissé chaque mois, vos taux se négocient. Dites-nous ce que vous encaissez et sur quels réseaux.</p>
            <p class="actions"><a class="bouton bouton--cacao" href="{{ route('contact') }}">Demander un tarif <span class="fleche" aria-hidden="true">→</span></a></p>
        </div>
    </section>

</x-layouts.vitrine>
