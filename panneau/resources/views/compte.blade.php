@extends('layouts.app')

@section('titre', 'Mon compte - Wintg')
@section('titre-court', 'Mon compte')

@section('contenu')
@php $champ = fn ($nom) => $errors->has($nom) ? 'faux' : ''; @endphp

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
    <dl class="grid shrink-0 grid-cols-4 gap-8 text-[0.78rem]">
        <div><dt class="text-gris-2">Membre depuis</dt><dd class="mt-0.5">@include('partials.date', ['d' => $moi->created_at])</dd></div>
        <div><dt class="text-gris-2">Créé par</dt><dd class="mt-0.5">{{ $moi->createur?->affiche() ?? 'Le serveur' }}</dd></div>
        <div><dt class="text-gris-2">Dernière connexion</dt><dd class="mt-0.5">@include('partials.date', ['d' => $moi->derniere_connexion_at])</dd><dd class="font-mono text-[0.7rem] text-gris-2">{{ $moi->derniere_connexion_ip ?? '' }}</dd></div>
        <div><dt class="text-gris-2">Mot de passe changé</dt><dd class="mt-0.5">@include('partials.date', ['d' => $moi->mot_de_passe_change_at])</dd></div>
    </dl>
</section>

{{-- Profil et mot de passe, côte à côte --}}
<div class="grid grid-cols-2 gap-4">
    <section class="carte flex flex-col">
        <h2 class="mb-1 text-[0.95rem] font-semibold">Mes informations</h2>
        <p class="mb-5 text-[0.78rem] text-gris">Le nom s'affiche dans le panneau et dans la discussion avec Claude.</p>
        <form method="post" action="{{ route('compte.profil') }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-1 flex-col gap-4" novalidate>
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
            <div class="mt-auto pt-1"><button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">Enregistrer</button></div>
        </form>
    </section>

    <section class="carte flex flex-col">
        <h2 class="mb-1 text-[0.95rem] font-semibold">Changer mon mot de passe</h2>
        <p class="mb-5 text-[0.78rem] text-gris">Vos autres sessions ouvertes seront fermées.</p>
        <form method="post" action="{{ route('compte.mdp') }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-1 flex-col gap-4" novalidate>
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
                    @if ($nom === 'nouveau')
                        <span class="text-[0.72rem] text-gris-2">8 caractères au moins, avec des lettres et des chiffres.</span>
                    @endif
                </label>
            @endforeach
            @if ($errors->hasAny(['actuel', 'nouveau', 'nouveau_confirmation']))
                <p class="flex items-center gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" /> {{ $errors->first('actuel') ?: $errors->first('nouveau') }}</p>
            @endif
            <div class="mt-auto pt-1"><button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">Changer le mot de passe</button></div>
        </form>
    </section>
</div>

{{-- Sessions ouvertes --}}
<section class="carte" x-data="actions">
    <div class="mb-4 flex items-center justify-between gap-4">
        <div>
            <h2 class="text-[0.95rem] font-semibold">Sessions ouvertes <span class="font-mono text-[0.78rem] font-normal text-gris-2">{{ $sessions->count() }}</span></h2>
            <p class="mt-0.5 text-[0.78rem] text-gris">Les appareils connectés à votre compte. Une session se ferme seule après {{ $inactivite }} sans action, et au plus tard après {{ $dureeMax }} h.</p>
        </div>
        @if ($sessions->where('actuelle', false)->count())
            <button type="button" class="bouton bouton-petit bouton-danger shrink-0" x-on:click="confirmer"
                    data-action="{{ route('compte.sessions.autres') }}" data-methode="DELETE" data-danger="1"
                    data-titre="Fermer les autres sessions ?" data-texte="Les autres appareils seront déconnectés tout de suite. Cette session reste ouverte."
                    data-bouton="Fermer les autres">Fermer les autres sessions</button>
        @endif
    </div>
    <div class="grid grid-cols-2 gap-2">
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
    </div>
    @if ($sessions->isEmpty())
        <p class="py-6 text-center text-[0.84rem] text-gris">Aucune session ouverte.</p>
    @endif
</section>

{{-- Historique de connexion --}}
<section class="carte">
    <div class="mb-4 flex items-center justify-between gap-4">
        <div>
            <h2 class="text-[0.95rem] font-semibold">Historique de connexion</h2>
            <p class="mt-0.5 text-[0.78rem] text-gris">Les 60 derniers essais avec votre identifiant, réussis ou non.</p>
        </div>
        <div class="flex shrink-0 items-center gap-2 text-[0.74rem]">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1d3a29] bg-[#0e1b13] px-2.5 py-1 text-[#c9f5da]"><span class="size-[0.4rem] rounded-full bg-vert"></span>{{ $reussies }} réussie(s) en 30 jours</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border {{ $refusees ? 'border-[#3d1d1d] bg-[#1b0e0e] text-red-200' : 'border-bord text-gris' }} px-2.5 py-1"><span class="size-[0.4rem] rounded-full {{ $refusees ? 'bg-rouge' : 'bg-gris-2' }}"></span>{{ $refusees }} refusé(s) en 30 jours</span>
        </div>
    </div>
    @include('partials.connexions', ['connexions' => $connexions])
</section>
@endsection
