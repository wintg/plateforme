@props(['titre' => 'Wintg Académie', 'description' => 'Les formations de Wintg pour bien utiliser Tchin, Letou et nos autres produits.', 'q' => ''])
@php
    /*
     * Wintg Académie (24 oct. 2026) : le gabarit de etude.wintg.group (servi par l'app Tchin), au dessin de
     * doc / press.wintg.group. En-tête comme Meet : logo Wintg + pastille « Académie », la recherche, « Se connecter ».
     * Quand l'en-tête sort de l'écran, la recherche devient une barre flottante en bas, au centre.
     * La connexion : bulle (ordinateur) ou feuille (téléphone), voir _connexion.blade.php et /academie/academie.js.
     */
    $moi = auth()->user();
    $tchin = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $v = fn ($f) => @filemtime(base_path('../public_html/'.$f)) ?: 1;
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $titre }}</title>
<meta name="description" content="{{ $description }}">
<meta name="theme-color" content="#171310">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Wintg Académie">
<meta property="og:title" content="{{ $titre }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:image" content="https://wintg.group/apercu/wintg_apercu_1200x630.jpg">
<link rel="icon" href="/academie/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/academie/static/fonts/Slabo27px-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/academie/static/css/polices.css?v={{ $v('academie/static/css/polices.css') }}">
<link rel="stylesheet" href="/academie/static/css/site.css?v={{ $v('academie/static/css/site.css') }}">
<link rel="stylesheet" href="/academie/academie.css?v={{ $v('academie/academie.css') }}">
</head>
<body>
<header class="entete ac-entete" data-entete>
  <div class="entete__barre ac-barre">
    <a class="ac-marque" href="/" aria-label="Wintg Académie, accueil"><img src="/academie/static/img/wintg_logo_blanc_serre.svg" alt="Wintg"><span class="ac-puce">Académie</span></a>
    <form class="ac-recherche" action="/" method="get" role="search">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
      <input type="search" name="q" value="{{ $q }}" placeholder="Chercher une formation" aria-label="Chercher une formation" autocomplete="off" data-recherche>
      <kbd class="ac-touche" data-touche>Ctrl K</kbd>
    </form>
    @if ($moi)
      <div class="ac-compte" data-compte>
        <button type="button" class="ac-compte__bouton" data-compte-ouvrir aria-haspopup="true">@if ($moi->avatarUrl())<img class="ac-compte__photo" src="{{ $moi->avatarUrl() }}" alt="">@else<span>{{ mb_strtoupper(mb_substr($moi->name ?: $moi->email, 0, 1)) }}</span>@endif<b>{{ \Illuminate\Support\Str::limit($moi->name ?: $moi->email, 18) }}</b></button>
        <div class="ac-compte__menu" data-compte-menu hidden>
          <p>{{ $moi->email }}</p>
          <a href="{{ $tchin }}{{ route('dashboard', [], false) }}" target="_blank" rel="noopener">Mon compte Tchin</a>
          <form method="post" action="/deconnexion">@csrf<button type="submit">Se déconnecter</button></form>
        </div>
      </div>
    @else
      <div class="ac-connexion-ancre">
        <button type="button" class="bouton bouton--principal ac-connexion" data-connexion-ouvrir aria-haspopup="dialog">Se connecter</button>
        @include('academie._connexion')
      </div>
    @endif
  </div>
</header>

<main>
  {{ $slot }}
</main>

{{-- La recherche flottante : apparaît en bas, au centre, quand l'en-tête n'est plus visible. --}}
<form class="ac-flottante" action="/" method="get" role="search" data-flottante aria-hidden="true">
  <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
  <input type="search" name="q" value="{{ $q }}" placeholder="Chercher une formation" aria-label="Chercher une formation" autocomplete="off" tabindex="-1" data-recherche-flottante>
  <button type="submit" tabindex="-1">Chercher</button>
</form>


<script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie_light.min.js"></script>
<script src="/academie/academie.js?v={{ $v('academie/academie.js') }}"></script>
</body>
</html>
