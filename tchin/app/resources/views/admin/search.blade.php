@php
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $total = $marchands->count() + $transactions->count() + $liens->count() + $clients->count();
@endphp
<x-layouts.admin title="Recherche">

    <x-adm.head title="Recherche" :sub="$q !== '' ? $total.' résultat(s) pour « '.$q.' »' : 'Marchands, transactions, liens et clients, d’un seul coup.'"
        icon="M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" />

    <form method="GET" class="mb-6">
        <div class="flex items-center gap-3 rounded-2xl border border-ink/10 bg-white px-5 focus-within:border-brand-500">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5 shrink-0 text-ink/35"><path d="M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <input name="q" value="{{ $q }}" autofocus placeholder="Nom, email, téléphone, référence de transaction, titre de lien…"
                   class="w-full bg-transparent py-4 text-sm outline-none">
            <button class="shrink-0 rounded-full bg-ink px-5 py-2 text-sm text-brand-50 transition-colors hover:bg-brand-500">Chercher</button>
        </div>
    </form>

    @if ($q === '')
        <x-adm.empty title="Tapez au moins deux caractères." sub="La recherche couvre les marchands, les transactions, les liens de paiement et les clients." />
    @elseif ($total === 0)
        <x-adm.empty title="Aucun résultat." :sub="'Rien ne correspond à « '.$q.' ».'" />
    @else
        <div class="space-y-4">

            @if ($marchands->count())
                <x-adm.card title="Marchands" :sub="$marchands->count().' trouvé(s)'" flush>
                    @foreach ($marchands as $m)
                        <a href="{{ route('admin.merchants.show', $m->id) }}" class="flex items-center gap-3.5 border-b border-ink/5 px-5 py-3.5 transition-colors last:border-0 hover:bg-brand-50/60 sm:px-6">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-50 text-sm uppercase text-ink/50">{{ mb_substr($m->business_name ?: $m->email, 0, 1) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm">{{ $m->business_name ?: '(sans nom)' }}</p>
                                <p class="truncate text-xs text-ink/45">{{ $m->email }} · {{ $m->phone ?: '—' }}</p>
                            </div>
                            @if ($m->blocked)<x-adm.badge tone="red">Bloqué</x-adm.badge>@endif
                            <x-adm.badge :tone="($m->kyc_status ?? 'none') === 'approved' ? 'green' : 'muted'">{{ ($m->kyc_status ?? 'none') === 'approved' ? 'Vérifié' : 'Non vérifié' }}</x-adm.badge>
                        </a>
                    @endforeach
                </x-adm.card>
            @endif

            @if ($transactions->count())
                <x-adm.card title="Transactions" :sub="$transactions->count().' trouvée(s)'" flush>
                    @foreach ($transactions as $t)
                        <div class="flex items-center gap-3.5 border-b border-ink/5 px-5 py-3.5 last:border-0 sm:px-6">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm">{{ $t->method_name ?: $t->method }} · {{ $money($t->amount) }}</p>
                                <p class="truncate text-xs text-ink/45">
                                    {{ $t->created_at?->format('d/m/Y H:i') }} ·
                                    <a href="{{ route('admin.merchants.show', $t->user_id) }}" class="hover:text-brand-500">{{ $t->user?->business_name ?: $t->user?->email }}</a> ·
                                    <span class="font-mono">{{ $t->provider_token }}</span>
                                </p>
                            </div>
                            <x-adm.badge :tone="match ($t->status) { 'completed' => 'green', 'pending' => 'amber', 'failed' => 'red', default => 'muted' }">{{ $t->status }}</x-adm.badge>
                        </div>
                    @endforeach
                </x-adm.card>
            @endif

            @if ($liens->count())
                <x-adm.card title="Liens de paiement" :sub="$liens->count().' trouvé(s)'" flush>
                    @foreach ($liens as $l)
                        <div class="flex items-center gap-3.5 border-b border-ink/5 px-5 py-3.5 last:border-0 sm:px-6">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm">{{ $l->title }}</p>
                                <p class="truncate text-xs text-ink/45">/{{ $l->slug }} · {{ $l->user?->business_name ?: $l->user?->email }}</p>
                            </div>
                            <x-adm.badge :tone="$l->active ? 'green' : 'muted'">{{ $l->active ? 'Actif' : 'Inactif' }}</x-adm.badge>
                        </div>
                    @endforeach
                </x-adm.card>
            @endif

            @if ($clients->count())
                <x-adm.card title="Clients" :sub="$clients->count().' trouvé(s)'" flush>
                    @foreach ($clients as $c)
                        <div class="flex items-center gap-3.5 border-b border-ink/5 px-5 py-3.5 last:border-0 sm:px-6">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm">{{ $c->customer_name ?: '(sans nom)' }}</p>
                                <p class="truncate text-xs text-ink/45">{{ $c->customer_email }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-ink/45">{{ $c->nb }} paiement(s)</span>
                        </div>
                    @endforeach
                </x-adm.card>
            @endif
        </div>
    @endif

</x-layouts.admin>
