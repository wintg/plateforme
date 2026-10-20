@php
    /* Les réponses d'un formulaire de paiement (18 oct. 2026) : qui a répondu, quoi, et si c'est payé. */
    $questions = collect($lien->formulaire ?: [])->where('type', '!=', 'texte')->values();
    $etats = ['paye' => ['Payé', 'text-green-700'], 'en_attente' => ['En attente', 'text-amber-600'], 'echoue' => ['Échoué', 'text-red-600'], 'sans_paiement' => ['Non payé', 'text-ink/40']];
@endphp
<x-layouts.app title="Réponses">
<div class="mx-auto w-full max-w-md pb-6 lg:max-w-3xl" x-data="{ ouverte: null, aSupprimer: null }">
    <div class="flex items-center gap-2">
        <a href="{{ route('links') }}" aria-label="Mes liens" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-[1.0909rem] leading-tight lg:text-xl">Réponses</h1>
            <p class="truncate text-[0.6667rem] text-ink/50">{{ $lien->title }} · {{ $reponses->total() }}</p>
        </div>
        <a href="{{ route('liens.formulaires.excel', $lien->token) }}" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-full bg-ink px-3.5 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M12 4v11M7 10l5 5 5-5M5 20h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Excel
        </a>
    </div>

    <div class="mt-4 space-y-2">
        @forelse ($reponses as $r)
            @php [$lbl, $cls] = $etats[$r->statut()]; $premiere = collect($r->reponses)->except('__fichiers')->first(fn ($v) => is_string($v) && $v !== ''); @endphp
            <div class="rounded-3xl bg-white ring-1 ring-ink/10">
                <button type="button" x-on:click="ouverte = ouverte === {{ $r->id }} ? null : {{ $r->id }}" class="flex w-full items-center gap-3 p-3 text-left">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-sm text-brand-50">{{ mb_strtoupper(mb_substr((string) ($premiere ?: '?'), 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm">{{ $premiere ?: 'Réponse' }}</span>
                        <span class="block truncate text-[0.6667rem] text-ink/50">{{ $r->created_at->fuseau()->locale('fr')->translatedFormat('j M · H:i') }}{{ $r->email ? ' · '.$r->email : '' }}</span>
                    </span>
                    <span class="shrink-0 text-[0.6667rem] {{ $cls }}">{{ $lbl }}</span>
                </button>
                <div x-show="ouverte === {{ $r->id }}" x-cloak class="space-y-2 border-t border-ink/10 px-4 py-3">
                    @foreach ($questions as $q)
                        @php $v = $r->reponses[$q['id']] ?? null; @endphp
                        <div>
                            <p class="text-[0.6667rem] text-ink/50">{{ $q['label'] }}</p>
                            @if ($q['type'] === 'fichier' && isset($r->reponses['__fichiers'][$q['id']]))
                                <a href="{{ route('liens.formulaires.fichier', [$lien->token, $r->id, $q['id']]) }}" class="text-sm text-brand-500 underline underline-offset-2">{{ $v }} (télécharger)</a>
                            @else
                                <p class="text-sm">{{ is_array($v) ? implode(' · ', $v) : ($v !== null && $v !== '' ? $v : '-') }}</p>
                            @endif
                        </div>
                    @endforeach
                    {{-- Les actions (19 oct. 2026) : relancer le client qui n'a pas payé, supprimer. --}}
                    <div class="flex items-center gap-2 border-t border-ink/10 pt-3">
                        @if ($r->email && $r->statut() !== 'paye')
                            <form method="POST" action="{{ route('liens.formulaires.relancer', [$lien->token, $r->id]) }}" class="flex-1">
                                @csrf
                                <button class="flex w-full items-center justify-center gap-1.5 rounded-full bg-ink py-2 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="M4 6h16v12H4z M4 7l8 6 8-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    {{ $r->relance_le ? 'Relancer à nouveau' : 'Relancer le client' }}
                                </button>
                            </form>
                        @endif
                        <button type="button" x-on:click="aSupprimer = {{ $r->id }}" class="flex flex-1 items-center justify-center gap-1.5 rounded-full bg-white py-2 text-[0.7273rem] text-red-600 ring-1 ring-ink/10 transition hover:ring-red-300">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Supprimer
                        </button>
                    </div>
                    @if ($r->relance_le)<p class="text-[0.6061rem] text-ink/40">Relancé le {{ $r->relance_le->fuseau()->locale('fr')->translatedFormat('j M à H:i') }}</p>@endif
                </div>
                {{-- Supprimer : une feuille de confirmation (pas d'alerte du navigateur). --}}
                <div x-show="aSupprimer === {{ $r->id }}" x-cloak class="fixed inset-0" style="z-index: 100">
                    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="aSupprimer = null"></div>
                    <div class="absolute inset-x-0 bottom-0 flex justify-center" style="padding: 3%" x-on:click.self="aSupprimer = null">
                        <div class="w-full rounded-4xl bg-brand-50 p-5 shadow-warm" style="max-width: 26rem" x-on:click.stop>
                            <div class="flex items-center gap-3">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-red-50 text-red-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                <p class="min-w-0 flex-1 text-base leading-snug">Supprimer la réponse de {{ $premiere ?: 'ce client' }} ?</p>
                            </div>
                            <p class="mt-3 text-[0.7879rem] leading-relaxed text-ink/60">Ses réponses et ses fichiers joints sont effacés. {{ $r->statut() === 'paye' ? 'Le paiement, lui, reste dans vos transactions.' : '' }}</p>
                            <form method="POST" action="{{ route('liens.formulaires.supprimer', [$lien->token, $r->id]) }}" class="mt-4 grid grid-cols-2 gap-2">
                                @csrf
                                <button type="button" x-on:click="aSupprimer = null" class="rounded-full bg-white py-2.5 text-sm ring-1 ring-ink/15">Fermer</button>
                                <button class="rounded-full bg-red-600 py-2.5 text-sm text-white">Supprimer</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <p class="py-10 text-center text-sm text-ink/50">Pas encore de réponse. Partagez votre formulaire.</p>
        @endforelse
    </div>
    @if ($reponses->hasPages())
        <div class="mt-4 flex items-center justify-between text-[0.7273rem]">
            <a href="{{ $reponses->previousPageUrl() ?: '#' }}" @class(['rounded-full bg-ink/5 px-3 py-1.5', 'pointer-events-none text-ink/30' => $reponses->onFirstPage()])>Plus récentes</a>
            <span class="text-ink/40">{{ $reponses->currentPage() }} / {{ $reponses->lastPage() }}</span>
            <a href="{{ $reponses->nextPageUrl() ?: '#' }}" @class(['rounded-full bg-ink/5 px-3 py-1.5', 'pointer-events-none text-ink/30' => ! $reponses->hasMorePages()])>Plus anciennes</a>
        </div>
    @endif
</div>
</x-layouts.app>
