@extends('layouts.app')

@section('titre', 'Mon compte - Wintg')
@section('titre-court', 'Mon compte')

@section('contenu')
@php
    $onglets = [
        'profil' => ['Profil', 'user'],
        'mot-de-passe' => ['Mot de passe', 'key'],
        'connexions' => ['Connexions', 'clock'],
        'sessions' => ['Sessions ouvertes', 'computer-desktop'],
    ];
    $initial = $onglet && isset($onglets[$onglet]) ? $onglet : 'profil';
    $champ = fn ($nom) => $errors->has($nom) ? 'faux' : '';
@endphp

{{-- Carte d'identité --}}
<section class="carte flex items-center gap-5">
    <span class="grid size-16 shrink-0 place-items-center rounded-full border border-bord-fort bg-carte-2 text-[1.3rem] font-semibold">{{ $moi->initiales() }}</span>
    <div class="flex min-w-0 flex-1 flex-col gap-1">
        <div class="flex items-center gap-2">
            <h1 class="truncate text-[1.35rem] font-semibold tracking-tight">{{ $moi->affiche() }}</h1>
            <span class="rounded-full border border-bord px-2 py-0.5 text-[0.66rem] text-gris">Administrateur</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1d3a29] bg-[#0e1b13] px-2 py-0.5 text-[0.66rem] text-[#c9f5da]"><span class="size-[0.4rem] rounded-full bg-vert"></span>Actif</span>
        </div>
        <p class="truncate font-mono text-[0.8rem] text-gris">{{ '@'.$moi->username }}</p>
    </div>
    <dl class="grid shrink-0 grid-cols-3 gap-8 text-[0.78rem]">
        <div><dt class="text-gris-2">Membre depuis</dt><dd class="mt-0.5">@include('partials.date', ['d' => $moi->created_at])</dd></div>
        <div><dt class="text-gris-2">Dernière connexion</dt><dd class="mt-0.5">@include('partials.date', ['d' => $moi->derniere_connexion_at])</dd></div>
        <div><dt class="text-gris-2">Sessions ouvertes</dt><dd class="mt-0.5">{{ $sessions->count() }}</dd></div>
    </dl>
</section>

<div x-data="onglets" data-initial="{{ $initial }}" data-force="{{ $onglet ? '1' : '' }}" class="flex flex-col gap-4">
    <nav class="onglets self-start" role="tablist" aria-label="Mon compte">
        @foreach ($onglets as $cle => [$nom, $icone])
            <button type="button" role="tab" data-onglet="{{ $cle }}" x-on:click="choisir" class="onglet flex items-center gap-1.5 {{ $cle === $initial ? 'actif' : '' }}">
                <x-dynamic-component :component="'heroicon-o-'.$icone" class="size-3.5" />{{ $nom }}
                @if ($cle === 'sessions')<span class="font-mono text-[0.66rem] opacity-60">{{ $sessions->count() }}</span>@endif
            </button>
        @endforeach
    </nav>

    {{-- Profil --}}
    <div data-panneau="profil" @if ($initial !== 'profil') hidden @endif class="grid grid-cols-[1.4fr_1fr] items-start gap-4">
        <section class="carte">
            <h2 class="mb-1 text-[0.95rem] font-semibold">Mes informations</h2>
            <p class="mb-5 text-[0.78rem] text-gris">Le nom s'affiche dans le panneau et dans la discussion avec Claude.</p>
            <form method="post" action="{{ route('compte.profil') }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
                @csrf
                <label class="flex flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Nom affiché</span>
                    <span class="champ-boite {{ $champ('name') }}">
                        <x-heroicon-o-user class="size-[1.1rem] shrink-0 text-gris-2" />
                        <input type="text" name="name" value="{{ old('name', $moi->name) }}" maxlength="60" autocomplete="name" placeholder="{{ $moi->username }}">
                    </span>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Identifiant (pour se connecter)</span>
                    <span class="champ-boite {{ $champ('username') }}">
                        <x-heroicon-o-at-symbol class="size-[1.1rem] shrink-0 text-gris-2" />
                        <input type="text" name="username" value="{{ old('username', $moi->username) }}" maxlength="40" autocomplete="username" required spellcheck="false">
                    </span>
                    <span class="text-[0.72rem] text-gris-2">Lettres, chiffres, point et tirets. Les majuscules ne comptent pas à la connexion.</span>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Mot de passe actuel (seulement pour changer d'identifiant)</span>
                    <span class="champ-boite {{ $champ('confirmation') }}">
                        <x-heroicon-o-lock-closed class="size-[1.1rem] shrink-0 text-gris-2" />
                        <input type="password" name="confirmation" autocomplete="current-password" maxlength="200">
                    </span>
                </label>
                @if ($errors->hasAny(['name', 'username', 'confirmation']))
                    <p class="flex items-center gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" /> {{ $errors->first('username') ?: ($errors->first('confirmation') ?: $errors->first('name')) }}</p>
                @endif
                <div><button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">Enregistrer</button></div>
            </form>
        </section>
        <section class="carte">
            <h2 class="mb-3 text-[0.95rem] font-semibold">Détails du compte</h2>
            <dl class="flex flex-col text-[0.84rem]">
                @foreach ([
                    ['Rôle', 'Administrateur', 'texte'],
                    ['Compte créé le', $moi->created_at, 'date'],
                    ['Créé par', $moi->createur?->affiche() ?? 'Le serveur', 'texte'],
                    ['Dernière connexion', $moi->derniere_connexion_at, 'date'],
                    ['Depuis l\'adresse', $moi->derniere_connexion_ip ?? '-', 'mono'],
                    ['Mot de passe changé le', $moi->mot_de_passe_change_at, 'date'],
                ] as [$libelle, $valeur, $type])
                    <div class="flex justify-between gap-4 border-t border-bord py-3">
                        <dt class="text-gris">{{ $libelle }}</dt>
                        <dd class="{{ $type === 'mono' ? 'font-mono text-[0.8rem]' : '' }}">@if ($type === 'date') @include('partials.date', ['d' => $valeur]) @else {{ $valeur }} @endif</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    {{-- Mot de passe --}}
    <div data-panneau="mot-de-passe" @if ($initial !== 'mot-de-passe') hidden @endif class="grid grid-cols-[1.4fr_1fr] items-start gap-4">
        <section class="carte">
            <h2 class="mb-1 text-[0.95rem] font-semibold">Changer mon mot de passe</h2>
            <p class="mb-5 text-[0.78rem] text-gris">Vos autres sessions ouvertes seront fermées.</p>
            <form method="post" action="{{ route('compte.mdp') }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
                @csrf
                @foreach ([
                    ['actuel', 'Mot de passe actuel', 'current-password', 'lock-closed'],
                    ['nouveau', 'Nouveau mot de passe', 'new-password', 'key'],
                    ['nouveau_confirmation', 'Nouveau mot de passe, encore une fois', 'new-password', 'key'],
                ] as [$nom, $libelle, $auto, $icone])
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[0.78rem] text-gris">{{ $libelle }}</span>
                        <span class="champ-boite {{ $champ($nom) }}">
                            <x-dynamic-component :component="'heroicon-o-'.$icone" class="size-[1.1rem] shrink-0 text-gris-2" />
                            <input type="password" name="{{ $nom }}" autocomplete="{{ $auto }}" maxlength="200" required>
                        </span>
                    </label>
                @endforeach
                @if ($errors->hasAny(['actuel', 'nouveau', 'nouveau_confirmation']))
                    <p class="flex items-center gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" /> {{ $errors->first('actuel') ?: $errors->first('nouveau') }}</p>
                @endif
                <div><button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">Changer le mot de passe</button></div>
            </form>
        </section>
        <section class="carte flex flex-col gap-3 text-[0.82rem]">
            <h2 class="text-[0.95rem] font-semibold">Un bon mot de passe</h2>
            @foreach ([
                ['check-circle', '8 caractères au moins, avec des lettres et des chiffres.'],
                ['check-circle', 'Différent de tous vos autres comptes.'],
                ['check-circle', 'Jamais envoyé par message ni écrit sur un papier.'],
            ] as [$icone, $texte])
                <p class="flex items-start gap-2 text-gris"><x-dynamic-component :component="'heroicon-o-'.$icone" class="mt-0.5 size-4 shrink-0 text-vert" />{{ $texte }}</p>
            @endforeach
            <p class="mt-2 border-t border-bord pt-3 text-gris-2">Dernier changement : @include('partials.date', ['d' => $moi->mot_de_passe_change_at])</p>
        </section>
    </div>

    {{-- Connexions --}}
    <div data-panneau="connexions" @if ($initial !== 'connexions') hidden @endif class="flex flex-col gap-4">
        <div class="grid grid-cols-3 gap-4">
            @foreach ([
                ['check-circle', 'Connexions réussies', $reussies, '30 derniers jours', 'text-vert'],
                ['x-circle', 'Essais refusés', $refusees, '30 derniers jours, avec votre identifiant', $refusees ? 'text-rouge' : 'text-gris'],
                ['map-pin', 'Dernière adresse', $moi->derniere_connexion_ip ?? '-', 'utilisée pour vous connecter', 'text-gris'],
            ] as [$icone, $titre, $valeur, $detail, $couleur])
                <section class="carte flex items-center gap-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-bord {{ $couleur }}"><x-dynamic-component :component="'heroicon-o-'.$icone" class="size-5" /></span>
                    <div class="flex min-w-0 flex-col">
                        <span class="text-[0.74rem] text-gris">{{ $titre }}</span>
                        <span class="truncate text-[1.35rem] leading-tight font-semibold {{ is_string($valeur) ? 'font-mono text-[1.05rem]' : '' }}">{{ $valeur }}</span>
                        <span class="truncate text-[0.68rem] text-gris-2">{{ $detail }}</span>
                    </div>
                </section>
            @endforeach
        </div>
        <section class="carte">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-[0.95rem] font-semibold">Historique de connexion</h2>
                <span class="text-[0.72rem] text-gris-2">les 60 derniers essais avec votre compte</span>
            </div>
            @include('partials.connexions', ['connexions' => $connexions])
        </section>
    </div>

    {{-- Sessions ouvertes --}}
    <div data-panneau="sessions" @if ($initial !== 'sessions') hidden @endif x-data="actions" class="flex flex-col gap-4">
        <section class="carte">
            <div class="mb-4 flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-[0.95rem] font-semibold">Sessions ouvertes</h2>
                    <p class="mt-0.5 text-[0.78rem] text-gris">Les appareils connectés à votre compte. Une session se ferme seule après 2 h sans action, et au plus tard après 12 h.</p>
                </div>
                @if ($sessions->where('actuelle', false)->count())
                    <button type="button" class="bouton bouton-petit bouton-danger shrink-0" x-on:click="confirmer"
                            data-action="{{ route('compte.sessions.autres') }}" data-methode="DELETE" data-danger="1"
                            data-titre="Fermer les autres sessions ?" data-texte="Les autres appareils seront déconnectés tout de suite. Cette session reste ouverte."
                            data-bouton="Fermer les autres">Fermer les autres sessions</button>
                @endif
            </div>
            <div class="flex flex-col gap-2">
                @foreach ($sessions as $s)
                    <div class="flex items-center gap-4 rounded-xl border {{ $s->actuelle ? 'border-white/25 bg-carte-2' : 'border-bord bg-carte' }} p-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-bord text-gris">
                            @if ($s->mobile)<x-heroicon-o-device-phone-mobile class="size-5" />@else<x-heroicon-o-computer-desktop class="size-5" />@endif
                        </span>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <span class="flex items-center gap-2 text-[0.86rem] font-medium">
                                {{ $s->appareil ?: 'Appareil inconnu' }}
                                @if ($s->actuelle)<span class="rounded-full bg-white px-2 py-0.5 text-[0.64rem] font-medium text-black">Cette session</span>@endif
                            </span>
                            <span class="truncate text-[0.74rem] text-gris"><span class="font-mono">{{ $s->ip ?? '-' }}</span> · {{ $s->actuelle ? 'en ce moment' : 'dernière activité '.$s->activite->locale('fr')->diffForHumans() }}</span>
                        </div>
                        @unless ($s->actuelle)
                            <button type="button" class="bouton bouton-petit shrink-0" x-on:click="confirmer"
                                    data-action="{{ route('compte.sessions.fermer', $s->cle) }}" data-methode="DELETE" data-danger="1"
                                    data-titre="Fermer cette session ?" data-texte="{{ $s->appareil }} ({{ $s->ip }}) sera déconnecté tout de suite."
                                    data-bouton="Fermer">Fermer</button>
                        @endunless
                    </div>
                @endforeach
                @if ($sessions->isEmpty())
                    <p class="py-6 text-center text-[0.84rem] text-gris">Aucune session ouverte.</p>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
