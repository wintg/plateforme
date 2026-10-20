<?php
/*
 * GET /partenaires/logo/<i> → l'image du i-ème logo partenaire, servie depuis wintg.group
 * (même origine que la page : WebGL peut la lire sans CORS).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vitrine/lib.php';

/** Réponse 404 sobre. */
function logo_introuvable(): void
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo 'Introuvable';
    exit;
}

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($methode !== 'GET' && $methode !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: text/plain; charset=utf-8');
    exit;
}

// L'indice : un entier positif ou nul, écrit en chiffres seulement.
$brut = $_GET['i'] ?? '';
if (!is_string($brut) || !preg_match('/^[0-9]{1,6}$/', $brut)) {
    logo_introuvable();
}

try {
    $chemin = wintg_logo_fichier((int) $brut);
} catch (Throwable $e) {
    $chemin = null;
}
if ($chemin === null) {
    logo_introuvable();
}

// Le type : d'après le contenu, sinon d'après l'extension ; jamais autre chose qu'une image connue.
$types = [
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
];
$type = null;
if (class_exists('finfo')) {
    $detecte = (new finfo(FILEINFO_MIME_TYPE))->file($chemin);
    if (is_string($detecte) && in_array($detecte, $types, true)) {
        $type = $detecte;
    }
}
if ($type === null) {
    $type = $types[strtolower(pathinfo($chemin, PATHINFO_EXTENSION))] ?? null;
}
if ($type === null) {
    logo_introuvable();
}

$empreinte = sha1_file($chemin);
$taille = filesize($chemin);
if ($empreinte === false || $taille === false) {
    logo_introuvable();
}
$etag = '"' . $empreinte . '"';

header('Cache-Control: public, max-age=86400');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');

// Le navigateur a déjà cette version : 304 sans corps.
$recu = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
if ($recu !== '') {
    foreach (explode(',', $recu) as $candidat) {
        $candidat = trim($candidat);
        if (strncmp($candidat, 'W/', 2) === 0) {
            $candidat = substr($candidat, 2);
        }
        if ($candidat === $etag || $candidat === '*') {
            http_response_code(304);
            exit;
        }
    }
}

header('Content-Type: ' . $type);
header('Content-Length: ' . $taille);
$modifie = filemtime($chemin);
if ($modifie !== false) {
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $modifie) . ' GMT');
}

if ($methode !== 'HEAD') {
    readfile($chemin);
}
