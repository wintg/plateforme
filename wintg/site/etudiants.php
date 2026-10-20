<?php
/*
 * wintg.group - Programme Étudiants : /programmes/etudiants.
 * Nous soutenons les étudiants qui construisent : club sur le campus, ateliers avec des invités spécialisés,
 * hackathons et soirées de démonstration, codes de réduction sur nos abonnements, allocation annuelle.
 * Le programme commence en 2032 : le formulaire n'ouvre que le 1er janvier 2032 (avant : ce qu'on demandera).
 * Les demandes arrivent dans l'espace interne › Programme Étudiants. En tête : campus.js.
 */
require __DIR__ . '/../vitrine/gabarit.php';

$offres = [
    ['Un club sur votre campus', 'Créez et animez avec nous un club de développeurs et d’entrepreneurs dans votre université ou votre lycée.'],
    ['Des ateliers techniques', 'Organisez des ateliers avec des invités spécialisés : développement, design, produit, entrepreneuriat.'],
    ['Des hackathons et des soirées de démonstration', 'Réunissez les talents de votre campus autour de défis, puis montrez ce que vous avez construit.'],
    ['Des codes de réduction', 'Des réductions sur les abonnements de nos solutions, pour vous et les membres de votre club.'],
    ['Une allocation annuelle', 'La possibilité de recevoir chaque année une allocation de Wintg pour faire vivre vos projets.'],
];

$erreurs = [];
$envoye = false;
$ancien = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && wintg_programme_ouvert()) {
    $ancien = $_POST;
    if (trim((string) ($_POST['site_web'] ?? '')) !== '' || !wintg_jeton_ok('etudiant', (string) ($_POST['jeton'] ?? ''))) {
        $erreurs['general'] = 'La page est restée ouverte trop longtemps. Rechargez-la, puis envoyez de nouveau votre demande.';
    } else {
        $r = wintg_demander_etudiant($_POST, $_FILES);
        $envoye = $r['ok'];
        $erreurs = $r['erreurs'];
    }
}
$val = fn (string $k) => h((string) ($ancien[$k] ?? ''));
$err = fn (string $k) => isset($erreurs[$k]) ? '<p class="question__erreur">' . h($erreurs[$k]) . '</p>' : '<p class="question__erreur" hidden></p>';
$cls = fn (string $k) => isset($erreurs[$k]) ? ' a-erreur' : '';
$num = 0;
$n = function () use (&$num) { return sprintf('%02d', ++$num); };
$long = function (string $nom, string $titre, string $aide, bool $obligatoire) use ($val, $err, $cls, $n): string {
    return '<div class="question' . $cls($nom) . '"' . ($obligatoire ? ' data-obligatoire data-min="30"' : '') . '>'
        . '<label class="question__titre" for="e-' . $nom . '"><span class="question__num">' . $n() . '</span>' . $titre . ($obligatoire ? ' <b>*</b>' : '') . '</label>'
        . ($aide !== '' ? '<p class="question__desc">' . $aide . '</p>' : '')
        . '<textarea class="champ-texte champ-texte--long" id="e-' . $nom . '" name="' . $nom . '" rows="3" maxlength="4000" data-auto placeholder="Votre réponse">' . $val($nom) . '</textarea>'
        . $err($nom) . '</div>';
};
$court = function (string $nom, string $titre, string $aide, bool $obligatoire, string $type = 'text', string $exemple = 'Votre réponse', int $max = 160) use ($val, $err, $cls, $n): string {
    return '<div class="question' . $cls($nom) . '"' . ($obligatoire ? ' data-obligatoire' . ($type === 'email' ? ' data-type="email"' : '') : '') . '>'
        . '<label class="question__titre" for="e-' . $nom . '"><span class="question__num">' . $n() . '</span>' . $titre . ($obligatoire ? ' <b>*</b>' : '') . '</label>'
        . ($aide !== '' ? '<p class="question__desc">' . $aide . '</p>' : '')
        . '<input class="champ-texte" id="e-' . $nom . '" name="' . $nom . '" type="' . $type . '" maxlength="' . $max . '" value="' . $val($nom) . '" placeholder="' . h($exemple) . '">'
        . $err($nom) . '</div>';
};

