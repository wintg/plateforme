<x-layouts.admin title="Applications API">
    <x-adm.head title="Applications API" :sub="$apps->total().' application(s) déclarée(s)'" icon="M9 8l-4 4 4 4m6-8l4 4-4 4" />

    {{-- Recherche --}}
    <form method="GET" class="mt-4">
        <div class="flex items-center gap-2 rounded-xl border border-ink/15 bg-white px-4 shadow-soft focus-within:border-brand-500">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 text-ink/40"><path d="M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <input name="q" value="{{ $q }}" placeholder="Rechercher par nom d'app, marchand, email ou clé publique…" class="flex-1 bg-transparent py-3 text-sm outline-none">
            @if ($q !== '')
                <a href="{{ route('admin.apps') }}" class="text-xs text-ink/50 hover:text-ink">Réinitialiser</a>
            @endif
        </div>
    </form>

    {{-- Chip filtre actif --}}
    @if ($q !== '')
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="text-xs text-ink/40">Filtre&nbsp;:</span>
            <a href="{{ route('admin.apps') }}" class="inline-flex items-center gap-1.5 rounded-full bg-ink/5 px-3 py-1 text-xs text-ink/70 hover:bg-ink/10">
                Recherche : « {{ $q }} »
                <span class="text-ink/40">✕</span>
            </a>
        </div>
    @endif

    <div class="mt-5 space-y-3">
        @forelse ($apps as $app)
            <div class="rounded-[1.5rem] border border-ink/10 bg-white" x-data="{ copied: false }">
                <div class="p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        {{-- Identité de l'app + marchand --}}
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($app->logoUrl())
                                <img src="{{ $app->logoUrl() }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
                            @else
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-300 to-brand-500 text-ink">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($app->name, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm">{{ $app->name }}</p>
                                <p class="truncate text-xs text-ink/50">
                                    {{ optional($app->user)->business_name ?: '(sans nom)' }} · {{ optional($app->user)->email ?: '—' }}
                                    @if (optional($app->user)->blocked)<span class="ml-1 rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] text-red-600">Bloqué</span>@endif
                                </p>
                            </div>
                        </div>

                        {{-- Compteurs + date --}}
                        <div class="flex items-center gap-5 text-right">
                            <div>
                                <p class="text-sm text-ink">{{ $app->payment_links_count }}</p>
                                <p class="text-[11px] text-ink/50">lien(s)</p>
                            </div>
                            <div>
                                <p class="text-sm text-ink">{{ $app->transactions_count }}</p>
                                <p class="text-[11px] text-ink/50">transactions</p>
                            </div>
                        </div>
                    </div>

                    @if ($app->created_at)
                        <p class="mt-2 text-[11px] text-ink/40">Créée le {{ $app->created_at->format('d/m/Y H:i') }}</p>
                    @endif

                    {{-- Détails : description, webhook, clé publique, clé secrète --}}
                    <div class="mt-4 grid gap-3 border-t border-ink/5 pt-4 text-xs sm:grid-cols-2">
                        <div class="min-w-0">
                            <span class="text-ink/40">Description</span>
                            <p class="truncate text-ink/70">{{ $app->description ?: '—' }}</p>
                        </div>
                        <div class="min-w-0">
                            <span class="text-ink/40">Webhook</span>
                            <p class="truncate text-ink/70">{{ $app->webhook_url ?: '— (aucun)' }}</p>
                        </div>
                        <div class="min-w-0 sm:col-span-2">
                            <span class="text-ink/40">Clé publique</span>
                            <div class="mt-1 flex items-center gap-2">
                                <code class="min-w-0 flex-1 truncate rounded-lg bg-ink/5 px-2 py-1 font-mono text-[11px] text-ink/70">{{ $app->public_key }}</code>
                                <button type="button" x-on:click="navigator.clipboard.writeText(@js($app->public_key)); copied = true; setTimeout(() => copied = false, 1500)" class="shrink-0 rounded-full bg-ink/5 px-3 py-1 hover:bg-ink/10">
                                    <span x-show="!copied">Copier</span><span x-show="copied" x-cloak class="text-green-600">Copié ✓</span>
                                </button>
                            </div>
                        </div>
                        <div class="min-w-0 sm:col-span-2">
                            <span class="text-ink/40">Clé secrète</span>
                            <div class="mt-1 flex items-center gap-2">
                                <code class="min-w-0 flex-1 truncate rounded-lg bg-ink/5 px-2 py-1 font-mono text-[11px] text-ink/40">••••••••••••••••</code>
                                <span class="shrink-0 text-[11px] text-ink/40">masquée</span>
                            </div>
                        </div>

                        {{-- Révélation UNIQUE de la clé secrète régénérée (juste après l'action) --}}
                        @if (session('new_secret_id') == $app->id && session('new_secret_key'))
                            <div class="sm:col-span-2 rounded-2xl border border-brand-300 bg-brand-50 p-3" x-data="{ c: false }">
                                <p class="text-[11px] text-ink/60">Nouvelle clé secrète — copiez-la maintenant et transmettez-la au marchand, elle ne sera plus jamais affichée :</p>
                                <div class="mt-1 flex items-center gap-2">
                                    <code class="min-w-0 flex-1 truncate rounded-lg bg-white px-2 py-1 font-mono text-[11px] text-ink/80">{{ session('new_secret_key') }}</code>
                                    <button type="button" x-on:click="navigator.clipboard.writeText(@js(session('new_secret_key'))); c = true; setTimeout(() => c = false, 1500)" class="shrink-0 rounded-full bg-ink px-3 py-1 text-[11px] text-brand-50">
                                        <span x-show="!c">Copier</span><span x-show="c" x-cloak>Copié ✓</span>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer : action destructive regroupée --}}
                <div class="flex items-center justify-between gap-3 rounded-b-2xl border-t border-ink/5 bg-ink/[0.02] px-5 py-3">
                    <p class="text-[11px] text-ink/50">La régénération invalide immédiatement l'ancienne clé secrète.</p>
                    <form method="POST" action="{{ route('admin.apps.revoke', $app->id) }}" onsubmit="return confirm('Régénérer la clé secrète ? L’intégration du marchand cessera de fonctionner tant qu’il n’aura pas mis à jour sa clé.')">
                        @csrf
                        <button class="rounded-full border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-600 hover:bg-red-100">Révoquer / régénérer la clé secrète</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mx-auto mb-3 h-8 w-8 text-ink/25"><rect x="3" y="4" width="18" height="16" rx="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 9h10M7 13h6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                @if ($q !== '')
                    <p>Aucun résultat pour ce filtre.</p>
                    <a href="{{ route('admin.apps') }}" class="mt-3 inline-block rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">Réinitialiser</a>
                @else
                    <p>Aucune application API pour le moment.</p>
                @endif
            </div>
        @endforelse
    </div>

    @if ($apps->hasPages())
        <div class="mt-5">{{ $apps->onEachSide(1)->links() }}</div>
    @endif
</x-layouts.admin>
