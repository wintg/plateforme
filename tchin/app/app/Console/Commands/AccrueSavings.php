<?php

namespace App\Console\Commands;

use App\Models\SavingsAccount;
use App\Services\Savings;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Les intérêts de l'épargne.
 *
 * Passe chaque nuit : elle compte la journée écoulée (et rattrape les jours
 * manqués si la machine était arrêtée), puis, le premier du mois, verse la
 * partie entière des intérêts courus sur l'épargne.
 */
class AccrueSavings extends Command
{
    protected $signature = 'savings:accrue {--credit : Verser les intérêts courus, quel que soit le jour}';

    protected $description = 'Calcule les intérêts quotidiens de l’épargne et les verse le 1er du mois';

    public function handle(): int
    {
        $hier    = now()->subDay()->startOfDay();
        $comptes = 0;
        $courus  = 0.0;

        SavingsAccount::orderBy('id')->chunkById(200, function ($lot) use ($hier, &$comptes, &$courus) {
            foreach ($lot as $a) {
                $depuis = $a->last_accrued_on
                    ? Carbon::parse($a->last_accrued_on)->startOfDay()
                    : (clone $hier)->subDay();

                $jours = (int) $depuis->diffInDays($hier, false);
                if ($jours <= 0) {
                    continue;
                }

                $interet = $a->balance * Savings::dailyRate() * $jours;

                $a->accrued         = round((float) $a->accrued + $interet, 6);
                $a->last_accrued_on = $hier->toDateString();
                $a->save();

                $comptes++;
                $courus += $interet;
            }
        });

        $this->info(sprintf('%d compte(s) mis à jour, %.2f FCFA d’intérêts courus.', $comptes, $courus));

        if ($this->option('credit') || now()->day === 1) {
            $this->verser();
        }

        return self::SUCCESS;
    }

    /** Versement : les francs entiers passent des intérêts courus au solde. */
    protected function verser(): void
    {
        $verses = 0;
        $lignes = 0;

        SavingsAccount::where('accrued', '>=', 1)->orderBy('id')->chunkById(200, function ($lot) use (&$verses, &$lignes) {
            foreach ($lot as $a) {
                $part = (int) floor((float) $a->accrued);
                if ($part < 1) {
                    continue;
                }

                $a->balance        += $part;
                $a->accrued         = round((float) $a->accrued - $part, 6);
                $a->interest_total += $part;
                $a->save();

                Savings::entry($a, 'interest', $part, 'Intérêts du mois');

                $verses += $part;
                $lignes++;
            }
        });

        $this->info(sprintf('Versement : %d FCFA sur %d compte(s).', $verses, $lignes));
    }
}
