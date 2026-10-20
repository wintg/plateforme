<?php
/*
 * Routeur du serveur PHP intégré, pour le développement :
 *   php -S 127.0.0.1:8090 -t site tools/routeur.php
 * Reproduit les réécritures de site/.htaccess (sauf www → domaine nu et http → https).
 */

declare(strict_types=1);

$racine = realpath(__DIR__ . '/../site');
$chemin = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

/** Exécute un script du site comme s'il avait été demandé directement. */
function routeur_executer(string $racine, string $relatif, int $code = 200): void
{
    $script = $racine . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relatif);
    if (!is_file($script)) {
        routeur_404($racine);
        return;
    }
    if ($code !== 200) {
        http_response_code($code);
    }
    $_SERVER['SCRIPT_NAME'] = '/' . $relatif;
    $_SERVER['PHP_SELF'] = '/' . $relatif;
    $_SERVER['SCRIPT_FILENAME'] = $script;
    chdir(dirname($script));
    require $script;
}

/** La page 404 du site (le code 404 est posé ici aussi, au cas où la page l'oublie). */
function routeur_404(string $racine): void
{
    http_response_code(404);
    $page = $racine . DIRECTORY_SEPARATOR . '404.php';
    if (is_file($page)) {
        $_SERVER['SCRIPT_NAME'] = '/404.php';
        $_SERVER['PHP_SELF'] = '/404.php';
        $_SERVER['SCRIPT_FILENAME'] = $page;
        chdir($racine);
        require $page;
        return;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Introuvable';
}

/** Redirection permanente (la chaîne de requête suit, comme sous Apache). */
function routeur_rediriger(string $vers): void
{
    $requete = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
    if ($requete !== '' && strpos($vers, '#') === false) {
        $vers .= '?' . $requete;
    }
    http_response_code(301);
    header('Location: ' . $vers);
}

// Octet nul ou remontée de dossier : refusé d'emblée.
if (strpos($chemin, "\0") !== false || preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $chemin)) {
    routeur_404($racine);
    return true;
}

// Fichiers et dossiers cachés, sauf .well-known
if (preg_match('#(^|/)\.#', $chemin) && strpos($chemin, '/.well-known/') !== 0) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Accès refusé';
    return true;
}

// Anciennes pages
if (preg_match('#^/a-propos/?$#', $chemin)) {
    routeur_rediriger('/qui-sommes-nous');
    return true;
}
if (preg_match('#^/carriere/?$#', $chemin)) {
    routeur_rediriger('/carrieres');
    return true;
}
if (preg_match('#^/(investisseur|actionnaire)/?$#', $chemin, $m)) {
    routeur_rediriger('/' . $m[1] . 's');
    return true;
}
if (preg_match('#^/solution/?$#', $chemin)) {
    routeur_rediriger('/');
    return true;
}
if (preg_match('#^/legal/?$#', $chemin)) {
    routeur_rediriger('/mentions-legales');
    return true;
}
if (preg_match('#^/(qui-sommes-nous|valeurs|equipe|partenaires|contact|mentions-legales|confidentialite|compte|carrieres|investisseurs|actionnaires)/$#', $chemin, $m)) {
    routeur_rediriger('/' . $m[1]);
    return true;
}

// Liens courts des messages WhatsApp (chaîne, partage)
if (preg_match('#^/(chaine|partager)/?$#', $chemin, $m)) {
    $_GET['vers'] = $m[1];
    routeur_executer($racine, 'aller.php');
    return true;
}

// Logos partenaires et pages
if ($chemin === '/partenaires.json') {
    routeur_executer($racine, 'api/partenaires.php');
    return true;
}
if (preg_match('#^/partenaires/logo/([0-9]+)$#', $chemin, $m)) {
    $_GET['i'] = $m[1];
    routeur_executer($racine, 'api/logo.php');
    return true;
}
if (preg_match('#^/carrieres/([0-9]+)(-[a-z0-9-]*)?$#', $chemin, $m)) {
    $_GET['id'] = $m[1];
    routeur_executer($racine, 'poste.php');
    return true;
}
if (preg_match('#^/rapports/rapport-annuel-([0-9]{4})\.pdf$#', $chemin, $m)) {
    $_GET['annee'] = $m[1];
    routeur_executer($racine, 'api/rapport.php');
    return true;
}
if (preg_match('#^/programmes/subventions/?$#', $chemin)) {
    routeur_executer($racine, 'subventions.php');
    return true;
}
if (preg_match('#^/programmes/etudiants/?$#', $chemin)) {
    routeur_executer($racine, 'etudiants.php');
    return true;
}
if (preg_match('#^/programmes/(startups|concours)/?$#', $chemin)) {
    http_response_code(302);
    header('Location: /');
    return true;
}
if ($chemin === '/abonnement') {
    routeur_executer($racine, 'api/abonnement.php');
    return true;
}
if (preg_match('#^/(qui-sommes-nous|valeurs|equipe|partenaires|contact|mentions-legales|confidentialite|compte|carrieres|investisseurs|actionnaires)$#', $chemin, $m)) {
    routeur_executer($racine, $m[1] . '.php');
    return true;
}

// Fichier ou dossier existant (et bien sous site/) : servi par le serveur intégré.
$reel = realpath($racine . str_replace('/', DIRECTORY_SEPARATOR, $chemin));
if ($reel !== false && ($reel === $racine || stripos($reel, $racine . DIRECTORY_SEPARATOR) === 0)) {
    if (is_file($reel)) {
        // Types que le serveur intégré ne connaît pas toujours.
        $extension = strtolower(pathinfo($reel, PATHINFO_EXTENSION));
        $types = ['webmanifest' => 'application/manifest+json', 'mjs' => 'text/javascript; charset=utf-8'];
        if (isset($types[$extension])) {
            header('Content-Type: ' . $types[$extension]);
            header('Content-Length: ' . filesize($reel));
            readfile($reel);
            return true;
        }
        return false;
    }
    if (is_dir($reel)) {
        // Un dossier ne s'affiche que s'il a sa page d'index (Options -Indexes).
        foreach (['index.php', 'index.html'] as $index) {
            if (is_file($reel . DIRECTORY_SEPARATOR . $index)) {
                return false;
            }
        }
        // Sans page d'index : 404, comme le .htaccess.
        routeur_404($racine);
        return true;
    }
}

routeur_404($racine);
return true;
