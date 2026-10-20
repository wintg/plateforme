{{-- Le TPE des comptes Business (20 oct. 2026), dans le tableau de bord : le bouton à côté du Cashback
     envoie « tpe-ouvrir » ; la feuille du montant s'ouvre, puis « Lancer » ouvre la caméra. Logique : js/tpe.js ;
     serveur : TpeController, App\Services\PaiementsVisage. --}}
@php
    $u = auth()->user();
    $paysTpe = in_array($u->country, \App\Services\EnvoisComptes::pays(), true) ? $u->country : (\App\Services\EnvoisComptes::pays()[0] ?? 'TG');
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $cfg = [
        'pays'   => $paysTpe,
        'min'    => \App\Services\PaiementsVisage::MINIMUM,
        'max'    => \App\Services\PaiementsVisage::MAXIMUM,
        'lancer' => route('tpe.lancer'),
        'etat'   => route('tpe.etat', ['paiement' => '__ID__']),
        'confirmer' => route('tpe.confirmer', ['paiement' => '__ID__']),
        'versEcran' => route('tpe.ecran'),
        'annuler'   => route('tpe.annuler', ['paiement' => '__ID__']),
        // Les écrans clients associés (paiement en caisse) : le montant peut y être envoyé.
        'ecrans'    => \App\Services\Caisse::ecrans($u)->filter(fn ($e) => $e->associe_le)->map(fn ($e) => ['uid' => $e->uid, 'nom' => $e->nom, 'enLigne' => (bool) ($e->vu_le && $e->vu_le->gt(now()->subSeconds(\App\Services\Caisse::VU)))])->values(),
    ];
    $icone = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><circle cx="9.5" cy="10" r=".6" fill="currentColor"/><circle cx="14.5" cy="10" r=".6" fill="currentColor"/><path d="M9.5 15c1.4 1.2 3.6 1.2 5 0"/></svg>';
