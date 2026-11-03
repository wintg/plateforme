@php
    /* L'accueil de Wintg Académie : la tête, puis les formations publiées, filtrées par produit (sans logo de produit). */
    $produits = $formations->pluck('produit')->unique()->values();
@endphp
<x-academie :q="$q">
  <section class="panneau panneau--nuit panneau--motif ac-tete" aria-labelledby="titre-page">
    <p class="etiquette etiquette--sombre">Wintg Académie</p>
    <h1 id="titre-page">Apprenez à utiliser nos produits.</h1>
    <p class="ac-tete__chapeau">Des formations courtes et gratuites pour bien démarrer avec Tchin, Letou et les prochains produits de Wintg.</p>
  </section>

  <section class="section ac-liste" aria-label="Les formations">
    <div class="ac-liste__tete">
      <h2>@if ($q !== '')Résultats pour « {{ $q }} »@else Les formations @endif <small>{{ $formations->count() }}</small></h2>
      @if ($produits->count() > 1)
        <div class="ac-filtres" role="group" aria-label="Produit">
          <button type="button" data-filtre="tout" aria-pressed="true">Tout</button>
          @foreach ($produits as $p)
            <button type="button" data-filtre="{{ $p }}" aria-pressed="false">{{ \App\Models\Formation::PRODUITS[$p] ?? ucfirst($p) }}</button>
          @endforeach
        </div>
      @endif
    </div>

    @if ($formations->isEmpty())
      <div class="ac-vide">
        <img src="/academie/static/img/wintg_symbole_orange.svg" alt="">
        <p>@if ($q !== '')Aucune formation ne correspond. <a href="/">Voir toutes les formations</a>@else Les premières formations arrivent très bientôt.@endif</p>
      </div>
    @else
      <div class="ac-grille">
        @foreach ($formations as $f)
          <a class="ac-carte" href="/formation/{{ $f->slug }}" data-produit="{{ $f->produit }}">
            <span class="ac-carte__image">
              @if ($f->urlCouverture())<img src="{{ $f->urlCouverture() }}" alt="" loading="lazy">@else<span class="ac-carte__sans">{{ $f->titre }}</span>@endif
            </span>
            <span class="ac-carte__corps">
              <span class="ac-carte__meta"><b>{{ $f->nomProduit() }}</b>@if ($f->duree)<span>{{ $f->duree }}</span>@endif</span>
              <strong>{{ $f->titre }}</strong>
              @if ($f->resume)<span class="ac-carte__resume">{{ $f->resume }}</span>@endif
            </span>
          </a>
        @endforeach
      </div>
    @endif
  </section>
</x-academie>
