@extends('layouts.tw')

{{-- La coque du panneau : barre d'icônes à gauche, en-tête (recherche + Claude), contenu, tiroir Claude à droite. --}}
@section('corps')
@php
    $pageReglages = request()->routeIs('reglages') ? (request()->route('page') ?? 'general') : null;
@endphp
<div x-data="coque" class="flex min-h-screen">
    <aside class="sticky top-0 z-30 flex h-screen w-[4.25rem] shrink-0 flex-col items-center gap-2 border-r border-bord bg-fond py-4">
        <a href="{{ route('tableau') }}" class="mb-4 grid size-9 place-items-center rounded-lg bg-white" aria-label="Wintg">
            <img src="/img/wintg-symbole.svg" alt="" class="w-5 invert">
        </a>
        <a href="{{ route('tableau') }}" aria-label="Vue d'ensemble"
           class="group relative grid size-10 place-items-center rounded-lg transition {{ request()->routeIs('tableau') ? 'bg-carte-2 text-white ring-1 ring-bord' : 'text-gris hover:bg-carte hover:text-texte' }}">
            <x-heroicon-o-squares-2x2 class="size-5" />
            <span class="pointer-events-none absolute left-full ml-3 rounded-md bg-white px-2 py-1 text-[0.74rem] font-medium whitespace-nowrap text-black opacity-0 transition group-hover:opacity-100">Vue d'ensemble</span>
        </a>

        {{-- Une icône par groupe (config/pages.php) : elle ouvre la liste de ses pages ; une page sans route n'apparaît pas --}}
        @foreach (config('pages') as $gid => $g)
            @php
                $pagesG = collect($g['pages'])->filter(fn ($p) => Route::has($p['route']))->values();
                $actifG = $pagesG->contains(fn ($p) => request()->routeIs($p['motif']));
            @endphp
            @continue($pagesG->isEmpty())
            <div x-data="bulle" x-on:click.outside="fermer" x-on:keydown.escape.window="fermer" class="relative">
                <button type="button" x-on:click="basculer" x-bind:aria-expanded="ouvert" aria-controls="bulle-{{ $gid }}" aria-label="{{ $g['nom'] }}"
                        class="group relative grid size-10 place-items-center rounded-lg transition {{ $actifG ? 'bg-carte-2 text-white ring-1 ring-bord' : 'text-gris hover:bg-carte hover:text-texte' }}">
                    <x-dynamic-component :component="'heroicon-o-'.$g['icone']" class="size-5" />
                    <span x-show="ferme" class="pointer-events-none absolute left-full ml-3 rounded-md bg-white px-2 py-1 text-[0.74rem] font-medium whitespace-nowrap text-black opacity-0 transition group-hover:opacity-100">{{ $g['nom'] }}</span>
                </button>
                <div id="bulle-{{ $gid }}" x-show="ouvert" x-cloak x-transition.opacity.duration.150ms class="bulle-reglages {{ $pagesG->count() > 6 ? 'bulle-large' : '' }}" role="menu">
                    <p class="px-1.5 pb-2.5 text-[0.72rem] font-medium tracking-wide text-gris uppercase">{{ $g['nom'] }}</p>
                    <div class="{{ $pagesG->count() > 6 ? 'grid grid-cols-2 gap-0.5' : 'flex flex-col gap-0.5' }}">
                        @foreach ($pagesG as $p)
                            @php $ici = request()->routeIs($p['motif']); @endphp
                            <a href="{{ route($p['route']) }}" role="menuitem" class="tuile-reglages {{ $ici ? 'actif' : '' }}" @if ($ici) aria-current="page" @endif>
                                <span class="tuile-icone"><x-dynamic-component :component="'heroicon-o-'.$p['icone']" class="size-[1.1rem]" /></span>
                                <span class="min-w-0">
                                    <span class="block truncate text-[0.84rem] font-medium">{{ $p['nom'] }}</span>
                                    <span class="tuile-resume block truncate text-[0.7rem]">{{ $p['resume'] }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Réglages du serveur : une seule icône ; elle ouvre une bulle sur le côté avec les pages à choisir --}}
        <div x-data="bulle" x-on:click.outside="fermer" x-on:keydown.escape.window="fermer" class="relative">
            <button type="button" x-on:click="basculer" x-bind:aria-expanded="ouvert" aria-controls="bulle-reglages" aria-label="Réglages du serveur"
                    class="group relative grid size-10 place-items-center rounded-lg transition {{ $pageReglages ? 'bg-carte-2 text-white ring-1 ring-bord' : 'text-gris hover:bg-carte hover:text-texte' }}">
                <x-heroicon-o-cog-6-tooth class="size-5" />
                <span x-show="ferme" class="pointer-events-none absolute left-full ml-3 rounded-md bg-white px-2 py-1 text-[0.74rem] font-medium whitespace-nowrap text-black opacity-0 transition group-hover:opacity-100">Réglages du serveur</span>
            </button>
            <div id="bulle-reglages" x-show="ouvert" x-cloak x-transition.opacity.duration.150ms class="bulle-reglages" role="menu">
                <p class="px-1.5 pb-2.5 text-[0.72rem] font-medium tracking-wide text-gris uppercase">Réglages du serveur</p>
                <div class="flex flex-col gap-0.5">
                    @foreach (App\Support\Reglages::PAGES as $id => $pg)
                        <a href="{{ route('reglages', $id) }}" role="menuitem" class="tuile-reglages {{ $pageReglages === $id ? 'actif' : '' }}" @if ($pageReglages === $id) aria-current="page" @endif>
                            <span class="tuile-icone"><x-dynamic-component :component="'heroicon-o-'.$pg['icone']" class="size-[1.1rem]" /></span>
                            <span class="min-w-0">
                                <span class="block truncate text-[0.84rem] font-medium">{{ $pg['titre'] }}</span>
                                <span class="tuile-resume block truncate text-[0.7rem]">{{ $pg['resume'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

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
                <span class="@hasSection('titre-court-2') text-gris @endif">@yield('titre-court')</span>
                @hasSection('titre-court-2')
                    <x-heroicon-o-chevron-right class="size-3.5 text-gris-2" />
                    <span>@yield('titre-court-2')</span>
                @endif
            </nav>
            <div class="ml-auto flex items-center gap-3">
                <label class="flex h-9 w-[22rem] items-center gap-2 rounded-lg border border-bord bg-carte px-3 transition focus-within:border-white/30">
                    <x-heroicon-o-magnifying-glass class="size-4 shrink-0 text-gris" />
                    <input x-ref="recherche" type="search" placeholder="Rechercher…" autocomplete="off"
                           class="w-full bg-transparent text-[0.84rem] text-texte outline-none placeholder:text-gris-2">
                    <kbd class="shrink-0 rounded border border-bord px-1.5 font-mono text-[0.62rem] text-gris-2">Ctrl K</kbd>
                </label>
                <button type="button" x-on:click="basculerClaude" x-bind:class="classeBoutonClaude" x-bind:aria-expanded="claude"
                        class="relative flex h-9 items-center gap-2 rounded-lg border px-3 text-[0.84rem] font-medium transition">
                    <img src="/img/claude-etincelle.svg" alt="" class="size-4"> Claude
                    <span x-show="pointClaude" x-cloak class="absolute -top-1 -right-1 size-2.5 rounded-full bg-[#d97757] ring-2 ring-fond" title="Claude attend une réponse"></span>
                </button>
            </div>
        </header>

        <main class="flex w-full max-w-[92rem] flex-col gap-4 p-6">
            @yield('contenu')
        </main>
    </div>

    {{-- Le volet Claude : reste ouvert d'une page à l'autre --}}
    @include('partials.claude')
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
