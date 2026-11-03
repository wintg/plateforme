<?php

namespace App\Console\Commands;

use App\Models\CountryBalance;
use App\Models\LetouDiscussion;
use App\Models\LetouMessage;
use App\Models\LetouTache;
use App\Models\Transaction;
use App\Notifications\Avis;
use App\Services\LetouAgent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les tâches programmées de Letou (21 oct. 2026), chaque minute :
 *  - une consigne (« chaque lundi, le rapport de la semaine ») : Letou la fait dans la discussion de la tâche, et
 *    le marchand reçoit un avis (notification, et push s'il est abonné) qui ouvre la discussion ;
 *  - une alerte (paiement échoué, paiement reçu au-dessus d'un montant, solde bas) : un avis seulement si c'est arrivé.
 * Une action qui ferait bouger de l'argent n'est jamais faite seule : elle attend la confirmation du marchand.
 */
class LetouTaches extends Command
{
    protected $signature = 'letou:taches {--max=20}';

    protected $description = 'Letou fait ses tâches programmées et surveille les alertes';

    public function handle(): int
    {
        $l = LetouTache::with('user')->where('actif', true)->whereNotNull('prochaine_at')->where('prochaine_at', '<=', now())
            ->orderBy('prochaine_at')->take((int) $this->option('max'))->get();
        foreach ($l as $t) {
            $depuis = $t->derniere_at ?: $t->created_at;
            try {
                if (\App\Support\CompteActif::est($t->user)) {
                    $t->genre === 'alerte' ? $this->alerte($t, $depuis) : $this->consigne($t);
                }
            } catch (\Throwable $e) {
                Log::warning('letou.tache', ['tache' => $t->id, 'erreur' => $e->getMessage()]);
            }
            $t->derniere_at = now();
            $t->calculer(now()->addSecond());
            if (! empty(($t->condition ?? [])['une_fois'])) {
                $t->actif = false;
                $t->prochaine_at = null;
            }
            $t->save();
        }

        return self::SUCCESS;
    }

    private function consigne(LetouTache $t): void
    {
        if (! LetouAgent::pret() || ! $t->user) {
            return;
        }
        $d = $t->discussion_id ? LetouDiscussion::find($t->discussion_id) : null;
        if (! $d) {
            $d = LetouDiscussion::create(['user_id' => $t->user_id, 'titre' => Str::limit($t->titre, 60, '')]);
            $t->discussion_id = $d->id;
        }
        $uneFois = ! empty(($t->condition ?? [])['une_fois']);
        $moi = LetouMessage::create(['discussion_id' => $d->id, 'role' => 'moi', 'texte' => ($uneFois ? 'Tâche confiée' : 'Tâche du jour ('.mb_strtolower($t->rythme()).')')
            .' : '.($t->consigne ?: $t->titre)."\n(Fais-la maintenant, sans rien programmer, et rends directement le résultat.)"]);
        $r = LetouAgent::repondre($d, $moi->load('pieces'));
        $this->avis($t, $t->titre, Str::limit(trim(preg_replace('/[*#`>]/', '', (string) $r->texte)), 160), route('letou', ['d' => $d->cle]));
        $this->line('Tâche #'.$t->id.' faite');
    }

    private function alerte(LetouTache $t, $depuis): void
    {
        $c = (array) $t->condition;
        $u = $t->user;
        $f = fn ($n) => number_format((float) $n, 0, ',', ' ').' F';
        switch ($c['alerte'] ?? '') {
            case 'paiement_echoue':
                $n = Transaction::where('user_id', $u->id)->where('env', 'live')->where('status', 'failed')->where('created_at', '>', $depuis)->count();
                if ($n) {
                    $this->avis($t, 'Paiement échoué', $n.' paiement'.($n > 1 ? 's ont' : ' a').' échoué depuis la dernière vérification. Demandez à Letou pourquoi.', route('letou'));
                }
                break;
            case 'paiement_recu':
                $q = Transaction::where('user_id', $u->id)->where('env', 'live')->where('status', 'completed')->where('created_at', '>', $depuis)->where('amount', '>=', (int) ($c['montant'] ?? 0));
                if ($n = $q->count()) {
                    $this->avis($t, 'Paiement reçu', $n.' paiement'.($n > 1 ? 's' : '').' reçu'.($n > 1 ? 's' : '').' pour '.$f($q->sum('amount')).'.', route('transactions'));
                }
                break;
            case 'solde_bas':
                $pays = strtoupper((string) ($c['pays'] ?? ''));
                $solde = (int) CountryBalance::where('user_id', $u->id)->where('country', $pays)->value('balance');
                // Une fois par passage sous le seuil : pas de nouvel avis tant que le solde reste bas.
                $deja = ! empty($c['bas']);
                if ($solde < (int) ($c['montant'] ?? 0) && ! $deja) {
                    $this->avis($t, 'Solde bas', 'Votre solde '.$pays.' est à '.$f($solde).', sous les '.$f($c['montant'] ?? 0).'.', route('dashboard'));
                }
                $c['bas'] = $solde < (int) ($c['montant'] ?? 0);
                $t->condition = $c;
                break;
        }
    }

    private function avis(LetouTache $t, string $titre, string $texte, string $lien): void
    {
        try {
            Avis::envoyer($t->user, new Avis('letou', 'Letou · '.$titre, $texte, null, '', $lien));
        } catch (\Throwable $e) {
            Log::warning('letou.tache.avis', ['tache' => $t->id, 'erreur' => $e->getMessage()]);
        }
    }
}
