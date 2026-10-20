@php
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $kycTone = ['approved' => ['Vérifié', 'green'], 'pending' => ['En attente', 'amber'], 'rejected' => ['Rejeté', 'red'], 'none' => ['Non vérifié', 'muted']];
    $filtres = ['' => 'Tous', 'blocked' => 'Bloqués', 'unverified' => 'Non vérifiés', 'pending' => 'KYC en attente'];
    $filtresActifs = ($q ?? '') !== '' || ! empty($filter);
@endphp
<x-layouts.admin title="Marchands">
<div x-data="{ editId: null, editName: '' }">

    <x-adm.head title="Marchands" :sub="$merchants->total().' compte(s) inscrits'"
        icon="M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zM8 13a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm0 2c-2.7 0-6 1.3-6 4v2h7m5-6c-3 0-7 1.5-7 4.5V21h14v-1.5C21 16.5 17 15 14 15z">
        <x-slot:actions>
            <a href="{{ route('admin.export.merchants') }}"
               class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Exporter
            </a>
        </x-slot:actions>
    </x-adm.head>

    {{-- ===== Barre d'outils : rechercher, puis restreindre ===== --}}
    <div class="mb-4 rounded-[1.5rem] border border-ink/10 bg-white p-4 sm:p-5">
        <form method="GET">
            <div class="flex items-center gap-3 rounded-2xl border border-ink/15 bg-brand-50/60 px-4 focus-within:border-brand-500 focus-within:bg-white">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 shrink-0 text-ink/35"><path d="M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input name="q" value="{{ $q }}" placeholder="Nom, email ou téléphone…" class="w-full bg-transparent py-3 text-sm outline-none">
                @if ($filter)<input type="hidden" name="filter" value="{{ $filter }}">@endif
                @if ($q !== '')
                    <a href="{{ route('admin.merchants', array_filter(['filter' => $filter])) }}" class="shrink-0 text-xs text-ink/45 hover:text-ink">Effacer</a>
                @endif
            </div>
        </form>

        <div class="mt-3 flex flex-wrap items-center gap-1.5">
            @foreach ($filtres as $cle => $libelle)
                @php $on = (string) $filter === (string) $cle; @endphp
                <a href="{{ route('admin.merchants', array_filter(['q' => $q, 'filter' => $cle])) }}"
                   class="rounded-full px-3.5 py-1.5 text-xs transition-colors {{ $on ? 'bg-ink text-brand-50' : 'border border-ink/10 bg-white text-ink/55 hover:border-brand-300' }}">{{ $libelle }}</a>
            @endforeach
            @if ($filtresActifs)
                <a href="{{ route('admin.merchants') }}" class="ml-1 text-xs text-ink/45 hover:text-ink">Réinitialiser</a>
            @endif
        </div>
    </div>

    {{-- ===== La liste ===== --}}
    @if ($merchants->count())
        <div class="overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
            {{-- En-tête de colonnes, seulement là où il y a la place --}}
            <div class="hidden items-center gap-4 border-b border-ink/10 bg-brand-50/60 px-6 py-3 text-xs text-ink/45 lg:flex">
                <span class="w-[26%]">Marchand</span>
                <span class="w-[24%]">Contact</span>
                <span class="w-[16%]">Activité</span>
                <span class="w-[16%]">État</span>
                <span class="flex-1 text-right">Solde</span>
                <span class="w-24 text-right">Actions</span>
            </div>

            @foreach ($merchants as $m)
                @php [$kl, $kt] = $kycTone[$m->kyc_status ?? 'none'] ?? $kycTone['none']; @endphp
                <div class="flex flex-wrap items-center gap-4 border-b border-ink/5 px-5 py-4 transition-colors last:border-0 hover:bg-brand-50/40 sm:px-6">

                    {{-- Identité --}}
                    <div class="flex min-w-0 items-center gap-3 lg:w-[26%]">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-50 text-sm uppercase text-ink/50">{{ mb_substr($m->business_name ?: $m->email, 0, 1) }}</span>
                        <div class="min-w-0">
                            <a href="{{ route('admin.merchants.show', $m->id) }}" class="block truncate text-sm transition-colors hover:text-brand-500">{{ $m->business_name ?: '(sans nom)' }}</a>
                            <p class="text-xs text-ink/40">#{{ $m->id }} · inscrit le {{ $m->created_at?->format('d/m/Y') }}</p>
                        </div>
                    </div>

                    {{-- Contact --}}
                    <div class="min-w-0 lg:w-[24%]">
                        <p class="truncate text-sm text-ink/70">{{ $m->email }}</p>
                        <p class="truncate text-xs text-ink/40">{{ $m->phone ?: '—' }}</p>
                    </div>

                    {{-- Activité --}}
                    <div class="flex flex-wrap gap-1.5 lg:w-[16%]">
                        <x-adm.badge>{{ $m->transactions_count }} tx</x-adm.badge>
                        <x-adm.badge>{{ $m->payment_links_count }} liens</x-adm.badge>
                        <x-adm.badge>{{ $m->api_apps_count }} apps</x-adm.badge>
                    </div>

                    {{-- État --}}
                    <div class="flex flex-wrap gap-1.5 lg:w-[16%]">
                        <x-adm.badge :tone="$kt">{{ $kl }}</x-adm.badge>
                        @if ($m->blocked)<x-adm.badge tone="red">Bloqué</x-adm.badge>@endif
                    </div>

                    {{-- Solde --}}
                    <div class="lg:flex-1 lg:text-right">
                        <p class="whitespace-nowrap text-sm tracking-tight {{ $m->balance > 0 ? 'text-brand-500' : 'text-ink/35' }}">{{ $money($m->balance) }}</p>
                    </div>

                    {{-- Actions --}}
                    <div class="ml-auto flex shrink-0 items-center gap-1.5 lg:ml-0 lg:w-24 lg:justify-end">
                        <a href="{{ route('admin.merchants.show', $m->id) }}" class="rounded-full bg-ink px-4 py-1.5 text-xs text-brand-50 transition-colors hover:bg-brand-500">Voir</a>
                        <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false">
                            <button type="button" x-on:click="open = !open" aria-label="Plus d'actions"
                                    class="grid h-8 w-8 place-items-center rounded-full border border-ink/10 bg-white text-ink/50 transition-colors hover:border-brand-300">
                                <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
                            </button>
                            <div x-show="open" x-cloak x-transition class="absolute right-0 z-30 mt-1.5 w-52 overflow-hidden rounded-2xl border border-ink/10 bg-white py-1 text-left shadow-warm">
                                <button type="button" x-on:click="editId={{ $m->id }}; editName=@js($m->business_name ?: ''); open=false" class="block w-full px-4 py-2.5 text-left text-sm hover:bg-brand-50">Renommer</button>
                                @unless ($m->blocked)
                                    <form method="POST" action="{{ route('admin.merchants.impersonate', $m->id) }}" onsubmit="return confirm('Ouvrir la plateforme avec les yeux de ce marchand ?')">
                                        @csrf<button class="block w-full px-4 py-2.5 text-left text-sm hover:bg-brand-50">Voir son compte</button>
                                    </form>
                                @endunless
                                @if ($m->blocked)
                                    <form method="POST" action="{{ route('admin.merchants.unblock', $m->id) }}">@csrf<button class="block w-full px-4 py-2.5 text-left text-sm hover:bg-brand-50">Débloquer</button></form>
                                @else
                                    <form method="POST" action="{{ route('admin.merchants.block', $m->id) }}" onsubmit="return confirm('Bloquer ce compte ? Le marchand sera déconnecté.')">@csrf<button class="block w-full px-4 py-2.5 text-left text-sm text-red-600 hover:bg-red-50">Bloquer</button></form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($merchants->hasPages())
            <div class="mt-5">{{ $merchants->onEachSide(1)->links() }}</div>
        @endif
    @else
        <x-adm.empty :title="$filtresActifs ? 'Aucun résultat pour ce filtre.' : 'Aucun marchand pour le moment.'">
            @if ($filtresActifs)
                <a href="{{ route('admin.merchants') }}" class="mt-4 inline-block rounded-full border border-ink/15 bg-white px-5 py-2.5 text-sm transition-colors hover:border-brand-500">Réinitialiser</a>
            @endif
        </x-adm.empty>
    @endif

    {{-- ===== Renommer ===== --}}
    <div x-show="editId !== null" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="editId = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="editId = null">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <h2 class="text-lg">Renommer le marchand</h2>
                <p class="mt-1 text-sm text-ink/50">Ce nom s'affiche sur son tableau de bord.</p>
                <form method="POST" x-bind:action="@js(route('admin.merchants.rename', ['user' => '__ID__'])).replace('__ID__', editId)" class="mt-4 space-y-3">
                    @csrf
                    <input name="business_name" x-model="editName" maxlength="60" required placeholder="Nom de l'entreprise" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3.5 text-sm outline-none focus:border-brand-500">
                    <div class="flex gap-2 pt-1">
                        <button type="button" x-on:click="editId = null" class="flex-1 rounded-full border border-ink/15 px-4 py-3 text-sm transition-colors hover:bg-white">Annuler</button>
                        <button class="flex-1 rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</x-layouts.admin>
