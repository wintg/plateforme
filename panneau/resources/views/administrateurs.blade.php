@extends('layouts.app')

@section('titre', 'Administrateurs - Wintg')
@section('titre-court', 'Administrateurs')

@section('contenu')
@php($moi = auth()->user())
<div x-data="actions" class="flex flex-col gap-4">
    <div class="mb-1 flex items-end justify-between">
        <div>
            <h1 class="flex items-center gap-3 text-[1.5rem] font-semibold tracking-tight">
                Administrateurs <span class="rounded-full border border-bord px-2.5 py-0.5 text-[0.75rem] font-medium text-gris">{{ $admins->count() }}</span>
            </h1>
            <p class="mt-0.5 text-[0.84rem] text-gris">Chacun a son propre compte.</p>
        </div>
        <button type="button" x-on:click="ouvrir" data-cible="ajout" class="bouton bouton-blanc">
            <x-heroicon-o-plus class="size-4" /> Ajouter un administrateur
        </button>
    </div>

    <section class="carte">
        <div class="grid grid-cols-[2.5rem_1.3fr_7rem_1.4fr_14rem] gap-4 pb-2 text-[0.72rem] text-gris-2">
            <span></span><span>Compte</span><span>Statut</span><span>Dernière connexion</span><span></span>
        </div>
        @foreach ($admins as $a)
            <div class="grid grid-cols-[2.5rem_1.3fr_7rem_1.4fr_14rem] items-center gap-4 border-t border-bord py-3">
                <span class="grid size-9 place-items-center rounded-full border border-bord-fort bg-carte-2 text-[0.72rem] font-semibold">{{ $a->initiales() }}</span>
                <span class="flex min-w-0 flex-col">
                    <span class="truncate text-[0.88rem] font-medium">{{ $a->affiche() }}</span>
                    <span class="truncate font-mono text-[0.74rem] text-gris">{{ $a->username }}</span>
                </span>
                <span>
                    @if ($a->is($moi))
                        <span class="rounded-full bg-white px-2.5 py-0.5 text-[0.72rem] font-medium text-black">Vous</span>
                    @elseif ($a->actif)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1d3a29] bg-[#0e1b13] px-2.5 py-0.5 text-[0.72rem] text-[#c9f5da]"><span class="size-[0.4rem] rounded-full bg-vert"></span>Actif</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#3d1d1d] bg-[#1b0e0e] px-2.5 py-0.5 text-[0.72rem] text-red-200"><span class="size-[0.4rem] rounded-full bg-rouge"></span>Désactivé</span>
                    @endif
                </span>
                <span class="flex min-w-0 flex-col">
                    <span class="text-[0.84rem]">@include('partials.date', ['d' => $a->derniere_connexion_at])</span>
                    <span class="font-mono text-[0.74rem] text-gris">{{ $a->derniere_connexion_ip ?? 'Jamais connecté' }}</span>
                </span>
                <span class="flex justify-end gap-2">
                    @unless ($a->is($moi))
                        <button type="button" class="bouton bouton-petit" x-on:click="confirmer"
                                data-action="{{ route('admins.basculer', $a) }}" data-methode="POST"
                                data-titre="{{ $a->actif ? 'Désactiver' : 'Réactiver' }} « {{ $a->username }} » ?"
                                data-texte="{{ $a->actif ? 'Ce compte ne pourra plus se connecter et ses sessions ouvertes sont fermées tout de suite.' : 'Ce compte pourra de nouveau se connecter.' }}"
                                data-bouton="{{ $a->actif ? 'Désactiver' : 'Réactiver' }}">
                            {{ $a->actif ? 'Désactiver' : 'Réactiver' }}
                        </button>
                        <button type="button" class="bouton bouton-petit bouton-danger" x-on:click="confirmer"
                                data-action="{{ route('admins.supprimer', $a) }}" data-methode="DELETE" data-danger="1"
                                data-titre="Supprimer « {{ $a->username }} » ?"
                                data-texte="Le compte est effacé pour de bon. Ses connexions restent dans le journal."
                                data-bouton="Supprimer">
                            Supprimer
                        </button>
                    @endunless
                </span>
            </div>
        @endforeach
    </section>

    <section class="carte" id="journal">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[0.95rem] font-semibold">Journal des connexions</h2>
            <span class="font-mono text-[0.74rem] text-gris">30 derniers essais</span>
        </div>
        @include('partials.connexions', ['connexions' => $connexions])
    </section>
</div>

<dialog id="ajout" x-data="fenetre" class="fenetre" @if ($errors->ajout->any()) data-ouvrir-auto="1" @endif>
    <h2 class="text-[1.1rem] font-semibold tracking-tight">Nouvel administrateur</h2>
    <p class="mt-1 text-[0.84rem] text-gris">Il se connectera sur wintg.org avec cet identifiant.</p>
    <form method="post" action="{{ route('admins.ajouter') }}" x-data="envoi" x-on:submit="envoyer" class="mt-5 flex flex-col gap-4" novalidate>
        @csrf
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Identifiant</span>
            <span class="champ-boite @error('username', 'ajout') faux @enderror">
                <x-heroicon-o-user class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="username" value="{{ old('username') }}" maxlength="40" autocomplete="off" autocapitalize="none" spellcheck="false" required>
            </span>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Nom affiché (facultatif)</span>
            <span class="champ-boite">
                <x-heroicon-o-identification class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="name" value="{{ old('name') }}" maxlength="60" autocomplete="off">
            </span>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Mot de passe</span>
            <span class="champ-boite @error('mot_de_passe', 'ajout') faux @enderror">
                <x-heroicon-o-lock-closed class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="password" name="mot_de_passe" autocomplete="new-password" maxlength="200" required>
            </span>
            <span class="text-[0.74rem] text-gris-2">8 caractères au moins, avec lettres et chiffres.</span>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Mot de passe, encore une fois</span>
            <span class="champ-boite">
                <x-heroicon-o-lock-closed class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="password" name="mot_de_passe_confirmation" autocomplete="new-password" maxlength="200" required>
            </span>
        </label>
        @if ($errors->ajout->any())
            <p class="flex items-center gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" /> {{ $errors->ajout->first() }}</p>
        @endif
        <div class="mt-2 flex justify-end gap-3">
            <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">Créer le compte</button>
        </div>
    </form>
</dialog>
@endsection
