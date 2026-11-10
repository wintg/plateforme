@extends('layouts.app')

@section('titre', 'Mon compte - Wintg')
@section('titre-court', 'Mon compte')

@section('contenu')
@php($moi = auth()->user())
<div class="mb-1">
    <h1 class="text-[1.5rem] font-semibold tracking-tight">Mon compte</h1>
    <p class="mt-0.5 text-[0.84rem] text-gris">Votre identité et votre mot de passe.</p>
</div>

<div class="grid grid-cols-[1fr_1.4fr] items-start gap-4">
    <section class="carte flex flex-col gap-5">
        <div class="flex items-center gap-4">
            <span class="grid size-14 place-items-center rounded-full border border-bord-fort bg-carte-2 text-[1.05rem] font-semibold">{{ $moi->initiales() }}</span>
            <div class="flex flex-col">
                <span class="text-[1.05rem] font-semibold">{{ $moi->affiche() }}</span>
                <span class="font-mono text-[0.8rem] text-gris">{{ $moi->username }}</span>
            </div>
        </div>
        <dl class="flex flex-col text-[0.85rem]">
            @foreach ([
                ['Dernière connexion', $moi->derniere_connexion_at, false],
                ['Depuis l\'adresse', $moi->derniere_connexion_ip ?? '-', true],
                ['Mot de passe changé le', $moi->mot_de_passe_change_at, false],
                ['Compte créé le', $moi->created_at, false],
            ] as [$libelle, $valeur, $texte])
                <div class="flex justify-between gap-4 border-t border-bord py-3">
                    <dt class="text-gris">{{ $libelle }}</dt>
                    <dd class="{{ $texte ? 'font-mono text-[0.8rem]' : '' }}">@if ($texte){{ $valeur }}@else @include('partials.date', ['d' => $valeur])@endif</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="carte">
        <h2 class="mb-4 text-[0.95rem] font-semibold">Changer mon mot de passe</h2>
        <form method="post" action="{{ route('compte.mdp') }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
            @csrf
            @foreach ([
                ['actuel', 'Mot de passe actuel', 'current-password', 'lock-closed'],
                ['nouveau', 'Nouveau mot de passe', 'new-password', 'key'],
                ['nouveau_confirmation', 'Nouveau mot de passe, encore une fois', 'new-password', 'key'],
            ] as [$nom, $libelle, $auto, $icone])
                <label class="flex flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">{{ $libelle }}</span>
                    <span class="champ-boite {{ $errors->has($nom) ? 'faux' : '' }}">
                        <x-dynamic-component :component="'heroicon-o-'.$icone" class="size-[1.1rem] shrink-0 text-gris-2" />
                        <input type="password" name="{{ $nom }}" autocomplete="{{ $auto }}" maxlength="200" required>
                    </span>
                    @if ($nom === 'nouveau')
                        <span class="text-[0.74rem] text-gris-2">8 caractères au moins, avec lettres et chiffres.</span>
                    @endif
                </label>
            @endforeach
            @if ($errors->any())
                <p class="flex items-center gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" /> {{ $errors->first() }}</p>
            @endif
            <p class="text-[0.8rem] text-gris">Vos autres sessions ouvertes seront fermées.</p>
            <div>
                <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">Changer le mot de passe</button>
            </div>
        </form>
    </section>
</div>
@endsection
