@php
    /*
     * La page « Abonnements » (30 oct. 2026), dictée. Gabarit vitrine.
     * 1. La tête (v3) : à droite, le Samsung immobile des pages Liens et Formulaire, qui montre dans Chrome la vraie page
     *    d'un abonnement (capture de /pay/klftflumctxptq, nom du marchand de démo remplacé par « Boutique démo ») ; au-dessus,
     *    l'arc des échéances : mai à octobre payés (coche verte), novembre à venir.
     * 2. Sur le fond clair, comme la section « mandats » de Cashfree : le titre à gauche, et à droite des cartes blanches qui
     *    s'empilent au défilement ; dans chaque carte, le titre et la description à gauche, un petit écran à droite, coupé
     *    par le bord de la carte. Mandat périodique, mandat à la demande, mandat irrévocable (textes dictés).
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    $f = fn ($n) => number_format((float) $n, 0, ',', "\u{202F}")."\u{00A0}F";
    $ok = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $cadenas = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="1.9"/></svg>';
    // La tête (v3) : l'arc des échéances au-dessus du Samsung ; [mois, payé ?] ; la dernière est la prochaine
    $mois = [['mai', true], ['juin', true], ['juil.', true], ['août', true], ['sept.', true], ['oct.', true], ['nov.', false]];
    $arc = function (int $n, float $de, float $a) {
        return collect(range(0, $n - 1))->map(function ($i) use ($n, $de, $a) {
            $t = deg2rad($de + ($a - $de) * $i / max(1, $n - 1));

            return [round(50 + 40 * cos($t), 2), round(50 + 40 * sin($t), 2)];
        })->all();
    };
    $haut = $arc(count($mois), 206, 334);
    $point = fn (float $deg) => round(50 + 40 * cos(deg2rad($deg)), 2).' '.round(50 + 40 * sin(deg2rad($deg)), 2);
    // Les mandats (textes dictés) : [titre, description]
    $mandats = [
        ['Mandat périodique', 'Choisissez une fréquence fixe, chaque mois, trimestre, semestre ou année, pour lancer des abonnements simples.'],
        ['Mandat à la demande', 'Adaptez la fréquence, le montant et la période aux habitudes de consommation de chaque client.'],
        ['Mandat irrévocable', 'L’indication non révocable signifie que le client ne peut ni annuler ni suspendre le mandat avant son expiration, ce qui réduit le risque de défaut de paiement.'],
    ];
@endphp

<x-layouts.vitrine title="Abonnements"
    description="Les abonnements Tchin : un montant prélevé chaque mois, trimestre, semestre ou année en Mobile Money. Mandats périodiques, à la demande ou irrévocables.">

    {{-- ===== La tête : le texte à gauche ; à droite le Samsung avec la vraie page d'un abonnement, et l'arc des échéances ===== --}}
    <section class="panneau panneau--nuit panneau--motif en-tete" aria-labelledby="titre-abonnements">
        <div class="en-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Abonnements</p>
            <h1 id="titre-abonnements" class="entree" style="--i: 1">Payé à chaque échéance,<br><em>sans relancer.</em></h1>
            <p class="en-tete__chapeau entree" style="--i: 2">Un montant prélevé chaque mois, trimestre, semestre ou année. Vos clients sont prévenus trois jours avant chaque échéance, puis valident sur leur téléphone. Vous, vous êtes payé.</p>
            <p class="actions en-tete__actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('tarifs') }}">Voir les tarifs</a>
            </p>
        </div>

        <div class="lp-scene" role="img" aria-label="Un téléphone qui affiche la page de paiement d’un abonnement Tchin ; au-dessus, les échéances de mai à octobre payées, novembre à venir.">
            <svg class="en-carte__traits" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="ab-arc" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#FFF8EF" stop-opacity="0"/><stop offset=".25" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset=".75" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset="1" stop-color="#FFF8EF" stop-opacity="0"/></linearGradient>
                </defs>
                <path d="M{{ $point(194) }} A40 40 0 0 1 {{ $point(346) }}" fill="none" stroke="url(#ab-arc)" stroke-width=".25"/>
            </svg>
            @foreach ($mois as $k => [$nom, $paye])
                <span @class(['lp-partage', 'ab-mois', 'ab-mois--prochain' => ! $paye]) style="--x: {{ $haut[$k][0] }}%; --y: {{ $haut[$k][1] }}%">{{ $nom }}@if ($paye)<b class="ab-mois__ok">{!! $ok !!}</b>@endif</span>
            @endforeach
            <div class="lp-tel" aria-hidden="true">
                <div class="sg">
                    @for ($k = 20; $k >= 1; $k--)
                        <i @class(['sg__tranche', 'sg__tranche--boutons' => $k >= 6 && $k <= 15]) style="--k: {{ $k }}"></i>
                    @endfor
                    <div class="sg__face">
                        <div class="sg__ecran">
                            <div class="lp-chrome">
                                <div class="lp-chrome__etat"><span>14:32</span><span>87%</span></div>
                                <div class="lp-chrome__url"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>tchin.tech/pay/klftflumctxptq</div>
                            </div>
                            <img class="lp-chrome__page" src="/images/abonnements/ecran.webp" alt="" width="600" height="1298">
                        </div>
                        <i class="sg__camera"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Les mandats : le titre à gauche, les cartes s'empilent à droite au défilement ===== --}}
    <section class="section" aria-labelledby="titre-mandats">
        <div class="pile ab-pile">
            <div class="pile__gauche">
                <p class="etiquette">Des mandats souples</p>
                <h2 id="titre-mandats" class="titre-section">Un mandat pour chaque façon de vendre.</h2>
                <p class="pile__texte">Choisissez le mandat qui convient à vos encaissements, puis lancez-le sur vos offres.</p>
            </div>
            <div class="pile__cartes">

                {{-- Mandat périodique : l'écran « Créer une offre » --}}
                <article class="ab-mandat" style="--n: 0">
                    <div class="ab-mandat__texte"><h3>{{ $mandats[0][0] }}</h3><p>{{ $mandats[0][1] }}</p></div>
                    <div class="ab-ecran" aria-hidden="true">
                        <div class="ab-ecran__titre"><span class="ab-ecran__ico">{!! $ok !!}</span>Créer une offre</div>
                        <div class="ab-ecran__etiquette">Fréquence</div>
                        <div class="ab-ecran__ligne"><span class="ab-ecran__champ">1</span><span class="ab-ecran__champ ab-ecran__champ--large">Mois<svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
                        <div class="ab-ecran__etiquette">Montant</div>
                        <div class="ab-ecran__champ ab-ecran__champ--plein">{{ $f(2500) }}</div>
                        <div class="ab-ecran__etiquette">Description</div>
                        <div class="ab-ecran__champ ab-ecran__champ--plein ab-ecran__champ--vide"></div>
                    </div>
                </article>

                {{-- Mandat à la demande : l'utilisation du mois --}}
                <article class="ab-mandat" style="--n: 1">
                    <div class="ab-mandat__texte"><h3>{{ $mandats[1][0] }}</h3><p>{{ $mandats[1][1] }}</p></div>
                    <div class="ab-ecran ab-ecran--usage" aria-hidden="true">
                        <span class="ab-ecran__pastille">Ce mois-ci</span>
                        <div class="ab-ecran__montant">{{ $f(42650) }}</div>
                        <div class="ab-ecran__barres">@foreach ([38, 64, 30, 88, 52, 72, 46] as $h)<i style="--h: {{ $h }}%"></i>@endforeach</div>
                    </div>
                    <p class="ab-renouvele" aria-hidden="true"><b class="ab-vert">{!! $ok !!}</b><span><b>Abonnement renouvelé</b><small>12 déc. 2026</small></span></p>
                </article>

                {{-- Mandat irrévocable : ni annuler, ni suspendre avant la fin --}}
                <article class="ab-mandat" style="--n: 2">
                    <div class="ab-mandat__texte"><h3>{{ $mandats[2][0] }}</h3><p>{{ $mandats[2][1] }}</p></div>
                    <div class="ab-ecran" aria-hidden="true">
                        <div class="ab-ecran__titre"><span class="ab-ecran__ico ab-ecran__ico--sombre">{!! $cadenas !!}</span>Mandat irrévocable</div>
                        <div class="ab-ecran__etiquette">Jusqu’au</div>
                        <div class="ab-ecran__champ ab-ecran__champ--plein">31 déc. 2027</div>
                        <div class="ab-ecran__boutons"><span>{!! $cadenas !!}Annuler</span><span>{!! $cadenas !!}Suspendre</span></div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <style>
        /* La tête */
        .vt .en-tete { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: clamp(2rem, 5vw, 5rem); align-items: center; }
        .vt .en-tete__texte { padding: clamp(2.5rem, 6vw, 6rem) 0 clamp(2rem, 4vw, 4rem); }
        .vt .en-tete h1 { font-size: clamp(2.6rem, 4.6vw, 5.75rem); line-height: 1.04; letter-spacing: -.01em; }
        .vt .en-tete h1 em { font-style: normal; color: var(--orange); }
        .vt .en-tete__chapeau { max-width: 46ch; margin-top: 1.75rem; color: var(--argile); font-size: clamp(1.0625rem, 1.4vw, 1.375rem); line-height: 1.5; }
        .vt .en-tete__actions { margin-top: 2rem; }

        /* Le Samsung immobile (la tranche en couches) avec la vraie page d'un abonnement, sous l'arc des échéances */
        .vt .en-carte__traits { position: absolute; inset: 0; z-index: 1; width: 100%; max-width: none; height: 100%; overflow: visible; }
        .vt .lp-scene { position: relative; justify-self: center; width: min(100%, 40rem); aspect-ratio: 1; margin: clamp(1rem, 3vw, 2.5rem) 0; container-type: inline-size; }
        .vt .lp-partage { position: absolute; left: var(--x); top: var(--y); z-index: 2; display: grid; place-items: center; width: 11%; aspect-ratio: 1; border-radius: 50%; transform: translate(-50%, -50%); box-shadow: 0 0 0 .3rem var(--nuit); }
        .vt .lp-tel { position: absolute; left: 50%; top: 22%; z-index: 1; transform: translateX(-50%); perspective: 140rem; }
        .vt .sg { --l: min(40svh, 78vw, 25rem); position: relative; width: var(--l); aspect-ratio: 77.6 / 162.8; transform-style: preserve-3d; transform: rotateX(8deg) rotateY(-22deg) rotateZ(4deg); }
        .vt .sg__tranche { position: absolute; inset: 0; border-radius: 10.4% / 4.95%; background: linear-gradient(180deg, #8C8F93 0%, #CDCFD2 14%, #7B7E82 38%, #B5B7BB 62%, #84878B 84%, #C6C8CB 100%); transform: translateZ(calc(var(--l) * -.0053 * var(--k))); }
        .vt .sg__tranche--boutons::before, .vt .sg__tranche--boutons::after { content: ""; position: absolute; right: calc(var(--l) * -.012); width: calc(var(--l) * .016); border-radius: calc(var(--l) * .01); background: linear-gradient(180deg, #A9ACB0, #7E8185 50%, #B3B5B9); }
        .vt .sg__tranche--boutons::before { top: 21%; height: 11%; }
        .vt .sg__tranche--boutons::after { top: 35.5%; height: 6.5%; }
        .vt .sg__face { position: absolute; inset: 0; container-type: inline-size; border-radius: 10.4% / 4.95%; background: #050506; box-shadow: inset 0 0 0 calc(var(--l) * .009) #9FA2A6, inset 0 0 0 calc(var(--l) * .012) #2B2C2F; }
        .vt .sg__face::after { content: ""; position: absolute; inset: 0; z-index: 8; border-radius: inherit; background: linear-gradient(118deg, rgba(255, 255, 255, .09) 0%, rgba(255, 255, 255, 0) 32%); pointer-events: none; }
        .vt .sg__ecran { position: absolute; inset: calc(var(--l) * .027); overflow: hidden; border-radius: 8.4% / 4%; background: #FFFFFF; color: #111111; font: 400 4.2cqw/1.38 Roboto, "Segoe UI", -apple-system, Helvetica, Arial, sans-serif; }
        .vt .sg__camera { position: absolute; top: calc(var(--l) * .052); left: 50%; z-index: 9; width: calc(var(--l) * .036); aspect-ratio: 1; border-radius: 50%; translate: -50% 0; background: radial-gradient(circle at 36% 34%, #33415E 0 14%, #0B0D12 42%, #000000 70%); box-shadow: 0 0 0 calc(var(--l) * .004) #121316; }
        .vt .lp-tel .sg { --l: min(14rem, 34vw); transform: rotateX(8deg) rotateY(-20deg) rotateZ(4deg); }
        .vt .lp-chrome { position: relative; z-index: 1; background: #FFFFFF; }
        .vt .lp-chrome__etat { display: flex; justify-content: space-between; padding: .55em 1.5em .15em; font-size: .78em; font-weight: 600; color: #111111; }
        .vt .lp-chrome__url { display: flex; align-items: center; gap: .45em; margin: .25em .6em .5em; padding: .5em .85em; overflow: hidden; border-radius: 999em; background: #F1F3F4; color: #202124; font-size: .78em; white-space: nowrap; }
        .vt .lp-chrome__url svg { flex: none; width: 1em; height: 1em; color: #5F6368; }
        .vt .lp-chrome__page { display: block; width: 100%; height: auto; }
        /* Les échéances : des ronds blancs, le mois et une coche verte ; la prochaine en pointillés */
        .vt .ab-mois { width: 10.5%; background: var(--blanc-pur); color: var(--cacao); font: 400 2.6cqw/1 var(--petit); }
        .vt .ab-mois__ok { position: absolute; right: -8%; bottom: -8%; display: grid; place-items: center; width: 42%; aspect-ratio: 1; border-radius: 50%; background: #1F9D55; color: #FFFFFF; box-shadow: 0 0 0 .2rem var(--nuit); }
        .vt .ab-mois__ok svg { width: 66%; height: 66%; }
        .vt .ab-mois--prochain { background: var(--nuit); border: .12rem dashed rgba(255, 248, 239, .45); color: var(--argile); }
        .vt .ab-vert { display: grid; place-items: center; flex: none; width: 2em; height: 2em; border-radius: 50%; background: #E7F6EC; color: #1F7A45; }
        .vt .ab-vert svg { width: 62%; height: 62%; }

        /* Les mandats : le cadre de l'accueil (titre à gauche, cartes empilées à droite), des cartes blanches comme sur sa capture */
        .vt .ab-mandat { position: sticky; top: calc(7.5rem + var(--n) * 1.25rem); display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; min-height: clamp(15rem, 19vw, 18rem); overflow: hidden; padding: clamp(1.75rem, 3.4vw, 3.25rem); border: var(--trait) solid var(--filet); border-radius: var(--rayon); background: var(--blanc-pur); box-shadow: 0 -1rem 2.5rem -2rem rgba(58, 28, 10, .25); }
        .vt .ab-mandat__texte { position: relative; z-index: 1; max-width: 30ch; }
        .vt .ab-mandat h3 { margin: 0; font-size: clamp(1.5rem, 2vw, 2rem); line-height: 1.15; color: var(--cacao); }
        .vt .ab-mandat__texte p { margin: .9rem 0 0; color: var(--taupe); font-size: clamp(1rem, 1.15vw, 1.1875rem); line-height: 1.5; }
        .vt .ab-ecran { position: absolute; top: clamp(1.5rem, 13%, 2.75rem); right: -1.5rem; bottom: -1.5rem; width: 46%; padding: 1.25rem 1.4rem; border: var(--trait) solid var(--filet); border-radius: 1.25rem 0 0 0; background: #FBF8F4; font-family: var(--petit); color: var(--cacao); box-shadow: 0 0 2rem -1rem rgba(58, 28, 10, .25); }
        .vt .ab-ecran__titre { display: flex; align-items: center; gap: .65rem; font-size: 1rem; }
        .vt .ab-ecran__ico { display: grid; place-items: center; width: 2.1rem; height: 2.1rem; border-radius: .6rem; background: var(--orange); color: var(--cacao); }
        .vt .ab-ecran__ico--sombre { background: var(--cacao); color: var(--blanc); }
        .vt .ab-ecran__ico svg { width: 60%; height: 60%; }
        .vt .ab-ecran__etiquette { margin-top: 1rem; font-size: .75rem; color: var(--taupe); }
        .vt .ab-ecran__ligne { display: flex; gap: .5rem; }
        .vt .ab-ecran__champ { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-top: .4rem; padding: .55rem .8rem; border: var(--trait) solid var(--filet); border-radius: .7rem; background: #FFFFFF; font-size: .875rem; }
        .vt .ab-ecran__champ--large { flex: 1; }
        .vt .ab-ecran__champ--plein { width: 100%; }
        .vt .ab-ecran__champ--vide { height: 2.2rem; }
        .vt .ab-ecran__champ svg { width: 1rem; height: 1rem; color: var(--taupe); }
        .vt .ab-ecran__boutons { display: flex; gap: .5rem; margin-top: 1rem; }
        .vt .ab-ecran__boutons span { display: flex; align-items: center; gap: .4rem; flex: 1; justify-content: center; padding: .6rem; border-radius: 999rem; background: #EFEAE3; color: rgba(58, 28, 10, .4); font-size: .8125rem; }
        .vt .ab-ecran__boutons svg { width: .95rem; height: .95rem; }
        .vt .ab-ecran--usage { display: flex; flex-direction: column; align-items: center; text-align: center; }
        .vt .ab-ecran__pastille { padding: .3rem .7rem; border-radius: .5rem; background: var(--cacao); color: var(--blanc); font-size: .75rem; }
        .vt .ab-ecran__montant { margin-top: .7rem; font: 400 clamp(1.6rem, 2.2vw, 2.1rem)/1 var(--titre); }
        .vt .ab-ecran__barres { display: flex; align-items: flex-end; gap: .45rem; width: 100%; height: 7rem; margin-top: 1rem; }
        .vt .ab-ecran__barres i { flex: 1; height: var(--h); border-radius: .3rem .3rem 0 0; background: linear-gradient(to top, #C9620F, #F2A65B); }
        .vt .ab-renouvele { position: absolute; right: 34%; bottom: 18%; z-index: 2; display: flex; align-items: center; gap: .55rem; margin: 0; padding: .55rem .85rem .55rem .55rem; border-radius: .9rem; background: var(--cacao); color: var(--blanc); font-family: var(--petit); font-size: .8125rem; line-height: 1.25; white-space: nowrap; box-shadow: 0 .8rem 1.6rem -.8rem rgba(0, 0, 0, .5); }
        .vt .ab-renouvele b { display: block; font-weight: 400; }
        .vt .ab-renouvele small { display: block; font-size: .7rem; color: var(--argile); }

        @media (max-width: 900px) {
            .vt .en-tete { grid-template-columns: minmax(0, 1fr); }
            .vt .en-tete__texte { padding-bottom: 0; }
            .vt .ab-mandat { top: calc(5rem + var(--n) * .75rem); grid-template-columns: minmax(0, 1fr); align-items: start; min-height: 22rem; }
            .vt .ab-ecran { top: 54%; width: 78%; }
            .vt .ab-renouvele { right: 3%; left: auto; bottom: 3%; }
        }
    </style>
</x-layouts.vitrine>
