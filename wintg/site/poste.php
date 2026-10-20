<?php
/*
 * wintg.group - Un poste : /carrieres/{id}-{slug}.
 * Deux onglets : « Le poste » (tout le détail) et « Postuler » (le formulaire, dans le dessin de Wintg Form :
 * un panneau Nuit à gauche, des questions numérotées à droite). La candidature est écrite dans l'espace interne.
 */
require __DIR__ . '/../vitrine/gabarit.php';

$id = (int) ($_GET['id'] ?? 0);
$poste = $id > 0 ? wintg_poste($id) : null;
if (!$poste) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}
$adresse = '/carrieres/' . $poste['id'] . '-' . $poste['slug'];
// L'adresse exacte (si l'intitulé a changé, l'ancienne adresse suit).
$demande = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && rawurldecode($demande) !== $adresse) {
    header('Location: ' . $adresse, true, 301);
    return;
}

$erreurs = [];
$envoye = false;
$ancien = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $ancien = $_POST;
    if (trim((string) ($_POST['site_web'] ?? '')) !== '' || !wintg_jeton_ok('poste-' . $poste['id'], (string) ($_POST['jeton'] ?? ''))) {
        $erreurs['general'] = 'La page est restée ouverte trop longtemps. Rechargez-la, puis envoyez de nouveau votre candidature.';
    } else {
        $r = wintg_candidater($poste, $_POST, $_FILES);
        $envoye = $r['ok'];
        $erreurs = $r['erreurs'];
    }
}
$val = fn (string $k, string $defaut = '') => h((string) ($ancien[$k] ?? $defaut));
$err = fn (string $k) => isset($erreurs[$k]) ? '<p class="question__erreur">' . h($erreurs[$k]) . '</p>' : '<p class="question__erreur" hidden></p>';
$cls = fn (string $k) => isset($erreurs[$k]) ? ' a-erreur' : '';

$infos = array_filter([
    'Solution' => $poste['solution'] ?: 'Wintg',
    'Pays' => $poste['pays'] ?: 'Tous nos pays',
    'Ville' => $poste['ville'],
    'Contrat' => WINTG_CONTRATS[$poste['contrat']] ?? $poste['contrat'],
    'Lieu de travail' => WINTG_MODES[$poste['mode']] ?? $poste['mode'],
]);
$missions = wintg_lignes($poste['missions']);
$profil = wintg_lignes($poste['profil']);
$atouts = wintg_lignes($poste['atouts']);
$ongletPostuler = $erreurs || $envoye;

