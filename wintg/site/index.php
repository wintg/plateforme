<?php
/*
 * wintg.group - l'accueil. Un panneau sombre en tête (le slogan comme sur la
 * bannière X, la carte de l'Afrique qui s'allume depuis Lomé), les logos
 * partenaires qui défilent, puis la présentation, l'approche, les valeurs,
 * la direction et le contact.
 */
require __DIR__ . '/../vitrine/gabarit.php';
page_debut([
    'titre' => 'Wintg - L’évolution africaine entre nos mains.',
    'chemin' => '/',
    'carte' => true,
    'donnees' => [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'Wintg',
        'url' => 'https://wintg.group/',
        'logo' => 'https://wintg.group/icon-512.png',
        'slogan' => 'L’évolution africaine entre nos mains.',
        'description' => 'Wintg est une entreprise togolaise de technologie qui crée ses propres solutions, concrètes, utiles et inclusives, que chacun peut utiliser.',
        'email' => 'contact@wintg.group',
        'telephone' => '+228 73 38 49 90',
        'foundingDate' => '2026',
        'founders' => [
            ['@type' => 'Person', 'name' => 'KEZIE AGBA Awaki', 'jobTitle' => 'CEO et cofondateur'],
            ['@type' => 'Person', 'name' => 'TCHONA Ayéssan Samuel', 'jobTitle' => 'CTO et cofondateur'],
        ],
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Lomé', 'addressCountry' => 'TG'],
        'sameAs' => [WINTG_X, WINTG_LINKEDIN],
    ],
]);
?>
  <section class="panneau panneau--nuit panneau--motif heros" aria-labelledby="titre-principal">
    <div class="heros__texte">
      <p class="etiquette etiquette--sombre entree" style="--i: 0">Entreprise togolaise de technologie · Lomé</p>
      <h1 id="titre-principal">
        <span class="ligne"><span class="entree" style="--i: 1">L’évolution <span class="surligne">africaine</span></span></span>
        <span class="ligne"><span class="entree" style="--i: 2"><?= cadre('entre nos mains.', 'Kossi', 'blanc') ?></span></span>
      </h1>
      <p class="heros__chapeau entree" style="--i: 3">Wintg crée ses propres solutions technologiques, concrètes, utiles et inclusives, pour que chacun puisse les utiliser.</p>
      <p class="actions entree" style="--i: 4">
        <a class="bouton bouton--principal" href="/qui-sommes-nous">Découvrir Wintg <span class="fleche" aria-hidden="true">→</span></a>
        <a class="bouton bouton--contour-clair" href="/contact">Nous écrire</a>
      </p>
    </div>
    <div class="heros__carte">
      <canvas class="carte" data-carte aria-hidden="true"></canvas>
    </div>
    <ul class="heros__faits" aria-label="Wintg en bref">
      <li><strong>2026</strong><span>Année de création</span></li>
      <li><strong>Lomé</strong><span>Notre siège, au Togo</span></li>
      <li><strong>100&nbsp;%</strong><span>Nos propres solutions</span></li>
      <li><strong>5</strong><span>Valeurs qui nous guident</span></li>
    </ul>
  </section>

  <?php defile_partenaires(partenaires()); ?>

  <!-- Qui sommes-nous : un manifeste qui s'allume mot à mot au défilement -->
  <section class="section manifeste" aria-labelledby="titre-manifeste">
    <p class="etiquette">Qui sommes-nous</p>
    <h2 id="titre-manifeste" class="manifeste__texte" data-allumer>Nous croyons que l’avenir de l’Afrique se construit ici, avec des outils pensés pour celles et ceux qui y vivent. Wintg conçoit des solutions technologiques simples, fiables et accessibles, pour que chacun puisse avancer, entreprendre et réussir.</h2>
    <div class="manifeste__pied">
      <p>Fondée à Lomé en 2026, avec une mission&nbsp;: mettre la technologie au service de l’évolution du continent.</p>
      <a class="bouton bouton--cacao" href="/qui-sommes-nous">Découvrir Wintg <span class="fleche" aria-hidden="true">→</span></a>
    </div>
  </section>

  <?php mot_des_cofondateurs(); ?>
<?php page_fin();
