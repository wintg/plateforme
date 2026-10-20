<?php
/*
 * wintg.group - Politique de confidentialité (loi togolaise n° 2019-014 du 29 octobre 2019).
 * Elle couvre tout ce que le site et l'assistance WhatsApp collectent : journaux du serveur, lettre d'information
 * WhatsApp, candidatures, demandes de subvention, programme Étudiants, assistance WhatsApp, demandes d'exercice des droits.
 * Les durées annoncées ici sont appliquées chaque nuit par l'espace interne (php artisan donnees:purger,
 * App\Services\DonneesPersonnelles) : toute nouvelle collecte doit être ajoutée ICI et LÀ-BAS.
 * Meta exige cette adresse (politique) et celle de la suppression des données (#suppression).
 */
require __DIR__ . '/../vitrine/gabarit.php';

$rubriques = [
    'responsable' => 'Qui sommes-nous',
    'collecte' => 'Ce que nous recueillons',
    'cookies' => 'Cookies et mesure d’audience',
    'acces' => 'Qui y a accès',
    'prestataires' => 'Prestataires et transferts',
    'securite' => 'Sécurité',
    'conservation' => 'Durées de conservation',
    'mineurs' => 'Les mineurs',
    'droits' => 'Vos droits',
    'vos-droits' => 'Exercer vos droits',
    'suppression' => 'Assistance WhatsApp : tout effacer',
    'modifications' => 'Mises à jour',
];

// Le formulaire d'exercice des droits.
$retour = null;
$erreurs = [];
$ancien = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $ancien = $_POST;
    if (trim((string) ($_POST['site_web'] ?? '')) !== '' || !wintg_jeton_ok('droits', (string) ($_POST['jeton'] ?? ''))) {
        $erreurs['general'] = 'La page est restée ouverte trop longtemps. Rechargez-la, puis envoyez de nouveau votre demande.';
    } else {
        $r = wintg_demande_donnees($_POST);
        $erreurs = $r['erreurs'];
        $retour = $r['ok'] ? $r['message'] : null;
    }
}
$val = fn (string $k) => h((string) ($ancien[$k] ?? ''));
$err = fn (string $k) => isset($erreurs[$k]) ? '<p class="question__erreur">' . h($erreurs[$k]) . '</p>' : '';
$typeChoisi = (string) ($ancien['type'] ?? ($_GET['demande'] ?? ''));

$traitements = [
    ['Navigation sur le site', 'Adresse IP, date et heure, page consultée, navigateur (journaux du serveur).', 'Sécurité et bon fonctionnement du site.', 'Intérêt légitime', '12 mois'],
    ['Lettre d’information WhatsApp', 'Votre numéro WhatsApp, la date d’inscription.', 'Vous envoyer nos nouvelles sur WhatsApp.', 'Votre consentement', 'Jusqu’à votre désabonnement'],
    ['Candidatures', 'Identité, e-mail, WhatsApp, lieu de vie, CV, lettre, profils en ligne, réponses au formulaire, besoin d’autorisation de travail, disponibilité, aménagements demandés.', 'Étudier votre candidature et vous recontacter.', 'Votre consentement et les démarches préalables à un contrat', '12 mois après la candidature'],
    ['Demandes de subvention', 'Identité et coordonnées, informations sur le projet, l’équipe et le financement, documents joints.', 'Étudier le projet et vous répondre.', 'Votre consentement et les démarches préalables à un contrat', '12 mois après un refus, 24 mois sans suite ; le temps de la collaboration si le projet est retenu'],
    ['Programme Étudiants', 'Identité et coordonnées, établissement, filière et niveau, carte d’élève ou d’étudiant, réponses au formulaire.', 'Étudier la demande et vous répondre.', 'Votre consentement (et celui d’un parent avant 18 ans)', '12 mois après un refus, 24 mois sans suite ; le temps de la participation si la demande est retenue'],
    ['Assistance WhatsApp', 'Numéro et nom de profil WhatsApp, messages, notes vocales, images et documents envoyés.', 'Répondre à vos questions et traiter vos demandes.', 'Votre demande (vous nous écrivez)', 'Le temps du suivi, puis suppression à votre demande ou quand elles ne servent plus'],
    ['Demandes d’exercice des droits', 'Identité, coordonnées, objet de la demande, ce que nous avons fait.', 'Traiter votre demande et pouvoir prouver que nous l’avons traitée.', 'Obligation légale', '36 mois après le traitement'],
];

