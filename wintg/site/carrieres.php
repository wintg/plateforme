<?php
/*
 * wintg.group - Carrières.
 * Ce que nous recherchons (une rangée qui défile), notre conviction et nos principes réunis, la santé et le bien-être
 * (deux rangées de cases collées qui défilent),
 * comment nous recrutons (en ligne, les compétences avant le diplôme), puis les postes ouverts,
 * triés par pays et par solution. Les postes sont créés dans l'espace interne (Recrutement).
 */
require __DIR__ . '/../vitrine/gabarit.php';

$postes = wintg_postes();
$criteres = wintg_criteres();
$filtrePays = (string) ($_GET['pays'] ?? '');
$filtreSolution = (string) ($_GET['solution'] ?? '');

$qualites = [
    ['La curiosité', 'Vous voulez comprendre comment les choses marchent, et pourquoi. Vous posez des questions et vous apprenez vite.'],
    ['L’exigence', 'Vous aimez le travail bien fait, jusque dans les détails que personne ne voit.'],
    ['Le sens du service', 'Vous pensez d’abord à la personne qui utilisera ce que vous construisez.'],
    ['L’esprit d’équipe', 'Vous partagez ce que vous savez, vous demandez de l’aide, vous faites avancer les autres.'],
    ['L’intégrité', 'Vous dites ce que vous faites, vous faites ce que vous dites, et vous reconnaissez vos erreurs.'],
    ['L’autonomie', 'Vous savez vous organiser, prendre une décision et la défendre.'],
];
$principes = [
    ['Dire les choses simplement', 'Entre nous comme avec nos utilisateurs : des mots clairs, sans jargon.'],
    ['Livrer, puis améliorer', 'Une solution utile aujourd’hui vaut mieux qu’une solution parfaite jamais livrée.'],
    ['Mériter la confiance', 'Nos utilisateurs nous confient leur argent, leurs données, leur temps. Nous en prenons soin.'],
    ['Apprendre chaque jour', 'Personne ne sait tout. Chacun progresse, et l’équipe avec lui.'],
];
$avantages = [
    ['conge', '25 jours de congés payés', 'Chaque année, 25 jours ouvrés de congés, payés, pour vous reposer et voir les vôtres.'],
    ['bebe', 'Congé maternité et paternité payés', 'L’arrivée d’un enfant compte. Les mamans comme les papas ont leur congé, payé.'],
    ['sante', 'Une assurance maladie', 'Vous êtes couvert pour vos soins. Votre santé passe avant le travail.'],
    ['salaire', 'Un salaire et des primes', 'Un salaire à la hauteur de votre travail, et des primes quand l’entreprise et vous avancez.'],
    ['ordi', 'Votre matériel de travail', 'Un ordinateur portable et les outils dont vous avez besoin, fournis par Wintg.'],
    ['livre', 'Apprendre en continu', 'Du temps et des ressources pour vous former, à votre poste comme au-delà.'],
    ['horloge', 'Le vendredi après-midi libre', 'Du lundi au jeudi, de 8 h 30 à 16 h 30. Le vendredi, on s’arrête à 13 h 30.'],
];
$icones = [
    'conge' => '<path d="M12 3v2M5.6 5.6 7 7M3 12h2M17 7l1.4-1.4M19 12h2"/><path d="M7.5 13a4.5 4.5 0 0 1 9 0"/><path d="M3 17h18M6 20.5h12"/>',
    'bebe' => '<circle cx="12" cy="7" r="3.5"/><path d="M6 21v-2a6 6 0 0 1 12 0v2"/><path d="M10.5 6.5h.01M13.5 6.5h.01"/>',
    'sante' => '<path d="M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.3 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10Z"/><path d="M12 10.5v4M10 12.5h4"/>',
    'salaire' => '<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/>',
    'ordi' => '<rect x="4.5" y="5" width="15" height="10" rx="1.5"/><path d="M2.5 19h19"/>',
    'horloge' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    'livre' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5"/>',
];

/** Une liste répétée assez de fois pour dépasser l'écran (la moitié d'une piste qui défile sans fin). */
function repeter(array $l, int $min): array
{
    $r = [];
    while (count($r) < $min) {
        $r = array_merge($r, $l);
    }
    return $r;
}

