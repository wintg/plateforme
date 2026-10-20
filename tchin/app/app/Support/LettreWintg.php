<?php

namespace App\Support;

use PDO;
use Throwable;

/**
 * La lettre d'information WhatsApp de Wintg, depuis le pied de page de tchin.tech (17 oct. 2026).
 * Les numéros sont enregistrés chez Wintg, dans la même table que ceux de wintg.group
 * (abonnes_whatsapp de l'espace interne), avec la source « tchin.tech ». Même règle de numéro
 * que wintg.group (vitrine/carrieres.php : wintg_numero).
 */
class LettreWintg
{
    public const BASE = '/home/admin/domains/wintg.group/intranet_app/database/database.sqlite';

    /** Le numéro complet (+22890123456) ou null. Au Bénin il commence par 01 : on garde le zéro. */
    public static function numero(string $indicatif, string $numero): ?string
    {
        $indicatif = preg_replace('/\D/', '', $indicatif);
        $chiffres = preg_replace('/\D/', '', $numero);
        if (str_starts_with(trim($numero), '+')) {
            $complet = '+'.$chiffres;
        } elseif (str_starts_with($chiffres, '00')) {
            $complet = '+'.substr($chiffres, 2);
        } elseif ($indicatif !== '' && strlen($indicatif) <= 4) {
            $complet = '+'.ltrim($indicatif, '0').$chiffres;
        } else {
            return null;
        }

        return preg_match('/^\+[1-9]\d{7,14}$/', $complet) ? $complet : null;
    }

    /** @return array{ok: bool, message: string} */
    public static function abonner(string $indicatif, string $numero): array
    {
        $complet = self::numero($indicatif, $numero);
        if ($complet === null) {
            return ['ok' => false, 'message' => 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro.'];
        }
        try {
            $pdo = new PDO('sqlite:'.self::BASE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
            $pdo->exec('PRAGMA busy_timeout = 5000');
            $q = $pdo->prepare("INSERT OR IGNORE INTO abonnes_whatsapp (numero, source, created_at, updated_at) VALUES (?, 'tchin.tech', datetime('now'), datetime('now'))");
            $q->execute([$complet]);
        } catch (Throwable $e) {
            report($e);

            return ['ok' => false, 'message' => 'L’inscription n’a pas abouti. Réessayez dans un instant.'];
        }

        return ['ok' => true, 'message' => 'C’est noté : nos nouvelles vous arriveront sur WhatsApp, au '.$complet.'.'];
    }
}
