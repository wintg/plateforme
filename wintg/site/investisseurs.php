<?php
/*
 * wintg.group - Investisseurs : l'essentiel pour comprendre Wintg (pas de formulaire de contact).
 * En tête, des colonnes qui montent (croissance.js). Puis : les faits clés (chiffres qui défilent), la thèse
 * (phrase qui s'allume mot à mot), nos marchés (cases collées), la gouvernance, les rapports annuels
 * (PDF générés chaque 1er janvier dans l'espace, publiés par un administrateur) et l'avertissement.
 */
require __DIR__ . '/../vitrine/gabarit.php';

$rapports = wintg_rapports();
$marches = [
    ['Togo', true], ['Bénin', true], ['Burkina Faso', true],
    ['Mali', false], ['Sénégal', false], ['Côte d’Ivoire', false],
];

page_debut([
    'titre' => 'Investisseurs',
    'chemin' => '/investisseurs',
    'croissance' => true,
    'description' => 'Wintg pour les investisseurs : faits clés, marchés, gouvernance et rapports annuels à télécharger.',
]);
bandeau_page('Investisseurs', 'Wintg, l’essentiel.', 'Ce que nous construisons, où nous allons, qui dirige l’entreprise, et nos rapports annuels à télécharger.', '', 'croissance');
?>
  <!-- 1. Faits clés : les chiffres défilent jusqu'à leur valeur -->
  <section class="section reperes" aria-labelledby="titre-faits">
    <h2 id="titre-faits" class="lecteur">Faits clés</h2>
    <ul class="reperes__liste">
      <li class="apparait"><strong data-compter="2026" data-depuis="2000">2026</strong><span>Année de fondation</span></li>
      <li class="apparait" style="--i: 1"><strong>Lomé</strong><span>Siège, au Togo</span></li>
      <li class="apparait" style="--i: 2"><strong data-compter="5">5</strong><span>Solutions en service</span></li>
      <li class="apparait" style="--i: 3"><strong data-compter="3">3</strong><span>Pays où nous sommes présents</span></li>
    </ul>
  </section>

  <!-- 2. Notre thèse : la phrase s'allume mot à mot -->
  <section class="section manifeste" aria-labelledby="titre-these">
    <p class="etiquette">Notre thèse</p>
    <h2 id="titre-these" class="manifeste__texte" data-allumer>L’Afrique de l’Ouest est jeune, mobile et entreprenante. Les solutions dont elle a besoin peuvent naître ici, à Lomé, conçues pour celles et ceux qui les utilisent chaque jour.</h2>
  </section>

  <!-- 3. Nos marchés : des cases collées, les pays d'aujourd'hui en orange -->
  <section class="section" aria-labelledby="titre-marches">
    <div class="section__entete section__entete--ligne apparait">
      <div>
        <p class="etiquette">Nos marchés</p>
        <h2 id="titre-marches" class="titre-section">De Lomé à toute l’Afrique de l’Ouest.</h2>
      </div>
      <p class="marches__legende"><span class="marches__point marches__point--actif"></span>Aujourd’hui <span class="marches__point"></span>Ensuite</p>
    </div>
    <ul class="marches">
      <?php foreach ($marches as $i => [$pays, $actif]): ?>
      <li class="apparait<?= $actif ? ' marches__pays--actif' : '' ?>" style="--i: <?= $i % 3 ?>">
        <span class="marches__point<?= $actif ? ' marches__point--actif' : '' ?>" aria-hidden="true"></span>
        <strong><?= h($pays) ?></strong>
        <span class="marches__etat"><?= $actif ? 'Nous y sommes' : 'Prochainement' ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- 4. Gouvernance -->
  <section class="panneau panneau--nuit panneau--motif gouvernance" aria-labelledby="titre-gouvernance">
    <div class="gouvernance__entete">
      <p class="etiquette etiquette--sombre">Gouvernance</p>
      <h2 id="titre-gouvernance" class="titre-section blanc">Deux cofondateurs aux commandes.</h2>
      <a class="lien-fleche gouvernance__lien" href="/equipe">L’équipe <span aria-hidden="true">→</span></a>
    </div>
    <ul class="gouvernance__liste">
      <li class="apparait"><span>01</span><h3><b>KEZIE AGBA</b> Awaki</h3><p class="gouvernance__role">CEO et cofondateur</p><p>La vision, la stratégie et les partenariats.</p></li>
      <li class="apparait" style="--i: 1"><span>02</span><h3><b>TCHONA</b> Ayéssan Samuel</h3><p class="gouvernance__role">CTO et cofondateur</p><p>La conception, la construction et la sécurité des solutions.</p></li>
    </ul>
  </section>

  <!-- 5. Les rapports annuels : générés chaque 1er janvier, publiés depuis l'espace -->
  <section class="section rapports" aria-labelledby="titre-rapports">
    <div class="apparait">
      <p class="etiquette">Rapports annuels</p>
      <h2 id="titre-rapports" class="titre-section">Chaque année, nos comptes rendus.</h2>
      <p class="chapeau rapports__chapeau">Au début de chaque année, nous publions ici le rapport de l’année écoulée, à télécharger en PDF.</p>
    </div>
    <?php if ($rapports): ?>
    <ul class="rapports__liste">
      <?php foreach ($rapports as $i => $r): ?>
      <li class="apparait" style="--i: <?= $i ?>">
        <a href="/rapports/rapport-annuel-<?= (int) $r['annee'] ?>.pdf" target="_blank" rel="noopener">
          <span class="rapports__annee"><?= (int) $r['annee'] ?></span>
          <span class="rapports__titre">Rapport annuel <?= (int) $r['annee'] ?><small>PDF · <?= max(1, (int) round($r['taille'] / 1024)) ?> Ko</small></span>
          <span class="rapports__telecharger">Télécharger <span aria-hidden="true">↓</span></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <p class="rapports__vide apparait">Le premier rapport annuel, celui de 2026, sera publié ici début 2027.</p>
    <?php endif; ?>
  </section>

  <!-- 6. Avertissement -->
  <section class="section investir-avertissement" aria-label="Avertissement">
    <p>Wintg est une entreprise privée, non cotée. Les informations de cette page sont données à titre indicatif&nbsp;; elles ne constituent ni une offre de titres, ni un conseil en investissement. Wintg ne démarche personne et ne passe par aucun intermédiaire pour ouvrir son capital. Pour devenir actionnaire, voir la page <a href="/actionnaires">Actionnaires</a>.</p>
  </section>
<?php page_fin();