page_debut([
    'titre' => 'Carrières',
    'chemin' => '/carrieres',
    'reseau' => true,
    'description' => 'Rejoignez Wintg : nos valeurs, nos avantages (25 jours de congés payés, assurance maladie, vendredi après-midi libre), comment nous recrutons et les postes ouverts.',
]);
bandeau_page('Carrières', 'Construisez avec nous la technologie dont l’Afrique a besoin.', 'Chez Wintg, vos compétences comptent plus que vos diplômes. Découvrez ce que nous recherchons, ce que nous vous offrons, et les postes ouverts.', '', 'reseau');
?>
  <!-- 1. Ce que nous recherchons : une rangée de cases collées qui défile sans fin -->
  <section class="section section--defile" aria-labelledby="titre-recherche">
    <div class="section__entete section__entete--ligne apparait">
      <div>
        <p class="etiquette">Ce que nous recherchons</p>
        <h2 id="titre-recherche" class="titre-section">Des personnes, avant des CV.</h2>
      </div>
      <a class="lien-fleche" href="#postes">Voir les postes ouverts <span aria-hidden="true">→</span></a>
    </div>
    <div class="defile-cases" aria-label="Les qualités que nous recherchons">
      <ul class="defile-cases__piste" style="--duree: <?= count(repeter($qualites, 6)) * 7 ?>s">
        <?php foreach ([0, 1] as $copie): ?>
        <?php foreach (repeter($qualites, 6) as $i => [$titre, $texte]): ?>
        <li<?= $copie || $i >= count($qualites) ? ' aria-hidden="true"' : '' ?>><span class="defile-cases__num">0<?= ($i % count($qualites)) + 1 ?></span><h3><?= h($titre) ?></h3><p><?= h($texte) ?></p></li>
        <?php endforeach; ?>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <!-- 2. Notre conviction et notre façon de travailler, réunies -->
  <section class="panneau panneau--orange conviction-travail" aria-labelledby="titre-diplome">
    <div class="conviction-travail__gauche">
      <p class="etiquette etiquette--sur-orange">Notre conviction</p>
      <h2 id="titre-diplome">Le diplôme ne passe pas avant les compétences.</h2>
      <p class="conviction-travail__texte">Nous regardons ce que vous savez faire et votre envie d’apprendre, bien plus que vos titres. Autodidacte, en reconversion ou jeune diplômé&nbsp;: votre place peut être ici.</p>
    </div>
    <div class="conviction-travail__droite">
      <p class="etiquette etiquette--sur-orange">Comment nous travaillons</p>
      <ul class="conviction-travail__liste">
        <?php foreach ($principes as $i => [$titre, $texte]): ?>
        <li class="apparait" style="--i: <?= $i ?>"><span>0<?= $i + 1 ?></span><div><h3><?= h($titre) ?></h3><p><?= h($texte) ?></p></div></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <!-- 3. Santé et bien-être : deux rangées de cases collées qui défilent en sens contraires -->
  <section class="panneau panneau--nuit panneau--motif bien-etre" aria-labelledby="titre-bien-etre">
    <div class="bien-etre__entete">
      <p class="etiquette etiquette--sombre">Santé et bien-être</p>
      <h2 id="titre-bien-etre" class="titre-section blanc">Bien travailler commence par bien vivre.</h2>
    </div>
    <div class="defile-cases defile-cases--sombre" aria-label="Nos avantages">
      <?php foreach ([array_slice($avantages, 0, 4), array_slice($avantages, 4)] as $r => $rangee): ?>
      <ul class="defile-cases__piste<?= $r ? ' defile-cases__piste--inverse' : '' ?>" style="--duree: <?= count(repeter($rangee, 6)) * 7 ?>s">
        <?php foreach ([0, 1] as $copie): ?>
        <?php foreach (repeter($rangee, 6) as $i => [$icone, $titre, $texte]): ?>
        <li<?= $copie || $i >= count($rangee) ? ' aria-hidden="true"' : '' ?>>
          <span class="avantages__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icones[$icone] ?></svg></span>
          <h3><?= h($titre) ?></h3>
          <p><?= h($texte) ?></p>
        </li>
        <?php endforeach; ?>
        <?php endforeach; ?>
      </ul>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 4. Comment nous recrutons -->
  <section class="section recruter" aria-labelledby="titre-recruter">
    <div class="recruter__gauche apparait">
      <p class="etiquette">Comment nous recrutons</p>
      <h2 id="titre-recruter" class="titre-section">Un processus clair, entièrement en ligne.</h2>
      <p class="chapeau">Notre processus d’entretien vise à trouver des personnes réfléchies, aux expertises variées. Voici à quoi vous pouvez vous attendre.</p>
    </div>
    <div class="faq recruter__faq">
      <details class="faq__q" open>
        <summary>Ce que nous recherchons</summary>
        <p>Des compétences réelles, que vous pouvez montrer&nbsp;: un projet, du code, un dossier, une expérience racontée simplement. Puis la façon dont vous réfléchissez, dont vous apprenez et dont vous travaillez avec les autres. Votre diplôme, votre âge ou votre parcours ne vous ferment aucune porte.</p>
      </details>
      <details class="faq__q">
        <summary>Le processus d’entretien</summary>
        <ol class="recruter__etapes">
          <li><strong>Votre candidature</strong><span>Sur la page du poste, en dix minutes environ. Nous lisons chaque candidature.</span></li>
          <li><strong>Un premier échange</strong><span>Trente minutes en visioconférence pour faire connaissance et parler du poste.</span></li>
          <li><strong>Une mise en situation</strong><span>Un exercice concret, proche du travail réel, préparé chez vous ou fait en direct.</span></li>
          <li><strong>La rencontre avec l’équipe</strong><span>Avec vos futurs collègues et un cofondateur, pour aller plus loin, dans les deux sens.</span></li>
          <li><strong>Notre réponse</strong><span>Positive ou non, nous répondons à chaque personne que nous avons rencontrée.</span></li>
        </ol>
        <p>Tous nos entretiens se passent en ligne&nbsp;: vous n’avez pas à vous déplacer.</p>
      </details>
      <details class="faq__q">
        <summary>Votre sécurité est importante pour nous</summary>
        <p>Wintg ne vous demandera <strong>jamais d’argent</strong> pour postuler, pour un entretien ou pour une formation, ni vos mots de passe ou vos codes Mobile Money. Nos postes sont publiés uniquement sur wintg.group/carrieres, et nous ne vous écrivons que depuis une adresse en @wintg.group ou depuis notre WhatsApp, le <?= WINTG_WHATSAPP_NUMERO ?>. Un message douteux&nbsp;? <a href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank">Signalez-le-nous</a>.</p>
      </details>
      <details class="faq__q">
        <summary>Politique de confidentialité</summary>
        <p>Les informations et les documents de votre candidature servent uniquement à votre recrutement. Seules les personnes qui recrutent y ont accès&nbsp;; ils ne sont jamais vendus ni partagés. Nous les gardons douze mois au plus, puis nous les supprimons, et vous pouvez demander leur suppression à tout moment. Tous les détails sont dans notre <a href="/confidentialite">politique de confidentialité</a>.</p>
      </details>
      <details class="faq__q">
        <summary>Aménagements pour les candidats et les entretiens</summary>
        <p>Un handicap, une connexion internet fragile, un horaire difficile, une préférence de langue&nbsp;? Dites-le-nous dans le formulaire de candidature ou sur WhatsApp&nbsp;: nous adaptons les entretiens pour que chacun puisse montrer le meilleur de lui-même.</p>
      </details>
    </div>
  </section>

  <!-- 5. Les postes ouverts -->
  <section class="section postes" id="postes" aria-labelledby="titre-postes" data-postes>
    <div class="postes__entete apparait">
      <div>
        <p class="etiquette">Postes ouverts</p>
        <h2 id="titre-postes" class="titre-section">Rejoignez l’équipe.</h2>
      </div>
      <?php
        $lien = function (string $cle, string $valeur) use ($filtrePays, $filtreSolution): string {
            $q = array_filter(['pays' => $cle === 'pays' ? $valeur : $filtrePays, 'solution' => $cle === 'solution' ? $valeur : $filtreSolution]);
            return '/carrieres' . ($q ? '?' . http_build_query($q) : '') . '#postes';
        };
        $groupes = [['pays', 'Pays', 'Tous', $criteres['pays'], $filtrePays], ['solution', 'Solution', 'Toutes', $criteres['solutions'], $filtreSolution]];
      ?>
      <div class="tri">
        <?php foreach ($groupes as [$cle, $libelle, $tous, $choix, $actuel]): ?>
        <div class="tri__groupe" role="group" aria-label="<?= h($libelle) ?>">
          <span class="tri__libelle"><?= h($libelle) ?></span>
          <a class="tri__choix" href="<?= h($lien($cle, '')) ?>" data-filtre="<?= $cle ?>" data-valeur="" aria-pressed="<?= $actuel === '' ? 'true' : 'false' ?>"><?= h($tous) ?></a>
          <?php foreach ($choix as $c): ?>
          <a class="tri__choix" href="<?= h($lien($cle, $c['slug'])) ?>" data-filtre="<?= $cle ?>" data-valeur="<?= h($c['slug']) ?>" aria-pressed="<?= $actuel === $c['slug'] ? 'true' : 'false' ?>"><?= h($c['nom']) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if ($postes): ?>
    <ul class="postes__liste">
      <?php foreach ($postes as $p):
          $cache = ($filtrePays !== '' && $p['pays_slug'] !== null && $p['pays_slug'] !== $filtrePays)
              || ($filtreSolution !== '' && $p['solution_slug'] !== null && $p['solution_slug'] !== $filtreSolution); ?>
      <li data-pays="<?= h((string) $p['pays_slug']) ?>" data-solution="<?= h((string) $p['solution_slug']) ?>"<?= $cache ? ' hidden' : '' ?>>
        <a href="/carrieres/<?= (int) $p['id'] ?>-<?= h($p['slug']) ?>">
          <span class="postes__titre"><?= h($p['titre']) ?></span>
          <span class="postes__details">Détails <span class="fleche" aria-hidden="true">→</span></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <p class="postes__vide" data-postes-vide<?= array_filter($postes, fn ($p) => !(($filtrePays !== '' && $p['pays_slug'] !== null && $p['pays_slug'] !== $filtrePays) || ($filtreSolution !== '' && $p['solution_slug'] !== null && $p['solution_slug'] !== $filtreSolution))) ? ' hidden' : '' ?>>Aucun poste ne correspond à ce tri pour le moment. Essayez un autre pays ou une autre solution.</p>
    <?php else: ?>
    <p class="postes__vide">Aucun poste n’est ouvert pour le moment. Laissez votre numéro WhatsApp en bas de la page&nbsp;: vous saurez dès qu’un poste s’ouvre.</p>
    <?php endif; ?>
  </section>
<?php page_fin();
