<?php
/*
 * wintg.group - Programme Subventions : /programmes/subventions.
 * Wintg finance des projets porteurs en échange d'une part de leur capital, avec un suivi et de la visibilité.
 * Les premières subventions seront accordées à partir de 2032 ; le formulaire n'ouvre que le 1er janvier 2032 (avant : ce qu'on demandera).
 * La demande (formulaire au dessin de Wintg Form) arrive dans l'espace interne › Subventions.
 */
require __DIR__ . '/../vitrine/gabarit.php';

$erreurs = [];
$envoye = false;
$ancien = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $ancien = $_POST;
    if (trim((string) ($_POST['site_web'] ?? '')) !== '' || !wintg_jeton_ok('subvention', (string) ($_POST['jeton'] ?? ''))) {
        $erreurs['general'] = 'La page est restée ouverte trop longtemps. Rechargez-la, puis envoyez de nouveau votre projet.';
    } else {
        $r = wintg_demander_subvention($_POST, $_FILES);
        $envoye = $r['ok'];
        $erreurs = $r['erreurs'];
    }
}
$val = fn (string $k) => h((string) ($ancien[$k] ?? ''));
$err = fn (string $k) => isset($erreurs[$k]) ? '<p class="question__erreur">' . h($erreurs[$k]) . '</p>' : '<p class="question__erreur" hidden></p>';
$cls = fn (string $k) => isset($erreurs[$k]) ? ' a-erreur' : '';
$num = 0;
$n = function () use (&$num) { return sprintf('%02d', ++$num); };

/** Une question à réponse longue. */
$long = function (string $nom, string $titre, string $aide, bool $obligatoire, string $id) use ($val, $err, $cls, $n): string {
    return '<div class="question' . $cls($nom) . '"' . ($obligatoire ? ' data-obligatoire data-min="30"' : '') . '>'
        . '<label class="question__titre" for="s-' . $id . '"><span class="question__num">' . $n() . '</span>' . $titre . ($obligatoire ? ' <b>*</b>' : '') . '</label>'
        . ($aide !== '' ? '<p class="question__desc">' . $aide . '</p>' : '')
        . '<textarea class="champ-texte champ-texte--long" id="s-' . $id . '" name="' . $nom . '" rows="3" maxlength="4000" data-auto placeholder="Votre réponse">' . $val($nom) . '</textarea>'
        . $err($nom) . '</div>';
};
/** Une question à réponse courte. */
$court = function (string $nom, string $titre, string $aide, bool $obligatoire, string $id, string $type = 'text', string $exemple = 'Votre réponse', int $max = 160) use ($val, $err, $cls, $n): string {
    return '<div class="question' . $cls($nom) . '"' . ($obligatoire ? ' data-obligatoire' . ($type === 'email' ? ' data-type="email"' : '') : '') . '>'
        . '<label class="question__titre" for="s-' . $id . '"><span class="question__num">' . $n() . '</span>' . $titre . ($obligatoire ? ' <b>*</b>' : '') . '</label>'
        . ($aide !== '' ? '<p class="question__desc">' . $aide . '</p>' : '')
        . '<input class="champ-texte" id="s-' . $id . '" name="' . $nom . '" type="' . $type . '" maxlength="' . $max . '" value="' . $val($nom) . '" placeholder="' . h($exemple) . '">'
        . $err($nom) . '</div>';
};
/** Oui / non. */
$ouinon = function (string $nom, string $titre, string $aide) use ($ancien, $err, $cls, $n): string {
    $c = fn ($v) => ($ancien[$nom] ?? '') === $v ? ' checked' : '';
    return '<div class="question' . $cls($nom) . '" data-obligatoire data-type="choix"><p class="question__titre" id="t-' . $nom . '"><span class="question__num">' . $n() . '</span>' . $titre . ' <b>*</b></p>'
        . ($aide !== '' ? '<p class="question__desc">' . $aide . '</p>' : '')
        . '<div class="boutons-choix" role="radiogroup" aria-labelledby="t-' . $nom . '">'
        . '<label><input type="radio" name="' . $nom . '" value="oui"' . $c('oui') . '><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7"/></svg>Oui</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>'
        . '<label><input type="radio" name="' . $nom . '" value="non"' . $c('non') . '><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>Non</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>'
        . '</div>' . $err($nom) . '</div>';
};

