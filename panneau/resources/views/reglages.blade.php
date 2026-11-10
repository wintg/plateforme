@extends('layouts.app')

@section('titre', 'Réglages du serveur - Wintg')
@section('titre-court', 'Réglages du serveur')

@section('contenu')
@php
    // [carte, icône, phrase, appliqué par le serveur ?]
    $cartes = [
        'identite' => ['identification', 'Le nom affiché dans les alertes, et l’heure du serveur.', true],
        'panneau' => ['clock', 'Pour tous les administrateurs, tout de suite.', false],
        'surveillance' => ['bell-alert', 'Le serveur se vérifie seul et prévient le groupe WINTG ALERT.', true],
        'journaux' => ['document-text', 'Ce qui est gardé, puis effacé tout seul.', true],
        'php' => ['code-bracket', 'PHP 8.4 et 8.3. Le panneau garde ses propres limites.', true],
        'mises-a-jour' => ['arrow-path', 'Ubuntu installe seul les correctifs de sécurité.', true],
        'sauvegarde' => ['archive-box', 'Bases, sites, configuration et volumes Docker, chiffrés (restic).', true],
    ];
@endphp

<div class="flex items-end justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-[1.5rem] font-semibold tracking-tight">Réglages du serveur</h1>
        <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
            {{ $v['nom_hote'] }} · {{ $serveur['ip'] }} · {{ $lu ? 'lus '.$lu->locale('fr')->diffForHumans() : 'pas encore lus sur le serveur' }}
        </p>
    </div>
    <span class="flex shrink-0 items-center gap-1.5 text-[0.72rem] text-gris">
        <x-heroicon-o-shield-check class="size-4" /> Chaque valeur est vérifiée, l’ancien réglage est remis en cas d’erreur
    </span>
</div>

@if (! $etat)
    <div class="flex items-center gap-3 rounded-xl border border-bord bg-carte px-4 py-3 text-[0.82rem] text-gris">
        <x-heroicon-o-information-circle class="size-5 shrink-0" />
        Le serveur n’a pas encore envoyé ses réglages : les valeurs affichées sont celles d’origine.
    </div>
@endif
@if ($anomalies)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" />
        Le dernier rechargement d’un service a raté : {{ implode(' · ', array_slice($anomalies, 0, 2)) }}
    </div>
@endif

@foreach (array_chunk(array_keys($cartes), 2) as $rangee)
    <div class="grid {{ count($rangee) === 2 ? 'grid-cols-2' : 'grid-cols-1' }} gap-4">
        @foreach ($rangee as $groupe)
            @php [$icone, $phrase, $parServeur] = $cartes[$groupe]; $champs = App\Support\Reglages::GROUPES[$groupe]; $large = count($rangee) === 1; @endphp
            <section class="carte flex flex-col" id="{{ $groupe }}">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                        <x-dynamic-component :component="'heroicon-o-'.$icone" class="size-[1.1rem]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-[0.95rem] font-semibold">{{ App\Support\Reglages::TITRES[$groupe] }}</h2>
                        <p class="mt-0.5 truncate text-[0.78rem] text-gris">{{ $phrase }}</p>
                    </div>
                    @if ($groupe === 'mises-a-jour' && ! empty($infos['redemarrage_requis']))
                        <span class="shrink-0 rounded-full border border-[#d97757]/40 px-2.5 py-1 text-[0.7rem] text-[#e9a58c]">Redémarrage attendu</span>
                    @elseif ($groupe === 'sauvegarde')
                        <div class="flex shrink-0 items-center gap-2 text-[0.72rem]">
                            @if (isset($infos['disque_pct']))
                                <span class="rounded-full border border-bord px-2.5 py-1 text-gris">Disque pris : {{ $infos['disque_pct'] }} %</span>
                            @endif
                            @if ($derniere)
                                @php $okSauv = ($derniere['erreurs'] ?? null) === 0; @endphp
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 {{ $okSauv ? 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]' : 'border-[#3d1d1d] bg-[#1b0e0e] text-red-200' }}">
                                    <span class="size-[0.4rem] rounded-full {{ $okSauv ? 'bg-vert' : 'bg-rouge' }}"></span>
                                    Dernière : {{ $derniere['quand'] ?? '-' }} ·
                                    {{ $derniere['sautee'] ? 'sautée' : ($okSauv ? 'réussie' : ($derniere['erreurs'] ?? '?').' erreur(s)') }}
                                    @if ($derniere['taille']) · {{ $derniere['taille'] }} @endif
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                <form method="post" action="{{ route('reglages.enregistrer', $groupe) }}" x-data="envoi" x-on:submit="envoyer" class="formulaire-reglages flex flex-1 flex-col gap-4" novalidate>
                    @csrf
                    <div class="grid {{ $large ? 'grid-cols-3' : 'grid-cols-1' }} gap-x-4 gap-y-4">
                        @foreach ($champs as $cle)
                            @include('partials.reglage-champ', ['cle' => $cle])
                        @endforeach
                    </div>
                    @if ($errors->hasAny($champs))
                        <p class="flex items-center gap-2 text-[0.82rem] text-red-200">
                            <x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" />
                            {{ collect($champs)->map(fn ($c) => $errors->first($c))->filter()->first() }}
                        </p>
                    @endif
                    <div class="mt-auto flex items-center gap-3 pt-1">
                        <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                            <span x-show="pasEnvoi">Enregistrer</span>
                            <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> {{ $parServeur ? 'Application…' : 'Enregistrement…' }}</span>
                        </button>
                        <span class="truncate text-[0.72rem] text-gris-2">{{ $parServeur ? 'Appliqué sur le serveur en quelques secondes.' : 'Appliqué tout de suite.' }}</span>
                    </div>
                </form>
            </section>
        @endforeach
    </div>
@endforeach
@endsection
