<?php

/*
 * Le panneau n'a pas d'API publique : aucune réponse CORS. Sans ce fichier, Laravel répond
 * « Access-Control-Allow-Origin: * » sur /api/* (audit de sécurité du 10 nov. 2026).
 */
return [
    'paths' => [],
    'allowed_methods' => [],
    'allowed_origins' => [],
    'allowed_origins_patterns' => [],
    'allowed_headers' => [],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
