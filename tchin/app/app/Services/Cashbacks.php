<?php

namespace App\Services;

use App\Mail\DepotReussi;
use App\Models\Cashback;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Le cashback et l'e-mail d'un dépôt réussi (29 sept. 2026, demandé).
 *
 *  - Après CHAQUE dépôt réussi (Mobile Money : Payments::confirm ; crypto :
 *    DepotsCrypto::enregistrerCredit), 1 % du montant arrivé sur le solde revient
 *    au client en « Tchin » (1 Tchin = 1 F : 100 000 F déposés → 1 000 Tchin).
 *    Une crypto compte pour sa valeur en francs au moment du crédit.
 *  - Depuis le 17 oct. 2026, c'est une CARTE À GRATTER dans Cashback : les Tchin
 *    n'arrivent sur la carte cadeau (users.solde_tchin, non retirable) qu'une fois
 *    la carte grattée (self::gratter).
 *  - Un dépôt ne rapporte qu'une fois : l'origine « depot:{id} » est unique.
 *  - Puis l'e-mail « Dépôt réussi » (en plus de la notification), une fois.
 *
 * Rien ici ne doit faire échouer un dépôt : tout est rattrapé et noté.
 */
class Cashbacks
{
    /** 1 % par défaut ; réglage « cashback_depot_taux » (en %) dans l'administration. */
    public const TAUX_DEFAUT = 0.01;

    /** 17 oct. 2026 : 1 000 Tchin = 10 F, soit 100 Tchin pour 1 F. */
    public const TCHIN_PAR_FCFA = 100;

    /** On convertit ses Tchin en argent à partir de 500 F (50 000 Tchin), sans frais. */
    public const MINIMUM_FCFA = 500;

    public static function enFcfa(int $tchin): int
    {
        return intdiv(max(0, $tchin), self::TCHIN_PAR_FCFA);
    }

    /**
     * Convertir des Tchin en argent (17 oct. 2026) : $fcfa francs CFA arrivent sur le solde du
     * pays choisi, sans frais ; $fcfa × 100 Tchin quittent la carte cadeau. Tout ou rien, une
     * seule fois (verrou sur le compte), une ligne scellée au relevé.
     */
    public static function convertir(User $u, string $pays, int $fcfa): array
    {
        if ($fcfa < self::MINIMUM_FCFA) {
            throw new \DomainException('Au moins '.number_format(self::MINIMUM_FCFA, 0, ',', ' ').' F (soit '.number_format(self::MINIMUM_FCFA * self::TCHIN_PAR_FCFA, 0, ',', ' ').' Tchin).');
        }
        if (! in_array($pays, \App\Support\Pays::codesPour($u), true) || ! \App\Support\Pays::actif($pays)) {
            throw new \DomainException('Choisissez un solde d’un pays où Tchin travaille.');
        }
        $tchin = $fcfa * self::TCHIN_PAR_FCFA;

        return DB::transaction(function () use ($u, $pays, $fcfa, $tchin) {
            $pris = User::whereKey($u->id)->where('solde_tchin', '>=', $tchin)->decrement('solde_tchin', $tchin);
            if (! $pris) {
                throw new \DomainException('Pas assez de Tchin sur votre carte cadeau.');
            }
            \App\Models\CountryBalance::firstOrCreate(['user_id' => $u->id, 'country' => $pays], ['balance' => 0])->increment('balance', $fcfa);
            User::whereKey($u->id)->increment('balance', $fcfa);
            $nom = collect(config('operators.countries', []))->firstWhere('code', $pays)['name'] ?? $pays;
            $tx = Transaction::create([
                'user_id'        => $u->id,
                'type'           => 'transfer_in',
                'country'        => $pays,
                'method'         => 'cashback',
                'method_name'    => 'Cashback Tchin',
                'amount'         => $fcfa,
                'fee'            => 0,
                'net'            => $fcfa,
                'customer_name'  => 'Cashback Tchin',
                'status'         => 'completed',
                'env'            => 'live',
                'provider_token' => 'cashback_'.\Illuminate\Support\Str::uuid(),
                'credited'       => true,
                'source'         => 'cashback',
            ]);
            \App\Support\Sceau::sceller($tx->id);
            Cashback::create([
                'user_id'        => $u->id,
                'origine'        => 'conversion:'.$tx->id,
                'transaction_id' => $tx->id,
                'type'           => 'conversion',
                'base_xof'       => $fcfa,
                'taux'           => 0,
                'tchin'          => -$tchin,
                'libelle'        => 'Vers votre solde '.$nom,
                'gratte_le'      => now(),
            ]);

            return ['fcfa' => $fcfa, 'tchin' => $tchin, 'pays' => $pays, 'nom' => $nom,
                'solde' => (int) User::whereKey($u->id)->value('solde_tchin')];
        });
    }

    public static function taux(): float
    {
        $v = Setting::get('cashback_depot_taux');

        return is_numeric($v) ? max(0.0, min(0.2, (float) $v / 100)) : self::TAUX_DEFAUT;
    }

