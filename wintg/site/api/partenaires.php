<?php
/*
 * GET /partenaires.json → {"partenaires": [{nom, src, largeur, hauteur}, …]}
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vitrine/lib.php';

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($methode !== 'GET' && $methode !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: text/plain; charset=utf-8');
    exit;
}

try {
    $partenaires = wintg_partenaires();
} catch (Throwable $e) {
    $partenaires = [];
}

$json = json_encode(['partenaires' => $partenaires], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false) {
    $json = '{"partenaires":[]}';
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . strlen($json));

if ($methode !== 'HEAD') {
    echo $json;
}
