@php
    use App\Http\Controllers\Admin\TransactionController as TC;
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $typeLabel = fn ($t) => TC::TYPE_LABELS[$t ?? 'payment'] ?? 'Paiement';
    $tone = ['completed' => ['Réussi', 'green'], 'pending' => ['En attente', 'amber'], 'failed' => ['Échoué', 'red'], 'cancelled' => ['Annulé', 'muted']];
    $countries = collect(config('operators.countries'))->pluck('name', 'code');
    $types = ['payment' => 'Paiement', 'deposit' => 'Recharge', 'payout' => 'Retrait', 'transfer' => 'Transfert', 'transfer_out' => 'Envoi', 'transfer_in' => 'Reçu', 'savings_in' => 'Épargne (dépôt)', 'savings_out' => 'Épargne (retrait)', 'adjustment' => 'Ajustement'];
    $statuses = ['completed' => 'Réussi', 'pending' => 'En attente', 'failed' => 'Échoué', 'cancelled' => 'Annulé'];
    $sel = fn ($k, $v) => request($k) === (string) $v ? 'selected' : '';
    $hasFilters = collect(['q','type','status','env','country','merchant','from','to','link'])->contains(fn ($k) => request()->filled($k));
    $cname = fn ($code) => $code ? ($countries[$code] ?? $code) : '—';

    // Rappel de ce qui filtre, en clair, avec une croix pour l'enlever.
    $filterChips = [];
    if (request()->filled('q'))        $filterChips['q']        = 'Recherche : '.request('q');
    if (request()->filled('type'))     $filterChips['type']     = 'Type : '.($types[request('type')] ?? request('type'));
    if (request()->filled('status'))   $filterChips['status']   = 'Statut : '.($statuses[request('status')] ?? request('status'));
    if (request()->filled('env'))      $filterChips['env']      = 'Env : '.(request('env') === 'sandbox' ? 'Test' : 'Live');
    if (request()->filled('country'))  $filterChips['country']  = 'Pays : '.$cname(request('country'));
    if (request()->filled('merchant')) {
        $mSel = collect($merchants)->firstWhere('id', (int) request('merchant'));
        $filterChips['merchant'] = 'Marchand : '.($mSel ? \Illuminate\Support\Str::limit($mSel->business_name ?: $mSel->email, 22) : request('merchant'));
    }
    if (request()->filled('from'))     $filterChips['from']     = 'Du : '.request('from');
    if (request()->filled('to'))       $filterChips['to']       = 'Au : '.request('to');
    if (request()->filled('link'))     $filterChips['link']     = 'Lien : '.request('link');

    $txData = fn ($t) => [
        'ref'      => $t->provider_token ?: '—',
        'type'     => $typeLabel($t->type),
        'method'   => $t->method_name ?: '—',
        'country'  => $t->country ? ($countries[$t->country] ?? $t->country) : '—',
        'env'      => $t->env === 'sandbox' ? 'Test' : 'Live',
        'amount'   => $money($t->amount),
        'fee'      => $money($t->fee),
        'net'      => $money($t->net),
        'status'   => $t->status,
        'credited' => $t->credited ? 'Oui' : 'Non',
        'date'     => $t->created_at->format('d/m/Y à H:i:s'),
        'merchant' => optional($t->user)->business_name ?: optional($t->user)->email ?: '—',
        'cname'    => $t->customer_name ?: '—',
        'cemail'   => $t->customer_email ?: '—',
        'cphone'   => $t->customer_phone ?: '—',
    ];
    $champ = 'w-full rounded-xl border border-ink/15 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-500';
