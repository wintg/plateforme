<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use PDO;
use Throwable;

/**
 * Les logos des partenaires, gérés par les administrateurs de Wintg dans l'espace interne
 * (wintg.wintg.group › Partenaires), comme sur wintg.group, Event et Meet (17 oct. 2026).
 * Lus dans sa base SQLite, en lecture seule ; le logo de Tchin lui-même est écarté.
 * Images servies par event.wintg.group. Gardés une minute ; si la base ne répond pas, rien ne s'affiche.
 */
class PartenairesWintg
{
    public const BASE = '/home/admin/domains/wintg.group/intranet_app/database/database.sqlite';
    public const IMAGES = 'https://event.wintg.group/storage';

    /** @return list<array{nom: string, src: string, lien: ?string}> */
    public static function liste(): array
    {
        return Cache::remember('tchin-partenaires-wintg', 60, function () {
            try {
                if (! is_readable(self::BASE)) {
                    return [];
                }
                $pdo = new PDO('sqlite:'.self::BASE, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
                    PDO::ATTR_TIMEOUT => 2,
                ]);
                $lignes = $pdo->query('select nom, lien, logo, updated_at from partenaires where visible = 1 order by ordre, id')->fetchAll(PDO::FETCH_ASSOC);

                return array_values(array_map(fn ($p) => [
                    'nom'  => (string) $p['nom'],
                    'lien' => $p['lien'] ?: null,
                    'src'  => self::IMAGES.'/'.ltrim((string) $p['logo'], '/').'?v='.substr(md5($p['logo'].$p['updated_at']), 0, 8),
                ], array_filter($lignes, fn ($p) => mb_strtolower(trim((string) $p['nom'])) !== 'tchin' && filled($p['logo']))));
            } catch (Throwable) {
                return [];
            }
        });
    }
}
