@php
    /*
     * Transactions (refaite le 17 oct. 2026) : la liste exactement comme sur l'accueil - sans fond,
     * chaque opération reliée à la suivante par la petite chaîne - et, à côté du titre, l'icône des
     * statistiques qui ouvre une feuille avec le graphe des entrées et des sorties.
     * Logique d'affichage : App\Support\AffichageTransaction ; données : TransactionsController.
     */
    $fmt = fn ($n) => number_format((int) $n, 0, ',', "\u{202F}");
    // Les montants dans la devise choisie (20 oct. 2026).
    $argent = fn ($n) => \App\Support\Devises::argent($n);
    $chaine = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/><path d="M3 6.2V11" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/></svg>');
    $lignes = [];
@endphp

<x-layouts.app title="Transactions">
{{-- Sur ordinateur large, l'écran de droite (17 oct. 2026, demandé) : le détail y est envoyé tout
     rempli (components/feuille-ecran), les statistiques s'y ouvrent sur la couche transparente
     (tchinEcran.dessus('/transactions?stats=1') : cette page n'y montre que sa feuille). --}}
<script>try { if (document.documentElement.classList.contains('ecran') && new URLSearchParams(window.location.search).get('stats') === '1') { document.documentElement.classList.add('feuille-seule') } } catch (_) {}</script>
<style>
    html.feuille-seule, html.feuille-seule body, html.feuille-seule body > .motif { background: transparent !important; }
    html.feuille-seule [data-tx] > :not([data-feuille]) { display: none !important; }
    html.feuille-seule main[data-principal] { padding: 0 !important; }
</style>
<div data-tx class="mx-auto w-full max-w-md pb-4 lg:max-w-3xl"
     x-data="{
         detail: null, stats: false,
         seul: document.documentElement.classList.contains('feuille-seule'),
         init() { if (this.seul) { this.stats = true } },
         ouvrirDetail(k) {
             const carte = this.$root.querySelector('[data-detail=&quot;' + k + '&quot;]');
             if (carte && window.tchinEcran && window.tchinEcran.actif()) {
                 const c = carte.cloneNode(true);
                 [c, ...c.querySelectorAll('*')].forEach((e) => [...e.attributes].forEach((a) => { if (/^(x-|:|@)/.test(a.name)) { e.removeAttribute(a.name) } }));
                 c.querySelectorAll('[data-detail-fermer]').forEach((b) => b.setAttribute('data-fermer', ''));
                 if (window.tchinEcran.relayer('tchin-feuille-html', { html: c.outerHTML })) { return }
             }
             this.detail = k;
         },
         ouvrirStats() {
             if (window.tchinEcran && window.tchinEcran.actif() && window.tchinEcran.dessus && window.tchinEcran.dessus('/transactions?stats=1')) { return }
             this.stats = true;
         },
         fermerStats() {
             if (this.seul) { try { window.top.tchinEcran.fermerDessus() } catch (_) {} return }
             this.stats = false;
         },
     }" x-on:keydown.escape.window="detail = null; if (stats) { fermerStats() }">

    <div class="flex items-center gap-3">
        <a href="{{ route('dashboard') }}" aria-label="Retour" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <h1 class="min-w-0 flex-1 truncate text-[1.0909rem] lg:text-xl">Transactions</h1>
        <button type="button" x-on:click="ouvrirStats()" aria-label="Statistiques" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-brand-50 transition-colors hover:bg-coal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4"><path d="M5 20V12M10 20V5M15 20v-9M20 20V8"/></svg>
        </button>
    </div>

    {{-- La liste, comme sur l'accueil --}}
    <div class="mt-3">
        @forelse ($transactions as $tx)
            @php
                $t = \App\Support\AffichageTransaction::pour($tx);
                $j = $tx->created_at->fuseau()->locale('fr');
                $quand = ($j->isToday() ? 'Aujourd’hui' : ($j->isYesterday() ? 'Hier' : $j->translatedFormat($j->year === now()->year ? 'j M' : 'j M Y'))).' · '.$j->format('H:i');
            @endphp
            @unless ($loop->first)
                {{-- La chaîne : toucher le fil la coupe, un nouveau toucher la relie (comme l'accueil). --}}
                <div class="relative h-px" x-data="{ coupe: false }">
                    <button type="button" x-on:click.stop="coupe = !coupe; if (coupe && navigator.vibrate) { navigator.vibrate(12) }"
                            x-bind:aria-label="coupe ? 'Relier la chaîne' : 'Couper la chaîne'"
                            class="absolute inset-x-0 -bottom-[0.6061rem] -top-[0.6061rem] z-10 cursor-pointer"></button>
                    <span class="pointer-events-none absolute -top-[0.6061rem] bottom-0 left-[1.375rem] w-[0.3636rem] -translate-x-1/2 transition-transform duration-500 [transition-timing-function:cubic-bezier(.3,1.7,.5,1)]"
                          style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center top; transform-origin: 50% 0"
                          x-bind:style="{ transform: coupe ? 'translateX(-60%) rotate(32deg)' : 'translateX(-50%)' }"></span>
                    <span class="pointer-events-none absolute -bottom-[0.6061rem] top-0 left-[1.375rem] w-[0.3636rem] -translate-x-1/2 transition-transform duration-500 [transition-timing-function:cubic-bezier(.3,1.7,.5,1)]"
                          style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center bottom; transform-origin: 50% 100%"
                          x-bind:style="{ transform: coupe ? 'translateX(-40%) rotate(32deg)' : 'translateX(-50%)' }"></span>
                    <span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 flex">
                        <span class="h-full w-1/2 origin-left bg-ink/10 transition-transform duration-500" x-bind:class="{ 'scale-x-[0.94]': coupe }"></span>
                        <span class="h-full w-1/2 origin-right bg-ink/10 transition-transform duration-500" x-bind:class="{ 'scale-x-[0.94]': coupe }"></span>
                    </span>
                </div>
            @endunless
            @php ob_start(); @endphp
            @if ($t['deplacement'])
                <span class="flex h-11 w-11 shrink-0 items-center justify-between">
                    <img src="{{ $t['image'] }}" alt="" class="h-[0.9697rem] w-[0.9697rem] object-contain">
                    <x-fin name="transaction-11435498" class="h-[0.7273rem] w-[0.7273rem] text-ink/45" />
                    <img src="{{ $t['paire'] }}" alt="" class="h-[0.9697rem] w-[0.9697rem] object-contain">
                </span>
            @else
                <span class="relative h-11 w-11 shrink-0">
                    @if ($t['image'])
                        <img src="{{ $t['image'] }}" alt="" class="h-11 w-11 rounded-full bg-white ring-1 ring-ink/10 {{ $t['image'] === $t['tchin'] ? 'object-contain p-1.5' : 'object-cover' }}">
                    @else
                        <span class="grid h-11 w-11 place-items-center rounded-full bg-ink text-sm text-brand-50">{{ $t['initiale'] }}</span>
                    @endif
                    @if ($t['pastille'] || $t['pInitiale'])
                        <span class="absolute -bottom-[0.1212rem] -right-[0.1212rem] grid h-[1.2121rem] w-[1.2121rem] place-items-center overflow-hidden rounded-full bg-white ring-2 ring-brand-50">
                            @if ($t['pastille'])
                                <img src="{{ $t['pastille'] }}" alt="" class="h-full w-full {{ $t['pastille'] === $t['tchin'] ? 'object-contain p-0.5' : 'object-cover' }}">
                            @else
                                <span class="grid h-full w-full place-items-center bg-brand-500 text-[0.5455rem] text-ink">{{ $t['pInitiale'] }}</span>
                            @endif
                        </span>
                    @endif
                </span>
            @endif
            @php $avatar = ob_get_clean(); $k = count($lignes); $lignes[] = $t + ['avatar' => $avatar]; @endphp
            <button type="button" x-on:click="ouvrirDetail({{ $k }})" class="flex w-full items-center gap-3 py-[0.6061rem] text-left">
                {!! $avatar !!}
                <span class="min-w-0 flex-1">
                    <span class="flex items-center gap-1.5">
                        <span class="truncate text-sm">{{ $t['titre'] }}</span>
                        @if ($t['test'])<span class="shrink-0 rounded-full bg-amber-100 px-1.5 py-px text-[0.6061rem] text-amber-700">Test</span>@endif
                    </span>
                    <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">{{ $quand }}</span>
                </span>
                <span class="shrink-0 text-right">
                    <span class="block whitespace-nowrap text-sm {{ $t['rate'] ? 'text-ink/35' : 'text-ink' }}">{{ $t['signe'] === '−' ? '−' : '' }}{{ $argent($t['montant']) }}</span>
                    <span class="mt-0.5 block text-[0.6667rem] {{ $t['cls'] }}">{{ $t['lbl'] }}</span>
                </span>
            </button>
        @empty
            <p class="py-10 text-center text-sm text-ink/50">Aucune transaction pour le moment.</p>
        @endforelse
    </div>

    @if ($transactions->hasPages())
        <div class="mt-4 flex items-center justify-between gap-2 text-[0.7273rem]">
            @if ($transactions->onFirstPage())
                <span class="rounded-full bg-ink/5 px-3 py-1.5 text-ink/30">Plus récentes</span>
            @else
                <a href="{{ $transactions->previousPageUrl() }}" class="rounded-full bg-ink/5 px-3 py-1.5 text-ink/70 transition-colors hover:bg-ink hover:text-brand-50">Plus récentes</a>
            @endif
            <span class="text-ink/40">{{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
            @if ($transactions->hasMorePages())
                <a href="{{ $transactions->nextPageUrl() }}" class="rounded-full bg-ink/5 px-3 py-1.5 text-ink/70 transition-colors hover:bg-ink hover:text-brand-50">Plus anciennes</a>
            @else
                <span class="rounded-full bg-ink/5 px-3 py-1.5 text-ink/30">Plus anciennes</span>
            @endif
        </div>
    @endif

    {{-- Le détail d'une opération (comme l'accueil) + le moyen, le pays, le client, la référence. --}}
    @foreach ($lignes as $k => $t)
        <div x-show="detail === {{ $k }}" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="detail = null"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="detail = null">
                <div x-on:click.stop data-detail="{{ $k }}" class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm">
                    <div class="flex items-center gap-3">
                        {!! $t['avatar'] !!}
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-1.5">
                                <span class="truncate text-base leading-tight">{{ $t['titre'] }}</span>
                                @if ($t['test'])<span class="shrink-0 rounded-full bg-amber-100 px-1.5 py-px text-[0.6061rem] text-amber-700">Test</span>@endif
                            </p>
                            <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">{{ $t['quand'] }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="whitespace-nowrap text-base {{ $t['rate'] ? 'text-ink/35' : 'text-ink' }}">{{ $t['signe'] === '−' ? '−' : '' }}{{ $argent($t['montant']) }}</p>
                            <p class="mt-0.5 text-[0.6667rem] {{ $t['cls'] }}">{{ $t['lbl'] }}</p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-2 rounded-3xl bg-white px-4 py-3.5 text-sm">
                        <div class="flex items-center justify-between gap-3"><span class="text-ink/55">Montant</span><span>{{ $argent($t['montant']) }}</span></div>
                        <div class="flex items-center justify-between gap-3"><span class="text-ink/55">Frais</span><span>{{ $t['frais'] > 0 ? '− '.$argent($t['frais']) : 'Aucun' }}</span></div>
                        <div class="flex items-center justify-between gap-3 border-t border-ink/10 pt-2"><span class="min-w-0 truncate">{{ $t['libNet'] }}</span><span class="shrink-0 text-brand-500">{{ $argent($t['net']) }}</span></div>
                    </div>
                    @if ($t['detail'])
                        <div class="mt-2 space-y-1.5 rounded-3xl bg-white px-4 py-3 text-[0.7879rem]">
                            @foreach ($t['detail'] as $nom => $valeur)
                                <div class="flex items-center justify-between gap-3"><span class="shrink-0 text-ink/50">{{ $nom }}</span><span class="min-w-0 truncate text-right">{{ $valeur }}</span></div>
                            @endforeach
                        </div>
                    @endif
                    <button type="button" x-on:click="detail = null" data-detail-fermer class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                </div>
            </div>
        </div>
    @endforeach

    {{-- Les statistiques : entrées et sorties réussies (hors test), en barres, sur 7 jours, 30 jours
         ou 6 mois ; une barre touchée montre son jour ; puis la part de chaque moyen. --}}
    <div x-show="stats" x-cloak data-feuille class="fixed inset-0 z-[100]" x-data="statsTx(@js($stats))">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermerStats()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermerStats()">
            <div x-on:click.stop class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-4 shadow-warm" style="max-height: 70vh">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-5 w-5"><path d="M5 20V12M10 20V5M15 20v-9M20 20V8"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base leading-tight">Statistiques</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="d[p].nombre + ' opération' + (d[p].nombre > 1 ? 's' : '') + ' réussie' + (d[p].nombre > 1 ? 's' : '')"></p>
                    </div>
                </div>

                {{-- La période --}}
                <div class="mt-3 grid grid-cols-3 gap-1 rounded-full bg-ink/5 p-1">
                    <template x-for="c in ['7j', '30j', '6m']" :key="c">
                        <button type="button" x-on:click="choisir(c)" class="rounded-full py-1.5 text-[0.7273rem] transition-colors"
                                x-bind:class="{ 'bg-ink text-brand-50': p === c, 'text-ink/60': p !== c }" x-text="d[c].nom"></button>
                    </template>
                </div>

                {{-- Les totaux de la période, ou du jour touché --}}
                <div class="mt-2 rounded-3xl bg-white px-4 py-3">
                    <p class="truncate text-[0.6667rem] text-ink/50" x-text="sel === null ? 'Sur ' + d[p].nom : pts()[sel].q"></p>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <p class="flex items-center gap-1.5 text-[0.6667rem] text-ink/55"><span class="h-2 w-2 shrink-0 rounded-full bg-ink"></span>Entrées</p>
                            <p class="mt-1 truncate leading-none"><span class="text-[1.0909rem] tracking-tight" x-text="'+' + f(vue().e)"></span></p>
                        </div>
                        <div class="min-w-0">
                            <p class="flex items-center gap-1.5 text-[0.6667rem] text-ink/55"><span class="h-2 w-2 shrink-0 rounded-full bg-brand-500"></span>Sorties</p>
                            <p class="mt-1 truncate leading-none"><span class="text-[1.0909rem] tracking-tight" x-text="'−' + f(vue().s)"></span></p>
                        </div>
                    </div>

                    {{-- Le graphe --}}
                    <div class="relative mt-3" style="height: 5.4545rem">
                        <template x-for="g in [0, 1, 2]" :key="g">
                            <span class="pointer-events-none absolute inset-x-0 border-t border-dashed border-ink/10" x-bind:style="{ top: (g * 50) + '%' }"></span>
                        </template>
                        <div class="relative flex h-full items-end">
                            <template x-for="(x, i) in pts()" :key="p + i">
                                <button type="button" x-on:click="sel = sel === i ? null : i" class="flex h-full min-w-0 flex-1 items-end justify-center"
                                        x-bind:style="{ gap: (pts().length > 10 ? 6 : 8) + '%', opacity: sel === null || sel === i ? 1 : 0.35 }">
                                    <span class="shrink-0 rounded-full bg-ink transition-all duration-500" x-bind:style="{ height: haut(x.e), width: (pts().length > 10 ? 40 : 26) + '%' }"></span>
                                    <span class="shrink-0 rounded-full bg-brand-500 transition-all duration-500" x-bind:style="{ height: haut(x.s), width: (pts().length > 10 ? 40 : 26) + '%' }"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="mt-1.5 flex">
                        <template x-for="(x, i) in pts()" :key="'l' + p + i">
                            <span class="min-w-0 flex-1 overflow-visible whitespace-nowrap text-center text-[0.5455rem]" x-bind:class="{ 'text-ink': sel === i, 'text-ink/40': sel !== i }"
                                  x-text="pts().length > 10 && i % 5 !== (pts().length - 1) % 5 ? '' : x.l"></span>
                        </template>
                    </div>
                </div>

                {{-- La part de chaque moyen --}}
                <div class="mt-2 rounded-3xl bg-white px-4 py-3" x-show="d[p].moyens.length">
                    <p class="text-[0.6667rem] text-ink/50">Par moyen</p>
                    <div class="mt-2 flex h-2 overflow-hidden rounded-full bg-ink/5">
                        <template x-for="(m, i) in d[p].moyens" :key="p + m.n">
                            <span class="h-full transition-all duration-500" x-bind:style="{ width: part(m.v) + '%', background: teinte(i) }"></span>
                        </template>
                    </div>
                    {{-- Les 3 premiers seulement : la feuille ne défile pas. --}}
                    <div class="mt-2 space-y-1">
                        <template x-for="(m, i) in d[p].moyens.slice(0, 3)" :key="'m' + p + m.n">
                            <div class="flex items-center gap-2 text-[0.7879rem]">
                                <span class="h-2 w-2 shrink-0 rounded-full" x-bind:style="{ background: teinte(i) }"></span>
                                <span class="min-w-0 flex-1 truncate" x-text="m.n"></span>
                                <span class="shrink-0 text-ink/45" x-text="Math.round(part(m.v)) + ' %'"></span>
                                <span class="shrink-0 whitespace-nowrap" x-text="f(m.v)"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <button type="button" x-on:click="fermerStats()" class="mt-3 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
    function statsTx(d) {
        return {
            d: d, p: '7j', sel: null,
            pts() { return this.d[this.p].points },
            choisir(c) { this.p = c; this.sel = null },
            vue() {
                if (this.sel !== null) { return this.pts()[this.sel] }
                return this.pts().reduce((a, x) => ({ e: a.e + x.e, s: a.s + x.s }), { e: 0, s: 0 });
            },
            haut(v) {
                const max = Math.max(1, ...this.pts().map((x) => Math.max(x.e, x.s)));
                return v > 0 ? Math.max(3, v / max * 100) + '%' : '3%';
            },
            part(v) {
                const t = this.d[this.p].moyens.reduce((a, m) => a + m.v, 0) || 1;
                return v / t * 100;
            },
            teinte(i) { return ['#161616', '#E67A1E', '#F2B66D', 'rgba(22,22,22,.25)'][i] || '#ccc' },
            f(n) { return window.tchinArgent(n) },
        };
    }
</script>
</x-layouts.app>
