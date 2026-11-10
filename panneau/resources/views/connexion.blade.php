@extends('layouts.base')

@section('titre', 'Wintg - Connexion')

@section('corps')
<main class="cx">
    <section class="cx-visuel" aria-hidden="true">
        <div class="cx-grille" data-grille data-colonnes="16" data-lignes="4"></div>
        <div class="cx-legende">
            <img src="/img/wintg-symbole.svg" alt="" class="cx-symbole">
            <p class="cx-titre">Panneau Wintg</p>
            <p class="cx-sous mono">SERVEURS · SITES · SAUVEGARDES</p>
        </div>
    </section>

    <section class="cx-zone">
        <form class="cx-form" method="post" action="{{ route('connexion.envoyer') }}" data-attente="Connexion…" novalidate>
            @csrf
            <img src="/img/wintg-logo.svg" alt="Wintg" class="cx-logo">
            <h1>Connexion</h1>
            <p class="gris">Accès réservé aux administrateurs.</p>

            @if (session('message'))
                <p class="cx-info">{{ session('message') }}</p>
            @endif

            <label class="champ">
                <span>Identifiant</span>
                <span class="champ-boite @error('identifiant') faux @enderror">
                    @include('partials.icone', ['n' => 'utilisateur'])
                    <input type="text" name="identifiant" value="{{ old('identifiant') }}" autocomplete="username"
                           autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="80" required autofocus>
                </span>
            </label>

            <label class="champ">
                <span>Mot de passe</span>
                <span class="champ-boite @error('identifiant') faux @enderror">
                    @include('partials.icone', ['n' => 'cadenas'])
                    <input type="password" name="mot_de_passe" autocomplete="current-password" maxlength="200" required>
                    <button type="button" class="oeil" data-oeil aria-label="Afficher le mot de passe">
                        <span class="ouvert">@include('partials.icone', ['n' => 'oeil'])</span>
                        <span class="ferme">@include('partials.icone', ['n' => 'oeil-barre'])</span>
                    </button>
                </span>
            </label>

            @if ($errors->any())
                <p class="erreur">@include('partials.icone', ['n' => 'alerte']) {{ $errors->first() }}</p>
            @endif

            <button type="submit" class="bouton bouton-blanc large">Se connecter</button>

            <p class="cx-pied gris">@include('partials.icone', ['n' => 'cadenas']) Connexion chiffrée · chaque accès est noté</p>
        </form>
    </section>
</main>
@endsection
