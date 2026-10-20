<?php

namespace App\Console\Commands;

use App\Mail\DebutDeMois;
use App\Models\User;
use App\Services\Diffusion;
use Illuminate\Console\Command;

/**
 * Souhaite un bon début de mois, le 1er au matin.
 *
 * Les noms de mois sont écrits à la main : la locale de l'application n'est
 * pas le français, `format('F')` rendrait « September ».
 */
class EnvoyerDebutDeMois extends Command
{
    protected $signature = 'mail:debut-de-mois {--essai : compte les destinataires sans rien envoyer}';

    protected $description = 'Envoie le message de bon début de mois aux marchands';

    protected const MOIS = [
        1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];

    public function handle(Diffusion $diffusion): int
    {
        $mois   = self::MOIS[(int) now()->format('n')];
        // Pas à ceux qui ont coupé leurs notifications (Paramètres).
        $cibles = User::where('blocked', false)->where('notif_actives', true)->orderBy('id')->get();

        if ($this->option('essai')) {
            $this->info('ESSAI — '.$cibles->count().' destinataire(s) pour « '.$mois.' », rien n\'a été envoyé.');

            return self::SUCCESS;
        }

        [$envoyes, $echecs] = $diffusion->envoyer($cibles, fn (User $u) => new DebutDeMois($u, $mois));
        $this->info($envoyes.' message(s) envoyé(s)'.($echecs ? ', '.$echecs.' échec(s)' : '').'.');

        return self::SUCCESS;
    }
}
