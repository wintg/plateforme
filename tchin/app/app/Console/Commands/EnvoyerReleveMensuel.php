<?php

namespace App\Console\Commands;

use App\Mail\ReleveMensuel;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Le relevé du mois passé, le 1er au matin, à ceux qui l'ont activé et qui
 * ont eu au moins une opération : pas de relevé vide.
 */
class EnvoyerReleveMensuel extends Command
{
    protected $signature = 'mail:releve-mensuel
                            {--essai : compte les destinataires sans rien envoyer}
                            {--pour= : l\'adresse d\'un seul compte (essai grandeur nature)}';

    protected $description = 'Envoie le relevé du mois passé aux marchands qui l\'ont activé';

    public function handle(): int
    {
        $requete = User::where('blocked', false)->whereNull('closed_at');
        $requete = $this->option('pour')
            ? $requete->where('email', $this->option('pour'))
            : $requete->where('releve_mensuel', true);

        $envoyes = 0;
        $vides = 0;
        $echecs = 0;

        foreach ($requete->orderBy('id')->cursor() as $user) {
            $releve = ReleveMensuel::calculer($user);
            if (! $releve) {
                $vides++;
                continue;
            }

            if ($this->option('essai')) {
                $envoyes++;
                continue;
            }

            try {
                Mail::to($user->email)->send(new ReleveMensuel($user, $releve));
                $envoyes++;
                sleep(\App\Services\Diffusion::ECART_S); // 10 mails par minute au plus (4 nov. 2026 : port 25 coupé par l'hébergeur au-delà)
            } catch (\Throwable $e) {
                $echecs++;
                Log::warning('Relevé mensuel #'.$user->id.' : '.$e->getMessage());
            }
        }

        $this->info(($this->option('essai') ? 'ESSAI — ' : '').$envoyes.' relevé(s)'
            .($this->option('essai') ? ' à envoyer' : ' envoyé(s)').', '.$vides.' compte(s) sans opération'
            .($echecs ? ', '.$echecs.' échec(s)' : '').'.');

        return self::SUCCESS;
    }
}
