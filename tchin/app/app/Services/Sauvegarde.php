<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Export SQL de la base, écrit en PHP pur.
 *
 * Pourquoi pas `mysqldump` : `exec`, `shell_exec` et `system` sont désactivés
 * dans la configuration PHP du web. Un bouton de sauvegarde qui appellerait
 * mysqldump ne marcherait donc jamais depuis le panneau admin — et échouerait
 * silencieusement, ce qui est pire que pas de sauvegarde du tout.
 *
 * Le fichier produit est un .sql.gz ordinaire, rejouable avec `mysql <` après
 * décompression. Il est écrit au fil de l'eau : la mémoire ne dépend pas de la
 * taille de la base.
 */
class Sauvegarde
{
    /** Lignes lues d'un coup. Assez pour être rapide, assez peu pour la mémoire. */
    protected const PAR_LOT = 500;

    public static function dossier(): string
    {
        $d = database_path('sauvegardes');
        if (! is_dir($d)) {
            mkdir($d, 0750, true);
        }

        return $d;
    }

    /**
     * Écrit une sauvegarde datée et renvoie son chemin.
     *
     * @throws \RuntimeException si le fichier ne peut pas être écrit
     */
    public function creer(): string
    {
        $base    = DB::connection()->getDatabaseName();
        $chemin  = self::dossier().'/tchin-'.now()->format('Ymd-His').'.sql.gz';
        $flux    = gzopen($chemin, 'wb9');

        if (! $flux) {
            throw new \RuntimeException('Impossible d’écrire dans '.self::dossier());
        }

        $ecrire = fn (string $t) => gzwrite($flux, $t);

        $ecrire("-- Sauvegarde Tchin\n-- Base : ".$base."\n-- Date : ".now()->toDateTimeString()." UTC\n\n");
        $ecrire("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            $ecrire("\n-- ----------------------------------------------------\n-- Table `".$table."`\n-- ----------------------------------------------------\n");
            $ecrire('DROP TABLE IF EXISTS `'.$table."`;\n");

            $creation = (array) DB::selectOne('SHOW CREATE TABLE `'.$table.'`');
            $ecrire(end($creation).";\n\n");

            $this->lignes($table, $ecrire);
        }

        $ecrire("\nSET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($flux);

        // Un fichier vide ou tronqué serait une fausse sécurité : mieux vaut
        // le supprimer et le dire.
        if (! is_file($chemin) || filesize($chemin) < 200) {
            @unlink($chemin);
            throw new \RuntimeException('La sauvegarde produite est vide.');
        }

        return $chemin;
    }

    /** Les lignes d'une table, par paquets, en INSERT groupés. */
    protected function lignes(string $table, callable $ecrire): void
    {
        $colonnes = Schema::getColumnListing($table);
        if (! $colonnes) {
            return;
        }

        $entete = 'INSERT INTO `'.$table.'` (`'.implode('`, `', $colonnes).'`) VALUES';
        $pdo    = DB::connection()->getPdo();
        $tri    = in_array('id', $colonnes, true) ? 'id' : $colonnes[0];

        $tampon = [];
        $vider  = function () use (&$tampon, $ecrire, $entete) {
            if ($tampon) {
                $ecrire($entete."\n".implode(",\n", $tampon).";\n");
                $tampon = [];
            }
        };

        DB::table($table)->orderBy($tri)->chunk(self::PAR_LOT, function ($lot) use ($colonnes, $pdo, &$tampon, $vider) {
            foreach ($lot as $ligne) {
                $vals = [];
                foreach ($colonnes as $c) {
                    $v = ((array) $ligne)[$c] ?? null;
                    $vals[] = $v === null ? 'NULL'
                        : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v));
                }
                $tampon[] = '('.implode(', ', $vals).')';
            }
            $vider();
        });

        $vider();
        $ecrire("\n");
    }

    /** Les sauvegardes présentes, de la plus récente à la plus ancienne. */
    public static function liste(): array
    {
        return collect(glob(self::dossier().'/tchin-*.sql.gz'))
            ->map(fn ($f) => ['chemin' => $f, 'nom' => basename($f), 'octets' => filesize($f), 'date' => filemtime($f)])
            ->sortByDesc('date')->values()->all();
    }

    /** Ne garde que les N plus récentes ; renvoie le nombre de fichiers effacés. */
    public static function elaguer(int $garder = 14): int
    {
        $efface = 0;
        foreach (array_slice(self::liste(), $garder) as $f) {
            if (@unlink($f['chemin'])) {
                $efface++;
            }
        }

        return $efface;
    }
}
