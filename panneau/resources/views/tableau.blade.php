@extends('layouts.app')

@section('titre', 'Vue d’ensemble - Wintg')
@section('titre-court', 'Vue d’ensemble')

@use('App\Support\Machine')

@section('contenu')
{{-- Motifs des graphiques (hachures verticales sous les courbes, hachures en biais pour le trafic sortant) --}}
<svg class="absolute size-0" aria-hidden="true" focusable="false">
    <defs>
        <pattern id="hach-v" width="2.4" height="10" patternUnits="userSpaceOnUse"><rect width="0.7" height="10" fill="#d4d4d4" fill-opacity="0.55"/></pattern>
        <pattern id="hach-d" width="4" height="4" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="1.4" height="4" fill="#e4e4e4"/></pattern>
    </defs>
</svg>

<div class="flex items-end justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-[1.5rem] font-semibold tracking-tight">Bonjour, {{ auth()->user()->affiche() }}</h1>
        <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
            {{ $serveur['nom'] }} · {{ $serveur['lieu'] }} · {{ $fiche['plan'] }} ({{ $fiche['cpus'] }} cœurs, {{ round($fiche['memory'] / 1024) }} Go, {{ round($fiche['disk'] / 1024) }} Go)
            @if ($allume) · allumé depuis {{ Machine::duree($allume) }} @endif
        </p>
    </div>
    <div class="flex shrink-0 items-center gap-3">
        <span class="flex items-center gap-1.5 text-[0.72rem] text-gris" title="Les chiffres se mettent à jour seuls toutes les 10 secondes">
            <span class="cl-pulse size-1.5 rounded-full bg-vert"></span>En direct
        </span>
        <nav class="onglets" aria-label="Période">
            @foreach ($periodes as $cle => $p)
                <a href="{{ route('tableau', ['periode' => $cle]) }}" class="onglet {{ $cle === $periode ? 'actif' : '' }}">{{ $p['nom'] }}</a>
            @endforeach
        </nav>
    </div>
</div>

<div x-data="tableauDirect" data-url="{{ route('tableau.contenu', ['periode' => $periode]) }}">
    @include('partials.tableau-contenu')
</div>
@endsection
