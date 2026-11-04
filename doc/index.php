<?php
/* doc.wintg.group : choisit la page, la rend dans le gabarit de wintg.group (en-tête, bandeau sombre, sommaire, pied). */
require __DIR__.'/lib.php';
// Chaque page est un vrai dossier (/tchin/kits/) : les liens internes finissent par « / ».
ob_start(fn ($h) => preg_replace('#href="/((?:tchin|letou)(?:/[a-z-]+)?)(\#[^"]*)?"#', 'href="/$1/$2"', $h));

$chemin = trim((string) ($_GET['p'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
$chemin = preg_replace('#[^a-z0-9/-]#', '', strtolower($chemin));
if ($chemin === '' || $chemin === 'index.php') {
    $chemin = 'accueil';
}
if ($chemin === 'wintg') {
    header('Location: /', true, 301);
    exit;
}
// L'ancien calendrier (retiré le 3 nov. 2026) : les méthodes retirées sont dans la référence.
if ($chemin === 'tchin/calendrier') {
    header('Location: /tchin/reference/#retirees', true, 301);
    exit;
}
$produit = explode('/', $chemin)[0];
$fichier = __DIR__.'/pages/'.$chemin.'.php';
if ($chemin === 'letou') {
    $fichier = __DIR__.'/pages/bientot.php';
} elseif ($chemin === 'tchin') {
    $fichier = __DIR__.'/pages/tchin/index.php';
}
if (! is_file($fichier)) {
    http_response_code(404);
    $fichier = __DIR__.'/pages/404.php';
}

$page = ['titre' => 'Documentation', 'description' => 'La documentation des API de Wintg : Tchin, puis Letou.'];
ob_start();
include $fichier;
$contenu = ob_get_clean();

// La tête de la page (étiquette, titre, chapeau) part dans le bandeau sombre.
$tete = ['etiquette' => '', 'titre' => '', 'chapeau' => ''];
foreach (['etiquette' => '#<span class="etiquette">(.*?)</span>\s*#s', 'titre' => '#<h1>(.*?)</h1>\s*#s', 'chapeau' => '#<p class="chapeau">(.*?)</p>\s*#s'] as $cle => $motif) {
    if (preg_match($motif, $contenu, $m)) {
        $tete[$cle] = $m[1];
        $contenu = preg_replace($motif, '', $contenu, 1);
    }
}

$toc = sommaire($contenu);
$avecMenu = $produit === 'tchin';
$slug = $chemin;

// Les pages, dans l'ordre du menu (numérotées), et les pages précédente et suivante.
$ordre = [];
foreach (MENU_TCHIN as $groupe) {
    foreach ($groupe as $s => $t) {
        $ordre[] = [$s, $t];
    }
}
$pos = array_search($slug, array_column($ordre, 0), true);
$avant = $avecMenu && $pos !== false && $pos > 0 ? $ordre[$pos - 1] : null;
$apres = $avecMenu && $pos !== false && $pos < count($ordre) - 1 ? $ordre[$pos + 1] : null;
$titreCourt = $pos !== false ? $ordre[$pos][1] : strip_tags($tete['titre']);
$etincelle = '<svg class="etincelle bandeau__etincelle" viewBox="-106 -106 212 212" aria-hidden="true" focusable="false"><path d="M103.8 -3Q58.2 -11.1 34.6 -34.6Q11.1 -58.2 3 -103.8Q2 -106 0 -106Q-2 -106 -3 -103.8Q-11.1 -58.2 -34.6 -34.6Q-58.2 -11.1 -103.8 -3Q-106 -2 -106 0Q-106 2 -103.8 3Q-58.2 11.1 -34.6 34.6Q-11.1 58.2 -3 103.8Q-2 106 0 106Q2 106 3 103.8Q11.1 58.2 34.6 34.6Q58.2 11.1 103.8 3Q106 2 106 0Q106 -2 103.8 -3Z"/></svg>';
$reseaux = [
    ['https://x.com/wintg_officiel', 'Wintg sur X', 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z'],
    ['https://www.linkedin.com/company/wintgofficiel', 'Wintg sur LinkedIn', 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z'],
    ['https://github.com/wintg-grp', 'Wintg sur GitHub', 'M12 .3a12 12 0 0 0-3.8 23.4c.6.1.8-.3.8-.6v-2.2c-3.3.7-4-1.4-4-1.4-.6-1.4-1.4-1.8-1.4-1.8-1-.7.1-.7.1-.7 1.2.1 1.8 1.2 1.8 1.2 1 1.8 2.8 1.3 3.5 1 .1-.8.4-1.3.7-1.6-2.7-.3-5.5-1.3-5.5-6 0-1.2.5-2.3 1.3-3.1-.2-.4-.6-1.6 0-3.2 0 0 1-.3 3.4 1.2a11.5 11.5 0 0 1 6 0c2.3-1.5 3.3-1.2 3.3-1.2.6 1.6.2 2.8.1 3.2.8.8 1.3 1.9 1.3 3.2 0 4.6-2.8 5.6-5.5 5.9.5.4.9 1.1.9 2.2v3.3c0 .3.1.7.8.6A12 12 0 0 0 12 .3'],
];
$liensEntete = [
    ['tchin', 'Tchin'],
    ['tchin/demarrer', 'Démarrer'],
    ['tchin/reference', 'Référence'],
    ['tchin/kits', 'Kits'],
    ['letou', 'Letou'],
];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($page['titre']) ?> - Documentation <?= $avecMenu ? 'Tchin' : 'Wintg' ?></title>
<meta name="description" content="<?= e($page['description']) ?>">
<meta name="theme-color" content="#171310">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Documentation Wintg">
<meta property="og:title" content="<?= e($page['titre']) ?> - Documentation <?= $avecMenu ? 'Tchin' : 'Wintg' ?>">
<meta property="og:description" content="<?= e($page['description']) ?>">
<meta property="og:url" content="https://doc.wintg.group<?= e(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) ?>">
<meta property="og:locale" content="fr_FR">
<meta property="og:image" content="https://wintg.group/apercu/wintg_apercu_1200x630.jpg">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Wintg - L’évolution africaine entre nos mains.">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@wintg_officiel">
<meta name="twitter:title" content="<?= e($page['titre']) ?> - Documentation <?= $avecMenu ? 'Tchin' : 'Wintg' ?>">
<meta name="twitter:description" content="<?= e($page['description']) ?>">
<meta name="twitter:image" content="https://wintg.group/apercu/wintg_apercu_1200x600.jpg">
<link rel="canonical" href="https://doc.wintg.group<?= e(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) ?>">
<link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
<link rel="icon" href="/favicon.ico?v=2" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
<link rel="preload" href="/static/fonts/Slabo27px-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/static/css/polices.css?v=1">
<link rel="stylesheet" href="/static/css/site.css?v=1">
<link rel="stylesheet" href="/assets/doc.css?v=12">
</head>
<body>
<a class="evitement" href="#contenu">Aller au contenu</a>

<header class="entete doc-entete" data-entete>
  <div class="entete__barre">
    <nav class="doc-marques" aria-label="Produits">
      <a class="doc-marque doc-marque--wintg" href="/" aria-label="Documentation Wintg - accueil"><img src="/static/img/wintg_logo_blanc_serre.svg" alt="Wintg" width="148" height="60"></a>
      <a class="doc-marque<?= $produit === 'tchin' ? ' actif' : '' ?>" href="/tchin" aria-label="Documentation Tchin"<?= $produit === 'tchin' ? ' aria-current="true"' : '' ?>><img src="/assets/logos/tchin_logo_blanc.svg" alt="Tchin"></a>
      <a class="doc-marque doc-marque--letou<?= $produit === 'letou' ? ' actif' : '' ?>" href="/letou" aria-label="Letou, bientôt"><img src="/assets/logos/letou_logo_sombre.svg" alt="Letou"><em>Bientôt</em></a>
    </nav>
    <a class="doc-playground" href="https://demo.tchin.tech/" target="_blank" rel="noopener">Playground <span class="fleche" aria-hidden="true">→</span></a>
    <div class="entete__actions">
      <?php foreach ($reseaux as [$url, $nom, $d]): ?>
        <a class="entete__reseau" href="<?= e($url) ?>" rel="noopener" target="_blank" aria-label="<?= e($nom) ?>"><svg class="icone-reseau" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="<?= $d ?>"/></svg></a>
      <?php endforeach; ?>
      <a class="entete__ecrire" href="https://tchin.tech/api" target="_blank" rel="noopener">Mes clés API <span class="fleche" aria-hidden="true">→</span></a>
    </div>
  </div>
</header>

<main id="contenu">
  <section class="panneau panneau--nuit panneau--motif bandeau doc-bandeau" aria-labelledby="titre-page">
    <div class="bandeau__texte">
      <nav class="ariane" aria-label="Fil d’Ariane">
        <a href="/">Documentation</a>
        <?php if ($avecMenu): ?><span aria-hidden="true">/</span><?php if ($slug === 'tchin'): ?><span aria-current="page">Tchin</span><?php else: ?><a href="/tchin">Tchin</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($titreCourt) ?></span><?php endif; ?><?php endif; ?>
      </nav>
      <?php if ($avecMenu && $slug === 'tchin'): ?><img class="doc-bandeau__logo" src="/assets/logos/tchin_logo_blanc.svg" alt="Tchin"><?php endif; ?>
      <h1 id="titre-page"><?= $tete['titre'] ?: e($page['titre']) ?></h1>
      <?php if ($tete['chapeau']): ?><p class="bandeau__chapeau"><?= $tete['chapeau'] ?></p><?php endif; ?>
      <?php if (! empty($page['actions'])): ?>
        <p class="actions doc-bandeau__actions">
          <?php foreach ($page['actions'] as $i => [$lien, $texte]): ?>
            <a class="bouton <?= $i === 0 ? 'bouton--principal' : 'bouton--contour-clair' ?>" href="<?= e($lien) ?>"><?= e($texte) ?><?php if ($i === 0): ?> <span class="fleche" aria-hidden="true">→</span><?php endif; ?></a>
          <?php endforeach; ?>
        </p>
      <?php endif; ?>
    </div>
    <?= $etincelle ?>
  </section>

  <?php if ($avecMenu): ?>
  <section class="section legal-page doc-page">
    <details class="legal-page__sommaire doc-menu" data-doc-menu>
      <summary><span class="etiquette">Sommaire</span><b><?= e($titreCourt) ?></b><i aria-hidden="true">+</i></summary>
      <?php $n = 0; foreach (MENU_TCHIN as $groupe => $liens): ?>
        <p class="doc-menu__groupe"><?= e($groupe) ?></p>
        <ol>
          <?php foreach ($liens as $s => $t): $n++; ?>
            <li><a href="/<?= e($s) ?>"<?= $s === $slug ? ' aria-current="page"' : '' ?>><span><?= sprintf('%02d', $n) ?></span><?= e($t) ?></a>
              <?php if ($s === $slug && $toc): ?>
                <ul class="doc-menu__ancres"><?php foreach ($toc as [$id, $t2]): ?><li><a href="#<?= e($id) ?>"><?= e($t2) ?></a></li><?php endforeach; ?></ul>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endforeach; ?>
      <a class="bouton bouton--principal doc-menu__cles" href="https://demo.tchin.tech/" target="_blank" rel="noopener">Essayer dans le playground <span class="fleche" aria-hidden="true">→</span></a>
      <a class="bouton bouton--cacao doc-menu__cles doc-menu__cles--suite" href="https://tchin.tech/api" target="_blank" rel="noopener">Mes clés API sur Tchin <span class="fleche" aria-hidden="true">→</span></a>
    </details>

    <article class="doc">
      <?= $contenu ?>
      <?php if ($avant || $apres): ?>
        <nav class="doc-suite" aria-label="Pages voisines">
          <?php if ($avant): ?><a href="/<?= e($avant[0]) ?>"><span>← Précédent</span><?= e($avant[1]) ?></a><?php else: ?><i></i><?php endif; ?>
          <?php if ($apres): ?><a class="droite" href="/<?= e($apres[0]) ?>"><span>Suivant →</span><?= e($apres[1]) ?></a><?php endif; ?>
        </nav>
      <?php endif; ?>
    </article>
  </section>
  <?php else: ?>
  <section class="section doc-seule">
    <div class="doc"><?= $contenu ?></div>
  </section>
  <?php endif; ?>
</main>

<?php if ($avecMenu): ?>
<button type="button" class="doc-flottant" data-feuille-ouvrir aria-haspopup="dialog">
  <span class="doc-flottant__icone" aria-hidden="true"><i></i><i></i><i></i></span>
  <span class="doc-flottant__texte"><small><?= $pos !== false ? sprintf('%02d / %02d', $pos + 1, count($ordre)) : 'Tchin' ?></small><?= e($titreCourt) ?></span>
</button>
<div class="doc-feuille" data-feuille hidden>
  <div class="doc-feuille__voile" data-feuille-fermer></div>
  <div class="doc-feuille__boite" role="dialog" aria-modal="true" aria-labelledby="feuille-titre">
    <div class="doc-feuille__tete">
      <span class="doc-feuille__image"><img src="/assets/logos/tchin_symbole_orange.svg" alt=""></span>
      <span><strong id="feuille-titre">Documentation Tchin</strong><small><?= e($titreCourt) ?></small></span>
    </div>
    <ol class="doc-feuille__liste">
      <?php $n = 0; foreach (MENU_TCHIN as $groupe => $liens): foreach ($liens as $s2 => $t): $n++; ?>
        <li><a href="/<?= e($s2) ?>"<?= $s2 === $slug ? ' aria-current="page"' : '' ?>><span><?= sprintf('%02d', $n) ?></span><?= e($t) ?></a></li>
      <?php endforeach; endforeach; ?>
    </ol>
    <a class="doc-feuille__playground" href="https://demo.tchin.tech/" target="_blank" rel="noopener">Essayer dans le playground →</a>
    <button type="button" class="doc-feuille__fermer" data-feuille-fermer>Fermer</button>
  </div>
</div>
<?php endif; ?>
<script src="/assets/doc.js?v=5"></script>
</body>
</html>
