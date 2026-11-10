<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Jamais dans les moteurs de recherche (aussi : robots.txt et en-tête X-Robots-Tag) --}}
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow">
    <meta name="referrer" content="same-origin">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#0a0a0a">
    <title>@yield('titre', 'Wintg')</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/geist.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/panneau.css?v={{ filemtime(public_path('css/panneau.css')) }}">
    <script src="/js/panneau.js?v={{ filemtime(public_path('js/panneau.js')) }}" defer></script>
</head>
<body>
@yield('corps')
</body>
</html>
