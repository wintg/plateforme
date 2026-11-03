@props([
    'title' => null,
    'description' => null,
])
@php
    $cssVer = @filemtime(base_path('../public_html/css/app.css')) ?: '1';
    // Les ressources sont servies par le domaine canonique : les sous-domaines
    // (doc.tchin.tech…) ont leur propre racine et n'en possèdent pas de copie.
    $assets = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $siteName  = config('tchin.name', 'Tchin');
    $pageTitle = $title ? $title.' · '.$siteName : $siteName.' - '.config('tchin.tagline');
    $desc      = $description ?? config('tchin.description');
    $baseUrl   = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $ogImage   = \App\Models\Setting::get('logo', config('tchin.logo')) ?: $baseUrl.'/images/tchin.png';
    // L'aperçu de lien du kit Tchin v1.0 (WhatsApp, Facebook, Telegram, LinkedIn ; X en 2:1).
    $apercu    = $baseUrl.'/apercu/tchin_apercu_1200x630.jpg';
    // Pages privées / techniques : pas d'indexation Google.
    $noindex   = request()->getHost() === 'demo.tchin.tech'
        || request()->is('wintg', 'wintg/*', 'tableau-de-bord', 'liens', 'liens/*', 'transactions', 'transactions/*', 'api', 'api/*', 'verification', 'pay/*', 'compte/*');
