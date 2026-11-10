@extends('layouts.panneau')

@section('titre', 'Mon compte - Wintg')
@section('titre-court', 'Mon compte')

@section('contenu')
@php($moi = auth()->user())
<div class="titre-page">
    <div>
        <h1>Mon compte</h1>
        <p class="gris">Votre identité et votre mot de passe.</p>
    </div>
</div>

<div class="grille-compte">
    <section class="carte identite">
        <div class="identite-tete">
            <span class="avatar grand">{{ $moi->initiales() }}</span>
            <div class="qui">
                <strong>{{ $moi->affiche() }}</strong>
                <span class="mono">{{ $moi->username }}</span>
            </div>
        </div>
        <div class="infos">
            <div class="info"><span>Dernière connexion</span><span>@include('partials.date', ['d' => $moi->derniere_connexion_at])</span></div>
            <div class="info"><span>Depuis l'adresse</span><span class="mono">{{ $moi->derniere_connexion_ip ?? '-' }}</span></div>
            <div class="info"><span>Mot de passe changé le</span><span>@include('partials.date', ['d' => $moi->mot_de_passe_change_at])</span></div>
            <div class="info"><span>Compte créé le</span><span>@include('partials.date', ['d' => $moi->created_at])</span></div>
        </div>
    </section>

    <section class="carte">
        <div class="carte-tete"><h2>Changer mon mot de passe</h2></div>
        <form class="formulaire" method="post" action="{{ route('compte.mdp') }}" data-attente="Enregistrement…" novalidate>
            @csrf
            <label class="champ">
                <span>Mot de passe actuel</span>
                <span class="champ-boite @error('actuel') faux @enderror">
                    @include('partials.icone', ['n' => 'cadenas'])
                    <input type="password" name="actuel" autocomplete="current-password" maxlength="200" required>
                    <button type="button" class="oeil" data-oeil aria-label="Afficher le mot de passe">
                        <span class="ouvert">@include('partials.icone', ['n' => 'oeil'])</span>
                        <span class="ferme">@include('partials.icone', ['n' => 'oeil-barre'])</span>
                    </button>
                </span>
            </label>
            <label class="champ">
                <span>Nouveau mot de passe</span>
                <span class="champ-boite @error('nouveau') faux @enderror">
                    @include('partials.icone', ['n' => 'cle'])
                    <input type="password" name="nouveau" autocomplete="new-password" maxlength="200" required>
                    <button type="button" class="oeil" data-oeil aria-label="Afficher le mot de passe">
                        <span class="ouvert">@include('partials.icone', ['n' => 'oeil'])</span>
                        <span class="ferme">@include('partials.icone', ['n' => 'oeil-barre'])</span>
                    </button>
                </span>
                <span class="aide">8 caractères au moins, avec lettres et chiffres.</span>
            </label>
            <label class="champ">
                <span>Nouveau mot de passe, encore une fois</span>
                <span class="champ-boite">
                    @include('partials.icone', ['n' => 'cle'])
                    <input type="password" name="nouveau_confirmation" autocomplete="new-password" maxlength="200" required>
                </span>
            </label>
            @if ($errors->any())
                <p class="erreur">@include('partials.icone', ['n' => 'alerte']) {{ $errors->first() }}</p>
            @endif
            <p class="gris">Vos autres sessions ouvertes seront fermées.</p>
            <button type="submit" class="bouton bouton-blanc">Changer le mot de passe</button>
        </form>
    </section>
</div>
@endsection
