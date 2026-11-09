<?php

namespace App\Services\IA;

/**
 * Une intelligence qui n'a pas répondu (9 nov. 2026). Le genre dit quoi faire :
 *  - credit : plus de crédit chez le fournisseur → écartée 30 min, l'équipe est prévenue ;
 *  - cle : clé refusée → écartée 30 min, l'équipe est prévenue ;
 *  - limite : trop de demandes à la fois → écartée 2 min ;
 *  - panne : le fournisseur ne répond pas (5xx, délai, réseau) → écartée 3 min ;
 *  - requete : cette demande-ci ne passe pas (fichier trop lourd…) → on essaie la suivante, sans l'écarter ;
 *  - refus : le modèle refuse de répondre → on essaie la suivante, sans l'écarter.
 */
class PanneIA extends \RuntimeException
{
    public function __construct(public string $fournisseur, public string $genre, string $message = '', public ?int $statut = null)
    {
        parent::__construct(mb_substr(self::lisible($message), 0, 400));
    }

    /** Le message d'erreur du fournisseur, sans le JSON autour. */
    public static function lisible(string $m): string
    {
        $j = json_decode($m, true);
        if (is_array($j)) {
            $m = (string) ($j['error']['message'] ?? ($j['message'] ?? $m));
        } elseif (preg_match('/"message"\s*:\s*"((?:[^"\\\\]|\\\\.)+)"/', $m, $x)) {
            $m = (string) json_decode('"'.$x[1].'"');
        }

        return trim(preg_replace('/\s+/', ' ', $m));
    }

    /** Le genre d'une erreur HTTP, d'après le statut et le texte du fournisseur. */
    public static function genreDe(int $statut, string $corps): string
    {
        $c = mb_strtolower($corps);
        // 429 : trop de demandes d'un coup, sauf quand le crédit ou le quota du jour est épuisé.
        if ($statut === 429) {
            return preg_match('/insufficient_quota|credit|perday|per day|billing_hard_limit/', $c) ? 'credit' : 'limite';
        }
        if ($statut === 402 || preg_match('/insufficient_quota|credit_balance|credit balance|no credits|quota_exceeded|billing|payment required/', $c)) {
            return 'credit';
        }
        if ($statut === 401 || $statut === 403 || str_contains($c, 'api key not valid') || str_contains($c, 'invalid_api_key') || str_contains($c, 'invalid x-api-key')) {
            return 'cle';
        }
        if ($statut === 429) {
            return 'limite';
        }
        if ($statut >= 500 || $statut === 0 || $statut === 408) {
            return 'panne';
        }

        return 'requete';
    }
}
