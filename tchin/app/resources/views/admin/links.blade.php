@php
    use Illuminate\Support\Str;
    $sel = fn ($k, $v) => request($k) === (string) $v ? 'selected' : '';
    $hasFilters = filled($q) || filled(request('env')) || filled(request('active'));
@endphp
<x-layouts.admin title="Liens de paiement">
    <x-adm.head title="Liens de paiement" :sub="$links->total().' lien(s)'" icon="M9.5 14.5l5-5M10.5 7.5l1.6-1.6a3.3 3.3 0 0 1 4.7 4.7L15 12.4M13.5 16.5l-1.6 1.6a3.3 3.3 0 0 1-4.7-4.7L9 11.6" />

    {{-- La vidéo YouTube montrée aux marchands sur leur page Liens (18 oct. 2026). --}}
    <form method="POST" action="{{ route('admin.links.youtube') }}" class="mt-4 flex flex-wrap items-center gap-2 rounded-[1.5rem] border border-ink/10 bg-white p-3">
        @csrf
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-white" style="background:#FF0000"><svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><path d="M9.5 8.3v7.4L16 12z"/></svg></span>
        <input name="youtube" value="{{ old('youtube', \App\Models\Setting::get('liens_youtube')) }}" placeholder="Lien de la vidéo YouTube : comment créer un lien de paiement (vide = bouton grisé)" class="min-w-0 flex-1 rounded-xl border border-ink/15 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-500">
        <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
        @error('youtube')<p class="w-full text-xs text-red-600">{{ $message }}</p>@enderror
    </form>

    {{-- Letou (OpenAI) : l'assistant de la page de paiement et les rapports du soir (18 oct. 2026). --}}
    <form method="POST" action="{{ route('admin.links.letou') }}" class="mt-3 flex flex-wrap items-center gap-3 rounded-[1.5rem] border border-ink/10 bg-white p-3 text-sm">
        @csrf
        <img src="{{ asset('images/letou/repos.webp') }}" alt="" class="h-9 w-9 rounded-full object-cover">
        <label class="flex items-center gap-2"><input type="checkbox" name="actif" value="1" @checked((bool) \App\Models\Setting::get('letou_paiement', true))> Letou sur les pages de paiement</label>
        <input name="cle" type="password" autocomplete="off" placeholder="{{ \App\Services\Letou::cle() ? 'Clé OpenAI enregistrée (laisser vide)' : 'Clé API OpenAI (sk-…)' }}" class="min-w-0 flex-1 rounded-xl border border-ink/15 px-3 py-1.5">
        <input name="modele" value="{{ \App\Models\Setting::get('letou_modele') }}" placeholder="Modèle : {{ \App\Services\Letou::MODELE_DEFAUT }}" class="w-40 rounded-xl border border-ink/15 px-3 py-1.5">
        <input name="modele_rapport" value="{{ \App\Models\Setting::get('letou_modele_rapport') }}" placeholder="Rapports : {{ \App\Services\Letou::MODELE_DEFAUT }}" class="w-40 rounded-xl border border-ink/15 px-3 py-1.5">
        @if (\App\Services\Letou::cle())<label class="flex items-center gap-2 text-xs text-red-600"><input type="checkbox" name="effacer" value="1"> Effacer la clé</label>@endif
        <button class="rounded-full bg-ink px-5 py-2 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
        <span class="w-full text-xs text-ink/50">Échanges gardés : {{ \Illuminate\Support\Facades\DB::table('letou_echanges')->count() }} · jugés utiles : {{ \Illuminate\Support\Facades\DB::table('letou_echanges')->where('utile', true)->count() }}. Rapport du soir à 20 h 30 aux marchands actifs.</span>
    </form>

    {{-- Les relances des clients et les remises payées par Tchin (18 oct. 2026). --}}
    @php $rl = \App\Services\Relances::class; @endphp
    <form method="POST" action="{{ route('admin.links.relances') }}" class="mt-3 flex flex-wrap items-center gap-3 rounded-[1.5rem] border border-ink/10 bg-white p-3 text-sm">
        @csrf
        <label class="flex items-center gap-2"><input type="checkbox" name="actives" value="1" @checked($rl::actives())> Relancer les clients</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="remises" value="1" @checked($rl::remisesActives())> Offrir une remise</label>
        <label class="flex items-center gap-1.5">Taux <input name="taux" type="number" step="0.05" min="0.25" max="0.5" value="{{ $rl::taux() * 100 }}" class="w-20 rounded-xl border border-ink/15 px-2 py-1.5"> %</label>
        <label class="flex items-center gap-1.5">Budget/mois <input name="budget" type="number" min="0" value="{{ $rl::budgetMois() }}" class="w-28 rounded-xl border border-ink/15 px-2 py-1.5"> F</label>
        <span class="text-xs text-ink/50">Marge estimée du mois : {{ number_format($rl::margeMois(), 0, ',', ' ') }} F · remises données : {{ number_format($rl::depenseMois(), 0, ',', ' ') }} F</span>
        <button class="ml-auto rounded-full bg-ink px-5 py-2 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
    </form>

    <form method="GET" class="mt-4 flex flex-wrap gap-2">
        <input name="q" value="{{ $q }}" placeholder="Titre, token, marchand…" class="flex-1 rounded-xl border border-ink/15 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-500">
        <select name="env" class="rounded-xl border border-ink/15 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-500">
            <option value="">Live + Test</option>
            <option value="live" {{ $sel('env', 'live') }}>Live</option>
            <option value="sandbox" {{ $sel('env', 'sandbox') }}>Test</option>
        </select>
        <select name="active" class="rounded-xl border border-ink/15 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-500">
            <option value="">Tous</option>
            <option value="1" {{ $sel('active', '1') }}>Actifs</option>
            <option value="0" {{ $sel('active', '0') }}>Désactivés</option>
        </select>
        <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Filtrer</button>
    </form>

    @if ($hasFilters)
        <div class="mt-3 flex flex-wrap items-center gap-2">
            @if (filled($q))
                <a href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}" class="inline-flex items-center gap-1 rounded-full bg-ink/5 px-3 py-1 text-xs hover:bg-ink/10">
                    « {{ Str::limit($q, 24) }} » <span class="text-ink/40">✕</span>
                </a>
            @endif
            @if (filled(request('env')))
                <a href="{{ request()->fullUrlWithQuery(['env' => null, 'page' => null]) }}" class="inline-flex items-center gap-1 rounded-full bg-ink/5 px-3 py-1 text-xs hover:bg-ink/10">
                    {{ request('env') === 'sandbox' ? 'Test' : 'Live' }} <span class="text-ink/40">✕</span>
                </a>
            @endif
            @if (filled(request('active')))
                <a href="{{ request()->fullUrlWithQuery(['active' => null, 'page' => null]) }}" class="inline-flex items-center gap-1 rounded-full bg-ink/5 px-3 py-1 text-xs hover:bg-ink/10">
                    {{ request('active') === '1' ? 'Actifs' : 'Désactivés' }} <span class="text-ink/40">✕</span>
                </a>
            @endif
            <a href="{{ route('admin.links') }}" class="rounded-full border border-ink/15 bg-white px-4 py-1 text-xs hover:bg-brand-50">Réinitialiser</a>
        </div>
    @endif

    <div class="mt-4 overflow-x-auto rounded-[1.5rem] border border-ink/10 bg-white">
        <table class="w-full min-w-[720px] text-sm">
            <thead class="border-b border-ink/10 bg-brand-50/60 text-left text-xs text-ink/45">
                <tr>
                    <th class="px-4 py-3 font-normal">Titre</th>
                    <th class="px-4 py-3 font-normal">Marchand</th>
                    <th class="px-4 py-3 font-normal">Env</th>
                    <th class="px-4 py-3 text-right font-normal">Montant</th>
                    <th class="px-4 py-3 text-right font-normal">tx</th>
                    <th class="px-4 py-3 font-normal">Créé le</th>
                    <th class="px-4 py-3 font-normal">Statut</th>
                    <th class="px-4 py-3 text-right font-normal">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($links as $l)
                    <tr class="border-t border-ink/5 transition-colors hover:bg-brand-50/50">
                        <td class="px-4 py-2.5">
                            <div class="max-w-[220px] truncate font-medium">{{ $l->title }}</div>
                            <div class="max-w-[220px] truncate font-mono text-[11px] text-ink/40">{{ $l->url() }}</div>
                        </td>
                        <td class="px-4 py-2.5">
                            @if ($l->user)
                                <a href="{{ route('admin.merchants.show', $l->user_id) }}" class="hover:underline">{{ $l->user->business_name ?: $l->user->email ?: '—' }}</a>
                            @else
                                <span class="text-ink/40">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] {{ $l->isSandbox() ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700' }}">{{ $l->isSandbox() ? 'Test' : 'Live' }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $l->amount ? number_format($l->amount, 0, ',', ' ').' FCFA' : 'Libre' }}</td>
                        <td class="px-4 py-2.5 text-right">{{ $l->transactions_count }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap text-ink/60">{{ $l->created_at?->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5">
                            @if ($l->active)
                                <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] text-green-700">Actif</span>
                            @else
                                <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] text-red-600">Désactivé</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5">
                            <div class="flex shrink-0 items-center justify-end gap-2">
                                <div x-data="{c:false}">
                                    <button type="button"
                                        x-on:click="navigator.clipboard.writeText(@js($l->url())); c=true; setTimeout(()=>c=false,1500)"
                                        class="rounded-full border border-ink/15 bg-white px-3 py-1.5 text-xs hover:bg-brand-50"
                                        x-text="c ? 'Copié ✓' : 'Copier'">Copier</button>
                                </div>
                                <a href="{{ $l->url() }}" target="_blank" rel="noopener" class="rounded-full border border-ink/15 bg-white px-3 py-1.5 text-xs hover:bg-brand-50">Ouvrir</a>
                                <a href="{{ route('admin.transactions', ['link' => $l->token]) }}" class="rounded-full border border-ink/15 bg-white px-3 py-1.5 text-xs hover:bg-brand-50">Transactions</a>
                                <form method="POST" action="{{ route('admin.links.toggle', $l->token) }}" onsubmit="return {{ $l->active ? "confirm('Désactiver ce lien ? Il ne pourra plus recevoir de paiement.')" : 'true' }}">
                                    @csrf
                                    @if ($l->active)
                                        <button class="rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs text-red-600 hover:bg-red-100">Désactiver</button>
                                    @else
                                        <button class="rounded-full bg-ink px-3 py-1.5 text-xs text-brand-50 hover:bg-coal">Réactiver</button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10">
                            <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                                <svg class="mx-auto mb-3 h-8 w-8 text-ink/25" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                </svg>
                                @if ($hasFilters)
                                    Aucun résultat pour ce filtre.
                                    <a href="{{ route('admin.links') }}" class="ml-1 text-brand-500 hover:underline">Réinitialiser</a>
                                @else
                                    Aucun lien pour le moment.
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($links->hasPages())<div class="mt-5">{{ $links->onEachSide(1)->links() }}</div>@endif
</x-layouts.admin>
