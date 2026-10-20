<?php

namespace App\Console\Commands;

use App\Mail\BonWeekEnd;
use App\Models\User;
use App\Services\Diffusion;
use Illuminate\Console\Command;

/** Souhaite un bon week-end à tous les marchands, le vendredi en soirée. */
class EnvoyerBonWeekEnd extends Command
{
    protected $signature = 'mail:bon-week-end {--essai : compte les destinataires sans rien envoyer}';

    protected $description = 'Envoie le message de bon week-end aux marchands';

    public function handle(Diffusion $diffusion): int
    {
        // Pas à ceux qui ont coupé leurs notifications (Paramètres).
        $cibles = User::where('blocked', false)->where('notif_actives', true)->orderBy('id')->get();

        if ($this->option('essai')) {
            $this->info('ESSAI — '.$cibles->count().' destinataire(s), rien n\'a été envoyé.');

            return self::SUCCESS;
        }

        [$envoyes, $echecs] = $diffusion->envoyer($cibles, fn (User $u) => new BonWeekEnd($u));
        $this->info($envoyes.' message(s) envoyé(s)'.($echecs ? ', '.$echecs.' échec(s)' : '').'.');

        return self::SUCCESS;
    }
}
