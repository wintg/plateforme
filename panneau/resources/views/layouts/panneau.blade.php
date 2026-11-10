@extends('layouts.base')

@section('corps')
@php($moi = auth()->user())
<div class="seul-ordi"><img src="/img/wintg-logo.svg" alt="Wintg"><p>Ordinateur seulement</p><span>Ouvrez wintg.org depuis un ordinateur.</span></div>
<div class="pn">
    <aside class="pn-barre">
        <a href="{{ route('tableau') }}" class="pn-logo" aria-label="Wintg"><img src="/img/wintg-symbole.svg" alt=""></a>
        <a href="{{ route('tableau') }}" class="pn-lien {{ request()->routeIs('tableau') ? 'actif' : '' }}" data-bulle="Vue d'ensemble" aria-label="Vue d'ensemble">
            @include('partials.icone', ['n' => 'accueil'])
        </a>
        <a href="{{ route('admins') }}" class="pn-lien {{ request()->routeIs('admins*') ? 'actif' : '' }}" data-bulle="Administrateurs" aria-label="Administrateurs">
            @include('partials.icone', ['n' => 'utilisateurs'])
        </a>
        <div class="pn-bas">
            <a href="{{ route('compte') }}" class="pn-lien {{ request()->routeIs('compte*') ? 'actif' : '' }}" data-bulle="Mon compte" aria-label="Mon compte">
                @include('partials.icone', ['n' => 'cle'])
            </a>
            <form method="post" action="{{ route('deconnexion') }}">
                @csrf
                <button type="submit" class="pn-lien" data-bulle="Se déconnecter" aria-label="Se déconnecter">
                    @include('partials.icone', ['n' => 'sortie'])
                </button>
            </form>
        </div>
    </aside>

    <div class="pn-principal">
        <header class="pn-haut">
            <div class="fil">
                <span class="gris">Panneau</span>
                @include('partials.icone', ['n' => 'chevron'])
                <span>@yield('titre-court')</span>
            </div>
            <div class="pn-haut-droite">
                <span class="pastille mono"><span class="point vert"></span>{{ gethostname() }}</span>
                <a href="{{ route('compte') }}" class="avatar" title="{{ $moi->affiche() }}">{{ $moi->initiales() }}</a>
            </div>
        </header>

        <main class="pn-contenu">
            @yield('contenu')
        </main>
    </div>
</div>

<div class="toasts" aria-live="polite">
    @if (session('toast'))
        <div class="toast" data-toast>@include('partials.icone', ['n' => 'ok']) {{ session('toast') }}</div>
    @endif
    @if (session('toast_erreur'))
        <div class="toast erreur" data-toast>@include('partials.icone', ['n' => 'alerte']) {{ session('toast_erreur') }}</div>
    @endif
</div>

<dialog class="fenetre" id="confirmation">
    <h2 data-c-titre></h2>
    <p class="gris" data-c-texte></p>
    <form method="post" action="">
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="fenetre-actions">
            <button type="button" class="bouton" data-fermer>Annuler</button>
            <button type="submit" class="bouton bouton-blanc" data-c-bouton>Confirmer</button>
        </div>
    </form>
</dialog>
@endsection
