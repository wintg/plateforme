<?php
/*
 * doc.wintg.group (19 oct. 2026) : la documentation des produits Wintg. Un gabarit PHP, sans base ni framework :
 * index.php choisit la page (pages/…), lib.php donne le gabarit et les petits outils des pages (code en onglets,
 * captures, notes, tableaux). Aujourd'hui : Tchin. Letou arrive.
 */

const PRODUITS = [
    'tchin' => ['nom' => 'Tchin', 'logo' => '/assets/logos/tchin_logo_blanc.svg', 'pret' => true, 'lien' => '/tchin'],
    'letou' => ['nom' => 'Letou', 'logo' => '/assets/logos/letou-logo.png', 'pret' => false, 'lien' => '/letou'],
];

const MENU_TCHIN = [
    'Commencer' => [
        'tchin' => 'Présentation',
        'tchin/demarrer' => 'Démarrer en 5 minutes',
        'tchin/authentification' => 'Clés, modes et erreurs',
        'tchin/production' => 'Passer en production',
    ],
    'Encaisser' => [
        'tchin/paiements' => 'Paiements',
        'tchin/moyens' => 'Moyens de paiement',
        'tchin/abonnements' => 'Abonnements',
        'tchin/ia' => 'Tchin dans votre IA',
        'tchin/caisse' => 'Paiement en caisse',
    ],
    'Verser' => [
        'tchin/recevoir' => 'Recevoir (feuille)',
        'tchin/versements-directs' => 'Versements directs',
    ],
    'Identité' => [
        'tchin/kyc' => 'Vérification d’identité',
    ],
    'Suivre' => [
        'tchin/webhooks' => 'Webhooks et signature',
    ],
    'Intégrations' => [
        'tchin/woocommerce' => 'WordPress et WooCommerce',
        'tchin/shopify' => 'Shopify',
    ],
    'Outils' => [
        'tchin/kits' => 'Kits à télécharger',
        'tchin/outils-ia' => 'Outils pour développeurs et IA',
        'tchin/reference' => 'Référence de l’API',
        'tchin/faq' => 'Questions fréquentes',
    ],
];

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Les langages des exemples, dans cet ordre. */
const LANGAGES = ['curl' => 'cURL', 'php' => 'PHP', 'node' => 'Node.js', 'python' => 'Python', 'java' => 'Java', 'go' => 'Go', 'js' => 'JavaScript', 'html' => 'HTML', 'kotlin' => 'Kotlin', 'swift' => 'Swift', 'dart' => 'Dart', 'json' => 'JSON', 'texte' => 'Texte'];

/** Un bloc de code en onglets : ['php' => '…', 'node' => '…']. Le langage choisi est retenu sur tout le site. */
function code(array $onglets, ?string $titre = null): string
{
    $id = 'c'.substr(md5(serialize($onglets)), 0, 8);
    $boutons = '';
    $blocs = '';
    $premier = true;
    foreach ($onglets as $lang => $src) {
        $nom = LANGAGES[$lang] ?? $lang;
        $boutons .= '<button type="button" class="code-onglet'.($premier ? ' actif' : '').'" data-lang="'.e($lang).'">'.e($nom).'</button>';
        $blocs .= '<pre class="code-bloc'.($premier ? ' actif' : '').'" data-lang="'.e($lang).'"><code>'.e(trim($src, "\n")).'</code></pre>';
        $premier = false;
    }

    return '<div class="code" id="'.$id.'"><div class="code-tete">'.($titre ? '<span class="code-titre">'.e($titre).'</span>' : '')
        .'<div class="code-onglets">'.$boutons.'</div><button type="button" class="code-copier" aria-label="Copier">Copier</button></div>'.$blocs.'</div>';
}

/** Une capture : format « tel » (téléphone) ou « pc » (ordinateur). */
function capture(string $fichier, string $legende, string $format = 'tel'): string
{
    return '<figure class="capture capture-'.$format.'"><img src="/assets/captures/'.e($fichier).'" alt="'.e($legende).'" loading="lazy"><figcaption>'.e($legende).'</figcaption></figure>';
}

/** Deux captures côte à côte (téléphone et ordinateur). */
function captures(array $liste): string
{
    $html = '';
    foreach ($liste as [$f, $l, $fmt]) {
        $html .= capture($f, $l, $fmt);
    }

    return '<div class="captures">'.$html.'</div>';
}

/** Un parcours en captures de téléphone, numérotées, qui défilent de côté : [[fichier, titre, texte], …]. */
function pas(array $liste): string
{
    $h = '';
    foreach ($liste as $i => [$f, $titre, $texte]) {
        $h .= '<figure class="capture capture-tel"><img src="/assets/captures/'.e($f).'" alt="'.e($titre).'" loading="lazy">'
            .'<figcaption><b>'.sprintf('%02d', $i + 1).'</b>'.e($titre).' : '.e($texte).'</figcaption></figure>';
    }

    return '<div class="captures captures--pas">'.$h.'</div>';
}

function note(string $html, string $type = 'info'): string
{
    $titres = ['info' => 'À savoir', 'attention' => 'Attention', 'astuce' => 'Astuce'];

    return '<div class="note note-'.$type.'"><strong>'.$titres[$type].'</strong><div>'.$html.'</div></div>';
}

function point(string $methode, string $chemin, string $desc = ''): string
{
    return '<div class="point"><span class="methode m-'.strtolower($methode).'">'.e($methode).'</span><code>'.e($chemin).'</code>'
        .($desc ? '<span class="point-desc">'.e($desc).'</span>' : '').'</div>';
}

/** Un tableau : $entetes = ['Champ', 'Type', 'Description'], $lignes = [[…], …] (HTML permis dans les cellules). */
function tableau(array $entetes, array $lignes): string
{
    $h = '<div class="tableau"><table><thead><tr>';
    foreach ($entetes as $t) {
        $h .= '<th>'.e($t).'</th>';
    }
    $h .= '</tr></thead><tbody>';
    foreach ($lignes as $l) {
        $h .= '<tr>';
        foreach ($l as $i => $c) {
            $h .= '<td>'.($i === 0 ? '<code>'.e($c).'</code>' : $c).'</td>';
        }
        $h .= '</tr>';
    }

    return $h.'</tbody></table></div>';
}

/** Des cartes de liens. */
function cartes(array $liste): string
{
    $h = '<div class="doc-cartes">';
    foreach ($liste as [$lien, $titre, $texte]) {
        $h .= '<a class="doc-carte" href="'.e($lien).'"><strong>'.e($titre).'</strong><span>'.e($texte).'</span></a>';
    }

    return $h.'</div>';
}

/** Les ancres de la page (h2 avec id) pour « Sur cette page ». */
function sommaire(string $html): array
{
    preg_match_all('/<h2 id="([^"]+)">(.*?)<\/h2>/', $html, $m, PREG_SET_ORDER);

    return array_map(fn ($x) => [$x[1], strip_tags($x[2])], $m);
}

function lien_actif(string $slug, string $courant): string
{
    return $slug === $courant ? ' class="actif" aria-current="page"' : '';
}
