@extends('layouts.panneau')

@section('titre', 'Vue d\'ensemble - Wintg')
@section('titre-court', 'Vue d\'ensemble')

@use('App\Support\Machine')

@section('contenu')
<div class="titre-page">
    <div>
        <h1>Bonjour, {{ auth()->user()->affiche() }}</h1>
        <p class="gris mono">{{ $nom }} · Paris</p>
    </div>
</div>

<div class="grille-tuiles">
    <section class="carte tuile">
        <div class="tuile-haut"><span>Disque</span><span class="puce-icone">@include('partials.icone', ['n' => 'disque'])</span></div>
        <p class="valeur">{{ $disque ? $disque['utilise_pct'].' %' : '-' }}</p>
        <p class="sous">@if ($disque)<span class="long">{{ Machine::nombre($disque['libre'], 0) }} Go libres sur {{ Machine::nombre($disque['total'], 0) }} Go</span><span class="court">{{ Machine::nombre($disque['libre'], 0) }} Go libres</span>@else Indisponible @endif</p>
        <div class="jauge {{ ($disque['utilise_pct'] ?? 0) >= 85 ? 'alerte' : '' }}"><div class="jauge-plein" data-pourcent="{{ $disque['utilise_pct'] ?? 0 }}"></div></div>
    </section>

    <section class="carte tuile">
        <div class="tuile-haut"><span>Mémoire</span><span class="puce-icone">@include('partials.icone', ['n' => 'memoire'])</span></div>
        <p class="valeur">{{ $memoire ? $memoire['utilise_pct'].' %' : '-' }}</p>
        <p class="sous">@if ($memoire)<span class="long">{{ Machine::nombre($memoire['dispo']) }} Go libres sur {{ Machine::nombre($memoire['total']) }} Go</span><span class="court">{{ Machine::nombre($memoire['dispo']) }} Go libres</span>@else Indisponible @endif</p>
        <div class="jauge {{ ($memoire['utilise_pct'] ?? 0) >= 90 ? 'alerte' : '' }}"><div class="jauge-plein" data-pourcent="{{ $memoire['utilise_pct'] ?? 0 }}"></div></div>
    </section>

    <section class="carte tuile">
        <div class="tuile-haut"><span>Processeur</span><span class="puce-icone">@include('partials.icone', ['n' => 'charge'])</span></div>
        <p class="valeur">{{ $charge ? $charge['pct'].' %' : '-' }}</p>
        <p class="sous">@if ($charge)<span class="long">Charge {{ Machine::nombre($charge['cinq'], 2) }} sur {{ $charge['coeurs'] }} cœurs</span><span class="court">{{ $charge['coeurs'] }} cœurs</span>@else Indisponible @endif</p>
        <div class="jauge {{ ($charge['pct'] ?? 0) >= 90 ? 'alerte' : '' }}"><div class="jauge-plein" data-pourcent="{{ $charge['pct'] ?? 0 }}"></div></div>
    </section>

    <section class="carte tuile">
        <div class="tuile-haut"><span>Allumé depuis</span><span class="puce-icone">@include('partials.icone', ['n' => 'horloge'])</span></div>
        <p class="valeur">{{ Machine::duree($allume) }}</p>
        @php($demarre = $allume !== null ? now()->subSeconds($allume) : null)
        <p class="sous"><span class="long">Démarré le @include('partials.date', ['d' => $demarre])</span><span class="court">Depuis le {{ $demarre?->locale('fr')->translatedFormat('j M') ?? '-' }}</span></p>
        @php($jours = $allume !== null ? min(30, intdiv($allume, 86400) + 1) : 0)
        <div class="jours" title="{{ $jours }} jour(s) sur les 30 derniers">
            @for ($i = 1; $i <= 30; $i++)
                <span class="case {{ $i <= $jours ? 'n4' : 'n1' }}"></span>
            @endfor
        </div>
    </section>
</div>

<section class="carte">
    <div class="carte-tete">
        <h2>Dernières connexions</h2>
        <a href="{{ route('admins') }}#journal" class="lien-discret">Tout voir @include('partials.icone', ['n' => 'fleche'])</a>
    </div>
    @include('partials.connexions', ['connexions' => $connexions])
</section>
@endsection
