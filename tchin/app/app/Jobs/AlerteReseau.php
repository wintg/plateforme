<?php

namespace App\Jobs;

use App\Mail\ReseauIndisponible;
use App\Models\User;
use App\Services\Diffusion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Prévient les marchands qu'un réseau est tombé, ou qu'il est revenu.
 *
 * Mis en file d'attente : la coupure est constatée au milieu d'un paiement, et
 * une tournée de mails ne doit pas faire attendre le client qui paie.
 *
 * Seuls les comptes vérifiés sont prévenus : ce sont eux qui encaissent, et un
 * compte jamais activé n'a que faire d'une panne d'opérateur.
 *
 * Et seulement ceux que la panne touche vraiment — voir `concernes()`.
 */
class AlerteReseau implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Jours d'activité dans le pays qui font d'un marchand quelqu'un de concerné. */
    public const FENETRE = 90;

    public function __construct(
        public string $code,
        public string $canal,
        public bool $retabli,
    ) {}

    public function handle(Diffusion $diffusion): void
    {
        $reseau = self::nomAffichable($this->code);
        if ($reseau === null) {
            return;
        }

        $destinataires = self::concernes(self::paysDe($this->code));

        [$envoyes, $echecs] = $diffusion->envoyer(
            $destinataires,
            fn (User $u) => new ReseauIndisponible($reseau, $this->canal, $this->retabli, $u),
        );

        Log::info('Alerte réseau '.$this->code.' ('.$this->canal.', '
            .($this->retabli ? 'rétabli' : 'coupé').') : '.$envoyes.' envoyé(s), '.$echecs.' échec(s).');
    }

    /**
     * Les marchands que cette panne touche vraiment : ceux qui ont de l'argent
     * dans ce pays, ou qui y ont encaissé ou retiré ces trois derniers mois.
     *
     * Écrire à tout le monde à chaque coupure n'informe personne : un marchand
     * béninois n'a que faire d'une panne ivoirienne. Et le jour où plusieurs
     * réseaux tombent ensemble, ces tournées épuisent le quota d'envoi de la
     * plateforme — le 20 sept. 2026, elles ont empêché les codes de connexion
     * de partir pendant deux heures.
     */
    public static function concernes(?string $pays): iterable
    {
        // Seulement ceux qui veulent ces alertes (Paramètres, Info réseaux).
        $requete = User::where('kyc_status', 'approved')->where('blocked', false)->whereNotNull('email')
            ->acceptant('reseau');

        // Opérateur au pays inconnu : personne n'est exclu, on préfère prévenir.
        if ($pays !== null) {
            $requete->where(function ($q) use ($pays) {
                $q->whereExists(function ($s) use ($pays) {
                    $s->from('country_balances')
                        ->whereColumn('country_balances.user_id', 'users.id')
                        ->where('country_balances.country', $pays)
                        ->where('country_balances.balance', '>', 0);
                })->orWhereExists(function ($s) use ($pays) {
                    $s->from('transactions')
                        ->whereColumn('transactions.user_id', 'users.id')
                        ->where('transactions.country', $pays)
                        ->where('transactions.env', 'live')
                        ->where('transactions.created_at', '>=', now()->subDays(self::FENETRE));
                });
            });
        }

        return $requete->orderBy('id')->cursor();
    }

    /** Le pays d'un opérateur : « t-money-togo » → « TG ». */
    public static function paysDe(string $code): ?string
    {
        foreach (config('operators.methods', []) as $cc => $liste) {
            foreach ($liste as $m) {
                if (($m['code'] ?? null) === $code) {
                    return $cc;
                }
            }
        }

        return null;
    }

    /** « Orange Money (Burkina Faso) » à partir du code technique. */
    public static function nomAffichable(string $code): ?string
    {
        foreach (config('operators.methods', []) as $cc => $liste) {
            foreach ($liste as $m) {
                if (($m['code'] ?? null) === $code) {
                    $pays = collect(config('operators.countries'))->firstWhere('code', $cc);

                    return $m['name'].' ('.($pays['name'] ?? $cc).')';
                }
            }
        }

        return null;
    }
}
