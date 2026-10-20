<?php
/*
 * wintg.group - L'équipe.
 * En tête, le réseau de points (des personnes reliées). Puis la direction en grand
 * (sans photo ni fiche), le mot des cofondateurs, les carrières (vers /carrieres) et l'appel à devenir actionnaire (vers /actionnaires).
 */
require __DIR__ . '/../vitrine/gabarit.php';

$direction = [
    ['KEZIE AGBA', 'Awaki', 'CEO et cofondateur', 'Direction générale', ['La vision et la stratégie', 'Les partenariats', 'La vie de l’entreprise']],
    ['TCHONA', 'Ayéssan Samuel', 'CTO et cofondateur', 'Direction technique', ['La conception des solutions', 'Leur construction et leur fiabilité', 'La sécurité']],
];

page_debut([
    'titre' => 'L’équipe',
    'chemin' => '/equipe',
    'reseau' => true,
    'description' => 'Wintg a été fondée à Lomé par KEZIE AGBA Awaki, CEO, et TCHONA Ayéssan Samuel, CTO.',
]);
bandeau_page('L’équipe', 'Une équipe resserrée, une ambition continentale.', 'Wintg est dirigée par ses deux cofondateurs, depuis Lomé. Ensemble, ils portent la vision de l’entreprise et la construction de ses solutions.', '', 'reseau');
?>
  <!-- 1. La direction, en grand -->
  <section class="section" aria-labelledby="titre-direction">
    <div class="section__entete apparait">
      <p class="etiquette">La direction</p>
      <h2 id="titre-direction" class="titre-section">Deux cofondateurs, deux rôles complémentaires.</h2>
    </div>
    <div class="direction">
      <?php foreach ($direction as $i => [$nom, $prenom, $role, $pole, $missions]): ?>
      <article class="dirigeant-ligne apparait" style="--i: <?= $i ?>">
        <span class="dirigeant-ligne__num" aria-hidden="true">0<?= $i + 1 ?></span>
        <div class="dirigeant-ligne__nom">
          <h3><span><?= h($nom) ?></span> <?= h($prenom) ?></h3>
          <p class="dirigeant-ligne__role"><?= h($role) ?></p>
        </div>
        <div class="dirigeant-ligne__missions">
          <p class="etiquette"><?= h($pole) ?></p>
          <ul>
            <?php foreach ($missions as $m): ?>
            <li><?= h($m) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 2. Le mot des cofondateurs -->
  <?php mot_des_cofondateurs('Deux voix, une même ambition.'); ?>

  <!-- 3. Carrières -->
  <section class="section carrieres-appel" aria-labelledby="titre-carrieres">
    <div class="carrieres-appel__texte apparait">
      <p class="etiquette">Carrières chez Wintg</p>
      <h2 id="titre-carrieres" class="titre-section">L’équipe grandit. <span class="cadre">Et si c’était vous&nbsp;?<i></i><i></i><i></i><i></i></span></h2>
      <p class="chapeau">Nous recherchons des personnes curieuses et exigeantes, qui veulent construire la technologie dont l’Afrique a besoin. Chez nous, vos compétences comptent plus que vos diplômes.</p>
      <p class="actions"><a class="bouton bouton--cacao" href="/carrieres">Découvrir les carrières <span class="fleche" aria-hidden="true">→</span></a><a class="bouton bouton--contour" href="/carrieres#postes">Voir les postes ouverts</a></p>
    </div>
    <ul class="carrieres-appel__points">
      <li class="apparait"><strong>25 jours</strong><span>de congés payés par an</span></li>
      <li class="apparait" style="--i: 1"><strong>Vendredi</strong><span>fini à 13 h 30</span></li>
      <li class="apparait" style="--i: 2"><strong>Assurance</strong><span>maladie pour tous</span></li>
      <li class="apparait" style="--i: 3"><strong>En ligne</strong><span>tous nos entretiens</span></li>
    </ul>
  </section>

  <!-- 4. Devenir actionnaire -->
  <section class="panneau panneau--nuit panneau--motif rejoindre" aria-labelledby="titre-actionnaire">
    <div class="rejoindre__texte">
      <p class="etiquette etiquette--sombre">Devenir actionnaire</p>
      <h2 id="titre-actionnaire" class="titre-section">Prenez part à l’aventure Wintg.</h2>
      <p>Vous croyez, comme nous, que la technologie dont l’Afrique a besoin peut naître ici&nbsp;? Wintg ouvre la discussion aux personnes et aux organisations qui souhaitent entrer à son capital et l’accompagner sur le long terme.</p>
      <p class="actions"><a class="bouton bouton--principal" href="/actionnaires">Devenir actionnaire <span class="fleche" aria-hidden="true">→</span></a></p>
      <p class="rejoindre__note">Cette page présente une démarche de prise de contact. Elle ne constitue pas une offre de titres.</p>
    </div>
    <ol class="etapes">
      <li class="apparait"><span>1</span><div><h3>Présentez-vous</h3><p>Écrivez-nous en quelques lignes&nbsp;: qui vous êtes, et pourquoi Wintg vous intéresse.</p></div></li>
      <li class="apparait" style="--i: 1"><span>2</span><div><h3>Rencontrons-nous</h3><p>Un échange avec les cofondateurs pour partager notre vision, notre feuille de route et vos attentes.</p></div></li>
      <li class="apparait" style="--i: 2"><span>3</span><div><h3>Construisons la suite</h3><p>Si nos ambitions se rejoignent, nous étudions ensemble les modalités de votre entrée au capital.</p></div></li>
    </ol>
  </section>
<?php page_fin();
