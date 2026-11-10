<?php

// Fichiers échangés avec les scripts root du serveur (dossier /srv/sites/wintg.org/donnees, lisible par le panneau).
return [
    'inventaire' => env('PANNEAU_INVENTAIRE', '/srv/sites/wintg.org/donnees/inventaire.json'),

    // Page « Réglages du serveur » : demandes déposées par le panneau, état et résultats écrits par wintg-reglages
    'reglages' => [
        'demandes' => env('PANNEAU_REGLAGES_DEMANDES', '/srv/sites/wintg.org/donnees/demandes'),
        'etat' => env('PANNEAU_REGLAGES_ETAT', '/srv/sites/wintg.org/donnees/reglages.json'),
        'attente' => (float) env('PANNEAU_REGLAGES_ATTENTE', 25),
    ],
];
