@extends('layouts.app')
@use('App\Support\Php')
@use('App\Support\Httpd')
@use('Illuminate\Support\Carbon')

@section('titre', 'php.ini PHP '.$version.' - Configuration PHP - Wintg')
@section('titre-court', 'Configuration PHP')
@section('titre-court-2', 'php.ini · PHP '.$version)

@section('contenu')
@php
    $installees = collect($etat['versions'] ?? [])->filter(fn ($v) => $v['installee'])->keys();
    $versions = $f['versions'] ?? [];
@endphp

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <a href="{{ route('php') }}" aria-label="Configuration PHP" class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-gris transition hover:text-texte">
            <x-heroicon-o-arrow-left class="size-[1.2rem]" />
        </a>
        <div class="min-w-0">
            <h1 class="truncate text-[1.5rem] leading-tight font-semibold tracking-tight">php.ini · PHP {{ $version }}</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">{{ $f['chemin'] }} · lu {{ $lu->locale('fr')->diffForHumans() }}</p>
        </div>
    </div>
    <div class="flex shrink-0 items-center gap-3">
        <div class="flex rounded-lg border border-bord p-0.5 text-[0.78rem]">
            @foreach ($installees as $v)
                <a href="{{ route('php.fichier', [$v, $sapi]) }}" class="rounded-md px-3 py-1.5 transition {{ $v === $version ? 'bg-texte text-fond' : 'text-gris hover:text-texte' }}">{{ $v }}</a>
            @endforeach
        </div>
        <div class="flex rounded-lg border border-bord p-0.5 text-[0.78rem]">
            @foreach (Php::SAPIS as $s => $libelle)
                <a href="{{ route('php.fichier', [$version, $s]) }}" class="rounded-md px-3 py-1.5 transition {{ $s === $sapi ? 'bg-texte text-fond' : 'text-gris hover:text-texte' }}">{{ $libelle }}</a>
            @endforeach
        </div>
    </div>
</div>

<div class="grid grid-cols-3 gap-4" x-data="actions">
    {{-- L'éditeur : numéros de ligne, Tab = tabulation, Ctrl+S = enregistrer --}}
    <section class="carte col-span-2 flex flex-col">
        <form method="post" action="{{ route('php.fichier.enregistrer', [$version, $sapi]) }}" x-data="editeur" x-on:submit="envoyer" class="flex flex-1 flex-col gap-4" novalidate>
            @csrf
            {{-- Rempli au moment de l'envoi selon le bouton : 1 = Vérifier (rien n'est changé), 0 = Enregistrer --}}
            <input type="hidden" name="essai" value="1" x-ref="essai">
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-document-text class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">{{ $sapi === 'fpm' ? 'php.ini des sites' : 'php.ini de la ligne de commande' }}</h2>
                    <p class="mt-0.5 truncate text-[0.74rem] text-gris">{{ $sapi === 'fpm' ? 'Lu par PHP-FPM, donc par tous les sites en PHP '.$version.'.' : 'Lu par les commandes (artisan, composer, tâches planifiées).' }}</p>
                </div>
                <span x-show="modifie" x-cloak class="shrink-0 rounded-full border border-[#d97757]/40 px-2.5 py-1 text-[0.72rem] text-[#e9a58c]">Modifié, pas encore enregistré</span>
            </div>

            <div class="editeur {{ $errors->has('contenu') ? 'faux' : '' }}">
                <div x-ref="numeros" class="editeur-numeros" aria-hidden="true"></div>
                <textarea x-ref="texte" id="editeur-texte" name="contenu" wrap="off" spellcheck="false" autocomplete="off" autocapitalize="off"
                          x-on:input="saisir" x-on:scroll="defiler" x-on:keydown="touche" aria-label="php.ini">{{ old('contenu', $f['contenu']) }}</textarea>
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
                <span class="min-w-0 truncate text-[0.72rem] text-gris-2">{{ $sapi === 'fpm' ? 'Testé sur une copie, PHP rechargé ; s’il ne repart pas, l’ancien revient.' : 'Testé sur une copie avant d’être enregistré.' }}</span>
                <span class="ml-auto shrink-0 font-mono text-[0.68rem] text-gris-2">Tab · Ctrl S</span>
            </div>
        </form>
    </section>

    <div class="flex flex-col gap-4">
        <section class="carte flex flex-col">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-arrows-right-left class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">Imposés par les réglages</h2>
                    <p class="mt-0.5 text-[0.78rem] text-gris">Ces valeurs viennent de la page Configuration PHP et passent par-dessus php.ini : changez-les là-bas.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @forelse ($f['remplaces'] ?? [] as $cle)
                    <span class="rounded-full border border-bord px-2.5 py-1 font-mono text-[0.7rem] text-gris">{{ $cle }}</span>
                @empty
                    <span class="text-[0.8rem] text-gris">Aucun.</span>
                @endforelse
            </div>
            <dl class="mt-4 flex flex-col divide-y divide-bord border-t border-bord">
                <div class="flex items-center justify-between gap-4 py-2 text-[0.8rem]"><dt class="text-gris">Modifié</dt><dd>{{ Carbon::parse($f['modifie'])->locale('fr')->isoFormat('D MMM YYYY [à] HH:mm') }}</dd></div>
                <div class="flex items-center justify-between gap-4 py-2 text-[0.8rem]"><dt class="text-gris">Taille</dt><dd>{{ Httpd::taille((int) $f['taille']) }}</dd></div>
            </dl>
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
                            data-action="{{ route('php.fichier.remettre', [$version, $sapi, $ver['id']]) }}" data-methode="POST"
                            data-titre="Remettre le php.ini du {{ Carbon::parse($ver['date'])->locale('fr')->isoFormat('D MMM [à] HH:mm') }} ?"
                            data-texte="Il est testé comme une modification : si PHP le refuse, le fichier actuel reste."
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
@endsection
