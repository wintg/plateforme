<?php

namespace App\Console\Commands;

use App\Mail\RelanceActivation;
use App\Models\User;
use App\Services\Diffusion;
use Illuminate\Console\Command;

/**
 * Relance les comptes qui n'ont jamais démarré.
 *
 * Deux populations, deux motifs : le compte dont la vérification d'identité
 * n'est pas approuvée, et le compte vérifié qui n'a ni application ni
 * transaction. Le premier motif prime — inutile de parler d'intégration à
 * quelqu'un qui ne peut pas encore encaisser.
 *
 * La commande tourne tous les jours ; c'est la date de la dernière relance qui
 * impose l'écart de trois jours, pas la fréquence du cron. Un plafond de
 * relances évite de harceler un compte abandonné (et d'abîmer la réputation
 * d'envoi du domaine) : --max=0 le retire.
 */
class RelancerComptesInactifs extends Command
{
    protected $signature = 'mail:relance-activation
        {--jours=3 : écart minimum entre deux relances}
        {--max=5 : nombre maximum de relances par compte (0 = sans limite)}
        {--essai : liste les destinataires sans rien envoyer}';

    protected $description = 'Relance tous les 3 jours les comptes non activés';

    public function handle(Diffusion $diffusion): int
    {
        $jours = max(1, (int) $this->option('jours'));
        $max   = max(0, (int) $this->option('max'));
        $seuil = now()->subDays($jours);

        $cibles = User::query()
            ->where('blocked', false)
            ->where(function ($q) {
                // Vérification non approuvée...
                $q->where('kyc_status', '!=', 'approved')
                    // ...ou compte vérifié mais jamais mis en service.
                    // Sous-requêtes plutôt que whereDoesntHave : le modèle User
                    // n'expose pas de relation « apps ».
                    ->orWhere(fn ($q2) => $q2
                        ->whereNotExists(fn ($s) => $s->selectRaw(1)->from('api_apps')->whereColumn('api_apps.user_id', 'users.id'))
                        ->whereNotExists(fn ($s) => $s->selectRaw(1)->from('transactions')->whereColumn('transactions.user_id', 'users.id')));
            })
            ->where(fn ($q) => $q
                ->whereNull('relance_activation_at')
                ->orWhere('relance_activation_at', '<=', $seuil))
            ->when($max > 0, fn ($q) => $q->where('relance_activation_count', '<', $max))
            ->orderBy('id')
            ->get();

        if ($cibles->isEmpty()) {
            $this->info('Aucun compte à relancer.');

            return self::SUCCESS;
        }

        $motif = fn (User $u) => $u->kyc_status !== 'approved'
            ? RelanceActivation::KYC
            : RelanceActivation::INTEGRATION;

        if ($this->option('essai')) {
            $this->table(
                ['#', 'Email', 'Motif', 'Relances'],
                $cibles->map(fn ($u) => [$u->id, $u->email, $motif($u), $u->relance_activation_count])->all()
            );
            $this->info('ESSAI — '.$cibles->count().' compte(s), rien n\'a été envoyé.');

            return self::SUCCESS;
        }

        [$envoyes, $echecs] = $diffusion->envoyer(
            $cibles,
            fn (User $u) => new RelanceActivation($u, $motif($u)),
            fn (User $u) => $u->forceFill([
                'relance_activation_at'    => now(),
                'relance_activation_count' => $u->relance_activation_count + 1,
            ])->save(),
        );

        $this->info($envoyes.' relance(s) envoyée(s)'.($echecs ? ', '.$echecs.' échec(s)' : '').'.');

        return self::SUCCESS;
    }
}
