<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Les traces des IA vivent 30 jours, les évaluations 90 jours, les demandes d'argent non confirmées 30 jours. */
class PurgerTracesIA extends Command
{
    protected $signature = 'tchin:traces-purger';

    protected $description = 'Efface les traces des IA de plus de 30 jours et les évaluations de plus de 90 jours';

    public function handle(): int
    {
        $t = DB::table('ia_traces')->where('created_at', '<', now()->subDays(30))->delete();
        $e = DB::table('ia_evals')->where('created_at', '<', now()->subDays(90))->delete();
        $d = DB::table('mcp_demandes')->whereIn('statut', ['attente', 'refuse'])->where('created_at', '<', now()->subDays(30))->delete();
        $this->info($t.' trace(s), '.$e.' évaluation(s), '.$d.' demande(s) non confirmée(s) effacées.');

        return self::SUCCESS;
    }
}
