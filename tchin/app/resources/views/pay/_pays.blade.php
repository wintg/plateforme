{{-- Feuille « pays ». Rendue côté serveur : la liste existe dans le DOM même si
     Alpine n'est pas encore chargé (connexion lente). --}}
<div x-show="sheet === 'pays'" x-cloak class="fixed inset-0 z-[100]">
    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = ''"></div>
    <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = ''">
        <div class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>

            <div class="mb-4 flex items-center gap-2">
                <h2 class="text-lg">Depuis quel pays payez-vous ?</h2>
                <button type="button" x-on:click="sheet = ''" aria-label="Fermer" class="ml-auto grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5 transition-colors hover:bg-ink hover:text-brand-50">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
                </button>
            </div>

            <div class="space-y-2">
                @foreach ($countries as $c)
                    <button type="button" x-on:click="pickCountry(@js($c))"
                            x-bind:class="country === '{{ $c['code'] }}' ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300'"
                            class="flex w-full items-center gap-3 rounded-2xl border px-4 py-3 transition-colors">
                        <img src="{{ $c['flag'] }}" alt="" width="32" height="32" loading="lazy" class="h-8 w-8 shrink-0 rounded-full object-cover">
                        <span class="min-w-0 flex-1 truncate text-left text-sm">{{ $c['name'] }}</span>
                        <span class="shrink-0 text-xs text-ink/45">{{ $c['dial'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</div>
