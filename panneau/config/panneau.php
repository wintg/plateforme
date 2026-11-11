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

    // Page « Adresses IP » : adresses du serveur, blocages, adresses de confiance (écrits par wintg-reglages)
    'ip' => [
        'etat' => env('PANNEAU_IP_ETAT', '/srv/sites/wintg.org/donnees/ip.json'),
        'attente' => (float) env('PANNEAU_IP_ATTENTE', 6),
    ],

    // Nos serveurs de noms (PowerDNS sur ce serveur, serveur/dns-serveur.sh) : API locale, clé dans le .env seulement
    'dns' => [
        'api' => env('PDNS_URL', 'http://127.0.0.1:8081'),
        'cle' => env('PDNS_CLE'),
        'serveurs' => ['ns1.wintg.group', 'ns2.wintg.group'],
    ],

    // Page « Configuration httpd » : les sites de Caddy, écrits par wintg-reglages (mêmes demandes que les réglages)
    'httpd' => [
        'etat' => env('PANNEAU_HTTPD_ETAT', '/srv/sites/wintg.org/donnees/httpd.json'),
        // Vérifier, recharger Caddy puis contrôler que les sites répondent : un peu plus long qu'un réglage
        'attente' => (float) env('PANNEAU_HTTPD_ATTENTE', 45),
    ],
];