page_debut([
    'titre' => 'Programme Étudiants',
    'chemin' => '/programmes/etudiants',
    'campus' => true,
    'description' => 'Wintg soutient les étudiants qui construisent : club sur le campus, ateliers, hackathons, codes de réduction et allocation annuelle. À partir de 2032.',
]);
bandeau_page('Programme Étudiants', 'Nous soutenons les étudiants qui construisent.', 'Un club sur votre campus, des ateliers, des hackathons, des réductions sur nos solutions et une allocation annuelle : pour celles et ceux qui apprennent en créant.', '', 'campus');
?>
  <!-- 1. La phrase qui s'allume mot à mot -->
  <section class="section manifeste" aria-label="Le programme en une phrase">
    <p class="etiquette">Programme Étudiants</p>
    <p class="manifeste__texte" data-allumer>Les étudiants qui construisent aujourd’hui bâtiront l’Afrique de demain. Nous voulons leur donner les moyens de créer, d’apprendre ensemble et de faire grandir leur campus.</p>
  </section>

  <!-- 2. Ce que vous pouvez faire avec nous : une rangée de cases collées qui défile -->
  <section class="section section--defile" aria-labelledby="titre-offres">
    <div class="section__entete apparait">
      <p class="etiquette">Ce que vous pouvez faire avec nous</p>
      <h2 id="titre-offres" class="titre-section">Cinq façons de construire ensemble.</h2>
    </div>
    <?php $suite = array_merge($offres, $offres); ?>
    <div class="defile-cases" aria-label="Ce que propose le programme">
      <ul class="defile-cases__piste" style="--duree: 60s">
        <?php foreach ([0, 1] as $copie): ?>
        <?php foreach ($suite as $i => [$titre, $texte]): ?>
        <li<?= $copie || $i >= count($offres) ? ' aria-hidden="true"' : '' ?>><span class="defile-cases__num">0<?= ($i % count($offres)) + 1 ?></span><h3><?= h($titre) ?></h3><p><?= h($texte) ?></p></li>
        <?php endforeach; ?>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <!-- 3. L'ouverture : une bande fine -->
  <?php annonce_ouverture('2032', 'Le programme Étudiants commencera en 2032. Les demandes ouvriront le 1er janvier 2032.', '#demande', 'Ce que nous vous demanderons'); ?>

  <!-- 4. Qui peut participer -->
  <section class="section" aria-labelledby="titre-qui">
    <div class="section__entete apparait">
      <p class="etiquette">Qui peut participer</p>
      <h2 id="titre-qui" class="titre-section">Des élèves et des étudiants qui ont envie de faire.</h2>
    </div>
    <ul class="trois-points">
      <li class="apparait"><p class="etiquette">01</p><h3>Inscrit dans un établissement</h3><p>Lycée, université ou école supérieure, avec votre carte d’élève ou d’étudiant.</p></li>
      <li class="apparait" style="--i: 1"><p class="etiquette">02</p><h3>14 ans au moins</h3><p>Comme pour toutes nos solutions.</p></li>
      <li class="apparait" style="--i: 2"><p class="etiquette">03</p><h3>Une équipe motivée</h3><p>Quelques camarades prêts à faire vivre le club et ses activités.</p></li>
    </ul>
  </section>

  <!-- 5. Le formulaire (dessin de Wintg Form), fermé jusqu'au 1er janvier 2032 -->
  <section class="f-ecran subventions-formulaire" id="demande" aria-labelledby="titre-formulaire">
    <aside class="f-panneau">
      <div class="f-panneau__haut">
        <img class="f-logo" src="/static/img/wintg_logo_blanc_serre.svg" alt="Wintg" width="84" height="34">
        <span class="f-puce">Étudiants</span>
      </div>
      <p class="f-etiquette">17 questions · environ 15 min</p>
      <h2 class="f-titre" id="titre-formulaire">Rejoindre le programme</h2>
      <p class="f-description">Dites-nous qui vous êtes et ce que vous voulez construire sur votre campus. Les questions marquées d’une étoile sont obligatoires.</p>
      <?php if (!$envoye && wintg_programme_ouvert()): ?>
      <div class="f-avancement" aria-live="polite">
        <p><b data-repondu>0</b><span>/ <span data-a-repondre>14</span> réponses obligatoires</span></p>
        <span class="f-avancement__piste"><i data-avancement></i></span>
      </div>
      <?php endif; ?>
      <div class="f-panneau__bas"><span>Programme Étudiants</span><span>Dès 2032</span></div>
    </aside>

    <div class="f-contenu">
      <?php if (!wintg_programme_ouvert()): ?>
      <?php formulaire_ferme('1er janvier 2032', [
          'Vos coordonnées, votre établissement, votre filière et votre niveau.',
          'Votre carte d’élève ou d’étudiant (une photo ou un PDF).',
          'Ce que vous voulez faire : club, ateliers, hackathon, réductions, allocation.',
          'Votre équipe et ce que vous voulez organiser dans l’année.',
          'Pourquoi vous, et ce que vous avez déjà construit.',
          'Si vous demandez l’allocation : comment vous l’utiliseriez.',
      ]); ?>
      <?php elseif ($envoye): ?>
      <section class="f-message">
        <span class="f-message__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7"/></svg></span>
        <h2>Merci <span class="cadre">beaucoup.<i></i><i></i><i></i><i></i></span></h2>
        <p>Votre demande est bien arrivée. Nous l’étudions et nous revenons vers vous, par e-mail ou sur WhatsApp.</p>
      </section>
      <?php else: ?>
      <form class="f-formulaire" method="post" action="/programmes/etudiants#demande" enctype="multipart/form-data" novalidate data-candidature>
        <input type="text" name="site_web" class="piege" tabindex="-1" autocomplete="off" aria-hidden="true">
        <input type="hidden" name="jeton" value="<?= h(wintg_jeton('etudiant')) ?>">
        <?php if (isset($erreurs['general'])): ?><p class="f-erreur-generale"><?= h($erreurs['general']) ?></p><?php elseif ($erreurs): ?><p class="f-erreur-generale">Quelques réponses sont à revoir&nbsp;: elles sont signalées en rouge. Pensez à joindre de nouveau votre carte.</p><?php endif; ?>

        <div class="f-section"><p class="f-section__num">Partie 1 sur 3</p><h3>Vous</h3></div>
        <?= $court('prenom', 'Votre prénom', '', true, 'text', 'Votre réponse', 80) ?>
        <?= $court('nom', 'Votre nom', '', true, 'text', 'Votre réponse', 80) ?>
        <?= $court('email', 'Votre adresse e-mail', '', true, 'email', 'vous@exemple.com', 190) ?>
        <div class="question<?= $cls('whatsapp') ?>" data-obligatoire data-type="telephone">
          <label class="question__titre" for="e-whatsapp"><span class="question__num"><?= $n() ?></span>Votre numéro WhatsApp <b>*</b></label>
          <p class="question__desc">Écrivez l’indicatif de votre pays, puis votre numéro.</p>
          <div class="f-telephone">
            <label class="f-indicatif"><span aria-hidden="true">+</span><input class="champ-texte" name="indicatif" type="text" inputmode="numeric" maxlength="4" value="<?= h(ltrim((string) ($ancien['indicatif'] ?? ''), '+')) ?>" placeholder="228" aria-label="Indicatif du pays"></label>
            <input class="champ-texte" id="e-whatsapp" name="whatsapp" type="tel" maxlength="20" inputmode="tel" value="<?= $val('whatsapp') ?>" placeholder="90 00 00 00">
          </div>
          <?= $err('whatsapp') ?>
        </div>
        <?= $court('lieu', 'Où êtes-vous&nbsp;?', '', true, 'text', 'Ville, pays', 120) ?>
        <?= $court('etablissement', 'Votre université ou votre lycée', '', true) ?>
        <?= $court('niveau', 'Votre filière et votre niveau', '', true, 'text', 'Ex. : Licence 2, informatique', 120) ?>
        <div class="question<?= $cls('carte') ?>" data-obligatoire data-type="fichier">
          <p class="question__titre"><span class="question__num"><?= $n() ?></span>Votre carte d’élève ou d’étudiant <b>*</b></p>
          <label class="depot-fichier" data-depot>
            <input type="file" name="carte" accept="image/jpeg,image/png,image/webp,application/pdf">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7.5 8.5 12 4l4.5 4.5M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3"/></svg>
            <span data-depot-texte>Choisir une photo ou un PDF</span>
            <small>JPG, PNG ou PDF · 8 Mo au plus</small>
          </label>
          <?= $err('carte') ?>
        </div>

        <div class="f-section"><p class="f-section__num">Partie 2 sur 3</p><h3>Ce que vous voulez construire</h3></div>
        <div class="question<?= $cls('souhaits') ?>" data-obligatoire data-type="case">
          <p class="question__titre" id="t-souhaits"><span class="question__num"><?= $n() ?></span>Que voulez-vous faire avec nous&nbsp;? <b>*</b></p>
          <p class="question__desc">Plusieurs réponses possibles.</p>
          <div class="choix-liste" aria-labelledby="t-souhaits">
            <?php foreach (WINTG_SOUHAITS_ETUDIANTS as $cle => $libelle): ?>
            <label class="option option--case"><input type="checkbox" name="souhaits[]" value="<?= $cle ?>"<?= in_array($cle, (array) ($ancien['souhaits'] ?? []), true) ? ' checked' : '' ?><?= $cle === 'allocation' ? ' data-allocation' : '' ?>><i></i><span><?= h($libelle) ?></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
            <?php endforeach; ?>
          </div>
          <?= $err('souhaits') ?>
        </div>
        <?= $court('club', 'Le nom de votre club', 'S’il existe déjà. Facultatif.', false, 'text', 'Votre réponse', 120) ?>
        <?= $long('equipe', 'Votre équipe', 'Combien êtes-vous à porter le projet, et qui fait quoi&nbsp;?', true) ?>
        <?= $long('plan', 'Ce que vous voulez organiser cette année', 'Ateliers, hackathons, soirées de démonstration… avec un ordre d’idée des dates et du nombre de participants.', true) ?>
        <?= $long('motivation', 'Pourquoi vous&nbsp;?', 'Ce qui vous motive, et ce que le programme changerait pour votre campus.', true) ?>
        <?= $long('realisations', 'Ce que vous avez déjà construit', 'Projets, applications, événements… Facultatif.', false) ?>
        <div class="question<?= $cls('appui') ?>" data-obligatoire data-type="choix">
          <p class="question__titre" id="t-appui"><span class="question__num"><?= $n() ?></span>Votre établissement soutient-il le projet&nbsp;? <b>*</b></p>
          <div class="choix-liste" role="radiogroup" aria-labelledby="t-appui">
            <?php foreach (WINTG_APPUIS as $a): ?>
            <label class="option"><input type="radio" name="appui" value="<?= h($a) ?>"<?= ($ancien['appui'] ?? '') === $a ? ' checked' : '' ?>><i></i><span><?= h($a) ?></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
            <?php endforeach; ?>
          </div>
          <?= $err('appui') ?>
        </div>

        <div class="f-section"><p class="f-section__num">Partie 3 sur 3</p><h3>L’allocation et vos liens</h3></div>
        <?= $long('allocation_usage', 'Si vous demandez l’allocation annuelle : comment l’utiliseriez-vous&nbsp;?', 'Matériel, salles, déplacements, prix pour un hackathon… Obligatoire seulement si vous la demandez.', false) ?>
        <?= $court('lien', 'Un lien vers vos réalisations', 'GitHub, portfolio, page du club… Facultatif.', false, 'url', 'https://', 300) ?>

        <div class="question question--accord<?= $cls('accord') ?>" data-obligatoire data-type="case">
          <label class="option option--case"><input type="checkbox" name="accord" value="1"<?= !empty($ancien['accord']) ? ' checked' : '' ?>><i></i><span>J’accepte que Wintg utilise ces informations pour étudier ma demande, comme l’explique sa <a href="/confidentialite" target="_blank">politique de confidentialité</a>. J’ai compris qu’une demande ne garantit pas une participation ni une allocation. Si j’ai moins de 18 ans, un parent ou mon tuteur légal est d’accord. <b>*</b></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
          <?= $err('accord') ?>
        </div>
        <div class="navigation">
          <button type="submit" class="f-bouton" data-envoyer>Envoyer ma demande <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6"/></svg></button>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </section>
<?php page_fin();
