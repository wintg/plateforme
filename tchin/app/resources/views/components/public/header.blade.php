@php
    // On n'affiche que les entrées réellement joignables : une route retirée
    // ne doit pas casser la barre.
    $nav = collect(config('tchin.nav'))
        ->filter(fn ($i) => \Illuminate\Support\Facades\Route::has($i['route'] ?? ''))
        ->values();
@endphp

<header x-data="{ menu: false }" x-on:keydown.escape.window="menu = false" class="motif sticky top-0 z-50 shrink-0">

    {{-- La barre occupe toute la largeur : pas de conteneur centré, juste une
         marge latérale. Aucun trait en bas — c'est le contenu qui commence,
         pas une frontière à dessiner. --}}
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center gap-4 sm:h-[4.3636rem] lg:gap-7">

            {{-- Logo. Le composant EST un lien : l'envelopper dans un autre
                 <a> donne un lien imbriqué, que le navigateur défait — et la
                 rangée se retrouve avec un enfant de plus. --}}
            <x-brand.logo class="shrink-0" />

            {{-- Actions.
                 Écrites ici, juste après le logo, pour venir AVANT la navigation
                 dans l’ordre de tabulation : on atteint « Connexion » sans
                 traverser tout le menu. `order-last` les replace à droite. --}}
            <div class="order-last ml-auto hidden shrink-0 items-center md:flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex h-10 items-center whitespace-nowrap rounded-full bg-ink px-5 text-base text-brand-50 transition-colors hover:bg-brand-500">Tableau de bord</a>
                @else
                    <button type="button" x-data x-on:click="$store.auth.toggle()" x-bind:aria-expanded="$store.auth.show"
                            class="inline-flex h-10 items-center whitespace-nowrap rounded-full bg-ink px-5 text-base text-brand-50 transition-colors hover:bg-brand-500">
                        Connexion&nbsp;/&nbsp;Inscription
                    </button>
                @endauth
            </div>

            {{-- Navigation, collée au logo --}}
            <nav class="hidden min-w-0 items-center gap-1 md:flex" aria-label="Navigation principale">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'whitespace-nowrap rounded-full px-3.5 py-2 text-base transition-colors',
                           'bg-ink/5 text-ink' => request()->routeIs($item['route']),
                           'text-ink/55 hover:text-ink' => ! request()->routeIs($item['route']),
                       ])>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            {{-- Connexion, petit écran : accessible sans ouvrir le menu. --}}
            @auth
                <a href="{{ route('dashboard') }}" class="ml-auto inline-flex h-10 shrink-0 items-center whitespace-nowrap rounded-full bg-ink px-4 text-sm text-brand-50 transition-colors hover:bg-brand-500 md:hidden">Tableau de bord</a>
            @else
                <button type="button" x-data x-on:click="$store.auth.toggle()"
                        class="ml-auto inline-flex h-9 shrink-0 items-center whitespace-nowrap rounded-full bg-ink px-3.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500 md:hidden">Connexion</button>
            @endauth

            {{-- Bouton menu, petit écran --}}
            <button type="button" x-on:click="menu = true" aria-label="Ouvrir le menu"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-ink/15 text-ink transition-colors hover:bg-ink hover:text-brand-50 md:hidden">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
            </button>
        </div>
    </div>

    {{-- ===== MENU, PETIT ÉCRAN =====
         Les entrées sont réunies dans une carte blanche posée sur le motif,
         plutôt qu'en lignes séparées par des filets : sur un fond texturé, un
         filet clair se perd, une carte tient. --}}
    <div x-show="menu" x-cloak class="motif fixed inset-0 z-[60] flex flex-col text-ink md:hidden" role="dialog" aria-modal="true">
        <div class="flex h-16 shrink-0 items-center justify-between px-4 sm:px-6">
            <x-brand.logo x-on:click="menu = false" />
            <button type="button" x-on:click="menu = false" aria-label="Fermer le menu"
                    class="grid h-10 w-10 place-items-center rounded-xl border border-ink/15 text-ink transition-colors hover:bg-ink hover:text-brand-50">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-4 pt-2 sm:px-6" aria-label="Navigation mobile">
            <div class="overflow-hidden rounded-3xl bg-white">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}" x-on:click="menu = false"
                       @class([
                           'flex items-center justify-between gap-3 px-5 py-4 text-lg transition-colors',
                           'border-t border-ink/[.07]' => ! $loop->first,
                           'text-brand-500' => request()->routeIs($item['route']),
                           'text-ink' => ! request()->routeIs($item['route']),
                       ])>
                        <span>{{ $item['label'] }}</span>
                        @if (request()->routeIs($item['route']))
                            <span class="h-2 w-2 shrink-0 rounded-full bg-brand-500"></span>
                        @endif
                    </a>
                @endforeach
            </div>
        </nav>

        {{-- Pied : l’action, toujours accessible --}}
        <div class="shrink-0 px-4 py-5 sm:px-6">
            @auth
                <a href="{{ route('dashboard') }}" class="flex h-12 w-full items-center justify-center rounded-full bg-ink text-base text-brand-50 transition-colors hover:bg-brand-500">Tableau de bord</a>
            @else
                <button type="button" x-on:click="menu = false; $store.auth.open()"
                        class="flex h-12 w-full items-center justify-center rounded-full bg-ink text-base text-brand-50 transition-colors hover:bg-brand-500">Connexion / Inscription</button>
            @endauth
        </div>
    </div>

    {{-- La bulle de connexion, grand écran.
         Posée ici, hors de la rangée : elle s’accroche sous l’en-tête, à
         l’aplomb du bouton. Sur téléphone c’est la feuille de <x-auth /> qui
         prend le relais — jamais les deux à la fois. --}}
    @guest
        <div class="hidden md:block">
            <div x-show="$store.auth.show" x-cloak
                 x-on:click.outside="$store.auth.close()"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-4 top-full z-[100] -mt-1 w-[23rem] origin-top-right rounded-3xl bg-white p-6 shadow-warm ring-1 ring-ink/10 sm:right-6 lg:right-8">
                {{-- La pointe de la bulle --}}
                <span class="absolute -top-2 right-10 h-4 w-4 rotate-45 border-l border-t border-ink/10 bg-white"></span>
                @include('components.auth-steps')
            </div>
        </div>
    @endguest
</header>
