<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\ReponseFormulaire;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Les relances des liens de paiement (18 oct. 2026, demandé : « on ne veut pas que nos marchands
 * perdent des clients ») :
 *  - ABANDON : le client a rempli un formulaire (on a son e-mail) mais n'a pas payé → un e-mail
 *    1 h après, avec le lien qui rouvre sa réponse et son moyen le plus utilisé.
 *  - ÉCHEC : un paiement réel a échoué et on connaît l'e-mail du client → un e-mail qui explique
 *    pourquoi et l'invite à réessayer.
 *  - RÉDUCTION de 0,25 à 0,5 % (Mobile Money), payée par TCHIN (le marchand reçoit son prix entier :
 *    la remise est prise sur nos frais). Seulement si : l'admin l'a activée, Tchin est en gain ce
 *    mois-ci (marge estimée > remises déjà données), le budget du mois n'est pas épuisé, et la
 *    marge de CE paiement couvre au moins deux fois la remise.
 * On n'écrit qu'aux e-mails que le client a lui-même saisis : un site ne peut pas lire l'adresse
 * du compte Google du navigateur.
 */
class Relances
{
    public const FRAIS_PAYDUNYA_ESTIME = 0.025;

    public static function actives(): bool
    {
        return (bool) Setting::get('relances_actives', true);
    }

    public static function remisesActives(): bool
    {
        return (bool) Setting::get('relances_remises', false);
    }

    /** Le taux de remise proposé : entre 0,25 % et 0,5 % (réglage admin, en %). */
    public static function taux(): float
    {
        return min(0.005, max(0.0025, ((float) Setting::get('relances_taux', 0.5)) / 100));
    }

    public static function budgetMois(): int
    {
        return max(0, (int) Setting::get('relances_budget', 20000));
    }

    /** Ce que les remises ont coûté ce mois-ci (paiements réussis seulement). */
    public static function depenseMois(): int
    {
        return (int) DB::table('remises_paiement')->whereNotNull('utilise_le')
            ->where('utilise_le', '>=', now()->startOfMonth())->sum('montant');
    }

    /** La marge estimée de Tchin ce mois-ci sur les encaissements réels (frais - coût PayDunya estimé). */
    public static function margeMois(): int
    {
        $r = Transaction::where('status', 'completed')->where('env', 'live')->whereIn('type', ['payment', 'payin'])
            ->where('created_at', '>=', now()->startOfMonth())->selectRaw('COALESCE(SUM(fee),0) f, COALESCE(SUM(amount),0) a')->first();

        return (int) round((float) $r->f - (float) $r->a * self::FRAIS_PAYDUNYA_ESTIME);
    }

    /** Peut-on offrir une remise maintenant (en gain + budget) ? */
    public static function remisePossible(): bool
    {
        if (! self::remisesActives()) {
            return false;
        }
        $depense = self::depenseMois();

        return $depense < self::budgetMois() && self::margeMois() - $depense > 0;
    }

    /**
     * Ce client peut-il recevoir une remise (19 oct. 2026) ? Pas plus d'une par semaine ; un client
     * fidèle (au moins 3 paiements réussis en 30 jours) peut en avoir une deuxième. Ses paiements
     * réussis sont gardés en cache une heure.
     */
    public static function clientEligible(string $email): bool
    {
        $email = mb_strtolower(trim($email));
        $semaine = DB::table('remises_paiement')->where('email', $email)->where('created_at', '>', now()->subDays(7))->count();
        if ($semaine === 0) {
            return true;
        }
        $reussis = \Illuminate\Support\Facades\Cache::remember('relance_fidele_'.md5($email), 3600, fn () => Transaction::where('customer_email', $email)
            ->where('status', 'completed')->where('env', 'live')->where('created_at', '>', now()->subDays(30))->count());

        return $reussis >= 3 && $semaine < 2;
    }

