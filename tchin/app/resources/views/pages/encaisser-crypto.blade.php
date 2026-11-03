@php
    /*
     * La page « Encaissement par crypto » (30 oct. 2026), dictée sur deux captures de Cashfree. Gabarit vitrine.
     * 1. La tête : le titre au centre ; dessous, trois cartes claires qui forment un plateau (les épaules à gauche et à droite
     *    montent autour du bouton) ; des pièces 3D Tchin (USDT, TRX, BNB, SOL, Gram) flottent derrière et sont coupées par
     *    les bords des cartes. Les pièces sont un rendu Blender sur fond transparent (travail/crypto-page/pieces.py).
     * 2. Sur le fond clair, comme les mandats de la page Abonnements : le titre à gauche, une carte blanche par crypto qui
     *    s'empile au défilement ; à droite, un morceau de la vraie page de paiement (onglet Crypto, la crypto choisie).
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    // Les cartes du plateau (viewBox 1600 × 560) : gauche avec son épaule, centre, droite avec son épaule
    $cartes = [
        'M0 0H95Q120 0 138.6 24.8L251.4 175.2Q270 200 295 200H452Q480 200 480 228V560H0Z',
        'M502 228Q502 200 530 200H1070Q1098 200 1098 228V560H502Z',
        'M1120 228Q1120 200 1148 200H1305Q1330 200 1348.6 175.2L1461.4 24.8Q1480 0 1505 0H1600V560H1120Z',
    ];
    // Les cryptos acceptées (comme sur la page de paiement) : [clé, nom, réseau, description]
    $cryptos = [
        ['usdt', 'USDT', 'Réseau TRON (TRC-20)', 'Le dollar numérique : vos clients paient un montant stable, quel que soit le cours du jour.'],
        ['trx', 'TRON', 'Réseau TRON', 'Des frais de réseau très bas et une confirmation en quelques secondes.'],
        ['bnb', 'BNB', 'BNB Smart Chain', 'Pour les clients qui paient depuis Binance, MetaMask ou Trust Wallet.'],
        ['sol', 'Solana', 'Réseau Solana', 'Rapide et peu coûteux, depuis Phantom ou n’importe quel portefeuille Solana.'],
        ['gram', 'Gram', 'Réseau TON', 'Le réseau de Telegram : vos clients paient depuis leur portefeuille TON.'],
    ];
@endphp

<x-layouts.vitrine title="Encaissement par crypto"
    description="Encaissez en USDT, TRON, BNB, Solana et Gram : vos clients paient depuis leur portefeuille, le montant arrive sur votre solde crypto Tchin.">

    {{-- ===== La tête : le titre au centre, le plateau de cartes et les pièces 3D ===== --}}
    <section class="panneau panneau--nuit panneau--motif ec-tete" aria-labelledby="titre-crypto">
        <div class="ec-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Encaissement par crypto</p>
            <h1 id="titre-crypto" class="entree" style="--i: 1">Encaissez en crypto.<br><em>Recevez sur votre solde.</em></h1>
            <p class="ec-tete__chapeau entree" style="--i: 2">Vos clients paient en USDT, TRON, BNB, Solana ou Gram, depuis leur portefeuille. Le montant arrive sur votre solde crypto Tchin, retirable à tout moment.</p>
            <p class="actions ec-tete__actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('tarifs') }}">Voir les tarifs</a>
            </p>
        </div>
        <div class="ec-plateau" role="img" aria-label="Des pièces USDT, TRON, BNB, Solana et Gram aux couleurs de Tchin, qui flottent derrière trois cartes.">
            <svg viewBox="0 0 1600 560" preserveAspectRatio="xMidYMin slice" aria-hidden="true">
                <defs>
                    <linearGradient id="ec-fond" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#F3C599"/><stop offset=".55" stop-color="#FBE3CB"/><stop offset="1" stop-color="#FFF6EC"/></linearGradient>
                    <pattern id="ec-points" width="18" height="18" patternUnits="userSpaceOnUse"><circle cx="9" cy="9" r="1.4" fill="#3A1C0A" fill-opacity=".11"/></pattern>
                    <clipPath id="ec-cartes">@foreach ($cartes as $d)<path d="{{ $d }}"/>@endforeach</clipPath>
                </defs>
                <g clip-path="url(#ec-cartes)">
                    <rect width="1600" height="560" fill="url(#ec-fond)"/>
                    <rect width="1600" height="560" fill="url(#ec-points)"/>
                    <image href="/images/crypto/pieces.webp?v=1" width="1600" height="560"/>
                </g>
            </svg>
        </div>
    </section>

    {{-- ===== Les cryptos : le titre à gauche, une carte par crypto qui s'empile à droite au défilement ===== --}}
    <section class="section" aria-labelledby="titre-cryptos">
        <div class="pile ec-pile">
            <div class="pile__gauche">
                <p class="etiquette">Cinq cryptos</p>
                <h2 id="titre-cryptos" class="titre-section">Le client paie avec la crypto qu’il a déjà.</h2>
                <p class="pile__texte">Letou lui dit combien envoyer et sur quel réseau. Le paiement arrive sur votre solde crypto Tchin.</p>
            </div>
            <div class="pile__cartes">
                @foreach ($cryptos as $n => [$cle, $nom, $reseau, $texte])
                    <article class="ec-carte" style="--n: {{ $n }}">
                        <div class="ec-carte__texte">
                            <div class="ec-carte__nom"><img src="/images/cryptos/{{ $cle }}.svg" alt="" width="40" height="40"><span><b>{{ $nom }}</b><small>{{ $reseau }}</small></span></div>
                            <p>{{ $texte }}</p>
                        </div>
                        <div class="ec-ecran" aria-hidden="true"><img src="/images/crypto/{{ $cle }}.webp" alt="" width="700" height="545" loading="lazy"></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <style>
        /* La tête : le texte au centre */
        .vt .ec-tete { padding-bottom: 0; }
        .vt .ec-tete__texte { position: relative; z-index: 1; max-width: 58rem; margin: 0 auto; padding: clamp(2.5rem, 6vw, 5.5rem) 0 0; text-align: center; }
        .vt .ec-tete .etiquette { justify-content: center; }
        .vt .ec-tete h1 { font-size: clamp(2.6rem, 4.6vw, 5.75rem); line-height: 1.04; letter-spacing: -.01em; }
        .vt .ec-tete h1 em { font-style: normal; color: var(--orange); }
        .vt .ec-tete__chapeau { max-width: 46ch; margin: 1.5rem auto 0; color: var(--argile); font-size: clamp(1.0625rem, 1.4vw, 1.375rem); line-height: 1.5; }
        .vt .ec-tete__actions { justify-content: center; margin-top: 2rem; }

        /* Le plateau : trois cartes claires, les épaules montent autour du bouton ; les pièces 3D derrière, coupées par les cartes */
        .vt .ec-plateau { margin: -7% calc(-1 * var(--dedans) - .1rem) 0; overflow: hidden; pointer-events: none; }
        .vt .ec-plateau svg { display: block; width: 100%; height: auto; }

        /* Les cryptos : le cadre de l'accueil (titre à gauche, cartes empilées à droite), des cartes blanches */
        .vt .ec-carte { position: sticky; top: calc(7.5rem + var(--n) * 1.25rem); display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; min-height: clamp(15rem, 19vw, 18rem); overflow: hidden; padding: clamp(1.75rem, 3.4vw, 3.25rem); border: var(--trait) solid var(--filet); border-radius: var(--rayon); background: var(--blanc-pur); box-shadow: 0 -1rem 2.5rem -2rem rgba(58, 28, 10, .25); }
        .vt .ec-carte__texte { position: relative; z-index: 1; max-width: 30ch; }
        .vt .ec-carte__nom { display: flex; align-items: center; gap: .85rem; font-family: var(--petit); }
        .vt .ec-carte__nom img { flex: none; width: 2.75rem; height: 2.75rem; border-radius: 50%; }
        .vt .ec-carte__nom b { display: block; font: 400 clamp(1.5rem, 2vw, 2rem)/1.1 var(--titre); color: var(--cacao); }
        .vt .ec-carte__nom small { display: block; margin-top: .2rem; font-size: .875rem; color: var(--taupe); }
        .vt .ec-carte__texte p { margin: 1rem 0 0; color: var(--taupe); font-size: clamp(1rem, 1.15vw, 1.1875rem); line-height: 1.5; }
        .vt .ec-ecran { position: absolute; top: clamp(1.5rem, 14%, 2.75rem); right: -9%; width: 56%; overflow: hidden; border: var(--trait) solid var(--filet); border-radius: 1.25rem 0 0 0; background: #FFFFFF; box-shadow: 0 0 2rem -1rem rgba(58, 28, 10, .25); }
        .vt .ec-ecran img { display: block; width: 100%; height: auto; }

        @media (max-width: 900px) {
            .vt .ec-carte { top: calc(5rem + var(--n) * .75rem); grid-template-columns: minmax(0, 1fr); align-items: start; min-height: 24rem; }
            .vt .ec-ecran { top: 50%; right: -12%; width: 92%; }
        }
        @media (max-width: 700px) {
            /* Sur téléphone : la carte du milieu en entier, un bord des deux autres */
            .vt .ec-plateau { margin-top: -24vw; }
            .vt .ec-plateau svg { height: 75vw; }
        }
    </style>
</x-layouts.vitrine>