@endphp
<x-layouts.admin title="Transactions">
<div x-data="{ open: false, t: {},
               lbl: { completed:'Réussi', pending:'En attente', failed:'Échoué', cancelled:'Annulé' },
               pill: { completed:'bg-green-100 text-green-700', pending:'bg-amber-100 text-amber-700', failed:'bg-red-100 text-red-600', cancelled:'bg-ink/10 text-ink/50' } }">

    <x-adm.head title="Transactions" :sub="number_format($transactions->total(), 0, ',', ' ').' résultat(s)'"
        icon="M6 9h12l-2.8-3M18 15H6l2.8 3">

    {{-- Les envois d'argent publics ne sont PAS dans cette table : ni marchand,
         ni application, ni solde credite. On le dit ici pour que personne ne
         croie que ce tableau montre tout le flux de la plateforme. --}}
    <a href="{{ route('admin.envois') }}"
       class="mb-5 flex items-center justify-between gap-3 rounded-2xl border border-ink/10 bg-white px-5 py-3.5 transition-colors hover:border-brand-300">
        <span class="min-w-0 text-sm">
            Les <b>envois d'argent publics</b> ne figurent pas ici
            <span class="block text-xs text-ink/45">Transferts sans compte, d'un mobile money vers un autre — ils ont leur propre suivi.</span>
        </span>
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-50 text-ink/40">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
    </a>

        <x-slot:actions>
            @if ($transactions->total() > 0)
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
                   class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Exporter le filtre
                </a>
            @endif
        </x-slot:actions>
    </x-adm.head>

    {{-- ===== Ce que le filtre donne ===== --}}
    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-adm.stat label="Résultats" :value="number_format($sum->c, 0, ',', ' ')" />
        <x-adm.stat label="Volume" :value="$money($sum->amount)" />
        <x-adm.stat label="Commissions" :value="$money($sum->fee)" tone="brand" sub="notre revenu" />
        <x-adm.stat label="Net marchands" :value="$money($sum->net)" />
    </div>

    {{-- ===== Filtres ===== --}}
    <form method="GET" class="mb-4 rounded-[1.5rem] border border-ink/10 bg-white p-4 sm:p-5">
        <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-2">
                <label class="mb-1.5 block text-xs text-ink/50">Recherche</label>
                <input name="q" value="{{ request('q') }}" placeholder="Référence, email, téléphone, nom du client…" class="{{ $champ }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs text-ink/50">Type</label>
                <select name="type" class="{{ $champ }}">
                    <option value="">Tous</option>
                    @foreach ($types as $k => $v)<option value="{{ $k }}" {{ $sel('type', $k) }}>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs text-ink/50">Statut</label>
                <select name="status" class="{{ $champ }}">
                    <option value="">Tous</option>
                    @foreach ($statuses as $k => $v)<option value="{{ $k }}" {{ $sel('status', $k) }}>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs text-ink/50">Environnement</label>
                <select name="env" class="{{ $champ }}">
                    <option value="">Tous</option>
                    <option value="live" {{ $sel('env', 'live') }}>Live</option>
                    <option value="sandbox" {{ $sel('env', 'sandbox') }}>Test</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs text-ink/50">Pays</label>
                <select name="country" class="{{ $champ }}">
                    <option value="">Tous</option>
                    @foreach ($countries as $code => $name)<option value="{{ $code }}" {{ $sel('country', $code) }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs text-ink/50">Marchand</label>
                <select name="merchant" class="{{ $champ }}">
                    <option value="">Tous</option>
                    @foreach ($merchants as $m)<option value="{{ $m->id }}" {{ $sel('merchant', $m->id) }}>{{ \Illuminate\Support\Str::limit($m->business_name ?: $m->email, 24) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs text-ink/50">Du</label>
                <input type="date" name="from" value="{{ request('from') }}" class="{{ $champ }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs text-ink/50">Au</label>
                <input type="date" name="to" value="{{ request('to') }}" class="{{ $champ }}">
            </div>
        </div>

        @if (request()->filled('link'))<input type="hidden" name="link" value="{{ request('link') }}">@endif

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button class="rounded-full bg-ink px-6 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Filtrer</button>
            @if ($hasFilters)
                <a href="{{ route('admin.transactions') }}" class="rounded-full border border-ink/15 bg-white px-5 py-2.5 text-sm text-ink/60 transition-colors hover:border-brand-500">Réinitialiser</a>
            @endif
        </div>
    </form>

    @if (! empty($filterChips))
        <div class="mb-4 flex flex-wrap items-center gap-2">
            @foreach ($filterChips as $key => $label)
                <span class="inline-flex items-center gap-2 rounded-full bg-ink/[0.06] px-3 py-1.5 text-xs text-ink/70">
                    {{ $label }}
                    <a href="{{ request()->fullUrlWithQuery([$key => null]) }}" class="text-ink/35 transition-colors hover:text-ink" aria-label="Retirer ce filtre">✕</a>
                </span>
            @endforeach
        </div>
    @endif

    {{-- ===== La liste ===== --}}
    @if ($transactions->count())
        <div class="overflow-x-auto rounded-[1.5rem] border border-ink/10 bg-white">
            <table class="w-full min-w-[880px] text-sm">
                <thead class="border-b border-ink/10 bg-brand-50/60 text-left text-xs text-ink/45">
                    <tr>
                        <th class="px-5 py-3 font-normal">Date</th>
                        <th class="px-3 py-3 font-normal">Marchand</th>
                        <th class="px-3 py-3 font-normal">Type</th>
                        <th class="px-3 py-3 font-normal">Moyen</th>
                        <th class="px-3 py-3 font-normal">Pays</th>
                        <th class="px-3 py-3 text-right font-normal">Montant</th>
                        <th class="px-3 py-3 text-right font-normal">Frais</th>
                        <th class="px-3 py-3 text-right font-normal">Net</th>
                        <th class="px-5 py-3 font-normal">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $t)
                        @php [$sl, $st] = $tone[$t->status] ?? ['—', 'muted']; @endphp
                        <tr class="group cursor-pointer border-t border-ink/5 transition-colors hover:bg-brand-50/50" x-on:click="t = @js($txData($t)); open = true">
                            <td class="whitespace-nowrap px-5 py-3 text-ink/55">
                                {{ $t->created_at->format('d/m/y') }}
                                <span class="text-ink/35">{{ $t->created_at->format('H:i') }}</span>
                            </td>
                            <td class="px-3 py-3"><span class="block max-w-[160px] truncate">{{ optional($t->user)->business_name ?: optional($t->user)->email ?: '—' }}</span></td>
                            <td class="px-3 py-3">
                                {{ $typeLabel($t->type) }}
                                @if ($t->env === 'sandbox')<x-adm.badge tone="amber" class="ml-1">Test</x-adm.badge>@endif
                            </td>
                            <td class="px-3 py-3 text-ink/55">{{ $t->method_name ?: '—' }}</td>
                            <td class="px-3 py-3 text-ink/55">{{ $t->country ? ($countries[$t->country] ?? $t->country) : '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">{{ $money($t->amount) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right text-brand-500">{{ $money($t->fee) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right text-ink/55">{{ $money($t->net) }}</td>
                            <td class="px-5 py-3"><x-adm.badge :tone="$st">{{ $sl }}</x-adm.badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="mt-5">{{ $transactions->onEachSide(1)->links() }}</div>
        @endif
    @else
        <x-adm.empty :title="$hasFilters ? 'Aucun résultat pour ce filtre.' : 'Aucune transaction pour le moment.'">
            @if ($hasFilters)
                <a href="{{ route('admin.transactions') }}" class="mt-4 inline-block rounded-full border border-ink/15 bg-white px-5 py-2.5 text-sm transition-colors hover:border-brand-500">Réinitialiser</a>
            @endif
        </x-adm.empty>
    @endif

    {{-- ===== Fiche d'une transaction ===== --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="open=false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="open=false">
            <div class="mx-auto max-h-[90vh] w-full max-w-md overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm sm:p-7" x-on:click.stop>
                <div class="text-center">
                    <p class="text-xs text-ink/45" x-text="t.type"></p>
                    <p class="mt-1.5 text-3xl tracking-tight" x-text="t.amount"></p>
                    <span class="mt-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs" x-bind:class="pill[t.status] || 'bg-ink/10 text-ink/50'">
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span><span x-text="lbl[t.status] || t.status"></span>
                    </span>
                </div>
                <div class="mt-6 overflow-hidden rounded-3xl border border-ink/10 bg-white text-sm">
                    <template x-for="row in [['Marchand',t.merchant],['Moyen',t.method],['Pays',t.country],['Environnement',t.env],['Frais (revenu)',t.fee],['Net',t.net],['Crédité',t.credited],['Date',t.date],['Client',t.cname],['Email',t.cemail],['Téléphone',t.cphone],['Référence',t.ref]]" :key="row[0]">
                        <div class="flex items-center justify-between gap-3 border-b border-ink/5 px-4 py-2.5 last:border-0">
                            <span class="shrink-0 text-ink/45" x-text="row[0]"></span>
                            <span class="min-w-0 truncate text-right" x-text="row[1]"></span>
                        </div>
                    </template>
                </div>
                <button type="button" x-on:click="open=false" class="mt-5 w-full rounded-full bg-ink px-4 py-3.5 text-sm text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>
</x-layouts.admin>