page_debut([
    'titre' => 'Programme Subventions',
    'chemin' => '/programmes/subventions',
    'pousse' => true,
    'description' => 'Wintg finance les projets porteurs en échange d’une part de leur capital, avec un suivi et de la visibilité. Premières subventions à partir de 2032.',
]);
bandeau_page('Programme Subventions', 'Nous finançons les projets qui changent le quotidien.', 'Un financement, un suivi et de la visibilité pour les projets porteurs, en échange d’une part de leur capital.', '', 'pousse');
?>
  <!-- 1. Le principe : la phrase s'allume mot à mot -->
  <section class="section manifeste" aria-label="Le principe">
    <p class="etiquette">Le principe</p>
    <p class="manifeste__texte" data-allumer>Quand un projet porteur a besoin d’un premier élan, Wintg le finance, l’accompagne et le fait connaître. En échange, nous entrons à son capital&nbsp;: sa réussite devient la nôtre.</p>
  </section>

  <!-- 2. Ce que nous apportons : des cases collées -->
  <section class="section" aria-labelledby="titre-apports">
    <div class="section__entete apparait">
      <p class="etiquette">Ce que nous apportons</p>
      <h2 id="titre-apports" class="titre-section">Trois appuis, une part du projet.</h2>
    </div>
    <ul class="compte-types subventions-apports">
      <li class="compte-type apparait"><span class="compte-type__num" aria-hidden="true">01</span><h3 class="actionnaires__raison">Un financement</h3><p class="actionnaires__texte">Une subvention pour lancer le projet ou lui faire franchir une étape décisive.</p></li>
      <li class="compte-type apparait" style="--i: 1"><span class="compte-type__num" aria-hidden="true">02</span><h3 class="actionnaires__raison">Un suivi</h3><p class="actionnaires__texte">Nos équipes vous accompagnent : stratégie, produit, technique, organisation.</p></li>
      <li class="compte-type apparait" style="--i: 2"><span class="compte-type__num" aria-hidden="true">03</span><h3 class="actionnaires__raison">De la visibilité</h3><p class="actionnaires__texte">Votre projet est présenté sur nos canaux et auprès de nos partenaires.</p></li>
      <li class="compte-type compte-type--echange apparait" style="--i: 3"><span class="compte-type__num" aria-hidden="true">↔</span><h3 class="actionnaires__raison">En échange</h3><p class="actionnaires__texte">Wintg reçoit une part du capital du projet, fixée ensemble avant tout accord.</p></li>
    </ul>
  </section>

  <!-- 3. L'ouverture : une bande fine -->
  <?php annonce_ouverture('2032', 'Les premières subventions seront accordées à partir de 2032. Les demandes ouvriront le 1er janvier 2032.', '#presenter', 'Ce que nous vous demanderons'); ?>

  <!-- 4. Nos engagements -->
  <section class="section" aria-labelledby="titre-engagements">
    <div class="section__entete apparait">
      <p class="etiquette">Bon à savoir</p>
      <h2 id="titre-engagements" class="titre-section">Nos engagements envers vous.</h2>
    </div>
    <ul class="trois-points subventions-engagements">
      <li class="apparait"><p class="etiquette">Aucune garantie</p><h3>Présenter un projet ne garantit pas une subvention.</h3><p>Chaque projet est étudié avec attention, mais seuls certains seront retenus.</p></li>
      <li class="apparait" style="--i: 1"><p class="etiquette">Confidentialité</p><h3>Vos idées restent les vôtres.</h3><p>Si votre projet n’est pas retenu, nous n’utiliserons aucune de ses idées. Ce que vous nous confiez reste entre nous.</p></li>
      <li class="apparait" style="--i: 2"><p class="etiquette">Une réponse</p><h3>Nous revenons vers chaque porteur.</h3><p>Par e-mail ou sur WhatsApp, que le projet soit retenu ou non.</p></li>
    </ul>
  </section>

  <!-- 5. Le formulaire : présenter son projet (dessin de Wintg Form) -->
  <section class="f-ecran subventions-formulaire" id="presenter" aria-labelledby="titre-formulaire">
    <aside class="f-panneau">
      <div class="f-panneau__haut">
        <img class="f-logo" src="/static/img/wintg_logo_blanc_serre.svg" alt="Wintg" width="84" height="34">
        <span class="f-puce">Subvention</span>
      </div>
      <p class="f-etiquette">23 questions · environ 20 min</p>
      <h2 class="f-titre" id="titre-formulaire">Présenter votre projet</h2>
      <p class="f-description">Plus vos réponses sont précises, mieux nous pouvons étudier votre projet. Les questions marquées d’une étoile sont obligatoires.</p>
      <?php if (!$envoye && wintg_programme_ouvert()): ?>
      <div class="f-avancement" aria-live="polite">
        <p><b data-repondu>0</b><span>/ <span data-a-repondre>20</span> réponses obligatoires</span></p>
        <span class="f-avancement__piste"><i data-avancement></i></span>
      </div>
      <?php endif; ?>
      <div class="f-panneau__bas"><span>Confidentiel</span><span>Premières subventions en 2032</span></div>
    </aside>

    <div class="f-contenu">
      <?php if (!wintg_programme_ouvert()): ?>
      <?php formulaire_ferme('1er janvier 2032', [
          'Vous et votre équipe : vos coordonnées, votre rôle, les compétences de chacun.',
          'Le projet : le problème, la solution, vos clients, ce qui vous distingue.',
          'Votre modèle économique et les résultats déjà obtenus.',
          'Le montant demandé et l’utilisation prévue des fonds.',
          'Votre accord pour ouvrir le capital de votre projet à Wintg.',
          'Une présentation du projet (plan d’affaires, maquettes), si vous en avez une.',
      ]); ?>
      <?php elseif ($envoye): ?>
      <section class="f-message">
        <span class="f-message__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7"/></svg></span>
        <h2>Merci <span class="cadre">beaucoup.<i></i><i></i><i></i><i></i></span></h2>
        <p>Votre projet est bien arrivé. Nous l’étudions avec attention et nous revenons vers vous, par e-mail ou sur WhatsApp. Pour rappel, les premières subventions seront accordées à partir de 2032.</p>
      </section>
      <?php else: ?>
      <form class="f-formulaire" method="post" action="/programmes/subventions#presenter" enctype="multipart/form-data" novalidate data-candidature>
        <input type="text" name="site_web" class="piege" tabindex="-1" autocomplete="off" aria-hidden="true">
        <input type="hidden" name="jeton" value="<?= h(wintg_jeton('subvention')) ?>">
        <?php if (isset($erreurs['general'])): ?><p class="f-erreur-generale"><?= h($erreurs['general']) ?></p><?php elseif ($erreurs): ?><p class="f-erreur-generale">Quelques réponses sont à revoir&nbsp;: elles sont signalées en rouge. Pensez à joindre de nouveau votre document.</p><?php endif; ?>

        <div class="f-section"><p class="f-section__num">Partie 1 sur 3</p><h3>Vous et votre équipe</h3></div>
        <?= $court('prenom', 'Votre prénom', '', true, 'prenom', 'text', 'Votre réponse', 80) ?>
        <?= $court('nom', 'Votre nom', '', true, 'nom', 'text', 'Votre réponse', 80) ?>
        <?= $court('email', 'Votre adresse e-mail', '', true, 'email', 'email', 'vous@exemple.com', 190) ?>
        <div class="question<?= $cls('whatsapp') ?>" data-obligatoire data-type="telephone">
          <label class="question__titre" for="s-whatsapp"><span class="question__num"><?= $n() ?></span>Votre numéro WhatsApp <b>*</b></label>
          <p class="question__desc">Écrivez l’indicatif de votre pays, puis votre numéro.</p>
          <div class="f-telephone">
            <label class="f-indicatif"><span aria-hidden="true">+</span><input class="champ-texte" name="indicatif" type="text" inputmode="numeric" maxlength="4" value="<?= h(ltrim((string) ($ancien['indicatif'] ?? ''), '+')) ?>" placeholder="228" aria-label="Indicatif du pays"></label>
            <input class="champ-texte" id="s-whatsapp" name="whatsapp" type="tel" maxlength="20" inputmode="tel" value="<?= $val('whatsapp') ?>" placeholder="90 00 00 00">
          </div>
          <?= $err('whatsapp') ?>
        </div>
        <?= $court('lieu', 'Où êtes-vous basé&nbsp;?', '', true, 'lieu', 'text', 'Ville, pays', 120) ?>
        <?= $court('role', 'Votre rôle dans le projet', 'Fondateur, cofondatrice, responsable technique…', true, 'role', 'text', 'Votre réponse', 120) ?>
        <?= $long('equipe', 'Votre équipe', 'Combien êtes-vous, et quelles sont les compétences de chacun&nbsp;?', true, 'equipe') ?>

        <div class="f-section"><p class="f-section__num">Partie 2 sur 3</p><h3>Le projet</h3></div>
        <?= $court('projet', 'Le nom du projet', '', true, 'projet') ?>
        <?php $secteur = (string) ($ancien['secteur'] ?? ''); ?>
        <div class="question<?= $cls('secteur') ?>" data-obligatoire data-type="choix">
          <p class="question__titre" id="t-secteur"><span class="question__num"><?= $n() ?></span>Le secteur du projet <b>*</b></p>
          <div class="deroulant" data-deroulant>
            <button type="button" class="deroulant__bouton<?= $secteur !== '' ? ' est-rempli' : '' ?>" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="t-secteur">
              <span class="deroulant__icone" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 7h14M5 12h14M5 17h9"/></svg></span>
              <span class="deroulant__texte" data-deroulant-texte><?= $secteur !== '' ? h($secteur) : 'Choisir dans la liste' ?></span>
              <svg class="deroulant__fleche" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
            </button>
            <div class="deroulant__panneau" role="listbox" aria-labelledby="t-secteur">
              <?php foreach (WINTG_SECTEURS as $s): ?>
              <label class="deroulant__choix"><input type="radio" name="secteur" value="<?= h($s) ?>"<?= $secteur === $s ? ' checked' : '' ?>><i aria-hidden="true"></i><span><?= h($s) ?></span></label>
              <?php endforeach; ?>
            </div>
          </div>
          <input class="champ-texte deroulant__autre" type="text" name="secteur_autre" maxlength="60" value="<?= $val('secteur_autre') ?>" placeholder="Précisez le secteur" aria-label="Précisez le secteur"<?= $secteur === 'Autre' ? '' : ' hidden' ?> data-autre>
          <?= $err('secteur') ?>
        </div>
        <div class="question<?= $cls('stade') ?>" data-obligatoire data-type="choix">
          <p class="question__titre" id="t-stade"><span class="question__num"><?= $n() ?></span>Où en est le projet&nbsp;? <b>*</b></p>
          <div class="choix-liste" role="radiogroup" aria-labelledby="t-stade">
            <?php foreach (WINTG_STADES as $s): ?>
            <label class="option"><input type="radio" name="stade" value="<?= h($s) ?>"<?= ($ancien['stade'] ?? '') === $s ? ' checked' : '' ?>><i></i><span><?= h($s) ?></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
            <?php endforeach; ?>
          </div>
          <?= $err('stade') ?>
        </div>
        <?= $long('probleme', 'Quel problème résolvez-vous&nbsp;?', 'Qui le vit, à quelle fréquence, et ce que cela coûte aujourd’hui.', true, 'probleme') ?>
        <?= $long('solution', 'Votre solution', 'Ce que vous proposez, et comment cela fonctionne concrètement.', true, 'solution') ?>
        <?= $long('cible', 'Pour qui&nbsp;?', 'Vos clients ou vos bénéficiaires, et combien ils sont.', true, 'cible') ?>
        <?= $long('difference', 'Ce qui vous distingue', 'Les autres solutions qui existent, et pourquoi la vôtre est meilleure.', true, 'difference') ?>
        <?= $long('modele', 'Le modèle économique', 'Comment le projet gagne, ou gagnera, de l’argent.', true, 'modele') ?>
        <?= $long('resultats', 'Les résultats déjà obtenus', 'Utilisateurs, ventes, partenaires, prix… Facultatif.', false, 'resultats') ?>

        <div class="f-section"><p class="f-section__num">Partie 3 sur 3</p><h3>Le financement</h3></div>
        <?= $court('montant', 'Le montant demandé', 'En francs CFA, ou dans votre monnaie.', true, 'montant', 'text', 'Ex. : 5 000 000 F CFA', 40) ?>
        <?= $long('utilisation', 'L’utilisation des fonds', 'À quoi servira la subvention, poste par poste.', true, 'utilisation') ?>
        <?= $long('financements', 'Les financements déjà obtenus', 'Fonds propres, prêts, autres subventions… Facultatif.', false, 'financements') ?>
        <?= $ouinon('societe', 'Votre société est-elle déjà créée&nbsp;?', '') ?>
        <?= $ouinon('capital', 'Êtes-vous prêt à ouvrir le capital de votre projet à Wintg en échange de la subvention&nbsp;?', 'C’est la condition de nos subventions. La part est discutée et fixée ensemble avant tout accord.') ?>
        <div class="question<?= $cls('document') ?>" data-type="fichier">
          <p class="question__titre"><span class="question__num"><?= $n() ?></span>Une présentation du projet</p>
          <p class="question__desc">Plan d’affaires, présentation, maquettes… Facultatif, mais très utile.</p>
          <label class="depot-fichier" data-depot>
            <input type="file" name="document" accept=".pdf,.doc,.docx,.ppt,.pptx,application/pdf">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7.5 8.5 12 4l4.5 4.5M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3"/></svg>
            <span data-depot-texte>Choisir un document</span>
            <small>PDF, Word ou PowerPoint · 8 Mo au plus</small>
          </label>
          <?= $err('document') ?>
        </div>
        <?= $court('lien', 'Un lien vers le projet', 'Site, démonstration, vidéo… Facultatif.', false, 'lien', 'url', 'https://', 300) ?>

        <div class="question question--accord<?= $cls('accord') ?>" data-obligatoire data-type="case">
          <label class="option option--case"><input type="checkbox" name="accord" value="1"<?= !empty($ancien['accord']) ? ' checked' : '' ?>><i></i><span>J’ai compris que présenter mon projet ne garantit pas une subvention, et que Wintg n’utilisera aucune de ses idées s’il n’est pas retenu. J’accepte que ces informations servent à l’étude de mon projet, comme l’explique la <a href="/confidentialite" target="_blank">politique de confidentialité</a>. <b>*</b></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
          <?= $err('accord') ?>
        </div>
        <div class="navigation">
          <button type="submit" class="f-bouton" data-envoyer>Envoyer mon projet <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6"/></svg></button>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </section>
<?php page_fin();
