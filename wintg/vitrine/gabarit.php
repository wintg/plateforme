<?php
/*
 * Wintg - le gabarit commun des pages de wintg.group (hors racine web).
 *
 * Le site est fait de tuiles arrondies posées sur le Blanc Wintg : rien ne
 * touche le bord de l'écran. Par moments, on reprend l'idée de la bannière X :
 * un mot pris dans un cadre de sélection, et des curseurs qui portent des prénoms.
 *
 *   page_debut([...])        <head>, en-tête flottant, ouverture de <main>
 *   page_fin()               fermeture de <main>, pied de page
 *   bandeau_page(...)        la tuile orange en tête des pages intérieures
 *   defile_partenaires($l)   la rangée de logos qui défile (comme sur Tchin)
 *   mot_des_cofondateurs()   le message des deux cofondateurs, à onglets
 *   curseur(), cadre()       les deux motifs de la bannière X
 *   h(), v(), etincelle()    petits utilitaires
 */

declare(strict_types=1);

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/carrieres.php';

const WINTG_RACINE = __DIR__ . '/../public_html';
// Un seul numéro WhatsApp depuis le 13 oct. 2026 (l'assistance : réponses automatiques + équipe).
const WINTG_WHATSAPP = 'https://wa.me/22873384990';
const WINTG_WHATSAPP_NUMERO = '+228 73 38 49 90';
const WINTG_X = 'https://x.com/wintg_officiel';
const WINTG_LINKEDIN = 'https://www.linkedin.com/company/wintgofficiel';
const WINTG_GITHUB = 'https://github.com/wintg-grp';

/** Nos solutions, dans le pied de page : nom, adresse affichée, lien. */
const WINTG_SITES = [
    ['Event', 'event.wintg.group', 'https://event.wintg.group'],
    ['Tchin', 'tchin.tech', 'https://tchin.tech'],
    ['Letou', 'lètou.dev', 'https://xn--ltou-5oa.dev'],
    ['Wintg Chain', 'wintg.network', 'https://wintg.network'],
];

/** Les pages de l'entreprise, dans le pied de page. */
const WINTG_ENTREPRISE = [
    '/carrieres' => 'Carrières',
    '/investisseurs' => 'Investisseurs',
    '/actionnaires' => 'Actionnaires',
    '/partenaires' => 'Partenaires',
];

/** Les programmes de Wintg : [nom, page] ; sans page, le programme est affiché « Bientôt », sans lien. */
const WINTG_PROGRAMMES = [
    ['Étudiants', '/programmes/etudiants'],
    ['Startups', ''],
    ['Subventions', '/programmes/subventions'],
    ['Concours', ''],
];

/** Les pages du menu, dans l'ordre. */
const WINTG_MENU = [
    '/qui-sommes-nous' => 'Qui sommes-nous',
    '/valeurs' => 'Nos valeurs',
    '/equipe' => 'L’équipe',
    '/partenaires' => 'Partenaires',
    '/compte' => 'Compte',
];

