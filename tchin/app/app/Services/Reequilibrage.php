<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Rassemble de quoi payer un retrait quand un seul solde pays n'y suffit pas.
 *
 * Les six pays de l'UEMOA partagent le franc CFA ouest-africain : l'argent y
 * circule sans conversion. Le Cameroun, lui, est en franc CFA d'Afrique
 * centrale et ne partage avec personne.
 *
 * Chaque rapatriement est un transfert entre soldes du marchand, facturé au
 * même taux que s'il l'avait demandé lui-même — parce que c'est exactement le
 * même mouvement chez le fournisseur, et qu'il coûte la même chose.
 */
class Reequilibrage
{
    public function __construct(protected Paydunya $paydunya) {}

    public static function taux(): float
    {
        // Le tarif réglé dans l'admin (« Moyens de paiement »), en % : le même que « Déplacer ».
        return \App\Support\Tarifs::transfertSoldes() / 100;
    }

    /** Les pays qui partagent la monnaie de celui-ci, lui excepté. */
    public static function memeZone(string $pays): array
    {
        $xaf = (array) config('tchin.xaf_countries', ['CM']);
        $ici = in_array($pays, $xaf, true);

        return collect(config('operators.countries', []))
            ->pluck('code')
            ->filter(fn ($c) => $c !== $pays && in_array($c, $xaf, true) === $ici)
            ->values()->all();
    }

    /**
     * Ce que le marchand peut réunir sur ce pays, une fois les frais déduits.
     *
     * Sert à afficher un plafond honnête avant même qu'il tente le retrait.
     */
    public static function disponible(User $u, string $pays): int
    {
        $soldes = CountryBalance::where('user_id', $u->id)->pluck('balance', 'country');
        $total  = (int) ($soldes[$pays] ?? 0);

        foreach (self::memeZone($pays) as $autre) {
            $brut = (int) ($soldes[$autre] ?? 0);
            $total += (int) floor($brut * (1 - self::taux()));   // ce qui survivrait au transfert
        }

        return $total;
    }

    /**
     * Amène le montant manquant sur le solde du pays visé.
     *
     * @return array{ok:bool, message:?string, deplace:int, frais:int, mouvements:array}
     */
    public function rassembler(User $u, string $pays, int $montant): array
    {
        $vide = ['ok' => true, 'message' => null, 'deplace' => 0, 'frais' => 0, 'mouvements' => []];

        $solde = (int) (CountryBalance::where('user_id', $u->id)->where('country', $pays)->value('balance') ?? 0);
        $manque = $montant - $solde;
        if ($manque <= 0) {
            return $vide;   // le pays se suffit à lui-même
        }

        $comptes = (array) config('tchin.paydunya_accounts', []);
        if (empty($comptes[$pays])) {
            return ['ok' => false, 'message' => 'Pays non pris en charge.', 'deplace' => 0, 'frais' => 0, 'mouvements' => []];
        }

        // Les soldes les plus garnis d'abord : moins de mouvements, moins de frais.
        $sources = CountryBalance::where('user_id', $u->id)
            ->whereIn('country', self::memeZone($pays))
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->get();

        $mouvements = []; $fraisTotal = 0; $deplace = 0;

        foreach ($sources as $src) {
            if ($manque <= 0) {
                break;
            }
            if (empty($comptes[$src->country])) {
                continue;
            }

            // Pour faire ARRIVER « manque », il faut en prélever davantage :
            // les frais se retiennent au passage.
            $brutVoulu = (int) ceil($manque / (1 - self::taux()));
            $brut      = min((int) $src->balance, $brutVoulu);
            if ($brut < 1) {
                continue;
            }

            $frais = (int) round($brut * self::taux());
            $net   = $brut - $frais;
            if ($net < 1) {
                continue;
            }

            // Réservation atomique sur la source, comme partout ailleurs.
            $reserve = CountryBalance::where('user_id', $u->id)
                ->where('country', $src->country)
                ->where('balance', '>=', $brut)
                ->decrement('balance', $brut);
            if (! $reserve) {
                continue;   // quelqu'un est passé avant : on essaie le solde suivant
            }

            $pd = $this->paydunya->accountTransfer($comptes[$src->country], $comptes[$pays], $brut, url('/api/paydunya/ipn'));

            if (! ($pd['ok'] ?? false)) {
                CountryBalance::where('user_id', $u->id)->where('country', $src->country)->increment('balance', $brut);
                Log::warning('Rééquilibrage '.$src->country.' → '.$pays.' refusé : '.($pd['error'] ?? '?'));
                continue;   // ce pays ne répond pas, on tente le suivant
            }

            DB::transaction(function () use ($u, $src, $pays, $brut, $frais, $net, $pd) {
                CountryBalance::firstOrCreate(['user_id' => $u->id, 'country' => $pays], ['balance' => 0])
                    ->increment('balance', $net);
                $u->decrement('balance', $frais);

                Transaction::create([
                    'user_id'        => $u->id,
                    'type'           => 'transfer',
                    'country'        => $src->country,
                    'method'         => 'transfer-'.strtolower($pays),
                    'method_name'    => 'Transfert '.$src->country.' → '.$pays,
                    'amount'         => $brut,
                    'fee'            => $frais,
                    'net'            => $net,
                    'status'         => ($pd['status'] ?? 'success') === 'pending' ? 'pending' : 'completed',
                    'env'            => 'live',
                    'provider_token' => $pd['token'] ?? ('rbl_'.Str::lower(Str::random(14))),
                    'credited'       => true,
                    'source'         => 'reequilibrage',
                ]);
            });

            $mouvements[] = $src->country.' → '.$pays.' : '.number_format($net, 0, ',', ' ').' FCFA';
            $fraisTotal  += $frais;
            $deplace     += $net;
            $manque      -= $net;
        }

        if ($manque > 0) {
            return ['ok' => false, 'deplace' => $deplace, 'frais' => $fraisTotal, 'mouvements' => $mouvements,
                    'message' => 'Solde insuffisant, même en réunissant vos autres soldes de la zone.'];
        }

        return ['ok' => true, 'message' => null, 'deplace' => $deplace, 'frais' => $fraisTotal, 'mouvements' => $mouvements];
    }
}
