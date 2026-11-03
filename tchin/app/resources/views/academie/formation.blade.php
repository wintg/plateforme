@php
    /*
     * La présentation d'une formation de Wintg Académie (v3, 24 oct. 2026) : la tête, l'introduction, les objectifs et
     * le programme. Chaque leçon a ensuite sa propre page (/formation/{slug}/lecon/{n}), puis le quiz final (/quiz).
     */
    use App\Models\FormationLecon as L;
    $base = '/formation/'.$f->slug;
@endphp
<x-academie :titre="$f->titre.' - Wintg Académie'" :description="$f->resume ?: 'Une formation de Wintg Académie.'">
  <section class="panneau panneau--nuit panneau--motif ac-fiche" aria-labelledby="titre-page">
    <div class="ac-fiche__texte">
      <nav class="ariane" aria-label="Fil d’Ariane"><a href="/">Formations</a><span aria-hidden="true">/</span><span aria-current="page">{{ $f->nomProduit() }}</span></nav>
      <h1 id="titre-page">{{ $f->titre }}</h1>
      @if ($f->resume)<p class="ac-tete__chapeau">{{ $f->resume }}</p>@endif
      <p class="ac-fiche__meta">
        <span>{{ $f->nomProduit() }}</span>
        @if ($lecons->count())<span>{{ $lecons->count() }} leçons</span>@endif
        @if ($quiz->count())<span>Quiz final</span>@endif
        @if ($f->duree)<span>{{ $f->duree }}</span>@endif
        @if ($f->niveau)<span>{{ $f->niveau }}</span>@endif
      </p>
      @if ($lecons->count())<a class="bouton bouton--principal" href="{{ $base }}/lecon/1" data-fo-reprendre="{{ $f->slug }}">Commencer <span class="fleche" aria-hidden="true">→</span></a>@endif
    </div>
  </section>

  <section class="section fo-apercu">
    @if (trim((string) $f->contenu) !== '')<div class="fo-texte fo-intro">{!! L::texte($f->contenu) !!}</div>@endif

    @if ($objectifs)
      <div class="fo-objectifs">
        <p class="etiquette">Ce que vous saurez faire</p>
        <ul>@foreach ($objectifs as $o)<li>{{ $o }}</li>@endforeach</ul>
      </div>
    @endif

    @if ($lecons->count())
      <div class="fo-programme">
        <p class="etiquette">Le programme</p>
        <ol>
          @foreach ($lecons as $i => $l)
            <li><a href="{{ $base }}/lecon/{{ $i + 1 }}"><span>{{ sprintf('%02d', $i + 1) }}</span><b>{{ $l->titre }}</b>@if ($l->duree)<small>{{ $l->duree }}</small>@endif<i aria-hidden="true">→</i></a></li>
          @endforeach
          @if ($quiz->count())
            <li><a href="{{ $base }}/quiz"><span>✓</span><b>Quiz final</b><small>{{ $quiz->count() }} questions</small><i aria-hidden="true">→</i></a></li>
          @endif
        </ol>
      </div>
    @else
      <p class="ac-vide">Le contenu de cette formation arrive bientôt.</p>
    @endif
  </section>

  @if ($autres->isNotEmpty())
    <section class="section ac-liste" aria-label="Autres formations">
      <div class="ac-liste__tete"><h2>Autres formations</h2></div>
      <div class="ac-grille">
        @foreach ($autres as $a)
          <a class="ac-carte" href="/formation/{{ $a->slug }}">
            <span class="ac-carte__image">@if ($a->urlCouverture())<img src="{{ $a->urlCouverture() }}" alt="" loading="lazy">@else<span class="ac-carte__sans">{{ $a->titre }}</span>@endif</span>
            <span class="ac-carte__corps"><span class="ac-carte__meta"><b>{{ $a->nomProduit() }}</b></span><strong>{{ $a->titre }}</strong></span>
          </a>
        @endforeach
      </div>
    </section>
  @endif
</x-academie>
