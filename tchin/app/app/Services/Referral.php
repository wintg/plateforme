<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Parrainage v2 (17 oct. 2026, demandé : « qu'ils gagnent et que nous ne perdions pas ») :
 * TOUT se paie sur la MARGE réelle de Tchin (frais Tchin - coût du réseau), jamais au-delà.
 *  - Le parrain touche une part de la marge de chaque opération de ses filleuls, à vie,
 *    selon son palier (filleuls actifs sur 30 jours) : Bronze 30 %, Argent 35 %, Or 40 %.
 *  - Le filleul reçoit 10 % de la marge de ses opérations pendant 90 jours, en cartes
 *    Cashback à gratter (Tchin, comme le cashback des dépôts).
 *  => Tchin garde toujours au moins 50 % de sa marge ; marge nulle = personne ne touche rien.
 *  - Les encaissements offerts au filleul (ancienne règle, qui coûtait les frais PayDunya)
 *    sont arrêtés : free_payins = free_api_payouts = 0.
 *
 * Ancienne description :
 * Règles :
 *  - Un marchand PARRAINÉ ne paie AUCUN frais Tchin sur ses N premiers encaissements
 *    (config paydunya_fees.free_payins) : il reçoit exactement le montant payé.
 *  - Ensuite, sur chaque encaissement, Tchin prélève ses frais. PayDunya se sert dedans ;
 *    ce qu'il reste (la marge) est partagé : 1/3 au parrain, 2/3 à Tchin.
 *  - En crypto : frais 1 %, dont 0,30 % au parrain et 0,70 % à Tchin.
 *
 * Sécurité : idempotent (1 commission max par transaction, contrainte unique en base),
 * verrouillage de ligne, montants jamais négatifs, aucune exception propagée au paiement.
 */
class Referral
{
    /** Encaissements « client » — servent au compteur des transactions offertes. */
    protected const PAYIN_TYPES = ['payment', 'payin'];

    /**
     * Transactions sur lesquelles le parrain est rémunéré.
     * On y ajoute la recharge (deposit) et le retrait (payout) : Tchin y prélève
     * aussi des frais, donc le parrain touche sa part.
     * Invisible pour le marchand — et le filleul n'a AUCUNE réduction sur ces
     * opérations : les transactions offertes ne concernent que les encaissements.
     */
    protected const COMMISSION_TYPES = ['payment', 'payin', 'deposit', 'payout'];

    /** Les paliers du parrain : [filleuls actifs à partir de, nom, part de la marge]. */
    public const PALIERS = [[0, 'Bronze', 0.30], [5, 'Argent', 0.35], [20, 'Or', 0.40]];

    /** La part du filleul (en cartes Cashback) et pendant combien de jours après son lien. */
    public const PART_FILLEUL = 0.10;

    public const JOURS_FILLEUL = 90;

    /** En crypto, on ne compte que la moitié des frais comme marge (frais de réseau pour regrouper les fonds). */
    public const MARGE_CRYPTO = 0.5;

    /** Filleuls actifs : au moins une opération réelle réussie ces 30 derniers jours. */
    public static function filleulsActifs(int $parrainId): int
    {
        return (int) User::where('referred_by', $parrainId)
            ->whereExists(fn ($q) => $q->from('transactions')->whereColumn('transactions.user_id', 'users.id')
                ->where('status', 'completed')->where('env', 'live')->where('created_at', '>=', now()->subDays(30)))
            ->count();
    }

    /** Le palier d'un parrain : nom, part, actifs, et le suivant (nom, part, combien il en manque). */
    public static function palier(int $parrainId): array
    {
        $actifs = self::filleulsActifs($parrainId);
        $i = 0;
        foreach (self::PALIERS as $k => $p) {
            if ($actifs >= $p[0]) {
                $i = $k;
            }
        }
        $suivant = self::PALIERS[$i + 1] ?? null;

        return [
            'rang' => $i, 'nom' => self::PALIERS[$i][1], 'part' => self::PALIERS[$i][2], 'actifs' => $actifs,
            'suivant' => $suivant ? ['nom' => $suivant[1], 'part' => $suivant[2], 'manque' => $suivant[0] - $actifs] : null,
        ];
    }

    /** Le filleul est-il encore dans ses 90 jours de bienvenue ? */
    public static function bienvenueActive(?User $u): bool
    {
        return self::hasParrain($u) && $u->parraine_le && $u->parraine_le->gt(now()->subDays(self::JOURS_FILLEUL));
    }

    /** Relier un filleul à son parrain (une seule fois). Rend un message d'erreur, ou null si c'est fait. */
    public static function lier(User $filleul, User $parrain): ?string
    {
        if ($filleul->referred_by) {
            return 'Vous avez déjà un parrain : impossible de le changer.';
        }
        if ($parrain->id === $filleul->id) {
            return 'Vous ne pouvez pas utiliser votre propre code.';
        }
        // Pas de boucle : le parrain ne peut pas être son propre filleul.
        if ((int) $parrain->referred_by === (int) $filleul->id) {
            return 'Ce compte est déjà votre filleul.';
        }
        $filleul->forceFill(['referred_by' => $parrain->id, 'parraine_le' => now()])->save();

        return null;
    }

    /** Le marchand est-il parrainé ? */
    public static function hasParrain(?User $u): bool
    {
        return $u && $u->referred_by && $u->referred_by !== $u->id;
    }

    /** Nombre d'encaissements déjà encaissés (confirmés) par le marchand. */
    public static function payinCount(int $userId): int
    {
        return (int) Transaction::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('env', 'live')   // les essais ne consomment pas les opérations offertes
            ->where(function ($q) {
                $q->whereIn('type', self::PAYIN_TYPES)->orWhereNull('type');
            })
            ->count();
    }

    /**
     * Cet encaissement est-il offert (0 % de frais Tchin) ?
     * Vrai seulement pour un marchand parrainé, sur ses N premiers encaissements.
     */
    public static function payinIsFree(?User $u): bool
    {
        if (! self::hasParrain($u)) {
            return false;
        }

        return self::payinCount($u->id) < (int) config('paydunya_fees.free_payins', 10);
    }

    /** Nombre de décaissements PAR API déjà effectués (confirmés) par le marchand. */
    public static function apiPayoutCount(int $userId): int
    {
        return (int) Transaction::where('user_id', $userId)
            ->where('type', 'payout')
            ->where('source', 'api')
            ->where('env', 'live')
            ->whereIn('status', ['completed', 'pending'])
            ->count();
    }

    /**
     * Ce décaissement PAR API est-il offert (0 % de frais Tchin) ?
     * Vrai seulement pour un marchand parrainé, sur ses N premiers décaissements API.
     * Le retrait depuis le tableau de bord n'est JAMAIS offert.
     */
    public static function apiPayoutIsFree(?User $u): bool
    {
        if (! self::hasParrain($u)) {
            return false;
        }

        return self::apiPayoutCount($u->id) < (int) config('paydunya_fees.free_api_payouts', 10);
    }
    /** Taux prélevé par PayDunya pour ce pays / moyen de paiement. */
    public static function providerRate(?string $country, ?string $method, int $monthlyVolume): float
    {
        $group = config('paydunya_fees.method_group.'.$method)
            ?? config('paydunya_fees.country_group.'.strtoupper((string) $country))
            ?? 'STD';

        $tiers = config('paydunya_fees.groups.'.$group, config('paydunya_fees.groups.STD'));

        foreach ($tiers as [$max, $rate]) {
            if ($max === null || $monthlyVolume < $max) {
                return (float) $rate;
            }
        }

        return (float) end($tiers)[1];
    }

    /** Taux prélevé par PayDunya sur un décaissement (retrait) pour ce pays. */
    public static function providerPayoutRate(?string $country, ?string $method, int $monthlyVolume): float
    {
        $group = config('paydunya_fees.payout_method_group.'.$method)
            ?? config('paydunya_fees.payout_country_group.'.strtoupper((string) $country))
            ?? 'STD';
        $tiers = config('paydunya_fees.payout_groups.'.$group, config('paydunya_fees.payout_groups.STD', [[null, 0.0225]]));

        foreach ($tiers as [$max, $rate]) {
            if ($max === null || $monthlyVolume < $max) {
                return (float) $rate;
            }
        }

        return (float) end($tiers)[1];
    }
    /**
     * Verse la commission au parrain du marchand pour une transaction confirmée.
     * Ne fait rien si : pas de parrain, transaction non éligible, ou déjà commissionnée.
     */
    public static function award(Transaction $tx): void
    {
        try {
            // Éligibilité de base
            if (! $tx || $tx->status !== 'completed' || ($tx->env ?? 'live') !== 'live') {
                return;
            }
            $type = $tx->type ?: 'payment';
            if (! in_array($type, self::COMMISSION_TYPES, true)) {
                return;
            }

            $merchant = $tx->user;
            if (! self::hasParrain($merchant)) {
                return;
            }
            $parrain = User::find($merchant->referred_by);
            if (! $parrain || $parrain->id === $merchant->id) {
                return;
            }

            $tchinFee = max(0, (int) $tx->fee);
            if ($tchinFee <= 0) {
                return; // encaissement offert (ou sans frais) : rien à partager
            }

            $isCrypto = str_starts_with((string) $tx->method, 'crypto');

            if ($isCrypto) {
                // Crypto : pas de PayDunya, mais des frais de réseau pour regrouper les fonds.
                $providerFee = $tchinFee - (int) floor($tchinFee * self::MARGE_CRYPTO);
                $margin = $tchinFee - $providerFee;
            } elseif ($type === 'payout') {
                // Retrait : marge = frais Tchin - frais de décaissement PayDunya.
                $volume = FeeSchedule::monthlyPayoutVolume($merchant->id);
                $rate = self::providerPayoutRate($tx->country, $tx->method, $volume);
                $providerFee = (int) round(((int) $tx->amount) * $rate);
                $margin = $tchinFee - $providerFee;
            } else {
                // Marge réelle = frais Tchin - frais PayDunya.
                $volume = FeeSchedule::monthlyPayinVolume($merchant->id);
                $rate = self::providerRate($tx->country, $tx->method, $volume);
                $providerFee = (int) round(((int) $tx->amount) * $rate);
                $margin = $tchinFee - $providerFee;
            }
            if ($margin <= 0) {
                return; // pas de marge : personne ne touche rien, Tchin ne perd rien
            }

            // La part du parrain selon son palier ; celle du filleul pendant ses 90 jours.
            $palier = self::palier($parrain->id);
            $commission = (int) floor($margin * $palier['part']);
            $bonusFcfa = self::bienvenueActive($merchant) ? (int) floor($margin * self::PART_FILLEUL) : 0;

            // Jamais plus que la marge à eux deux.
            $commission = max(0, min($commission, $margin - $bonusFcfa));
            if ($commission <= 0 && $bonusFcfa <= 0) {
                return;
            }

            DB::transaction(function () use ($tx, $parrain, $merchant, $commission, $bonusFcfa, $tchinFee, $providerFee, $margin, $isCrypto) {
                // Garde-fou anti double-versement (contrainte unique + verrou)
                $already = DB::table('referral_commissions')->where('transaction_id', $tx->id)->lockForUpdate()->exists();
                if ($already) {
                    return;
                }

                DB::table('referral_commissions')->insert([
                    'transaction_id' => $tx->id,
                    'parrain_id'     => $parrain->id,
                    'filleul_id'     => $merchant->id,
                    'kind'           => $isCrypto ? 'crypto' : 'momo',
                    'amount'         => $commission,
                    'tchin_fee'      => $tchinFee,
                    'provider_fee'   => $providerFee,
                    'margin'         => $margin,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                // Depuis le 17 oct. 2026, tous les gains (crypto compris) sont en francs, dans un seul solde.
                if ($commission > 0) {
                    User::where('id', $parrain->id)->increment('referral_balance_momo', $commission);
                }

                // Le cadeau du filleul : une carte Cashback à gratter (100 Tchin = 1 F).
                if ($bonusFcfa > 0) {
                    \App\Models\Cashback::create([
                        'user_id'        => $merchant->id,
                        'origine'        => 'parrainage:'.$tx->id,
                        'transaction_id' => $tx->id,
                        'type'           => 'parrainage',
                        'base_xof'       => (int) $tx->amount,
                        'taux'           => self::PART_FILLEUL,
                        'tchin'          => $bonusFcfa * \App\Services\Cashbacks::TCHIN_PAR_FCFA,
                        'libelle'        => 'Bienvenue · parrainage',
                        'gratte_le'      => null,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            // Une commission ne doit JAMAIS faire échouer un paiement.
            Log::error('Commission parrainage: '.$e->getMessage(), ['tx' => $tx->id ?? null]);
        }
    }
}
