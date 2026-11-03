@php
    /*
     * Une page de formation de Wintg Académie (v3, 24 oct. 2026) : une leçon ($l, numéro $n), ou le quiz final ($l nul).
     * Ordinateur : le sommaire à gauche mène aux autres pages. Téléphone : une pastille flottante ouvre la feuille des
     * leçons. En bas : la page précédente et la suivante. Les quiz se corrigent sur place, sans message, puis le score.
     */
    use App\Models\FormationLecon as L;
    $base = '/formation/'.$f->slug;
    $total = $lecons->count();
    $estQuiz = $l === null;
    $pages = $total + ($quiz->count() ? 1 : 0);
    $rang = $estQuiz ? $pages : $n;
    $titre = $estQuiz ? 'À vous de jouer.' : $l->titre;
    $avant = $estQuiz ? ['url' => $base.'/lecon/'.$total, 'titre' => $lecons[$total - 1]->titre, 'quoi' => 'Leçon précédente']
        : ($n > 1 ? ['url' => $base.'/lecon/'.($n - 1), 'titre' => $lecons[$n - 2]->titre, 'quoi' => 'Leçon précédente']
                  : ['url' => $base, 'titre' => 'Présentation', 'quoi' => 'Retour']);
    $apres = $estQuiz ? null
        : ($n < $total ? ['url' => $base.'/lecon/'.($n + 1), 'titre' => $lecons[$n]->titre, 'quoi' => 'Leçon suivante']
                       : ($quiz->count() ? ['url' => $base.'/quiz', 'titre' => 'Le quiz final', 'quoi' => 'Pour finir'] : null));
