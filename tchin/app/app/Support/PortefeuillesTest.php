<?php

namespace App\Support;

/**
 * Les portefeuilles test crypto (18 oct. 2026) : des adresses au bon format, une par réseau, à
 * utiliser SEULEMENT en mode test (liens de retrait en test, essais). Ce sont des adresses
 * « trou noir » connues de chaque réseau : personne n'en a la clé. En réel, elles sont REFUSÉES
 * (estTest) : de l'argent envoyé là serait perdu.
 */
class PortefeuillesTest
{
    public const ADRESSES = [
        'USDT' => ['reseau' => 'TRON (TRC-20)', 'adresse' => 'T9yD14Nj9j7xAB4dbGeiX9h8unkKHxuWwb'],
        'TRX'  => ['reseau' => 'TRON', 'adresse' => 'T9yD14Nj9j7xAB4dbGeiX9h8unkKHxuWwb'],
        'BNB'  => ['reseau' => 'BNB Smart Chain', 'adresse' => '0x000000000000000000000000000000000000dEaD'],
        'SOL'  => ['reseau' => 'Solana', 'adresse' => '1nc1nerator11111111111111111111111111111111'],
        'GRAM' => ['reseau' => 'TON', 'adresse' => 'EQAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAM9c'],
    ];

    /** Cette adresse est-elle un portefeuille test (interdit en réel) ? */
    public static function estTest(?string $adresse): bool
    {
        $a = strtolower(trim((string) $adresse));

        return $a !== '' && in_array($a, array_map(fn ($p) => strtolower($p['adresse']), self::ADRESSES), true);
    }

    /** Pour l'affichage : code, réseau, adresse, logo. */
    public static function liste(): array
    {
        return collect(self::ADRESSES)->map(fn ($p, $code) => $p + [
            'code' => $code,
            'logo' => \App\Services\DepotsCrypto::logo($code),
        ])->values()->all();
    }
}
