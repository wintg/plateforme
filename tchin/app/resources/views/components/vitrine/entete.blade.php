@php
    // Le menu (17 oct. 2026) : Produits (méga-menu), Agent IA, Développeurs (méga-menu), Tarifs, Contact.
    $megas = \App\Support\Menu::complet();
    $chevron = '<svg class="entete__chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    $whatsapp = config('tchin.whatsapp_url');
@endphp

{{-- L'en-tête, modèle wintg.group : posé en haut de la page, il ne suit pas le défilement. Deux méga-menus
     (Produits, Développeurs) s'ouvrent au survol ou au clic : des colonnes de liens par catégorie, et à droite des
     cartes mises en avant (images envoyées dans /wintg/menu). La connexion ne change pas : même bouton, même bulle, même feuille. --}}
<header class="entete"
        x-data="{ menu: false, mega: null, minuteur: null, depuis: 0,
                  ouvrir(g) { clearTimeout(this.minuteur); if (this.mega !== g) { this.mega = g; this.depuis = Date.now() } },
                  plusTard() { clearTimeout(this.minuteur); this.minuteur = setTimeout(() => { this.mega = null }, 220) },
                  garder() { clearTimeout(this.minuteur) },
                  basculer(g) { clearTimeout(this.minuteur); if (this.mega === g && Date.now() - this.depuis > 450) { this.mega = null } else { this.ouvrir(g) } } }"
        x-on:keydown.escape.window="menu = false; mega = null"
        x-on:click.outside="mega = null">
    <div class="entete__barre">
        <a class="entete__logo" href="{{ route('home') }}" aria-label="Tchin - accueil">
            <img src="{{ asset('images/marque/tchin_logo_blanc.svg') }}" alt="Tchin" width="132" height="35">
        </a>

        <nav class="entete__nav" aria-label="Navigation principale">
            <ul class="entete__liens">
                <li x-on:mouseenter="ouvrir('produits')" x-on:mouseleave="plusTard()">
                    <button type="button" x-on:click="basculer('produits')" x-bind:aria-expanded="mega === 'produits'" @if (request()->routeIs('produit')) aria-current="page" @endif>Produits {!! $chevron !!}</button>
                </li>
                <li><a href="{{ route('agent-ia') }}" @if (request()->routeIs('agent-ia')) aria-current="page" @endif>Agent IA <span class="entete__pastille">Letou</span></a></li>
                <li x-on:mouseenter="ouvrir('developpeurs')" x-on:mouseleave="plusTard()">
                    <button type="button" x-on:click="basculer('developpeurs')" x-bind:aria-expanded="mega === 'developpeurs'" @if (request()->routeIs('developpeurs')) aria-current="page" @endif>Développeurs {!! $chevron !!}</button>
                </li>
                <li><a href="{{ route('tarifs') }}" @if (request()->routeIs('tarifs')) aria-current="page" @endif>Tarifs</a></li>
                <li><a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a></li>
            </ul>
        </nav>

        <div class="entete__actions">
            @if ($whatsapp)
                <a class="entete__reseau" href="{{ $whatsapp }}" target="_blank" rel="noopener" aria-label="Notre canal WhatsApp" title="Canal WhatsApp">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.57.93.95-3.48-.22-.36a9.43 9.43 0 0 1-1.45-5.03c0-5.2 4.24-9.44 9.45-9.44a9.4 9.4 0 0 1 6.68 2.77 9.38 9.38 0 0 1 2.76 6.68c0 5.21-4.24 9.44-9.45 9.44M20.08 3.9A11.26 11.26 0 0 0 12.05.58C5.8.58.7 5.68.7 11.94c0 2 .52 3.95 1.52 5.67L.6 23.5l6.03-1.58a11.3 11.3 0 0 0 5.42 1.38h.01c6.25 0 11.35-5.1 11.35-11.36 0-3.03-1.18-5.89-3.33-8.04"/></svg>
                </a>
            @endif
            @auth
                <a class="entete__connexion" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
            @else
                <button type="button" class="entete__connexion" x-data x-on:click="$store.auth.toggle()" x-bind:aria-expanded="$store.auth.show">
                    <span class="entete__connexion--long">Connexion /&nbsp;Inscription</span><span class="entete__connexion--court">Connexion</span> <span class="fleche" aria-hidden="true">→</span>
                </button>
            @endauth
        </div>

        <button type="button" class="entete__menu" x-on:click="menu = true" aria-label="Ouvrir le menu">
            <span><span></span><span></span></span>
        </button>

        {{-- Les méga-menus : les colonnes de liens par catégorie à gauche, les cartes mises en avant à droite --}}
        @foreach ($megas as $groupe => $m)
            <div @class(['mega', 'mega--riche' => $m['riche'] ?? false]) x-show="mega === '{{ $groupe }}'" x-cloak
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 x-on:mouseenter="garder()" x-on:mouseleave="plusTard()">
                <div class="mega__colonnes" style="--nb: {{ count($m['colonnes']) }}">
                    @foreach ($m['colonnes'] as $c)
                        <div class="mega__colonne">
                            <p class="mega__categorie">{{ $c['titre'] }}</p>
                            <ul>
                                @foreach ($c['liens'] as $l)
                                    <li>
                                        <a class="mega__lien" href="{{ $l['href'] }}" @if ($l['externe']) target="_blank" rel="noopener" @endif>
                                            <span class="mega__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $l['icone'] }}"/></svg></span>
                                            <span class="mega__nom">{{ $l['titre'] }}@if ($l['externe']) <span class="mega__externe" aria-hidden="true">↗</span>@endif @if ($m['riche'] ?? false)<span class="mega__phrase">{{ $l['texte'] }}</span>@endif</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
                <div class="mega__cartes">
                    @foreach ($m['cartes'] as $k)
                        <a class="mega__carte mega__carte--{{ $k['ton'] }}" href="{{ $k['href'] }}" @if ($k['externe']) target="_blank" rel="noopener" @endif>
                            <span class="mega__carte-texte">
                                <span class="mega__etiquette">{{ $k['etiquette'] }}</span>
                                <span class="mega__carte-titre">{{ $k['titre'] }}</span>
                                <span class="mega__carte-phrase">{{ $k['texte'] }}</span>
                            </span>
                            @if ($k['image'])<img class="mega__carte-image" src="{{ $k['image'] }}" alt="" loading="lazy" decoding="async">@endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- La bulle de connexion, à l'aplomb du bouton (ordinateur et tablette) --}}
        @guest
            <div x-data x-show="$store.auth.show" x-cloak
                 x-on:click.outside="$store.auth.close()"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="bulle-connexion origin-top-right">
                @include('components.auth-steps')
            </div>
        @endguest
    </div>

    {{-- Le menu du téléphone --}}
    <div class="menu-mobile" x-show="menu" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="Menu">
        <div class="menu-mobile__panneau">
            <div class="menu-mobile__haut">
                <img src="{{ asset('images/marque/tchin_logo_blanc.svg') }}" alt="Tchin">
                <button type="button" class="menu-mobile__fermer" x-on:click="menu = false" aria-label="Fermer le menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
                </button>
            </div>
            <nav class="menu-mobile__liens" aria-label="Navigation mobile">
                <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Accueil <span>→</span></a>
                @foreach ($megas as $groupe => $m)
                    <div class="menu-mobile__groupe" x-data="{ ouvert: false }">
                        <button type="button" x-on:click="ouvert = ! ouvert" x-bind:aria-expanded="ouvert">{{ $m['titre'] }} <span x-text="ouvert ? '−' : '+'">+</span></button>
                        <div x-show="ouvert" x-cloak class="menu-mobile__sous">
                            @foreach ($m['liens'] as $l)
                                <a href="{{ $l['href'] }}" @if ($l['externe']) target="_blank" rel="noopener" @endif>{{ $l['titre'] }}</a>
                            @endforeach
                        </div>
                    </div>
                    @if ($groupe === 'produits')
                        <a href="{{ route('agent-ia') }}">Agent IA <span>→</span></a>
                    @endif
                @endforeach
                <a href="{{ route('tarifs') }}" @if (request()->routeIs('tarifs')) aria-current="page" @endif>Tarifs <span>→</span></a>
                <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact <span>→</span></a>
            </nav>
            <div class="actions">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <button type="button" class="bouton bouton--principal" x-on:click="menu = false; $store.auth.open()">Connexion / Inscription <span class="fleche" aria-hidden="true">→</span></button>
                @endauth
                @if ($whatsapp)
                    <a class="bouton bouton--contour-clair" href="{{ $whatsapp }}" target="_blank" rel="noopener">Canal WhatsApp</a>
                @endif
            </div>
        </div>
    </div>
</header>
