{{--
    En-tête commun d'une page à module (docs/MODULES.md) : icône, titre, phrase, date de lecture ; puis, s'il le faut,
    « le serveur n'a pas encore répondu » ou le bandeau d'une action longue (la page se recharge toute seule à la fin).
    @include('partials.module', ['cle' => 'infos_systeme', 'etat' => $etat, 'icone' => 'information-circle', 'titre' => 'Infos système', 'phrase' => '…'])
    Un bouton à droite : @include('partials.module', [..., 'droite' => view('pages.x.bouton')]) (HTML déjà prêt).
--}}
@use('App\Support\Module')
@use('App\Support\Format')
@php
    $tache = Module::tache($etat ?? null);
    $enCours = Module::enCours($etat ?? null);
    $recente = $tache && ! $enCours && ! empty($tache['fin']) && abs(now()->diffInMinutes(\Illuminate\Support\Carbon::parse($tache['fin']))) < 30;
@endphp
<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-dynamic-component :component="'heroicon-o-'.$icone" class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">{{ $titre }}</h1>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">{{ $phrase }}@if (! empty($etat['date'])) <span class="text-gris-2"> · lu {{ Format::date($etat['date'], true) }}</span>@endif</p>
        </div>
    </div>
    @isset($droite)
        <div class="flex shrink-0 items-center gap-2">{!! $droite !!}</div>
    @endisset
</div>

@if (empty($etat))
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" /> Le serveur n’a pas encore répondu : rechargez la page dans un instant.
    </div>
@elseif (! empty($etat['erreur']))
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" /> {{ $etat['erreur'] }}
    </div>
@endif

@if ($enCours)
    <div x-data="suivreTache" data-url="{{ route('module.tache', $cle) }}" class="flex items-center gap-3 rounded-xl border border-bord bg-carte px-4 py-3 text-[0.82rem]">
        <x-heroicon-o-arrow-path class="size-5 shrink-0 animate-tourne text-gris" />
        <span>En cours depuis {{ Format::date($tache['debut'], true) }} : la page se recharge toute seule quand c’est fini.</span>
    </div>
@elseif ($recente)
    <div class="flex items-center gap-3 rounded-xl border px-4 py-3 text-[0.82rem] {{ ($tache['etat'] ?? '') === 'ok' ? 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]' : 'border-rouge/30 bg-[#1b0e0e] text-red-200' }}">
        @if (($tache['etat'] ?? '') === 'ok') <x-heroicon-o-check-circle class="size-5 shrink-0" /> @else <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" /> @endif
        <span>{{ implode(' ', $tache['messages'] ?? []) }}</span>
    </div>
@endif
