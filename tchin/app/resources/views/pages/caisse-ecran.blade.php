@php
    /*
     * L'écran client du paiement en caisse (20 oct. 2026) : tchin.tech/caisse, plein écran sur une tablette
     * ou un téléphone face au client. Styles propres (classes « ec-… », en rem) : la page ne dépend pas des
     * classes compilées du site. Logique : js/caisse-ecran.js (+ outils de caméra de js/tpe.js).
     */
    $cfg = [
        'depart'   => $depart,
        'associer' => route('caisse.ecran.associer'),
        'etat'     => route('caisse.ecran.etat'),
        'suivi'    => route('caisse.ecran.suivi'),
        'visage'   => route('caisse.ecran.visage'),
        'pin'      => route('caisse.ecran.pin'),
        'simuler'  => route('caisse.ecran.simuler'),
    ];
    $logo = asset('images/marque/tchin_logo_orange.svg');
    $v = fn ($f) => @filemtime(base_path('../public_html/js/'.$f)) ?: '1';
@endphp
<x-layouts.base title="Écran client">
    <x-slot:head>
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#171310">
        <style>
            .ec { position: fixed; inset: 0; display: flex; flex-direction: column; background: #171310; color: #FFF8EF; font-family: "Slabo 27px", Georgia, serif; overflow: hidden; user-select: none; }
            .ec * { box-sizing: border-box; }
            .ec-haut { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; position: relative; z-index: 3; }
            .ec-haut img { height: 1.75rem; width: auto; }
            .ec-marchand { display: flex; align-items: center; gap: .625rem; min-width: 0; font-size: .9375rem; color: #B5A08C; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .ec-marchand span { overflow: hidden; text-overflow: ellipsis; }
            .ec-point { flex: none; width: .5rem; height: .5rem; border-radius: 50%; background: #16A34A; }
            .ec-centre { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1rem; padding: 1.25rem; text-align: center; position: relative; }
            .ec-titre { margin: 0; font-size: 1.75rem; line-height: 1.15; font-weight: 400; }
            .ec-texte { margin: 0; font-size: 1rem; line-height: 1.5; color: #B5A08C; max-width: 26rem; }
            .ec-montant { font-size: 3.25rem; line-height: 1; color: #E67A1E; white-space: nowrap; }
            .ec-photo { width: 5rem; height: 5rem; border-radius: 50%; object-fit: cover; background: #221A14; }
            .ec-initiale { display: grid; place-items: center; width: 5rem; height: 5rem; border-radius: 50%; background: #E67A1E; color: #3A1C0A; font-size: 2rem; }
            .ec-points { display: flex; gap: .75rem; justify-content: center; }
            .ec-points i { width: .875rem; height: .875rem; border-radius: 50%; background: rgba(255, 248, 239, .2); }
            .ec-points i.plein { background: #FFF8EF; }
            .ec-erreur { min-height: 1.25rem; margin: 0; font-size: .875rem; color: #F87171; }
            .ec-clavier { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; width: 100%; max-width: 18rem; }
            .ec-clavier button { height: 3.5rem; border: 0; border-radius: 1rem; background: #221A14; color: #FFF8EF; font: 400 1.5rem/1 "Slabo 27px", Georgia, serif; cursor: pointer; }
            .ec-clavier button:active { transform: scale(.96); background: #3B2F26; }
            .ec-clavier button.vide { visibility: hidden; }
            .ec-clavier svg { width: 1.5rem; height: 1.5rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
            .ec-video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
            .ec-voile { position: absolute; inset: 0; display: grid; place-items: center; pointer-events: none; }
            .ec-ovale { width: 62%; max-width: 20rem; aspect-ratio: 3 / 4; border-radius: 50%; border: .25rem solid rgba(255, 255, 255, .7); box-shadow: 0 0 0 100vmax rgba(0, 0, 0, .5); transition: border-color .3s; }
            .ec-bandeau { position: absolute; left: 0; right: 0; top: 4.5rem; z-index: 2; display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: 0 1rem; }
            .ec-pastille { padding: .375rem 1rem; border-radius: 999rem; background: rgba(0, 0, 0, .55); font-size: .9375rem; white-space: nowrap; }
            .ec-bas { position: absolute; left: 0; right: 0; bottom: 0; z-index: 2; display: flex; justify-content: center; gap: 1rem; padding: 1.25rem; padding-bottom: max(1.25rem, env(safe-area-inset-bottom)); }
            .ec-rond { display: grid; place-items: center; width: 3.25rem; height: 3.25rem; border: 0; border-radius: 50%; background: rgba(255, 255, 255, .15); color: #fff; cursor: pointer; }
            .ec-rond svg { width: 1.5rem; height: 1.5rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
            .ec-roue { width: 3.5rem; height: 3.5rem; border-radius: 50%; border: .25rem solid rgba(255, 255, 255, .2); border-top-color: #E67A1E; animation: ec-tourne .9s linear infinite; }
            @keyframes ec-tourne { to { transform: rotate(360deg); } }
            .ec-bouton { min-width: 10rem; padding: .875rem 1.5rem; border: 0; border-radius: 999rem; font: 400 1rem/1 "Slabo 27px", Georgia, serif; white-space: nowrap; cursor: pointer; }
            .ec-bouton--orange { background: #E67A1E; color: #3A1C0A; }
            .ec-bouton--sombre { background: #221A14; color: #FFF8EF; }
            .ec-boutons { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; }
            .ec-coche { display: grid; place-items: center; width: 5.5rem; height: 5.5rem; border-radius: 50%; }
            .ec-coche svg { width: 2.75rem; height: 2.75rem; fill: none; stroke: #fff; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
            .ec-test { padding: .25rem .75rem; border-radius: 999rem; background: #E6A11E; color: #3A1C0A; font-size: .8125rem; }
            @media (min-width: 768px) {
                .ec-titre { font-size: 2.5rem; }
                .ec-montant { font-size: 4.5rem; }
                .ec-texte { font-size: 1.125rem; }
            }
        </style>
    </x-slot:head>

    <div class="ec" x-data="ecranCaisse(@js($cfg))" x-cloak>
        <div class="ec-haut">
            <img src="{{ $logo }}" alt="Tchin">
            <span class="ec-marchand" x-show="associe && ecran"><i class="ec-point"></i><span x-text="ecran ? ecran.marchand : ''"></span></span>
        </div>

        {{-- 1. Pas encore associé : le code donné par la page API du marchand --}}
        <div class="ec-centre" x-show="!associe">
            <h1 class="ec-titre">Écran client</h1>
            <p class="ec-texte">Tapez le code à 6 chiffres affiché dans Tchin, page API › Écrans clients.</p>
            <div class="ec-points"><template x-for="i in 6" :key="i"><i x-bind:class="{ plein: code.length >= i }"></i></template></div>
            <p class="ec-erreur" x-text="codeErreur"></p>
            <div class="ec-clavier">
                <template x-for="c in ['1','2','3','4','5','6','7','8','9','','0','effacer']" :key="c">
                    <button type="button" x-on:click="c && toucheCode(c)" x-bind:class="{ vide: !c }" x-bind:disabled="envoi">
                        <span x-show="c !== 'effacer'" x-text="c"></span>
                        <svg x-show="c === 'effacer'" viewBox="0 0 24 24"><path d="M9 6h11v12H9l-5-6z"/><path d="m12 10 4 4M16 10l-4 4"/></svg>
                    </button>
                </template>
            </div>
        </div>

        {{-- 2. Au repos : prêt à encaisser --}}
        <div class="ec-centre" x-show="associe && vue === 'repos'">
            <template x-if="ecran && ecran.photo"><img class="ec-photo" x-bind:src="ecran.photo" alt=""></template>
            <h1 class="ec-titre" x-text="ecran ? ecran.marchand : ''"></h1>
            <p class="ec-texte">Payez avec votre visage. Le montant s’affiche ici dès que la caisse l’envoie.</p>
        </div>

        {{-- 3. Un paiement : la caméra (ou, en test, la simulation) --}}
        <template x-if="associe && vue === 'attente' && p">
            <div class="ec-centre" style="padding: 0">
                <template x-if="!p.test">
                    <div style="position: absolute; inset: 0">
                        <video x-ref="video" class="ec-video" playsinline muted autoplay x-bind:style="{ transform: devant ? 'scaleX(-1)' : 'none' }"></video>
                        <div class="ec-voile"><div class="ec-ovale" x-ref="ovale" x-bind:style="{ borderColor: bon ? '#4ade80' : 'rgba(255, 255, 255, .7)' }"></div></div>
                        <div class="ec-bandeau">
                            <span class="ec-montant" x-text="fmt(p.montant) + ' F'"></span>
                            <span class="ec-pastille" x-text="p.motif && !bon ? p.motif : aide"></span>
                        </div>
                        <div class="ec-bas">
                            <button type="button" class="ec-rond" x-on:click="retourner()" aria-label="Retourner la caméra">
                                <svg viewBox="0 0 24 24"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><path d="M9.5 13.5a2.5 2.5 0 0 0 4.6 1.3M14.5 12.5a2.5 2.5 0 0 0-4.6-1.3M14.5 10v2.5H12M9.5 16v-2.5H12"/></svg>
                            </button>
                        </div>
                    </div>
                </template>
                <template x-if="p.test">
                    <div class="ec-centre">
                        <span class="ec-test">Paiement de test</span>
                        <span class="ec-montant" x-text="fmt(p.montant) + ' F'"></span>
                        <p class="ec-texte">Mode test : aucun visage, aucun argent. Choisissez l’issue.</p>
                        <div class="ec-boutons">
                            <button type="button" class="ec-bouton ec-bouton--orange" x-on:click="simuler(true)" x-bind:disabled="envoi">Simuler : payé</button>
                            <button type="button" class="ec-bouton ec-bouton--sombre" x-on:click="simuler(false)" x-bind:disabled="envoi">Simuler : refusé</button>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- 4. La reconnaissance --}}
        <div class="ec-centre" x-show="associe && (vue === 'analyse' || vue === 'suite')">
            <span class="ec-roue"></span>
            <p class="ec-texte">Reconnaissance…</p>
        </div>

        {{-- 5. Reconnu : le Tchin PIN du client --}}
        <div class="ec-centre" x-show="associe && vue === 'pin' && p">
            <template x-if="p && p.client && p.client.photo"><img class="ec-photo" x-bind:src="p.client.photo" alt=""></template>
            <template x-if="p && p.client && !p.client.photo"><span class="ec-initiale" x-text="p.client.initiale"></span></template>
            <h1 class="ec-titre" x-text="(p && p.client ? p.client.nom : '') + ', votre Tchin PIN'"></h1>
            <p class="ec-texte" x-text="p ? 'Pour payer ' + fmt(p.montant) + ' F' : ''"></p>
            <div class="ec-points"><template x-for="i in 6" :key="i"><i x-bind:class="{ plein: pin.length >= i }"></i></template></div>
            <p class="ec-erreur" x-text="pinErreur"></p>
            <div class="ec-clavier">
                <template x-for="c in ['1','2','3','4','5','6','7','8','9','','0','effacer']" :key="c">
                    <button type="button" x-on:click="c && touchePin(c)" x-bind:class="{ vide: !c }" x-bind:disabled="envoi">
                        <span x-show="c !== 'effacer'" x-text="c"></span>
                        <svg x-show="c === 'effacer'" viewBox="0 0 24 24"><path d="M9 6h11v12H9l-5-6z"/><path d="m12 10 4 4M16 10l-4 4"/></svg>
                    </button>
                </template>
            </div>
        </div>

        {{-- 6. L'issue --}}
        <div class="ec-centre" x-show="vue === 'fin' && fin">
            <span class="ec-coche" x-bind:style="{ background: fin && fin.statut === 'paye' ? '#16A34A' : '#DC2626' }">
                <svg viewBox="0 0 24 24" x-show="fin && fin.statut === 'paye'"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                <svg viewBox="0 0 24 24" x-show="fin && fin.statut !== 'paye'"><path d="M7 7l10 10M17 7 7 17"/></svg>
            </span>
            <h1 class="ec-titre" x-text="fin && fin.statut === 'paye' ? 'Merci, c’est payé' : 'Paiement non fait'"></h1>
            <p class="ec-montant" x-show="fin && fin.statut === 'paye'" x-text="fin ? fmt(fin.montant) + ' F' : ''"></p>
            <p class="ec-texte" x-show="fin && fin.statut !== 'paye'" x-text="fin ? (fin.motif || '') : ''"></p>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('js/tpe.js') }}?v={{ $v('tpe.js') }}"></script>
        <script src="{{ asset('js/caisse-ecran.js') }}?v={{ $v('caisse-ecran.js') }}"></script>
    @endpush
</x-layouts.base>
