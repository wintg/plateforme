<?php
/*
 * wintg.group - Partenaires (les logos posés dans l'administration de Tchin).
 * En tête, une chaîne de maillons enlacés qui contourne le texte et fait une grande boucle à droite. Puis la bande de logos qui défile, les logos en grand,
 * ce que nous apportons à nos partenaires, et comment le devenir.
 */
require __DIR__ . '/../vitrine/gabarit.php';

$logos = partenaires();
$n = count($logos);

page_debut([
    'titre' => 'Partenaires',
    'chemin' => '/partenaires',
    'chaine' => true,
    'description' => 'Les entreprises et organisations qui avancent avec Wintg, et comment devenir partenaire.',
]);
bandeau_page('Partenaires', 'Ils avancent avec nous.', 'Des entreprises et des organisations nous font confiance. Ensemble, nous faisons avancer la technologie au service du continent.', '', 'chaine-autour');
?>
  <?php defile_partenaires($logos); ?>

  <!-- 1. Les logos : un mur de deux colonnes qui défilent sans fin -->
  <section class="section partenaires-liste" aria-labelledby="titre-logos">
    <div class="partenaires-liste__gauche apparait">
      <p class="etiquette">Ils nous font confiance</p>
      <h2 id="titre-logos" class="titre-section">Merci à nos partenaires.</h2>
      <?php if ($n): ?>
      <p class="partenaires__compte"><strong><?= $n ?></strong> partenaire<?= $n > 1 ? 's' : '' ?> à nos côtés</p>
      <?php endif; ?>
      <a class="lien-fleche partenaires-liste__vous" href="#devenir-partenaire">Votre logo ici&nbsp;? <span aria-hidden="true">→</span></a>
    </div>
    <?php if ($logos):
        // Deux colonnes qui défilent sans fin, en sens contraires. Chaque colonne a assez de tuiles pour dépasser
        // la fenêtre, puis est doublée : la seconde moitié prend le relais de la première, la boucle ne se voit pas.
        $parColonne = count($logos) * (int) ceil(4 / count($logos)); // un multiple du nombre de logos : jamais deux fois le même à la suite
        $colonnes = [];
        foreach ([0, 1] as $c) {
            $suite = [];
            for ($k = 0; count($suite) < $parColonne; $k++) {
                $suite[] = $logos[($k + $c * (int) ceil(count($logos) / 2)) % count($logos)];
            }
            $colonnes[] = $suite;
        } ?>
    <div class="mur-logos" aria-label="Les logos de nos partenaires">
      <?php foreach ($colonnes as $c => $suite): ?>
      <div class="mur-logos__colonne<?= $c ? ' mur-logos__colonne--descend' : '' ?>" style="--duree: <?= count($suite) * 5 ?>s">
        <ul class="mur-logos__piste">
          <?php foreach ([0, 1] as $copie): ?>
          <?php foreach ($suite as $i => $p):
              $lu = $c === 0 && $copie === 0 && $i < count($logos); ?>
          <li<?= $lu ? '' : ' aria-hidden="true"' ?>><img src="<?= h($p['src']) ?>" alt="<?= $lu ? h(($p['nom'] ?? '') !== '' ? $p['nom'] : 'Partenaire de Wintg') : '' ?>" loading="lazy" decoding="async" width="<?= (int) ($p['largeur'] ?? 200) ?>" height="<?= (int) ($p['hauteur'] ?? 80) ?>"></li>
          <?php endforeach; ?>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="chapeau">Les logos de nos partenaires arrivent bientôt.</p>
    <?php endif; ?>
  </section>

  <!-- 2. Ce que nous apportons -->
  <section class="section" aria-labelledby="titre-apport">
    <div class="section__entete apparait">
      <p class="etiquette">Être partenaire de Wintg</p>
      <h2 id="titre-apport" class="titre-section">Une relation simple et claire.</h2>
    </div>
    <ul class="apport">
      <li class="apparait"><span class="apport__num">01</span><h3>Des engagements tenus</h3><p>Nous disons ce que nous allons faire, puis nous le faisons. Et nous prévenons quand quelque chose change.</p></li>
      <li class="apparait" style="--i: 1"><span class="apport__num">02</span><h3>Une équipe qui répond</h3><p>Un interlocuteur direct, qui connaît votre dossier et répond à vos messages.</p></li>
      <li class="apparait" style="--i: 2"><span class="apport__num">03</span><h3>Une ambition partagée</h3><p>Faire avancer la technologie au service de l’Afrique, en commençant par le Togo.</p></li>
    </ul>
  </section>

  <!-- 3. Devenir partenaire -->
  <section class="devenir" id="devenir-partenaire" aria-labelledby="titre-devenir">
    <div class="panneau panneau--orange devenir__appel">
      <p class="etiquette etiquette--sur-orange">Devenir partenaire</p>
      <h2 id="titre-devenir">Avançons <?= cadre('ensemble.', 'Kossi') ?></h2>
      <p class="devenir__texte">Entreprise, institution, association ou média&nbsp;: si vous voulez construire quelque chose d’utile avec nous, écrivez-nous.</p>
      <p class="actions">
        <a class="bouton bouton--cacao" href="mailto:contact@wintg.group?subject=Partenariat%20avec%20Wintg">Écrire à contact@wintg.group <span class="fleche" aria-hidden="true">→</span></a>
        <a class="bouton bouton--contour" href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank">WhatsApp</a>
      </p>
    </div>
    <div class="panneau panneau--blanc devenir__liste">
      <p class="etiquette">Dans votre message</p>
      <h3 class="devenir__titre">Pour vous répondre vite, dites-nous&nbsp;:</h3>
      <ol>
        <li class="apparait"><span>01</span><div><strong>Qui vous êtes</strong><p>Votre organisation, votre activité, votre pays.</p></div></li>
        <li class="apparait" style="--i: 1"><span>02</span><div><strong>Ce que vous imaginez</strong><p>L’idée de collaboration, en quelques lignes.</p></div></li>
        <li class="apparait" style="--i: 2"><span>03</span><div><strong>Comment vous joindre</strong><p>La personne à contacter, son courriel ou son WhatsApp.</p></div></li>
      </ol>
      <p class="devenir__delai">Nous lisons chaque message et nous revenons vers vous.</p>
    </div>
  </section>
<?php page_fin();
