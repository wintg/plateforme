<x-layouts.public :footer="false" title="Envoi d'argent"
    description="Envoyez de l'argent d'un réseau mobile money à un autre, entre sept pays d'Afrique francophone. Sans compte, sans inscription.">

<div class="mx-auto w-full max-w-5xl px-4 py-6 sm:py-8" x-data="envoi()" x-cloak>

    <h1 class="mb-5 text-center text-2xl leading-tight sm:mb-7 sm:text-3xl">
        Envoyez de l’argent d’un réseau à l’autre
    </h1>

    @if ($errors->any())
        <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $e)<p class="m-0">{{ $e }}</p>@endforeach
        </div>
    @endif

    {{-- On ne pose le verrou que si le formulaire part vraiment : sinon un
         envoi refusé laisserait le bouton mort. --}}
    <form method="POST" action="{{ route('envoi.store') }}"
          x-data="{ envoi: false }"
          x-on:submit="if (! valide) { $event.preventDefault() } else { envoi = true }">
        @csrf
        <input type="hidden" name="from_country" x-bind:value="de.pays">
        <input type="hidden" name="from_method"  x-bind:value="de.moyen">
        <input type="hidden" name="from_phone"   x-bind:value="de.tel">
        <input type="hidden" name="to_country"   x-bind:value="vers.pays">
        <input type="hidden" name="to_method"    x-bind:value="vers.moyen">
        <input type="hidden" name="to_phone"     x-bind:value="vers.tel">
        <input type="hidden" name="montant"      x-bind:value="n">

        {{-- Deux volets côte à côte sur grand écran, empilés sur téléphone.
             Le bouton d'inversion sort du flux en lg: (position absolue), sinon
             il occuperait une cellule de la grille. --}}
        <div class="relative grid gap-0 lg:grid-cols-2 lg:gap-5">

            {{-- ===== CE QUI PART ===== --}}
            <div class="min-w-0 rounded-[1.75rem] border border-ink/10 bg-white p-4 shadow-warm sm:p-5">
                <p class="mb-2 text-[11px] uppercase tracking-[0.14em] text-ink/40">Vous envoyez</p>

                <div class="flex items-baseline gap-2">
                    <input type="text" inputmode="numeric" x-model="montant" placeholder="0"
                           class="w-full min-w-0 flex-1 border-0 bg-transparent p-0 text-3xl tracking-tight text-ink placeholder:text-ink/20 focus:outline-none focus:ring-0">
                    <span class="shrink-0 text-xs text-ink/40">FCFA</span>
                </div>

                <button type="button" x-on:click="ouvrir('de')"
                        class="mt-3 flex w-full items-center gap-2.5 rounded-xl border border-ink/10 bg-brand-50/60 px-3 py-2.5 text-left transition-colors hover:border-brand-300">
                    <template x-if="moyenDe">
                        <img x-bind:src="moyenDe.img" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover">
                    </template>
                    <template x-if="! moyenDe">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5 text-ink/30">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                        </span>
                    </template>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm" x-text="moyenDe ? moyenDe.name : 'Pays et réseau'"></span>
                        <span class="block truncate text-[11px] text-ink/45" x-text="paysDe ? paysDe.name : 'D’où part l’argent'"></span>
                    </span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-ink/30"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>

                <div class="mt-2 flex items-center gap-2 rounded-xl border border-ink/10 bg-white px-3 py-2.5">
                    <span class="shrink-0 text-sm text-ink/40" x-text="paysDe ? paysDe.dial : '+'"></span>
                    <input type="tel" inputmode="tel" x-model="de.tel" placeholder="Numéro de l’expéditeur"
                           class="w-full min-w-0 flex-1 border-0 bg-transparent p-0 text-sm placeholder:text-ink/30 focus:outline-none focus:ring-0">
                </div>
            </div>

            {{-- ===== INVERSION ===== --}}
            <div class="relative z-10 -my-3 flex min-w-0 justify-center lg:absolute lg:left-1/2 lg:top-1/2 lg:my-0 lg:-translate-x-1/2 lg:-translate-y-1/2">
                <button type="button" x-on:click="permuter()" aria-label="Inverser les deux réseaux"
                        class="grid h-10 w-10 place-items-center rounded-full border-4 border-brand-50 bg-ink text-brand-50 transition-colors hover:bg-brand-500">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 lg:-rotate-90"><path d="M7 4v13m0 0-3-3m3 3 3-3M17 20V7m0 0-3 3m3-3 3 3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>

            {{-- ===== CE QUI ARRIVE ===== --}}
            <div class="min-w-0 rounded-[1.75rem] border border-ink/10 bg-brand-50 p-4 sm:p-5">
                <p class="mb-2 text-[11px] uppercase tracking-[0.14em] text-ink/40">Le destinataire reçoit</p>

                <div class="flex items-baseline gap-2">
                    <span class="min-w-0 flex-1 truncate text-3xl tracking-tight"
                          x-bind:class="net > 0 ? 'text-brand-500' : 'text-ink/20'"
                          x-text="net > 0 ? fmt(net) : '0'"></span>
                    <span class="shrink-0 text-xs text-ink/40">FCFA</span>
                </div>

                <button type="button" x-on:click="ouvrir('vers')"
                        class="mt-3 flex w-full items-center gap-2.5 rounded-xl border border-ink/10 bg-white px-3 py-2.5 text-left transition-colors hover:border-brand-300">
                    <template x-if="moyenVers">
                        <img x-bind:src="moyenVers.img" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover">
                    </template>
                    <template x-if="! moyenVers">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5 text-ink/30">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                        </span>
                    </template>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm" x-text="moyenVers ? moyenVers.name : 'Pays et réseau'"></span>
                        <span class="block truncate text-[11px] text-ink/45" x-text="paysVers ? paysVers.name : 'Où arrive l’argent'"></span>
                    </span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-ink/30"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>

                <div class="mt-2 flex items-center gap-2 rounded-xl border border-ink/10 bg-white px-3 py-2.5">
                    <span class="shrink-0 text-sm text-ink/40" x-text="paysVers ? paysVers.dial : '+'"></span>
                    <input type="tel" inputmode="tel" x-model="vers.tel" placeholder="Numéro du destinataire"
                           class="w-full min-w-0 flex-1 border-0 bg-transparent p-0 text-sm placeholder:text-ink/30 focus:outline-none focus:ring-0">
                </div>
            </div>
        </div>

        {{-- Frais + accès aux limites. Le détail complet vit dans la feuille. --}}
        <div class="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-ink/10 bg-white px-4 py-3 text-sm">
            <span class="text-ink/50">Frais {{ rtrim(rtrim(number_format($frais * 100, 1, ',', ' '), '0'), ',') }} %</span>
            <span class="min-w-0 truncate" x-text="fmt(frais) + ' FCFA'"></span>
            <button type="button" x-on:click="sheet = 'info'" aria-label="Plafonds et conditions"
                    class="ml-auto grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink/5 text-ink/50 transition-colors hover:bg-ink hover:text-brand-50">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-3.5 w-3.5"><path d="M12 11v5M12 7.6v.2" stroke-linecap="round"/><circle cx="12" cy="12" r="9"/></svg>
            </button>
        </div>

        {{-- ===== BOUTON FLOTTANT ===== --}}
        {{-- Transition CSS et non x-transition : le moteur d'animation d'Alpine
             s'appuie sur requestAnimationFrame, qui ne tourne pas dans un onglet
             en arriere-plan. La transition resterait alors figee a mi-chemin. --}}
        {{-- z-30 et non z-50 : le menu mobile vit dans l'en-tête, qui est
             `sticky z-40` et forme donc son propre contexte d'empilement. Son
             z-[60] ne vaut qu'à l'intérieur ; vu d'ici, l'en-tête entier
             plafonne à 40. Au-dessus, cette barre traverserait le menu ouvert. --}}
        <div class="pointer-events-none fixed inset-x-0 bottom-0 z-30 bg-gradient-to-t from-brand-50 via-brand-50/90 to-transparent px-4 pb-5 pt-10">
            {{-- Un seul bouton à la fois : qui a saisi un montant veut envoyer,
                 pas retrouver un envoi passé. --}}
            <div x-bind:class="n > 0 ? 'translate-y-0 opacity-100' : 'invisible h-0 translate-y-4 opacity-0'"
                 class="transition-all duration-200">
                <button type="button" x-on:click="sheet = 'resume'" x-bind:disabled="! valide"
                        class="pointer-events-auto mx-auto block w-full max-w-sm rounded-full bg-ink px-6 py-4 text-brand-50 shadow-warm transition-colors enabled:hover:bg-brand-500 disabled:cursor-not-allowed disabled:opacity-40">
                    <span x-text="texteBouton"></span>
                </button>
            </div>

            <div x-bind:class="n === 0 ? 'translate-y-0 opacity-100' : 'invisible h-0 translate-y-4 opacity-0'"
                 class="transition-all duration-200">
                <button type="button" x-on:click="ouvrirSuivi()"
                        class="pointer-events-auto mx-auto flex w-full max-w-sm items-center justify-center gap-2 rounded-full border border-ink/15 bg-white px-6 py-3.5 text-sm shadow-soft transition-colors hover:border-brand-400">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-brand-500"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5" stroke-linecap="round"/></svg>
                    Suivre un envoi
                </button>
            </div>
        </div>

        {{-- ===== FEUILLE : RETROUVER UN ENVOI ===== --}}
        <div x-show="sheet === 'suivi'" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = ''"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = ''">
                <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>

                    <h2 class="text-lg">Où en est mon envoi ?</h2>
                    <p class="mt-1 text-sm leading-relaxed text-ink/55">
                        Entrez le numéro d’envoi qui vous a été donné après le paiement.
                        Il commence par <span class="text-ink">ENV</span>.
                    </p>

                    <div class="mt-4 rounded-2xl border border-transparent bg-white px-4 py-3.5 transition-colors focus-within:border-brand-500">
                        <label for="suivi-ref" class="text-xs text-ink/60">Numéro d’envoi</label>
                        <input id="suivi-ref" type="text" x-model="suivi" maxlength="16" autocomplete="off"
                               placeholder="ENVXXXXXXXXX" spellcheck="false"
                               x-on:keydown.enter.prevent="allerAuSuivi()"
                               class="mt-1 w-full bg-transparent text-lg uppercase tracking-[0.08em] outline-none placeholder:text-ink/25 placeholder:tracking-normal">
                    </div>

                    <button type="button" x-on:click="allerAuSuivi()" x-bind:disabled="! suiviValide"
                            class="mt-3 w-full rounded-full bg-ink px-6 py-3.5 text-sm text-brand-50 transition-colors enabled:hover:bg-brand-500 disabled:cursor-not-allowed disabled:opacity-40">
                        Voir où en est mon envoi
                    </button>

                    <p class="mt-3 text-xs leading-relaxed text-ink/45">
                        Vous y verrez si l’argent est arrivé, s’il est encore en route, ou s’il vous a été
                        remboursé. En cas de remboursement, les frais de service restent acquis&nbsp;: ils ont
                        déjà payé l’encaissement chez l’opérateur.
                    </p>

                    <button type="button" x-on:click="sheet = ''" class="mt-3 w-full rounded-full border border-ink/15 px-6 py-3 text-sm transition-colors hover:bg-white">
                        Fermer
                    </button>
                </div>
            </div>
        </div>

        {{-- ===== FEUILLE : PAYS ===== --}}
        <div x-show="sheet === 'pays'" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = ''"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = ''">
                <div class="mx-auto max-h-[80vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                    <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>
                    <div class="mb-3 flex items-center gap-2">
                        <h2 class="text-base" x-text="cible === 'de' ? 'D’où part l’argent ?' : 'Où arrive l’argent ?'"></h2>
                        <button type="button" x-on:click="sheet = ''" aria-label="Fermer" class="ml-auto grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink/5 transition-colors hover:bg-ink hover:text-brand-50">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
                        </button>
                    </div>

                    <p x-show="cible === 'vers' && restreint" class="mb-3 rounded-xl bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-700"
                       x-text="motifRestriction"></p>

                    <div class="space-y-1.5">
                        <template x-for="p in paysProposes" x-bind:key="p.code">
                            <button type="button" x-on:click="choisirPays(p.code)"
                                    x-bind:class="actif.pays === p.code ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300'"
                                    class="flex w-full items-center gap-3 rounded-xl border px-3.5 py-2.5 transition-colors">
                                <img x-bind:src="p.flag" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover">
                                <span class="min-w-0 flex-1 truncate text-left text-sm" x-text="p.name"></span>
                                <span class="shrink-0 text-[11px] text-ink/45" x-text="p.dial"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== FEUILLE : RÉSEAU ===== --}}
        <div x-show="sheet === 'moyen'" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = ''"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = ''">
                <div class="mx-auto max-h-[80vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                    <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>
                    <div class="mb-3 flex items-center gap-2">
                        <div class="min-w-0">
                            <h2 class="truncate text-base">Quel réseau ?</h2>
                            <p class="truncate text-[11px] text-ink/45" x-text="actifPays ? actifPays.name : ''"></p>
                        </div>
                        <button type="button" x-on:click="sheet = 'pays'" class="ml-auto shrink-0 rounded-full border border-ink/15 bg-white px-3 py-1.5 text-[11px] transition-colors hover:border-brand-500">
                            Changer de pays
                        </button>
                    </div>
                    <div class="space-y-1.5">
                        <template x-for="m in moyensProposes" x-bind:key="m.code">
                            <button type="button" x-on:click="choisirMoyen(m.code)" x-bind:disabled="!versable(m)"
                                    x-bind:class="!versable(m) ? 'cursor-not-allowed border-ink/10 bg-ink/[0.03] opacity-60'
                                        : (actif.moyen === m.code ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300')"
                                    class="flex w-full items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition-colors">
                                <img x-bind:src="m.img" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm" x-text="m.name"></span>
                                    <span x-show="!versable(m)" x-cloak class="mt-0.5 block text-[11px] leading-snug text-ink/45" x-text="motifIndispo(m)"></span>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== FEUILLE : RÉCAPITULATIF ===== --}}
        <div x-show="sheet === 'resume'" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = ''"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = ''">
                <div class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                    <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>
                    <div class="mb-4 flex items-center gap-2">
                        <h2 class="text-base">Vérifiez avant d’envoyer</h2>
                        <button type="button" x-on:click="sheet = ''" aria-label="Fermer" class="ml-auto grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink/5 transition-colors hover:bg-ink hover:text-brand-50">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center gap-3 rounded-2xl border border-ink/10 bg-white px-4 py-3">
                            <template x-if="moyenDe"><img x-bind:src="moyenDe.img" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover"></template>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] text-ink/45">De</p>
                                <p class="truncate text-sm" x-text="(moyenDe ? moyenDe.name : '') + ' · ' + de.tel"></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-2xl border border-ink/10 bg-white px-4 py-3">
                            <template x-if="moyenVers"><img x-bind:src="moyenVers.img" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover"></template>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] text-ink/45">Vers</p>
                                <p class="truncate text-sm" x-text="(moyenVers ? moyenVers.name : '') + ' · ' + vers.tel"></p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 rounded-2xl border border-ink/10 bg-white px-4 py-3 text-sm">
                        <div class="flex items-center justify-between py-1">
                            <span class="text-ink/50">Vous payez</span>
                            <span x-text="fmt(n) + ' FCFA'"></span>
                        </div>
                        <div class="flex items-center justify-between py-1">
                            <span class="text-ink/50">Frais</span>
                            <span x-text="fmt(frais) + ' FCFA'"></span>
                        </div>
                        <div class="mt-1 flex items-center justify-between border-t border-ink/10 pt-2.5">
                            <span>Le destinataire reçoit</span>
                            <span class="text-brand-500" x-text="fmt(net) + ' FCFA'"></span>
                        </div>
                    </div>

                    <p class="mt-3 text-[11px] leading-relaxed text-ink/45">
                        Vérifiez bien le numéro du destinataire : un envoi parti ne peut pas être annulé.
                    </p>

                    <button type="submit" x-bind:disabled="! valide || envoi"
                            class="mt-4 w-full rounded-full bg-ink px-6 py-3.5 text-brand-50 transition-colors enabled:hover:bg-brand-500 disabled:opacity-40"
                            x-text="envoi ? 'Un instant…' : 'Terminer'">
                        Terminer
                    </button>
                </div>
            </div>
        </div>

        {{-- ===== FEUILLE : PLAFONDS ===== --}}
        <div x-show="sheet === 'info'" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = ''"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = ''">
                <div class="mx-auto max-h-[85vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                    <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>
                    <div class="mb-4 flex items-center gap-2">
                        <h2 class="text-base">Frais et plafonds</h2>
                        <button type="button" x-on:click="sheet = ''" aria-label="Fermer" class="ml-auto grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink/5 transition-colors hover:bg-ink hover:text-brand-50">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
                        </button>
                    </div>

                    <dl class="space-y-2 text-sm">
                        <div class="rounded-2xl border border-ink/10 bg-white px-4 py-3">
                            <dt class="text-[11px] text-ink/45">Frais</dt>
                            <dd>{{ rtrim(rtrim(number_format($frais * 100, 1, ',', ' '), '0'), ',') }} % du montant envoyé</dd>
                            <dd class="mt-1 text-[11px] leading-relaxed text-ink/45">
                                Ils couvrent le dépôt sur le premier réseau et le retrait sur le second. Aucun autre prélèvement.
                            </dd>
                        </div>
                        <div class="rounded-2xl border border-ink/10 bg-white px-4 py-3">
                            <dt class="text-[11px] text-ink/45">Montant</dt>
                            <dd>De {{ number_format($min, 0, ',', ' ') }} à {{ number_format($max, 0, ',', ' ') }} FCFA par envoi</dd>
                        </div>
                        <div class="rounded-2xl border border-ink/10 bg-white px-4 py-3">
                            <dt class="text-[11px] text-ink/45">Fréquence</dt>
                            <dd>{{ $parJour }} envois par jour et par numéro</dd>
                            <dd class="mt-1 text-[11px] leading-relaxed text-ink/45">Cette limite protège contre la fraude.</dd>
                        </div>
                        <div class="rounded-2xl border border-ink/10 bg-white px-4 py-3">
                            <dt class="text-[11px] text-ink/45">Pays</dt>
                            <dd>Le Cameroun n’échange qu’avec lui-même</dd>
                            <dd class="mt-1 text-[11px] leading-relaxed text-ink/45">
                                Il utilise le franc CFA d’Afrique centrale (XAF), les six autres pays celui d’Afrique de l’Ouest (XOF).
                                Les deux monnaies ne circulent pas entre elles.
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </form>

    {{-- ===== PREMIERE VISITE : LA CHAINE WHATSAPP ===== --}}
    <div x-show="canal" x-cloak class="fixed inset-0 z-[110]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermerCanal()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermerCanal()">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 text-center shadow-warm" x-on:click.stop>
                <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>

                <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-[#25D366]/15 text-[#25D366]">
                    <x-public.icone-reseau class="h-7 w-7" />
                </span>

                <h2 class="mt-4 text-lg leading-snug">Rejoignez notre chaîne WhatsApp</h2>
                <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-ink/55">
                    Les nouveautés, les pannes d’opérateur et les changements de tarif y sont annoncés
                    en premier. C’est le moyen le plus sûr de ne rien manquer.
                </p>

                <a href="{{ \App\Models\Setting::get('whatsapp_url', config('tchin.whatsapp_url')) }}"
                   target="_blank" rel="noopener" x-on:click="fermerCanal()"
                   class="mt-5 flex w-full items-center justify-center gap-2 rounded-full bg-[#25D366] px-6 py-3.5 text-white transition-opacity hover:opacity-90">
                    Rejoindre la chaîne
                </a>
                <button type="button" x-on:click="fermerCanal()"
                        class="mt-2 w-full rounded-full px-6 py-2.5 text-sm text-ink/45 transition-colors hover:text-ink">
                    Plus tard
                </button>
            </div>
        </div>
    </div>

    {{-- De l'air sous le bouton flottant. --}}
    <div class="h-24"></div>
</div>

@push('scripts')
<script>
    function envoi() {
        return {
            pays: @js($pays),
            moyens: @js($moyens),
            taux: {{ $frais }},
            min: {{ $min }},
            max: {{ $max }},

            sheet: '',
            cible: 'de',
            canal: false,          // invitation a rejoindre la chaine WhatsApp
            de:   { pays: '', moyen: null, tel: '' },
            vers: { pays: '', moyen: null, tel: '' },
            montant: '',

            /* --- premiere visite -------------------------------------------
               localStorage peut lever une exception (navigation privee, cookies
               bloques) : sans ce garde, tout le composant tomberait et la page
               deviendrait inerte. En cas de doute, on n'affiche rien. */
            init() {
                try { this.canal = ! localStorage.getItem('tchin_canal_vu'); }
                catch (e) { this.canal = false; }
            },
            fermerCanal() {
                this.canal = false;
                try { localStorage.setItem('tchin_canal_vu', '1'); } catch (e) {}
            },

            /* --- montants ------------------------------------------------- */
            get n()     { return parseInt(String(this.montant).replace(/\D/g, ''), 10) || 0 },
            get frais() { return Math.ceil(this.n * this.taux) },
            get net()   { return Math.max(0, this.n - this.frais) },
            fmt(v)      { return new Intl.NumberFormat('fr-FR').format(v) },

            /* --- catalogue -----------------------------------------------
               Des getters plutôt que des appels avec « this » à l'intérieur
               des templates : dans un x-for, « this » ne désigne plus le
               composant et la liste revenait vide. */
            get actif()      { return this.cible === 'de' ? this.de : this.vers },
            get actifPays()  { return this.pays.find(p => p.code === this.actif.pays) || null },
            get paysDe()     { return this.pays.find(p => p.code === this.de.pays) || null },
            get paysVers()   { return this.pays.find(p => p.code === this.vers.pays) || null },
            get moyenDe()    { return (this.moyens[this.de.pays]   || []).find(m => m.code === this.de.moyen)   || null },
            get moyenVers()  { return (this.moyens[this.vers.pays] || []).find(m => m.code === this.vers.moyen) || null },
            get moyensProposes() { return this.moyens[this.actif.pays] || [] },

            /* --- zones monétaires ------------------------------------------
               Le Cameroun est en XAF, les six autres en XOF : les deux francs
               CFA ne circulent pas entre eux. On n'offre donc jamais un choix
               qui échouerait au moment de payer. */
            get restreint() { return this.cible === 'vers' && !! this.de.pays },
            get paysProposes() {
                if (this.cible === 'de' || ! this.de.pays) return this.pays;
                return this.de.pays === 'CM'
                    ? this.pays.filter(p => p.code === 'CM')
                    : this.pays.filter(p => p.code !== 'CM');
            },
            get motifRestriction() {
                return this.de.pays === 'CM'
                    ? 'Depuis le Cameroun, l’argent ne peut être envoyé qu’au Cameroun : le franc CFA d’Afrique centrale ne circule pas vers l’Ouest.'
                    : 'Le Cameroun n’apparaît pas : il utilise une autre monnaie que le pays de départ.';
            },

            /* --- feuilles -------------------------------------------------- */
            ouvrir(cote) { this.cible = cote; this.sheet = 'pays' },
            choisirPays(code) {
                const c = this.actif;
                if (c.pays !== code) { c.pays = code; c.moyen = null }

                // Changer le départ peut rendre l'arrivée impossible : on la vide
                // plutôt que de laisser une combinaison qui serait refusée.
                if (this.cible === 'de' && this.vers.pays
                    && (code === 'CM') !== (this.vers.pays === 'CM')) {
                    this.vers.pays = ''; this.vers.moyen = null;
                }

                this.sheet = 'moyen';   // le pays seul ne suffit pas, on enchaîne
            },
            /**
             * Un réseau ne sert pas des deux côtés : au départ il doit savoir
             * encaisser, à l'arrivée il doit savoir verser. Les deux canaux
             * tombent séparément chez le fournisseur.
             */
            versable(m) {
                return this.cible === 'de' ? m.encaissement !== false : m.versement !== false
            },
            motifIndispo(m) {
                return this.cible === 'de'
                    ? 'Ne permet pas de payer en ce moment'
                    : 'Ne reçoit pas de versement en ce moment'
            },
            choisirMoyen(code) {
                const m = (this.moyens[this.actif.pays] || []).find(x => x.code === code);
                if (m && !this.versable(m)) return;
                this.actif.moyen = code; this.sheet = '';
            },

            /* --- retrouver un envoi -------------------------------------- */
            suivi: '',
            get suiviValide() { return /^ENV[A-Z0-9]{6,}$/i.test(this.suivi.trim()) },
            ouvrirSuivi() { this.suivi = ''; this.sheet = 'suivi' },
            allerAuSuivi() {
                if (! this.suiviValide) return;
                window.location = '/envoi/' + this.suivi.trim().toUpperCase();
            },

            /** Inverse expéditeur et destinataire, numéros compris. */
            permuter() { const t = this.de; this.de = this.vers; this.vers = t },

            /* --- validation ------------------------------------------------ */
            tel(cote) { return String(this[cote].tel).replace(/\D/g, '') },
            get memeZone() {
                return !! this.de.pays && !! this.vers.pays
                    && (this.de.pays === 'CM') === (this.vers.pays === 'CM');
            },
            get valide() {
                return !! this.de.moyen && !! this.vers.moyen && this.memeZone
                    && this.tel('de').length >= 8 && this.tel('vers').length >= 8
                    && this.n >= this.min && this.n <= this.max;
            },
            get texteBouton() {
                if (! this.de.moyen)             return 'Choisissez le réseau de départ';
                if (! this.vers.moyen)           return 'Choisissez le réseau d’arrivée';
                if (! this.memeZone)             return 'Ces deux pays n’échangent pas';
                if (this.n < this.min)           return 'Minimum ' + this.fmt(this.min) + ' FCFA';
                if (this.n > this.max)           return 'Maximum ' + this.fmt(this.max) + ' FCFA';
                if (this.tel('de').length < 8)   return 'Numéro de l’expéditeur';
                if (this.tel('vers').length < 8) return 'Numéro du destinataire';
                return 'Envoyer ' + this.fmt(this.n) + ' FCFA';
            },
        }
    }
</script>
@endpush

</x-layouts.public>
