@extends('layouts.tw')

{{-- La coque du panneau : barre d'icônes à gauche, en-tête (recherche + Claude), contenu, tiroir Claude à droite. --}}
@section('corps')
@php
    $liens = [
        ['route' => 'tableau', 'motif' => 'tableau', 'icone' => 'squares-2x2', 'nom' => "Vue d'ensemble"],
        ['route' => 'admins', 'motif' => 'admins*', 'icone' => 'users', 'nom' => 'Administrateurs'],
    ];
@endphp
<div x-data="coque" class="flex min-h-screen">
    <aside class="sticky top-0 z-30 flex h-screen w-[4.25rem] shrink-0 flex-col items-center gap-2 border-r border-bord bg-fond py-4">
        <a href="{{ route('tableau') }}" class="mb-4 grid size-9 place-items-center rounded-lg bg-white" aria-label="Wintg">
            <img src="/img/wintg-symbole.svg" alt="" class="w-5 invert">
        </a>
        @foreach ($liens as $l)
            @php $actif = request()->routeIs($l['motif']); @endphp
            <a href="{{ route($l['route']) }}" aria-label="{{ $l['nom'] }}"
               class="group relative grid size-10 place-items-center rounded-lg transition {{ $actif ? 'bg-carte-2 text-white ring-1 ring-bord' : 'text-gris hover:bg-carte hover:text-texte' }}">
                <x-dynamic-component :component="'heroicon-o-'.$l['icone']" class="size-5" />
                <span class="pointer-events-none absolute left-full ml-3 rounded-md bg-white px-2 py-1 text-[0.74rem] font-medium whitespace-nowrap text-black opacity-0 transition group-hover:opacity-100">{{ $l['nom'] }}</span>
            </a>
        @endforeach

        <div class="mt-auto flex flex-col items-center gap-2">
            <a href="{{ route('compte') }}" aria-label="Mon compte"
               class="group relative grid size-10 place-items-center rounded-lg transition {{ request()->routeIs('compte*') ? 'bg-carte-2 text-white ring-1 ring-bord' : 'text-gris hover:bg-carte hover:text-texte' }}">
                <x-heroicon-o-user-circle class="size-5" />
                <span class="pointer-events-none absolute left-full ml-3 rounded-md bg-white px-2 py-1 text-[0.74rem] font-medium whitespace-nowrap text-black opacity-0 transition group-hover:opacity-100">Mon compte</span>
            </a>
            <form method="post" action="{{ route('deconnexion') }}">
                @csrf
                <button type="submit" aria-label="Se déconnecter"
                        class="group relative grid size-10 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" />
                    <span class="pointer-events-none absolute left-full ml-3 rounded-md bg-white px-2 py-1 text-[0.74rem] font-medium whitespace-nowrap text-black opacity-0 transition group-hover:opacity-100">Se déconnecter</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-4 border-b border-bord bg-fond/85 px-6 backdrop-blur-md">
            <nav class="flex items-center gap-2 text-[0.85rem] whitespace-nowrap">
                <span class="text-gris">Panneau</span>
                <x-heroicon-o-chevron-right class="size-3.5 text-gris-2" />
                <span>@yield('titre-court')</span>
            </nav>
            <div class="ml-auto flex items-center gap-3">
                <label class="flex h-9 w-[22rem] items-center gap-2 rounded-lg border border-bord bg-carte px-3 transition focus-within:border-white/30">
                    <x-heroicon-o-magnifying-glass class="size-4 shrink-0 text-gris" />
                    <input x-ref="recherche" type="search" placeholder="Rechercher…" autocomplete="off"
                           class="w-full bg-transparent text-[0.84rem] text-texte outline-none placeholder:text-gris-2">
                    <kbd class="shrink-0 rounded border border-bord px-1.5 font-mono text-[0.62rem] text-gris-2">Ctrl K</kbd>
                </label>
                <button type="button" x-on:click="basculerClaude" x-bind:class="classeBoutonClaude" x-bind:aria-expanded="claude"
                        class="flex h-9 items-center gap-2 rounded-lg border px-3 text-[0.84rem] font-medium transition">
                    <x-heroicon-o-sparkles class="size-4" /> Claude
                </button>
            </div>
        </header>

        <main class="flex w-full max-w-[92rem] flex-col gap-4 p-6">
            @yield('contenu')
        </main>
    </div>

    {{-- Le tiroir Claude : reste ouvert d'une page à l'autre --}}
    <aside x-show="claude" x-cloak x-transition.opacity.duration.150ms
           class="sticky top-0 z-20 flex h-screen w-[27rem] shrink-0 flex-col border-l border-bord bg-surface">
        <div class="flex h-14 items-center justify-between border-b border-bord px-5">
            <span class="flex items-center gap-2 text-[0.92rem] font-semibold"><x-heroicon-o-sparkles class="size-4" /> Claude</span>
            <button type="button" x-on:click="fermerClaude" aria-label="Fermer" class="grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
        </div>
        <div class="flex flex-1 flex-col items-center justify-center gap-3 px-8 text-center">
            <span class="grid size-12 place-items-center rounded-xl border border-bord"><x-heroicon-o-sparkles class="size-6" /></span>
            <p class="text-[0.95rem] font-semibold">Claude arrive ici</p>
            <p class="text-[0.82rem] text-gris">La discussion avec Claude sur le serveur sera branchée dans ce volet.</p>
        </div>
    </aside>
</div>

{{-- Messages (toasts) --}}
<div class="pointer-events-none fixed top-[4.25rem] right-6 z-50 flex flex-col gap-2" aria-live="polite">
    @foreach (['toast' => false, 'toast_erreur' => true] as $cle => $erreur)
        @if (session($cle))
            <div x-data="toast" x-show="visible" x-transition.opacity.duration.300ms
                 class="pointer-events-auto flex items-center gap-2 rounded-xl px-4 py-3 text-[0.84rem] font-medium shadow-lg {{ $erreur ? 'border border-rouge/30 bg-[#241010] text-red-200' : 'bg-white text-black' }}">
                @if ($erreur)
                    <x-heroicon-o-exclamation-circle class="size-5 shrink-0" />
                @else
                    <x-heroicon-o-check-circle class="size-5 shrink-0" />
                @endif
                {{ session($cle) }}
            </div>
        @endif
    @endforeach
</div>

{{-- Fenêtre de confirmation (désactiver, supprimer…), remplie par le bouton qui l'ouvre --}}
<dialog id="confirmation" x-data="fenetre" class="fenetre">
    <h2 data-c-titre class="text-[1.1rem] font-semibold tracking-tight"></h2>
    <p data-c-texte class="mt-1 text-[0.85rem] text-gris"></p>
    <form method="post" action="" class="mt-6 flex justify-end gap-3">
        @csrf
        <input type="hidden" name="_method" value="POST">
        <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
        <button type="submit" data-c-bouton class="bouton bouton-blanc">Confirmer</button>
    </form>
</dialog>
@endsection
