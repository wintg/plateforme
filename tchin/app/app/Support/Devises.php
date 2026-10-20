<?php

namespace App\Support;

use App\Models\User;

/**
 * Les devises qu'un marchand peut choisir (bouton rond en haut de l'accueil) ;
 * `court` est le nom des pilules de la feuille (3 par ligne).
 * Le choix est gardé sur le compte (`users.devise`) pour servir plus tard
 * (affichages, conversions). Les soldes, eux, restent en francs CFA.
 *
 * Le yuan a été ajouté aux devises demandées : la Chine est le premier
 * fournisseur des commerçants d'Afrique de l'Ouest.
 */
class Devises
{
    public const LISTE = [
        'XOF' => ['nom' => 'Franc CFA',        'court' => 'CFA UEMOA', 'zone' => 'Afrique de l’Ouest', 'symbole' => 'CFA'],
        'XAF' => ['nom' => 'Franc CFA',        'court' => 'CFA CEMAC', 'zone' => 'Afrique centrale',   'symbole' => 'CFA'],
        'USD' => ['nom' => 'Dollar américain', 'court' => 'Dollar',    'zone' => 'États-Unis',         'symbole' => '$'],
        'EUR' => ['nom' => 'Euro',             'court' => 'Euro',      'zone' => 'Europe',             'symbole' => '€'],
        'INR' => ['nom' => 'Roupie indienne',  'court' => 'Roupie',    'zone' => 'Inde',               'symbole' => '₹'],
        'CNY' => ['nom' => 'Yuan chinois',     'court' => 'Yuan',      'zone' => 'Chine',              'symbole' => '¥'],
    ];

    /** Les pays du franc CFA d'Afrique centrale (CEMAC) parmi ceux de Tchin. */
    private const PAYS_XAF = ['CM'];

    /**
     * Ce qu'il faut pour afficher un montant (en francs CFA) dans la devise du compte (20 oct. 2026) :
     * le code, le taux du jour (App\Services\Taux), et « cfa » quand on reste en francs CFA.
     */
    public static function pour(?User $user): array
    {
        $code = self::de($user);
        $taux = \App\Services\Taux::depuisXof()['taux'][$code] ?? null;
        $cfa = in_array($code, ['XOF', 'XAF'], true) || ! $taux;

        return ['code' => $code, 'taux' => $cfa ? 1.0 : (float) $taux, 'cfa' => $cfa, 'symbole' => self::LISTE[$code]['symbole'] ?? $code];
    }

    /**
     * Un montant en francs CFA, écrit dans la devise du compte : « 5 000 F », ou « 7,62 € ».
     * Les montants à saisir restent en francs CFA (toutes les opérations se font en CFA) ;
     * ceci sert aux montants affichés (listes, soldes, résultats). Même règle en JS : tchinArgent().
     */
    public static function argent(int|float $xof, ?User $user = null): string
    {
        static $cache = [];
        $user ??= auth()->user();
        $d = $cache[$user?->id ?? 0] ??= self::pour($user);
        if ($d['cfa']) {
            return number_format((int) round($xof), 0, ',', "\u{202F}")."\u{00A0}F";
        }

        return number_format($xof * $d['taux'], 2, ',', "\u{202F}")."\u{00A0}".$d['symbole'];
    }

    /** La devise d'un compte : son choix, sinon celle de son pays. */
    public static function de(?User $user): string
    {
        $choix = $user?->devise;
        if ($choix && isset(self::LISTE[$choix])) {
            return $choix;
        }

        return in_array($user?->country, self::PAYS_XAF, true) ? 'XAF' : 'XOF';
    }
}