@endphp
<!DOCTYPE html>
<html lang="fr" @class(['ecran' => \App\Support\Ecran::actif()])>
<head>
    <meta charset="utf-8">
    {{-- L'écran de droite de l'ordinateur large (components/colonne-ecran) : une page
         chargée dans son cadre se montre comme sur un téléphone, sans son en-tête ni
         sa barre du bas. Le serveur le sait par « Sec-Fetch-Dest » (App\Support\Ecran) ;
         ceci rattrape les navigateurs qui ne l'envoient pas. --}}
    <script>try { if (window.self !== window.top && window.top.location.origin === window.location.origin) { document.documentElement.classList.add('ecran') } } catch (_) {}</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>

    {{-- Référencement (partagé par tous les layouts) --}}
    <meta name="description" content="{{ $desc }}">
    <meta name="keywords" content="{{ config('tchin.keywords') }}">
    <meta name="author" content="{{ $siteName }}">
    <meta name="robots" content="{{ $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
    @if (config('tchin.google_verification'))
        <meta name="google-site-verification" content="{{ config('tchin.google_verification') }}">
    @endif
    {{-- La barre du navigateur prend la couleur du site : un bandeau noir
         au-dessus d'une page crème se lit comme une coupure. --}}
    <meta name="theme-color" content="#FDF6EC">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $desc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="{{ config('tchin.locale', 'fr_FR') }}">
    <meta property="og:image" content="{{ $apercu }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Tchin - Encaissez partout, payez qui vous voulez.">
    <meta property="og:image" content="{{ $baseUrl }}/apercu/tchin_apercu_1200x1200.jpg">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="1200">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $desc }}">
    <meta name="twitter:image" content="{{ $baseUrl }}/apercu/tchin_apercu_1200x600.jpg">
    @unless ($noindex)
    <script type="application/ld+json">{!! json_encode([
        // Clé scindée volontairement : écrite d'un bloc, Blade la prendrait pour une de ses directives.
        '@'.'context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', 'name' => $siteName, 'url' => $baseUrl, 'logo' => $ogImage, 'description' => config('tchin.description'), 'sameAs' => ['https://wa.me/'.config('tchin.contact.whatsapp', '22871230758')]],
            ['@type' => 'WebSite', 'name' => $siteName, 'url' => $baseUrl, 'inLanguage' => 'fr'],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endunless

    {{-- Favicon du kit Tchin v1.0 (dossier blanc/ : la pile blanche sur carré orange, conseillé pour les sites). --}}
    <link rel="icon" href="{{ $assets }}/images/marque/favicon.ico?v=3" sizes="48x48">
    <link rel="icon" href="{{ $assets }}/images/marque/favicon.svg?v=3" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ $assets }}/images/marque/apple-touch-icon.png?v=3">

    {{-- Slabo, dans ses DEUX tailles optiques.

         Slabo n’est pas une police à taille libre : elle est dessinée pour des
         corps précis. La 27px sert aux titres et au texte courant ; la 13px,
         plus ouverte et plus lisible en petit, prend le relais dès que le corps
         descend à 14 px ou moins (voir resources/css/tw3.css).

         Une seule graisse existe (400) : la maquette ne repose donc sur aucun
         gras réel, comme c’était déjà le cas avec Amarante.
         Les deux fichiers sont servis par nous, depuis le domaine déjà
         ouvert : passer par un tiers coûtait une résolution DNS, une poignée
         de main TLS et un aller-retour AVANT le premier texte affiché, la
         feuille de style bloquant le rendu. Sur les connexions de la zone,
         cela se voit. Les déclarations sont dans resources/css/tw3.css. --}}
    <link rel="preload" href="{{ $assets }}/fonts/slabo-27px.woff2" as="font" type="font/woff2" crossorigin>

    {{-- CSS Tailwind pré-compilé (statique — rapide même en connexion faible) --}}
    <link rel="stylesheet" href="{{ $assets }}/css/app.css?v={{ $cssVer }}">

    <style>
        :root { color-scheme: light; }
        /* Taille racine FLUIDE. Toute l'interface est en rem : elle suit donc
           cette valeur, et un bloc occupe la même part de l'écran quel que soit
           le téléphone.
           L'ancienne plage plafonnait à 16px dès 400px de large : entre un
           téléphone de 400px et un de 430px plus rien ne grandissait, et tout
           paraissait plus petit sur le grand. La plage va maintenant jusqu'à
           19px, ce qui couvre les téléphones réels sans jamais buter.
           À partir de la tablette, on fige à 16px : c'est la taille de
           référence du design, et un écran large n'a pas à grossir avec sa
           largeur. */
        html { font-size: clamp(14px, 4.4vw, 19px); }
        @media (min-width: 768px) { html { font-size: 16px; } }
        [x-cloak] { display: none !important; }
        /* L'animation de chargement du kit (23 oct. 2026) : les trois pièces Tchin s'écrivent puis s'effacent.
           Toutes les roues du site (rond qui tourne, bordure de 2) prennent leur place : orange sur fond clair,
           blanche sur fond sombre. Un seul endroit : rien à changer dans les pages. */
        .animate-spin.rounded-full.border-2 { animation: none !important; border-color: transparent !important; border-width: 0 !important;
            background: url('/images/chargement/tchin_orange_petit_x1.gif') center / contain no-repeat !important; transform: scale(1.35); }
        .animate-spin.rounded-full.border-2[class*="border-white"], .animate-spin.rounded-full.border-2[class*="border-brand-50"] {
            background-image: url('/images/chargement/tchin_blanc_petit_x1.gif') !important; }
        /* L'écran de droite : ni l'en-tête ni la barre du bas du téléphone (la page du dessous les a). */
        html.ecran .hors-ecran { display: none !important; }
        html.ecran main[data-principal] { padding-top: 1.25rem; padding-bottom: 2rem; }
        * { scrollbar-width: none; -ms-overflow-style: none; }
        *::-webkit-scrollbar { display: none; width: 0; height: 0; }
        body { -webkit-font-smoothing: antialiased; text-rendering: optimizeLegibility; }
        ::selection { background:#F2A949; color:#161616; }
        .text-balance { text-wrap: balance; }
        /* accent tracé (style compte.wintg.group) */
        .doodle-card { border: 2px solid #161616; }
        .grad-warm { background:linear-gradient(100deg,#E17A21,#F2A949 55%,#F7BF67); -webkit-background-clip:text; background-clip:text; color:transparent; }
        /* aucune animation : respect de la consigne (mouvement désactivé) */
        @media (prefers-reduced-motion: reduce) { *{ transition:none !important; } }
    </style>

    {{ $head ?? '' }}
</head>
<body class="motif min-h-[100dvh] font-sans text-ink antialiased">
    {{ $slot }}

    <x-auth />

    <script defer src="{{ $assets }}/js/alpine.min.js?v={{ $cssVer }}"></script>
    @stack('scripts')

</body>
</html>
