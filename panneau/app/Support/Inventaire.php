<?php

namespace App\Support;

/** L'inventaire du serveur écrit toutes les 15 min par wintg-inventaire (root) : services, outils, mises à jour, place. */
class Inventaire
{
    public static function lire(): ?array
    {
        $fichier = (string) config('panneau.inventaire', '/srv/sites/wintg.org/donnees/inventaire.json');
        if (! is_readable($fichier)) {
            return null;
        }
        $d = json_decode((string) file_get_contents($fichier), true);
        if (! is_array($d)) {
            return null;
        }
        $d['age'] = isset($d['date']) ? max(0, intdiv(time() - strtotime($d['date']), 60)) : null;
        usort($d['services'], fn ($a, $b) => $b['memoire'] <=> $a['memoire']);

        return $d;
    }
}
