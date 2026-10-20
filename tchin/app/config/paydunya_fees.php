<?php

/*
 | Frais PRÉLEVÉS PAR PAYDUNYA sur nos encaissements (source : grille « FRAIS PAYIN »).
 | Sert à calculer notre marge réelle : marge = frais Tchin − frais PayDunya.
 | Paliers = volume mensuel du compte : [plafond_exclusif (null = au-delà), taux].
 */

return [

    'groups' => [
        // Bénin : Moov, MTN MoMo, Celtiis
        'BJ' => [[10_000_000, 0.0175], [100_000_000, 0.0150], [null, 0.0125]],

        // Sénégal (OM, Mixx, E-Money, Wizall, Wave), Burkina, Côte d'Ivoire, Togo
        'STD' => [[10_000_000, 0.0225], [100_000_000, 0.0220], [null, 0.0215]],

        // Cameroun & Mali : absents de la grille PayDunya -> on applique le taux LE PLUS ELEVE (prudent)
        'MAX' => [[null, 0.0225]],

        // Djamo (CI + SN)
        'DJAMO' => [[10_000_000, 0.0200], [100_000_000, 0.0175], [null, 0.0150]],
    ],

    // Un moyen de paiement peut forcer son groupe (prioritaire sur le pays)
    'method_group' => [
        'djamo-ci'      => 'DJAMO',
        'djamo-senegal' => 'DJAMO',
    ],

    // Pays ayant leur propre grille ; les autres tombent sur STD
    'country_group' => [
        'BJ' => 'BJ',
        'CM' => 'MAX',
        'ML' => 'MAX',
    ],

    /*
     | CRYPTO : nous encaissons 2 % au total (1 % jusqu'au 25 sept. 2026).
     | Le parrain touche 0,30 % (du montant), Tchin garde le reste.
     | Les frais appliqués viennent des moyens de paiement « tron » (payin_fee,
     | payout_fee) ; ce taux n'est qu'un repli.
     */
    'crypto' => [
        'rate'         => 0.020,
        'parrain_rate' => 0.003,
        'rate_ttl'     => 300,      // secondes de cache du taux USDT
        'fallback_xof' => 600,      // repli si toutes les sources tombent
        'network'      => 'TRON',   // USDT TRC-20 uniquement pour l'instant
    ],

    /*
     | PARRAINAGE (Mobile Money) : sur la marge réelle (frais Tchin − frais PayDunya),
     | le parrain touche 1/3, Tchin garde 2/3.
     */
    /*
     | Frais PRÉLEVÉS PAR PAYDUNYA sur nos DÉCAISSEMENTS (source : grille « FRAIS PAYOUT »).
     | Paliers = volume mensuel de décaissement : [plafond_exclusif (null = au-delà), taux].
     */
    'payout_groups' => [
        // Bénin : Moov, MTN MoMo, Celtiis
        'BJ' => [[10_000_000, 0.0150], [100_000_000, 0.0125], [null, 0.0080]],

        // Burkina, Côte d'Ivoire, Togo, Mali
        'STD' => [[10_000_000, 0.0200], [100_000_000, 0.0180], [null, 0.0150]],

        // Sénégal (OM, Mixx, E-Money, Wizall, Wave)
        'SN' => [[10_000_000, 0.0200], [100_000_000, 0.0195], [null, 0.0190]],

        // Djamo (CI + SN)
        'DJAMO' => [[10_000_000, 0.0150], [100_000_000, 0.0125], [null, 0.0100]],

        // Cameroun : absent de la grille PayDunya -> taux le plus élevé (prudent)
        'MAX' => [[null, 0.0200]],
    ],

    // Un moyen peut forcer son groupe (prioritaire sur le pays)
    'payout_method_group' => [
        'djamo-ci'      => 'DJAMO',
        'djamo-senegal' => 'DJAMO',
    ],

    // Pays ayant leur propre grille de décaissement ; les autres tombent sur STD.
    'payout_country_group' => [
        'BJ' => 'BJ',
        'SN' => 'SN',
        'CM' => 'MAX',
    ],
    'referral_share' => 1 / 3,

    // Nombre d'encaissements offerts (0 % de frais Tchin) pour un marchand parrainé.
    'free_payins' => 0, // parrainage v2 (17 oct. 2026) : plus d'encaissements offerts, tout se paie sur la marge

    // Nombre de décaissements PAR API offerts au marchand parrainé.
    // (Le retrait de son propre solde depuis le tableau de bord n'est jamais offert.)
    'free_api_payouts' => 0,
];
