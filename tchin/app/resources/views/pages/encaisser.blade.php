@php
    /*
     * La page « Encaisser » (28 oct. 2026), dictée section par section. Gabarit vitrine.
     * 1. La tête : l'Afrique en points (images/encaisser/afrique.svg, faite par travail/encaisser/afrique.py), nos trois pays
     *    en orange ; en haut un arc ouvert avec les moyens Mobile Money, en bas un arc ouvert avec les cryptos, les logos
     *    posés sur un trait clair, presque invisible (28 oct. : ni étiquettes, ni flèches, ni points sur les pays).
     * 2. Sur le fond clair, les cartes qui s'empilent au défilement (comme l'accueil) : la sécurité des encaissements, puis
     *    les moyens de paiement. Les moyens viennent de App\Support\Couverture (ce qui est vraiment ouvert).
     * 3. Comme la dernière section de la page Agent IA : le carrousel horizontal (moyen gardé, réduction de 0,25 %, outils, votre app).
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    use App\Support\Couverture;
    use App\Support\Pays;

    $donnees = Couverture::donnees();
    $pays = Pays::actifs();
    $famille = fn (string $code, string $cle) => collect(collect($donnees[$code]['familles'] ?? [])->firstWhere('cle', $cle)['moyens'] ?? []);
    // Chaque Mobile Money une seule fois (Moov est dans les trois pays) ; les cryptos sont les mêmes partout
    $mm = $pays->flatMap(fn ($p) => $famille($p['code'], 'mobile_money'))->unique('nom')->values();
    $cryptos = $famille(Couverture::MONDE, 'crypto')->values();
    $liste = fn ($c) => $c->pluck('nom')->join(', ', ' et ');

    // Les logos sur les arcs : [x %, y %] sur un cercle de rayon 40 % autour du centre ; en haut de 214° à 326°, en bas de 34° à 146°
    $arc = function (int $n, float $de, float $a) {
        return collect(range(0, $n - 1))->map(function ($i) use ($n, $de, $a) {
            $t = deg2rad($n > 1 ? $de + ($a - $de) * $i / ($n - 1) : ($de + $a) / 2);

            return [round(50 + 40 * cos($t), 2), round(50 + 40 * sin($t), 2)];
        })->all();
    };
    $haut = $arc($mm->count(), 214, 326);
    $bas = $arc($cryptos->count(), 34, 146);
    $point = fn (float $deg) => round(50 + 40 * cos(deg2rad($deg)), 2).' '.round(50 + 40 * sin(deg2rad($deg)), 2);

    $drapeau = fn (string $code) => '/images/country/'.($pays->firstWhere('code', $code)['flag'] ?? strtolower($code).'.png');
    $f = fn ($n) => number_format((float) $n, 0, ',', "\u{202F}")."\u{00A0}F";
    $ok = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $cadenas = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="1.9"/></svg>';
@endphp

<x-layouts.vitrine title="Encaisser en Mobile Money et en crypto"
    description="Encaissez {{ Pays::phrase('a') }} avec {{ $liste($mm) }}, et de partout en {{ $liste($cryptos) }}. Des paiements vérifiés et scellés, sur un seul compte.">

    {{-- ===== La tête : le texte à gauche ; à droite l'Afrique, nos trois pays, le Mobile Money en haut et la crypto en bas ===== --}}
    <section class="panneau panneau--nuit panneau--motif en-tete" aria-labelledby="titre-encaisser">
        <div class="en-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Encaisser · Mobile Money et crypto</p>
            <h1 id="titre-encaisser" class="entree" style="--i: 1">Encaissez partout,<br><em>de toutes les façons.</em></h1>
            <p class="en-tete__chapeau entree" style="--i: 2">{{ ucfirst(Pays::phrase('a')) }}, vos clients paient avec {{ $liste($mm) }}. De partout ailleurs, en {{ $liste($cryptos) }}. Tout arrive sur le même compte.</p>
            <p class="actions en-tete__actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('tarifs') }}">Voir les tarifs</a>
            </p>
        </div>

        <div class="en-carte" role="img" aria-label="L’Afrique, avec le Togo, le Bénin et le Burkina Faso en orange ; en haut les moyens Mobile Money, en bas les cryptos.">
            <img class="en-carte__afrique" src="/images/encaisser/afrique.svg?v=1" alt="" width="1000" height="1000">
            <svg class="en-carte__traits" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="en-arc" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#FFF8EF" stop-opacity="0"/><stop offset=".25" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset=".75" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset="1" stop-color="#FFF8EF" stop-opacity="0"/></linearGradient>
                </defs>
                <path d="M{{ $point(200) }} A40 40 0 0 1 {{ $point(340) }}" fill="none" stroke="url(#en-arc)" stroke-width=".25"/>
                <path d="M{{ $point(20) }} A40 40 0 0 1 {{ $point(160) }}" fill="none" stroke="url(#en-arc)" stroke-width=".25"/>
            </svg>
            @foreach ($mm as $k => $m)
                <span class="en-carte__logo" style="--x: {{ $haut[$k][0] }}%; --y: {{ $haut[$k][1] }}%" title="{{ $m['nom'] }}"><img src="{{ $m['img'] }}" alt="{{ $m['nom'] }}" width="96" height="96"></span>
            @endforeach
            @foreach ($cryptos as $k => $m)
                <span class="en-carte__logo en-carte__logo--crypto" style="--x: {{ $bas[$k][0] }}%; --y: {{ $bas[$k][1] }}%" title="{{ $m['nom'] }}"><img src="{{ $m['img'] }}" alt="{{ $m['nom'] }}" width="96" height="96"></span>
            @endforeach
        </div>
    </section>

    {{-- ===== Section 2 : le cadre de l'accueil (le titre reste à gauche, les cartes s'empilent à droite) ; dans chaque carte, d'après
         ses croquis, « 01 » et le titre en haut, puis la description à gauche et l'illustration à droite. Rien ne bouge. ===== --}}
    @php
        // Le sceau « vérifié » : un rond à 16 festons
        $sceau = collect(range(0, 31))->map(function ($i) {
            $r = $i % 2 ? 36 : 40;
            $t = deg2rad($i * 360 / 32 - 90);

            return round(50 + $r * cos($t), 2).','.round(50 + $r * sin($t), 2);
        })->join(' ');
    @endphp
    <section class="section" aria-labelledby="titre-confiance">
        <div class="pile">
            <div class="pile__gauche">
                <p class="etiquette">Encaisser avec Tchin</p>
                <h2 id="titre-confiance" class="titre-section">Encaissez en toute confiance.</h2>
                <p class="pile__texte">Chaque paiement est protégé, du code secret du client jusqu’à votre solde. Et vos clients paient avec ce qu’ils ont déjà.</p>
                <a class="lien-fleche" href="{{ route('tarifs') }}">Nos tarifs <span aria-hidden="true">→</span></a>
            </div>
            <div class="pile__cartes">

                {{-- 01. La sécurité : le bouclier et son sceau « vérifié », seuls --}}
                <article class="en-cp" style="--n: 0">
                    <div class="en-cp__tete"><span>01</span><h3>Des encaissements très bien protégés.</h3></div>
                    <div class="en-cp__corps">
                        <p>Le client valide avec son propre code secret, sur son téléphone. Chaque paiement est revérifié avant d’être crédité, puis scellé et contrôlé toutes les dix minutes. Vos webhooks sont signés.</p>
                        <div class="en-ill en-ill--bouclier" aria-hidden="true">
                            <svg class="en-bouclier-grand" viewBox="0 0 200 232">
                                <defs><linearGradient id="en-bouclier-fond" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#F0913E"/><stop offset="1" stop-color="#C9620F"/></linearGradient></defs>
                                <path d="M100 6 186 38v70c0 60-37 101-86 120C51 209 14 168 14 108V38z" fill="url(#en-bouclier-fond)"/>
                                <path d="M100 22 172 49v59c0 51-31 86-72 103-41-17-72-52-72-103V49z" fill="none" stroke="#FFF8EF" stroke-opacity=".35" stroke-width="2"/>
                                <g transform="translate(50 58)">
                                    <polygon points="{{ $sceau }}" fill="#FFFFFF" stroke="#FFFFFF" stroke-width="5" stroke-linejoin="round"/>
                                    <path d="m33 51 11 11 23-24" fill="none" stroke="#C9620F" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
                                </g>
                            </svg>
                        </div>
                    </div>
                </article>

                {{-- 02. Les moyens : un sol quadrillé en perspective, les logos ronds et sans fond posés debout dessus, comme des pièces
                     (une rangée Mobile Money, une rangée crypto) --}}
                <article class="en-cp en-cp--nuit" style="--n: 1">
                    <div class="en-cp__tete"><span>02</span><h3>Tous les moyens de vos clients.</h3></div>
                    <div class="en-cp__corps">
                        <p>Le Mobile Money {{ Pays::phrase('de') }}, la crypto de partout, et le compte Tchin. Vos clients paient avec ce qu’ils ont déjà, vous recevez tout au même endroit.</p>
                        <div class="en-ill en-ill--grille" aria-hidden="true">
                            <div class="en-sol">
                                @foreach ([$mm, $cryptos] as $r => $rang)
                                    @foreach ($rang->take(5) as $c => $m)
                                        <span class="en-pion" style="grid-column: {{ $c + 2 }}; grid-row: {{ $r * 2 + 2 }}"><i></i><img src="{{ $m['img'] }}" alt="" width="96" height="96"></span>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ===== Section 3 (28 oct. 2026, dictée) : comme la dernière section de la page Agent IA, un carrousel horizontal
         qui avance au défilement. Quatre cartes : le moyen gardé, la réduction de 0,25 %, les outils (Shopify…), votre app. ===== --}}
    @php
        $points = '<i class="lc-points lc-points--a"></i><i class="lc-points lc-points--b"></i>';
        // Les outils où l'on branche Tchin : [nom, image] ; l'image manquante est remplacée par l'initiale
        $outilsCommerce = [
            ['Shopify', '/images/integrations/shopify.jpg'], ['WooCommerce', '/images/integrations/woocommerce.svg'], ['WordPress', '/images/integrations/wordpress.jpg'],
            ['Odoo', '/images/integrations/odoo.svg'], ['Wix', '/images/integrations/wix.svg'], ['Zoho', '/images/integrations/zoho.svg'],
            ['Lovable', '/images/integrations/lovable.svg'], ['Replit', '/images/integrations/replit.svg'],
        ];
        $existe = fn (string $chemin) => is_file(base_path('../public_html'.$chemin));
        $cartesEnc = [
            ['Le moyen d’hier, gardé.', 'Votre client revient ? Son pays, son réseau et son numéro sont déjà remplis. Il n’a plus qu’à payer.'],
            ['−0,25 % pour aller jusqu’au bout.', 'Chaque jour, un moyen de paiement coûte 0,25 % de moins. Le client voit la réduction, et ne renonce pas au paiement.'],
            ['Sur l’outil que vous utilisez déjà.', 'Shopify, WooCommerce, WordPress, Odoo, Wix, Zoho, Lovable, Replit : branchez Tchin à votre boutique, sans tout refaire.'],
            ['Dans votre propre application.', 'Une API et des kits pour le web, Android, iOS, Flutter et React Native : la feuille de paiement Tchin s’ouvre dans votre app.'],
        ];
        $cartesEnc = array_map(fn ($c) => array_map(fn ($t) => str_replace([' ?', ' :'], ["\u{00A0}?", "\u{00A0}:"], $t), $c), $cartesEnc);
        $chevron = '<svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    @endphp
    <section class="lt-car" aria-label="Ce que Tchin fait pour vos encaissements" data-lt-car style="--n: {{ count($cartesEnc) }}">
        <div class="lt-car__cadre">
            <div class="lt-car__piste" data-piste>

                {{-- 1. Le moyen gardé : la vraie page de paiement, qui reprend le dernier moyen (capture recadrée) --}}
                <article class="lc-carte actif" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico"><img src="/images/marque/tchin_pile_orange.svg" alt="" width="40" height="40"></span>Boutique Ama · Payer</p>
                        <div class="lc-fen ec-capture"><img src="/images/encaisser/garde.webp" alt="" width="1086" height="785"></div>
                    </div></div>
                    <h3>{{ $cartesEnc[0][0] }}</h3>
                    <p>{{ $cartesEnc[0][1] }}</p>
                </article>

                {{-- 2. La réduction du jour : la vraie page, le total réduit de 0,25 % (capture recadrée) --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico"><img src="/images/marque/tchin_pile_orange.svg" alt="" width="40" height="40"></span>Boutique Ama · Payer</p>
                        <div class="lc-fen ec-capture ec-capture--sombre"><img src="/images/encaisser/reduction.webp" alt="" width="1014" height="615"></div>
                    </div></div>
                    <h3>{{ $cartesEnc[1][0] }}</h3>
                    <p>{{ $cartesEnc[1][1] }}</p>
                </article>

                {{-- 3. Les outils : Tchin au centre, relié à chaque outil --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui lc-ui--centre">
                        <p class="lc-tag"><span class="lc-tag__ico"><svg viewBox="0 0 24 24" fill="none" stroke="#3A1C0A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7V3M15 7V3M7 7h10v4a5 5 0 0 1-10 0z"/><path d="M12 16v5"/></svg></span>Boutiques en ligne</p>
                        <div class="lc-hub">
                            @php $places = [[50, 9], [77, 21], [88, 51], [77, 81], [50, 93], [23, 81], [12, 51], [23, 21]]; @endphp
                            <svg class="lc-hub__fils" viewBox="0 0 100 100" preserveAspectRatio="none">
                                @foreach ($places as [$x, $y])<path d="M50 51 L{{ $x }} {{ $y }}" pathLength="100"/>@endforeach
                            </svg>
                            <span class="lc-hub__centre ec-hub-tchin"><img src="/images/marque/tchin_pile_orange.svg" alt="" width="96" height="96"></span>
                            @foreach ($outilsCommerce as $k => [$nom, $img])
                                <span class="lc-hub__outil ec-rond" style="left: {{ $places[$k][0] }}%; top: {{ $places[$k][1] }}%; --k: {{ $k }}">
                                    @if ($existe($img))<img class="ec-outil" src="{{ $img }}" alt="{{ $nom }}" width="64" height="64">@else<em>{{ mb_substr($nom, 0, 1) }}</em>@endif
                                </span>
                            @endforeach
                        </div>
                    </div></div>
                    <h3>{{ $cartesEnc[2][0] }}</h3>
                    <p>{{ $cartesEnc[2][1] }}</p>
                </article>

                {{-- 4. Votre application : la vraie feuille Tchin ouverte dans l'app d'un marchand par le kit tchin-pay.js (capture recadrée) --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico"><svg viewBox="0 0 24 24" fill="none" stroke="#3A1C0A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 7 3 12l5 5M16 7l5 5-5 5M14 4l-4 16"/></svg></span>Votre application</p>
                        <div class="lc-fen ec-capture"><img src="/images/encaisser/app.webp?v=3" alt="" width="1170" height="1075"></div>
                        <div class="lc-flotte lc-flotte--sombre ec-appel" style="right: -9%; top: 1em"><code>TchinPay.open({ token })</code></div>
                    </div></div>
                    <h3>{{ $cartesEnc[3][0] }}</h3>
                    <p>{{ $cartesEnc[3][1] }}</p>
                </article>
            </div>

            <div class="lt-car__nav">
                <button type="button" class="lt-car__fleche" data-car-avant aria-label="Carte précédente"><svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                <span class="lt-car__barre" aria-hidden="true"><i data-car-barre></i></span>
                <button type="button" class="lt-car__fleche" data-car-apres aria-label="Carte suivante"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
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

        /* La carte : l'Afrique au centre, les deux arcs ouverts, les logos sur le trait, les étiquettes de nos pays */
        .vt .en-carte { position: relative; justify-self: center; width: min(100%, 40rem); aspect-ratio: 1; margin: clamp(1rem, 3vw, 2.5rem) 0; }
        .vt .en-carte__afrique, .vt .en-carte__traits { position: absolute; inset: 0; width: 100%; max-width: none; height: 100%; }
        .vt .en-carte__traits { z-index: 1; overflow: visible; }
        .vt .en-carte__logo { position: absolute; left: var(--x); top: var(--y); z-index: 2; display: grid; place-items: center; width: 11%; aspect-ratio: 1; padding: 1.4%; border-radius: 50%; background: var(--blanc-pur); transform: translate(-50%, -50%); }
        .vt .en-carte__logo img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
        .vt .en-carte__logo--crypto { padding: 0; background: none; }




        /* Section 2 : le cadre de l'accueil (.pile, le titre à gauche, les cartes à droite) ; dans la carte, « 01 » et le titre,
           puis la description à gauche et l'illustration à droite */
        .vt .en-cp { position: sticky; top: calc(7.5rem + var(--n) * 1.25rem); padding: clamp(1.5rem, 2.8vw, 2.75rem); border: var(--trait) solid var(--filet); border-radius: var(--rayon); background: var(--blanc-pur); box-shadow: 0 -1rem 2.5rem -2rem rgba(58, 28, 10, .28); }
        .vt .en-cp--nuit { border-color: transparent; background: var(--nuit); color: var(--blanc); }
        .vt .en-cp__tete { display: flex; align-items: baseline; gap: 1.1rem; padding-bottom: 1.1rem; border-bottom: var(--trait) solid var(--filet); }
        .vt .en-cp--nuit .en-cp__tete { border-color: var(--bordure-sombre); }
        .vt .en-cp__tete span { font: 400 .8125rem/1 var(--petit); letter-spacing: .14em; color: var(--orange-profond); }
        .vt .en-cp--nuit .en-cp__tete span { color: var(--orange); }
        .vt .en-cp__tete h3 { margin: 0; font-size: clamp(1.5rem, 2.2vw, 2.25rem); line-height: 1.1; }
        .vt .en-cp__corps { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: center; gap: clamp(1.25rem, 2.5vw, 2.5rem); margin-top: clamp(1.1rem, 2vw, 1.75rem); }
        .vt .en-cp__corps > p { margin: 0; color: var(--taupe); font-size: clamp(1rem, 1.15vw, 1.1875rem); line-height: 1.55; }
        .vt .en-cp--nuit .en-cp__corps > p { color: var(--argile); }
        .vt .en-ill { position: relative; min-height: clamp(16rem, 22vw, 20rem); overflow: hidden; }

        /* 01. Le bouclier seul */
        .vt .en-bouclier-grand { position: absolute; left: 50%; top: 50%; width: auto; height: 76%; transform: translate(-50%, -50%); filter: drop-shadow(0 .9rem 1.2rem rgba(168, 74, 8, .28)); }

        /* 02. Le sol quadrillé en perspective et les logos posés debout, comme des pièces (leur ombre sur le sol) */
        .vt .en-ill--grille { perspective: 50rem; }
        .vt .en-ill--grille::after { content: ""; position: absolute; inset: 0; z-index: 2; pointer-events: none; background: radial-gradient(ellipse 64% 60% at 50% 56%, rgba(23, 19, 16, 0) 52%, var(--nuit) 100%); }
        .vt .en-sol { position: absolute; left: 50%; top: 54%; display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); grid-template-rows: repeat(5, minmax(0, 1fr)); width: 118%; aspect-ratio: 7 / 5; transform: translate(-50%, -50%) rotateX(48deg) rotateZ(-10deg); transform-style: preserve-3d; background-image: linear-gradient(to right, rgba(255, 248, 239, .22) .08rem, transparent .08rem), linear-gradient(to bottom, rgba(255, 248, 239, .22) .08rem, transparent .08rem); background-size: calc(100% / 7) calc(100% / 5); }
        .vt .en-pion { position: relative; transform-style: preserve-3d; }
        .vt .en-pion i { position: absolute; left: 50%; top: 50%; width: 72%; aspect-ratio: 1; border-radius: 50%; background: radial-gradient(closest-side, rgba(0, 0, 0, .6), rgba(0, 0, 0, 0)); transform: translate(-50%, -50%); }
        .vt .en-pion img { position: absolute; left: 50%; bottom: 50%; width: 66%; height: auto; aspect-ratio: 1; border-radius: 50%; object-fit: cover; transform-origin: 50% 100%; transform: translateX(-50%) rotateZ(10deg) rotateX(-48deg); }

        @media (max-width: 900px) {
            .vt .en-tete { grid-template-columns: minmax(0, 1fr); }
            .vt .en-tete__texte { padding-bottom: 0; }
            .vt .en-cp__corps { grid-template-columns: minmax(0, 1fr); }
            .vt .en-ill { min-height: 16rem; }
            .vt .en-cp { top: calc(5rem + var(--n) * .75rem); }
        }
        /* Le carrousel : la section est haute, le cadre reste collé à l'écran ; la ligne de cartes avance vers la gauche */
        .vt .lt-car { --pas: .5; position: relative; height: calc((var(--n) - 1) * var(--pas) * 100vh + 170vh); }
        .vt .lt-car__cadre { position: sticky; top: 0; display: flex; flex-direction: column; justify-content: center; height: 100vh; height: 100svh; overflow: hidden; }
        .vt .lt-car__piste { display: flex; gap: 2.4vw; width: max-content; will-change: transform; }
        .vt .lc-carte { flex: none; width: min(31vw, 30rem); text-align: center; opacity: .3; transition: opacity .45s var(--mouvement); }
        .vt .lc-carte.actif { opacity: 1; }
        .vt .lc-carte h3 { margin: .4rem 0 0; font: 400 clamp(1.4rem, 1.9vw, 2rem)/1.15 var(--titre); color: var(--cacao); }
        .vt .lc-carte > p { max-width: 34ch; margin: .7rem auto 0; color: var(--taupe); font-size: clamp(.95rem, 1.1vw, 1.125rem); line-height: 1.5; }

        /* L'illustration : le fond de la tête (nuit + motif), un repère en haut à gauche, une fenêtre au design de la page Letou */
        /* Le bas de l'illustration se brouille puis se fond dans la page (masque + flou), sans bord net */
        .vt .lc-scene { position: relative; aspect-ratio: 4 / 3.45; overflow: hidden; border-radius: 1.5rem 1.5rem 0 0; background: var(--nuit); container-type: inline-size; isolation: isolate; -webkit-mask-image: linear-gradient(to bottom, #000 48%, rgba(0, 0, 0, .55) 74%, transparent 100%); mask-image: linear-gradient(to bottom, #000 48%, rgba(0, 0, 0, .55) 74%, transparent 100%); }
        .vt .lc-scene::before { content: ""; position: absolute; inset: 0; background: url("/images/marque/tchin_motif_trait_blanc.svg") 0 0 / 35rem; opacity: .03; }
        .vt .lc-scene::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; z-index: 3; height: 55%; -webkit-backdrop-filter: blur(.45rem); backdrop-filter: blur(.45rem); -webkit-mask-image: linear-gradient(to bottom, transparent, #000 75%); mask-image: linear-gradient(to bottom, transparent, #000 75%); }
        .vt .lc-ui { position: absolute; inset: 8% 11% 0; z-index: 2; display: flex; flex-direction: column; gap: .75em; font: 400 3.35cqw/1.4 var(--petit); text-align: left; }
        .vt .lc-ui :where(p) { margin: 0; }
        .vt .lc-tag { display: inline-flex; align-self: flex-start; align-items: center; gap: .55em; color: var(--blanc); }
        .vt .lc-tag__ico { display: grid; place-items: center; flex: none; width: 1.9em; height: 1.9em; overflow: hidden; border-radius: .55em; background: #FFFFFF; color: var(--cacao); }
        .vt .lc-tag__ico svg { width: 1.15em; height: 1.15em; }
        .vt .lc-tag__ico--lettre { background: var(--orange); font-weight: 600; }
        .vt .lc-tag__ico--visage { background: var(--orange-pale); }
        .vt .lc-tag__ico--visage img { width: 100%; height: 100%; }
        .vt .lc-fen { padding: 1em 1.1em; border: .06em solid rgba(22, 22, 22, .1); border-radius: 1.2em; background: #FFFFFF; color: #161616; font-size: .95em; box-shadow: 0 1em 2.4em -1em rgba(0, 0, 0, .5); }

        /* Le verre : un cadre clair posé sur le fond, des grilles de points, puis les fenêtres et les cartes qui flottent */
        .vt .lc-ui { inset: 9% 12% 0; padding: 1em 1em 0; border: .06em solid rgba(255, 248, 239, .14); border-bottom: 0; border-radius: 1.3em 1.3em 0 0; background: linear-gradient(to bottom, rgba(255, 248, 239, .08), rgba(255, 248, 239, .02) 70%); font-size: 3.2cqw; }
        .vt .lc-ui--centre { align-items: center; }
        .vt .lc-ui--centre .lc-tag { align-self: flex-start; }
        .vt .lc-points { position: absolute; z-index: 1; width: 17%; height: 20%; background: radial-gradient(circle, rgba(255, 248, 239, .38) 0 .055rem, transparent .075rem) 0 0 / .62rem .62rem; -webkit-mask-image: radial-gradient(closest-side, #000 40%, transparent); mask-image: radial-gradient(closest-side, #000 40%, transparent); }
        .vt .lc-points--a { top: 2%; left: 4%; }
        .vt .lc-points--b { top: 24%; right: 2%; }
        .vt .lc-scene::after { height: 42%; }

        /* Une fenêtre plus étroite laisse la place à la carte qui flotte à droite */
        .vt .lc-fen--etroite { width: 76%; }

        /* Les cartes qui flottent : elles arrivent quand la carte passe au milieu */
        .vt .lc-flotte { position: absolute; z-index: 4; display: flex; align-items: center; gap: .6em; padding: .6em .9em .6em .6em; border-radius: 1em; background: #FFFFFF; color: #161616; font-size: .84em; line-height: 1.3; white-space: nowrap; box-shadow: 0 1.2em 2.4em -.8em rgba(0, 0, 0, .6); }
        .vt .lc-flotte b { display: block; font-weight: 600; }
        .vt .lc-flotte small { display: block; font-size: .88em; color: rgba(22, 22, 22, .55); }
        .vt .lc-flotte > svg { width: 1.2em; height: 1.2em; }
        .vt .lc-flotte--orange { padding: .5em .9em; background: var(--orange); color: var(--cacao); font-weight: 600; }
        .vt .lc-flotte--sombre { background: #3B2F26; color: var(--blanc); box-shadow: 0 1.2em 2.4em -.8em rgba(0, 0, 0, .7); }
        .vt .lc-flotte--sombre small { color: rgba(255, 248, 239, .6); }
        .js .vt .lc-flotte { opacity: 0; translate: 0 .9em; transition: opacity .45s var(--mouvement), translate .6s var(--mouvement); }
        .js .vt .lc-carte.actif .lc-flotte { opacity: 1; translate: 0 0; transition-delay: var(--d, .5s); }

        /* Les outils : Letou au centre, un fil vers chaque outil */
        .vt .lc-hub { position: relative; width: 100%; height: 14em; margin-top: .4em; }
        .vt .lc-hub__fils { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
        .vt .lc-hub__fils path { fill: none; stroke: rgba(255, 248, 239, .3); stroke-width: .5; stroke-dasharray: 2 2.4; }
        .vt .lc-carte.actif .lc-hub__fils path { stroke: rgba(230, 122, 30, .8); animation: lc-fil 1.2s linear infinite; }
        @keyframes lc-fil { to { stroke-dashoffset: -8.8; } }
        .vt .lc-hub__centre { position: absolute; left: 50%; top: 51%; z-index: 1; width: 4.6em; height: 4.6em; translate: -50% -50%; border-radius: 50%; box-shadow: 0 0 0 .5em rgba(230, 122, 30, .16); }
        .vt .lc-hub__centre img { width: 100%; height: 100%; border-radius: 50%; }
        .vt .lc-hub__outil { position: absolute; z-index: 1; display: flex; flex-direction: column; align-items: center; gap: .25em; width: 4.4em; padding: .55em .3em .45em; translate: -50% -50%; border-radius: .9em; background: #FFFFFF; box-shadow: 0 .8em 1.6em -.8em rgba(0, 0, 0, .6); }
        .vt .lc-hub__outil small { font-size: .62em; color: rgba(22, 22, 22, .65); white-space: nowrap; }
        .vt .lc-hub__outil em { display: grid; place-items: center; height: 1.5em; padding: 0 .35em; border-radius: .35em; background: #161616; color: #FDF6EC; font-size: .7em; font-style: normal; font-weight: 700; }
        .vt .lc-hub__outil i { position: absolute; top: .4em; right: .4em; width: .45em; height: .45em; border-radius: 50%; background: #2BB673; transform: scale(0); transition: transform .35s var(--mouvement); transition-delay: calc(.3s + var(--k) * .12s); }
        .vt .lc-carte.actif .lc-hub__outil i { transform: scale(1); }

        /* Les flèches et la barre d'avancée */
        .vt .lt-car__nav { display: flex; align-items: center; justify-content: center; gap: .75rem; margin-top: clamp(1.5rem, 5svh, 3.25rem); }
        .vt .lt-car__fleche { display: grid; place-items: center; width: 3rem; height: 3rem; border: 0; border-radius: .75rem; background: var(--nuit); color: var(--blanc); cursor: pointer; transition: opacity .25s; }
        .vt .lt-car__fleche:disabled { opacity: .3; cursor: default; }
        .vt .lt-car__fleche svg { width: 1.3rem; height: 1.3rem; }
        .vt .lt-car__barre { position: relative; display: block; width: 10.5rem; height: 3rem; border: var(--trait) solid var(--filet); border-radius: .75rem; background: #FFFFFF; }
        .vt .lt-car__barre::before { content: ""; position: absolute; top: 50%; left: 1.5rem; right: 1.5rem; height: .3rem; margin-top: -.15rem; border-radius: 999rem; background: var(--filet); }
        .vt .lt-car__barre i { position: absolute; top: 50%; left: 1.5rem; width: calc((100% - 3rem) / var(--n)); height: .3rem; margin-top: -.15rem; border-radius: 999rem; background: var(--nuit); }

        @media (max-width: 900px) {
            .vt .lt-car__piste { gap: 4vw; }
            .vt .lc-carte { width: 80vw; }
            .vt .lt-car__barre { width: 8rem; }
        }

        .vt .lc-vert { display: grid; place-items: center; flex: none; width: 1.7em; height: 1.7em; border-radius: 50%; background: #E7F6EC; color: #1F7A45; }
        .vt .lc-vert svg { width: 70%; height: 70%; }

        /* Section 3 : de vraies captures de la page de paiement, recadrées ; rien ne bouge (28 oct. 2026) */
        .vt .ec-capture { padding: 0; overflow: hidden; border-radius: 1.1em; }
        .vt .ec-capture img { display: block; width: 100%; height: auto; }
        .vt .ec-capture--sombre { border: 0; background: var(--nuit); }
        .js .vt .lc-flotte { opacity: 1; translate: 0 0; transition: none; }
        .vt .lc-carte.actif .lc-hub__fils path { animation: none; }

        /* 3. Les outils : des logos ronds, sans nom */
        .vt .ec-hub-tchin { display: grid; place-items: center; background: #FFFFFF; }
        .vt .ec-hub-tchin img { width: 62%; height: 62%; border-radius: 0; }
        .vt .lc-hub__outil.ec-rond { display: grid; place-items: center; width: 3.6em; height: 3.6em; padding: 0; border-radius: 50%; }
        .vt .lc-hub__outil.ec-rond .ec-outil { width: 2em; height: 2em; border-radius: 50%; object-fit: contain; }
        .vt .lc-hub__outil.ec-rond em { display: grid; place-items: center; width: 2em; height: 2em; border-radius: 50%; background: #161616; color: #FDF6EC; font-size: .9em; font-style: normal; }

        /* 4. Votre application : la puce du kit */
        .vt .ec-appel code { font: 400 .92em/1 ui-monospace, "SF Mono", Menlo, Consolas, monospace; color: #F5A65B; }
    </style>
    <script>
        (function () {
            // Le carrousel : la ligne de cartes avance quand on fait défiler vers le bas (le cadre reste collé à l'écran).
            // Chaque carte se tient un moment au milieu, puis la suivante arrive ; les flèches font défiler jusqu'à la carte voisine.
            var car = document.querySelector('[data-lt-car]');
            if (!car) return;
            var piste = car.querySelector('[data-piste]'), cartes = car.querySelectorAll('[data-carte]'), barre = car.querySelector('[data-car-barre]');
            var avant = car.querySelector('[data-car-avant]'), apres = car.querySelector('[data-car-apres]');
            // DEBUT : la première carte se tient un moment avant que la ligne parte ; la dernière aussi, à la fin (hauteur + 70vh)
            var n = cartes.length, PAS = .5, DEBUT = .3, attente = false, actif = 0;
            var doux = function (t) { return t * t * (3 - 2 * t); };
            var lire = function () {
                attente = false;
                var e = -car.getBoundingClientRect().top / window.innerHeight;
                var r = Math.min(n - 1, Math.max(0, (e - DEBUT) / PAS)), i = Math.min(n - 2, Math.floor(r));
                var f = r >= n - 1 ? n - 1 : i + doux(Math.min(1, Math.max(0, (r - i - .2) / .6)));
                var largeur = piste.parentNode.clientWidth, l0 = cartes[0].offsetLeft, pas = cartes[1].offsetLeft - l0;
                var x = largeur / 2 - (l0 + cartes[0].offsetWidth / 2) - f * pas;
                piste.style.transform = 'translateX(' + (x / piste.offsetWidth * 100).toFixed(4) + '%)';
                barre.style.transform = 'translateX(' + (f * 100).toFixed(2) + '%)';
                var a = Math.round(f);
                if (a !== actif) { cartes[actif].classList.remove('actif'); cartes[a].classList.add('actif'); actif = a; }
                avant.disabled = a === 0;
                apres.disabled = a === n - 1;
            };
            var aller = function (a) {
                a = Math.max(0, Math.min(n - 1, a));
                window.scrollTo({ top: car.getBoundingClientRect().top + window.scrollY + (DEBUT + a * PAS) * window.innerHeight, behavior: 'smooth' });
            };
            avant.addEventListener('click', function () { aller(actif - 1); });
            apres.addEventListener('click', function () { aller(actif + 1); });
            window.addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(lire); } }, { passive: true });
            window.addEventListener('resize', lire);
            lire();
        })();
    </script>
</x-layouts.vitrine>
