<?php
/*
 * Modèle de configuration pour la production.
 * Copier en config.php dans /home/admin/domains/wintg.group/vitrine/ (hors racine web)
 * et renseigner le mot de passe. Ce fichier n'est jamais servi par le web.
 *
 * L'utilisateur MySQL ne doit avoir que la lecture de la table des réglages :
 *   CREATE USER 'wintg_vitrine'@'127.0.0.1' IDENTIFIED BY '…';
 *   CREATE USER 'wintg_vitrine'@'localhost' IDENTIFIED BY '…';
 *   GRANT SELECT ON admin_tchin.settings TO 'wintg_vitrine'@'127.0.0.1';
 *   GRANT SELECT ON admin_tchin.settings TO 'wintg_vitrine'@'localhost';
 */
return [
    // false en production : les logos viennent de la base de Tchin.
    'dev' => false,

    'db_hote' => '127.0.0.1',
    'db_base' => 'admin_tchin',
    'db_utilisateur' => 'wintg_vitrine',
    'db_mot_de_passe' => '',

    // Dossier public du stockage Laravel de Tchin (cible de https://tchin.tech/storage/).
    'stockage_tchin' => '/home/admin/domains/tchin.tech/tchin_app/storage/app/public',

    // Fichiers à ne jamais afficher (nom du fichier) : l'ancien logo Wintg.
    'exclure' => [
        'RDR8kwg6LvEGJjTwO9DZJpc7Cx2lb2ZeCRdN1oKw.png',
    ],

    // Durée de vie du cache de la liste des logos.
    'cache_secondes' => 300,
];
