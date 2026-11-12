<?php

// Toutes les pages du panneau, rangées en groupes : une icône par groupe dans la barre de gauche, qui ouvre la liste
// de ses pages (comme Réglages). Une page n'apparaît que si sa route existe (Route::has) : on peut donc la prévoir ici
// avant de la construire. route = nom de la route Laravel ; motif = noms de routes qui allument la page (routeIs).
return [
    'sites' => [
        'nom' => 'Sites et domaines', 'icone' => 'globe-alt',
        'pages' => [
            ['route' => 'domaines', 'motif' => 'domaines*', 'icone' => 'globe-alt', 'nom' => 'Domaines', 'resume' => 'Créer et supprimer un site'],
            ['route' => 'sous-domaines', 'motif' => 'sous-domaines*', 'icone' => 'squares-plus', 'nom' => 'Sous-domaines', 'resume' => 'boutique.exemple.com'],
            ['route' => 'pointeurs', 'motif' => 'pointeurs*', 'icone' => 'arrows-right-left', 'nom' => 'Pointeurs de domaine', 'resume' => 'Un autre nom pour le même site'],
            ['route' => 'redirections', 'motif' => 'redirections*', 'icone' => 'arrow-uturn-right', 'nom' => 'Redirections de site', 'resume' => 'Envoyer une adresse ailleurs'],
            ['route' => 'hotlink', 'motif' => 'hotlink*', 'icone' => 'photo', 'nom' => 'Protection hotlink', 'resume' => 'Images volées par d’autres sites'],
            ['route' => 'mime', 'motif' => 'mime*', 'icone' => 'document-text', 'nom' => 'Types MIME', 'resume' => 'Type des fichiers servis'],
            ['route' => 'repertoires-proteges', 'motif' => 'repertoires-proteges*', 'icone' => 'lock-closed', 'nom' => 'Répertoires protégés', 'resume' => 'Dossier avec mot de passe'],
            ['route' => 'httpd', 'motif' => 'httpd*', 'icone' => 'code-bracket-square', 'nom' => 'Configuration httpd', 'resume' => 'Fichier Caddy de chaque site'],
            ['route' => 'serveur-web', 'motif' => 'serveur-web*', 'icone' => 'server', 'nom' => 'Serveur web (Caddy)', 'resume' => 'Réglages communs du serveur web'],
            ['route' => 'wordpress', 'motif' => 'wordpress*', 'icone' => 'newspaper', 'nom' => 'WordPress', 'resume' => 'Installer et tenir à jour'],
            ['route' => 'git', 'motif' => 'git*', 'icone' => 'code-bracket', 'nom' => 'Git', 'resume' => 'Mettre en ligne depuis un dépôt'],
            ['route' => 'resume-sites', 'motif' => 'resume-sites*', 'icone' => 'chart-pie', 'nom' => 'Résumé des sites', 'resume' => 'Visites et trafic'],
        ],
    ],
    'reseau' => [
        'nom' => 'DNS et réseau', 'icone' => 'globe-europe-africa',
        'pages' => [
            ['route' => 'dns', 'motif' => 'dns*', 'icone' => 'globe-europe-africa', 'nom' => 'Administration DNS', 'resume' => 'Zones de nos domaines'],
            ['route' => 'ns', 'motif' => 'ns*', 'icone' => 'server', 'nom' => 'Serveurs de noms', 'resume' => 'ns1 / ns2'],
            ['route' => 'multi', 'motif' => 'multi*', 'icone' => 'link', 'nom' => 'Multi-serveur', 'resume' => 'Copie des zones'],
            ['route' => 'ip', 'motif' => 'ip*', 'icone' => 'signal', 'nom' => 'Adresses IP', 'resume' => 'Nom inverse, blocages'],
        ],
    ],
    'certificats' => [
        'nom' => 'Certificats', 'icone' => 'lock-closed',
        'pages' => [
            ['route' => 'ssl', 'motif' => 'ssl', 'icone' => 'lock-closed', 'nom' => 'Certificats SSL', 'resume' => 'HTTPS des sites'],
            ['route' => 'ssl.serveur', 'motif' => 'ssl.serveur*', 'icone' => 'shield-check', 'nom' => 'Certificat TLS du serveur', 'resume' => 'Nom wintg.org'],
            ['route' => 'ssl.securite', 'motif' => 'ssl.securite*', 'icone' => 'document-check', 'nom' => 'security.txt', 'resume' => 'Contact sécurité'],
        ],
    ],
    'email' => [
        'nom' => 'E-mail', 'icone' => 'envelope',
        'pages' => [
            ['route' => 'emails', 'motif' => 'emails', 'icone' => 'envelope', 'nom' => 'Comptes e-mail', 'resume' => 'Boîtes de nos domaines'],
            ['route' => 'emails.redirections', 'motif' => 'emails.redirections*', 'icone' => 'arrow-uturn-right', 'nom' => 'Redirections e-mail', 'resume' => 'Faire suivre'],
            ['route' => 'emails.attrape-tout', 'motif' => 'emails.attrape-tout*', 'icone' => 'inbox-stack', 'nom' => 'E-mail attrape-tout', 'resume' => 'Adresses inconnues'],
            ['route' => 'emails.repondeur', 'motif' => 'emails.repondeur*', 'icone' => 'sparkles', 'nom' => 'Répondeur Claude', 'resume' => 'Claude répond aux e-mails'],
            ['route' => 'emails.absence', 'motif' => 'emails.absence*', 'icone' => 'sun', 'nom' => 'Message d’absence', 'resume' => 'Réponse automatique'],
            ['route' => 'emails.antispam', 'motif' => 'emails.antispam*', 'icone' => 'shield-exclamation', 'nom' => 'Antispam', 'resume' => 'Réglages du filtre'],
            ['route' => 'emails.filtres', 'motif' => 'emails.filtres*', 'icone' => 'funnel', 'nom' => 'Filtres', 'resume' => 'Trier les messages'],
            ['route' => 'emails.listes', 'motif' => 'emails.listes*', 'icone' => 'user-group', 'nom' => 'Listes de diffusion', 'resume' => 'Un e-mail à plusieurs'],
            ['route' => 'emails.dns', 'motif' => 'emails.dns*', 'icone' => 'check-badge', 'nom' => 'MX, SPF, DKIM, DMARC', 'resume' => 'Enregistrements des e-mails'],
            ['route' => 'emails.file', 'motif' => 'emails.file*', 'icone' => 'queue-list', 'nom' => 'File d’attente', 'resume' => 'Messages pas encore partis'],
            ['route' => 'emails.suivi', 'motif' => 'emails.suivi*', 'icone' => 'magnifying-glass', 'nom' => 'Suivi des e-mails', 'resume' => 'Où est passé un message'],
            ['route' => 'emails.resume', 'motif' => 'emails.resume*', 'icone' => 'chart-bar', 'nom' => 'Résumé e-mail', 'resume' => 'Envoyés, reçus, refusés'],
            ['route' => 'emails.migration', 'motif' => 'emails.migration*', 'icone' => 'arrow-down-on-square-stack', 'nom' => 'Migration (imapsync)', 'resume' => 'Copier une boîte d’ailleurs'],
            ['route' => 'emails.webmail', 'motif' => 'emails.webmail*', 'icone' => 'window', 'nom' => 'Webmail', 'resume' => 'Lire ses e-mails en ligne'],
        ],
    ],
    'bases' => [
        'nom' => 'Bases de données', 'icone' => 'circle-stack',
        'pages' => [
            ['route' => 'bases', 'motif' => 'bases', 'icone' => 'circle-stack', 'nom' => 'Bases de données', 'resume' => 'MariaDB : bases et comptes'],
            ['route' => 'bases.moniteur', 'motif' => 'bases.moniteur*', 'icone' => 'presentation-chart-line', 'nom' => 'Moniteur de bases', 'resume' => 'Requêtes en cours, lentes'],
            ['route' => 'phpmyadmin', 'motif' => 'phpmyadmin*', 'icone' => 'table-cells', 'nom' => 'phpMyAdmin', 'resume' => 'Ouvrir une base'],
            ['route' => 'redis', 'motif' => 'redis*', 'icone' => 'bolt', 'nom' => 'Redis', 'resume' => 'Cache en mémoire'],
        ],
    ],
    'logiciels' => [
        'nom' => 'Logiciels', 'icone' => 'cube',
        'pages' => [
            ['route' => 'logiciels', 'motif' => 'logiciels*', 'icone' => 'wrench-screwdriver', 'nom' => 'Construction personnalisée', 'resume' => 'Versions des logiciels'],
            ['route' => 'paquets', 'motif' => 'paquets*', 'icone' => 'cube', 'nom' => 'Paquets système', 'resume' => 'Installer, mettre à jour'],
            ['route' => 'php', 'motif' => 'php*', 'icone' => 'code-bracket', 'nom' => 'Configuration PHP', 'resume' => 'Versions, réglages, extensions'],
            ['route' => 'perl', 'motif' => 'perl*', 'icone' => 'puzzle-piece', 'nom' => 'Modules Perl', 'resume' => 'CPAN'],
            ['route' => 'extensions', 'motif' => 'extensions*', 'icone' => 'squares-plus', 'nom' => 'Gestionnaire d’extensions', 'resume' => 'Outils en plus'],
        ],
    ],
    'securite' => [
        'nom' => 'Sécurité', 'icone' => 'shield-exclamation',
        'pages' => [
            ['route' => 'pare-feu', 'motif' => 'pare-feu*', 'icone' => 'fire', 'nom' => 'Pare-feu', 'resume' => 'Ports, règles, pays'],
            ['route' => 'force-brute', 'motif' => 'force-brute*', 'icone' => 'hand-raised', 'nom' => 'Moniteur de force brute', 'resume' => 'Attaques de mots de passe'],
            ['route' => 'cles-ssh', 'motif' => 'cles-ssh*', 'icone' => 'key', 'nom' => 'Clés SSH', 'resume' => 'Accès au serveur'],
            ['route' => 'double-authentification', 'motif' => 'double-authentification*', 'icone' => 'device-phone-mobile', 'nom' => 'Double authentification', 'resume' => 'Code en plus du mot de passe'],
            ['route' => 'cles-connexion', 'motif' => 'cles-connexion*', 'icone' => 'finger-print', 'nom' => 'Clés de connexion', 'resume' => 'Accès des programmes'],
            ['route' => 'admins', 'motif' => 'admins*', 'icone' => 'users', 'nom' => 'Administrateurs', 'resume' => 'Comptes du panneau'],
        ],
    ],
    'fichiers' => [
        'nom' => 'Fichiers et outils', 'icone' => 'folder',
        'pages' => [
            ['route' => 'fichiers', 'motif' => 'fichiers*', 'icone' => 'folder-open', 'nom' => 'Gestionnaire de fichiers', 'resume' => 'Fichiers des sites'],
            ['route' => 'editeur-systeme', 'motif' => 'editeur-systeme*', 'icone' => 'pencil-square', 'nom' => 'Éditeur de fichiers système', 'resume' => 'Configuration du serveur'],
            ['route' => 'terminal', 'motif' => 'terminal*', 'icone' => 'command-line', 'nom' => 'Terminal', 'resume' => 'Ligne de commande'],
            ['route' => 'cron', 'motif' => 'cron*', 'icone' => 'clock', 'nom' => 'Tâches cron', 'resume' => 'Commandes planifiées'],
            ['route' => 'ftp', 'motif' => 'ftp*', 'icone' => 'arrow-up-tray', 'nom' => 'Comptes FTP', 'resume' => 'Envoyer des fichiers'],
        ],
    ],
    'sauvegardes' => [
        'nom' => 'Sauvegardes', 'icone' => 'archive-box',
        'pages' => [
            ['route' => 'sauvegardes', 'motif' => 'sauvegardes*', 'icone' => 'archive-box', 'nom' => 'Sauvegarde et restauration', 'resume' => 'Sites et bases'],
            ['route' => 'sauvegarde-systeme', 'motif' => 'sauvegarde-systeme*', 'icone' => 'server-stack', 'nom' => 'Sauvegarde système', 'resume' => 'Tout le serveur'],
            ['route' => 'maintenance', 'motif' => 'maintenance*', 'icone' => 'wrench', 'nom' => 'Maintenance', 'resume' => 'Nettoyage, redémarrage'],
        ],
    ],
    'surveillance' => [
        'nom' => 'Surveillance', 'icone' => 'chart-bar',
        'pages' => [
            ['route' => 'statistiques', 'motif' => 'statistiques', 'icone' => 'chart-bar', 'nom' => 'Statistiques du serveur', 'resume' => 'Processeur, mémoire, disque'],
            ['route' => 'infos-systeme', 'motif' => 'infos-systeme*', 'icone' => 'information-circle', 'nom' => 'Infos système', 'resume' => 'Machine et logiciels'],
            ['route' => 'processus', 'motif' => 'processus*', 'icone' => 'cpu-chip', 'nom' => 'Moniteur de processus', 'resume' => 'Ce qui tourne'],
            ['route' => 'services', 'motif' => 'services*', 'icone' => 'power', 'nom' => 'Services système', 'resume' => 'Démarrer, arrêter'],
            ['route' => 'journaux', 'motif' => 'journaux*', 'icone' => 'document-magnifying-glass', 'nom' => 'Journaux système', 'resume' => 'Ce qui s’est passé'],
            ['route' => 'statistiques-utilisateurs', 'motif' => 'statistiques-utilisateurs*', 'icone' => 'users', 'nom' => 'Statistiques par site', 'resume' => 'Disque, trafic, processus'],
        ],
    ],
];
