<?php
// Letou (4 nov. 2026) : la fiche « Documentation développeur Tchin - Shopify » (#36) relue sur doc.wintg.group après
// l'ajout des rappels, de l'annulation automatique et de la demande d'app. Lancé depuis tchin_app :
//   sudo -u admin php /tmp/kb_shopify.php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\LetouRessource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function texteDe(string $html): string
{
    $html = preg_replace('~<(script|style|nav|header|footer|svg)\b.*?</\1>~is', '', $html);
    if (preg_match('~<main\b.*?>(.*)</main>~is', $html, $m)) {
        $html = $m[1];
    }
    $html = preg_replace('~<h[1-3][^>]*>(.*?)</h[1-3]>~is', "\n\n## $1\n", $html);
    $html = preg_replace('~<(li)[^>]*>~i', "\n- ", $html);
    $html = preg_replace('~</t[dh]>~i', ' | ', $html);
    $html = preg_replace('~<(br|/p|/div|/tr|/li)[^>]*>~i', "\n", $html);
    $t = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace(["/[ \t]+/", "/\n{3,}/"], [' ', "\n\n"], $t);
    $t = preg_replace('/Sommaire.*?(?=\n## )/su', '', $t);

    return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", array_map('trim', explode("\n", $t)))));
}

$r = LetouRessource::findOrFail(36);
$html = Http::timeout(20)->get('https://doc.wintg.group/tchin/shopify')->body();
$texte = texteDe($html);
if (! str_contains($texte, 'Rappels et annulation')) {
    exit("La page lue n'a pas les nouveautés : rien changé.\n");
}
$r->forceFill(['contenu' => "Source : https://doc.wintg.group/tchin/shopify\n\n".$texte])->save();
// Les réponses déjà gardées sur Shopify (une par question) : oubliées une par une, jamais Cache::flush().
foreach (['shopify', 'tchin shopify', 'comment installer tchin sur shopify', 'shopify remboursement', 'shopify relance', 'shopify annuler commande'] as $q) {
    Cache::forget('aide-tchin:'.sha1(Str::lower(Str::ascii($q))));
}
echo 'Fiche #36 mise à jour : '.mb_strlen($texte)." caractères.\n";
