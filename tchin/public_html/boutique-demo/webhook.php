<?php
/*
 * Le webhook de la boutique démo (19 oct. 2026) : Tchin y envoie chaque paiement, abonnement et versement
 * (POST, champ « data »). La signature est vérifiée avec le kit PHP ; on garde les 30 derniers pour le journal.
 */
require __DIR__.'/Tchin.php';
$cles = require '/home/admin/tchin-demo/cles.php';
$tchin = new Tchin\Client($cles['pk'], $cles['sk']);

$data = $_POST['data'] ?? null;
if (! is_array($data)) {
    http_response_code(400);
    exit('data manquant');
}
$valide = $tchin->verifierWebhook($data) !== null;

$quoi = $data['event'] ?? (($data['kind'] ?? '') === 'payout_link' ? 'versement' : 'paiement');
$montant = ($data['amount'] ?? '').' '.($data['currency'] ?? 'XOF');
$moyen = $data['method_name'] ?? ($data['subscription']['payment_method'] ?? ($data['method'] ?? ''));
$fichier = '/home/admin/tchin-demo/evenements.json';
$liste = is_file($fichier) ? (json_decode((string) file_get_contents($fichier), true) ?: []) : [];
array_unshift($liste, [
    'recu' => date('H:i:s'), 'quoi' => $quoi, 'statut' => (string) ($data['status'] ?? ''), 'montant' => trim($montant),
    'reference' => (string) ($data['reference'] ?? ''), 'moyen' => (string) $moyen, 'signature' => $valide,
]);
file_put_contents($fichier, json_encode(array_slice($liste, 0, 30)), LOCK_EX);

http_response_code($valide ? 200 : 401);
echo $valide ? 'ok' : 'signature invalide';