page_debut([
    'titre' => $poste['titre'] . ' · Carrières',
    'chemin' => $adresse,
    'description' => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $poste['resume'])), 0, 155),
    'donnees' => [
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => $poste['titre'],
        'description' => nl2br(h($poste['resume'])),
        'datePosted' => substr((string) $poste['publiee_at'], 0, 10),
        'employmentType' => ['cdi' => 'FULL_TIME', 'cdd' => 'TEMPORARY', 'stage' => 'INTERN', 'alternance' => 'INTERN', 'freelance' => 'CONTRACTOR'][$poste['contrat']] ?? 'OTHER',
        'hiringOrganization' => ['@type' => 'Organization', 'name' => 'Wintg', 'sameAs' => 'https://wintg.group', 'logo' => 'https://wintg.group/icon-512.png'],
        'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $poste['ville'] ?: 'Lomé', 'addressCountry' => ['togo' => 'TG', 'benin' => 'BJ', 'burkina-faso' => 'BF'][$poste['pays_slug']] ?? 'TG']],
    ],
]);
bandeau_page($poste['titre'], h($poste['titre']), implode(' · ', $infos), '', '', ['/carrieres', 'Carrières']);
?>
  <div class="poste" data-onglets>
    <div class="poste__onglets" role="tablist" aria-label="Le poste">
      <button type="button" role="tab" id="onglet-poste" aria-controls="panneau-poste" aria-selected="<?= $ongletPostuler ? 'false' : 'true' ?>" data-onglet="poste">Le poste</button>
      <button type="button" role="tab" id="onglet-postuler" aria-controls="panneau-postuler" aria-selected="<?= $ongletPostuler ? 'true' : 'false' ?>" data-onglet="postuler">Postuler</button>
    </div>

    <!-- Onglet 1 : le poste -->
    <section class="poste__panneau poste-detail" id="panneau-poste" role="tabpanel" aria-labelledby="onglet-poste" data-panneau="poste"<?= $ongletPostuler ? ' hidden' : '' ?>>
      <div class="poste-detail__texte">
        <div class="poste-detail__bloc">
          <p class="etiquette">Le poste en bref</p>
          <div class="poste-detail__resume"><?php foreach (preg_split('/\n\s*\n/u', trim((string) $poste['resume'])) as $para): ?><p><?= nl2br(h(trim($para))) ?></p><?php endforeach; ?></div>
        </div>
        <div class="poste-detail__bloc">
          <p class="etiquette">Vos missions</p>
          <ul class="poste-detail__liste"><?php foreach ($missions as $m): ?><li><?= h($m) ?></li><?php endforeach; ?></ul>
        </div>
        <div class="poste-detail__bloc">
          <p class="etiquette">Ce que nous attendons de vous</p>
          <ul class="poste-detail__liste"><?php foreach ($profil as $m): ?><li><?= h($m) ?></li><?php endforeach; ?></ul>
          <p class="poste-detail__note">Vous ne cochez pas toutes les cases&nbsp;? Postulez quand même&nbsp;: chez Wintg, les compétences et l’envie d’apprendre comptent plus que le diplôme.</p>
        </div>
        <?php if ($atouts): ?>
        <div class="poste-detail__bloc">
          <p class="etiquette">Les plus</p>
          <ul class="poste-detail__liste poste-detail__liste--plus"><?php foreach ($atouts as $m): ?><li><?= h($m) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
        <div class="poste-detail__bloc">
          <p class="etiquette">Ce que nous vous offrons</p>
          <ul class="poste-detail__offre">
            <li>25 jours de congés payés par an</li>
            <li>Congé maternité et paternité payés</li>
            <li>Une assurance maladie</li>
            <li>Un salaire et des primes</li>
            <li>Un ordinateur portable et vos outils</li>
            <li>Du lundi au jeudi 8 h 30 - 16 h 30, le vendredi jusqu’à 13 h 30</li>
          </ul>
        </div>
      </div>
      <aside class="poste-detail__cote">
        <dl class="poste-detail__infos">
          <?php foreach ($infos as $k => $v): ?>
          <div><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd></div>
          <?php endforeach; ?>
          <div><dt>Entretiens</dt><dd>En ligne</dd></div>
        </dl>
        <button type="button" class="bouton bouton--principal poste-detail__postuler" data-aller="postuler">Postuler <span class="fleche" aria-hidden="true">→</span></button>
        <a class="lien-fleche" href="/carrieres#postes">Tous les postes <span aria-hidden="true">→</span></a>
      </aside>
    </section>

    <!-- Onglet 2 : postuler (dessin de Wintg Form) -->
    <section class="poste__panneau f-ecran" id="panneau-postuler" role="tabpanel" aria-labelledby="onglet-postuler" data-panneau="postuler"<?= $ongletPostuler ? '' : ' hidden' ?>>
      <aside class="f-panneau">
        <div class="f-panneau__haut">
          <img class="f-logo" src="/static/img/wintg_logo_blanc_serre.svg" alt="Wintg" width="84" height="34">
          <span class="f-puce">Candidature</span>
        </div>
        <p class="f-etiquette">15 questions · environ 10 min</p>
        <h2 class="f-titre"><?= h($poste['titre']) ?></h2>
        <p class="f-description">Prenez le temps de répondre&nbsp;: ce sont vos mots que nous lisons en premier. Les questions marquées d’une étoile sont obligatoires.</p>
        <?php if (!$envoye): ?>
        <div class="f-avancement" aria-live="polite">
          <p><b data-repondu>0</b><span>/ <span data-a-repondre>11</span> réponses obligatoires</span></p>
          <span class="f-avancement__piste"><i data-avancement></i></span>
        </div>
        <?php endif; ?>
        <div class="f-panneau__bas">
          <span>Entretiens en ligne</span>
          <a href="/confidentialite">Confidentialité</a>
        </div>
      </aside>

      <div class="f-contenu">
        <?php if ($envoye): ?>
        <section class="f-message" data-merci>
          <span class="f-message__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7"/></svg></span>
          <h2>Merci <span class="cadre">beaucoup.<i></i><i></i><i></i><i></i></span></h2>
          <p>Votre candidature au poste «&nbsp;<?= h($poste['titre']) ?>&nbsp;» est bien arrivée. Nous la lisons avec attention et nous revenons vers vous, par e-mail ou sur WhatsApp, quelle que soit notre réponse.</p>
          <p>Rappel&nbsp;: Wintg ne vous demandera jamais d’argent pendant un recrutement.</p>
          <a class="lien-fleche" href="/carrieres#postes">Voir les autres postes <span aria-hidden="true">→</span></a>
        </section>
        <?php else: ?>
        <form class="f-formulaire" method="post" action="<?= h($adresse) ?>#postuler" enctype="multipart/form-data" novalidate data-candidature>
          <input type="text" name="site_web" class="piege" tabindex="-1" autocomplete="off" aria-hidden="true">
          <input type="hidden" name="jeton" value="<?= h(wintg_jeton('poste-' . $poste['id'])) ?>">
          <?php if (isset($erreurs['general'])): ?><p class="f-erreur-generale"><?= h($erreurs['general']) ?></p><?php elseif ($erreurs): ?><p class="f-erreur-generale">Quelques réponses sont à revoir&nbsp;: elles sont signalées en rouge. Pensez à joindre de nouveau vos fichiers.</p><?php endif; ?>

          <div class="f-section"><p class="f-section__num">Partie 1 sur 3</p><h3>Vous</h3></div>
          <div class="question<?= $cls('prenom') ?>" data-obligatoire>
            <label class="question__titre" for="c-prenom"><span class="question__num">01</span>Votre prénom <b>*</b></label>
            <input class="champ-texte" id="c-prenom" name="prenom" type="text" maxlength="80" autocomplete="given-name" value="<?= $val('prenom') ?>" placeholder="Votre réponse">
            <?= $err('prenom') ?>
          </div>
          <div class="question<?= $cls('nom') ?>" data-obligatoire>
            <label class="question__titre" for="c-nom"><span class="question__num">02</span>Votre nom <b>*</b></label>
            <input class="champ-texte" id="c-nom" name="nom" type="text" maxlength="80" autocomplete="family-name" value="<?= $val('nom') ?>" placeholder="Votre réponse">
            <?= $err('nom') ?>
          </div>
          <div class="question<?= $cls('email') ?>" data-obligatoire data-type="email">
            <label class="question__titre" for="c-email"><span class="question__num">03</span>Votre adresse e-mail <b>*</b></label>
            <input class="champ-texte" id="c-email" name="email" type="email" maxlength="190" autocomplete="email" inputmode="email" value="<?= $val('email') ?>" placeholder="vous@exemple.com">
            <?= $err('email') ?>
          </div>
          <div class="question<?= $cls('whatsapp') ?>" data-obligatoire data-type="telephone">
            <label class="question__titre" for="c-whatsapp"><span class="question__num">04</span>Votre numéro WhatsApp <b>*</b></label>
            <p class="question__desc">Écrivez l’indicatif de votre pays, puis votre numéro. C’est souvent par WhatsApp que nous vous répondrons.</p>
            <div class="f-telephone">
              <label class="f-indicatif"><span aria-hidden="true">+</span><input class="champ-texte" name="indicatif" type="text" inputmode="numeric" maxlength="4" autocomplete="tel-country-code" value="<?= h(ltrim((string) ($ancien['indicatif'] ?? ''), '+')) ?>" placeholder="228" aria-label="Indicatif du pays"></label>
              <input class="champ-texte" id="c-whatsapp" name="whatsapp" type="tel" maxlength="20" inputmode="tel" autocomplete="tel-national" value="<?= $val('whatsapp') ?>" placeholder="90 00 00 00">
            </div>
            <?= $err('whatsapp') ?>
          </div>
          <div class="question<?= $cls('residence') ?>" data-obligatoire>
            <label class="question__titre" for="c-residence"><span class="question__num">05</span>Où vivez-vous&nbsp;? <b>*</b></label>
            <input class="champ-texte" id="c-residence" name="residence" type="text" maxlength="120" autocomplete="address-level2" value="<?= $val('residence') ?>" placeholder="Ville, pays">
            <?= $err('residence') ?>
          </div>

          <div class="f-section"><p class="f-section__num">Partie 2 sur 3</p><h3>Votre parcours</h3></div>
          <div class="question<?= $cls('cv') ?>" data-obligatoire data-type="fichier">
            <p class="question__titre"><span class="question__num">06</span>Votre CV <b>*</b></p>
            <label class="depot-fichier" data-depot>
              <input type="file" name="cv" accept=".pdf,.doc,.docx,.odt,application/pdf">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7.5 8.5 12 4l4.5 4.5M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3"/></svg>
              <span data-depot-texte>Choisir votre CV</span>
              <small>PDF ou Word · 8 Mo au plus</small>
            </label>
            <?= $err('cv') ?>
          </div>
          <div class="question<?= $cls('lettre') ?>" data-type="fichier">
            <p class="question__titre"><span class="question__num">07</span>Votre lettre de motivation</p>
            <p class="question__desc">Facultative, mais toujours appréciée.</p>
            <label class="depot-fichier" data-depot>
              <input type="file" name="lettre" accept=".pdf,.doc,.docx,.odt,application/pdf">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7.5 8.5 12 4l4.5 4.5M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3"/></svg>
              <span data-depot-texte>Choisir votre lettre</span>
              <small>PDF ou Word · 8 Mo au plus</small>
            </label>
            <?= $err('lettre') ?>
          </div>
          <div class="question<?= $cls('linkedin') ?>">
            <label class="question__titre" for="c-linkedin"><span class="question__num">08</span>Votre profil LinkedIn</label>
            <input class="champ-texte" id="c-linkedin" name="linkedin" type="url" maxlength="300" inputmode="url" value="<?= $val('linkedin') ?>" placeholder="https://www.linkedin.com/in/…">
            <?= $err('linkedin') ?>
          </div>
          <div class="question">
            <label class="question__titre" for="c-profils"><span class="question__num">09</span>Vos autres profils ou réalisations</label>
            <p class="question__desc">GitHub, Behance, Dribbble, un portfolio, une application, un article&nbsp;: tout ce qui montre ce que vous savez faire. Un lien par ligne.</p>
            <textarea class="champ-texte champ-texte--long" id="c-profils" name="profils" rows="2" maxlength="1000" data-auto placeholder="https://github.com/…"><?= $val('profils') ?></textarea>
          </div>

          <div class="f-section"><p class="f-section__num">Partie 3 sur 3</p><h3>Vos motivations</h3></div>
          <div class="question<?= $cls('motivation') ?>" data-obligatoire data-min="30">
            <label class="question__titre" for="c-motivation"><span class="question__num">10</span>Pourquoi souhaitez-vous rejoindre Wintg à ce poste&nbsp;? Qu’est-ce qui vous attire dans ce rôle&nbsp;? <b>*</b></label>
            <textarea class="champ-texte champ-texte--long" id="c-motivation" name="motivation" rows="3" maxlength="3000" data-auto placeholder="Votre réponse"><?= $val('motivation') ?></textarea>
            <p class="compteur"><span data-compteur>0</span> / 3000</p>
            <?= $err('motivation') ?>
          </div>
          <div class="question<?= $cls('raison_etre') ?>" data-obligatoire data-min="30">
            <label class="question__titre" for="c-raison"><span class="question__num">11</span>La raison d’être de Wintg tient en une phrase&nbsp;: «&nbsp;L’évolution africaine entre nos mains.&nbsp;» Que signifie-t-elle pour vous&nbsp;? <b>*</b></label>
            <p class="question__desc">Quelques phrases suffisent. Il n’y a pas de bonne réponse&nbsp;: nous voulons vous lire, vous.</p>
            <textarea class="champ-texte champ-texte--long" id="c-raison" name="raison_etre" rows="3" maxlength="3000" data-auto placeholder="Votre réponse"><?= $val('raison_etre') ?></textarea>
            <p class="compteur"><span data-compteur>0</span> / 3000</p>
            <?= $err('raison_etre') ?>
          </div>
          <div class="question<?= $cls('autorisation') ?>" data-obligatoire data-type="choix">
            <p class="question__titre" id="t-autorisation"><span class="question__num">12</span>Aurez-vous besoin, maintenant ou plus tard, d’une autorisation pour travailler dans le pays de ce poste (permis de travail, visa)&nbsp;? <b>*</b></p>
            <p class="question__desc">Cette réponse n’entre pas dans l’évaluation de votre candidature&nbsp;: elle nous aide seulement à préparer les démarches.</p>
            <div class="boutons-choix" role="radiogroup" aria-labelledby="t-autorisation">
              <label><input type="radio" name="autorisation" value="oui"<?= ($ancien['autorisation'] ?? '') === 'oui' ? ' checked' : '' ?>><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7"/></svg>Oui</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
              <label><input type="radio" name="autorisation" value="non"<?= ($ancien['autorisation'] ?? '') === 'non' ? ' checked' : '' ?>><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>Non</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
            </div>
            <?= $err('autorisation') ?>
          </div>
          <div class="question<?= $cls('disponibilite') ?>" data-obligatoire data-type="choix">
            <p class="question__titre" id="t-dispo"><span class="question__num">13</span>Quand pourriez-vous commencer&nbsp;? <b>*</b></p>
            <div class="choix-liste" role="radiogroup" aria-labelledby="t-dispo">
              <?php foreach (WINTG_DISPONIBILITES as $d): ?>
              <label class="option"><input type="radio" name="disponibilite" value="<?= h($d) ?>"<?= ($ancien['disponibilite'] ?? '') === $d ? ' checked' : '' ?>><i></i><span><?= h($d) ?></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
              <?php endforeach; ?>
            </div>
            <?= $err('disponibilite') ?>
          </div>
          <div class="question">
            <p class="question__titre" id="t-source"><span class="question__num">14</span>Comment avez-vous connu ce poste&nbsp;?</p>
            <?php $source = (string) ($ancien['source'] ?? ''); ?>
            <div class="deroulant" data-deroulant>
              <button type="button" class="deroulant__bouton<?= $source !== '' ? ' est-rempli' : '' ?>" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="t-source">
                <span class="deroulant__icone" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 7h14M5 12h14M5 17h9"/></svg></span>
                <span class="deroulant__texte" data-deroulant-texte><?= $source !== '' ? h($source) : 'Choisir dans la liste' ?></span>
                <svg class="deroulant__fleche" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
              </button>
              <div class="deroulant__panneau" role="listbox" aria-labelledby="t-source">
                <?php foreach (WINTG_SOURCES as $s): ?>
                <label class="deroulant__choix"><input type="radio" name="source" value="<?= h($s) ?>"<?= $source === $s ? ' checked' : '' ?>><i aria-hidden="true"></i><span><?= h($s) ?></span></label>
                <?php endforeach; ?>
              </div>
            </div>
            <input class="champ-texte deroulant__autre" type="text" name="source_autre" maxlength="50" value="<?= $val('source_autre') ?>" placeholder="Précisez : où avez-vous vu ce poste ?" aria-label="Précisez"<?= $source === 'Autre' ? '' : ' hidden' ?> data-autre>
          </div>
          <div class="question">
            <label class="question__titre" for="c-amenagements"><span class="question__num">15</span>Avez-vous besoin d’un aménagement pour vos entretiens&nbsp;?</label>
            <p class="question__desc">Un handicap, une connexion fragile, un horaire, une langue&nbsp;: dites-nous ce qui vous aiderait. Facultatif.</p>
            <textarea class="champ-texte champ-texte--long" id="c-amenagements" name="amenagements" rows="2" maxlength="2000" data-auto placeholder="Votre réponse"><?= $val('amenagements') ?></textarea>
          </div>

          <div class="question question--accord<?= $cls('accord') ?>" data-obligatoire data-type="case">
            <label class="option option--case"><input type="checkbox" name="accord" value="1"<?= !empty($ancien['accord']) ? ' checked' : '' ?>><i></i><span>J’accepte que Wintg utilise ces informations pour étudier ma candidature et les conserve douze mois au plus, comme l’explique sa <a href="/confidentialite" target="_blank">politique de confidentialité</a>. <b>*</b></span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
            <?= $err('accord') ?>
          </div>

          <div class="navigation">
            <button type="submit" class="f-bouton" data-envoyer>Envoyer ma candidature <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6"/></svg></button>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </section>
  </div>
<?php page_fin();
