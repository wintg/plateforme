@props(['title' => null])
@php
    $sbLogo   = \App\Models\Setting::get('logo', config('tchin.logo'));
    // Compteur KYC en attente : mis en cache 30 s pour éviter une requête à chaque rendu de page.
    $kycPending = \Illuminate\Support\Facades\Cache::remember('admin.kyc_pending', 30, fn () => \App\Models\KycSubmission::where('status', 'pending')->count());
    $adminUser = \App\Models\Admin::find(session('admin_id'));
    $pdMode    = \App\Models\Setting::get('paydunya_mode', 'test'); // mode paiements (affichage)
    $publicUrl = config('tchin.url', 'https://tchin.tech');

    // Navigation groupée par domaine. Chaque item = [route, libellé, icône (path SVG), badge?].
    $groups = [
        ['label' => null, 'items' => [
            ['admin.dashboard', 'Tableau de bord', 'M4 13h6V4H4v9zm0 7h6v-5H4v5zm10 0h6V11h-6v9zm0-16v5h6V4h-6z'],
        ]],
        ['label' => 'Opérations', 'items' => [
            ['admin.merchants', 'Marchands', 'M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zM8 13a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm0 2c-2.7 0-6 1.3-6 4v2h7m5-6c-3 0-7 1.5-7 4.5V21h14v-1.5C21 16.5 17 15 14 15z'],
            ['admin.transactions', 'Transactions', 'M6 9h12l-2.8-3M18 15H6l2.8 3'],
            ['admin.links', 'Liens de paiement', 'M9.5 14.5l5-5M10.5 7.5l1.6-1.6a3.3 3.3 0 0 1 4.7 4.7L15 12.4M13.5 16.5l-1.6 1.6a3.3 3.3 0 0 1-4.7-4.7L9 11.6'],
            ['admin.clients', 'Clients', 'M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm0 2c-3.3 0-8 1.7-8 5v1h16v-1c0-3.3-4.7-5-8-5z'],
            ['admin.envois', 'Envois d’argent', 'M4 12h16m0 0-5-5m5 5-5 5'],
            ['admin.diffusion', 'Diffusion', 'M3 5.5h18v13H3zM3 7l9 6 9-6'],
        ]],
        ['label' => 'Finance & risque', 'items' => [
            ['admin.treasury', 'Trésorerie', 'M3 8h18v10H3zM3 8l3-3h12l3 3M8 13h3'],
            ['admin.operators', 'Opérateurs', 'M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM6 11a6 6 0 0 0 12 0M12 17v4'],
            ['admin.methods', 'Moyens de paiement', 'M3 8h18v10H3zM3 8l3-3h12l3 3M8 13h3'],
        ]],
        ['label' => 'Conformité', 'items' => [
            ['admin.kyc', 'Vérifications', 'M9 12l2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z', $kycPending],
        ]],
        ['label' => 'Plateforme', 'items' => [
            ['admin.db', 'Base de données', 'M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zM4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3'],
            ['admin.health', 'Santé du système', 'M3 12h4l2.5-6 4 12L16 12h5'],
            ['admin.backups', 'Sauvegardes', 'M12 4v11m0 0 4-4m-4 4-4-4M5 19h14'],
        ]],
        ['label' => 'Système', 'items' => [
            ['admin.apps', 'Applications', 'M9 8l-4 4 4 4m6-8l4 4-4 4'],
            ['admin.identity', 'Identité', 'M4 5h16v14H4zM4 9h16'],
            ['admin.social', 'Réseaux sociaux', 'M18 8a3 3 0 1 0-2.83-4H15a3 3 0 0 0 .17 1L8.83 8.5A3 3 0 1 0 9 15.5l6.17 3.5a3 3 0 1 0 .83-1.75L9.83 13.8a3 3 0 0 0 0-3.6L16 6.7A3 3 0 0 0 18 8z'],
            ['admin.locaux', 'Locaux', 'M12 21s-6.5-5.36-6.5-11a6.5 6.5 0 0 1 13 0c0 5.64-6.5 11-6.5 11zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z'],
            ['admin.neobanque', 'Néobanque', 'M3 10h18M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18M12 3l9 5H3z'],
            ['admin.academie', 'Académie', 'M12 4 2 9l10 5 10-5-10-5zM6 11v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5'],
            ['admin.letou', 'Letou', 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zm-3 8h.01M15 11h.01M8.5 15a4.5 4.5 0 0 0 7 0'],
            ['admin.demandes', 'Demandes', 'M9 12h6M9 16h6M7 4h10a2 2 0 0 1 2 2v14l-3-2-2 2-2-2-2 2-2-2-3 2V6a2 2 0 0 1 2-2z'],
            ['admin.annuaires', 'Annuaires IA', 'M12 3l2.5 5.5L20 9l-4 4 1 6-5-3-5 3 1-6-4-4 5.5-.5z'],
            ['admin.ia', 'IA : traces', 'M9 3h6M12 3v3M5 9a7 7 0 0 1 14 0v4a7 7 0 0 1-14 0zM9 12h.01M15 12h.01M9.5 16a3.5 3.5 0 0 0 5 0'],
            ['admin.avatars', 'Photos de profil', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-7 9a7 7 0 0 1 14 0'],
            ['admin.bannieres', 'Bannières', 'M3 6h18v12H3zM3 14l5-4 4 3 3-2 6 4'],
            ['admin.accueil', 'Accueil', 'M3 6h18v12H3zM3 14l5-4 4 3 3-2 6 4'],
            ['admin.menu', 'Menu du site', 'M4 6h16M4 12h16M4 18h10'],
            ['admin.trust', 'Ils nous font confiance', 'M12 21s-7-4.35-9.33-8.5A5.5 5.5 0 0 1 12 6.5a5.5 5.5 0 0 1 9.33 6C19 16.65 12 21 12 21z'],
            ['admin.settings', 'Paramètres', 'M10.3 3.3h3.4l.5 2.3 2 .8 2-1.2 2.4 2.4-1.2 2 .8 2 2.3.5v3.4l-2.3.5-.8 2 1.2 2-2.4 2.4-2-1.2-2 .8-.5 2.3h-3.4l-.5-2.3-2-.8-2 1.2L3.3 17l1.2-2-.8-2L1.4 12.5V9.1l2.3-.5.8-2-1.2-2L5.7 2.2l2 1.2 2-.8z'],
            ['admin.admins', 'Administrateurs', 'M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm-8 8a6 6 0 0 1 12 0M4 8v4M2 10h4'],
        ]],
    ];
    $active = fn ($r) => request()->routeIs($r) || request()->routeIs($r.'.*');

    // Fil d'Ariane : le groupe et la page où l'on se trouve, déduits de la navigation.
    $fil = [null, $title];
    foreach ($groups as $g) {
        foreach ($g['items'] as $it) {
            if ($active($it[0])) { $fil = [$g['label'], $it[1]]; }
        }
    }
@endphp
<x-layouts.base :title="$title ? $title.' · Admin' : 'Admin · Tchin'">
<div class="min-h-[100dvh] bg-brand-50 lg:flex" x-data="{ menu: false }">

    {{-- ===================== BARRE LATÉRALE ===================== --}}
    {{-- Sur grand écran elle est fixe et pleine hauteur ; sur mobile c'est le
         même bloc, rendu une seconde fois dans un tiroir. --}}
    <aside class="hidden shrink-0 lg:sticky lg:top-0 lg:flex lg:h-[100dvh] lg:w-64 lg:flex-col bg-ink text-brand-50">

        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-5 py-5">
            @if ($sbLogo)
                <img src="{{ $sbLogo }}" alt="Tchin" class="h-7 w-auto object-contain">
            @else
                <svg viewBox="0 0 32 32" class="h-8 w-8 shrink-0"><circle cx="16" cy="16" r="15" fill="#F2A949"/><path d="M16 7a9 9 0 0 1 0 18z" fill="#161616"/></svg>
            @endif
            <span class="text-lg tracking-tight">Tchin</span>
            <span class="rounded-full bg-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.14em] text-brand-50/70">Admin</span>
        </a>

        <div class="min-h-0 flex-1 overflow-y-auto px-3 pb-4">
            @include('admin._nav')
        </div>

        {{-- Le pied : qui est connecté, dans quel mode, et la sortie. --}}
        <div class="border-t border-white/10 p-3">
            <div class="flex items-center gap-2.5 rounded-2xl bg-white/[0.06] p-2.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-300 text-sm uppercase text-ink">{{ $adminUser ? mb_substr($adminUser->username, 0, 1) : '?' }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm">{{ $adminUser->username ?? 'Administrateur' }}</p>
                    <p class="flex items-center gap-1.5 text-[11px] text-brand-50/45">
                        <span class="h-1.5 w-1.5 rounded-full {{ $pdMode === 'live' ? 'bg-green-400' : 'bg-brand-300' }}"></span>
                        Paiements {{ $pdMode === 'live' ? 'LIVE' : 'TEST' }}
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}" class="shrink-0">
                    @csrf
                    <button class="grid h-9 w-9 place-items-center rounded-full text-brand-50/50 transition-colors hover:bg-white/10 hover:text-brand-50" title="Déconnexion" aria-label="Déconnexion">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M15 12H4m0 0l3.5-3.5M4 12l3.5 3.5M13 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ===================== ZONE PRINCIPALE ===================== --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- Barre du haut : où l'on est, et les deux raccourcis utiles. --}}
        <header class="sticky top-0 z-40 border-b border-ink/10 bg-brand-50/95 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 lg:px-8">
                <button type="button" x-on:click="menu = true" aria-label="Ouvrir le menu"
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-ink/10 bg-white text-ink/70 transition-colors hover:bg-ink hover:text-brand-50 lg:hidden">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
                </button>

                <nav aria-label="Fil d'Ariane" class="flex min-w-0 items-center gap-2 text-sm">
                    @if ($fil[0])
                        <span class="hidden text-ink/40 sm:inline">{{ $fil[0] }}</span>
                        <span class="hidden text-ink/25 sm:inline">/</span>
                    @endif
                    <span class="truncate text-ink">{{ $fil[1] ?? 'Administration' }}</span>
                </nav>

                {{-- Une seule recherche pour tout : marchand, transaction, lien, client. --}}
                <form method="GET" action="{{ route('admin.search') }}" class="ml-auto hidden min-w-0 max-w-xs flex-1 items-center gap-2 rounded-xl border border-ink/10 bg-white px-3.5 md:flex focus-within:border-brand-500">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 shrink-0 text-ink/35"><path d="M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <input name="q" value="{{ request('q') }}" placeholder="Rechercher…" class="w-full bg-transparent py-2.5 text-sm outline-none">
                </form>

                <div class="ml-auto flex shrink-0 items-center gap-2 md:ml-0">
                    <span class="hidden items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] sm:inline-flex {{ $pdMode === 'live' ? 'bg-green-100 text-green-700' : 'bg-ink/[0.06] text-ink/55' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $pdMode === 'live' ? 'bg-green-600' : 'bg-ink/40' }}"></span>
                        {{ $pdMode === 'live' ? 'LIVE' : 'TEST' }}
                    </span>
                    @if ($kycPending)
                        <a href="{{ route('admin.kyc') }}" class="inline-flex items-center gap-1.5 rounded-full bg-red-600 px-3 py-1.5 text-[11px] text-white transition-colors hover:bg-red-700">
                            {{ $kycPending }} vérification{{ $kycPending > 1 ? 's' : '' }}
                        </a>
                    @endif
                    <a href="{{ route('admin.search') }}" title="Rechercher"
                       class="grid h-10 w-10 place-items-center rounded-xl border border-ink/10 bg-white text-ink/60 transition-colors hover:bg-ink hover:text-brand-50 md:hidden">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <a href="{{ $publicUrl }}" target="_blank" rel="noopener" title="Voir le site"
                       class="grid h-10 w-10 place-items-center rounded-xl border border-ink/10 bg-white text-ink/60 transition-colors hover:bg-ink hover:text-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M14 4h6v6M20 4l-8 8M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </div>
            </div>
        </header>

        <main class="min-w-0 flex-1 px-4 py-6 lg:px-8 lg:py-8">
            <div class="mx-auto max-w-[92rem]">
                @if (session('ok'))
                    <div role="status" class="mb-6 flex items-start gap-3 rounded-2xl border border-green-600/20 bg-green-50 px-4 py-3.5 text-sm text-green-700">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="mt-0.5 h-4 w-4 shrink-0"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>{{ session('ok') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mb-6 flex items-start gap-3 rounded-2xl border border-red-500/20 bg-red-50 px-4 py-3.5 text-sm text-red-600">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="mt-0.5 h-4 w-4 shrink-0"><path d="M12 8v5M12 16h.01M10.3 4.3l-7 12A2 2 0 0 0 5 19.3h14a2 2 0 0 0 1.7-3l-7-12a2 2 0 0 0-3.4 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>

    {{-- ===================== TIROIR MOBILE ===================== --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-[100] lg:hidden">
        <div class="absolute inset-0 bg-ink/60 backdrop-blur-sm" x-on:click="menu = false"></div>
        <div class="absolute inset-y-0 left-0 flex w-[84%] max-w-xs flex-col bg-ink text-brand-50"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">

            <div class="flex items-center justify-between px-5 py-5">
                <span class="flex items-center gap-2.5">
                    @if ($sbLogo)<img src="{{ $sbLogo }}" alt="Tchin" class="h-7 w-auto object-contain">@endif
                    <span class="text-lg tracking-tight">Tchin</span>
                    <span class="rounded-full bg-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.14em] text-brand-50/70">Admin</span>
                </span>
                <button type="button" x-on:click="menu = false" aria-label="Fermer" class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-brand-50/70">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg>
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto px-3 pb-4">
                @include('admin._nav')
            </div>

            <div class="border-t border-white/10 p-3">
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="mb-2 flex items-center justify-center gap-2 rounded-2xl bg-white/[0.06] px-4 py-3 text-sm text-brand-50/80">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M14 4h6v6M20 4l-8 8M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Voir le site
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="w-full rounded-2xl bg-brand-300 px-4 py-3 text-sm text-ink">Déconnexion — {{ $adminUser->username ?? '' }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>.no-scrollbar::-webkit-scrollbar{display:none}.no-scrollbar{-ms-overflow-style:none;scrollbar-width:none}.h-4\.5{height:1.125rem}.w-4\.5{width:1.125rem}</style>
</x-layouts.base>
