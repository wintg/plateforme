<?php
/*
 * wintg.group - Le compte Wintg : un seul compte pour toutes nos solutions.
 * En tête, une carte de profil qui se crée (profil.js). Puis : comment ça marche, une seule identité
 * (phrase qui s'allume mot à mot), la vérification en moins de 5 minutes, les trois types de compte
 * (cases collées, comme les logos de Partenaires, avec « 14 ans minimum » à côté du titre), trois questions.
 */
require __DIR__ . '/../vitrine/gabarit.php';

$types = [
    ['Particulier', 'Pour vous, au quotidien.', [['Un selfie', 'pris sur le moment'], ['Votre pièce d’identité', 'carte nationale d’identité ou passeport']]],
    ['Étudiant', 'Pour les élèves et les étudiants.', [['Un selfie', 'pris sur le moment'], ['Une pièce, au choix', 'carte d’identité, passeport ou carte d’étudiant (université ou lycée)']]],
    ['Business', 'Pour les entreprises et les commerces.', [['Le responsable', 'un selfie et sa carte d’identité ou son passeport'], ['L’entreprise', 'sa carte d’opérateur économique']]],
];

page_debut([
    'titre' => 'Le compte Wintg',
    'chemin' => '/compte',
    'profil' => true,
    'description' => 'Un seul compte pour toutes les solutions de Wintg : une adresse e-mail, pas de mot de passe, un code à chaque connexion et une seule vérification d’identité.',
]);
bandeau_page('Compte', 'Un seul compte pour toutes nos solutions.', 'Une adresse e-mail suffit. Pas de mot de passe, une seule vérification, et vous passez d’une solution Wintg à l’autre sans vous reconnecter.', '', 'profil');
?>
  <!-- 1. Comment ça marche -->
  <section class="section" aria-labelledby="titre-marche">
    <div class="section__entete apparait">
      <p class="etiquette">Comment ça marche</p>
      <h2 id="titre-marche" class="titre-section">Simple à créer, simple à utiliser.</h2>
    </div>
    <ul class="trois-points compte-points">
      <li class="apparait"><p class="etiquette">01</p><h3>Votre e-mail, rien d’autre</h3><p>Un compte se crée avec votre seule adresse e-mail.</p></li>
      <li class="apparait" style="--i: 1"><p class="etiquette">02</p><h3>Un code à chaque connexion</h3><p>Pas de mot de passe à retenir&nbsp;: un code à usage unique, à chaque fois.</p></li>
      <li class="apparait" style="--i: 2"><p class="etiquette">03</p><h3>Reconnu partout</h3><p>Connecté sur une solution&nbsp;? Les autres vous reconnaissent aussitôt.</p></li>
    </ul>
  </section>

  <!-- 2. Une seule identité : la phrase s'allume mot à mot -->
  <section class="panneau panneau--nuit panneau--motif compte-identite" aria-labelledby="titre-identite">
    <p class="etiquette etiquette--sombre">Une seule identité</p>
    <h2 id="titre-identite" class="compte-identite__texte" data-allumer>Votre nom, vos coordonnées et votre vérification sont rangés à un seul endroit. Vous les changez une fois, ils changent dans toutes nos solutions.</h2>
  </section>

  <!-- 3. La vérification -->
  <section class="section compte-verif" aria-labelledby="titre-verif">
    <div class="compte-verif__gauche apparait">
      <p class="etiquette">Vérification d’identité</p>
      <h2 id="titre-verif" class="titre-section">Une seule fois, depuis votre téléphone.</h2>
      <p class="compte-chrono"><strong data-compter="5">5</strong><span>minutes au plus</span></p>
    </div>
    <ol class="compte-etapes" data-etapes>
      <li class="apparait"><span>1</span><div><h3>Un selfie</h3><p>Une photo de vous, prise sur le moment.</p></div></li>
      <li class="apparait" style="--i: 1"><span>2</span><div><h3>Votre pièce</h3><p>Celle qui correspond à votre type de compte.</p></div></li>
      <li class="apparait" style="--i: 2"><span>3</span><div><h3>C’est vérifié</h3><p>Pour toutes nos solutions, sans jamais le refaire.</p></div></li>
    </ol>
  </section>

  <!-- 4. Les trois types de compte : des cases collées, comme les logos de Partenaires -->
  <section class="section" aria-labelledby="titre-types">
    <div class="section__entete section__entete--ligne apparait">
      <div>
        <p class="etiquette">Trois types de compte</p>
        <h2 id="titre-types" class="titre-section">Choisissez celui qui vous ressemble.</h2>
      </div>
      <p class="compte-age"><strong>14 ans</strong> minimum</p>
    </div>
    <ul class="compte-types">
      <?php foreach ($types as $i => [$nom, $pour, $pieces]): ?>
      <li class="compte-type apparait" style="--i: <?= $i ?>">
        <span class="compte-type__num" aria-hidden="true">0<?= $i + 1 ?></span>
        <p class="compte-type__nom"><?= h($nom) ?></p>
        <h3><?= h($pour) ?></h3>
        <ul class="compte-type__pieces">
          <?php foreach ($pieces as [$piece, $detail]): ?>
          <li><strong><?= h($piece) ?></strong><span><?= h($detail) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- 5. Questions -->
  <section class="section compte-faq" aria-labelledby="titre-faq">
    <div class="apparait">
      <p class="etiquette">Vos questions</p>
      <h2 id="titre-faq" class="titre-section">Bon à savoir.</h2>
    </div>
    <div class="faq">
      <details class="faq__q apparait"><summary>Pourquoi pas de mot de passe&nbsp;?</summary><p>Un mot de passe s’oublie et se vole. Un code à usage unique ne sert qu’une fois&nbsp;: c’est plus simple et plus sûr.</p></details>
      <details class="faq__q apparait" style="--i: 1"><summary>Mes documents sont-ils partagés&nbsp;?</summary><p>Non. Ils servent uniquement à vérifier votre identité et sont conservés de façon sécurisée. Voir notre <a href="/confidentialite">politique de confidentialité</a>.</p></details>
      <details class="faq__q apparait" style="--i: 2"><summary>Combien coûte le compte&nbsp;?</summary><p>Rien. Le compte et la vérification sont gratuits&nbsp;; chaque solution affiche ensuite ses propres tarifs.</p></details>
    </div>
  </section>
<?php page_fin();
