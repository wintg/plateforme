<?php

/*
 * Les sites Wintg vérifiés chaque minute par le panneau (commande panneau:sonder, depuis le serveur wintg à Paris).
 * Une réponse 2xx ou 3xx en moins de 10 s = en ligne ; au-delà de « lent_ms » (3 s), le site est noté lent.
 */
return [
    'lent_ms' => 3000,
    'delai_s' => 10,
    'garder_jours' => 8,
    'services' => [
        ['cle' => 'tchin', 'nom' => 'Tchin', 'url' => 'https://tchin.tech/'],
        ['cle' => 'tchin-demo', 'nom' => 'Démo Tchin', 'url' => 'https://demo.tchin.tech/'],
        ['cle' => 'letou', 'nom' => 'Letou', 'url' => 'https://xn--ltou-5oa.dev/'],
        ['cle' => 'wintg', 'nom' => 'wintg.group', 'url' => 'https://wintg.group/'],
        ['cle' => 'espace', 'nom' => 'Espace', 'url' => 'https://wintg.wintg.group/'],
        ['cle' => 'meet', 'nom' => 'Meet', 'url' => 'https://meet.wintg.group/'],
        ['cle' => 'mail', 'nom' => 'Mail', 'url' => 'https://mail.wintg.group/'],
        ['cle' => 'doc', 'nom' => 'Doc', 'url' => 'https://doc.wintg.group/'],
        ['cle' => 'event', 'nom' => 'Event', 'url' => 'https://event.wintg.group/'],
        ['cle' => 'press', 'nom' => 'Presse', 'url' => 'https://press.wintg.group/'],
        ['cle' => 'etude', 'nom' => 'Académie', 'url' => 'https://etude.wintg.group/'],
        ['cle' => 'statut', 'nom' => 'Statut', 'url' => 'https://statut.wintg.group/'],
        ['cle' => 'cloud', 'nom' => 'Wintg Cloud', 'url' => 'https://wintg.cloud/'],
        ['cle' => 'kiakou', 'nom' => 'Kiakou', 'url' => 'https://kiakou.com/'],
        ['cle' => 'zeekr', 'nom' => 'Zeekr', 'url' => 'https://zeekr.space/'],
        ['cle' => 'cahg', 'nom' => 'Cahg', 'url' => 'https://cahg.online/'],
    ],
];