page_debut([
    'titre' => 'Politique de confidentialité',
    'chemin' => '/confidentialite',
    'cadenas' => true,
    'description' => 'Politique de confidentialité de Wintg : ce que nous recueillons sur wintg.group et notre assistance WhatsApp, pourquoi, combien de temps, et comment exercer vos droits.',
]);
bandeau_page('Informations légales', 'Confidentialité.', 'Ce que nous recueillons sur wintg.group et sur notre assistance WhatsApp, pourquoi, combien de temps, et comment exercer vos droits.', '', 'cadenas');
?>
  <!-- L'essentiel, en trois points -->
  <section class="section essentiel" aria-label="L’essentiel">
    <ul>
      <li class="apparait"><strong>Le strict nécessaire</strong><span>Nous ne demandons que ce qui sert à vous répondre ou à étudier votre demande.</span></li>
      <li class="apparait" style="--i: 1"><strong>Jamais vendues</strong><span>Aucune revente, aucune publicité, aucun cookie, aucun suivi.</span></li>
      <li class="apparait" style="--i: 2"><strong>Effacées à temps</strong><span>Des durées limitées, appliquées automatiquement, et l’effacement sur simple demande.</span></li>
    </ul>
  </section>

  <section class="section legal-page">
    <nav class="legal-page__sommaire" aria-label="Sommaire">
      <p class="etiquette">Sommaire</p>
      <ol>
        <?php $k = 0; foreach ($rubriques as $id => $titre): ?>
        <li><a href="#<?= $id ?>"><span><?= sprintf('%02d', ++$k) ?></span><?= h($titre) ?></a></li>
        <?php endforeach; ?>
      </ol>
      <p class="legal-page__maj">Dernière mise à jour&nbsp;: 16 octobre 2026</p>
    </nav>

    <div class="legal">
      <section id="responsable">
        <h2><span>01</span> Qui sommes-nous</h2>
        <p>Le responsable du traitement de vos données est&nbsp;:</p>
        <dl>
          <dt>Nom</dt><dd>Wintg, entreprise individuelle de droit togolais</dd>
          <dt>Siège</dt><dd>Légbassito (Mandjikpeto), Lomé, Togo</dd>
          <dt>Courriel</dt><dd><a href="mailto:contact@wintg.group">contact@wintg.group</a></dd>
          <dt>WhatsApp</dt><dd><a href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank"><?= WINTG_WHATSAPP_NUMERO ?></a></dd>
        </dl>
        <p>Cette politique s’applique au site wintg.group et à notre assistance WhatsApp, qui répond pour Wintg, Tchin et Letou. Nos autres solutions (Tchin, Letou, Event…) ont leur propre politique de confidentialité.</p>
        <p>Elle suit la loi togolaise n° 2019-014 du 29 octobre 2019 relative à la protection des données à caractère personnel.</p>
      </section>

      <section id="collecte">
        <h2><span>02</span> Ce que nous recueillons</h2>
        <p>Vous pouvez parcourir wintg.group sans rien nous donner. Nous ne recevons des données que lorsque vous remplissez un formulaire ou que vous nous écrivez. Pour chaque usage, voici ce que nous recueillons, pourquoi, sur quelle base et pour combien de temps.</p>
        <div class="legal-tableau">
          <?php foreach ($traitements as [$quoi, $donnees, $but, $base, $duree]): ?>
          <div class="legal-tableau__ligne">
            <h3><?= h($quoi) ?></h3>
            <dl>
              <dt>Données</dt><dd><?= h($donnees) ?></dd>
              <dt>Pourquoi</dt><dd><?= h($but) ?></dd>
              <dt>Base</dt><dd><?= h($base) ?></dd>
              <dt>Durée</dt><dd><?= h($duree) ?></dd>
            </dl>
          </div>
          <?php endforeach; ?>
        </div>
        <p>Nous ne demandons jamais de mot de passe, de code secret, de code Mobile Money ni de numéro de carte bancaire. Les champs marqués d’une étoile sont nécessaires pour étudier votre demande&nbsp;; les autres sont facultatifs.</p>
        <p>La question sur l’autorisation de travail ne sert qu’à préparer d’éventuelles démarches&nbsp;: elle n’entre pas dans l’évaluation d’une candidature.</p>
      </section>

      <section id="cookies">
        <h2><span>03</span> Cookies et mesure d’audience</h2>
        <p>wintg.group ne dépose aucun cookie et n’utilise aucun outil de mesure d’audience, de publicité ou de suivi. Les polices et les illustrations sont hébergées sur nos propres serveurs&nbsp;: votre navigateur ne contacte aucun autre site quand vous lisez nos pages.</p>
        <p>Quand vous cliquez sur un lien vers WhatsApp, X, LinkedIn ou GitHub, vous quittez wintg.group&nbsp;: les règles de ces services s’appliquent alors.</p>
      </section>

      <section id="acces">
        <h2><span>04</span> Qui y a accès</h2>
        <ul>
          <li><strong>Les candidatures, les demandes de subvention, les demandes du programme Étudiants et les demandes d’exercice des droits</strong>&nbsp;: la direction de Wintg (CEO et CTO), et les personnes chargées du recrutement pour les candidatures.</li>
          <li><strong>L’assistance WhatsApp</strong>&nbsp;: la direction et le service client.</li>
        </ul>
        <p>Vos données ne sont ni vendues, ni louées, ni cédées, ni utilisées pour de la publicité. Les projets présentés pour une subvention restent confidentiels&nbsp;: si un projet n’est pas retenu, Wintg n’utilise aucune de ses idées.</p>
      </section>

      <section id="prestataires">
        <h2><span>05</span> Prestataires et transferts</h2>
        <ul>
          <li><strong>Hostinger International</strong> (Chypre, Union européenne) héberge nos serveurs, où sont rangées les données du site.</li>
          <li><strong>Meta Platforms</strong> (WhatsApp) achemine les messages de l’assistance et de la lettre d’information.</li>
          <li><strong>OpenAI</strong> et <strong>Google</strong> produisent les réponses automatiques de l’assistance et transcrivent les notes vocales. Nous utilisons leurs offres professionnelles, qui n’emploient pas ces contenus pour entraîner leurs modèles.</li>
        </ul>
        <p>Ces prestataires traitent certaines données hors du Togo. Nous ne leur transmettons que le nécessaire et nous choisissons des services qui offrent des garanties de protection reconnues. Les documents des formulaires (CV, cartes, présentations de projets) ne sont confiés à aucun d’eux&nbsp;: ils restent sur nos serveurs.</p>
      </section>

      <section id="securite">
        <h2><span>06</span> Sécurité</h2>
        <ul>
          <li>Le site n’est accessible qu’en connexion chiffrée (HTTPS).</li>
          <li>Les documents envoyés sont rangés hors de la partie publique du site, sous un nom aléatoire, et ne s’ouvrent que dans notre espace interne.</li>
          <li>L’espace interne est réservé aux employés de Wintg, chacun ne voyant que ce que son poste lui permet.</li>
          <li>Les formulaires sont protégés contre les envois automatiques et le nombre d’envois est limité.</li>
        </ul>
        <p>En cas de violation de données présentant un risque pour vous, nous prévenons l’IPDCP et les personnes concernées.</p>
      </section>

      <section id="conservation">
        <h2><span>07</span> Durées de conservation</h2>
        <p>Une fois la durée écoulée, les données et les documents sont effacés automatiquement, chaque nuit&nbsp;:</p>
        <ul>
          <li><strong>Journaux du serveur</strong>&nbsp;: 12 mois.</li>
          <li><strong>Candidatures</strong>&nbsp;: 12 mois après la candidature. Si vous êtes recruté, les informations utiles rejoignent votre dossier d’employé.</li>
          <li><strong>Demandes de subvention et du programme Étudiants</strong>&nbsp;: 12 mois après un refus, 24 mois si elles sont restées sans suite. Si elles sont retenues&nbsp;: le temps de la collaboration ou de la participation.</li>
          <li><strong>Lettre d’information WhatsApp</strong>&nbsp;: jusqu’à votre désabonnement, qui est immédiat.</li>
          <li><strong>Demandes d’exercice des droits</strong>&nbsp;: 36 mois après leur traitement.</li>
        </ul>
      </section>

      <section id="mineurs">
        <h2><span>08</span> Les mineurs</h2>
        <p>Nos services sont ouverts à partir de 14 ans. Les élèves et les étudiants de moins de 18 ans qui écrivent au programme Étudiants doivent avoir l’accord d’un parent ou d’un tuteur légal. Si vous pensez qu’un mineur nous a transmis des données sans cet accord, écrivez-nous&nbsp;: nous les effacerons.</p>
      </section>

      <section id="droits">
        <h2><span>09</span> Vos droits</h2>
        <p>À tout moment, vous pouvez&nbsp;:</p>
        <ul>
          <li><strong>savoir</strong> quelles données nous avons sur vous et en recevoir une copie&nbsp;;</li>
          <li><strong>les faire corriger</strong> si elles sont inexactes ou incomplètes&nbsp;;</li>
          <li><strong>les faire effacer</strong>&nbsp;;</li>
          <li><strong>vous opposer</strong> à leur utilisation, ou retirer votre consentement, par exemple en vous désabonnant de notre lettre WhatsApp.</li>
        </ul>
        <p>Nous répondons sous un mois au plus, gratuitement, après avoir vérifié que la demande vient bien de vous. Si vous n’êtes pas satisfait de notre réponse, vous pouvez saisir l’<strong>Instance de protection des données à caractère personnel (IPDCP)</strong>, au Togo.</p>
      </section>

      <section id="vos-droits">
        <h2><span>10</span> Exercer vos droits</h2>
        <?php if ($retour !== null): ?>
        <p class="droits-retour"><?= h($retour) ?></p>
        <?php else: ?>
        <p>Remplissez ce formulaire, ou écrivez-nous à <a href="mailto:contact@wintg.group">contact@wintg.group</a> ou sur <a href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank">WhatsApp</a>. Le désabonnement de la lettre WhatsApp est immédiat.</p>
        <form class="droits-form" method="post" action="/confidentialite#vos-droits" novalidate>
          <input type="text" name="site_web" class="piege" tabindex="-1" autocomplete="off" aria-hidden="true">
          <input type="hidden" name="jeton" value="<?= h(wintg_jeton('droits')) ?>">
          <?php if (isset($erreurs['general'])): ?><p class="f-erreur-generale"><?= h($erreurs['general']) ?></p><?php endif; ?>
          <div class="droits-form__question">
            <p class="droits-form__titre" id="t-type">Que souhaitez-vous faire&nbsp;?</p>
            <div class="choix-liste" role="radiogroup" aria-labelledby="t-type">
              <?php foreach (WINTG_TYPES_DROITS as $cle => $libelle): ?>
              <label class="option"><input type="radio" name="type" value="<?= $cle ?>"<?= $typeChoisi === $cle ? ' checked' : '' ?>><i></i><span><?= h($libelle) ?></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
              <?php endforeach; ?>
            </div>
            <?= $err('type') ?>
          </div>
          <div class="droits-form__question">
            <label class="droits-form__titre" for="d-nom">Votre nom <em>(facultatif)</em></label>
            <input class="champ-texte" id="d-nom" name="nom" type="text" maxlength="160" value="<?= $val('nom') ?>" placeholder="Votre réponse">
          </div>
          <div class="droits-form__question">
            <label class="droits-form__titre" for="d-email">L’e-mail utilisé avec nous</label>
            <input class="champ-texte" id="d-email" name="email" type="email" maxlength="190" value="<?= $val('email') ?>" placeholder="vous@exemple.com">
            <?= $err('email') ?>
          </div>
          <div class="droits-form__question">
            <label class="droits-form__titre" for="d-whatsapp">Et / ou le numéro WhatsApp utilisé avec nous</label>
            <div class="f-telephone">
              <label class="f-indicatif"><span aria-hidden="true">+</span><input class="champ-texte" name="indicatif" type="text" inputmode="numeric" maxlength="4" value="<?= h(ltrim((string) ($ancien['indicatif'] ?? ''), '+')) ?>" placeholder="228" aria-label="Indicatif du pays"></label>
              <input class="champ-texte" id="d-whatsapp" name="whatsapp" type="tel" maxlength="20" inputmode="tel" value="<?= $val('whatsapp') ?>" placeholder="90 00 00 00">
            </div>
            <?= $err('whatsapp') ?>
          </div>
          <div class="droits-form__question">
            <label class="droits-form__titre" for="d-message">Précisez votre demande <em>(facultatif)</em></label>
            <textarea class="champ-texte champ-texte--long" id="d-message" name="message" rows="3" maxlength="4000" placeholder="Par exemple : la donnée à corriger, ou le traitement auquel vous vous opposez."><?= $val('message') ?></textarea>
          </div>
          <div class="droits-form__question">
            <label class="option option--case"><input type="checkbox" name="certifie" value="1"<?= !empty($ancien['certifie']) ? ' checked' : '' ?>><i></i><span>Je certifie être la personne concernée, ou son parent ou tuteur légal.</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
            <?= $err('certifie') ?>
          </div>
          <button type="submit" class="f-bouton">Envoyer ma demande <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6"/></svg></button>
        </form>
        <?php endif; ?>
      </section>

      <section id="suppression">
        <h2><span>11</span> Assistance WhatsApp&nbsp;: tout effacer</h2>
        <p>Pour effacer votre conversation avec notre assistance et tout ce que vous nous y avez confié&nbsp;:</p>
        <ol>
          <li>Choisissez «&nbsp;Supprimer mes données&nbsp;» dans le formulaire ci-dessus, ou écrivez «&nbsp;Supprimer mes données&nbsp;» à notre assistance WhatsApp <a href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank"><?= WINTG_WHATSAPP_NUMERO ?></a>.</li>
          <li>Un membre de l’équipe vérifie qu’il s’agit bien de votre numéro.</li>
          <li>Nous supprimons votre conversation, vos fichiers et vos demandes sous un mois au plus, et nous vous le confirmons.</li>
        </ol>
        <p>Les messages restent dans votre propre application WhatsApp&nbsp;: vous pouvez les effacer vous-même.</p>
      </section>

      <section id="modifications">
        <h2><span>12</span> Mises à jour</h2>
        <p>Cette politique évolue avec nos services. La date de la dernière mise à jour figure en haut de la page&nbsp;; en cas de changement important, nous le signalons sur le site.</p>
      </section>
    </div>
  </section>
<?php page_fin();
