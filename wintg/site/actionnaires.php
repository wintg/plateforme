<?php
/*
 * wintg.group - Actionnaires : entrer au capital de Wintg.
 * En tête, un disque coupé en parts dont une part orange se soulève (parts.js). Puis : une phrase qui s'allume
 * mot à mot, pourquoi nous rejoindre (cases collées), ce que signifie être actionnaire (le point au centre de
 * l'écran s'éclaire), la démarche en trois étapes qui s'allument, ce que nous attendons (une rangée qui défile),
 * les questions fréquentes. Ce n'est pas une offre de titres.
 */
require __DIR__ . '/../vitrine/gabarit.php';

$raisons = [
    ['Une entreprise qui crée ses solutions', 'Wintg conçoit et exploite ses propres produits : paiement, intelligence artificielle, événements, réunions, blockchain. La valeur créée reste dans l’entreprise.'],
    ['Des marchés qui grandissent', 'Une population jeune, connectée par le téléphone, et des besoins bien réels. Nous commençons par le Togo, le Bénin et le Burkina Faso.'],
    ['Une vision de long terme', 'Nous bâtissons un groupe durable. Nos actionnaires partagent cette patience et cette ambition.'],
];
$droits = [
    ['Être informé', 'Un point régulier sur l’activité, les chiffres et les projets, et les comptes de chaque exercice.'],
    ['Prendre part aux décisions', 'Voter en assemblée générale sur les décisions qui reviennent aux actionnaires.'],
    ['Partager la réussite', 'Recevoir une part des bénéfices quand l’assemblée décide d’en distribuer, et profiter de la valeur que l’entreprise prend.'],
    ['Accompagner la croissance', 'Être prioritaire lors des prochaines ouvertures du capital, selon les statuts.'],
];
$attentes = [
    ['Partager la vision', 'Croire que les solutions dont l’Afrique a besoin peuvent naître ici, et accepter le temps qu’il faut pour les bâtir.'],
    ['Apporter plus que de l’argent', 'Un réseau, une expérience, des conseils : ce que vous savez peut faire gagner des années à l’entreprise.'],
    ['Respecter la confiance', 'Garder confidentielles les informations reçues et agir dans l’intérêt de l’entreprise et de ses utilisateurs.'],
];

