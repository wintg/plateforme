@php
    use App\Http\Controllers\Admin\TransactionController as TC;
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $typeLabel = fn ($t) => TC::TYPE_LABELS[$t ?? 'payment'] ?? 'Paiement';
    $periods = ['today' => "Aujourd'hui", '7' => '7 jours', '30' => '30 jours', 'all' => 'Tout'];
@endphp
<x-layouts.admin title="Tableau de bord">

    {{-- ===================== TITRE + PÉRIODE ===================== --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl tracking-tight">Vue d'ensemble</h1>
            <p class="mt-1 text-sm text-ink/50">{{ $periods[$period] ?? 'Période' }} · transactions réelles uniquement</p>
        </div>
        <div class="flex gap-1 rounded-full border border-ink/10 bg-white p-1 text-sm">
            @foreach ($periods as $k => $lbl)
                <a href="{{ route('admin.dashboard', ['period' => $k]) }}"
                   class="rounded-full px-3.5 py-1.5 transition-colors {{ $period === $k ? 'bg-ink text-brand-50' : 'text-ink/55 hover:bg-brand-50 hover:text-ink' }}">{{ $lbl }}</a>
            @endforeach
        </div>
    </div>

    @php $txLink = fn ($extra) => route('admin.transactions', array_filter(array_merge(['env' => 'live', 'from' => $from], $extra))); @endphp

    {{-- ===================== L'ESSENTIEL ===================== --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-[1.1fr,1fr]">

        {{-- Ce que la plateforme a gagné --}}
        <a href="{{ $txLink(['status' => 'completed']) }}" class="group rounded-[1.75rem] bg-ink p-6 text-brand-50 transition-colors hover:bg-coal sm:p-7">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm text-brand-50/55">Revenu — commissions et frais</p>
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/10 transition-transform group-hover:rotate-45">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <p class="mt-4 text-4xl tracking-tight text-brand-300 sm:text-5xl">{{ $money($stats['revenu_total']) }}</p>

            {{-- Deux canaux distincts : les commissions marchandes et les frais
                 des envois publics. Les confondre sans le dire donnerait un
                 chiffre juste mais illisible. --}}
            <p class="mt-2 text-[11px] text-brand-50/45">
                Marchands {{ $money($stats['revenue']) }}
                <span class="px-1 opacity-40">·</span>
                Envois d’argent {{ $money($stats['envois_frais']) }}
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-white/[0.07] px-4 py-3">
                    <p class="text-[11px] text-brand-50/50">Volume encaissé</p>
                    <p class="mt-0.5 text-base tracking-tight">{{ $money($stats['volume_payin']) }}</p>
                </div>
                <div class="rounded-2xl bg-white/[0.07] px-4 py-3">
                    <p class="text-[11px] text-brand-50/50">Transactions réussies</p>
                    <p class="mt-0.5 text-base tracking-tight">{{ number_format($stats['tx_completed'], 0, ',', ' ') }}</p>
                </div>
            </div>

            @if ($stats['test_count'])
                <p class="mt-3 text-[11px] text-brand-50/35">
                    + {{ number_format($stats['test_count'], 0, ',', ' ') }} transaction(s) de test, exclues de ces chiffres.
                </p>
            @endif
        </a>

        {{-- Ce que la plateforme détient --}}
        <div class="rounded-[1.75rem] border border-ink/10 bg-white p-6 sm:p-7">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg">Solde plateforme</h2>
                    <p class="mt-0.5 text-sm text-ink/50">Chez notre partenaire de paiement</p>
                </div>
                <a href="{{ route('admin.treasury') }}" class="shrink-0 rounded-full bg-brand-50 px-3.5 py-1.5 text-xs transition-colors hover:bg-ink hover:text-brand-50">Trésorerie</a>
            </div>

            @if ($balance['ok'] && ! empty($balance['balances']))
                <div class="mt-5 grid grid-cols-2 gap-2.5">
                    @foreach ($balance['balances'] as $pays => $val)
                        <div class="rounded-2xl bg-brand-50 px-4 py-3">
                            <p class="text-[11px] text-ink/45">{{ $pays ?: 'Total' }}</p>
                            <p class="mt-0.5 text-base tracking-tight">{{ is_numeric($val) ? $money($val) : $val }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-5 rounded-2xl bg-amber-50 px-4 py-3.5 text-sm text-amber-700">
                    {{ $balance['error'] ?? 'Solde indisponible.' }}
                    <span class="mt-1 block text-xs text-amber-700/70">Vérifiez les clés <b>live</b> dans Paramètres.</span>
                </div>
            @endif
        </div>
    </div>

    {{-- ===================== CE QUI DEMANDE DE L'ATTENTION ===================== --}}
    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
        @php
            $cartes = [
                ['En attente',      number_format($stats['pending'], 0, ',', ' '),         'text-amber-600', $txLink(['status' => 'pending'])],
                ['Échecs',          number_format($stats['failed'], 0, ',', ' '),          'text-red-500',   $txLink(['status' => 'failed'])],
                ['KYC en attente',  (string) $stats['kyc_pending'],                        $stats['kyc_pending'] ? 'text-amber-600' : 'text-ink', route('admin.kyc')],
                ['Marchands',       $stats['merchants'].' <span class="text-sm text-ink/40">· '.$stats['merchants_blocked'].' bloqué(s)</span>', 'text-ink', route('admin.merchants')],
                // Encaissé sans avoir pu verser : quelqu'un attend son argent.
                // Cette carte reste rouge tant que le dossier n'est pas soldé.
                ['Envois à rembourser', (string) $stats['envois_bloques'],                 $stats['envois_bloques'] ? 'text-red-500' : 'text-ink', route('admin.envois')],
            ];
        @endphp
        @foreach ($cartes as [$libelle, $valeur, $couleur, $href])
            <a href="{{ $href }}" class="rounded-[1.5rem] border border-ink/10 bg-white p-5 transition-colors hover:border-brand-300">
                <p class="text-xs text-ink/50">{{ $libelle }}</p>
                <p class="mt-1 text-2xl tracking-tight {{ $couleur }}">{!! $valeur !!}</p>
            </a>
        @endforeach
    </div>

    {{-- ===================== DÉTAIL ===================== --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">

        {{-- Ventilation par type --}}
        <div class="overflow-hidden rounded-[1.75rem] border border-ink/10 bg-white">
            <div class="border-b border-ink/10 px-6 py-4">
                <h2 class="text-lg">Ventilation par type</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[420px] text-sm">
                    <thead class="text-left text-xs text-ink/45">
                        <tr>
                            <th class="px-6 py-3">Type</th>
                            <th class="px-3 py-3 text-right">Nb</th>
                            <th class="px-3 py-3 text-right">Volume</th>
                            <th class="px-6 py-3 text-right">Commissions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($byType as $r)
                            <tr class="border-t border-ink/5 transition-colors hover:bg-brand-50/60">
                                <td class="px-6 py-3">{{ $typeLabel($r->type) }}</td>
                                <td class="px-3 py-3 text-right text-ink/55">{{ number_format($r->c, 0, ',', ' ') }}</td>
                                <td class="px-3 py-3 text-right">{{ $money($r->amount) }}</td>
                                <td class="px-6 py-3 text-right text-brand-500">{{ $money($r->fee) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-ink/45">Aucune transaction sur la période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Top marchands --}}
        <div class="overflow-hidden rounded-[1.75rem] border border-ink/10 bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-ink/10 px-6 py-4">
                <h2 class="text-lg">Top marchands</h2>
                <span class="text-xs text-ink/40">volume · commissions</span>
            </div>
            <div>
                @forelse ($topMerchants as $m)
                    <a href="{{ route('admin.merchants.show', $m->user_id) }}"
                       class="flex items-center gap-3 border-b border-ink/5 px-6 py-3.5 text-sm transition-colors last:border-0 hover:bg-brand-50/60">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-50 text-xs uppercase text-ink/50">{{ mb_substr($m->name, 0, 1) }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ $m->name }}</span>
                        <span class="shrink-0 text-right">
                            <span class="block text-ink/50">{{ $money($m->volume) }}</span>
                            <span class="block text-brand-500">{{ $money($m->fees) }}</span>
                        </span>
                    </a>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-ink/45">Aucune donnée sur la période.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ===================== ENVOIS D'ARGENT ===================== --}}
    <div class="mt-4 overflow-hidden rounded-[1.75rem] border border-ink/10 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink/10 px-6 py-4">
            <div>
                <h2 class="text-lg">Envois d’argent</h2>
                <p class="mt-0.5 text-sm text-ink/50">Transferts publics, sans compte — sur la même période</p>
            </div>
            <a href="{{ route('admin.envois') }}" class="shrink-0 rounded-full bg-brand-50 px-3.5 py-1.5 text-xs transition-colors hover:bg-ink hover:text-brand-50">Tout voir</a>
        </div>

        <div class="grid grid-cols-2 divide-ink/10 border-b border-ink/10 sm:grid-cols-4 sm:divide-x">
            @foreach ([
                ['Envois aboutis', number_format($stats['envois_count'], 0, ',', ' '), 'text-ink'],
                ['Volume',         $money($stats['envois_volume']),                    'text-ink'],
                ['Frais perçus',   $money($stats['envois_frais']),                     'text-brand-500'],
                ['Échecs',         number_format($stats['envois_echecs'], 0, ',', ' '), $stats['envois_echecs'] ? 'text-ink/55' : 'text-ink/40'],
            ] as [$lib, $val, $ton])
                <div class="px-6 py-4">
                    <p class="text-xs text-ink/50">{{ $lib }}</p>
                    <p class="mt-0.5 text-xl tracking-tight {{ $ton }}">{{ $val }}</p>
                </div>
            @endforeach
        </div>

        @if ($stats['envois_encours'])
            <p class="border-b border-ink/10 bg-amber-50 px-6 py-2.5 text-xs text-amber-700">
                {{ $stats['envois_encours'] }} envoi(s) en cours de traitement.
            </p>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full min-w-[420px] text-sm">
                <thead class="text-left text-xs text-ink/45">
                    <tr>
                        <th class="px-6 py-3">Trajet</th>
                        <th class="px-3 py-3 text-right">Nb</th>
                        <th class="px-3 py-3 text-right">Volume</th>
                        <th class="px-6 py-3 text-right">Frais</th>
                    </tr>
                </thead>
                <tbody>
                    @php $nomPays = collect(config('operators.countries'))->pluck('name', 'code'); @endphp
                    @forelse ($envoisTrajets as $t)
                        <tr class="border-t border-ink/5 transition-colors hover:bg-brand-50/60">
                            <td class="px-6 py-3">
                                {{ $nomPays[$t->de] ?? $t->de }}
                                <span class="px-1 text-ink/30">→</span>
                                {{ $nomPays[$t->vers] ?? $t->vers }}
                            </td>
                            <td class="px-3 py-3 text-right text-ink/55">{{ number_format($t->c, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right">{{ $money($t->volume) }}</td>
                            <td class="px-6 py-3 text-right text-brand-500">{{ $money($t->frais) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-ink/45">Aucun envoi abouti sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================== RACCOURCIS ===================== --}}
    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        @foreach ([
            ['admin.clients',   'Clients uniques', number_format($stats['clients'], 0, ',', ' ')],
            ['admin.operators', 'Opérateurs',      'Configurer'],
            ['admin.db',        'Base de données', 'Explorer'],
        ] as [$route, $libelle, $valeur])
            <a href="{{ route($route) }}" class="flex items-center justify-between gap-3 rounded-[1.5rem] border border-ink/10 bg-white px-5 py-4 transition-colors hover:border-brand-300">
                <div class="min-w-0">
                    <p class="text-xs text-ink/50">{{ $libelle }}</p>
                    <p class="mt-0.5 truncate text-base tracking-tight">{{ $valeur }}</p>
                </div>
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-50 text-ink/40">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </a>
        @endforeach
    </div>

</x-layouts.admin>
