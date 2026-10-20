<?php

namespace App\Support;

/**
 * Le numéro qui paie est-il bien un numéro du réseau choisi ? (26 sept. 2026)
 *
 * Plan de numérotation mobile par pays : longueur du numéro national (sans
 * l'indicatif, le 0 initial de CI, BJ, BF en fait partie), préfixes des
 * opérateurs, préfixes des téléphones fixes. Sources : plans de numérotation
 * UIT par pays, ARCEP Bénin / Togo / Burkina, ART Cameroun, Wikipédia,
 * libphonenumber (Google), listes Libon — relevés le 26 sept. 2026.
 *
 * On ne BLOQUE que ce qui est sûr :
 *   - le mauvais nombre de chiffres, un numéro de fixe ;
 *   - le numéro d'un autre opérateur, SEULEMENT là où la portabilité n'existe
 *     pas (Mali, Burkina, Cameroun) et pour un portefeuille lié à sa puce.
 * Ailleurs, un numéro a pu changer d'opérateur en gardant son préfixe
 * (portabilité : Togo, Bénin, Côte d'Ivoire, Sénégal) : on AVERTIT seulement.
 *
 * `libres` : les portefeuilles ouverts aux numéros de tous les opérateurs
 * (Wave, Djamo, Wizall ; Orange Money SN/CI/BF ; Yas SN ; les trois du Bénin,
 * interconnectés par l'ARCEP).
 */
class NumerosMobile
{
    public const PLAN = [
        'TG' => [
            'longueur' => 8, 'portabilite' => true,
            'fixes' => ['22', '23', '24', '25', '26', '27'],
            'operateurs' => [
                't-money-togo' => ['nom' => 'Yas', 'prefixes' => ['70', '71', '72', '73', '90', '91', '92', '93']],
                'moov-togo'    => ['nom' => 'Moov', 'prefixes' => ['78', '79', '96', '97', '98', '99']],
            ],
            'autres' => [],
            'libres' => [],
        ],
        'BJ' => [
            'longueur' => 10, 'portabilite' => true,
            'fixes' => ['0120', '0121', '0122', '0123', '0124'],
            'operateurs' => [
                'mtn-benin'     => ['nom' => 'MTN', 'prefixes' => ['0142', '0146', '0150', '0151', '0152', '0153', '0154', '0156', '0157', '0159', '0161', '0162', '0166', '0167', '0169', '0190', '0191', '0196', '0197']],
                'moov-benin'    => ['nom' => 'Moov', 'prefixes' => ['0145', '0155', '0158', '0160', '0163', '0164', '0165', '0168', '0194', '0195', '0198', '0199']],
                'celtiis-benin' => ['nom' => 'Celtiis', 'prefixes' => ['0128', '0129', '0140', '0141', '0143', '0144', '0147', '0148', '0149', '0192', '0193']],
            ],
            'autres' => [],
            'libres' => ['mtn-benin', 'moov-benin', 'celtiis-benin'],
        ],
        'ML' => [
            'longueur' => 8, 'portabilite' => false,
            'fixes' => ['20', '21', '40', '44'],
            'operateurs' => [
                'orange-money-mali' => ['nom' => 'Orange', 'prefixes' => ['70', '71', '72', '73', '74', '75', '76', '77', '78', '79', '82', '83', '84', '85', '90', '91', '92', '93', '94']],
                'moov-mali'         => ['nom' => 'Moov', 'prefixes' => ['60', '61', '62', '63', '64', '65', '66', '67', '68', '69', '89', '95', '96', '97', '98', '99']],
            ],
            'autres' => ['Telecel' => ['50', '51', '52', '53']],
            'libres' => [],
        ],
        'SN' => [
            'longueur' => 9, 'portabilite' => true,
            'fixes' => ['30', '32', '33', '36', '39'],
            'operateurs' => [
                'orange-money-senegal' => ['nom' => 'Orange', 'prefixes' => ['71', '77', '78']],
                'free-money-senegal'   => ['nom' => 'Yas', 'prefixes' => ['76']],
            ],
            'autres' => ['Expresso' => ['70'], 'Promobile' => ['75'], 'Hayo' => ['72'], 'ADIE' => ['79']],
            'libres' => ['orange-money-senegal', 'free-money-senegal', 'wave-senegal', 'wizall-senegal', 'djamo-senegal'],
        ],
        'CI' => [
            'longueur' => 10, 'portabilite' => true,
            'fixes' => ['21', '25', '27'],
            'operateurs' => [
                'orange-money-ci' => ['nom' => 'Orange', 'prefixes' => ['07']],
                'mtn-ci'          => ['nom' => 'MTN', 'prefixes' => ['05']],
                'moov-ci'         => ['nom' => 'Moov', 'prefixes' => ['01']],
            ],
            'autres' => [],
            'libres' => ['orange-money-ci', 'wave-ci', 'djamo-ci'],
        ],
        'BF' => [
            'longueur' => 8, 'portabilite' => false,
            'fixes' => ['20', '24', '25'],
            'operateurs' => [
                'orange-money-burkina' => ['nom' => 'Orange', 'prefixes' => ['04', '05', '06', '07', '44', '45', '46', '54', '55', '56', '57', '64', '65', '66', '67', '74', '75', '76', '77']],
                'moov-burkina'         => ['nom' => 'Moov', 'prefixes' => ['01', '02', '03', '50', '51', '52', '53', '60', '61', '62', '63', '70', '71', '72', '73']],
            ],
            'autres' => ['Telecel' => ['58', '68', '69', '78', '79']],
            'libres' => ['orange-money-burkina'],
        ],
        'CM' => [
            'longueur' => 9, 'portabilite' => false,
            'fixes' => ['222', '233'],
            'operateurs' => [
                'mtn-cameroun' => ['nom' => 'MTN', 'prefixes' => ['650', '651', '652', '653', '654', '67', '680', '681', '682', '683']],
            ],
            'autres' => [
                'Orange'  => ['640', '641', '642', '655', '656', '657', '658', '659', '686', '687', '688', '689', '69'],
                'Nexttel' => ['66', '684', '685'],
                'Camtel'  => ['62', '242', '243'],
            ],
            'libres' => [],
        ],
    ];

