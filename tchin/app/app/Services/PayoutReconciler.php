<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Réconcilie les retraits (payout) restés « pending » : PayDunya traite certains
 * décaissements en asynchrone, et aucun callback fiable ne met à jour le statut.
 * On interroge donc PayDunya (disburse/check-status) et on finalise :
 *   - success → completed (débit déjà fait côté dashboard ; débité ici côté API).
 *   - failed  → failed + REMBOURSEMENT du solde si celui-ci avait été débité d'avance.
 */
class PayoutReconciler
{
    public function __construct(protected Paydunya $paydunya) {}

    /** Réconcilie tous les retraits en attente. */
    public function run(int $limit = 300): array
    {
        $rows = Transaction::where('type', 'payout')
            ->where('status', 'pending')
            ->where('env', 'live')
            // Les retraits en TRON et ceux du tableau de bord ont leur propre suivi
            // (App\Services\RetraitsCrypto, App\Services\RetraitsArgent).
            ->where(fn ($q) => $q->whereNull('method')->orWhere('method', '!=', 'crypto-tron'))
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', 'retrait'))
            ->latest('id')->limit($limit)->get();

        $out = ['checked' => 0, 'completed' => 0, 'failed' => 0, 'pending' => 0];
        foreach ($rows as $t) {
            $tok = (string) $t->provider_token;
            // Ignore les jetons locaux (pas de vrai token PayDunya interrogeable).
            if ($tok === '' || strlen($tok) < 10 || str_starts_with($tok, 'wd_') || str_starts_with($tok, 'trf_') || str_starts_with($tok, 'adj_')) {
                continue;
            }
            $out['checked']++;
            $r = $this->reconcileOne($t);
            if (isset($out[$r])) {
                $out[$r]++;
            }
        }

        return $out;
    }

    /** Réconcilie un retrait. Renvoie 'completed' | 'failed' | 'pending'. */
    public function reconcileOne(Transaction $t): string
    {
        $t = $t->fresh();
        if (! $t || $t->status !== 'pending' || ! in_array($t->type, ['payout', 'referral_payout'], true) || $t->method === 'crypto-tron' || $t->source === 'retrait') {
            return 'pending';
        }

        $res = $this->paydunya->disburseStatus($t->provider_token);
        $status = $res['status'] ?? null;

        if ($status === 'success') {
            DB::transaction(function () use ($t) {
                if (! $t->credited && $t->type !== 'referral_payout') {
                    // Chemin API : le solde n'était pas encore débité.
                    if ($t->country) {
                        CountryBalance::firstOrCreate(['user_id' => $t->user_id, 'country' => $t->country], ['balance' => 0])
                            ->decrement('balance', $t->amount);
                    }
                    optional($t->user)->decrement('balance', $t->amount);
                }
                $t->status = 'completed';
                $t->credited = true;
                $t->save();
            });

            // Commission de parrainage (idempotente). Un retrait de GAINS n'en
            // génère pas : ce n'est pas de l'activité marchande.
            if ($t->type === 'payout') {
                Referral::award($t->fresh());
                \App\Services\Payments::webhookPayout($t->fresh());
            }

            return 'completed';
        }

        if ($status === 'failed') {
            DB::transaction(function () use ($t) {
                // On rembourse là où l'argent avait été pris.
                if ($t->credited) {
                    if ($t->type === 'referral_payout') {
                        \App\Models\User::where('id', $t->user_id)->increment('referral_balance_momo', $t->amount);
                    } else {
                        if ($t->country) {
                            CountryBalance::firstOrCreate(['user_id' => $t->user_id, 'country' => $t->country], ['balance' => 0])
                                ->increment('balance', $t->amount);
                        }
                        optional($t->user)->increment('balance', $t->amount);
                    }
                }
                $t->status = 'failed';
                $t->credited = false;
                $t->save();
            });

            if ($t->type === 'payout') {
                \App\Services\Payments::webhookPayout($t->fresh());
            }

            return 'failed';
        }

        return 'pending'; // created / pending : encore en cours
    }
}
