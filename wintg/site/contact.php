<?php
/*
 * wintg.group - Nous écrire.
 * En tête, le réseau de points. Puis deux grands accès directs (WhatsApp, courriel),
 * sans formulaire, et toutes nos coordonnées dans une grille fine.
 */
require __DIR__ . '/../vitrine/gabarit.php';


page_debut([
    'titre' => 'Nous écrire',
    'chemin' => '/contact',
    'reseau' => true,
    'description' => 'Écrivez à Wintg sur WhatsApp ou par courriel (contact@wintg.group). Lomé, Togo.',
]);
bandeau_page('Nous écrire', 'Parlons-en.', 'Une question, un partenariat, une idée ? Écrivez-nous sur WhatsApp ou par courriel : nous lisons chaque message.', '', 'reseau');
?>
  <!-- 1. Deux grands accès directs : WhatsApp et courriel -->
  <section class="section acces" aria-label="Nous écrire directement">
    <div class="panneau panneau--orange acces__bloc acces__bloc--wa apparait">
      <span class="acces__icone" aria-hidden="true"><?= icone_reseau('whatsapp') ?></span>
      <p class="etiquette etiquette--sur-orange">Le plus rapide</p>
      <h2>Sur WhatsApp</h2>
      <p class="acces__texte">Écrivez-nous depuis votre téléphone&nbsp;: nous répondons tous les jours.</p>
      <p class="actions">
        <a class="bouton bouton--cacao" href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank"><?= WINTG_WHATSAPP_NUMERO ?> <span class="fleche" aria-hidden="true">→</span></a>
      </p>
    </div>
    <div class="panneau panneau--nuit panneau--motif acces__bloc apparait" style="--i: 1">
      <span class="acces__icone acces__icone--sombre" aria-hidden="true"><?= icone_reseau('courriel') ?></span>
      <p class="etiquette etiquette--sombre">Pour les demandes détaillées</p>
      <h2>Par courriel</h2>
      <p class="acces__texte acces__texte--sombre">Partenariats, actionnariat, presse&nbsp;: un seul guichet.</p>
      <a class="acces__adresse" href="mailto:contact@wintg.group">contact@wintg.group <span class="fleche" aria-hidden="true">→</span></a>
    </div>
  </section>

  <!-- 2. Nos coordonnées, dans une grille fine -->
  <section class="section" aria-labelledby="titre-coordonnees">
    <div class="section__entete apparait">
      <p class="etiquette">Nos coordonnées</p>
      <h2 id="titre-coordonnees" class="titre-section">Toutes les façons de nous joindre.</h2>
    </div>
    <ul class="canaux-fins">
      <li class="apparait">
        <span class="canaux-fins__icone" aria-hidden="true"><?= icone_reseau('courriel') ?></span>
        <p class="etiquette">Courriel</p>
        <a href="mailto:contact@wintg.group">contact@wintg.group</a>
      </li>
      <li class="apparait" style="--i: 1">
        <span class="canaux-fins__icone" aria-hidden="true"><?= icone_reseau('whatsapp') ?></span>
        <p class="etiquette">WhatsApp</p>
        <a href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank"><?= WINTG_WHATSAPP_NUMERO ?></a>
      </li>
      <li class="apparait" style="--i: 2">
        <span class="canaux-fins__icone" aria-hidden="true"><?= icone_reseau('lieu') ?></span>
        <p class="etiquette">Siège</p>
        <p>Lomé, Togo</p>
      </li>
      <li class="apparait" style="--i: 3">
        <span class="canaux-fins__icone" aria-hidden="true"><?= icone_reseau('x') ?></span>
        <p class="etiquette">Réseaux</p>
        <a href="<?= WINTG_X ?>" rel="noopener" target="_blank">X · @wintg_officiel</a>
        <a href="<?= WINTG_LINKEDIN ?>" rel="noopener" target="_blank">LinkedIn · wintgofficiel</a>
        <a href="<?= WINTG_GITHUB ?>" rel="noopener" target="_blank">GitHub · wintg-grp</a>
      </li>
    </ul>
  </section>
<?php page_fin();
