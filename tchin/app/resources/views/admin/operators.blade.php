<x-layouts.admin title="Opérateurs">
    @php
        // Un moyen n'est « pleinement actif » que si ses DEUX canaux répondent :
        // encaisser sans pouvoir verser laisse l'argent coincé chez nous.
        $statActive = 0;
        $statDown = 0;
        $statAlert = 0;
        foreach ($countries as $c) {
            foreach ($c['methods'] as $m) {
                if (! $m['configActive']) {
                    continue;
                }
                if ($m['down'] || ($m['outSupported'] && $m['outDown'])) {
                    $statDown++;
                } else {
                    $statActive++;
                }
                if (! empty($m['fails']) || ! empty($m['outFails'])) {
                    $statAlert++;
                }
            }
        }
    @endphp

    <x-adm.head title="Opérateurs" :sub="'Versements sondés chaque minute sans mouvement d’argent — encaissements déduits des paiements réels'" icon="M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM6 11a6 6 0 0 0 12 0M12 17v4" />

    {{-- Bandeau de synthèse --}}
    <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
            <div class="flex items-center gap-2">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-green-500"></span>
                <p class="text-xs text-ink/50">Moyens pleinement actifs</p>
            </div>
            <p class="mt-1 text-2xl tracking-tight text-green-700">{{ $statActive }}</p>
        </div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
            <div class="flex items-center gap-2">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-red-500"></span>
                <p class="text-xs text-ink/50">Au moins un canal coupé</p>
            </div>
            <p class="mt-1 text-2xl tracking-tight text-red-600">{{ $statDown }}</p>
        </div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
            <div class="flex items-center gap-2">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                <p class="text-xs text-ink/50">En alerte (échecs)</p>
            </div>
            <p class="mt-1 text-2xl tracking-tight text-amber-600">{{ $statAlert }}</p>
        </div>
    </div>

    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        @foreach ($countries as $c)
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <h2 class="text-lg">{{ $c['name'] }}</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($c['methods'] as $m)
                        <div class="rounded-2xl border border-ink/10 p-3 {{ ! $m['configActive'] ? 'opacity-60' : '' }}">
                            <div class="flex min-w-0 items-center gap-3">
                                <img src="{{ $m['img'] }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                <p class="min-w-0 flex-1 truncate text-sm">{{ $m['name'] }}</p>
                                @if (! $m['configActive'])
                                    <span class="shrink-0 rounded-full bg-ink/10 px-2.5 py-0.5 text-[11px] text-ink/50">Désactivé (config)</span>
                                @endif
                            </div>

                            @if ($m['configActive'])
                                {{-- Une ligne par canal : ils tombent séparément, ils se
                                     rétablissent séparément. --}}
                                @foreach ([
                                    ['canal' => 'in',  'titre' => 'Encaissement', 'down' => $m['down'],    'fails' => $m['fails'],
                                     'prevu' => true, 'aide' => 'Vos clients paient avec ce réseau — état déduit des paiements réels'],
                                    ['canal' => 'out', 'titre' => 'Versement',    'down' => $m['outDown'], 'fails' => $m['outFails'],
                                     'prevu' => $m['outSupported'], 'aide' => 'Retraits et envois vers ce réseau — sondé automatiquement'],
                                ] as $k)
                                    <div class="mt-2 flex items-center justify-between gap-3 rounded-xl bg-ink/[0.03] px-3 py-2">
                                        <div class="min-w-0">
                                            <p class="flex flex-wrap items-center gap-1.5 text-xs">
                                                <span class="text-ink/70">{{ $k['titre'] }}</span>
                                                @if (! $k['prevu'])
                                                    <span class="rounded-full bg-ink/10 px-2 py-0.5 text-[11px] text-ink/50">Non pris en charge</span>
                                                @elseif ($k['down'])
                                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] text-red-600">● Coupé</span>
                                                @else
                                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] text-green-700">● Actif</span>
                                                @endif
                                                @if ($k['prevu'] && $k['fails'])
                                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] text-amber-700">{{ $k['fails'] }} échec(s) récents</span>
                                                @endif
                                                @if ($k['canal'] === 'out' && $k['prevu'] && ! empty($m['sonde']['le']))
                                                    <span class="text-[11px] text-ink/35">sondé à {{ \Illuminate\Support\Str::substr($m['sonde']['le'], 11, 5) }}</span>
                                                @endif
                                            </p>
                                            <p class="mt-0.5 truncate text-[11px] text-ink/40">
                                                @if (! $k['prevu'])
                                                    Ce réseau encaisse, mais l’opérateur n’offre aucun retrait dessus.
                                                @else
                                                    {{ $k['aide'] }}
                                                @endif
                                            </p>
                                        </div>
                                        @if ($k['prevu'])
                                            <form method="POST" action="{{ route('admin.operators.toggle') }}" class="shrink-0"
                                                  @if (! $k['down']) onsubmit="return confirm('Couper {{ $k['titre'] }} de {{ $m['name'] }} pour tous les marchands ? Ils recevront un mail.')" @endif>
                                                @csrf
                                                <input type="hidden" name="code" value="{{ $m['code'] }}">
                                                <input type="hidden" name="canal" value="{{ $k['canal'] }}">
                                                <input type="hidden" name="down" value="{{ $k['down'] ? 0 : 1 }}">
                                                @if ($k['down'])
                                                    <button class="rounded-full bg-ink px-4 py-1.5 text-xs text-brand-50 transition-colors hover:bg-brand-500">Rétablir</button>
                                                @else
                                                    <button class="rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs text-red-600 hover:bg-red-100">Couper</button>
                                                @endif
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                            <svg class="mx-auto mb-2 h-6 w-6 text-ink/25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                            Aucun moyen configuré.
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
