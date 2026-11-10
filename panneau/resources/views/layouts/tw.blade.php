<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Jamais dans les moteurs de recherche (aussi : robots.txt et en-tête X-Robots-Tag) --}}
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow">
    <meta name="referrer" content="same-origin">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#0a0a0a">
    <title>@yield('titre', 'Wintg')</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/geist.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    {{-- Sur téléphone ou tablette : seulement ce message --}}
    <div class="seulement-ordinateur {{ ($toujours ?? false) ? 'flex' : 'hidden max-lg:flex' }} min-h-screen flex-col items-center justify-center gap-6 px-8 text-center">
        <img src="/img/wintg-logo.svg" alt="Wintg" class="h-8 w-auto">
        <div class="flex flex-col items-center gap-2">
            <p class="text-xl font-semibold tracking-tight">Ordinateur seulement</p>
            <p class="text-sm text-gris">Ouvrez wintg.org depuis un ordinateur.</p>
        </div>
    </div>

    @unless ($toujours ?? false)
        <div class="contenu-ordinateur max-lg:hidden">
            @yield('corps')
        </div>
    @endunless
</body>
</html>
