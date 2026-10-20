<?php
/*
 * Configuration locale (développement) : pas de base de données.
 * La liste des logos vient de vitrine/dev/trust_logos.json et les images
 * sont téléchargées une fois dans vitrine/cache/logos/.
 * En production, ce fichier est remplacé par une copie de config.exemple.php.
 */
return [
    'dev' => true,

    'db_hote' => '127.0.0.1',
    'db_base' => 'admin_tchin',
    'db_utilisateur' => '',
    'db_mot_de_passe' => '',

    'stockage_tchin' => '/home/admin/domains/tchin.tech/tchin_app/storage/app/public',

    'exclure' => [
        'RDR8kwg6LvEGJjTwO9DZJpc7Cx2lb2ZeCRdN1oKw.png',
    ],

    'cache_secondes' => 300,

    // En local : la base et le stockage de l'espace interne de développement.
    'espace_base' => 'C:/money_project/wintg-intranet/database/database.sqlite',
    'espace_prive' => 'C:/money_project/wintg-intranet/storage/app/private',
];