page_debut([
    'titre' => 'Actionnaires',
    'chemin' => '/actionnaires',
    'parts' => true,
    'description' => 'Devenir actionnaire de Wintg : pourquoi, ce que cela signifie, ce que nous attendons de nos actionnaires et comment entrer en contact.',
]);
bandeau_page('Actionnaires', 'Prenez votre part de l’aventure Wintg.', 'Wintg ouvre la discussion aux personnes et aux organisations qui veulent entrer à son capital et l’accompagner sur le long terme.', '', 'parts');
?>
  <!-- 1. La phrase qui s'allume mot à mot -->
  <section class="section manifeste" aria-label="Pourquoi Wintg ouvre son capital">
    <p class="manifeste__texte" data-allumer>Entrer au capital de Wintg, c’est miser sur des solutions conçues en Afrique, pour celles et ceux qui les utilisent chaque jour, et grandir avec elles.</p>
  </section>

  <!-- 2. Pourquoi nous rejoindre : des cases collées -->
  <section class="section" aria-labelledby="titre-pourquoi">
    <div class="section__entete apparait">
      <p class="etiquette">Pourquoi nous rejoindre</p>
      <h2 id="titre-pourquoi" class="titre-section">Trois raisons d’y croire.</h2>
    </div>
    <ul class="compte-types">
      <?php foreach ($raisons as $i => [$titre, $texte]): ?>
      <li class="compte-type apparait" style="--i: <?= $i ?>">
        <span class="compte-type__num" aria-hidden="true">0<?= $i + 1 ?></span>
        <h3 class="actionnaires__raison"><?= h($titre) ?></h3>
        <p class="actionnaires__texte"><?= h($texte) ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- 3. Être actionnaire : le titre reste, chaque droit s'éclaire au centre de l'écran -->
  <section class="section distinctions" aria-labelledby="titre-etre">
    <div class="distinctions__gauche">
      <p class="etiquette">Être actionnaire</p>
      <h2 id="titre-etre" class="titre-section">Ce que cela signifie.</h2>
      <p class="distinctions__compteur" aria-hidden="true"><span data-distinction-active>01</span> / 0<?= count($droits) ?></p>
      <p class="actionnaires__note">Les droits exacts dépendent des statuts et des conditions de chaque entrée au capital, présentés avant toute décision.</p>
    </div>
    <ol class="distinctions__liste">
      <?php foreach ($droits as $i => [$titre, $texte]): ?>
      <li class="distinction" data-distinction="0<?= $i + 1 ?>">
        <span class="distinction__numero" aria-hidden="true">0<?= $i + 1 ?></span>
        <div>
          <h3><?= h($titre) ?></h3>
          <p><?= h($texte) ?></p>
        </div>
      </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <!-- 4. La démarche : trois étapes qui s'allument l'une après l'autre -->
  <section class="panneau panneau--nuit panneau--motif demarche" aria-labelledby="titre-demarche">
    <div class="demarche__entete">
      <div>
        <p class="etiquette etiquette--sombre">La démarche</p>
        <h2 id="titre-demarche" class="titre-section blanc">Trois étapes, sans précipitation.</h2>
      </div>
      <a class="bouton bouton--principal" href="mailto:contact@wintg.group?subject=Devenir%20actionnaire%20de%20Wintg">Nous écrire <span class="fleche" aria-hidden="true">→</span></a>
    </div>
    <ol class="demarche__etapes">
      <li class="apparait"><span>1</span><h3>Présentez-vous</h3><p>Écrivez-nous en quelques lignes : qui vous êtes, et pourquoi Wintg vous intéresse.</p></li>
      <li class="apparait" style="--i: 1"><span>2</span><h3>Rencontrons-nous</h3><p>Un échange avec les cofondateurs : notre vision, notre feuille de route, vos attentes.</p></li>
      <li class="apparait" style="--i: 2"><span>3</span><h3>Construisons la suite</h3><p>Si nos ambitions se rejoignent, nous étudions ensemble les modalités de votre entrée.</p></li>
    </ol>
    <p class="rejoindre__note">Cette page présente une démarche de prise de contact. Elle ne constitue pas une offre de titres au public.</p>
  </section>

  <!-- 5. Ce que nous attendons : une rangée de cases collées qui défile -->
  <section class="section section--defile" aria-labelledby="titre-attendons">
    <div class="section__entete apparait">
      <p class="etiquette">Ce que nous attendons</p>
      <h2 id="titre-attendons" class="titre-section">Plus qu’un capital, un compagnonnage.</h2>
    </div>
    <?php $suite = array_merge($attentes, $attentes); ?>
    <div class="defile-cases" aria-label="Ce que nous attendons de nos actionnaires">
      <ul class="defile-cases__piste" style="--duree: 42s">
        <?php foreach ([0, 1] as $copie): ?>
        <?php foreach ($suite as $i => [$titre, $texte]): ?>
        <li<?= $copie || $i >= count($attentes) ? ' aria-hidden="true"' : '' ?>><span class="defile-cases__num">0<?= ($i % count($attentes)) + 1 ?></span><h3><?= h($titre) ?></h3><p><?= h($texte) ?></p></li>
        <?php endforeach; ?>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <!-- 6. Questions -->
  <section class="section compte-faq" aria-labelledby="titre-faq">
    <div class="apparait">
      <p class="etiquette">Vos questions</p>
      <h2 id="titre-faq" class="titre-section">Bon à savoir.</h2>
      <p class="chapeau actionnaires__chapeau">Des informations sur l’entreprise&nbsp;? Voir la page <a href="/investisseurs">Investisseurs</a>.</p>
    </div>
    <div class="faq">
      <details class="faq__q apparait"><summary>Quel montant faut-il pour devenir actionnaire&nbsp;?</summary><p>Il n’y a pas de montant unique&nbsp;: il dépend de chaque ouverture du capital. Nous en parlons dès le premier échange.</p></details>
      <details class="faq__q apparait" style="--i: 1"><summary>Wintg est-elle cotée en bourse&nbsp;?</summary><p>Non. Wintg est une entreprise privée&nbsp;: on y entre par une démarche directe avec elle, jamais par un intermédiaire.</p></details>
      <details class="faq__q apparait" style="--i: 2"><summary>Quelqu’un me propose des actions Wintg. Est-ce sérieux&nbsp;?</summary><p>Méfiez-vous. Wintg ne démarche personne. En cas de doute, écrivez-nous à contact@wintg.group ou sur WhatsApp au <?= WINTG_WHATSAPP_NUMERO ?>.</p></details>
      <details class="faq__q apparait" style="--i: 3"><summary>Puis-je revendre mes parts plus tard&nbsp;?</summary><p>Oui, dans les conditions prévues par les statuts et le pacte d’actionnaires, présentés avant toute décision.</p></details>
    </div>
  </section>
<?php page_fin();