    /** Le numéro national : chiffres seulement, sans « 00 » + indicatif ni indicatif en tête. */
    public static function national(string $pays, string $numero): string
    {
        $chiffres = (string) preg_replace('/\D/', '', $numero);
        $indicatif = (string) preg_replace('/\D/', '', (string) (collect(config('operators.countries', []))->firstWhere('code', $pays)['dial'] ?? ''));
        $longueur = self::PLAN[$pays]['longueur'] ?? null;
        if ($indicatif !== '' && str_starts_with($chiffres, '00'.$indicatif)) {
            $chiffres = substr($chiffres, 2 + strlen($indicatif));
        } elseif ($indicatif !== '' && $longueur && str_starts_with($chiffres, $indicatif) && strlen($chiffres) > $longueur) {
            $chiffres = substr($chiffres, strlen($indicatif));
        }
        // Bénin : un ancien numéro à 8 chiffres prend « 01 » devant (depuis le 30/11/2024).
        if ($pays === 'BJ' && strlen($chiffres) === 8) {
            $chiffres = '01'.$chiffres;
        }

        return $chiffres;
    }

    /**
     * ['ok' => true (numéro de ce réseau) | false (sûrement pas : refusé) | null
     * (on ne peut pas l'affirmer : avertissement), 'message' => ?string].
     */
    public static function verifier(string $pays, string $methode, string $numero): array
    {
        $plan = self::PLAN[$pays] ?? null;
        if (! $plan) {
            return ['ok' => null, 'message' => null];
        }
        $n = self::national($pays, $numero);
        $commence = fn (array $prefixes) => (bool) array_filter($prefixes, fn ($p) => str_starts_with($n, (string) $p));

        if (strlen($n) !== $plan['longueur']) {
            return ['ok' => false, 'message' => 'Le numéro doit avoir '.$plan['longueur'].' chiffres, sans l’indicatif.'];
        }
        if ($commence($plan['fixes'] ?? [])) {
            return ['ok' => false, 'message' => 'C’est un numéro de téléphone fixe, pas un numéro Mobile Money.'];
        }
        if (in_array($methode, $plan['libres'] ?? [], true)) {
            return ['ok' => true, 'message' => null];
        }
        $op = $plan['operateurs'][$methode] ?? null;
        if (! $op) {
            return ['ok' => null, 'message' => null];
        }
        if ($commence($op['prefixes'])) {
            return ['ok' => true, 'message' => null];
        }
        $autres = [];
        foreach ($plan['operateurs'] as $code => $o) {
            if ($code !== $methode && $o['nom'] !== $op['nom']) {
                $autres[$o['nom']] = $o['prefixes'];
            }
        }
        foreach (($plan['autres'] ?? []) + $autres as $nom => $prefixes) {
            if ($commence($prefixes)) {
                return $plan['portabilite']
                    ? ['ok' => null, 'message' => 'Ce numéro semble être un numéro '.$nom.'. S’il n’est pas passé chez '.$op['nom'].', le paiement échouera.']
                    : ['ok' => false, 'message' => 'Ce numéro est un numéro '.$nom.', pas '.$op['nom'].'.'];
            }
        }

        return ['ok' => null, 'message' => 'Vérifiez que c’est bien un numéro '.$op['nom'].'.'];
    }
}