function h($t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Numéro de version d'un fichier du site (sa date), pour vider les caches à chaque mise en ligne. */
function v(string $chemin): string
{
    $racine = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $f = ($racine !== '' ? rtrim($racine, '/\\') : WINTG_RACINE) . $chemin;
    return is_file($f) ? (string) filemtime($f) : '1';
}

/** L'étincelle de la marque (décorative). */
function etincelle(string $classe = ''): string
{
    return '<svg class="etincelle ' . $classe . '" viewBox="-106 -106 212 212" aria-hidden="true" focusable="false"><path d="M103.8 -3Q58.2 -11.1 34.6 -34.6Q11.1 -58.2 3 -103.8Q2 -106 0 -106Q-2 -106 -3 -103.8Q-11.1 -58.2 -34.6 -34.6Q-58.2 -11.1 -103.8 -3Q-106 -2 -106 0Q-106 2 -103.8 3Q-58.2 11.1 -34.6 34.6Q-11.1 58.2 -3 103.8Q-2 106 0 106Q2 106 3 103.8Q11.1 58.2 34.6 34.6Q58.2 11.1 103.8 3Q106 2 106 0Q106 -2 103.8 -3Z"/></svg>';
}

/**
 * Un curseur qui porte un prénom (décoratif), placé en % dans sa tuile.
 *   $x, $y    position du bout de la flèche, en % de la tuile
 *   $angle    orientation de la flèche (0 = pointe en haut à gauche)
 *   $ton      'taupe' (par défaut), 'cacao', 'blanc'
 *   $cote     'droite' : l'étiquette part à droite ; 'gauche' : à gauche
 */
function curseur(string $nom, float $x, float $y, int $angle = 0, string $ton = 'taupe', string $cote = 'droite', int $delai = 0): string
{
    return sprintf(
        '<span class="curseur curseur--%s curseur--%s" style="--x:%s%%;--y:%s%%;--a:%ddeg;--d:%dms" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M2.5 1.8 21 9.2l-7.6 2.6-3.3 7.8z"/></svg><span>%s</span></span>',
        h($ton), h($cote), $x, $y, $angle, $delai, h($nom)
    );
}

/**
 * Un mot (ou une phrase) pris dans un cadre de sélection, avec ses quatre poignées.
 * $prenom : un curseur posé sur la poignée en bas à droite, comme sur la bannière.
 */
function cadre(string $html, string $prenom = '', string $ton = 'cacao'): string
{
    $main = $prenom !== '' ? curseur($prenom, 100, 100, 0, $ton, 'droite', 400) : '';
    return '<span class="cadre">' . $html . '<i></i><i></i><i></i><i></i>' . $main . '</span>';
}

/** Les icônes des réseaux, en ligne (couleur du texte). */
function icone_reseau(string $nom): string
{
    $traces = [
        'x' => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
        'github' => 'M12 .3a12 12 0 0 0-3.8 23.4c.6.1.8-.3.8-.6v-2.2c-3.3.7-4-1.4-4-1.4-.6-1.4-1.4-1.8-1.4-1.8-1-.7.1-.7.1-.7 1.2.1 1.8 1.2 1.8 1.2 1 1.8 2.8 1.3 3.5 1 .1-.8.4-1.3.7-1.6-2.7-.3-5.5-1.3-5.5-6 0-1.2.5-2.3 1.3-3.1-.2-.4-.6-1.6 0-3.2 0 0 1-.3 3.4 1.2a11.5 11.5 0 0 1 6 0c2.3-1.5 3.3-1.2 3.3-1.2.6 1.6.2 2.8.1 3.2.8.8 1.3 1.9 1.3 3.2 0 4.6-2.8 5.6-5.5 5.9.5.4.9 1.1.9 2.2v3.3c0 .3.1.7.8.6A12 12 0 0 0 12 .3',
        'linkedin' => 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z',
        'whatsapp' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z',
        'courriel' => 'M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm1 2.2v9.8h16V7.2l-8 5.6zM5.6 7l6.4 4.5L18.4 7z',
        'lieu' => 'M12 2a7.5 7.5 0 0 1 7.5 7.5c0 5.4-7.5 12.5-7.5 12.5S4.5 14.9 4.5 9.5A7.5 7.5 0 0 1 12 2zm0 4.6a2.9 2.9 0 1 0 0 5.8 2.9 2.9 0 0 0 0-5.8z',
    ];
    return '<svg class="icone-reseau" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . ($traces[$nom] ?? '') . '"/></svg>';
}

/** Les logos partenaires (ceux de Tchin), ou une liste vide si la base ne répond pas. */
function partenaires(): array
{
    try {
        $l = wintg_partenaires();
    } catch (Throwable $e) {
        $l = [];
    }
    return is_array($l) ? $l : [];
}

/**
 * Le début de page.
 *   titre        le titre de l'onglet (sans « - Wintg » : ajouté ici, sauf à l'accueil)
 *   description  la description pour les moteurs et les partages
 *   chemin       l'adresse de la page (« / », « /a-propos »…)
 *   carte        true pour charger la carte animée de l'Afrique (accueil)
 *   indexer      false pour la page 404
 *   donnees      un tableau JSON-LD à joindre
 */
function page_debut(array $p): void
{
    $chemin = $p['chemin'] ?? '/';
    $titre = $chemin === '/' ? $p['titre'] : $p['titre'] . ' - Wintg';
    $description = $p['description'] ?? 'Wintg est une entreprise togolaise de technologie. Nous créons nos propres solutions, concrètes, utiles et inclusives, que chacun peut utiliser.';
    $url = 'https://wintg.group' . $chemin;
    $imports = [];
    if (!empty($p['carte'])) {
        $imports['/static/js/carte.js'] = '/static/js/carte.js?v=' . v('/static/js/carte.js');
    }
    if (!empty($p['sculpture'])) {
        $imports['three'] = '/static/vendor/three/three.module.min.js';
        $imports['/static/js/sculpture.js'] = '/static/js/sculpture.js?v=' . v('/static/js/sculpture.js');
    }
    foreach (['cadenas', 'balance'] as $module) {
        if (!empty($p[$module])) {
            $imports['three'] = '/static/vendor/three/three.module.min.js';
            $imports['/static/js/' . $module . '.js'] = '/static/js/' . $module . '.js?v=' . v('/static/js/' . $module . '.js');
        }
    }
    if (!empty($p['campus'])) {
        $imports['three'] = '/static/vendor/three/three.module.min.js';
        $imports['/static/js/campus.js'] = '/static/js/campus.js?v=' . v('/static/js/campus.js');
    }
    if (!empty($p['pousse'])) {
        $imports['three'] = '/static/vendor/three/three.module.min.js';
        $imports['/static/js/pousse.js'] = '/static/js/pousse.js?v=' . v('/static/js/pousse.js');
    }
    if (!empty($p['croissance'])) {
        $imports['three'] = '/static/vendor/three/three.module.min.js';
        $imports['/static/js/croissance.js'] = '/static/js/croissance.js?v=' . v('/static/js/croissance.js');
    }
    if (!empty($p['parts'])) {
        $imports['three'] = '/static/vendor/three/three.module.min.js';
        $imports['/static/js/parts.js'] = '/static/js/parts.js?v=' . v('/static/js/parts.js');
    }
    if (!empty($p['profil'])) {
        $imports['three'] = '/static/vendor/three/three.module.min.js';
        $imports['/static/js/profil.js'] = '/static/js/profil.js?v=' . v('/static/js/profil.js');
    }
    if (!empty($p['chaine'])) {
        $imports['three'] = '/static/vendor/three/three.module.min.js';
        $imports['/static/js/chaine.js'] = '/static/js/chaine.js?v=' . v('/static/js/chaine.js');
    }
    if (!empty($p['reseau'])) {
        $imports['/static/js/reseau.js'] = '/static/js/reseau.js?v=' . v('/static/js/reseau.js');
    }
    ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="facebook-domain-verification" content="125k9erbdf986mi27f5weqopvetfy9">
<title><?= h($titre) ?></title>
<meta name="description" content="<?= h($description) ?>">
<?php if (($p['indexer'] ?? true) === false): ?>
<meta name="robots" content="noindex">
<?php else: ?>
<link rel="canonical" href="<?= h($url) ?>">
<?php endif; ?>
<meta name="theme-color" content="#171310">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Wintg">
<meta property="og:locale" content="fr_FR">
<meta property="og:url" content="<?= h($url) ?>">
<meta property="og:title" content="<?= h($titre) ?>">
<meta property="og:description" content="<?= h($description) ?>">
<meta property="og:image" content="https://wintg.group/apercu/wintg_apercu_1200x630.jpg">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Wintg - L’évolution africaine entre nos mains.">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@wintg_officiel">
<meta name="twitter:title" content="<?= h($titre) ?>">
<meta name="twitter:description" content="<?= h($description) ?>">
<meta name="twitter:image" content="https://wintg.group/apercu/wintg_apercu_1200x600.jpg">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="preload" href="/static/fonts/Slabo27px-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/static/css/polices.css?v=<?= v('/static/css/polices.css') ?>">
<link rel="stylesheet" href="/static/css/site.css?v=<?= v('/static/css/site.css') ?>">
<?php if (!empty($p['donnees'])): ?>
<script type="application/ld+json"><?= json_encode($p['donnees'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<?php if ($imports): ?>
<script type="importmap"><?= json_encode(['imports' => $imports], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<script type="module" src="/static/js/site.js?v=<?= v('/static/js/site.js') ?>"></script>
</head>
<body>
<a class="evitement" href="#contenu">Aller au contenu</a>

<header class="entete" data-entete>
  <div class="entete__barre">
    <a class="entete__logo" href="/" aria-label="Wintg - L’évolution africaine entre nos mains. Retour à l’accueil"<?= $chemin === '/' ? ' aria-current="page"' : '' ?>>
      <img src="/static/img/wintg_logo_blanc_serre.svg" alt="" width="148" height="60">
    </a>
    <nav class="entete__nav" id="navigation" aria-label="Navigation principale">
      <ul class="entete__liens">
        <?php foreach (WINTG_MENU as $lien => $nom): ?>
        <li><a href="<?= $lien ?>"<?= $chemin === $lien ? ' aria-current="page"' : '' ?>><?= h($nom) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <a class="bouton bouton--principal entete__contact-panneau" href="/contact">Nous écrire</a>
      <div class="entete__coordonnees">
        <a href="mailto:contact@wintg.group">contact@wintg.group</a>
        <a href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank">WhatsApp · <?= WINTG_WHATSAPP_NUMERO ?></a>
        <span>Lomé, Togo</span>
      </div>
    </nav>
    <div class="entete__actions">
      <a class="entete__reseau" href="<?= WINTG_X ?>" rel="noopener" target="_blank" aria-label="Wintg sur X"><?= icone_reseau('x') ?></a>
      <a class="entete__reseau" href="<?= WINTG_LINKEDIN ?>" rel="noopener" target="_blank" aria-label="Wintg sur LinkedIn"><?= icone_reseau('linkedin') ?></a>
      <a class="entete__reseau" href="<?= WINTG_GITHUB ?>" rel="noopener" target="_blank" aria-label="Wintg sur GitHub"><?= icone_reseau('github') ?></a>
      <a class="entete__ecrire" href="/contact"<?= $chemin === '/contact' ? ' aria-current="page"' : '' ?>>Nous écrire <span class="fleche" aria-hidden="true">→</span></a>
    </div>
    <button class="entete__menu" type="button" aria-expanded="false" aria-controls="navigation" aria-label="Ouvrir le menu">
      <span class="entete__menu-traits" aria-hidden="true"><span></span><span></span></span>
    </button>
  </div>
</header>

<main id="contenu">
<?php
}

/** La fin de page : le pied de page, lui aussi en tuile. */
function page_fin(): void
{
    ?>
</main>

<footer class="pied" id="pied">
  <div class="pied__haut">
    <div class="pied__marque">
      <a href="/" aria-label="Wintg - retour à l’accueil"><img class="pied__logo" src="/static/img/wintg_logo_blanc_serre.svg" alt="Wintg - L’évolution africaine entre nos mains." width="210" height="85" loading="lazy"></a>
      <p>Entreprise togolaise de technologie, Wintg conçoit depuis Lomé des solutions simples, fiables et accessibles, pour que chacun puisse avancer, entreprendre et réussir.</p>
    </div>
    <?php $lettre = $_GET['lettre'] ?? ''; ?>
    <form class="pied__lettre" action="/abonnement" method="post" data-lettre novalidate>
      <h2>Nos nouvelles, sur WhatsApp.</h2>
      <p>Laissez votre numéro&nbsp;: nous vous écrivons quand Wintg lance quelque chose de nouveau. Pas d’e-mail, pas de publicité. <a class="pied__desabonner" href="/confidentialite?demande=desabonnement#vos-droits">Se désabonner</a></p>
      <div class="pied__lettre-champ">
        <label class="pied__indicatif"><span aria-hidden="true">+</span><input name="indicatif" type="text" inputmode="numeric" maxlength="4" autocomplete="tel-country-code" placeholder="228" aria-label="Indicatif du pays"></label>
        <input class="pied__numero" type="tel" name="numero" inputmode="tel" autocomplete="tel-national" placeholder="Votre numéro WhatsApp" maxlength="20" aria-label="Numéro WhatsApp" required>
        <button type="submit"><span>S’abonner</span><span class="fleche" aria-hidden="true">→</span></button>
      </div>
      <input type="text" name="site_web" class="piege" tabindex="-1" autocomplete="off" aria-hidden="true">
      <input type="hidden" name="jeton" value="<?= h(wintg_jeton('lettre')) ?>">
      <p class="pied__lettre-retour<?= $lettre === 'ok' ? ' est-ok' : '' ?>" data-lettre-retour aria-live="polite"><?= $lettre === 'ok' ? 'C’est noté : nos nouvelles vous arriveront sur WhatsApp.' : ($lettre === 'erreur' ? 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro.' : '') ?></p>
    </form>
  </div>
  <div class="pied__liens">
    <nav class="pied__colonne" aria-label="Nos solutions">
      <h2>Nos solutions</h2>
      <ul class="pied__sites">
        <?php foreach (WINTG_SITES as [$nom, $adresse, $lien]): ?>
        <li><a href="<?= h($lien) ?>" rel="noopener" target="_blank"><?= h($nom) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <nav class="pied__colonne" aria-label="L’entreprise">
      <h2>L’entreprise</h2>
      <ul class="pied__sites">
        <?php foreach (WINTG_ENTREPRISE as $lien => $nom): ?>
        <li><a href="<?= h($lien) ?>"><?= h($nom) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <nav class="pied__colonne" aria-label="Programmes">
      <h2>Programmes</h2>
      <ul class="pied__sites">
        <?php foreach (WINTG_PROGRAMMES as [$nom, $lien]): ?>
        <?php if ($lien !== ''): ?>
        <li><a href="<?= h($lien) ?>"><?= h($nom) ?></a></li>
        <?php else: ?>
        <li><span class="pied__bientot"><?= h($nom) ?> <em>Bientôt</em></span></li>
        <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
  <div class="pied__bas">
    <p>© 2026 Wintg. Tous droits réservés.</p>
    <p><a href="/mentions-legales">Mentions légales</a> · <a href="/confidentialite">Confidentialité</a></p>
    <p>Lomé, Togo</p>
  </div>
</footer>
</body>
</html>
<?php
}

/** Le panneau orange en tête d'une page intérieure. $titre peut contenir du HTML sûr. */
function bandeau_page(string $etiquette, string $titre, string $chapeau, string $decor = '', string $visuel = '', array $parent = []): void
{
    ?>
  <section class="panneau panneau--nuit panneau--motif bandeau<?= $visuel === 'chaine' ? ' bandeau--chaine' : ($visuel === 'chaine-autour' ? ' bandeau--chaine bandeau--chaine-autour' : '') ?>" aria-labelledby="titre-page">
    <div class="bandeau__texte">
      <nav class="ariane" aria-label="Fil d’Ariane"><a href="/">Accueil</a><span aria-hidden="true">/</span><?php if ($parent): ?><a href="<?= h($parent[0]) ?>"><?= h($parent[1]) ?></a><span aria-hidden="true">/</span><?php endif; ?><span aria-current="page"><?= h($etiquette) ?></span></nav>
      <h1 id="titre-page"><?= $titre ?></h1>
      <p class="bandeau__chapeau"><?= h($chapeau) ?></p>
    </div>
    <?php if ($visuel === 'sculpture'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="sculpture-bandeau" data-sculpture></canvas></div>
    <?php elseif ($visuel === 'cadenas' || $visuel === 'balance'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="sculpture-bandeau" data-<?= $visuel ?>></canvas></div>
    <?php elseif ($visuel === 'campus'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="sculpture-bandeau" data-campus></canvas></div>
    <?php elseif ($visuel === 'pousse'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="sculpture-bandeau" data-pousse></canvas></div>
    <?php elseif ($visuel === 'croissance'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="sculpture-bandeau" data-croissance></canvas></div>
    <?php elseif ($visuel === 'parts'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="sculpture-bandeau" data-parts></canvas></div>
    <?php elseif ($visuel === 'profil'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="sculpture-bandeau" data-profil></canvas></div>
    <?php elseif ($visuel === 'chaine' || $visuel === 'chaine-autour'): ?>
    <div class="bandeau__chaine" aria-hidden="true"><canvas data-chaine data-trace="<?= $visuel === 'chaine' ? 'sous' : 'autour' ?>"></canvas></div>
    <?php elseif ($visuel === 'reseau'): ?>
    <div class="bandeau__visuel" aria-hidden="true"><canvas class="reseau" data-reseau></canvas></div>
    <?php else: ?>
    <?= etincelle('bandeau__etincelle') ?>
    <?php endif; ?>
  </section>
<?php
}

/** La rangée de logos qui traverse la tuile, sans titre, comme sur Tchin. */
function defile_partenaires(array $logos): void
{
    if (!$logos) {
        return;
    }
    // Assez de logos par moitié pour dépasser largement l'écran, puis deux moitiés
    // identiques : la seconde prend le relais de la première, la boucle ne se voit pas.
    $passes = (int) max(1, ceil(12 / count($logos)));
    ?>
  <section class="defile" aria-label="Ils nous font confiance">
    <div class="defile__piste">
      <?php foreach ([1, 2] as $moitie): ?>
      <?php for ($i = 0; $i < $passes; $i++): ?>
      <?php foreach ($logos as $logo):
          $premier = $moitie === 1 && $i === 0; ?>
      <img src="<?= h($logo['src']) ?>" alt="<?= $premier ? h(($logo['nom'] ?? '') !== '' ? $logo['nom'] : 'Partenaire de Wintg') : '' ?>"<?= $premier ? '' : ' aria-hidden="true"' ?> width="<?= (int) ($logo['largeur'] ?? 200) ?>" height="<?= (int) ($logo['hauteur'] ?? 80) ?>" decoding="async">
      <?php endforeach; ?>
      <?php endfor; ?>
      <?php endforeach; ?>
    </div>
  </section>
<?php
}

/** Le mot des cofondateurs : deux messages signés, en cartes qui s'empilent au défilement. */
function mot_des_cofondateurs(string $titre = 'Ils s’adressent à vous.'): void
{
    $mots = [
        [
            'KEZIE AGBA Awaki', 'CEO et cofondateur',
            'Nous avons créé Wintg avec une conviction simple&nbsp;: les solutions dont l’Afrique a besoin peuvent naître ici, à Lomé, pensées pour celles et ceux qui les utilisent chaque jour. Notre responsabilité est de bâtir une entreprise solide, qui tient ce qu’elle annonce et mérite votre confiance. Chaque solution qui porte notre nom doit être utile, accessible et durable. C’est ainsi que nous voulons contribuer, à notre échelle, à l’évolution du continent.',
        ],
        [
            'TCHONA Ayéssan Samuel', 'CTO et cofondateur',
            'La technologie n’a de valeur que si elle simplifie la vie. Chez Wintg, nous concevons et construisons nous-mêmes chacune de nos solutions, avec la même exigence&nbsp;: qu’elle soit fiable, sûre et simple à prendre en main, y compris sur un téléphone modeste. Nous voulons que la technologie faite en Afrique soit synonyme de qualité. C’est le défi que nous relevons chaque jour, avec toute l’équipe.',
        ],
    ];
    ?>
  <section class="section mots-pile" aria-labelledby="titre-mots">
    <div class="mots-pile__gauche">
      <p class="etiquette">Le mot des cofondateurs</p>
      <h2 id="titre-mots" class="titre-section"><?= $titre ?></h2>
      <p class="mots-pile__texte">Pourquoi Wintg existe, et ce que nous voulons construire avec vous.</p>
    </div>
    <div class="mots-pile__cartes">
      <?php foreach ($mots as $i => [$nom, $role, $texte]): ?>
      <figure class="mot-carte<?= $i === 1 ? ' mot-carte--nuit' : '' ?>" style="--n: <?= $i ?>">
        <span class="mot-carte__guillemet" aria-hidden="true">«</span>
        <blockquote><p><?= $texte ?></p></blockquote>
        <figcaption><strong><?= h($nom) ?></strong><span><?= h($role) ?></span></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </section>
<?php
}

/** L'annonce d'une ouverture : une bande fine (l'année dans une pastille orange, une phrase, un lien). */
function annonce_ouverture(string $annee, string $texte, string $lien = '', string $libelle = ''): void
{
    ?>
  <section class="annonce-ouverture apparait" aria-label="Ouverture en <?= h($annee) ?>">
    <span class="annonce-ouverture__annee" data-compter="<?= (int) $annee ?>" data-depuis="2026"><?= h($annee) ?></span>
    <p><?= $texte ?></p>
    <?php if ($lien !== ''): ?><a class="lien-fleche" href="<?= h($lien) ?>"><?= h($libelle) ?> <span aria-hidden="true">→</span></a><?php endif; ?>
  </section>
<?php
}

/** Le formulaire d'un programme avant son ouverture : la date, et ce qu'on demandera (pour se préparer). */
function formulaire_ferme(string $date, array $demandes): void
{
    ?>
      <section class="f-ferme">
        <span class="f-message__icone f-ferme__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg></span>
        <h2>Le formulaire ouvrira le <?= h($date) ?>.</h2>
        <p>Pour vous préparer, voici ce que nous vous demanderons&nbsp;:</p>
        <ul class="f-ferme__liste">
          <?php foreach ($demandes as $d): ?>
          <li><?= h($d) ?></li>
          <?php endforeach; ?>
        </ul>
        <p class="actions"><a class="bouton bouton--principal" href="#pied">Être prévenu de l’ouverture <span class="fleche" aria-hidden="true">↓</span></a></p>
      </section>
<?php
}
