<?php

/*
 | L'API était ouverte à toutes les origines (réglage par défaut de Laravel).
 | On la referme sur nos propres domaines : la console d'essai de la
 | documentation en a besoin, personne d'autre.
 |
 | À retenir pour les marchands : les clés API ne doivent JAMAIS partir depuis
 | le navigateur d'un client. Les appels se font depuis leur serveur, où le
 | CORS ne s'applique pas.
 */

return [

    'paths' => ['api/v1/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    'allowed_origins' => [
        env('APP_URL', 'https://tchin.tech'),
        'https://tchin.tech',
        'https://doc.tchin.tech',
        'https://doc.wintg.group',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'TCHIN-PUBLIC-KEY', 'TCHIN-PRIVATE-KEY'],

    'exposed_headers' => [],

    'max_age' => 600,

    // Aucun cookie n'est en jeu : l'authentification passe par les en-têtes.
    'supports_credentials' => false,
];
