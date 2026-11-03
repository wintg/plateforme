@php
    /*
     * La page « Intégration » (3 nov. 2026). Gabarit vitrine, panneau nuit, tout au centre. La tête (d'après sa maquette) :
     * titre, phrase, deux boutons, puis un éventail de lignes orange qui partent de Tchin et touchent le cadre (les bords
     * ou le bas du panneau), les logos des outils posés dessus. La suite viendra sous sa dictée.
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    $demarrer = 'https://doc.wintg.group/tchin/demarrer/';
    $chevron = '<svg class="int-chevron" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>';
    // Les outils : clé => [nom, image]
    $outils = [
        'shopify' => ['Shopify', '/images/integrations/shopify.jpg'], 'woocommerce' => ['WooCommerce', '/images/integrations/woocommerce.svg'],
        'wordpress' => ['WordPress', '/images/integrations/wordpress.jpg'], 'odoo' => ['Odoo', '/images/integrations/odoo.svg'],
        'wix' => ['Wix', '/images/integrations/wix.svg'], 'zoho' => ['Zoho', '/images/integrations/zoho.svg'],
        'lovable' => ['Lovable', '/images/integrations/lovable.svg'], 'replit' => ['Replit', '/images/integrations/replit.svg'],
    ];

    // L'éventail : des lignes qui partent de Tchin, chacune une parabole y = cy (1 + f u²), u = distance au centre /
    // demi-largeur (Q de Bézier dont le point de contrôle est à mi-chemin, à la hauteur de Tchin). Avec f entre -4/3 et 1,
    // chaque ligne finit SUR le cadre : la plus haute dans le coin du haut, les autres sur le bord, les plus basses en bas.
    // Les logos sont posés sur des lignes : leur place en % est la même pour le grand et le petit dessin.
    $pentes = array_map(fn ($k) => -4 / 3 + $k * (7 / 3) / 13, range(0, 13));
    // [clé, côté (-1 gauche, 1 droite), n° de la ligne, u]
    $eventail = [['shopify', -1, 0, .806], ['odoo', -1, 5, .82], ['lovable', -1, 3, .37], ['woocommerce', -1, 10, .63],
                 ['wordpress', 1, 1, .82], ['wix', 1, 2, .6], ['replit', 1, 4, .37], ['zoho', 1, 9, .76]];
    $lignes = function (int $l, int $h) use ($pentes) {
        $cx = $l / 2;
        $cy = $h * .75;
        $d = [];
        foreach ([-1, 1] as $cote) {
            foreach ($pentes as $f) {
                $d[] = sprintf('M%.1f %.1fQ%.1f %.1f %.1f %.1f', $cx, $cy, $cx + $cote * $cx / 2, $cy, $cx + $cote * $cx, $cy * (1 + $f));
            }
        }

        return $d;
    };
@endphp

<x-layouts.vitrine title="Intégration"
    description="Branchez Tchin sur l’outil de votre boutique : Shopify, WooCommerce, WordPress, Odoo, Wix, Zoho, Lovable et Replit. Vos clients paient par Mobile Money, en crypto ou avec leur compte Tchin.">

    {{-- ===== La tête : titre, phrase, boutons, puis l'éventail des outils branchés sur Tchin ===== --}}
    <section class="panneau panneau--nuit panneau--motif int-tete" aria-labelledby="titre-int">
        <h1 id="titre-int" class="int-titre entree" style="--i: 0">Branchez <span class="int-nom"><span class="int-logo"><img src="/images/marque/favicon.svg" alt="" width="64" height="64"></span>Tchin</span> sur l’outil de votre <em>boutique.</em></h1>
        <p class="int-intro entree" style="--i: 1">Vos clients paient par Mobile Money, en crypto ou avec leur compte Tchin, sur le site que vous avez déjà.</p>
        <div class="int-boutons entree" style="--i: 2">
            <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
            <a class="bouton bouton--contour-clair" href="{{ $demarrer }}" target="_blank" rel="noopener">Lire la documentation <span class="fleche" aria-hidden="true">↗</span></a>
        </div>

        <div class="int-eventail">
            @foreach (['grand' => [1200, 340], 'petit' => [600, 560]] as $taille => [$l, $h])
                <svg class="int-traits int-traits--{{ $taille }}" viewBox="0 0 {{ $l }} {{ $h }}" aria-hidden="true">
                    <defs>
                        <radialGradient id="int-degrade-{{ $taille }}" gradientUnits="userSpaceOnUse" cx="{{ $l / 2 }}" cy="{{ $h * .75 }}" r="{{ $l / 2 }}">
                            <stop offset="0" stop-color="#E67A1E" stop-opacity=".8"/>
                            <stop offset="1" stop-color="#E67A1E" stop-opacity=".25"/>
                        </radialGradient>
                    </defs>
                    <g stroke="url(#int-degrade-{{ $taille }})">
                        @foreach ($lignes($l, $h) as $d)
                            <path class="int-trait" pathLength="1" d="{{ $d }}" style="--k: {{ $loop->index % 14 }}"/>
                        @endforeach
                    </g>
                </svg>
            @endforeach
            <span class="int-centre"><img src="/images/marque/tchin_pile_blanc.svg" alt="Tchin" width="64" height="64"></span>
            @foreach ($eventail as [$cle, $cote, $k, $u])
                <span class="int-bulle" style="--x: {{ round(50 + $cote * $u * 50, 2) }}%; --y: {{ round(75 * (1 + $pentes[$k] * $u ** 2), 2) }}%; --k: {{ $loop->index }}"
                      title="{{ $outils[$cle][0] }}"><img src="{{ $outils[$cle][1] }}" alt="{{ $outils[$cle][0] }}" width="48" height="48"></span>
            @endforeach
        </div>
    </section>

    {{-- ===== Trois cartes (dictées le 3 nov., d'après son exemple) : fond nuit, une pastille en haut, le visuel au
         milieu (sur le fond de la carte), le titre et deux lignes en bas ===== --}}
    <section class="int-cartes" aria-label="Ce que Tchin apporte à votre boutique">

        {{-- 1. Le formulaire de paiement de Tchin, sans son cadre : les onglets passent tout seuls de Mobile Money à
             Crypto, et un clic choisit. --}}
        <article class="int-carte">
            <p class="int-carte__pastille"><span aria-hidden="true"></span>Mobile Money et crypto</p>
            <div class="int-carte__visuel">
                <div class="int-form" aria-hidden="true"
                     x-data="{ mode: 'momo', t: null, tourner() { clearInterval(this.t); this.t = setInterval(() => { this.mode = this.mode === 'momo' ? 'crypto' : 'momo' }, 3200) } }"
                     x-init="tourner()">
                    <div class="int-form__onglets">
                        <span class="int-form__curseur" x-bind:class="{ 'int-form__curseur--crypto': mode === 'crypto' }"></span>
                        <button type="button" tabindex="-1" x-on:click="mode = 'momo'; tourner()" x-bind:class="{ 'int-form__onglet--actif': mode === 'momo' }" class="int-form__onglet int-form__onglet--actif">Mobile Money</button>
                        <button type="button" tabindex="-1" x-on:click="mode = 'crypto'; tourner()" x-bind:class="{ 'int-form__onglet--actif': mode === 'crypto' }" class="int-form__onglet">Crypto</button>
                    </div>
                    <div class="int-form__vues">
                        <div class="int-form__vue int-form__vue--la" x-bind:class="{ 'int-form__vue--la': mode === 'momo' }">
                            <div class="int-form__boite">
                                <span class="int-form__libelle">Votre numéro</span>
                                <div class="int-form__ligne">
                                    <span class="int-champ"><img class="int-champ__drapeau" src="/images/country/togo.png" alt=""><span class="int-champ__texte">Togo</span>{!! $chevron !!}</span>
                                    <span class="int-champ int-champ--large"><img class="int-champ__logo" src="/images/operators/yas.jpg" alt=""><span class="int-champ__texte"><i>+228</i> 90 12 34 56</span></span>
                                </div>
                            </div>
                            <div class="int-form__payer">
                                <span><span class="int-form__libelle">Montant à payer</span><b>5 000 <em>FCFA</em></b></span>
                                <span class="int-form__bouton"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>Payer</span>
                            </div>
                        </div>
                        <div class="int-form__vue" x-bind:class="{ 'int-form__vue--la': mode === 'crypto' }">
                            <div class="int-form__boite">
                                <span class="int-form__libelle">Votre crypto</span>
                                <div class="int-form__ligne">
                                    <span class="int-champ int-champ--large"><img class="int-champ__logo" src="/images/cryptos/usdt.svg" alt=""><span class="int-champ__texte">USDT <i>· Réseau TRON (TRC-20)</i></span>{!! $chevron !!}</span>
                                </div>
                            </div>
                            <div class="int-form__payer">
                                <span><span class="int-form__libelle">Montant à payer</span><b>8,26 <em>USDT</em></b></span>
                                <span class="int-form__bouton"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>Payer</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <h2 class="int-carte__titre">Ne perdez plus jamais une vente faute de moyen de paiement.</h2>
            <p class="int-carte__texte">Mobile Money ou crypto, sur le même formulaire : chaque client paie avec ce qu’il a déjà.</p>
        </article>

        {{-- 2. Le chemin d'un paiement : les réseaux à gauche vont vers Tchin, Tchin va vers le succès. --}}
        <article class="int-carte">
            <p class="int-carte__pastille"><span aria-hidden="true"></span>Réseaux suivis en direct</p>
            <div class="int-carte__visuel">
                <div class="int-chemin" aria-hidden="true">
                    <svg viewBox="0 0 400 280">
                        @foreach ([35, 105, 175, 245] as $y)
                            <path d="M150 {{ $y }}C198 {{ $y }} 200 140 250 140"/>
                        @endforeach
                        <path d="M250 140H312"/>
                    </svg>
                    @foreach ([['5 000 F', 'Mix by Yas', '/images/operators/yas.jpg'], ['12 500 F', 'Moov Money', '/images/operators/moov.png'], ['250 TRX', 'TRON', '/images/cryptos/trx.svg'], ['0,5 SOL', 'Solana', '/images/cryptos/sol.svg']] as $i => [$somme, $nom, $image])
                        <span class="int-chemin__ligne" style="--y: {{ 12.5 + $i * 25 }}%"><span><b>{{ $somme }}</b><small>{{ $nom }}</small></span><img src="{{ $image }}" alt=""></span>
                    @endforeach
                    <span class="int-chemin__tchin"><span><img src="/images/marque/tchin_pile_blanc.svg" alt=""></span></span>
                    <span class="int-chemin__succes"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.7 2.7L16 9.6"/></svg>Succès</span>
                </div>
            </div>
            <h2 class="int-carte__titre">Pas de paiement échoué, c’est plus de revenus.</h2>
            <p class="int-carte__texte">Tchin suit les réseaux en direct et écarte ceux qui sont en panne : vos clients paient du premier coup.</p>
        </article>

        {{-- 3. Le haut du tableau de bord (la barre des soldes et la carte du solde), sur le crème de l'accueil. --}}
        <article class="int-carte">
            <p class="int-carte__pastille"><span aria-hidden="true"></span>Crédité aussitôt</p>
            <div class="int-carte__visuel">
                <div class="int-tdb" aria-hidden="true">
                    <div class="int-tdb__ecran">
                        <div class="int-tdb__barre">
                            <span class="int-tdb__col int-tdb__col--gauche"></span>
                            <span class="int-tdb__col int-tdb__col--droite"></span>
                            <span class="int-tdb__rond"><span class="int-tdb__symbole">F</span></span>
                            <span class="int-tdb__onglets">
                                <span class="int-tdb__onglet int-tdb__onglet--actif"><img src="/images/country/togo.png" alt=""><span>Togo</span></span>
                                <span class="int-tdb__onglet"><img src="/images/country/benin.png" alt=""></span>
                                <span class="int-tdb__onglet"><img src="/images/country/burkina-faso.png" alt=""></span>
                                <span class="int-tdb__onglet"><x-fin name="bitcoin-11435400" class="int-tdb__ico" /></span>
                            </span>
                            <span class="int-tdb__rond"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 14h2M14 18h2M18 18h2v2M18 16v2"/></svg></span>
                        </div>
                        <div class="int-tdb__carte">
                            <div class="int-tdb__haut">
                                <span class="int-tdb__pays"><img src="/images/country/togo.png" alt=""><span>Solde · Togo</span></span>
                                <span class="int-tdb__petit"><x-fin name="money-in-11435454" class="int-tdb__ico" /></span>
                            </div>
                            <p class="int-tdb__solde"><b>1 250 000</b> <em>FCFA</em><svg viewBox="0 0 24 24"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg></p>
                            <div class="int-tdb__actions">
                                <span class="int-tdb__boutons">
                                    <span class="int-tdb__col int-tdb__col--a"></span>
                                    <span class="int-tdb__col int-tdb__col--b"></span>
                                    <span class="int-tdb__bouton"><x-fin name="ui-depot" class="int-tdb__ico" /><span>Dépôt</span></span>
                                    <span class="int-tdb__disque"><span><x-fin name="ui-deplacer" class="int-tdb__ico" /></span></span>
                                    <span class="int-tdb__bouton"><x-fin name="ui-retrait" class="int-tdb__ico" /><span>Retrait</span></span>
                                </span>
                                <span class="int-tdb__petit int-tdb__petit--grand"><x-fin name="invoice-11435427" class="int-tdb__ico" /></span>
                            </div>
                        </div>
                    </div>
                    <span class="int-tdb__recu"><span><svg viewBox="0 0 24 24"><path d="M13 3 5 13.5h6L10 21l8-10.5h-6z"/></svg></span><span><b>+ 5 000 F</b><small>Paiement reçu, à l’instant</small></span></span>
                </div>
            </div>
            <h2 class="int-carte__titre">Votre argent sur votre compte, tout de suite.</h2>
            <p class="int-carte__texte">Chaque paiement réussi arrive aussitôt sur votre solde Tchin : vous le voyez, vous le retirez quand vous voulez.</p>
        </article>
    </section>

    <style>
        /* La tête : tout au centre, l'éventail collé au bas du panneau et à ses bords */
        .vt .int-tete { display: grid; grid-template-columns: minmax(0, 1fr); justify-items: center; gap: clamp(1.25rem, 2.4vw, 2rem); padding-top: clamp(2.5rem, 5vw, 4.5rem); padding-bottom: 0; text-align: center; }
        .vt .int-tete > :not(.int-eventail) { z-index: 1; }
        .vt .int-titre { max-width: 22ch; margin: 0; font-size: clamp(2.2rem, 4.4vw, 5.25rem); line-height: 1.15; letter-spacing: -.01em; font-weight: 400; }
        .vt .int-titre em { font-style: normal; color: var(--orange); }
        .vt .int-nom { white-space: nowrap; }
        .vt .int-logo { display: inline-grid; place-items: center; width: 1.05em; height: 1.05em; margin: 0 .14em 0 .04em; border-radius: .26em; vertical-align: -.18em; background: var(--blanc); }
        .vt .int-logo img { display: block; width: 78%; height: 78%; }
        .vt .int-intro { max-width: 40rem; margin: 0; font: 400 clamp(1rem, 1.4vw, 1.1875rem)/1.55 var(--petit); color: var(--argile); }
        .vt .int-boutons { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; }

        /* L'éventail : les lignes se tracent depuis Tchin jusqu'au cadre, puis les logos se posent */
        .vt .int-eventail { position: relative; z-index: 0; justify-self: stretch; margin: calc(-1 * clamp(2rem, 11vw, 10rem)) calc(-1 * var(--dedans)) 0; aspect-ratio: 1200 / 340; }
        .vt .int-traits { position: absolute; inset: 0; width: 100%; height: 100%; }
        .vt .int-traits--petit { display: none; }
        .vt .int-trait { fill: none; stroke-width: 1.1; stroke-dasharray: 1; stroke-dashoffset: 1; animation: int-trace 1.6s var(--mouvement) forwards; animation-delay: calc(.4s + var(--k) * .045s); }
        @keyframes int-trace { to { stroke-dashoffset: 0; } }
        .vt .int-centre { position: absolute; left: 50%; top: 75%; display: grid; place-items: center; width: clamp(3.75rem, 6vw, 5.5rem); aspect-ratio: 1; border-radius: 28%; background: var(--orange); translate: -50% -50%; animation: int-pose .6s var(--mouvement) .25s both; }
        .vt .int-centre img { width: 56%; height: 56%; }
        .vt .int-bulle { position: absolute; left: var(--x); top: var(--y); display: grid; place-items: center; width: clamp(2.75rem, 4.2vw, 3.875rem); aspect-ratio: 1; overflow: hidden; border-radius: 26%; background: var(--blanc-pur); translate: -50% -50%; animation: int-pose .5s var(--mouvement) both; animation-delay: calc(1.1s + var(--k) * .08s); }
        .vt .int-bulle img { width: 62%; height: 62%; object-fit: contain; }
        .vt .int-bulle img[src$=".jpg"] { width: 100%; height: 100%; object-fit: cover; }
        .vt .int-bulle img[src*="woocommerce"], .vt .int-bulle img[src*="odoo"] { width: 82%; height: 82%; }
        @keyframes int-pose { from { opacity: 0; scale: .6; } }
        @media (prefers-reduced-motion: reduce) {
            .vt .int-trait, .vt .int-centre, .vt .int-bulle { animation: none; stroke-dashoffset: 0; }
        }

        /* Les trois cartes (d'après son exemple) : fond nuit, la pastille en haut, le visuel au milieu, le titre et deux
           lignes en bas. Les visuels sont en em, à la taille de leur carte (cqi) : mêmes proportions partout. */
        .vt .int-cartes { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: var(--bord); }
        .vt .int-carte { display: grid; grid-template-rows: auto 1fr auto auto; gap: .75rem; min-width: 0; padding: clamp(1.5rem, 2.4vw, 2.5rem); border-radius: var(--rayon); background: var(--nuit); color: var(--blanc); }
        .vt .int-carte__pastille { display: inline-flex; justify-self: start; align-items: center; gap: .5rem; margin: 0; padding: .5rem .875rem; border: var(--trait) solid rgba(255, 248, 239, .1); border-radius: 999rem; background: rgba(255, 248, 239, .05); font: 400 .75rem/1 var(--petit); letter-spacing: .06em; text-transform: uppercase; color: rgba(255, 248, 239, .8); }
        .vt .int-carte__pastille span { width: .375rem; height: .375rem; border-radius: 50%; background: var(--orange); }
        .vt .int-carte__visuel { display: grid; place-items: center; margin: clamp(1.25rem, 2.4vw, 2.25rem) 0; container-type: inline-size; }
        .vt .int-carte__titre { margin: 0; font: 400 clamp(1.375rem, 1.8vw, 1.875rem)/1.2 var(--titre); letter-spacing: -.005em; }
        .vt .int-carte__texte { margin: 0; font: 400 clamp(.9375rem, 1.1vw, 1.0625rem)/1.55 var(--petit); color: var(--argile); }

        /* 1. Le formulaire de paiement, sans son cadre, sur le noir de la carte */
        .vt .int-form { width: 100%; max-width: 22em; font-size: min(1rem, 4.6cqi); color: var(--blanc); text-align: left; }
        .vt .int-form__onglets { position: relative; display: grid; grid-template-columns: 1fr 1fr; padding: .25em; border-radius: 999em; background: var(--blanc-pur); }
        .vt .int-form__curseur { position: absolute; top: .25em; bottom: .25em; left: .25em; width: calc(50% - .25em); border-radius: 999em; background: #161616; transition: transform .45s var(--mouvement); }
        .vt .int-form__curseur--crypto { transform: translateX(100%); }
        .vt .int-form__onglet { position: relative; padding: .7em .75em; border: 0; border-radius: 999em; background: none; color: rgba(22, 22, 22, .6); font: 400 .875em/1.2 var(--petit); cursor: pointer; transition: color .3s var(--mouvement); }
        .vt .int-form__onglet--actif { color: #FDF6EC; }
        .vt .int-form__vues { display: grid; margin-top: .75em; }
        .vt .int-form__vue { grid-area: 1 / 1; display: flex; flex-direction: column; gap: .625em; opacity: 0; transform: translateY(.4em); visibility: hidden; transition: opacity .35s var(--mouvement), transform .35s var(--mouvement), visibility 0s linear .35s; }
        .vt .int-form__vue--la { opacity: 1; transform: none; visibility: visible; transition-delay: 0s; }
        .vt .int-form__libelle { display: block; font: 400 .75em/1.2 var(--petit); color: rgba(255, 248, 239, .55); }
        .vt .int-form__boite { display: grid; gap: .55em; padding: .8em; border: var(--trait) solid rgba(255, 248, 239, .14); border-radius: 1em; background: rgba(255, 248, 239, .05); }
        .vt .int-form__ligne { display: flex; gap: .5em; min-width: 0; }
        .vt .int-champ { display: flex; flex: none; align-items: center; gap: .5em; min-width: 0; height: 2.6em; padding: 0 .75em; border: var(--trait) solid rgba(255, 248, 239, .14); border-radius: .7em; background: rgba(255, 248, 239, .04); }
        .vt .int-champ--large { flex: 1; padding-left: .4em; }
        .vt .int-champ__drapeau { flex: none; width: 1.4em; height: 1.4em; object-fit: contain; }
        .vt .int-champ__logo { flex: none; width: 1.75em; height: 1.75em; border-radius: 50%; background: var(--blanc-pur); object-fit: cover; }
        .vt .int-champ__texte { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font: 400 .8125em/1 var(--petit); }
        .vt .int-champ__texte i { font-style: normal; color: rgba(255, 248, 239, .5); }
        .vt .int-chevron { flex: none; width: 1em; height: 1em; fill: none; stroke: rgba(255, 248, 239, .5); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .vt .int-form__payer { display: flex; align-items: center; justify-content: space-between; gap: .75em; padding: .9em .9em .9em 1em; border-radius: 1em; background: var(--orange); color: #161616; }
        .vt .int-form__payer .int-form__libelle { color: rgba(22, 22, 22, .65); }
        .vt .int-form__payer b { display: block; margin-top: .2em; font: 400 1.75em/1 var(--titre); letter-spacing: -.02em; white-space: nowrap; }
        .vt .int-form__payer em { font-size: .55em; font-style: normal; }
        .vt .int-form__bouton { display: inline-flex; flex: none; align-items: center; gap: .45em; padding: .75em 1.1em .75em .8em; border-radius: .75em; background: var(--blanc-pur); font: 400 .875em/1 var(--petit); }
        .vt .int-form__bouton svg { width: 1.1em; height: 1.1em; padding: .15em; border-radius: .3em; background: #161616; fill: none; stroke: #FDF6EC; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; box-sizing: content-box; }

        /* 2. Le chemin d'un paiement : des billets blancs à gauche, Tchin au milieu, le succès à droite */
        .vt .int-chemin { position: relative; width: 100%; max-width: 23em; aspect-ratio: 400 / 280; font-size: min(1rem, 4.4cqi); }
        .vt .int-chemin > svg { position: absolute; inset: 0; width: 100%; height: 100%; }
        .vt .int-chemin path { fill: none; stroke: rgba(255, 248, 239, .3); stroke-width: 1.4; stroke-linecap: round; }
        .vt .int-chemin__ligne { position: absolute; left: 0; top: var(--y); display: flex; align-items: center; justify-content: space-between; gap: .4em; width: 37.5%; height: 20%; padding: 0 .45em 0 .7em; border-radius: .75em; background: var(--blanc-pur); color: #161616; translate: 0 -50%; box-sizing: border-box; }
        .vt .int-chemin__ligne > span { min-width: 0; }
        .vt .int-chemin__ligne b { display: block; font: 400 .9375em/1.1 var(--titre); white-space: nowrap; }
        .vt .int-chemin__ligne small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font: 400 .625em/1.3 var(--petit); color: rgba(22, 22, 22, .5); }
        .vt .int-chemin__ligne img { flex: none; width: 1.6em; height: 1.6em; border-radius: 50%; object-fit: cover; }
        .vt .int-chemin__tchin { position: absolute; left: 62.5%; top: 50%; display: grid; place-items: center; width: 22%; aspect-ratio: 1; border: var(--trait) solid rgba(255, 248, 239, .18); border-radius: 50%; background: var(--nuit); translate: -50% -50%; }
        .vt .int-chemin__tchin > span { display: grid; place-items: center; width: 74%; aspect-ratio: 1; border-radius: 50%; background: var(--orange); }
        .vt .int-chemin__tchin img { width: 56%; height: 56%; }
        .vt .int-chemin__succes { position: absolute; right: 0; top: 50%; display: inline-flex; align-items: center; gap: .35em; padding: .5em .7em .5em .5em; border-radius: 999em; background: #2BB673; color: #FFFFFF; font: 400 .875em/1 var(--petit); translate: 0 -50%; }
        .vt .int-chemin__succes svg { width: 1.15em; height: 1.15em; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

        /* 3. Le haut du tableau de bord, sur le crème de l'accueil : les mesures de l'accueil (en em = ses rem),
           le crème creuse les cols de la barre, l'encre ceux des boutons */
        .vt .int-tdb { position: relative; width: 100%; max-width: 22em; padding-bottom: 1.6em; font-size: min(1rem, 4.4cqi); color: #FDF6EC; text-align: left; }
        .vt .int-tdb__ecran { padding: .75em; border-radius: 1.5em; background: #FDF6EC; }
        .vt .int-tdb__barre { position: relative; display: flex; align-items: center; gap: .4848em; height: 2.75em; overflow: hidden; }
        .vt .int-tdb__col { position: absolute; top: 50%; width: 3.1515em; height: 1.8182em; background: #161616; translate: -50% -50%; }
        .vt .int-tdb__col::before, .vt .int-tdb__col::after { content: ""; position: absolute; left: 50%; width: 1.7245em; height: 1.7245em; border-radius: 50%; background: #FDF6EC; translate: -50% -50%; }
        .vt .int-tdb__col::before { top: calc(50% - 1.5289em); }
        .vt .int-tdb__col::after { top: calc(50% + 1.5289em); }
        .vt .int-tdb__col--gauche { left: 2.9091em; }
        .vt .int-tdb__col--droite { left: calc(100% - 2.9091em); }
        .vt .int-tdb__rond { position: relative; z-index: 2; display: grid; flex: none; place-items: center; width: 2.75em; height: 2.75em; border-radius: 50%; background: #161616; }
        .vt .int-tdb__symbole { font: 400 1.125em/1 var(--titre); }
        .vt .int-tdb__rond svg { width: 1.25em; height: 1.25em; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
        .vt .int-tdb__onglets { position: relative; z-index: 2; display: flex; flex: 1; min-width: 0; height: 2.75em; gap: .1818em; padding: .2424em; border-radius: 999em; background: #161616; }
        .vt .int-tdb__onglet { display: flex; flex: 1 1 0; min-width: 0; align-items: center; justify-content: center; gap: .3636em; padding: 0 .3636em; overflow: hidden; border-radius: 999em; }
        .vt .int-tdb__onglet--actif { flex-grow: 3; background: #FDF6EC; color: #161616; }
        .vt .int-tdb__onglet img { flex: none; width: 1.5273em; height: 1.0909em; border-radius: .1818em; object-fit: cover; }
        .vt .int-tdb__onglet span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font: 400 .7879em/1 var(--petit); }
        .vt .int-tdb__ico { display: inline-block; flex: none; width: 1.2121em; height: 1.2121em; }
        .vt .int-tdb__carte { margin-top: .5em; padding: 1.25em; border-radius: 2em; background: #161616; }
        .vt .int-tdb__haut { display: flex; align-items: center; justify-content: space-between; gap: .75em; height: 2em; }
        .vt .int-tdb__pays { display: flex; align-items: center; gap: .375em; min-width: 0; color: rgba(253, 246, 236, .55); }
        .vt .int-tdb__pays img { flex: none; width: 1.25em; height: .875em; border-radius: .125em; object-fit: cover; }
        .vt .int-tdb__pays span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font: 400 .7273em/1 var(--petit); }
        .vt .int-tdb__petit { display: grid; flex: none; place-items: center; width: 2em; height: 2em; border-radius: 50%; background: rgba(255, 255, 255, .1); box-shadow: inset 0 0 0 .0625em rgba(255, 255, 255, .15); }
        .vt .int-tdb__petit .int-tdb__ico { width: 1.0909em; height: 1.0909em; }
        .vt .int-tdb__petit--grand { width: 2.75em; height: 2.75em; }
        .vt .int-tdb__petit--grand .int-tdb__ico { width: 1.3333em; height: 1.3333em; }
        .vt .int-tdb__solde { display: flex; align-items: center; gap: .5em; margin: .75em 0 0; line-height: 1; }
        .vt .int-tdb__solde b { font: 400 2.25em/1 var(--titre); letter-spacing: -.02em; white-space: nowrap; }
        .vt .int-tdb__solde em { font: 400 1em/1 var(--titre); font-style: normal; color: #F2A949; }
        .vt .int-tdb__solde svg { flex: none; width: 1.25em; height: 1.25em; margin-left: .25em; fill: none; stroke: rgba(253, 246, 236, .6); stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
        .vt .int-tdb__actions { display: flex; align-items: center; gap: .5em; margin-top: 1.75em; }
        .vt .int-tdb__boutons { position: relative; display: flex; flex: 1; min-width: 0; align-items: center; gap: .4848em; height: 2.75em; overflow: hidden; }
        .vt .int-tdb__boutons .int-tdb__col { background: #FDF6EC; }
        .vt .int-tdb__boutons .int-tdb__col::before, .vt .int-tdb__boutons .int-tdb__col::after { background: #161616; }
        .vt .int-tdb__col--a { left: calc(50% - 1.6174em); }
        .vt .int-tdb__col--b { left: calc(50% + 1.6174em); }
        .vt .int-tdb__bouton { position: relative; z-index: 2; display: flex; flex: 1; min-width: 0; align-items: center; justify-content: center; gap: .375em; height: 2.75em; border-radius: 999em; background: #FDF6EC; color: #161616; }
        .vt .int-tdb__bouton span { font: 400 .875em/1 var(--petit); }
        .vt .int-tdb__bouton .int-tdb__ico { width: 1em; height: 1em; }
        .vt .int-tdb__disque { position: relative; z-index: 2; display: grid; flex: none; place-items: center; width: 2.75em; height: 2.75em; border-radius: 50%; background: #FDF6EC; }
        .vt .int-tdb__disque > span { display: grid; place-items: center; width: 2.1818em; height: 2.1818em; border-radius: 50%; background: #E17A21; color: #FFFFFF; }
        .vt .int-tdb__disque .int-tdb__ico { width: 1.1515em; height: 1.1515em; }
        .vt .int-tdb__recu { position: absolute; right: -.5em; bottom: 0; display: flex; align-items: center; gap: .6em; padding: .55em 1em .55em .55em; border-radius: 1em; background: #2BB673; color: #FFFFFF; }
        .vt .int-tdb__recu > span:first-child { display: grid; place-items: center; width: 2.1em; height: 2.1em; border: var(--trait) solid rgba(255, 255, 255, .45); border-radius: 50%; }
        .vt .int-tdb__recu svg { width: 1.1em; height: 1.1em; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linejoin: round; }
        .vt .int-tdb__recu b { display: block; font: 400 1em/1.1 var(--titre); }
        .vt .int-tdb__recu small { display: block; font: 400 .6875em/1.3 var(--petit); opacity: .9; }

        @media (max-width: 62em) {
            .vt .int-cartes { grid-template-columns: minmax(0, 1fr); }
        }

        @media (max-width: 56.25em) {
            .vt .int-eventail { margin-top: 0; aspect-ratio: 600 / 560; }
            .vt .int-traits--grand { display: none; }
            .vt .int-traits--petit { display: block; }
            .vt .int-trait { stroke-width: 1.5; }
            .vt .int-bulle { left: clamp(1.6rem, var(--x), calc(100% - 1.6rem)); }
        }
    </style>
</x-layouts.vitrine>