    /** Crée un bon de remise pour ce client (ou rien si ce n'est pas possible). */
    public static function creerRemise(PaymentLink $l, string $email, string $raison): ?string
    {
        if ($l->isSandbox() || $l->api_app_id || ! self::remisePossible() || ! in_array($l->payment_methods ?: 'momo', ['momo', 'both'], true)) {
            return null;
        }
        if (! self::clientEligible($email)) {
            return null;
        }
        $code = (string) Str::uuid();
        DB::table('remises_paiement')->insert([
            'code' => $code, 'payment_link_id' => $l->id, 'email' => mb_strtolower($email), 'taux' => self::taux(), 'raison' => $raison,
            'expire_le' => now()->addDays(3), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $code;
    }

    /**
     * La remise en F que ce bon donne sur ce paiement, ou 0. Vérifie tout au moment de payer :
     * bon valable, pas encore servi, en gain, budget, et marge de CE paiement ≥ 2 × la remise.
     */
    public static function remisePour(PaymentLink $l, ?string $code, int $montant, string $pays, string $methode): int
    {
        if (! $code || ! Str::isUuid($code) || $l->isSandbox() || ! self::remisePossible()) {
            return 0;
        }
        $b = DB::table('remises_paiement')->where('code', $code)->where('payment_link_id', $l->id)
            ->whereNull('utilise_le')->where('expire_le', '>', now())->first();
        if (! $b) {
            return 0;
        }
        $remise = (int) floor($montant * (float) $b->taux);
        $q = FeeSchedule::quotePayin($montant, $pays, $l->user_id, (bool) $l->fees_on_customer);
        $cout = (int) round($montant * Referral::providerRate($pays, $methode, FeeSchedule::monthlyPayinVolume($l->user_id)));
        if ($remise <= 0 || $q['fee'] - $cout < 2 * $remise || self::depenseMois() + $remise > self::budgetMois()) {
            return 0;
        }

        return $remise;
    }

    /** Le bon a servi pour ce paiement (noté à la création ; « utilisé » quand le paiement réussit). */
    public static function noterUsage(?string $code, string $jetonPaiement, int $remise): void
    {
        if ($code && $remise > 0) {
            DB::table('remises_paiement')->where('code', $code)->update(['provider_token' => $jetonPaiement, 'montant' => $remise, 'updated_at' => now()]);
        }
    }

    /** Les bons dont le paiement a réussi passent « utilisés » (compte dans le budget). */
    public static function constaterUsages(): int
    {
        $n = 0;
        foreach (DB::table('remises_paiement')->whereNull('utilise_le')->whereNotNull('provider_token')->get() as $b) {
            $s = Transaction::where('provider_token', $b->provider_token)->value('status');
            if ($s === 'completed') {
                $n += DB::table('remises_paiement')->where('id', $b->id)->update(['utilise_le' => now()]);
            } elseif (in_array($s, ['failed', 'cancelled'], true)) {
                DB::table('remises_paiement')->where('id', $b->id)->update(['provider_token' => null, 'montant' => 0]);
            }
        }

        return $n;
    }

    /** Le passage du programmateur (toutes les 10 minutes). */
    public static function passer(): array
    {
        $faits = ['abandons' => 0, 'echecs' => 0, 'usages' => self::constaterUsages()];
        if (! self::actives()) {
            return $faits;
        }

        // 1. Les formulaires remplis (ou e-mails tapés sur un encaissement) mais pas payés, jusqu'à 24 h :
        //    au bout d'une heure, ou de 10 minutes sur un lien de test (19 oct. 2026, pour l'essayer).
        $abandons = ReponseFormulaire::whereNotNull('email')->whereNull('relance_le')
            ->whereBetween('updated_at', [now()->subDay(), now()->subMinutes(10)])->with('lien.user')->limit(50)->get();
        foreach ($abandons as $r) {
            if ($r->lien && ! $r->lien->isSandbox() && $r->updated_at->gt(now()->subHour())) {
                continue;
            }
            if (! $r->lien || ! $r->lien->active || in_array($r->statut(), ['paye', 'en_attente'], true)
                || Transaction::where('payment_link_id', $r->payment_link_id)->where('customer_email', $r->email)->where('created_at', '>', $r->created_at)->whereIn('status', ['completed', 'pending', 'failed'])->exists()) {
                $r->forceFill(['relance_le' => now()])->save();
                continue;
            }
            $sorte = $r->statut() === 'echoue' ? 'echec' : 'abandon';
            if (self::envoyer($r->lien, $r->email, $sorte, $r->jeton)) {
                $faits[$sorte === 'echec' ? 'echecs' : 'abandons']++;
            }
            $r->forceFill(['relance_le' => now()])->save();
        }

        // 2. Les paiements réels échoués (liens d'encaissement) dont on connaît l'e-mail.
        $echecs = Transaction::where('status', 'failed')->where('env', 'live')->whereNotNull('payment_link_id')
            ->whereBetween('created_at', [now()->subDay(), now()->subMinutes(10)])
            ->whereNotNull('customer_email')->where('customer_email', 'not like', '%@pay.tchin.tech')->limit(50)->get();
        foreach ($echecs as $tx) {
            if (! Cache::add('relance_echec_'.$tx->id, 1, now()->addDays(3))) {
                continue;
            }
            $l = PaymentLink::with('user')->find($tx->payment_link_id);
            // Un formulaire est déjà relancé par sa réponse ; un client qui a réessayé et payé n'est pas relancé.
            if (! $l || ! $l->active || $l->kind === 'formulaire' || $l->api_app_id
                || Transaction::where('payment_link_id', $l->id)->where('customer_email', $tx->customer_email)->where('status', 'completed')->where('created_at', '>', $tx->created_at)->exists()) {
                continue;
            }
            if (self::envoyer($l, (string) $tx->customer_email, 'echec', null, $tx)) {
                $faits['echecs']++;
            }
        }

        return $faits;
    }

    public static function envoyer(PaymentLink $l, string $email, string $sorte, ?string $reponse = null, ?Transaction $tx = null): bool
    {
        try {
            $remise = null; // 19 oct. 2026 : plus de remise par e-mail (la réduction du jour est sur la page, Promo).
            $url = url('/pay/'.$l->token).'?'.http_build_query(array_filter(['r' => $reponse, 'remise' => $remise]));
            Mail::to($email)->send(new \App\Mail\RelancePaiement($l, $sorte, $url, $remise ? self::taux() : 0.0, $tx));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Relance '.$sorte.' lien #'.$l->id.' : '.$e->getMessage());

            return false;
        }
    }

    /** Pourquoi un paiement Mobile Money échoue, en clair. */
    public static function raison(?Transaction $tx): string
    {
        $reseau = $tx ? Payments::methodName((string) $tx->method) : 'votre opérateur';

        return 'Le paiement n’a pas été validé sur votre téléphone à temps, ou '.$reseau.' l’a refusé (solde insuffisant, plafond atteint ou code erroné). Rien n’a été prélevé.';
    }
}
