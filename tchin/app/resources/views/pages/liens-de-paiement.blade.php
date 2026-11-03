@php
    /*
     * La page « Liens de paiement » (28 oct. 2026), faite sur le modèle de la page Encaisser. Gabarit vitrine.
     * 1. La tête : un Samsung immobile qui montre, dans Chrome, la vraie page de paiement d'un lien (capture) ; au-dessus,
     *    un arc ouvert, au trait presque invisible, avec les endroits où l'on partage le lien.
     * 30 oct. 2026 : à sa demande, la page ne garde que sa tête (les cartes et le carrousel sont retirés ; le formulaire de paiement
     * est un autre produit, avec sa propre page).
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    use App\Support\Pays;

    $reseaux = collect(config('tchin.socials', []))->keyBy('nom');
    // Où l'on partage le lien : [nom, couleur, tracé plein (24 × 24) ou null, tracé au trait ou null]
    $partages = [
        ['WhatsApp', '#25D366', $reseaux['WhatsApp']['path'] ?? null, null],
        ['Telegram', '#26A5E4', $reseaux['Telegram']['path'] ?? null, null],
        ['Facebook', '#1877F2', $reseaux['Facebook']['path'] ?? null, null],
        ['Instagram', '#E4405F', $reseaux['Instagram']['path'] ?? null, null],
        ['SMS', '#3A1C0A', null, 'M4 5h16v11H9l-5 4z M8 9.5h8 M8 12.5h5'],
        ['E-mail', '#A84A08', null, 'M3 6h18v12H3z M3.5 6.5 12 13l8.5-6.5'],
    ];
    $icone = function (array $p, string $taille = '55%') {
        [$nom, $couleur, $plein, $trait] = $p;

        return $plein
            ? '<svg viewBox="0 0 24 24" style="width: '.$taille.'; height: '.$taille.'" fill="#FFFFFF"><path d="'.$plein.'"/></svg>'
            : '<svg viewBox="0 0 24 24" style="width: '.$taille.'; height: '.$taille.'" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"><path d="'.$trait.'"/></svg>';
    };
    $arc = function (int $n, float $de, float $a) {
        return collect(range(0, $n - 1))->map(function ($i) use ($n, $de, $a) {
            $t = deg2rad($de + ($a - $de) * $i / max(1, $n - 1));

            return [round(50 + 40 * cos($t), 2), round(50 + 40 * sin($t), 2)];
        })->all();
    };
    $haut = $arc(count($partages), 212, 328);
    $point = fn (float $deg) => round(50 + 40 * cos(deg2rad($deg)), 2).' '.round(50 + 40 * sin(deg2rad($deg)), 2);
@endphp

<x-layouts.vitrine title="Liens de paiement"
    description="Un lien de paiement Tchin à partager sur WhatsApp, Telegram, Facebook, Instagram, par SMS ou par e-mail : vos clients paient en Mobile Money ou en crypto, même sans site.">

    {{-- ===== La tête : le texte à gauche ; à droite le Samsung avec la vraie page d'un lien, et l'arc des endroits où on le partage ===== --}}
    <section class="panneau panneau--nuit panneau--motif en-tete" aria-labelledby="titre-liens">
        <div class="en-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Liens de paiement</p>
            <h1 id="titre-liens" class="entree" style="--i: 1">Un lien,<br><em>et vous êtes payé.</em></h1>
            <p class="en-tete__chapeau entree" style="--i: 2">Créez un lien, partagez-le sur WhatsApp, Telegram, Facebook ou par SMS. Vos clients paient {{ Pays::phrase('a') }} en Mobile Money, ou en crypto de partout. Pas besoin de site.</p>
            <p class="actions en-tete__actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('links') }}">Mes liens <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('tarifs') }}">Voir les tarifs</a>
            </p>
        </div>

        <div class="lp-scene" role="img" aria-label="Un téléphone qui affiche la page de paiement d’un lien Tchin ; au-dessus, WhatsApp, Telegram, Facebook, Instagram, SMS et e-mail.">
            <svg class="en-carte__traits" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="lp-arc" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#FFF8EF" stop-opacity="0"/><stop offset=".25" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset=".75" stop-color="#FFF8EF" stop-opacity=".16"/><stop offset="1" stop-color="#FFF8EF" stop-opacity="0"/></linearGradient>
                </defs>
                <path d="M{{ $point(198) }} A40 40 0 0 1 {{ $point(342) }}" fill="none" stroke="url(#lp-arc)" stroke-width=".25"/>
            </svg>
            @foreach ($partages as $k => $p)
                <span class="lp-partage" style="--x: {{ $haut[$k][0] }}%; --y: {{ $haut[$k][1] }}%; background: {{ $p[1] }}" title="{{ $p[0] }}">{!! $icone($p) !!}</span>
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
                                <div class="lp-chrome__url"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>tchin.tech/pay/jll90uomlrqgsj</div>
                            </div>
                            <img class="lp-chrome__page" src="/images/liens/ecran.webp" alt="" width="600" height="1298">
                        </div>
                        <i class="sg__camera"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        /* La tête : le texte à gauche ; à droite le Samsung immobile (la tranche en couches) dans l'arc des partages */
        .vt .en-tete { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: clamp(2rem, 5vw, 5rem); align-items: center; }
        .vt .en-tete__texte { padding: clamp(2.5rem, 6vw, 6rem) 0 clamp(2rem, 4vw, 4rem); }
        .vt .en-tete h1 { font-size: clamp(2.6rem, 4.6vw, 5.75rem); line-height: 1.04; letter-spacing: -.01em; }
        .vt .en-tete h1 em { font-style: normal; color: var(--orange); }
        .vt .en-tete__chapeau { max-width: 46ch; margin-top: 1.75rem; color: var(--argile); font-size: clamp(1.0625rem, 1.4vw, 1.375rem); line-height: 1.5; }
        .vt .en-tete__actions { margin-top: 2rem; }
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

        @media (max-width: 900px) {
            .vt .en-tete { grid-template-columns: minmax(0, 1fr); }
            .vt .en-tete__texte { padding-bottom: 0; }
        }
    </style>
</x-layouts.vitrine>
