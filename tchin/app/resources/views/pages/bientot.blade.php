{{-- La page d'un lien du menu (Produits, Agent IA, Développeurs), en attendant son vrai contenu (17 oct. 2026).
     $l = [groupe, titre, texte, image?] : voir App\Support\Menu. --}}
<x-layouts.vitrine :title="$l['titre']" :description="$l['texte']">
    <section class="panneau panneau--nuit panneau--motif bandeau-page" aria-labelledby="titre-page">
        <div class="bandeau-page__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">{{ $l['groupe'] }}</p>
            <h1 id="titre-page" class="entree" style="--i: 1">{{ $l['titre'] }}</h1>
            <p class="bandeau-page__chapeau entree" style="--i: 2">{{ $l['texte'] }}</p>
            <p class="actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('contact') }}">Nous écrire</a>
            </p>
        </div>
        @if (! empty($l['image']))
            <div class="bandeau-page__visuel entree" style="--i: 2"><img src="{{ $l['image'] }}" alt=""></div>
        @endif
    </section>

    <section class="section bandeau-page__suite">
        <p class="etiquette">En préparation</p>
        <h2 class="titre-section">Cette page arrive très bientôt.</h2>
        <p class="chapeau">Nous préparons cette page. En attendant, notre équipe vous répond sur WhatsApp.</p>
        <a class="lien-fleche" href="{{ route('contact') }}">Contacter l’équipe <span aria-hidden="true">→</span></a>
    </section>
</x-layouts.vitrine>
