{{-- ===================== VOLET ÉPARGNE ===================== --}}
{{-- Js::from échappe les guillemets : @json les laisserait fermer l'attribut. --}}
<div x-data="epargneVue({{ \Illuminate\Support\Js::from($epargneData) }})" class="space-y-4">

    {{-- Retours d'opération --}}

    {{-- Le pays : l'épargne suit le solde, et un solde ne traverse pas les zones. --}}
    @if (count($epargneData) > 1)
        <div class="flex flex-wrap gap-2">
            <template x-for="p in pays" :key="p.code">
                <button type="button" x-on:click="code = p.code"
                        x-bind:class="code === p.code ? 'border-brand-500 bg-white ring-1 ring-brand-500' : 'border-ink/10 bg-white/60 hover:border-brand-300'"
                        class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-sm transition-colors">
                    <img x-bind:src="p.flag" alt="" class="h-5 w-7 rounded object-cover">
                    <span x-text="p.name"></span>
                </button>
            </template>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-2 lg:items-start">

    {{-- ================= LA CARTE ================= --}}
    <div class="rounded-[2rem] bg-ink p-6 text-brand-50 shadow-card sm:p-7">

        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <img x-bind:src="c.flag" alt="" class="h-7 w-10 rounded-md object-cover shadow-sm">
                <span class="text-base" x-text="c.name"></span>
            </div>
            <button type="button" x-on:click="basculerMasque()" aria-label="Masquer le solde"
                    class="-mr-1 -mt-1 grid h-9 w-9 shrink-0 place-items-center rounded-full text-brand-50/60 transition-colors hover:bg-white/10 hover:text-brand-50">
                <svg x-show="!masque" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="masque" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path d="M4 4l16 16" stroke-linecap="round"/><path d="M9.9 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-3.2 3.9M6.7 8.1A17 17 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.2-.55"/></svg>
            </button>
        </div>

        <div class="mt-7">
            <p class="text-xs text-brand-50/55">Épargne placée</p>
            <p class="mt-1 text-4xl leading-none tracking-tight sm:text-5xl">
                <span x-text="masque ? '••• •••' : fmt(c.epargne)"></span>
                <span class="text-lg text-brand-300">FCFA</span>
            </p>
            <p class="mt-2 text-sm text-brand-50/55">
                <span class="text-brand-300" x-text="masque ? '•••' : '+ ' + fmt(c.interets) + ' FCFA'"></span>
                d'intérêts déjà versés
            </p>
        </div>

        {{-- Le prochain versement, et où on en est dans le mois --}}
        <div class="mt-6 rounded-[1.25rem] bg-white/10 px-4 py-3.5">
            <div class="flex items-baseline justify-between gap-3">
                <p class="text-[11px] text-brand-50/55">Prochain versement · {{ $prochainVersement }}</p>
                <p class="text-sm text-brand-300" x-text="masque ? '•••' : '+ ' + fmt(c.courus) + ' FCFA'"></p>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/15">
                <div class="h-full rounded-full bg-brand-300" style="width: {{ $progresMois }}%"></div>
            </div>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-3">
            <div class="rounded-[1.25rem] bg-white/10 px-3.5 py-2.5">
                <p class="text-[11px] text-brand-50/55">Taux</p>
                <p class="mt-0.5 text-sm">{{ $tauxTexte }} par an</p>
            </div>
            <div class="rounded-[1.25rem] bg-white/10 px-3.5 py-2.5">
                <p class="text-[11px] text-brand-50/55">Estimé au 31 déc.</p>
                <p class="mt-0.5 text-sm" x-text="masque ? '•••' : fmt(c.projection) + ' FCFA'"></p>
            </div>
        </div>

        {{-- Les deux gestes, dans la carte --}}
        <div class="mt-5 flex gap-3">
            <button type="button" x-on:click="ouvrir('depot')"
                    class="flex flex-1 items-center justify-center gap-2 rounded-full bg-brand-500 py-3.5 text-sm text-ink transition-colors hover:bg-brand-300">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M12 19V5m0 0-5 5m5-5 5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Déposer
            </button>
            <button type="button" x-on:click="ouvrir('retrait')" x-bind:disabled="c.epargne < 1"
                    class="flex flex-1 items-center justify-center gap-2 rounded-full bg-white/10 py-3.5 text-sm text-brand-50 transition-colors hover:bg-white/20 disabled:cursor-not-allowed disabled:opacity-40">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M12 5v14m0 0 5-5m-5 5-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Retirer
            </button>
        </div>
    </div>

    {{-- ================= COMMENT ÇA MARCHE ================= --}}
    <div class="rounded-[1.75rem] border border-ink/10 bg-white p-6 sm:p-7">
        <h3 class="text-lg">Comment vos intérêts sont calculés</h3>
        <p class="mt-1.5 text-sm text-ink/55">Sur ce que vous avez réellement placé, jour après jour.</p>

        <div class="mt-4 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-1">
            @foreach ([
                ['1', 'Chaque soir', 'Tchin regarde ce qui dort sur votre épargne et vous compte une journée d’intérêts.'],
                ['2', 'Dès le jour du dépôt', 'L’argent rapporte le jour même où vous le placez, et s’arrête le jour où vous le reprenez.'],
                ['3', 'Le 1er du mois', 'Les intérêts accumulés sont versés sur votre épargne — et se mettent à leur tour à rapporter.'],
                ['4', 'Sans rien bloquer', 'Aucun frais, aucune durée imposée : votre argent revient sur votre solde en un clic.'],
            ] as [$n, $titre, $texte])
                <div class="rounded-2xl bg-brand-50 p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-300 text-xs text-ink">{{ $n }}</span>
                        <p class="text-sm">{{ $titre }}</p>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-ink/55">{{ $texte }}</p>
                </div>
            @endforeach
        </div>

        <p class="mt-4 text-xs leading-relaxed text-ink/45">
            Exemple : {{ number_format(100000, 0, ',', ' ') }} FCFA laissés une année entière rapportent
            {{ number_format((int) round(100000 * $taux), 0, ',', ' ') }} FCFA.
        </p>
    </div>
    </div>

    {{-- ================= LE RELEVÉ ================= --}}
    <div class="rounded-[1.75rem] border border-ink/10 bg-white p-6 sm:p-7">
        <div class="flex items-baseline justify-between gap-3">
            <h3 class="text-lg">Mouvements</h3>
            <span class="text-xs text-ink/40" x-show="c.mouvements.length > 0" x-text="c.mouvements.length + ' opération' + (c.mouvements.length > 1 ? 's' : '')"></span>
        </div>

        <template x-if="c.mouvements.length === 0">
            <div class="mt-4 rounded-2xl border border-dashed border-ink/15 bg-white/50 p-8 text-center text-sm text-ink/55">
                Rien pour l'instant. Votre premier dépôt apparaîtra ici.
            </div>
        </template>

        <ul class="mt-2 divide-y divide-ink/5" x-show="c.mouvements.length > 0">
            <template x-for="m in c.mouvements" :key="m.id">
                <li class="flex items-center gap-3 py-3.5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full"
                          x-bind:class="m.type === 'withdraw' ? 'bg-ink/5 text-ink/45' : (m.type === 'interest' ? 'bg-brand-300 text-ink' : 'bg-brand-100 text-brand-500')">
                        <svg x-show="m.type === 'deposit'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M12 19V5m0 0-5 5m5-5 5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <svg x-show="m.type === 'withdraw'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M12 5v14m0 0 5-5m-5 5-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <svg x-show="m.type === 'interest'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M4 17 9 11l4 4 7-8" stroke-linecap="round" stroke-linejoin="round"/><path d="M20 7h-4m4 0v4" stroke-linecap="round"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm" x-text="m.label"></p>
                        <p class="text-xs text-ink/45" x-text="m.date"></p>
                    </div>
                    <p class="shrink-0 text-sm tracking-tight"
                       x-bind:class="m.type === 'withdraw' ? 'text-ink/55' : 'text-brand-500'"
                       x-text="masque ? '•••' : (m.type === 'withdraw' ? '− ' : '+ ') + fmt(m.amount) + ' FCFA'"></p>
                </li>
            </template>
        </ul>
    </div>

    {{-- ================= FEUILLE : DÉPOSER / RETIRER ================= --}}
    <div x-show="sheet" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sheet = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sheet = null">
            <form method="POST" x-bind:action="sheet === 'depot' ? '{{ route('epargne.depot') }}' : '{{ route('epargne.retrait') }}'"
                  class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                @csrf
                <input type="hidden" name="country" x-bind:value="code">

                <h2 class="text-lg" x-text="sheet === 'depot' ? 'Quel montant placer ?' : 'Quel montant reprendre ?'"></h2>
                <p class="mt-1 text-sm text-ink/55">
                    <span x-text="sheet === 'depot' ? 'Disponible sur ' + c.name : 'Épargné sur ' + c.name"></span> :
                    <span class="text-ink" x-text="fmt(plafond()) + ' FCFA'"></span>
                </p>

                <div class="mt-4">
                    <div class="flex items-center gap-2 rounded-2xl border border-ink/15 bg-white px-4 py-3.5 focus-within:border-brand-500">
                        <input x-model="montant" name="amount" type="number" inputmode="numeric" min="1"
                               x-bind:max="plafond()" required placeholder="0"
                               class="w-full bg-transparent text-lg outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                        <span class="shrink-0 text-sm text-ink/40">FCFA</span>
                    </div>

                    <div class="mt-2.5 flex flex-wrap gap-2">
                        <template x-for="v in [1000, 5000, 10000]" :key="v">
                            <button type="button" x-on:click="montant = String(v)" x-show="plafond() >= v"
                                    class="rounded-full border border-ink/10 bg-white px-3 py-1.5 text-xs transition-colors hover:border-brand-300"
                                    x-text="fmt(v)"></button>
                        </template>
                        <button type="button" x-on:click="montant = String(plafond())"
                                class="rounded-full border border-ink/10 bg-white px-3 py-1.5 text-xs transition-colors hover:border-brand-300">Tout</button>
                    </div>
                </div>

                {{-- Ce que ça change, dit simplement --}}
                <div class="mt-4 space-y-2 rounded-2xl bg-white px-4 py-3.5 text-sm">
                    <template x-if="sheet === 'depot'">
                        <div class="space-y-2">
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Rapporte en un an</span><span class="text-brand-500" x-text="'+ ' + fmt(Math.round(nombre() * {{ $taux }})) + ' FCFA'"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Épargne après dépôt</span><span x-text="fmt(c.epargne + nombre()) + ' FCFA'"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Frais</span><span>0 FCFA</span></div>
                        </div>
                    </template>
                    <template x-if="sheet === 'retrait'">
                        <div class="space-y-2">
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Revient sur votre solde</span><span x-text="fmt(nombre()) + ' FCFA'"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Épargne restante</span><span x-text="fmt(Math.max(0, c.epargne - nombre())) + ' FCFA'"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Frais</span><span>0 FCFA</span></div>
                        </div>
                    </template>
                </div>

                <p x-show="sheet === 'depot' && nombre() > 0 && nombre() < {{ $min }}" x-cloak class="mt-2 text-xs text-red-500">
                    Dépôt minimum : {{ number_format($min, 0, ',', ' ') }} FCFA.
                </p>
                <p x-show="nombre() > plafond()" x-cloak class="mt-2 text-xs text-red-500">Montant supérieur à ce qui est disponible.</p>

                <div class="mt-5 flex gap-2">
                    <button type="button" x-on:click="sheet = null" class="flex-1 rounded-full border border-ink/15 px-4 py-3 text-sm transition-colors hover:bg-white">Annuler</button>
                    <button x-bind:disabled="nombre() < 1 || nombre() > plafond() || (sheet === 'depot' && nombre() < {{ $min }})"
                            class="flex-1 rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal disabled:cursor-not-allowed disabled:opacity-40"
                            x-text="sheet === 'depot' ? 'Déposer' : 'Retirer'"></button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function epargneVue(pays) {
        return {
            pays: pays,
            code: pays.length ? pays[0].code : '',
            masque: localStorage.getItem('tchin_epargne_masque') === '1',
            sheet: null,
            montant: '',

            get c() {
                return this.pays.find(p => p.code === this.code) || this.pays[0] || {
                    code: '', name: '', flag: '', epargne: 0, dispo: 0, interets: 0, courus: 0, projection: 0, mouvements: [],
                };
            },

            fmt(n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n || 0)); },
            nombre() { return parseInt(this.montant, 10) || 0; },
            plafond() { return this.sheet === 'depot' ? this.c.dispo : this.c.epargne; },

            basculerMasque() {
                this.masque = !this.masque;
                localStorage.setItem('tchin_epargne_masque', this.masque ? '1' : '0');
            },

            ouvrir(quoi) { this.montant = ''; this.sheet = quoi; },
        }
    }
</script>
@endpush
