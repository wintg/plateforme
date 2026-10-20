@php
    use App\Http\Controllers\Admin\TransactionController as TC;
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $typeLabel = fn ($t) => TC::TYPE_LABELS[$t ?? 'payment'] ?? 'Paiement';

    // Map code pays → nom lisible
    $countryNames = collect(config('operators.countries'))->pluck('name', 'code')->all();
    $countryName = fn ($code) => $countryNames[$code] ?? ($code ?: '—');

    // Synthèse (stat-cards)
    $sumPd   = collect($countries)->sum(fn ($c) => $c['pd'] ?? 0);
    $hasPd   = collect($countries)->contains(fn ($c) => $c['pd'] !== null);
    $sumDue  = collect($countries)->sum(fn ($c) => $c['due'] ?? 0);
    $netCover = $sumPd - $sumDue;
    $pendingCount = is_countable($pending) ? count($pending) : $pending->count();
    $pendingSum   = collect($pending)->sum('amount');
@endphp
<x-layouts.admin title="Trésorerie">
  <div x-data="{ move: false }">
    <x-adm.head title="Trésorerie" :sub="'Soldes du prestataire et opérations à réconcilier'" icon="M3 8h18v10H3zM3 8l3-3h12l3 3M8 13h3">
        <x-slot:actions>
            <button x-on:click="move = true"
                class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-5 py-2 text-sm text-red-600 transition-colors hover:bg-red-100">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M8 7h11m0 0-3-3m3 3-3 3M16 17H5m0 0 3-3m-3 3 3 3" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Rééquilibrer
        </button>
        </x-slot:actions>
    </x-adm.head>

    @if (! ($balance['ok'] ?? false))
        <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">Solde du prestataire indisponible : {{ $balance['error'] ?? 'clés live manquantes' }}. La réconciliation affiche uniquement les engagements marchands.</div>
    @endif

    {{-- Synthèse --}}
    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
            <p class="text-xs text-ink/50">Σ Solde disponible</p>
            <p class="mt-1 text-lg tracking-tight">{{ $hasPd ? $money($sumPd) : '—' }}</p>
        </div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
            <p class="text-xs text-ink/50">Σ Engagements marchands</p>
            <p class="mt-1 text-lg tracking-tight text-ink/70">{{ $money($sumDue) }}</p>
        </div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
            <p class="text-xs text-ink/50">Couverture nette globale</p>
            @if (! $hasPd)
                <p class="mt-1 text-lg tracking-tight text-ink/40">—</p>
            @elseif ($netCover >= 0)
                <p class="mt-1 text-lg tracking-tight text-green-600">+{{ $money($netCover) }}</p>
            @else
                <p class="mt-1 text-lg tracking-tight text-red-500">{{ $money($netCover) }}</p>
            @endif
        </div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
            <p class="text-xs text-ink/50">En attente</p>
            <p class="mt-1 text-lg tracking-tight">{{ $pendingCount }}<span class="text-sm text-ink/40"> op.</span></p>
            <p class="text-xs text-ink/45">{{ $money($pendingSum) }}</p>
        </div>
    </div>

    {{-- Réconciliation par pays --}}
    <div class="mt-6 overflow-x-auto rounded-[1.5rem] border border-ink/10 bg-white">
        <table class="w-full min-w-[720px] text-sm">
            <thead class="border-b border-ink/10 bg-brand-50/60 text-left text-xs text-ink/45"><tr>
                <th class="px-4 py-3 font-normal">Pays</th>
                <th class="px-4 py-3 text-right font-normal">Solde disponible</th>
                <th class="px-4 py-3 text-right font-normal">Engagements marchands</th>
                <th class="px-4 py-3 text-right font-normal">Couverture</th>
                <th class="px-4 py-3 font-normal">Compte</th>
            </tr></thead>
            <tbody>
                @foreach ($countries as $c)
                    @php $cover = $c['pd'] !== null ? $c['pd'] - $c['due'] : null; @endphp
                    <tr class="border-t border-ink/5 transition-colors hover:bg-brand-50/50">
                        <td class="px-4 py-2.5">{{ $c['name'] }}</td>
                        <td class="px-4 py-2.5 text-right">
                            @if ($c['pd'] !== null)
                                {{ number_format($c['pd'], 0, ',', ' ') }}
                                <span class="text-xs text-ink/40">{{ $c['currency'] ?: 'FCFA' }}</span>
                            @else
                                <span class="text-ink/35">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-right text-ink/60">{{ $money($c['due']) }}</td>
                        <td class="px-4 py-2.5 text-right">
                            @if ($cover === null)<span class="text-ink/40">—</span>
                            @elseif ($cover >= 0)<span class="text-green-600">+{{ $money($cover) }}</span>
                            @else<span class="text-red-500">{{ $money($cover) }}</span>@endif
                        </td>
                        <td class="px-4 py-2.5 font-mono text-[11px] text-ink/45">{{ $c['account'] ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if (! empty($extras))
        <div class="mt-3 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <p class="text-sm">Autres comptes du prestataire</p>
            <p class="mt-0.5 text-xs text-ink/45">Hors des sept pays : anciens comptes, non rattachés à un solde marchand.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($extras as $e)
                    <span class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-4 py-2 text-sm">
                        <span class="text-ink/50">{{ $e['label'] }}</span>
                        {{ number_format($e['amount'], 0, ',', ' ') }}
                        <span class="text-xs text-ink/40">{{ $e['currency'] ?: '' }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    <p class="mt-2 text-xs text-ink/40">Couverture = solde disponible du pays − engagements marchands. Un chiffre négatif = risque de découvert (retraits pourraient échouer).</p>

    {{-- Décaissements / transferts en attente --}}
    <div class="mt-6 overflow-x-auto rounded-[1.5rem] border border-ink/10 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 p-4">
            <div>
                <h2 class="text-lg">Décaissements &amp; transferts en attente</h2>
                <p class="mt-0.5 text-xs text-ink/40">Vérifie les retraits « en attente » et met à jour leur statut (auto toutes les 2 min).</p>
            </div>
            <form method="POST" action="{{ route('admin.treasury.reconcile') }}">
                @csrf
                <button class="inline-flex items-center gap-1.5 rounded-full border border-ink/15 bg-white px-4 py-2 text-sm transition-colors hover:bg-brand-50">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M20 11a8 8 0 1 0-.7 3.3M20 5v6h-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Rafraîchir les statuts
                </button>
            </form>
        </div>
        <table class="w-full min-w-[720px] text-sm">
            <thead class="border-b border-ink/10 bg-brand-50/60 text-left text-xs text-ink/45"><tr>
                <th class="px-4 py-3 font-normal">Date</th>
                <th class="px-4 py-3 font-normal">Marchand</th>
                <th class="px-4 py-3 font-normal">Type</th>
                <th class="px-4 py-3 font-normal">Pays</th>
                <th class="px-4 py-3 text-right font-normal">Montant</th>
                <th class="px-4 py-3 font-normal">Référence</th>
            </tr></thead>
            <tbody>
                @forelse ($pending as $t)
                    <tr class="border-t border-ink/5 transition-colors hover:bg-brand-50/50">
                        <td class="whitespace-nowrap px-4 py-2.5 text-ink/60">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-2.5"><span class="block max-w-[160px] truncate">{{ optional($t->user)->business_name ?: optional($t->user)->email ?: '—' }}</span></td>
                        <td class="px-4 py-2.5">{{ $typeLabel($t->type) }}</td>
                        <td class="px-4 py-2.5">{{ $countryName($t->country) }}</td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ $money($t->amount) }}</td>
                        <td class="px-4 py-2.5 font-mono text-[11px] text-ink/45">{{ \Illuminate\Support\Str::limit($t->provider_token, 18) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-4">
                        <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mx-auto mb-2 h-8 w-8 text-ink/30"><path d="M9 12l2 2 4-4M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Aucun décaissement en attente.
                        </div>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modale rééquilibrage --}}
    <div x-show="move" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="move=false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="move=false">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <h2 class="text-lg">Rééquilibrage compte-à-compte</h2>
                <p class="mt-1 text-sm text-ink/60">Transfert compte-à-compte entre deux pays. <b class="text-red-600">Déplace de l'argent réel.</b></p>
                <form method="POST" action="{{ route('admin.treasury.rebalance') }}" class="mt-4 space-y-3" onsubmit="return confirm('Confirmer le transfert ? Cette opération déplace de l\'argent réel.')">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <select name="from" required class="rounded-xl border border-ink/15 bg-white px-3 py-3 text-sm outline-none focus:border-brand-500">
                            <option value="">Depuis…</option>
                            @foreach ($countries as $c)@if ($c['account'])<option value="{{ $c['code'] }}">{{ $c['name'] }}</option>@endif @endforeach
                        </select>
                        <select name="to" required class="rounded-xl border border-ink/15 bg-white px-3 py-3 text-sm outline-none focus:border-brand-500">
                            <option value="">Vers…</option>
                            @foreach ($countries as $c)@if ($c['account'])<option value="{{ $c['code'] }}">{{ $c['name'] }}</option>@endif @endforeach
                        </select>
                    </div>
                    <input type="number" name="amount" min="100" max="100000000" required placeholder="Montant (FCFA)" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                    <div class="flex gap-2 pt-1">
                        <button type="button" x-on:click="move=false" class="flex-1 rounded-full border border-ink/15 bg-white px-4 py-3 text-sm hover:bg-brand-50">Annuler</button>
                        <button class="flex-1 rounded-full border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600 hover:bg-red-100">Transférer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
  </div>
</x-layouts.admin>
