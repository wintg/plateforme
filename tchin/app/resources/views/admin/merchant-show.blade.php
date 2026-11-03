@php
    use App\Http\Controllers\Admin\TransactionController as TC;
    use Illuminate\Support\Str;
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $typeLabel = fn ($t) => TC::TYPE_LABELS[$t ?? 'payment'] ?? 'Paiement';
    $kyc = $user->kyc_status ?? 'none';
    $kycBadge = [
        'approved' => ['Vérifié', 'bg-green-100 text-green-700'],
        'pending'  => ['En attente', 'bg-amber-100 text-amber-700'],
        'rejected' => ['Rejeté', 'bg-red-100 text-red-600'],
        'none'     => ['Non vérifié', 'bg-ink/10 text-ink/50'],
    ];
    [$kl, $kc] = $kycBadge[$kyc] ?? $kycBadge['none'];
    $countryNames = collect(config('operators.countries'))->pluck('name', 'code');
    $txBadge = [
        'completed' => 'bg-green-100 text-green-700', 'pending' => 'bg-amber-100 text-amber-700',
        'failed' => 'bg-red-100 text-red-600', 'cancelled' => 'bg-ink/10 text-ink/50',
    ];
    $balByCode = $balances->keyBy('country');
@endphp
<x-layouts.admin :title="$user->business_name ?: 'Marchand'">
  <div x-data="{ rename: false, adjust: false, aDir: 'credit', aCountry: '{{ optional($balances->first())?->country ?? 'TG' }}' }">

    {{-- Fil d'ariane --}}
    <div class="flex items-center gap-2 text-sm text-ink/50">
        <a href="{{ route('admin.merchants') }}" class="grid h-8 w-8 place-items-center rounded-full bg-ink/5 hover:bg-ink/10"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
        <span>Marchands</span>
    </div>

    {{-- En-tête --}}
    <div class="mt-3 flex flex-wrap items-start justify-between gap-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
        <div class="flex min-w-0 items-start gap-4">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-50 text-xl uppercase text-ink/45">{{ mb_substr($user->business_name ?: $user->email, 0, 1) }}</span>
            <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl tracking-tight">{{ $user->business_name ?: '(sans nom)' }}</h1>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] {{ $kc }}">{{ $kl }}</span>
                @if ($user->blocked)<span class="rounded-full bg-red-600 px-2.5 py-0.5 text-[11px] text-white">Bloqué</span>@endif
                @if ($user->closed_at)<span class="rounded-full bg-ink px-2.5 py-0.5 text-[11px] text-brand-50" title="Adresse d'origine : {{ $user->closed_email }}">Supprimé par le marchand le {{ $user->closed_at->format('d/m/Y') }} · conservé jusqu'au {{ $user->purge_at?->format('d/m/Y') }}</span>@endif
                @if ($user->partner)<span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] text-amber-800"><x-badge type="partenaire" class="h-3.5 w-3.5" />Partenaire</span>@endif
            </div>
            <p class="mt-1 text-sm text-ink/55">{{ $user->email }} · {{ $user->phone ?: '—' }}</p>
            <p class="mt-0.5 text-xs text-ink/40">
                Inscrit le {{ $user->created_at?->format('d/m/Y') }} ·
                Email {{ $user->email_verified_at ? 'vérifié' : 'non vérifié' }} · ID #{{ $user->id }}
            </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            {{-- Action ARGENT : accentuée --}}
            <button x-on:click="adjust = true" class="inline-flex items-center gap-2 rounded-full bg-brand-500 px-5 py-2 text-sm text-white shadow-soft hover:brightness-105">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 3v18M8 7h6a2.5 2.5 0 010 5H9a2.5 2.5 0 000 5h7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Ajuster un solde
            </button>
            {{-- Actions neutres --}}
            <button x-on:click="rename = true" class="rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">Renommer</button>
            {{-- Le sceau doré, à côté de son nom dans son espace. --}}
            <form method="POST" action="{{ route('admin.merchants.partner', $user->id) }}">
                @csrf
                <button class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">
                    <x-badge type="partenaire" class="h-4 w-4" />
                    {{ $user->partner ? 'Retirer le sceau partenaire' : 'Marquer partenaire' }}
                </button>
            </form>
            @unless ($user->blocked)
                <form method="POST" action="{{ route('admin.merchants.impersonate', $user->id) }}" onsubmit="return confirm('Ouvrir la plateforme avec les yeux de ce marchand ?')">
                    @csrf
                    <button class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        Voir son compte
                    </button>
                </form>
            @endunless
            @if ($user->blocked)
                <form method="POST" action="{{ route('admin.merchants.unblock', $user->id) }}">@csrf<button class="rounded-full bg-ink px-4 py-2 text-sm text-brand-50 hover:bg-coal">Débloquer</button></form>
            @else
                <form method="POST" action="{{ route('admin.merchants.block', $user->id) }}" onsubmit="return confirm('Bloquer ce compte ? Le marchand ne verra plus que Letou.')" class="flex items-center gap-2">@csrf<input name="motif" maxlength="500" placeholder="Raison (Letou l’expliquera au marchand)" class="w-64 rounded-full border border-ink/15 px-4 py-2 text-sm"><button class="rounded-full border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-600 hover:bg-red-100">Bloquer</button></form>
            @endif
        </div>
    </div>

    {{-- Stats --}}
    <div class="mt-4 grid grid-cols-2 gap-2 lg:grid-cols-4">
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4"><p class="text-xs text-ink/50">Solde global</p><p class="mt-0.5 text-xl tracking-tight">{{ $money($user->balance) }}</p></div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4"><p class="text-xs text-ink/50">Volume encaissé</p><p class="mt-0.5 text-xl tracking-tight">{{ $money($payinVolume) }}</p></div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4"><p class="text-xs text-ink/50">Commissions générées</p><p class="mt-0.5 text-xl tracking-tight text-brand-500">{{ $money($feesGenerated) }}</p></div>
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4"><p class="text-xs text-ink/50">Volume retiré</p><p class="mt-0.5 text-xl tracking-tight">{{ $money($payoutVolume) }}</p></div>
    </div>

    {{-- Le nom d'utilisateur (Tchin ID) : le marchand le choisit, l'équipe peut le changer. --}}
    <form method="POST" action="{{ route('admin.merchants.username', $user->id) }}"
          class="mt-4 flex flex-wrap items-end gap-3 rounded-[1.5rem] border border-ink/10 bg-white p-5">
        @csrf
        <div class="min-w-0 flex-1">
            <p class="text-xs text-ink/50">Nom d’utilisateur · Tchin ID</p>
            <div class="mt-1.5 flex items-center rounded-2xl border border-ink/15 bg-brand-50/60 focus-within:border-brand-500">
                <input name="username" value="{{ old('username', $user->username) }}" maxlength="30" placeholder="Pas encore choisi"
                       autocapitalize="none" spellcheck="false"
                       class="min-w-0 flex-1 rounded-2xl bg-transparent px-4 py-2.5 text-sm outline-none">
                <span class="shrink-0 pr-4 text-sm text-ink/40">{{ \App\Support\NomUtilisateur::DOMAINE }}</span>
            </div>
            @if ($errors->has('username'))<p class="mt-1.5 text-xs text-red-600">{{ $errors->first('username') }}</p>@endif
        </div>
        <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
    </form>

    {{-- Frais personnalisés : vides = le tarif normal (page Tarifs). --}}
    @php
        $fpMm = $fraisPerso['depot_mobile_money'] ?? null;
        $fpCr = $fraisPerso['depot_crypto'] ?? null;
        $fpRm = $fraisPerso['retrait_mobile_money'] ?? null;
        $fpRc = $fraisPerso['retrait_crypto'] ?? null;
        $fpNombre = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
    @endphp
    <form method="POST" action="{{ route('admin.merchants.frais', $user->id) }}" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
        @csrf
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-brand-50 text-sm text-brand-500">%</span>
                <p class="text-sm">Frais personnalisés</p>
            </div>
            <span class="text-xs text-ink/35">vide = tarif normal</span>
        </div>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <label class="block">
                <span class="text-xs text-ink/55">Recharge Mobile Money (%)</span>
                <input type="number" name="depot_mobile_money_taux" step="0.001" min="0" max="20" value="{{ $fpNombre($fpMm?->taux) }}" placeholder="taux du réseau"
                       class="mt-1 w-full rounded-2xl border border-ink/15 bg-brand-50/60 px-4 py-2.5 text-sm outline-none focus:border-brand-500 focus:bg-white">
            </label>
            <label class="block">
                <span class="text-xs text-ink/55">Dépôt crypto (%)</span>
                <input type="number" name="depot_crypto_taux" step="0.001" min="0" max="20" value="{{ $fpNombre($fpCr?->taux) }}" placeholder="{{ rtrim(rtrim(number_format(\App\Services\DepotsCrypto::tauxFrais() * 100, 3, '.', ''), '0'), '.') }}"
                       class="mt-1 w-full rounded-2xl border border-ink/15 bg-brand-50/60 px-4 py-2.5 text-sm outline-none focus:border-brand-500 focus:bg-white">
            </label>
            <label class="block">
                <span class="text-xs text-ink/55">Minimum dépôt crypto (TRX)</span>
                <input type="number" name="depot_crypto_minimum" step="0.000001" min="0" max="100" value="{{ $fpNombre($fpCr?->minimum) }}" placeholder="{{ \App\Services\DepotsCrypto::FRAIS_MINIMUM }}"
                       class="mt-1 w-full rounded-2xl border border-ink/15 bg-brand-50/60 px-4 py-2.5 text-sm outline-none focus:border-brand-500 focus:bg-white">
            </label>
            <label class="block">
                <span class="text-xs text-ink/55">Retrait Mobile Money (%)</span>
                <input type="number" name="retrait_mobile_money_taux" step="0.001" min="0" max="20" value="{{ $fpNombre($fpRm?->taux) }}" placeholder="grille normale"
                       class="mt-1 w-full rounded-2xl border border-ink/15 bg-brand-50/60 px-4 py-2.5 text-sm outline-none focus:border-brand-500 focus:bg-white">
            </label>
            <label class="block">
                <span class="text-xs text-ink/55">Retrait crypto (%)</span>
                <input type="number" name="retrait_crypto_taux" step="0.001" min="0" max="20" value="{{ $fpNombre($fpRc?->taux) }}" placeholder="{{ rtrim(rtrim(number_format(\App\Services\RetraitsCrypto::tauxFrais() * 100, 3, '.', ''), '0'), '.') }}"
                       class="mt-1 w-full rounded-2xl border border-ink/15 bg-brand-50/60 px-4 py-2.5 text-sm outline-none focus:border-brand-500 focus:bg-white">
            </label>
            <label class="block">
                <span class="text-xs text-ink/55">Minimum retrait crypto (TRX)</span>
                <input type="number" name="retrait_crypto_minimum" step="0.000001" min="0" max="100" value="{{ $fpNombre($fpRc?->minimum) }}" placeholder="{{ \App\Services\RetraitsCrypto::FRAIS_MINIMUM }}"
                       class="mt-1 w-full rounded-2xl border border-ink/15 bg-brand-50/60 px-4 py-2.5 text-sm outline-none focus:border-brand-500 focus:bg-white">
            </label>
        </div>
        <div class="mt-2.5 flex justify-end">
            <button class="rounded-full bg-ink px-5 py-2 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer les frais</button>
        </div>
    </form>

    {{-- Note interne : ce que l'équipe doit savoir, invisible du marchand. --}}
    <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5" x-data="{ edit: {{ $user->admin_note ? 'false' : 'false' }} }">
        <form method="POST" action="{{ route('admin.merchants.note', $user->id) }}">
            @csrf
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 place-items-center rounded-xl bg-brand-50 text-brand-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M4 5h16M4 10h16M4 15h10" stroke-linecap="round"/></svg>
                    </span>
                    <p class="text-sm">Note interne</p>
                </div>
                <span class="text-xs text-ink/35">visible seulement ici</span>
            </div>
            <textarea name="admin_note" rows="3" maxlength="2000" placeholder="Contexte, accord commercial, incident, rappel…"
                      class="mt-3 w-full rounded-2xl border border-ink/15 bg-brand-50/60 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:bg-white">{{ $user->admin_note }}</textarea>
            <div class="mt-2.5 flex justify-end">
                <button class="rounded-full bg-ink px-5 py-2 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer la note</button>
            </div>
        </form>
    </div>

    {{-- Soldes par pays --}}
    <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
        <div class="flex items-center justify-between">
            <h2 class="text-lg">Soldes par pays</h2>
            <span class="text-xs text-ink/45">{{ $user->transactions_count }} tx · {{ $user->payment_links_count }} liens · {{ $user->api_apps_count }} apps</span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
            @foreach (config('operators.countries') as $c)
                @php $b = (int) optional($balByCode[$c['code']] ?? null)->balance; @endphp
                @if ($b > 0)
                    <div class="rounded-2xl border border-brand-500/25 bg-brand-50 px-4 py-3">
                        <p class="text-xs text-ink/55">{{ $c['name'] }}</p>
                        <p class="mt-0.5 text-base tracking-tight">{{ $money($b) }}</p>
                    </div>
                @else
                    <div class="rounded-2xl border border-ink/10 px-4 py-3 opacity-45">
                        <p class="text-xs text-ink/50">{{ $c['name'] }}</p>
                        <p class="mt-0.5 text-base tracking-tight text-ink/50">{{ $money($b) }}</p>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        {{-- KYC --}}
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <h2 class="text-lg">Vérification (KYC)</h2>
            @forelse ($kycs as $s)
                <div class="mt-3 rounded-2xl border border-ink/10 p-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span>{{ ucfirst($s->role) }} · {{ strtoupper($s->doc_type) }}</span>
                        @php [$sl2, $sc2] = $kycBadge[$s->status] ?? $kycBadge['none']; @endphp
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] {{ $sc2 }}">{{ $sl2 }}</span>
                    </div>
                    <p class="mt-1 text-xs text-ink/45">{{ $s->created_at->format('d/m/Y H:i') }}@if ($s->review_note) · Motif : {{ $s->review_note }}@endif</p>
                    <a href="{{ route('admin.kyc.show', $s->id) }}" class="mt-2 inline-block text-xs text-brand-500 hover:underline">Examiner →</a>
                </div>
            @empty
                <div class="mt-3 rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mx-auto mb-2 h-6 w-6 text-ink/30"><path d="M9 12l2 2 4-4M12 3l7 4v5c0 4.4-3 8.4-7 9.5C8 20.4 5 16.4 5 12V7l7-4z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Aucune soumission KYC.
                </div>
            @endforelse
        </div>

        {{-- Apps API --}}
        <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <h2 class="text-lg">Applications API</h2>
            @forelse ($apps as $a)
                <div class="mt-3 flex items-center justify-between gap-2 rounded-2xl border border-ink/10 p-3 text-sm">
                    <div class="min-w-0">
                        <p class="truncate">{{ $a->name }}</p>
                        <p class="truncate font-mono text-[11px] text-ink/45">{{ $a->public_key }}</p>
                    </div>
                    <span class="shrink-0 text-xs text-ink/45">{{ $a->payment_links_count }} liens</span>
                </div>
            @empty
                <div class="mt-3 rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mx-auto mb-2 h-6 w-6 text-ink/30"><path d="M16 18l6-6-6-6M8 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Aucune application API.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Liens de paiement --}}
    <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
        <div class="flex items-center justify-between">
            <h2 class="text-lg">Liens de paiement</h2>
            <a href="{{ route('admin.transactions', ['merchant' => $user->id]) }}" class="text-xs text-brand-500 hover:underline">Transactions →</a>
        </div>
        <div class="mt-3 space-y-2">
            @forelse ($links as $l)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-ink/10 p-3.5 text-sm">
                    <div class="min-w-0">
                        <p class="truncate">
                            {{ $l->title }}
                            @if (! $l->active)<span class="ml-1.5 rounded-full bg-red-100 px-2 py-0.5 text-[10px] text-red-600">Désactivé</span>@else<span class="ml-1.5 rounded-full bg-green-100 px-2 py-0.5 text-[10px] text-green-700">Actif</span>@endif
                        </p>
                        <p class="mt-0.5 truncate text-xs text-ink/50">
                            {{ $l->amount ? $money($l->amount) : 'Montant libre' }}
                            · {{ $l->transactions()->count() }} tx
                        </p>
                        <p class="mt-0.5 truncate font-mono text-[11px] text-ink/40">{{ $l->url() }}</p>
                    </div>
                    <a href="{{ route('admin.transactions', ['link' => $l->token]) }}" class="shrink-0 rounded-full border border-ink/15 bg-white px-4 py-2 text-xs hover:bg-brand-50">Transactions →</a>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mx-auto mb-2 h-6 w-6 text-ink/30"><path d="M10 13a5 5 0 007 0l3-3a5 5 0 00-7-7l-1 1M14 11a5 5 0 00-7 0l-3 3a5 5 0 007 7l1-1" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Aucun lien de paiement.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Transactions récentes --}}
    <div class="mt-4 overflow-x-auto rounded-[1.5rem] border border-ink/10 bg-white">
        <div class="flex items-center justify-between p-4">
            <h2 class="text-lg">Transactions récentes</h2>
            <a href="{{ route('admin.transactions', ['merchant' => $user->id]) }}" class="text-xs text-brand-500 hover:underline">Toutes →</a>
        </div>
        <table class="w-full min-w-[720px] text-sm">
            <thead class="border-b border-ink/10 bg-brand-50/60 text-left text-xs text-ink/45"><tr>
                <th class="px-4 py-3 font-normal">Date</th><th class="px-4 py-3 font-normal">Type</th><th class="px-4 py-3 font-normal">Pays</th>
                <th class="px-4 py-3 text-right font-normal">Montant</th><th class="px-4 py-3 text-right font-normal">Frais</th><th class="px-4 py-3 font-normal">Statut</th>
            </tr></thead>
            <tbody>
                @forelse ($transactions as $t)
                    <tr class="cursor-pointer border-t border-ink/5 hover:bg-brand-50/50" onclick="window.location='{{ route('admin.transactions', ['merchant' => $user->id]) }}'">
                        <td class="whitespace-nowrap px-4 py-2.5 text-ink/60">{{ $t->created_at->format('d/m/y H:i') }}</td>
                        <td class="px-4 py-2.5">{{ $typeLabel($t->type) }}</td>
                        <td class="px-4 py-2.5">{{ $t->country ?: '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ $money($t->amount) }}</td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right text-brand-500">{{ $money($t->fee) }}</td>
                        <td class="px-4 py-2.5"><span class="rounded-full px-2.5 py-0.5 text-[11px] {{ $txBadge[$t->status] ?? 'bg-ink/10 text-ink/50' }}">{{ $t->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-ink/55">Aucune transaction.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Journal d'audit de ce marchand --}}
    @if ($audit->count())
        <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <h2 class="text-lg">Historique des actions admin</h2>
            <div class="mt-3 space-y-1.5">
                @foreach ($audit as $log)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ink/5 pb-1.5 text-xs last:border-0">
                        <span>{{ $log->label() }}
                            @if ($log->action === 'balance.adjust' && $log->meta)<span class="text-ink/50">· {{ $log->meta['country'] ?? '' }} {{ ($log->meta['direction'] ?? '') === 'credit' ? '+' : '−' }}{{ number_format($log->meta['amount'] ?? 0, 0, ',', ' ') }} · {{ $log->meta['reason'] ?? '' }}</span>@endif
                        </span>
                        <span class="text-ink/40">{{ $log->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Modale renommer --}}
    <div x-show="rename" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="rename=false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="rename=false">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <h2 class="text-lg">Renommer le marchand</h2>
                <form method="POST" action="{{ route('admin.merchants.rename', $user->id) }}" class="mt-4 space-y-3">
                    @csrf
                    <input name="business_name" value="{{ $user->business_name }}" maxlength="60" required placeholder="Nom de l'entreprise" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                    <div class="flex gap-2"><button type="button" x-on:click="rename=false" class="flex-1 rounded-full border border-ink/15 px-4 py-3 text-sm hover:bg-white">Annuler</button><button class="flex-1 rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Enregistrer</button></div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modale ajuster un solde (action ARGENT) --}}
    <div x-show="adjust" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="adjust=false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="adjust=false">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <h2 class="text-lg">Ajuster un solde</h2>
                <p class="mt-1 text-sm text-ink/60">Crédit ou débit manuel, tracé dans le journal d'audit. Motif obligatoire.</p>
                <form method="POST" action="{{ route('admin.merchants.adjust', $user->id) }}" class="mt-4 space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
                        <button type="button" x-on:click="aDir='credit'" x-bind:class="aDir==='credit' ? 'bg-white' : 'text-ink/55'" class="rounded-full px-3 py-2 text-sm">Créditer</button>
                        <button type="button" x-on:click="aDir='debit'" x-bind:class="aDir==='debit' ? 'bg-white' : 'text-ink/55'" class="rounded-full px-3 py-2 text-sm">Débiter</button>
                    </div>
                    <input type="hidden" name="direction" x-bind:value="aDir">
                    <select name="country" x-model="aCountry" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                        @foreach (config('operators.countries') as $c)
                            <option value="{{ $c['code'] }}">{{ $c['name'] }} — solde {{ $money((int) optional($balByCode[$c['code']] ?? null)->balance) }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="amount" min="1" required placeholder="Montant (FCFA)" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                    <input name="reason" maxlength="200" required placeholder="Motif (remboursement, correction…)" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                    <div class="flex gap-2 pt-1"><button type="button" x-on:click="adjust=false" class="flex-1 rounded-full border border-ink/15 px-4 py-3 text-sm hover:bg-white">Annuler</button><button x-bind:class="aDir==='debit' ? 'bg-red-600 hover:brightness-110' : 'bg-ink hover:bg-coal'" class="flex-1 rounded-full px-4 py-3 text-sm text-white">Valider l'ajustement</button></div>
                </form>
            </div>
        </div>
    </div>
  </div>
</x-layouts.admin>
