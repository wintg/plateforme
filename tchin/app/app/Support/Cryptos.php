<?php

namespace App\Support;

use App\Models\User;
use App\Services\Taux;

/**
 * Les cryptos de Tchin — QUATRE, choisies par l'utilisateur le 28 sept. 2026 pour
 * leurs frais très bas (relevés ce jour-là sur chaque réseau) et leurs liens qui
 * ouvrent le portefeuille du client, montant rempli :
 *   - l'USDT sur TRON (TRC-20), la plus utilisée chez nous (≈ 6,4 TRX par envoi) ;
 *   - le TRON (TRX), envoi quasi gratuit ;
 *   - le BNB (BNB Chain, ≈ 0,5 F l'envoi), lien « ethereum:…@56 » (EIP-681) ;
 *   - le SOL (Solana, ≈ 0,35 F l'envoi), lien « solana: » (Solana Pay).
 * Le bitcoin et l'ether ont été retirés (frais trop hauts, et qui varient).
 * Logos : ceux des kits officiels (TRON DAO, Tether, BNB Chain, Solana), posés
 * dans un disque (public_html/images/cryptos).
 *
 * Chaque crypto garde son solde dans sa monnaie (le TRON dans users.solde_trx,
 * crédité par App\Services\DepotsCrypto). Les dépôts et retraits des autres
 * viendront ensuite : leur solde vaut 0 d'ici là (« colonne » vide).
 * L'accueil montre ces soldes sous « Crypto », et leur valeur au cours du moment.
 */
class Cryptos
{
    /** [code => nom, réseau, logo (disque plein), décimales montrées, colonne du solde, lien de paiement]. */
    public const ACTIFS = [
        'USDT' => ['nom' => 'Tether USD', 'reseau' => 'TRC-20', 'logo' => 'images/cryptos/usdt.svg', 'decimales' => 2, 'colonne' => 'solde_usdt', 'lien' => null],
        'TRX'  => ['nom' => 'TRON', 'reseau' => 'TRON', 'logo' => 'images/cryptos/trx.svg', 'decimales' => 2, 'colonne' => 'solde_trx', 'lien' => null],
        'BNB'  => ['nom' => 'BNB', 'reseau' => 'BNB Chain', 'logo' => 'images/cryptos/bnb.svg', 'decimales' => 5, 'colonne' => 'solde_bnb', 'lien' => 'ethereum:'],
        'SOL'  => ['nom' => 'Solana', 'reseau' => 'Solana', 'logo' => 'images/cryptos/sol.svg', 'decimales' => 4, 'colonne' => 'solde_sol', 'lien' => 'solana:'],
        // TON (17 oct. 2026) : dépôt par l'adresse du principal et le commentaire du client.
        // Gram (GRAM), l'ancien Toncoin (renommé le 15 juin 2026) ; le réseau garde le nom TON.
        'GRAM' => ['nom' => 'Gram', 'reseau' => 'TON', 'logo' => 'images/cryptos/gram.svg', 'decimales' => 2, 'colonne' => 'solde_ton', 'lien' => 'ton:'],
    ];

    /** Le solde d'un compte dans une crypto (dans sa monnaie). */
    public static function solde(User $u, string $code): float
    {
        $colonne = self::ACTIFS[$code]['colonne'] ?? null;

        return $colonne ? round((float) $u->{$colonne}, 8) : 0.0;
    }

    /**
     * Pour l'accueil : chaque crypto, son solde et ce que vaut une unité en francs
     * CFA (null si aucun cours n'est connu).
     *
     * @return list<array{code: string, nom: string, reseau: string, logo: string, decimales: int, solde: float, xof: ?float}>
     */
    public static function pour(User $u): array
    {
        $cours = Taux::xofParCryptos();

        return collect(self::ACTIFS)->map(fn ($a, $code) => [
            'code'      => $code,
            'nom'       => $a['nom'],
            'reseau'    => $a['reseau'],
            'logo'      => asset($a['logo']),
            'decimales' => $a['decimales'],
            'solde'     => self::solde($u, $code),
            'xof'       => $cours[$code] ?? null,
        ])->values()->all();
    }
}
