@props([
    'name',
    'label',
    // Bornes et valeurs au format AAAA-MM-JJ.
    'min',
    'max',
    'valeur' => null,
    // La date sur laquelle la roue s'ouvre quand rien n'est choisi.
    'defaut' => null,
])

{{-- Une date, choisie à la roue : trois roues côte à côte (jour, mois, année)
     qu'on fait glisser comme celles d'un cadenas à code. Le logique vit dans
     js/kyc.js (roueDate). La valeur part dans un champ caché. --}}
<div x-data="roueDate(@js(['valeur' => $valeur, 'defaut' => $defaut ?: $max, 'min' => $min, 'max' => $max]))">
    <label class="text-xs text-ink/60">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" x-bind:value="valeur">
    <button type="button" x-on:click="ouvrir()"
            class="mt-1 flex w-full items-center justify-between gap-3 rounded-2xl border border-ink/15 bg-white px-4 py-3 text-left text-sm transition-colors hover:border-ink/40">
        <span x-text="valeur ? lisible(valeur) : 'Choisir la date'" x-bind:class="valeur ? 'text-ink' : 'text-ink/40'">Choisir la date</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 shrink-0 text-ink/40"><rect x="4" y="5" width="16" height="15" rx="2.5"/><path d="M4 9.5h16M8.5 3v4M15.5 3v4" stroke-linecap="round"/></svg>
    </button>

    {{-- La feuille des roues : pas de trait ni de croix, un seul bouton. --}}
    <div x-show="ouvert" x-cloak class="fixed inset-0 z-[110]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="ouvert = false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="ouvert = false">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-6 w-6"><rect x="4" y="5" width="16" height="15" rx="2.5"/><path d="M4 9.5h16M8.5 3v4M15.5 3v4" stroke-linecap="round"/></svg>
                    </span>
                    <h2 class="min-w-0 text-lg leading-snug">{{ $label }}</h2>
                </div>

                <div class="relative mt-5 h-[13.3333rem] overflow-hidden rounded-[1.25rem] border border-ink/10 bg-white">
                    {{-- La ligne retenue, au milieu. --}}
                    <div class="pointer-events-none absolute inset-x-2 top-[5.3333rem] h-[2.6667rem] rounded-xl bg-brand-50 ring-1 ring-ink/10"></div>

                    <div class="relative grid h-full grid-cols-[1fr_1.7fr_1.2fr]">
                        @foreach (['j' => 'jours', 'm' => 'mois', 'a' => 'annees'] as $k => $liste)
                            <div x-ref="roue_{{ $k }}" x-on:scroll.debounce.40ms="caler('{{ $k }}')"
                                 class="h-full snap-y snap-mandatory overflow-y-auto overscroll-contain py-[5.3333rem]">
                                <template x-for="(v, i) in {{ $liste }}" :key="i">
                                    <button type="button" data-cran x-on:click="viser('{{ $k }}', i)"
                                            x-bind:class="i === {{ $k }} ? 'opacity-100' : (Math.abs(i - {{ $k }}) === 1 ? 'opacity-50' : 'opacity-20')"
                                            class="flex h-[2.6667rem] w-full snap-center items-center justify-center text-sm transition-opacity" x-text="v"></button>
                                </template>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="button" x-on:click="valider()" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Valider</button>
            </div>
        </div>
    </div>
</div>
