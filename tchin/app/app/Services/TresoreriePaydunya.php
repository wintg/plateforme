<?php

namespace App\Services;

use App\Jobs\AvancerTransfertTresorerie;
use App\Models\Transaction;
use App\Models\TransfertTresorerie;
use App\Support\Sceau;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Les transferts entre comptes PayDunya qui suivent un mouvement entre les
 * soldes d'un marchand (27 sept. 2026).
 *
 * Le relevé du marchand bouge d'abord (tout de suite, une seule fois) ; ici, le
 * même mouvement chez PayDunya, pour que chaque compte pays garde ce que les
 * marchands y ont. La règle de PayDunya, comme pour les retraits : le jeton est
 * noté AVANT la soumission ; toute réponse autre que « 00 » (ou pas de réponse)
 * se tranche par check-status — « created » → resoumettre le même jeton,
 * « pending » → attendre, « success » → fait, « failed » → nouveau jeton. Jamais
 * deux fois le même transfert.
 *
 * PayDunya ne prend pas de frais sur ces transferts (check-status : « fees » 0,
 * vérifié sur de vrais transferts le 27 sept. 2026) ; les frais de Tchin sont
 * ceux de l'admin (Tarifs::transfertSoldes, 0 % aujourd'hui).
 *
 * Impossible après 5 essais, ou encore « pending » après 24 h : abandonné (ou
 * « suspens ») et l'équipe est prévenue — le marchand, lui, a déjà son argent ;
 * financer() approvisionne un compte au moment d'un retrait s'il manque.
 */
class TresoreriePaydunya
{
    public const ESSAIS = 5;

    /**
     * Enregistre le transfert à faire et le lance en file. Une seule fois par
     * origine : une deuxième lève une erreur d'unicité (la transaction de
     * l'appelant est alors annulée, rien ne bouge deux fois).
     */
    public static function creer(string $origine, string $de, string $vers, int $montant, ?int $transactionId = null): TransfertTresorerie
    {
        $t = TransfertTresorerie::create([
            'origine' => $origine, 'de' => $de, 'vers' => $vers, 'montant' => max(0, $montant), 'transaction_id' => $transactionId, 'statut' => 'attente',
        ]);
        // Après la validation de la transaction en cours (le travail doit trouver la ligne).
        AvancerTransfertTresorerie::dispatch($t->id)->afterCommit();

        return $t;
    }

    /** Fait avancer un transfert d'un pas. Un seul travail à la fois par transfert (verrou). Renvoie son statut. */
    public static function avancer(int $id): string
    {
        $verrou = Cache::lock('tresorerie_trf_'.$id, 120);
        if (! $verrou->get()) {
            return (string) (TransfertTresorerie::whereKey($id)->value('statut') ?? 'attente');
        }
        try {
            @set_time_limit(120);
            $t = TransfertTresorerie::find($id);
            if (! $t || $t->statut !== 'attente') {
                return $t?->statut ?? 'abandon';
            }
            $t->touch();
            if ($t->montant <= 0) {
                $t->update(['statut' => 'fait', 'fait_at' => now()]);

                return 'fait';
            }
            $comptes = config('tchin.paydunya_accounts', []);
            if (empty($comptes[$t->de]) || empty($comptes[$t->vers])) {
                self::abandonner($t, 'pas de compte PayDunya pour '.$t->de.' ou '.$t->vers);

                return 'abandon';
            }
            $pd = app(Paydunya::class);

            if (! $t->jeton) {
                $init = $pd->disburseInitiate([
                    'account_alias'        => $comptes[$t->vers],
                    'amount'               => (int) $t->montant,
                    'withdraw_mode'        => 'paydunya',
                    'debit_account_number' => $comptes[$t->de],
                    'callback_url'         => url('/api/paydunya/ipn'),
                ]);
                if (($init['response_code'] ?? null) !== '00' || empty($init['disburse_token'])) {
                    // Rien n'est parti : on réessaiera (chaque minute).
                    $texte = self::texte($init);
                    $t->update(['tentatives' => $t->tentatives + 1, 'erreur' => mb_substr($texte, 0, 250)]);
                    if ($t->tentatives >= self::ESSAIS) {
                        self::abandonner($t, $texte);
                    }

                    return $t->statut;
                }
                $t->update(['jeton' => $init['disburse_token'], 'erreur' => null]); // noté AVANT la soumission
            }

            $st = RetraitsArgent::soumettreOuLire((string) $t->jeton, $t->soumis_at, fn () => $t->update(['soumis_at' => now()]));
            if ($st === 'success') {
                $t->update(['statut' => 'fait', 'fait_at' => now(), 'erreur' => null]);
                Cache::forget('soldes_paydunya');
                // Le relevé porte le vrai jeton PayDunya (support, recherche) ; le sceau suit.
                if ($t->transaction_id && Transaction::whereKey($t->transaction_id)->update(['provider_token' => $t->jeton])) {
                    Sceau::sceller($t->transaction_id);
                }
            } elseif ($st === 'failed') {
                // N'a pas eu lieu : un nouveau jeton au prochain passage.
                $t->update(['jeton' => null, 'soumis_at' => null, 'tentatives' => $t->tentatives + 1, 'erreur' => 'refusé par PayDunya']);
                if ($t->tentatives >= self::ESSAIS) {
                    self::abandonner($t, 'refusé '.self::ESSAIS.' fois par PayDunya');
                }
            } elseif ($t->created_at->lt(now()->subDay())) {
                // pending, created, inconnu depuis 24 h : l'équipe regarde.
                $t->update(['statut' => 'suspens', 'erreur' => 'toujours « '.$st.' » après 24 h']);
                self::alerte('⏳ Trésorerie PayDunya : transfert '.$t->de.' → '.$t->vers.' ('.$t->montant.' F, '.$t->origine.') toujours « '.$st.' » après 24 h — jeton '.$t->jeton.'. À vérifier.');
            }

            return $t->statut;
        } catch (\Throwable $e) {
            Log::error('Transfert de trésorerie #'.$id.' : '.$e->getMessage());

            return 'attente';
        } finally {
            $verrou->release();
        }
    }

    /** Chaque minute : les transferts pas encore faits avancent. */
    public static function rattraper(): int
    {
        $n = 0;
        TransfertTresorerie::where('statut', 'attente')->where('updated_at', '<', now()->subSeconds(40))
            ->orderBy('id')->limit(30)->pluck('id')
            ->each(function ($id) use (&$n) { self::avancer((int) $id) === 'fait' && $n++; });

        return $n;
    }

    private static function abandonner(TransfertTresorerie $t, string $pourquoi): void
    {
        $t->update(['statut' => 'abandon', 'erreur' => mb_substr($pourquoi, 0, 250)]);
        self::alerte('⚠️ Trésorerie PayDunya : transfert '.$t->de.' → '.$t->vers.' ('.$t->montant.' F, '.$t->origine.') abandonné — '.$pourquoi
            .'. Le marchand a déjà son argent sur '.$t->vers.' ; les comptes PayDunya sont à rééquilibrer.');
    }

    private static function texte(array $r): string
    {
        return trim(($r['response_code'] ?? '').' '.($r['response_text'] ?? $r['description'] ?? $r['error'] ?? 'sans réponse'));
    }

    private static function alerte(string $texte): void
    {
        Log::warning($texte);
        try {
            app(NotificationEquipe::class)->alerte($texte);
        } catch (\Throwable) {
        }
    }
}
