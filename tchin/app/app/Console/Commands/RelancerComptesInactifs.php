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

        // 3 nov. 2026 (décidé avec l'utilisateur) : la vérification d'identité est relancée CHAQUE JOUR, sans limite,
        // jusqu'à ce qu'elle soit faite (20 h d'écart : le passage de 9 h le lendemain la reprend).
        $kyc = User::query()
            ->where('blocked', false)->whereNull('closed_at')
            ->where(fn ($q) => $q->where('kyc_status', '!=', 'approved')->orWhereNull('kyc_status'))
            // Les comptes internes de Tchin (relecture des annuaires, essais) ne sont pas relancés.
            ->where('email', 'not like', '%@tchin.tech')
            ->where(fn ($q) => $q->whereNull('relance_activation_at')->orWhere('relance_activation_at', '<=', now()->subHours(20)))
            ->orderBy('id')
            ->get();

        // Le compte vérifié mais jamais mis en service : comme avant (tous les 3 jours, 5 fois au plus).
        $integration = User::query()
            ->where('blocked', false)->whereNull('closed_at')
            ->where('kyc_status', 'approved')
            // Sous-requêtes plutôt que whereDoesntHave : le modèle User n'expose pas de relation « apps ».
            ->whereNotExists(fn ($s) => $s->selectRaw(1)->from('api_apps')->whereColumn('api_apps.user_id', 'users.id'))
            ->whereNotExists(fn ($s) => $s->selectRaw(1)->from('transactions')->whereColumn('transactions.user_id', 'users.id'))
            ->where(fn ($q) => $q
                ->whereNull('relance_activation_at')
                ->orWhere('relance_activation_at', '<=', $seuil))
            ->when($max > 0, fn ($q) => $q->where('relance_activation_count', '<', $max))
            ->orderBy('id')
            ->get();

        $cibles = $kyc->concat($integration)->unique('id')->values();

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
