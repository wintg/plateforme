<?php

namespace App\Console\Commands;

use App\Mail\AvisRenouvellement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Envoie un avis d'échéance par le SMTP de Tchin (mail.tchin.tech).
 *
 * Tout est paramétrable : la commande sert pour n'importe quel service à
 * renouveler, pas seulement celui du jour. `--essai` affiche le rendu sans
 * rien expédier — à faire avant chaque envoi réel.
 */
class EnvoyerAvisRenouvellement extends Command
{
    protected $signature = 'mail:avis-renouvellement
        {email : adresse du destinataire}
        {--nom=Monsieur : « Monsieur Tchona »}
        {--service=serveur dédié Hostinger}
        {--delai=trois mois}
        {--echeance=17 septembre 2026}
        {--mensuel=7218 : tarif préférentiel, par mois}
        {--apres=14699 : tarif applicable au-delà de cette date, par mois}
        {--annuel= : total sur douze mois (par défaut : mensuel × 12)}
        {--devise=INR}
        {--essai : affiche le message sans l\'envoyer}';

    protected $description = "Envoie un avis d'échéance de renouvellement à une adresse donnée";

    public function handle(): int
    {
        $email   = $this->argument('email');
        $mensuel = (int) $this->option('mensuel');

        // Par défaut on calcule le total : un montant annuel saisi à la main
        // finit toujours par ne plus correspondre au mensuel.
        $annuel = $this->option('annuel') !== null && $this->option('annuel') !== ''
            ? (int) $this->option('annuel')
            : $mensuel * 12;

        $avis = new AvisRenouvellement(
            nom:          $this->option('nom'),
            service:      $this->option('service'),
            delai:        $this->option('delai'),
            echeance:     $this->option('echeance'),
            mensuel:      $mensuel,
            annuel:       $annuel,
            mensuelApres: (int) $this->option('apres'),
            devise:       $this->option('devise'),
        );

        if ($this->option('essai')) {
            $this->line($avis->render());
            $this->newLine();
            $this->info('ESSAI — rien n\'a été envoyé. Destinataire prévu : '.$email);

            return self::SUCCESS;
        }

        Mail::to($email)->send($avis);
        $this->info('Avis envoyé à '.$email.' depuis '.config('mail.from.address').'.');

        return self::SUCCESS;
    }
}
