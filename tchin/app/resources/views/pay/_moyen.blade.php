{{-- Feuille « moyen de paiement » du pays choisi. --}}
<div x-show="sheet === 'moyen'" x-cloak class="fixed inset-0 z-[100]">
    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = ''"></div>
    <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = ''">
        <div class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>

            <div class="mb-4 flex items-center gap-2">
                <button type="button" x-on:click="sheet = 'pays'" aria-label="Changer de pays" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5 transition-colors hover:bg-ink hover:text-brand-50">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <h2 class="min-w-0 truncate text-lg" x-text="countryName()"></h2>
                <span class="ml-auto shrink-0 text-sm text-ink/55"><span x-text="money(total())"></span> FCFA</span>
            </div>

            <div class="space-y-2">
                <template x-for="m in methodsForCountry" :key="m.code">
                    <button type="button" x-on:click="selectMethod(m)" x-bind:disabled="!m.active"
                            x-bind:class="!m.active ? 'cursor-not-allowed border-ink/10 bg-ink/[0.03] opacity-45'
                                : (method === m.code ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300')"
                            class="flex w-full items-center gap-3 rounded-2xl border px-4 py-3 transition-colors">
                        <img x-bind:src="m.img" alt="" width="36" height="36" loading="lazy" class="h-9 w-9 shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/5">
                        <span class="min-w-0 flex-1 text-left">
                            <span class="flex items-center gap-1.5"><span class="truncate text-sm" x-text="m.name"></span><span x-show="m.code === prefere" class="shrink-0 rounded-full bg-brand-500 px-1.5 py-px text-[10px] text-ink">Le plus utilisé</span></span>
                            <span class="block truncate text-[11px] text-ink/45" x-text="m.active ? flowLabel(m) : 'Indisponible pour le moment'"></span>
                        </span>
                        <svg x-show="method === m.code" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-4 w-4 shrink-0 text-brand-500"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </template>

                <template x-if="methodsForCountry.length === 0">
                    <p class="rounded-2xl bg-ink/[0.04] px-4 py-3 text-sm text-ink/55">Aucun moyen disponible pour ce pays.</p>
                </template>
            </div>
        </div>
    </div>
</div>
