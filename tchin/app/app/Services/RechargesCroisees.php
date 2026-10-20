<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Tarifs;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Recharger un solde depuis un autre pays (26 sept. 2026).
 *
 * Le marchand recharge son solde Togo en payant avec Moov Côte d'Ivoire :
 *  1. le paiement arrive comme une recharge ordinaire sur le solde du pays
 *     d'où il paie (transactions.country) — crédité par Payments::confirm,
 *     inchangé ;
 *  2. ensuite, un transfert entre soldes : d'abord le registre Tchin, tout de
 *     suite et une seule fois (solde source − montant, solde rechargé + montant
 *     − frais de transfert, ligne « Transfert CI → TG » au relevé) ; puis le
 *     même mouvement chez PayDunya, de compte à compte, avec la règle du jeton
 *     (App\Services\TresoreriePaydunya : noté avant la soumission, check-status,
 *     jamais deux fois) — depuis le 27 sept. 2026.
 *
 * Déclenché par la fenêtre du client (DepositController::etat) dès que le
 * paiement est confirmé, et rattrapé chaque minute par recharges:transferer
 * pendant 24 h. Si le solde source n'a plus de quoi (déjà dépensé), rien ne
 * bouge : l'argent reste sur le solde du pays d'où il a payé.
 */
class RechargesCroisees
{
    /** Frais de transfert entre ses soldes, pour ce montant (réglage de l'admin, en %). */
    public static function fraisTransfert(int $montant): int
    {
        return (int) ceil($montant * Tarifs::transfertSoldes() / 100);
    }

    /** Cette recharge attend-elle son transfert ? */
    public static function enAttente(Transaction $d): bool
    {
        return $d->type === 'deposit' && $d->status === 'completed' && $d->credited
            && $d->destination && $d->destination !== $d->country && ! $d->transfere_at;
    }

    public static function transferer(Transaction $depot): bool
    {
        if (! self::enAttente($depot)) {
            return false;
        }
        $verrou = Cache::lock('recharge_transfert_'.$depot->id, 120);
        if (! $verrou->get()) {
            return false; // déjà en cours ailleurs
        }

        try {
            $d = Transaction::find($depot->id);
            if (! $d || ! self::enAttente($d)) {
                return false;
            }
            $comptes = config('tchin.paydunya_accounts', []);
            $de = $d->country;
            $vers = $d->destination;
            if (empty($comptes[$de]) || empty($comptes[$vers])) {
                Log::warning('Recharge #'.$d->id.' : pas de compte PayDunya pour '.$de.' ou '.$vers);

                return false;
            }
            $montant = (int) $d->net;
            $frais = min((int) ($d->frais_transfert ?? 0), $montant);
            $net = $montant - $frais;

            // 1. Le registre, en une fois : le solde rechargé est crédité tout de suite.
            $fait = DB::transaction(function () use ($d, $de, $vers, $montant, $frais, $net) {
                if (! Transaction::whereKey($d->id)->whereNull('transfere_at')->update(['transfere_at' => now()])) {
                    return false; // déjà fait ailleurs
                }
                $reserve = CountryBalance::where('user_id', $d->user_id)->where('country', $de)
                    ->where('balance', '>=', $montant)->decrement('balance', $montant);
                if (! $reserve) {
                    throw new \RuntimeException('solde '.$de.' insuffisant pour le transfert vers '.$vers);
                }
                CountryBalance::firstOrCreate(['user_id' => $d->user_id, 'country' => $vers], ['balance' => 0])
                    ->increment('balance', $net);
                if ($frais > 0) {
                    User::whereKey($d->user_id)->decrement('balance', $frais);
                }
                // Sans avis : le marchand a déjà celui de sa recharge.
                $trf = Transaction::withoutEvents(fn () => Transaction::create([
                    'user_id'        => $d->user_id,
                    'type'           => 'transfer',
                    'country'        => $de,
                    'method'         => 'transfer-'.strtolower($vers),
                    'method_name'    => 'Transfert '.$de.' → '.$vers,
                    'amount'         => $montant,
                    'fee'            => $frais,
                    'net'            => $net,
                    'status'         => 'completed',
                    'env'            => 'live',
                    'provider_token' => 'trf_dep'.$d->id,   // le jeton PayDunya le remplace une fois le transfert fait
                    'credited'       => true,
                    'source'         => 'recharge',
                ]));
                \App\Support\Sceau::sceller($trf->id);

                // 2. Le même mouvement chez PayDunya (ce que le solde rechargé a reçu ; nos frais restent).
                TresoreriePaydunya::creer('recharge:'.$d->id, $de, $vers, $net, $trf->id);

                return true;
            });

            return $fait;
        } catch (\Throwable $e) {
            Log::warning('Recharge #'.$depot->id.' : transfert impossible — '.$e->getMessage());

            return false;
        } finally {
            $verrou->release();
        }
    }

    /** Rattrapage (chaque minute) : les recharges confirmées des dernières 24 h pas encore transférées. */
    public static function rattraper(): int
    {
        $n = 0;
        Transaction::where('type', 'deposit')->where('status', 'completed')->where('credited', true)
            ->whereNotNull('destination')->whereColumn('destination', '!=', 'country')->whereNull('transfere_at')
            ->where('created_at', '>=', now()->subDay())
            ->orderBy('id')->limit(50)->get()
            ->each(function ($d) use (&$n) { self::transferer($d) && $n++; });

        return $n;
    }
}
