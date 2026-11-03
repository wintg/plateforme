@php
    /*
     * La page « Décaisser » (30 oct. 2026). Gabarit vitrine, même famille que Liens, Formulaire et Abonnements.
     * 1. La tête : le texte à gauche ; à droite le Samsung immobile qui montre la VRAIE page « Recevoir » d'un lien de
     *    versement (capture de /retrait/{token}, rien n'est soumis, nom du marchand remplacé par « Boutique démo », numéro
     *    d'exemple) ; au-dessus, l'arc des endroits où l'argent arrive : les réseaux qui versent, puis les cryptos.
     * 2. Sur le fond clair : le titre à gauche, des cartes blanches qui s'empilent ; dans chaque carte, un morceau de la vraie
     *    page (le lien, les réseaux, les cryptos) ; la dernière montre l'appel d'API du versement direct (doc « Versements directs »).
     * L'URL du téléphone est fictive : jamais le jeton d'un vrai lien de versement.
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    // L'arc : les réseaux qui versent vraiment (RetraitsArgent::verse), puis les cryptos ; [nom, image]
    $arrivees = [
        ['Yas', '/images/operators/yas.jpg'],
        ['Moov', '/images/operators/moov.png'],
        ['Celtiis Cash', '/images/operators/celtiis.png'],
        ['TRON', '/images/cryptos/trx.svg'],
        ['USDT', '/images/cryptos/usdt.svg'],
        ['BNB', '/images/cryptos/bnb.svg'],
        ['Solana', '/images/cryptos/sol.svg'],
        ['Gram', '/images/cryptos/gram.svg'],
    ];
    $arc = function (int $n, float $de, float $a) {
        return collect(range(0, $n - 1))->map(function ($i) use ($n, $de, $a) {
            $t = deg2rad($de + ($a - $de) * $i / max(1, $n - 1));

            return [round(50 + 40 * cos($t), 2), round(50 + 40 * sin($t), 2)];
        })->all();
    };
    $haut = $arc(count($arrivees), 200, 340);
    $point = fn (float $deg) => round(50 + 40 * cos(deg2rad($deg)), 2).' '.round(50 + 40 * sin(deg2rad($deg)), 2);
    // Les cartes : [titre, texte, image, largeur, hauteur] ; la dernière (image null) montre l'appel d'API
    $cartes = [
        ['Un lien, par e-mail ou par l’API', 'Créez le versement depuis votre espace Tchin ou depuis votre site. Le lien part par e-mail, votre bénéficiaire n’a pas besoin de compte, et le lien ne sert qu’une fois.', 'lien', 700, 899],
        ['Mobile Money au Togo, au Bénin et au Burkina', 'Il choisit son pays et son réseau, Yas, Moov ou Celtiis Cash, tape son numéro, et voit tout de suite ce qu’il recevra, frais déduits.', 'reseaux', 700, 548],
        ['Ou en crypto', 'TRON, USDT, BNB, Solana ou Gram : le montant est converti au cours du moment et part vers l’adresse de son portefeuille.', 'crypto', 700, 696],
        ['Ou directement, par l’API', 'Vous connaissez déjà le numéro de vos vendeurs ou de vos livreurs : deux appels, et l’argent part de votre solde, sans lien à ouvrir.', null, 0, 0],
    ];
@endphp

<x-layouts.vitrine title="Décaisser"
    description="Payez vos fournisseurs, vos équipes et vos clients avec Tchin : un lien de versement où le bénéficiaire choisit Mobile Money ou crypto, ou un versement direct par l’API.">

    {{-- ===== La tête : le texte à gauche ; à droite le Samsung avec la vraie page « Recevoir », et l'arc des arrivées ===== --}}
    <section class="panneau panneau--nuit panneau--motif en-tete" aria-labelledby="titre-decaisser">
        <div class="en-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Décaisser</p>
            <h1 id="titre-decaisser" class="entree" style="--i: 1">Payez qui vous voulez,<br><em>où il veut recevoir.</em></h1>
            <p class="en-tete__chapeau entree" style="--i: 2">Envoyez un lien de versement : votre bénéficiaire choisit Mobile Money ou crypto, voit ce qu’il reçoit, et l’argent part de votre solde Tchin. Ou versez directement par l’API, vers un numéro que vous connaissez déjà.</p>
            <p class="actions en-tete__actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('tarifs') }}">Voir les tarifs</a>
            </p>
        </div>

        <div class="lp-scene" role="img" aria-label="Un téléphone qui affiche la page Tchin où le bénéficiaire choisit où recevoir l’argent ; au-dessus, les réseaux Yas, Moov et Celtiis Cash, puis TRON, USDT, BNB, Solana et Gram.">
            <svg class="en-carte__traits" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="dc-arc" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#FFF8EF" stop-opacity="0"/><stop offset=".25" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset=".75" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset="1" stop-color="#FFF8EF" stop-opacity="0"/></linearGradient>
                </defs>
                <path d="M{{ $point(188) }} A40 40 0 0 1 {{ $point(352) }}" fill="none" stroke="url(#dc-arc)" stroke-width=".25"/>
            </svg>
            @foreach ($arrivees as $k => [$nom, $image])
                <span class="lp-partage dc-arrivee" style="--x: {{ $haut[$k][0] }}%; --y: {{ $haut[$k][1] }}%" title="{{ $nom }}"><img src="{{ $image }}" alt="" width="64" height="64"></span>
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
                                <div class="lp-chrome__url"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>tchin.tech/retrait/k7m2xq9fw4</div>
                            </div>
                            <img class="lp-chrome__page" src="/images/decaisser/ecran.webp" alt="" width="600" height="1298">
                        </div>
                        <i class="sg__camera"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Comment ça marche : le titre à gauche, les cartes s'empilent à droite au défilement ===== --}}
    <section class="section" aria-labelledby="titre-etapes">
        <div class="pile">
            <div class="pile__gauche">
                <p class="etiquette">Comment ça marche</p>
                <h2 id="titre-etapes" class="titre-section">Vous envoyez, il choisit où recevoir.</h2>
                <p class="pile__texte">Remboursements, gains, salaires, fournisseurs : l’argent part de votre solde Tchin, en Mobile Money ou en crypto.</p>
            </div>
            <div class="pile__cartes">
                @foreach ($cartes as $n => [$titre, $texte, $image, $l, $h])
                    <article class="dc-carte" style="--n: {{ $n }}">
                        <div class="dc-carte__texte"><h3>{{ $titre }}</h3><p>{{ $texte }}</p></div>
                        @if ($image)
                            <div class="dc-ecran" aria-hidden="true"><img src="/images/decaisser/{{ $image }}.webp" alt="" width="{{ $l }}" height="{{ $h }}" loading="lazy"></div>
                        @else
                            {{-- Le versement direct (doc « Versements directs ») : préparer, puis envoyer --}}
                            <div class="dc-ecran dc-ecran--code" aria-hidden="true"><pre><span class="c-cle">POST</span> /api/v1/disburse/initiate
{
  <span class="c-prop">"account_alias"</span>: <span class="c-txt">"90112233"</span>,
  <span class="c-prop">"amount"</span>: <span class="c-num">5000</span>,
  <span class="c-prop">"withdraw_mode"</span>: <span class="c-txt">"t-money-togo"</span>
}

<span class="c-cle">POST</span> /api/v1/disburse/submit
{ <span class="c-prop">"disburse_token"</span>: <span class="c-txt">"…"</span> }</pre></div>
                        @endif
                    </article>
                @endforeach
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

        /* Le Samsung immobile (la tranche en couches) avec la vraie page « Recevoir », sous l'arc des arrivées */
        .vt .en-carte__traits { position: absolute; inset: 0; z-index: 1; width: 100%; max-width: none; height: 100%; overflow: visible; }
        .vt .lp-scene { position: relative; justify-self: center; width: min(100%, 40rem); aspect-ratio: 1; margin: clamp(1rem, 3vw, 2.5rem) 0; }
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
        /* Les arrivées : le logo plein dans son rond */
        .vt .dc-arrivee { width: 10%; overflow: hidden; background: var(--blanc-pur); }
        .vt .dc-arrivee img { display: block; width: 100%; height: 100%; object-fit: cover; }

        /* Comment ça marche : le cadre de l'accueil (titre à gauche, cartes empilées à droite), des cartes blanches */
        .vt .dc-carte { position: sticky; top: calc(7.5rem + var(--n) * 1.25rem); display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; min-height: clamp(15rem, 19vw, 18rem); overflow: hidden; padding: clamp(1.75rem, 3.4vw, 3.25rem); border: var(--trait) solid var(--filet); border-radius: var(--rayon); background: var(--blanc-pur); box-shadow: 0 -1rem 2.5rem -2rem rgba(58, 28, 10, .25); }
        .vt .dc-carte__texte { position: relative; z-index: 1; max-width: 30ch; }
        .vt .dc-carte h3 { margin: 0; font-size: clamp(1.5rem, 2vw, 2rem); line-height: 1.15; color: var(--cacao); }
        .vt .dc-carte__texte p { margin: .9rem 0 0; color: var(--taupe); font-size: clamp(1rem, 1.15vw, 1.1875rem); line-height: 1.5; }
        .vt .dc-ecran { position: absolute; top: clamp(1.5rem, 14%, 2.75rem); right: -6%; bottom: -1.5rem; width: 50%; overflow: hidden; border: var(--trait) solid var(--filet); border-radius: 1.25rem 0 0 0; background: #FFFFFF; box-shadow: 0 0 2rem -1rem rgba(58, 28, 10, .25); }
        .vt .dc-ecran img { display: block; width: 100%; height: auto; }
        .vt .dc-ecran--code { border-color: var(--bordure-sombre); background: var(--nuit); }
        .vt .dc-ecran--code pre { margin: 0; padding: clamp(1rem, 1.8vw, 1.5rem); white-space: pre; color: #E9DCCB; font: 400 clamp(.6875rem, .82vw, .8125rem)/1.75 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        .vt .dc-ecran--code .c-cle { color: #F28C4B; } .vt .dc-ecran--code .c-prop { color: #E9B98A; } .vt .dc-ecran--code .c-txt { color: #9BD38A; } .vt .dc-ecran--code .c-num { color: #8AB4F8; }

        @media (max-width: 900px) {
            .vt .en-tete { grid-template-columns: minmax(0, 1fr); }
            .vt .en-tete__texte { padding-bottom: 0; }
            .vt .dc-carte { top: calc(5rem + var(--n) * .75rem); grid-template-columns: minmax(0, 1fr); align-items: start; min-height: 0; }
            /* Sur téléphone, l'écran passe sous le texte, coupé par le bord droit et le bas de la carte */
            .vt .dc-ecran { position: relative; top: auto; right: auto; bottom: auto; width: auto; height: 15rem; margin: 1.5rem -1.75rem -1.75rem 12%; }
        }
    </style>
</x-layouts.vitrine>
