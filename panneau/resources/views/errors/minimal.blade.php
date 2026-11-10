@extends('layouts.tw')

@section('titre', 'Wintg')

@section('corps')
<main class="grid min-h-screen place-items-center p-6 text-center">
    <div class="flex flex-col items-center">
        <p class="font-mono text-[4rem] leading-none font-semibold tracking-tighter">@yield('code')</p>
        <p class="mt-3 mb-6 text-gris">@yield('message')</p>
        <a href="/" class="bouton bouton-blanc">Retour</a>
    </div>
</main>
@endsection
