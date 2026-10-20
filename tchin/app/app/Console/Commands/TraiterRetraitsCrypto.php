<?php

namespace App\Console\Commands;

use App\Models\RetraitCrypto;
use App\Services\RetraitsCrypto;
use App\Support\Tron;
use Illuminate\Console\Command;

/**
 * Chaque minute : envoie les retraits TRON qui attendent, confirme ceux qui sont
 * partis (App\Services\RetraitsCrypto).
 *
 *   --portefeuille  l'état du portefeuille principal : adresse, clé, solde.
 *   --annuler=JETON rembourse un retrait qui n'est jamais parti.
 */
class TraiterRetraitsCrypto extends Command
{
    protected $signature = 'crypto:retraits {--portefeuille} {--annuler=}';

    protected $description = 'Envoie et confirme les retraits en TRON';

    public function handle(): int
    {
        if ($this->option('portefeuille')) {
            $principal = \App\Services\DepotsCrypto::portefeuille();
            $sun = $principal ? Tron::solde($principal) : null;
            $this->info('Portefeuille principal : '.($principal ?? 'non réglé'));
            $this->line('Clé : '.(RetraitsCrypto::adresse() ? 'enregistrée et vérifiée' : 'absente — retraits en TRON fermés'));
            $this->line('Solde : '.($sun === null ? '?' : ($sun / Tron::SUN).' TRX'));

            return self::SUCCESS;
        }

        if ($jeton = $this->option('annuler')) {
            $r = RetraitCrypto::where('jeton', $jeton)->first();
            if (! $r || $r->statut !== 'attente' || $r->txid) {
                $this->error('Seul un retrait « attente » sans transaction diffusée peut être annulé ici.');

                return self::FAILURE;
            }
            $fait = $r->devise === 'TRX' ? RetraitsCrypto::rembourser($r, 'annulé par l’équipe') : \App\Services\RetraitsChaines::rembourser($r, 'annulé par l’équipe');
            $this->info($fait ? 'Remboursé.' : 'Rien fait.');

            return self::SUCCESS;
        }

        $b = RetraitsCrypto::traiter();
        if (array_sum($b)) {
            $this->info("Retraits TRON — envoyés : {$b['envoyes']} · confirmés : {$b['confirmes']} · remboursés : {$b['rembourses']}");
        }
        // USDT, BNB, SOL (30 sept. 2026) : à part, une panne de l'un ne gêne pas l'autre.
        try {
            $c = \App\Services\RetraitsChaines::traiter();
            if (array_sum($c)) {
                $this->info("Retraits USDT/BNB/SOL — envoyés : {$c['envoyes']} · confirmés : {$c['confirmes']} · remboursés : {$c['rembourses']}");
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Retraits USDT/BNB/SOL : '.$e->getMessage());
        }

        return self::SUCCESS;
    }
}
