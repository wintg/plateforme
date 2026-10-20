<?php

return [
    /*
     * Numéros servant UNIQUEMENT à sonder les canaux de versement.
     *
     * Ils ne reçoivent jamais rien : la sonde réserve un ordre de retrait et ne
     * le soumet pas. Ils doivent seulement avoir le bon format national, pour
     * que le fournisseur aille jusqu'à la vérification du canal.
     */
    'probe_phones' => [
        'TG' => '90000000',
        'BJ' => '0190000000',
        'BF' => '70000000',
        'CI' => '0700000000',
        'SN' => '770000000',
        'ML' => '70000000',
        'CM' => '670000000',
    ],

    'countries' => [
        ['code' => 'SN', 'name' => 'Sénégal',       'flag' => 'senegal.png',      'dial' => '+221'],
        ['code' => 'CI', 'name' => 'Côte d’Ivoire', 'flag' => 'ivory-coast.png',  'dial' => '+225'],
        ['code' => 'BJ', 'name' => 'Bénin',         'flag' => 'benin.png',        'dial' => '+229'],
        ['code' => 'BF', 'name' => 'Burkina Faso',  'flag' => 'burkina-faso.png', 'dial' => '+226'],
        ['code' => 'TG', 'name' => 'Togo',          'flag' => 'togo.png',         'dial' => '+228'],
        ['code' => 'ML', 'name' => 'Mali',          'flag' => 'mali.png',         'dial' => '+223'],
        ['code' => 'CM', 'name' => 'Cameroun',      'flag' => 'cameroon.png',     'dial' => '+237'],
    ],

    /*
     * Les pays où Tchin travaille, dans l'ordre d'affichage (28 sept. 2026 :
     * trois pays au lieu de sept — la Côte d'Ivoire est retirée à son tour le
     * même jour). Les autres restent dans `countries` pour relire l'historique
     * — anciens soldes, anciennes transactions — mais ne sont plus proposés.
     * Voir App\Support\Pays.
     */
    'actifs' => ['TG', 'BJ', 'BF'],

    // code = identifiant interne (mappé vers l'endpoint PayDunya côté service)
    // flow = otp (code requis) · redirect · push   (utilisé seulement en LIVE)
    'methods' => [
        'SN' => [
            ['code' => 'orange-money-senegal', 'name' => 'Orange Money', 'img' => 'orange_money.jpg', 'flow' => 'redirect', 'active' => true],
            ['code' => 'free-money-senegal',   'name' => 'Yas',          'img' => 'yas.jpg',          'flow' => 'push',     'active' => true],
            ['code' => 'expresso-senegal',     'name' => 'Expresso',     'img' => 'expresso.png',     'flow' => 'push',     'active' => true, 'payout_mode' => 'expresso-sn'],
            ['code' => 'wave-senegal',         'name' => 'Wave',         'img' => 'wave.jpg',         'flow' => 'redirect', 'active' => true],
            ['code' => 'wizall-senegal',       'name' => 'Wizall',       'img' => 'wizall.png',       'flow' => 'push',     'active' => true, 'payout_mode' => 'wizall-senegal'],
            ['code' => 'djamo-senegal',        'name' => 'Djamo',        'img' => 'djamo.png',        'flow' => 'redirect', 'active' => true, 'payout_mode' => 'djamo-sn'],
        ],
        'CI' => [
            ['code' => 'orange-money-ci', 'name' => 'Orange Money', 'img' => 'orange_money.jpg', 'flow' => 'otp',      'active' => true, 'ussd' => '#144*82#', 'otp_hint' => 'Orange Money vous envoie un code à usage unique par SMS.'],
            ['code' => 'mtn-ci',          'name' => 'MTN',          'img' => 'mtn.jpg',          'flow' => 'push',     'active' => true],
            ['code' => 'moov-ci',         'name' => 'Moov',         'img' => 'moov.png',         'flow' => 'push',     'active' => true],
            ['code' => 'wave-ci',         'name' => 'Wave',         'img' => 'wave.jpg',         'flow' => 'redirect', 'active' => true],
            ['code' => 'djamo-ci',        'name' => 'Djamo',        'img' => 'djamo.png',        'flow' => 'redirect', 'active' => true],
        ],
        'BJ' => [
            ['code' => 'moov-benin', 'name' => 'Moov', 'img' => 'moov.png', 'flow' => 'push', 'active' => true],
            ['code' => 'mtn-benin',  'name' => 'MTN',  'img' => 'mtn.jpg',  'flow' => 'push', 'active' => true],
            ['code' => 'celtiis-benin', 'name' => 'Celtiis Cash', 'img' => 'celtiis.png', 'flow' => 'push', 'active' => true, 'payout_mode' => 'celtiis-cash'],
        ],
        'BF' => [
            ['code' => 'orange-money-burkina', 'name' => 'Orange Money', 'img' => 'orange_money.jpg', 'flow' => 'otp',  'active' => true, 'ussd' => '*144*4*6*{montant}#', 'otp_hint' => 'Orange Money vous envoie un code à usage unique par SMS. Le montant composé doit être exactement celui du paiement.'],
            ['code' => 'moov-burkina',         'name' => 'Moov',         'img' => 'moov.png',         'flow' => 'push', 'active' => true, 'payout_mode' => 'moov-burkina-faso'],
        ],
        'TG' => [
            ['code' => 't-money-togo', 'name' => 'Yas',  'img' => 'yas.jpg',  'flow' => 'push', 'active' => true],
            ['code' => 'moov-togo',    'name' => 'Moov', 'img' => 'moov.png', 'flow' => 'push', 'active' => true],
        ],
        'ML' => [
            ['code' => 'orange-money-mali', 'name' => 'Orange Money', 'img' => 'orange_money.jpg', 'flow' => 'push', 'active' => true],
            ['code' => 'moov-mali',         'name' => 'Moov',         'img' => 'moov.png',         'flow' => 'push', 'active' => true, 'payout_mode' => 'moov-ml'],
        ],
        'CM' => [
            ['code' => 'mtn-cameroun', 'name' => 'MTN', 'img' => 'mtn.jpg', 'flow' => 'push', 'active' => true],
        ],
    ],
];
