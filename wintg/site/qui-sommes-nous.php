<?php
/*
 * wintg.group - Qui sommes-nous.
 * Une page qui se lit en descendant : la conviction (mots qui s'allument), les repères
 * (chiffres qui défilent), la mission et la vision, ce qui nous distingue (liste qui
 * s'éclaire au centre de l'écran), notre caractère (bande de mots qui glisse). En tête, un réseau de points qui se relient.
 */
require __DIR__ . '/../vitrine/gabarit.php';

page_debut([
    'titre' => 'Qui sommes-nous',
    'chemin' => '/qui-sommes-nous',
    'reseau' => true,
    'description' => 'Wintg est une entreprise togolaise de technologie, née à Lomé en 2026. Nous concevons des solutions simples, fiables et accessibles, pour que chacun puisse avancer, entreprendre et réussir.',
]);
bandeau_page('Qui sommes-nous', 'Nous construisons la technologie dont l’Afrique a besoin.', 'Wintg est une entreprise togolaise de technologie, née à Lomé en 2026. Nous concevons des solutions simples, fiables et accessibles, pour que chacun puisse avancer, entreprendre et réussir.', '', 'reseau');

$distinctions = [
    ['Pensé ici', 'Nos solutions naissent à Lomé, au contact de celles et ceux qui les utilisent. Elles partent de leurs usages, de leurs contraintes et de leur quotidien, pas d’un modèle venu d’ailleurs.'],
    ['Simple d’abord', 'Une bonne solution se comprend en quelques secondes. Nous retirons tout ce qui ne sert pas, pour que chacun puisse s’en servir sans mode d’emploi.'],
    ['Fiable, chaque jour', 'Ce qui porte le nom Wintg doit fonctionner, tenir dans la durée et protéger celles et ceux qui lui font confiance.'],
    ['Ouvert à tous', 'Particuliers, étudiants, entreprises, institutions&nbsp;: la même exigence pour tous, et le même respect.'],
];
$traits = [
    ['Proche', 'Nous parlons comme des personnes, pas comme une institution&nbsp;: chaleureux sans être familiers.'],
    ['Exigeante', 'Nous soignons chaque détail et nous n’annonçons que ce que nous pouvons tenir.'],
    ['Utile', 'Nous allons droit à ce qui sert&nbsp;: un fait, un chiffre, une marche à suivre.'],
    ['Sobre', 'Peu de mots, peu d’effets. La simplicité est une marque de respect.'],
];
?>
  <!-- 1. La conviction : les mots s'allument au défilement -->
  <section class="section conviction" aria-labelledby="titre-conviction">
    <p class="etiquette">Pourquoi Wintg existe</p>
    <h2 id="titre-conviction" class="manifeste__texte" data-allumer>Nous croyons que les solutions qui feront avancer l’Afrique peuvent être imaginées ici, par celles et ceux qui connaissent son quotidien. À Lomé, nous réunissons la technologie, l’exigence et l’écoute pour construire des outils qui servent vraiment.</h2>
  </section>

  <!-- 2. Les repères : des chiffres qui défilent -->
  <section class="section reperes" aria-label="Wintg en quelques repères">
    <ul class="reperes__liste">
      <li class="apparait"><strong data-compter="2026" data-depuis="1990">2026</strong><span>L’année de notre création</span></li>
      <li class="apparait" style="--i: 1"><strong>Lomé</strong><span>Notre siège, au Togo</span></li>
      <li class="apparait" style="--i: 2"><strong data-compter="2">2</strong><span>Cofondateurs à la tête de Wintg</span></li>
      <li class="apparait" style="--i: 3"><strong data-compter="5">5</strong><span>Valeurs qui guident chaque décision</span></li>
    </ul>
  </section>

  <!-- 3. Mission et vision -->
  <section class="panneau panneau--nuit panneau--motif cap" aria-label="Notre mission et notre vision">
    <div class="cap__bloc apparait">
      <p class="etiquette etiquette--sombre">Notre mission</p>
      <h2 class="cap__texte">Mettre la technologie au service de <?= cadre('l’évolution du continent.', 'Afi', 'blanc') ?></h2>
    </div>
    <div class="cap__bloc apparait" style="--i: 1">
      <p class="etiquette etiquette--sombre">Notre vision</p>
      <h2 class="cap__texte">Devenir un pilier de l’évolution technologique en Afrique, et d’abord au <span class="surligne">Togo</span>.</h2>
    </div>
  </section>

  <!-- 4. Ce qui nous distingue : le titre reste, chaque point s'éclaire au centre de l'écran -->
  <section class="section distinctions" aria-labelledby="titre-distinctions">
    <div class="distinctions__gauche">
      <p class="etiquette">Ce qui nous distingue</p>
      <h2 id="titre-distinctions" class="titre-section">Quatre engagements, tenus chaque jour.</h2>
      <p class="distinctions__compteur" aria-hidden="true"><span data-distinction-active>01</span> / 0<?= count($distinctions) ?></p>
    </div>
    <ol class="distinctions__liste">
      <?php foreach ($distinctions as $i => [$titre, $texte]): ?>
      <li class="distinction" data-distinction="0<?= $i + 1 ?>">
        <span class="distinction__numero" aria-hidden="true">0<?= $i + 1 ?></span>
        <div>
          <h3><?= h($titre) ?></h3>
          <p><?= $texte ?></p>
        </div>
      </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <!-- 5. Notre caractère : une bande de mots qui glisse avec le défilement -->
  <section class="panneau panneau--nuit panneau--motif caractere" aria-labelledby="titre-caractere">
    <div class="caractere__entete apparait">
      <p class="etiquette etiquette--sombre">Notre caractère</p>
      <h2 id="titre-caractere" class="titre-section">Quatre traits, une même voix.</h2>
    </div>
    <div class="caractere__bande" aria-hidden="true">
      <div class="caractere__piste" data-glisser>
        <?php for ($n = 0; $n < 3; $n++): foreach ($traits as [$mot]): ?>
        <span><?= h($mot) ?></span><?= etincelle('caractere__etincelle') ?>
        <?php endforeach; endfor; ?>
      </div>
    </div>
    <ul class="caractere__traits">
      <?php foreach ($traits as $i => [$mot, $texte]): ?>
      <li class="apparait" style="--i: <?= $i ?>"><h3><?= h($mot) ?></h3><p><?= $texte ?></p></li>
      <?php endforeach; ?>
    </ul>
  </section>

<?php page_fin();
