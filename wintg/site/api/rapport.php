<?php
/*
 * wintg.group - /rapports/rapport-annuel-AAAA.pdf : un rapport annuel publié depuis l'espace interne.
 */
declare(strict_types=1);

require __DIR__ . '/../../vitrine/carrieres.php';

$annee = (int) ($_GET['annee'] ?? 0);
$fichier = $annee >= 2000 ? wintg_rapport_fichier($annee) : null;
if ($fichier === null) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    return;
}
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($fichier));
header('Content-Disposition: inline; filename="Wintg-rapport-annuel-' . $annee . '.pdf"');
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($fichier);
