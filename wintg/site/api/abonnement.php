<?php
/*
 * wintg.group - /abonnement : la lettre d'information du pied de page (un numéro WhatsApp).
 * Avec le script : réponse JSON. Sans : retour à la page d'où l'on vient, avec ?lettre=ok|erreur.
 */
declare(strict_types=1);

require __DIR__ . '/../../vitrine/carrieres.php';

$json = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$repondre = function (bool $ok, string $message, int $code = 200) use ($json): void {
    if ($json) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
        return;
    }
    // Retour sur la page d'origine (seulement une page de wintg.group).
    $retour = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? '/'), PHP_URL_PATH);
    if ($retour === '' || !str_starts_with($retour, '/') || str_starts_with($retour, '//')) {
        $retour = '/';
    }
    header('Location: ' . $retour . '?lettre=' . ($ok ? 'ok' : 'erreur') . '#pied', true, 303);
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /', true, 302);
    return;
}
// Robots : le champ piège rempli, ou un formulaire qui ne vient pas d'une page du site.
if (trim((string) ($_POST['site_web'] ?? '')) !== '' || !wintg_jeton_ok('lettre', (string) ($_POST['jeton'] ?? ''))) {
    $repondre(false, 'Rechargez la page, puis réessayez.', 422);
    return;
}
$r = wintg_abonner((string) ($_POST['indicatif'] ?? ''), (string) ($_POST['numero'] ?? ''));
$repondre($r['ok'], $r['message'], $r['ok'] ? 200 : 422);
