@extends('layouts.app')
@use('App\Support\Httpd')
@use('Illuminate\Support\Carbon')

@section('titre', $s['site'].' - Configuration httpd - Wintg')
@section('titre-court', 'Configuration httpd')
@section('titre-court-2', $s['site'])

@section('contenu')
@php
    $cert = Httpd::certificat($s);
    $versions = $s['versions'] ?? [];
    $infos = [
        ['Type', $s['type'] ?? 'Autre', false],
        ['PHP', $s['php'] ?? '-', true],
        ['Dossier', $s['racine'] ?? '-', true],
        ['Modifiée', ! empty($s['modifie']) ? Carbon::parse($s['modifie'])->locale('fr')->isoFormat('D MMM YYYY [à] HH:mm') : '-', false],
        ['Taille', Httpd::taille(strlen($s['contenu'] ?? '')), false],
    ];
@endphp

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <a href="{{ route('httpd') }}" aria-label="Tous les sites" class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-gris transition hover:text-texte">
            <x-heroicon-o-arrow-left class="size-[1.2rem]" />
        </a>
        <div class="min-w-0">
            <h1 class="truncate font-mono text-[1.5rem] leading-tight font-semibold tracking-tight">{{ $s['site'] }}</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">{{ implode(' · ', $s['adresses'] ?? []) }} · lue {{ $lu->locale('fr')->diffForHumans() }}</p>
        </div>
    </div>
    <div class="flex shrink-0 items-center gap-2 text-[0.72rem]">
        <span class="badge-httpd">{{ $s['type'] ?? 'Autre' }}</span>
        @if ($s['php'] ?? null)
            <span class="badge-httpd font-mono">PHP {{ $s['php'] }}</span>
        @endif
        @if ($cert)
            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 {{ $cert[1] < 7 ? 'border-[#3d1d1d] bg-[#1b0e0e] text-red-200' : 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]' }}">
                <span class="size-[0.4rem] rounded-full {{ $cert[1] < 7 ? 'bg-rouge' : 'bg-vert' }}"></span>
                Certificat jusqu’au {{ $cert[0]->locale('fr')->isoFormat('D MMM YYYY') }}
            </span>
        @endif
    </div>
</div>

<div class="grid grid-cols-3 gap-4" x-data="actions">
    {{-- L'éditeur : numéros de ligne, Tab = tabulation, Ctrl+S = enregistrer --}}
    <section class="carte col-span-2 flex flex-col">
        <form method="post" action="{{ route('httpd.enregistrer', $s['site']) }}" x-data="editeur" x-on:submit="envoyer" class="flex flex-1 flex-col gap-4" novalidate>
            @csrf
            {{-- Rempli au moment de l'envoi selon le bouton : 1 = Vérifier (rien n'est changé), 0 = Enregistrer --}}
            <input type="hidden" name="essai" value="1" x-ref="essai">
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-code-bracket class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">Configuration Caddy</h2>
                    <p class="mt-0.5 truncate font-mono text-[0.74rem] text-gris">/etc/caddy/sites/{{ $s['site'] }}.caddy</p>
                </div>
                <span x-show="modifie" x-cloak class="shrink-0 rounded-full border border-[#d97757]/40 px-2.5 py-1 text-[0.72rem] text-[#e9a58c]">Modifiée, pas encore enregistrée</span>
                <button type="button" x-on:click="ouvrir" data-cible="jetons" class="bouton bouton-petit shrink-0">
                    <x-heroicon-o-variable class="size-4" /> Jetons disponibles
                </button>
            </div>

            <div class="editeur {{ $errors->has('contenu') ? 'faux' : '' }}">
                <div x-ref="numeros" class="editeur-numeros" aria-hidden="true"></div>
                <textarea x-ref="texte" id="editeur-texte" name="contenu" wrap="off" spellcheck="false" autocomplete="off" autocapitalize="off"
                          x-on:input="saisir" x-on:scroll="defiler" x-on:keydown="touche" aria-label="Configuration du site">{{ old('contenu', $s['contenu'] ?? '') }}</textarea>
            </div>

            @error('contenu')
                <p class="flex items-start gap-2 text-[0.82rem] text-red-200">
                    <x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> <span class="break-words">{{ $message }}</span>
                </p>
            @enderror

            <div class="mt-auto flex items-center gap-3">
                <button type="submit" data-essai="1" x-bind:disabled="occupe" class="bouton">
                    <span x-show="pasVerif">Vérifier</span>
                    <span x-show="verif" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Vérification…</span>
                </button>
                <button type="submit" data-essai="0" x-ref="enregistrer" x-bind:disabled="occupe" class="bouton bouton-blanc">
                    <span x-show="pasEnreg">Enregistrer</span>
                    <span x-show="enreg" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Application…</span>
                </button>
                <span class="min-w-0 truncate text-[0.72rem] text-gris-2">Testée, Caddy rechargé, les sites doivent répondre, sinon l’ancienne version revient.</span>
                <span class="ml-auto shrink-0 font-mono text-[0.68rem] text-gris-2">Tab · Ctrl S</span>
            </div>
        </form>
    </section>

    <div class="flex flex-col gap-4">
        <section class="carte flex flex-col">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-information-circle class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">Ce site</h2>
                    <p class="mt-0.5 truncate text-[0.78rem] text-gris">Lu dans la configuration actuelle.</p>
                </div>
            </div>
            <dl class="flex flex-col divide-y divide-bord">
                @foreach ($infos as [$nom, $valeur, $mono])
                    <div class="flex items-center justify-between gap-4 py-2 text-[0.8rem]">
                        <dt class="shrink-0 text-gris">{{ $nom }}</dt>
                        <dd class="min-w-0 truncate text-right {{ $mono ? 'font-mono text-[0.76rem]' : '' }}">{{ $valeur }}</dd>
                    </div>
                @endforeach
                @foreach ($s['certificats'] ?? [] as $domaine => $fin)
                    <div class="flex items-center justify-between gap-4 py-2 text-[0.8rem]">
                        <dt class="min-w-0 truncate font-mono text-[0.76rem] text-gris">{{ $domaine }}</dt>
                        <dd class="shrink-0">{{ $fin ? Carbon::parse($fin)->locale('fr')->isoFormat('D MMM YYYY') : 'en attente' }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-3 text-[0.72rem] text-gris-2">Règles : dossiers dans /srv/sites, « import » des blocs communs seulement, jamais un service interne du serveur.</p>
        </section>

        <section class="carte flex flex-1 flex-col">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-clock class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">Versions précédentes</h2>
                    <p class="mt-0.5 truncate text-[0.78rem] text-gris">Les 10 dernières, gardées à chaque modification.</p>
                </div>
            </div>
            <div class="flex flex-col">
            @forelse ($versions as $ver)
                <div class="flex items-center gap-3 border-t border-bord py-2.5 first:border-t-0 first:pt-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[0.82rem]">{{ Carbon::parse($ver['date'])->locale('fr')->isoFormat('D MMM [à] HH:mm') }}</p>
                        <p class="truncate text-[0.72rem] text-gris-2">Remplacée par {{ $ver['par'] ?: '?' }} · {{ Httpd::taille((int) ($ver['taille'] ?? 0)) }}</p>
                    </div>
                    <button type="button" class="bouton bouton-petit" x-on:click="confirmer"
                            data-action="{{ route('httpd.restaurer', [$s['site'], $ver['id']]) }}" data-methode="POST"
                            data-titre="Remettre la version du {{ Carbon::parse($ver['date'])->locale('fr')->isoFormat('D MMM [à] HH:mm') }} ?"
                            data-texte="Elle est testée comme une modification : si un site ne répond plus, la configuration actuelle reste."
                            data-bouton="Remettre">
                        Remettre
                    </button>
                </div>
            @empty
                <p class="text-[0.8rem] text-gris">Aucune pour l’instant : chaque modification gardera ici la version d’avant.</p>
            @endforelse
            </div>
        </section>
    </div>
</div>

{{-- Les jetons qu'on peut écrire dans la configuration : un clic l'ajoute à l'endroit du curseur --}}
<dialog id="jetons" x-data="jetons" class="fenetre fenetre-large">
    <div class="flex items-start gap-3">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
            <x-heroicon-o-variable class="size-[1.1rem]" />
        </span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[1.1rem] font-semibold tracking-tight">Jetons disponibles</h2>
            <p class="mt-0.5 text-[0.82rem] text-gris">Cliquez sur un jeton pour l’ajouter dans l’éditeur, à l’endroit du curseur.</p>
        </div>
        <button type="button" x-on:click="fermer" class="bouton bouton-petit shrink-0">Fermer</button>
    </div>
    <div class="mt-5 flex max-h-[30rem] flex-col gap-5 overflow-y-auto pr-1">
        @foreach ($jetons as $groupe => $liste)
            <div class="flex flex-col gap-1">
                <p class="mb-1 text-[0.7rem] font-medium tracking-wide text-gris-2 uppercase">{{ $groupe }}</p>
                @foreach ($liste as [$jeton, $description])
                    <button type="button" class="jeton" x-on:click="inserer" data-jeton="{{ $jeton }}">
                        <code class="jeton-code">{{ $jeton }}</code>
                        <span class="min-w-0 truncate text-[0.78rem] text-gris">{{ $description }}</span>
                        <x-heroicon-o-plus class="ml-auto size-4 shrink-0 text-gris-2" />
                    </button>
                @endforeach
            </div>
        @endforeach
    </div>
</dialog>
@endsection