@endphp
<script src="{{ asset('js/tpe.js') }}?v={{ @filemtime(base_path('../public_html/js/tpe.js')) ?: '1' }}"></script>
<div x-data="pageTpe(@js($cfg))" x-on:tpe-ouvrir.window="ouvrir()">
    {{-- ===== Le montant ===== --}}
    <div x-show="feuille === 'montant'" x-cloak class="fixed inset-0 z-[110]" x-on:keydown.escape.window="feuille = null">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" style="max-height: 70vh" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-brand-500 text-white">{!! $icone !!}</span>
                    <h2 class="min-w-0 truncate text-lg">Combien le client paie ?</h2>
                </div>
                <div class="mt-5 flex items-center gap-2 rounded-full bg-white px-5 py-3 ring-1"
                     x-bind:class="{ 'ring-red-400': !!erreur(), 'ring-ink/15': !erreur() }">
                    <input type="text" inputmode="numeric" x-model="montant" x-on:input="saisir()" x-on:keydown.enter="lancer()"
                           class="w-full min-w-0 bg-transparent text-2xl outline-none" placeholder="0" autocomplete="off">
                    <span class="shrink-0 text-base text-ink/50">F</span>
                </div>
                <div class="mt-2 flex gap-1.5">
                    <template x-for="v in [1000, 5000, 10000, 25000]" :key="v">
                        <button type="button" x-on:click="montant = fmt(v)" x-text="fmt(v)"
                                class="min-w-0 flex-1 whitespace-nowrap rounded-full bg-white px-2 py-1.5 text-[0.6667rem] ring-1 ring-ink/10 transition hover:ring-ink/30"></button>
                    </template>
                </div>
                {{-- Où le client paie (20 oct. 2026) : des tuiles égales, l'icône au-dessus du nom ; un point vert si l'écran est en ligne. --}}
                <template x-if="cfg.ecrans.length">
                    <div class="mt-4">
                        <p class="text-[0.6667rem] text-ink/55">Où le client paie ?</p>
                        <div class="mt-1.5 grid gap-1.5" x-bind:style="{ gridTemplateColumns: 'repeat(' + Math.min(4, cfg.ecrans.length + 1) + ', minmax(0, 1fr))' }">
                            <button type="button" x-on:click="cible = 'ici'"
                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': cible === 'ici', 'bg-white text-ink ring-ink/10': cible !== 'ici' }"
                                    class="flex min-w-0 flex-col items-center gap-1 rounded-2xl px-1.5 py-2.5 ring-1 transition">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><rect x="7" y="2.5" width="10" height="19" rx="2.2"/><path d="M11 18.5h2"/></svg>
                                <span class="w-full truncate text-center text-[0.6667rem]">Ici</span>
                            </button>
                            <template x-for="e in cfg.ecrans.slice(0, 3)" :key="e.uid">
                                <button type="button" x-on:click="cible = e.uid"
                                        x-bind:class="{ 'bg-ink text-brand-50 ring-ink': cible === e.uid, 'bg-white text-ink ring-ink/10': cible !== e.uid }"
                                        class="relative flex min-w-0 flex-col items-center gap-1 rounded-2xl px-1.5 py-2.5 ring-1 transition">
                                    <span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full" x-bind:class="{ 'bg-green-600': e.enLigne, 'bg-ink/20': !e.enLigne }"></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M9 20h6M12 16v4"/></svg>
                                    <span class="w-full truncate text-center text-[0.6667rem]" x-text="e.nom"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
                <p class="mt-2 h-4 text-xs" x-bind:class="{ 'text-red-600': !!erreur(), 'text-ink/45': !erreur() }"
                   x-text="erreur() || 'De {{ $fmt($cfg['min']) }} à {{ $fmt($cfg['max']) }} F'"></p>
                <button type="button" x-on:click="lancer()" x-bind:disabled="!nombre() || !!erreur()"
                        class="mt-5 flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink disabled:opacity-50">
                    <span x-text="nombre() && !erreur() ? 'Lancer · ' + fmt(nombre()) + ' F' : 'Lancer'"></span>
                </button>
                <button type="button" x-on:click="feuille = null" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- ===== Envoyé à un écran client : on suit le paiement (20 oct. 2026) ===== --}}
    <div x-show="suiviEcran" x-cloak class="fixed inset-0 z-[110]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm">
                <div class="flex items-center gap-3.5">
                    <template x-if="suiviEcran && suiviEcran.statut === 'paye' && suiviEcran.client && suiviEcran.client.photo"><img x-bind:src="suiviEcran.client.photo" alt="" class="h-12 w-12 shrink-0 rounded-full object-cover"></template>
                    <template x-if="!(suiviEcran && suiviEcran.statut === 'paye' && suiviEcran.client && suiviEcran.client.photo)">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full text-white" x-bind:class="{ 'bg-green-600': suiviEcran && suiviEcran.statut === 'paye', 'bg-red-600': suiviEcran && ['refuse', 'expire', 'annule'].includes(suiviEcran.statut), 'bg-brand-500': suiviEcran && !['paye', 'refuse', 'expire', 'annule'].includes(suiviEcran.statut) }">{!! $icone !!}</span>
                    </template>
                    <div class="min-w-0">
                        <h2 class="truncate text-lg" x-text="suiviTitre()"></h2>
                        <p class="truncate text-sm text-ink/55" x-text="suiviTexte()"></p>
                    </div>
                </div>
                <p x-show="suiviEcran && suiviEcran.motif" class="mt-3 text-sm leading-relaxed text-ink/65" x-text="suiviEcran ? suiviEcran.motif : ''"></p>
                <template x-if="suiviEcran && ['attente', 'pin', 'analyse', 'traitement', 'paiement'].includes(suiviEcran.statut)">
                    <button type="button" x-on:click="annulerEcran()" class="mt-5 w-full whitespace-nowrap rounded-full bg-white py-2.5 text-[0.7879rem] text-red-600 ring-1 ring-ink/10">Annuler le paiement</button>
                </template>
                <template x-if="suiviEcran && ['paye', 'refuse', 'expire', 'annule'].includes(suiviEcran.statut)">
                    <button type="button" x-on:click="finEcran(true)" class="mt-5 w-full whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Nouveau paiement</button>
                </template>
                <button type="button" x-on:click="finEcran(false)" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- ===== La caméra ===== --}}
    <div x-show="camera" x-cloak class="fixed inset-0 z-[130] text-white" style="background: #000">
        <video x-ref="video" playsinline muted autoplay class="absolute inset-0 h-full w-full object-cover"
               x-bind:style="{ transform: devant ? 'scaleX(-1)' : 'none' }"></video>

        {{-- L'ovale où placer le visage --}}
        <div class="pointer-events-none absolute inset-0 grid place-items-center">
            <div x-ref="ovale" class="aspect-[3/4] w-[62%] rounded-[50%] transition-colors duration-300"
                 style="max-width: 22rem; border: .25rem solid rgba(255, 255, 255, .7); box-shadow: 0 0 0 100vmax rgba(0, 0, 0, .45)"
                 x-bind:style="{ borderColor: (bon || phase === 'analyse') ? '#4ade80' : 'rgba(255, 255, 255, .7)' }"></div>
        </div>

        {{-- En haut : le montant et la consigne --}}
        <div class="absolute inset-x-0 top-0 flex flex-col items-center gap-2 p-4" style="padding-top: max(1rem, env(safe-area-inset-top))">
            <span class="whitespace-nowrap rounded-full bg-white px-4 py-1.5 text-lg text-ink" x-text="fmt(nombre()) + ' F'"></span>
            <span class="whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm" style="background: rgba(0, 0, 0, .55)" x-show="phase === 'cherche' || phase === 'analyse'" x-text="aide"></span>
        </div>

        {{-- En bas : annuler et retourner la caméra --}}
        <div x-show="phase === 'cherche' || phase === 'analyse'" class="absolute inset-x-0 bottom-0 flex items-center justify-center gap-4 p-5" style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom))">
            <button type="button" x-on:click="terminer(); feuille = 'montant'" class="whitespace-nowrap rounded-full bg-white/15 px-5 py-2.5 text-sm backdrop-blur transition">Annuler</button>
            <button type="button" x-on:click="retourner()" x-bind:disabled="phase !== 'cherche'" aria-label="Retourner la caméra"
                    class="grid h-12 w-12 place-items-center rounded-full bg-white/15 backdrop-blur transition disabled:opacity-40">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><path d="M9.5 13.5a2.5 2.5 0 0 0 4.6 1.3M14.5 12.5a2.5 2.5 0 0 0-4.6-1.3M14.5 10v2.5H12M9.5 16v-2.5H12"/></svg>
            </button>
        </div>

        {{-- Reconnaissance en cours --}}
        <div x-show="phase === 'analyse'" class="pointer-events-none absolute inset-0 grid place-items-center">
            <span class="h-14 w-14 animate-spin rounded-full" style="border: .25rem solid rgba(255, 255, 255, .25); border-top-color: #fff"></span>
        </div>

        {{-- Reconnu : le client tape SON Tchin PIN (20 oct. 2026) --}}
        <div x-show="phase === 'pin'" class="absolute inset-x-0 bottom-0 p-3" style="padding-bottom: max(.75rem, env(safe-area-inset-bottom))">
            <div class="mx-auto w-full max-w-sm rounded-4xl bg-brand-50 p-5 text-ink shadow-warm">
                <div class="flex items-center gap-3.5">
                    <template x-if="resultat && resultat.client && resultat.client.photo"><img x-bind:src="resultat.client.photo" alt="" class="h-12 w-12 shrink-0 rounded-full object-cover"></template>
                    <template x-if="!resultat || !resultat.client || !resultat.client.photo"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-brand-500 text-lg text-white" x-text="resultat && resultat.client ? resultat.client.initiale : '?'"></span></template>
                    <div class="min-w-0">
                        <h2 class="truncate text-lg" x-text="(resultat && resultat.client ? resultat.client.nom : 'Client') + ', votre Tchin PIN'"></h2>
                        <p class="truncate text-sm text-ink/55" x-text="'Pour payer ' + fmt(nombre()) + ' F'"></p>
                    </div>
                </div>
                <div class="mt-4 flex justify-center gap-2.5">
                    <template x-for="i in 6" :key="i">
                        <span class="h-3 w-3 rounded-full transition-colors" x-bind:class="{ 'bg-ink': pin.length >= i, 'bg-ink/15': pin.length < i }"></span>
                    </template>
                </div>
                <p class="mt-2 h-4 truncate text-center text-xs text-red-600" x-text="pinErreur"></p>
                <div class="mt-2 grid grid-cols-3 gap-1.5">
                    <template x-for="c in ['1','2','3','4','5','6','7','8','9','','0','effacer']" :key="c">
                        <button type="button" x-on:click="c && touche(c)" x-bind:disabled="!c || pinEnvoi"
                                x-bind:class="{ 'invisible': !c }"
                                class="grid h-12 place-items-center rounded-2xl bg-white text-xl ring-1 ring-ink/10 transition active:scale-95 disabled:opacity-60">
                            <span x-show="c !== 'effacer'" x-text="c"></span>
                            <svg x-show="c === 'effacer'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M9 6h11v12H9l-5-6z"/><path d="m12 10 4 4M16 10l-4 4"/></svg>
                        </button>
                    </template>
                </div>
                <button type="button" x-on:click="terminer()" x-bind:disabled="pinEnvoi" class="mt-3 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal disabled:opacity-50">Annuler</button>
            </div>
        </div>

        {{-- Le verdict --}}
        <div x-show="phase === 'paye' || phase === 'refuse'" class="absolute inset-x-0 bottom-0 p-3" style="padding-bottom: max(.75rem, env(safe-area-inset-bottom))">
            <div class="mx-auto w-full max-w-sm rounded-4xl bg-brand-50 p-6 text-ink shadow-warm">
                <template x-if="phase === 'paye' && resultat">
                    <div>
                        <div class="flex items-center gap-3.5">
                            <template x-if="resultat.client && resultat.client.photo"><img x-bind:src="resultat.client.photo" alt="" class="h-12 w-12 shrink-0 rounded-full object-cover"></template>
                            <template x-if="!resultat.client || !resultat.client.photo"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-green-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-6 w-6"><path d="M5 12.5l4.5 4.5L19 7.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span></template>
                            <div class="min-w-0">
                                <h2 class="truncate text-lg" x-text="window.tchinArgent(resultat.montant) + ' reçus'"></h2>
                                <p class="truncate text-sm text-ink/55" x-text="resultat.client ? 'Payé par ' + resultat.client.nom : 'Paiement réussi'"></p>
                            </div>
                        </div>
                        <button type="button" x-on:click="nouveau()" class="mt-5 w-full whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Nouveau paiement</button>
                        <button type="button" x-on:click="terminer()" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                    </div>
                </template>
                <template x-if="phase === 'refuse' && resultat">
                    <div>
                        <div class="flex items-center gap-3.5">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-red-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-6 w-6"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg></span>
                            <h2 class="min-w-0 truncate text-lg">Paiement non fait</h2>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-ink/65" x-text="resultat.motif || 'Relancez.'"></p>
                        <button type="button" x-on:click="reessayer()" class="mt-5 w-full whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Réessayer</button>
                        <button type="button" x-on:click="terminer()" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
