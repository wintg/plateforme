<x-layouts.admin title="Demandes">
    @php
        $genres = \App\Models\DemandeCompte::GENRES;
        $avis = ['favorable' => ['Favorable', 'bg-green-50 text-green-700'], 'defavorable' => ['Défavorable', 'bg-red-50 text-red-600'], 'a_verifier' => ['À vérifier', 'bg-amber-50 text-amber-700']];
    @endphp
    <div class="mx-auto max-w-4xl pb-24">
        <x-adm.head title="Demandes"
                    :sub="'Déblocages et changements d’identité déposés par Letou : lisez son avis et les pièces, puis décidez'"
                    icon="M9 12h6M9 16h6M7 4h10a2 2 0 0 1 2 2v14l-3-2-2 2-2-2-2 2-2-2-3 2V6a2 2 0 0 1 2-2z" />

        @if (session('ok'))
            <p class="mt-4 rounded-2xl bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('ok') }}</p>
        @endif
        @if ($errors->any())
            <p class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif

        <div class="mt-6 flex gap-2">
            @foreach (['attente' => 'En attente', 'acceptee' => 'Acceptées', 'refusee' => 'Refusées'] as $k => $t)
                <a href="{{ route('admin.demandes', ['statut' => $k]) }}" @class(['rounded-full px-4 py-2 text-sm', 'bg-ink text-brand-50' => $statut === $k, 'bg-white ring-1 ring-ink/10' => $statut !== $k])>
                    {{ $t }} <span class="opacity-60">{{ $nombres[$k] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <div class="mt-4 space-y-3">
            @forelse ($demandes as $d)
                <details @class(['rounded-[1.5rem] border border-ink/10 bg-white p-5']) @if ($ouverte && $ouverte->id === $d->id) open @endif>
                    <summary class="flex cursor-pointer list-none items-center gap-3">
                        <span class="text-sm text-ink/40">n° {{ $d->id }}</span>
                        <span class="min-w-0 flex-1 truncate text-sm">{{ $genres[$d->genre] ?? $d->genre }} · {{ $d->user?->business_name ?: $d->user?->email }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs {{ $avis[$d->avis][1] ?? '' }}">Letou : {{ $avis[$d->avis][0] ?? $d->avis }}</span>
                        <span class="text-xs text-ink/40">{{ $d->created_at?->fuseau()->format('d/m H:i') }}</span>
                    </summary>
                    <div class="mt-4 grid gap-3 text-sm">
                        <div class="grid grid-cols-2 gap-3">
                            <p><span class="block text-xs text-ink/45">Compte</span>#{{ $d->user_id }} · {{ $d->user?->email }} · {{ $d->user?->blocked ? 'suspendu' : 'actif' }}</p>
                            <p><span class="block text-xs text-ink/45">{{ $d->genre === 'deblocage' ? 'Raison du blocage' : 'Avant → après' }}</span>{{ $d->valeur_actuelle ?: '-' }}@if ($d->nouvelle_valeur) → <b class="font-normal">{{ $d->nouvelle_valeur }}</b>@endif</p>
                        </div>
                        <p><span class="block text-xs text-ink/45">Ce que dit le marchand</span>{{ $d->explication ?: '-' }}</p>
                        <p class="rounded-2xl bg-brand-50/60 px-4 py-3"><span class="block text-xs text-ink/45">Analyse de Letou</span>{{ $d->analyse ?: '-' }}</p>
                        <div>
                            <span class="block text-xs text-ink/45">Pièces ({{ count($d->pieces ?? []) }})</span>
                            <div class="mt-1 flex flex-wrap gap-2">
                                @foreach (\App\Models\LetouPiece::whereIn('id', (array) $d->pieces)->get() as $p)
                                    <a href="{{ route('admin.demandes.piece', [$d->id, $p->id]) }}" target="_blank" rel="noopener" class="rounded-full bg-ink/5 px-3 py-1.5 text-xs hover:bg-ink hover:text-brand-50">{{ \Illuminate\Support\Str::limit($p->nom, 32) }}</a>
                                @endforeach
                            </div>
                        </div>
                        @if ($d->statut === 'attente')
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                <form method="POST" action="{{ route('admin.demandes.accepter', $d->id) }}" class="grid gap-2">
                                    @csrf
                                    <input name="note" maxlength="300" placeholder="Note interne (facultatif)" class="rounded-full border border-ink/15 px-4 py-2 text-sm">
                                    <button class="rounded-full bg-ink px-4 py-2 text-sm text-brand-50 hover:bg-coal">Accepter{{ $d->genre === 'deblocage' ? ' et débloquer' : ' et changer' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.demandes.refuser', $d->id) }}" class="grid gap-2">
                                    @csrf
                                    <input name="motif" required minlength="5" maxlength="500" placeholder="Raison du refus (le marchand la lira)" class="rounded-full border border-ink/15 px-4 py-2 text-sm">
                                    <button class="rounded-full border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-600 hover:bg-red-100">Refuser</button>
                                </form>
                            </div>
                        @else
                            <p class="text-xs text-ink/50">{{ $d->statut === 'acceptee' ? 'Acceptée' : 'Refusée' }} le {{ $d->decide_le?->fuseau()->format('d/m/Y H:i') }}@if ($d->motif_decision) · {{ $d->motif_decision }}@endif</p>
                        @endif
                    </div>
                </details>
            @empty
                <p class="rounded-[1.5rem] border border-ink/10 bg-white p-5 text-sm text-ink/50">Aucune demande ici.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $demandes->withQueryString()->links() }}</div>
    </div>
</x-layouts.admin>
