<?php
/* wintg.group - page introuvable. */
require_once __DIR__ . '/../vitrine/gabarit.php';
http_response_code(404);

page_debut([
    'titre' => 'Page introuvable',
    'chemin' => '/404',
    'indexer' => false,
    'description' => 'Cette page n’existe pas ou a changé d’adresse.',
]);
bandeau_page('Erreur 404', 'Cette page n’existe pas.', 'Elle a peut-être changé d’adresse. Voici où aller.');
?>
  <section class="section">
    <ul class="perdu">
      <li><a class="lien-fleche" href="/">Accueil <span aria-hidden="true">→</span></a></li>
      <?php foreach (WINTG_MENU as $lien => $nom): ?>
      <li><a class="lien-fleche" href="<?= $lien ?>"><?= h($nom) ?> <span aria-hidden="true">→</span></a></li>
      <?php endforeach; ?>
      <li><a class="lien-fleche" href="/contact">Contact <span aria-hidden="true">→</span></a></li>
    </ul>
  </section>
<?php page_fin();