@endphp
<x-academie :titre="$titre.' - '.$f->titre.' - Wintg Académie'" :description="$f->resume ?: 'Une formation de Wintg Académie.'">
  <div class="fo-progression" aria-hidden="true"><i style="transform: scaleX({{ $pages ? round($rang / $pages, 3) : 0 }})"></i></div>

  <section class="panneau panneau--nuit panneau--motif fo-tete" aria-labelledby="titre-page" data-fo-page="{{ $f->slug }}" data-fo-rang="{{ $estQuiz ? 'quiz' : $n }}">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="/">Formations</a><span aria-hidden="true">/</span><a href="{{ $base }}">{{ $f->titre }}</a></nav>
    <p class="fo-tete__no">{{ $estQuiz ? 'Quiz final · '.$quiz->count().' questions' : 'Leçon '.$n.' sur '.$total.($l->duree ? ' · '.$l->duree : '') }}</p>
    <h1 id="titre-page">{{ $titre }}</h1>
  </section>

  <section class="section fo-page">
    <nav class="fo-sommaire" aria-label="Les leçons">
      <a class="fo-sommaire__retour" href="{{ $base }}">← {{ $f->titre }}</a>
      <ol>
        @foreach ($lecons as $i => $x)
          <li><a href="{{ $base }}/lecon/{{ $i + 1 }}" @class(['actif' => ! $estQuiz && $i + 1 === $n, 'vu' => $i + 1 < $rang])><span>{{ sprintf('%02d', $i + 1) }}</span><b>{{ $x->titre }}</b>@if ($x->duree)<small>{{ $x->duree }}</small>@endif</a></li>
        @endforeach
        @if ($quiz->count())
          <li><a href="{{ $base }}/quiz" @class(['actif' => $estQuiz])><span>✓</span><b>Quiz final</b><small>{{ $quiz->count() }} questions</small></a></li>
        @endif
      </ol>
    </nav>

    <div class="fo-contenu">
      @if (! $estQuiz)
        @foreach ($l->blocs ?? [] as $b)
          @switch($b['type'] ?? '')
            @case('texte')
              <div class="fo-texte">{!! L::texte($b['texte'] ?? '') !!}</div>
              @break
            @case('astuce')
              <aside class="fo-astuce"><img src="/academie/static/img/wintg_symbole_orange.svg" alt=""><div>{!! L::texte($b['texte'] ?? '') !!}</div></aside>
              @break
            @case('image')
              @if (! empty($b['chemin']))
                <figure class="fo-media"><img src="{{ L::url($b['chemin']) }}" alt="{{ $b['legende'] ?? '' }}">@if (! empty($b['legende']))<figcaption>{{ $b['legende'] }}</figcaption>@endif</figure>
              @endif
              @break
            @case('video')
              @if (! empty($b['chemin']))
                <figure class="fo-media fo-media--video"><video src="{{ L::url($b['chemin']) }}" @if (! empty($b['affiche'])) poster="{{ L::url($b['affiche']) }}" @endif controls playsinline preload="metadata"></video>@if (! empty($b['legende']))<figcaption>{{ $b['legende'] }}</figcaption>@endif</figure>
              @endif
              @break
          @endswitch
        @endforeach
      @else
        <div class="fo-texte"><p>Une question par grande idée de la formation. Touchez une réponse : la bonne s’affiche en vert, avec l’explication. Votre score apparaît à la fin.</p></div>
        @foreach ($quiz as $q => $b)
          <div class="fo-quiz" data-quiz data-bonne="{{ (int) ($b['bonne'] ?? 0) }}">
            <p class="fo-quiz__etiquette">Question {{ $q + 1 }} sur {{ $quiz->count() }}</p>
            <p class="fo-quiz__question">{{ $b['question'] ?? '' }}</p>
            <div class="fo-quiz__choix">
              @foreach ($b['choix'] ?? [] as $k => $c)
                <button type="button" data-choix="{{ $k }}"><i aria-hidden="true">{{ chr(65 + $k) }}</i><span>{{ $c }}</span></button>
              @endforeach
            </div>
            @if (! empty($b['explication']))<p class="fo-quiz__explication" data-explication hidden>{{ $b['explication'] }}</p>@endif
          </div>
        @endforeach
        <div class="fo-score" data-fo-score hidden>
          <p class="fo-score__chiffre"><b data-fo-score-bonnes>0</b><span>/ {{ $quiz->count() }}</span></p>
          <p class="fo-score__texte" data-fo-score-texte></p>
        </div>
        <div class="fo-fin"><img src="/academie/static/img/wintg_symbole_orange.svg" alt=""><p><b>Formation terminée.</b> Vous connaissez l’essentiel. Le reste s’apprend en encaissant : ouvrez votre compte Tchin et créez votre premier lien.</p></div>
      @endif

      <nav class="fo-nav" aria-label="Pages de la formation">
        <a class="fo-nav__lien fo-nav__lien--avant" href="{{ $avant['url'] }}"><span>← {{ $avant['quoi'] }}</span><b>{{ $avant['titre'] }}</b></a>
        @if ($apres)
          <a class="fo-nav__lien fo-nav__lien--apres" href="{{ $apres['url'] }}"><span>{{ $apres['quoi'] }} →</span><b>{{ $apres['titre'] }}</b></a>
        @else
          <a class="fo-nav__lien fo-nav__lien--apres" href="/"><span>Et maintenant →</span><b>Toutes les formations</b></a>
        @endif
      </nav>
    </div>
  </section>

  {{-- Téléphone : la pastille flottante et la feuille des leçons (comme la documentation). --}}
  <button type="button" class="fo-flottant" data-fo-flottant aria-haspopup="dialog">
    <span class="fo-flottant__icone" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="fo-flottant__texte"><small>{{ $estQuiz ? 'QUIZ FINAL' : 'LEÇON '.$n.' / '.$total }}</small><b>{{ $estQuiz ? $f->titre : $l->titre }}</b></span>
  </button>
  <div class="fo-feuille" data-fo-feuille hidden>
    <div class="fo-feuille__voile" data-fo-fermer></div>
    <div class="fo-feuille__boite" role="dialog" aria-modal="true" aria-labelledby="fo-feuille-titre">
      <div class="fo-feuille__tete">
        <span class="fo-feuille__image"><img src="/academie/static/img/wintg_symbole_orange.svg" alt=""></span>
        <span><strong id="fo-feuille-titre">{{ $f->titre }}</strong><small>{{ $total }} leçons{{ $quiz->count() ? ' et un quiz' : '' }}</small></span>
      </div>
      <ol class="fo-feuille__liste">
        @foreach ($lecons as $i => $x)
          <li><a href="{{ $base }}/lecon/{{ $i + 1 }}" @class(['actif' => ! $estQuiz && $i + 1 === $n])><span>{{ sprintf('%02d', $i + 1) }}</span>{{ $x->titre }}</a></li>
        @endforeach
        @if ($quiz->count())
          <li><a href="{{ $base }}/quiz" @class(['actif' => $estQuiz])><span>✓</span>Quiz final</a></li>
        @endif
      </ol>
      <button type="button" class="fo-feuille__fermer" data-fo-fermer>Fermer</button>
    </div>
  </div>
</x-academie>
