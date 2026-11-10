@extends('layouts.base')

@section('titre', 'Wintg')

@section('corps')
<main class="erreur-page">
    <div>
        <p class="code mono">@yield('code')</p>
        <p>@yield('message')</p>
        <a href="/" class="bouton bouton-blanc">Retour</a>
    </div>
</main>
@endsection
