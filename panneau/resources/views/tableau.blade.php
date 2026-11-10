@extends('layouts.app')

@section('titre', 'Vue d\'ensemble - Wintg')
@section('titre-court', 'Vue d\'ensemble')

@use('App\Support\Machine')

@section('contenu')
@php $demarre = $allume !== null ? now()->subSeconds($allume) : null; @endphp
<div class="mb-1 flex items-end justify-between">
    <div>
        <h1 class="text-[1.5rem] font-semibold tracking-tight">Bonjour, {{ auth()->user()->affiche() }}</h1>
        <p class="mt-0.5 font-mono text-[0.78rem] text-gris">{{ $nom }} · Paris</p>
    </div>
</div>

@php
    $tuiles = [
        ['nom' => 'Disque', 'icone' => 'circle-stack', 'valeur' => $disque ? $disque['utilise_pct'].' %' : '-',
         'sous' => $disque ? Machine::nombre($disque['libre'], 0).' Go libres sur '.Machine::nombre($disque['total'], 0).' Go' : 'Indisponible',
         'pct' => $disque['utilise_pct'] ?? 0, 'alerte' => ($disque['utilise_pct'] ?? 0) >= 85],
        ['nom' => 'Mémoire', 'icone' => 'cpu-chip', 'valeur' => $memoire ? $memoire['utilise_pct'].' %' : '-',
         'sous' => $memoire ? Machine::nombre($memoire['dispo']).' Go libres sur '.Machine::nombre($memoire['total']).' Go' : 'Indisponible',
         'pct' => $memoire['utilise_pct'] ?? 0, 'alerte' => ($memoire['utilise_pct'] ?? 0) >= 90],
        ['nom' => 'Processeur', 'icone' => 'bolt', 'valeur' => $charge ? $charge['pct'].' %' : '-',
         'sous' => $charge ? 'Charge '.Machine::nombre($charge['cinq'], 2).' sur '.$charge['coeurs'].' cœurs' : 'Indisponible',
         'pct' => $charge['pct'] ?? 0, 'alerte' => ($charge['pct'] ?? 0) >= 90],
    ];
@endphp

<div class="grid grid-cols-4 gap-4">
    @foreach ($tuiles as $t)
        <section class="carte flex min-h-[10rem] flex-col gap-1">
            <div class="mb-1 flex items-center justify-between text-[0.8rem] text-gris">
                <span>{{ $t['nom'] }}</span>
                <span class="grid size-7 place-items-center rounded-md border border-bord"><x-dynamic-component :component="'heroicon-o-'.$t['icone']" class="size-4" /></span>
            </div>
            <p class="text-[1.95rem] leading-tight font-semibold tracking-tight">{{ $t['valeur'] }}</p>
            <p class="truncate text-[0.78rem] text-gris">{{ $t['sous'] }}</p>
            <div class="jauge mt-auto {{ $t['alerte'] ? 'alerte' : '' }}"><div x-data="jauge" data-pourcent="{{ $t['pct'] }}" class="jauge-plein"></div></div>
        </section>
    @endforeach

    <section class="carte flex min-h-[10rem] flex-col gap-1">
        <div class="mb-1 flex items-center justify-between text-[0.8rem] text-gris">
            <span>Allumé depuis</span>
            <span class="grid size-7 place-items-center rounded-md border border-bord"><x-heroicon-o-clock class="size-4" /></span>
        </div>
        <p class="text-[1.95rem] leading-tight font-semibold tracking-tight">{{ Machine::duree($allume) }}</p>
        <p class="truncate text-[0.78rem] text-gris">Démarré le @include('partials.date', ['d' => $demarre])</p>
        @php $jours = $allume !== null ? min(30, intdiv($allume, 86400) + 1) : 0; @endphp
        <div class="mt-auto grid grid-cols-15 gap-[0.22rem]" title="{{ $jours }} jour(s) sur les 30 derniers">
            @for ($i = 1; $i <= 30; $i++)
                <span class="case {{ $i <= $jours ? 'n4' : 'n1' }}"></span>
            @endfor
        </div>
    </section>
</div>

{{-- Provisoire : coller la clé API Claude (gardée chiffrée, jamais réaffichée). Section retirée ensuite. --}}
<section class="carte flex items-center gap-5">
    <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte-2"><img src="/img/claude-etincelle.svg" alt="" class="size-6"></span>
    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        <h2 class="text-[0.95rem] font-semibold">Clé API Claude</h2>
        @if ($cleClaude)
            <p class="flex min-w-0 items-center gap-1.5 text-[0.8rem] whitespace-nowrap text-gris"><x-heroicon-o-check-circle class="size-4 shrink-0 text-vert" />
                <span class="truncate">Enregistrée le @include('partials.date', ['d' => $cleClaude->updated_at]) · {{ $cleClaude->auteur?->affiche() ?? 'un administrateur' }}</span></p>
        @else
            <p class="truncate text-[0.8rem] text-gris">Chiffrée dans le panneau, personne ne la revoit.</p>
        @endif
    </div>
    <form method="post" action="{{ route('claude.cle') }}" x-data="envoi" x-on:submit="envoyer" class="flex w-[27rem] shrink-0 flex-col gap-1.5" novalidate>
        @csrf
        <div class="flex items-center gap-3">
            <span class="champ-boite flex-1 {{ $errors->has('cle') ? 'faux' : '' }}">
                <x-heroicon-o-key class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="password" name="cle" placeholder="sk-ant-…" autocomplete="off" spellcheck="false" maxlength="300" required aria-label="Clé API Claude">
            </span>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">{{ $cleClaude ? 'Remplacer' : 'Enregistrer' }}</button>
        </div>
        @error('cle')
            <p class="flex items-center gap-2 text-[0.8rem] text-red-200"><x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" /> {{ $message }}</p>
        @enderror
    </form>
</section>

<section class="carte">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-[0.95rem] font-semibold">Dernières connexions</h2>
        <a href="{{ route('admins') }}#journal" class="inline-flex items-center gap-1 text-[0.8rem] text-gris transition hover:text-texte">
            Tout voir <x-heroicon-o-arrow-right class="size-3.5" />
        </a>
    </div>
    @include('partials.connexions', ['connexions' => $connexions])
</section>
@endsection
