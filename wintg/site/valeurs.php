<?php
/*
 * wintg.group - Nos valeurs.
 * En tête, le nœud 3D. Puis une phrase qui s'allume mot à mot, les cinq valeurs
 * à parcourir (une liste à gauche, la valeur choisie en grand à droite, avec ce qu'elle
 * veut dire concrètement).
 */
require __DIR__ . '/../vitrine/gabarit.php';

$valeurs = [
    ['Nous formons une famille', 'Famille', 'Chez Wintg, chacun compte vraiment. Nous avançons ensemble, nous nous soutenons dans les moments difficiles et nous célébrons chaque réussite collectivement. La confiance, l’entraide et le respect mutuel sont le socle de tout ce que nous entreprenons, parce qu’on ne construit rien de grand seul.',
        ['Personne ne reste seul face à une difficulté.', 'Chaque réussite se fête ensemble.', 'La confiance se donne, et elle se mérite chaque jour.']],
    ['Nous encourageons la collaboration', 'Collaboration', 'Les meilleures idées naissent quand on les partage. Nous travaillons à découvert, entre nous comme avec nos partenaires, et nous disons les choses clairement.',
        ['Les décisions se prennent à découvert.', 'Ce que nous apprenons, nous le partageons.', 'Nos partenaires savent où nous en sommes, dans les bons comme dans les mauvais moments.']],
    ['Nous avons des normes ambitieuses', 'Ambition', 'Nous visons haut, y compris dans les détails que personne ne remarque. Ce qui porte le nom Wintg doit être fiable, soigné et durable.',
        ['Nous vérifions avant de livrer.', 'Le détail invisible compte autant que le visible.', 'Nous préférons faire moins, mais bien.']],
    ['Nous privilégions le client', 'Le client d’abord', 'Tout part de la personne qui utilise nos solutions. Avant de construire, nous écoutons&nbsp;; après avoir livré, nous restons là.',
        ['Nous écoutons avant de construire.', 'Chaque message reçoit une réponse.', 'Après la livraison, nous restons là.']],
    ['Nous sommes frugaux', 'Frugalité', 'Chaque ressource compte. Nous faisons simple, nous dépensons là où cela sert vraiment, et la contrainte nous rend inventifs.',
        ['Chaque franc dépensé doit servir.', 'La simplicité avant la surenchère.', 'La contrainte nous pousse à inventer.']],
];

page_debut([
    'titre' => 'Nos valeurs',
    'chemin' => '/valeurs',
    'sculpture' => true,
    'description' => 'Les cinq engagements de Wintg : la famille, la collaboration, des normes ambitieuses, le client d’abord et la frugalité.',
]);
bandeau_page('Nos valeurs', 'Cinq engagements, tenus chaque jour.', 'Ils guident l’entreprise au quotidien, dans ce que nous construisons comme dans notre manière de travailler ensemble.', '', 'sculpture');
?>
  <!-- 1. Une phrase qui s'allume mot à mot -->
  <section class="section conviction" aria-labelledby="titre-intro">
    <p class="etiquette">Ce qui nous guide</p>
    <h2 id="titre-intro" class="manifeste__texte" data-allumer>Nos valeurs ne sont pas des slogans affichés au mur. Ce sont cinq engagements que nous tenons chaque jour, entre nous comme avec celles et ceux qui utilisent nos solutions.</h2>
  </section>

  <!-- 2. Les cinq valeurs : la liste à gauche, la valeur choisie en grand à droite -->
  <section class="panneau panneau--nuit panneau--motif valeurs-explorer" aria-labelledby="titre-valeurs" data-valeurs>
    <div class="valeurs-explorer__gauche">
      <p class="etiquette etiquette--sombre">Nos cinq valeurs</p>
      <h2 id="titre-valeurs" class="titre-section">Choisissez une valeur.</h2>
      <div class="valeurs-explorer__liste" role="tablist" aria-label="Nos valeurs">
        <?php foreach ($valeurs as $i => [$titre, $court]): ?>
        <button type="button" role="tab" id="valeur-onglet-<?= $i ?>" aria-controls="valeur-<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i ? ' tabindex="-1"' : '' ?>>
          <span class="valeurs-explorer__num">0<?= $i + 1 ?></span><span><?= h($court) ?></span><span class="valeurs-explorer__fleche" aria-hidden="true">→</span>
        </button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="valeurs-explorer__droite">
      <?php foreach ($valeurs as $i => [$titre, $court, $texte, $concret]): ?>
      <article class="valeur-detail" role="tabpanel" id="valeur-<?= $i ?>" aria-labelledby="valeur-onglet-<?= $i ?>"<?= $i ? ' hidden' : '' ?>>
        <span class="valeur-detail__numero" aria-hidden="true">0<?= $i + 1 ?></span>
        <h3><?= h($titre) ?></h3>
        <p class="valeur-detail__texte"><?= $texte ?></p>
        <p class="etiquette etiquette--sombre">Concrètement</p>
        <ul class="valeur-detail__concret">
          <?php foreach ($concret as $c): ?>
          <li><?= h($c) ?></li>
          <?php endforeach; ?>
        </ul>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

<?php page_fin();