    /** Ce que le dépôt a mis sur le solde, en francs CFA. */
    public static function baseDepot(Transaction $tx): int
    {
        // Crypto : `net` est déjà la valeur en francs du crédit (au cours du moment).
        // Mobile Money : `net` = montant + frais du transfert entre soldes (recharge
        // d'un autre pays) ; seul le montant arrive sur le solde rechargé.
        $net = (int) $tx->net;

        return max(0, ($tx->source === 'crypto') ? $net : $net - (int) ($tx->frais_transfert ?? 0));
    }

    /** Le libellé du gain : « Dépôt · Togo », « Dépôt · TRON ». */
    public static function libelleDepot(Transaction $tx): string
    {
        if ($tx->source === 'crypto') {
            return 'Dépôt · '.($tx->method_name ?: ($tx->crypto_devise ?: 'Crypto'));
        }
        $pays = $tx->destination ?: $tx->country;
        $nom = collect(config('operators.countries', []))->firstWhere('code', $pays)['name'] ?? $pays;

        return 'Dépôt · '.$nom;
    }

    /**
     * Le cashback d'un dépôt réussi : les Tchin gagnés (déjà versés s'il a déjà
     * été traité), null si ce n'est pas un dépôt réussi et réel.
     */
    public static function pourDepot(Transaction $tx): ?int
    {
        if (($tx->type ?? null) !== 'deposit' || $tx->status !== 'completed' || $tx->env !== 'live' || ! $tx->user_id) {
            return null;
        }
        $origine = 'depot:'.$tx->id;
        if (($deja = Cashback::where('origine', $origine)->value('tchin')) !== null) {
            return (int) $deja;
        }
        $base = self::baseDepot($tx);
        $taux = self::taux();
        // 1 % de la valeur du dépôt, en Tchin (100 Tchin = 1 F depuis le 17 oct. 2026).
        $tchin = (int) floor($base * $taux * self::TCHIN_PAR_FCFA + 1e-9);
        if ($tchin <= 0) {
            return 0;
        }
        try {
            DB::transaction(function () use ($tx, $origine, $base, $taux, $tchin) {
                Cashback::create([
                    'user_id'        => $tx->user_id,
                    'origine'        => $origine,
                    'transaction_id' => $tx->id,
                    'type'           => 'depot',
                    'base_xof'       => $base,
                    'taux'           => $taux,
                    'tchin'          => $tchin,
                    'libelle'        => self::libelleDepot($tx),
                    // Une carte à gratter (17 oct. 2026) : rien sur la carte cadeau avant d'avoir gratté.
                    'gratte_le'      => null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return (int) Cashback::where('origine', $origine)->value('tchin'); // versé en même temps ailleurs
        }

        return $tchin;
    }

    /**
     * Gratter une carte : ses Tchin arrivent sur la carte cadeau, une seule fois (même si la
     * page envoie deux fois). Rend les Tchin gagnés, ou null si la carte n'est pas à lui ou déjà grattée.
     */
    public static function gratter(User $u, int $carteId): ?int
    {
        return DB::transaction(function () use ($u, $carteId) {
            $c = Cashback::where('id', $carteId)->where('user_id', $u->id)->lockForUpdate()->first();
            if (! $c || $c->gratte_le) {
                return null;
            }
            $c->forceFill(['gratte_le' => now()])->save();
            User::whereKey($u->id)->increment('solde_tchin', (int) $c->tchin);

            return (int) $c->tchin;
        });
    }

    /** Les Tchin gagnés par ce dépôt (null s'il n'en a pas rapporté). */
    public static function deTransaction(?int $transactionId): ?int
    {
        if (! $transactionId) {
            return null;
        }
        $t = Cashback::where('origine', 'depot:'.$transactionId)->value('tchin');

        return $t === null ? null : (int) $t;
    }

    /** Après un dépôt réussi : le cashback, puis l'e-mail. Jamais bloquant. */
    public static function apresDepot(Transaction $tx): void
    {
        $tchin = null;
        try {
            $tchin = self::pourDepot($tx);
        } catch (\Throwable $e) {
            Log::warning('Cashback dépôt tx#'.$tx->id.' : '.$e->getMessage());
        }

        try {
            $u = $tx->user;
            if (! $u || ! filter_var((string) $u->email, FILTER_VALIDATE_EMAIL) || ! ($u->notif_actives ?? true)) {
                return;
            }
            // Une fois par dépôt, même si ce chemin repasse.
            if (! Cache::add('mail_depot_'.$tx->id, 1, now()->addDays(2))) {
                return;
            }
            Mail::to($u->email)->send(new DepotReussi($tx, (int) ($tchin ?? 0)));
        } catch (\Throwable $e) {
            Log::warning('E-mail dépôt tx#'.$tx->id.' : '.$e->getMessage());
        }
    }
}
