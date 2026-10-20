<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Suit la disponibilité « live » des moyens de paiement.
 *
 * Le fournisseur n'expose pas d'API d'uptime temps réel : on déduit donc la santé
 * de chaque opérateur des résultats des paiements RÉELS. Après plusieurs échecs
 * de type « indisponibilité » consécutifs, l'opérateur est marqué hors-service
 * (auto-rétabli après quelques minutes ou dès qu'un paiement réussit).
 * L'admin peut aussi forcer un opérateur hors-service.
 */
class OperatorStatus
{
    private const DOWN_TTL = 15;   // minutes hors-service
    private const FAIL_TTL = 10;   // fenêtre de comptage des échecs
    private const THRESHOLD = 3;   // échecs avant mise hors-service
    private const OUT_DOWN_TTL = 30;   // minutes hors-service, côté versement
    private const PROBE_TTL = 10;      // minutes de validité d'un sondage de canal

    /**
     * Signale un changement d'état aux marchands, une seule fois par épisode.
     *
     * Sans ce garde-fou, une panne qui va et vient enverrait une tournée de
     * mails à chaque oscillation. Le drapeau « déjà prévenu » ne se lève qu'au
     * rétablissement, qui envoie alors le second message.
     */
    private static function prevenir(string $code, string $canal, bool $down): bool
    {
        // En base et non en cache : `optimize:clear` viderait le cache, et la
        // panne suivante renverrait une tournée de mails à tout le monde pour
        // un incident déjà annoncé.
        $cle = 'alerte_reseau:'.$canal.':'.$code;

        if ($down) {
            if (\App\Models\Setting::get($cle)) {
                return false;
            }
            \App\Models\Setting::put($cle, (string) now());
        } else {
            if (! \App\Models\Setting::get($cle)) {
                return false;
            }
            \App\Models\Setting::put($cle, '');
        }

        // Anti-clignotement : deux tournées rapprochées sur le même canal ne
        // valent rien pour le marchand, et lui donnent surtout l'impression que
        // la plateforme s'affole. On garde la trace de l'état en base, mais on
        // n'écrit à personne avant que le calme soit revenu.
        $recent = 'alerte_envoyee:'.$canal.':'.$code;
        $dernier = \App\Models\Setting::get($recent);

        // abs() : `diffInMinutes` rend une valeur SIGNÉE, négative vers le
        // passé. Sans elle, « moins de 15 minutes » est vrai pour deux jours
        // comme pour deux minutes, et le canal se tait définitivement.
        if ($dernier && abs(now()->diffInMinutes(\Illuminate\Support\Carbon::parse($dernier))) < 15) {
            Log::info('Alerte réseau '.$code.' ('.$canal.') tue : moins de 15 min depuis la précédente.');

            return false;
        }
        \App\Models\Setting::put($recent, (string) now());

        /*
         * Interrupteur des avis aux marchands (réglage `alertes_reseau_marchands`,
         * vide = coupé). Coupés le 20 sept. 2026 : une journée de pannes avait
         * envoyé 168 mails et épuisé le quota d'envoi de la plateforme.
         *
         * L'état de la panne, lui, reste suivi juste au-dessus : la page
         * Opérateurs le montre, et le moyen se grise seul sur la page de
         * paiement. Rallumer n'enverra rien pour les pannes déjà en cours —
         * le drapeau « déjà prévenu » est posé avant ce point.
         */
        if (! \App\Models\Setting::get('alertes_reseau_marchands', '')) {
            Log::info('Alerte réseau '.$code.' ('.$canal.') non envoyée : avis aux marchands coupés.');

            return false;
        }

        try {
            \App\Jobs\AlerteReseau::dispatch($code, $canal, ! $down);
        } catch (\Throwable $e) {
            Log::warning('Alerte réseau non envoyée pour '.$code.' : '.$e->getMessage());

            return false;
        }

        return true;
    }

    /** Une alerte est-elle en attente pour ce canal ? (pour l'affichage) */
    public static function alerteEnCours(string $code, string $canal): bool
    {
        return (bool) \App\Models\Setting::get('alerte_reseau:'.$canal.':'.$code);
    }

    public static function isDown(string $code): bool
    {
        return (bool) Cache::get('op_down:'.$code, false);
    }

    /** Disponible = activé en config ET pas hors-service. */
    public static function available(string $code, bool $configActive): bool
    {
        // Le droit accordé par l'administration passe AVANT la sonde : un sens
        // fermé à la main le reste, quoi que réponde le fournisseur.
        return $configActive
            && \App\Services\Catalogue::autorise($code, 'payin')
            && ! self::isDown($code);
    }

    /** Enregistre le résultat d'un paiement LIVE pour suivre la santé. */
    public static function record(string $code, bool $ok, ?string $message = null): void
    {
        if ($ok) {
            Cache::forget('op_fail:'.$code);
            Cache::forget('op_down:'.$code);
            self::prevenir($code, 'in', false);

            return;
        }
        // On ne compte que les échecs qui ressemblent à une indisponibilité opérateur,
        // pas les erreurs de saisie client (mauvais numéro, OTP, mot de passe…).
        if (! self::looksUnavailable($message)) {
            return;
        }
        $fails = (int) Cache::get('op_fail:'.$code, 0) + 1;
        Cache::put('op_fail:'.$code, $fails, now()->addMinutes(self::FAIL_TTL));
        if ($fails >= self::THRESHOLD) {
            Cache::put('op_down:'.$code, true, now()->addMinutes(self::DOWN_TTL));
            self::prevenir($code, 'in', true);
        }
    }

    /* ================= VERSEMENTS (décaissements) =================
     *
     * Un réseau peut parfaitement encaisser et ne pas pouvoir verser : c'est
     * exactement ce qui est arrivé à Orange Money Burkina, dont le fournisseur
     * a fermé le canal de retrait en laissant l'encaissement ouvert. Les deux
     * santés sont donc suivies séparément.
     */

    public static function isPayoutDown(string $code): bool
    {
        return (bool) Cache::get('op_out_down:'.$code, false);
    }

    /**
     * Ce réseau sait-il verser ?
     *
     * Tous le savent aujourd'hui — le fournisseur leur connaît à chacun un mode
     * de retrait. La porte reste ouverte : poser `'payout' => false` sur un
     * opérateur en configuration l'écarte des versements sans le couper pour
     * les encaissements.
     */
    public static function versementPrisEnCharge(string $code): bool
    {
        foreach (config('operators.methods', []) as $liste) {
            foreach ($liste as $m) {
                if (($m['code'] ?? null) === $code) {
                    return ($m['payout'] ?? true) !== false;
                }
            }
        }

        return true;
    }

    public static function availableForPayout(string $code, bool $configActive = true): bool
    {
        return $configActive
            && \App\Services\Catalogue::autorise($code, 'payout')
            && self::versementPrisEnCharge($code)
            && ! self::isPayoutDown($code);
    }

    /** Enregistre le résultat d'un décaissement réel. */
    public static function recordPayout(string $code, bool $ok, ?string $message = null): void
    {
        if ($ok) {
            Cache::forget('op_out_fail:'.$code);
            Cache::forget('op_out_down:'.$code);
            Cache::forget('op_out_probe:'.$code);
            self::prevenir($code, 'out', false);

            return;
        }

        // « Withdraw mode … unvailable » : le fournisseur dit lui-même que le
        // canal est fermé. Pas la peine d'attendre trois refus pour le croire.
        if (self::canalFerme($message)) {
            Cache::put('op_out_down:'.$code, true, now()->addMinutes(self::OUT_DOWN_TTL));
            Cache::put('op_out_probe:'.$code, false, now()->addMinutes(self::PROBE_TTL));
            self::prevenir($code, 'out', true);

            return;
        }
        if (! self::looksUnavailable($message)) {
            return;
        }
        $fails = (int) Cache::get('op_out_fail:'.$code, 0) + 1;
        Cache::put('op_out_fail:'.$code, $fails, now()->addMinutes(self::FAIL_TTL));
        if ($fails >= self::THRESHOLD) {
            Cache::put('op_out_down:'.$code, true, now()->addMinutes(self::OUT_DOWN_TTL));
            self::prevenir($code, 'out', true);
        }
    }

    /**
     * Le canal de versement est-il ouvert, là, maintenant ?
     *
     * On le demande pour de vrai au fournisseur : réserver un ordre de retrait
     * (`disburse/get-invoice`) ne déplace pas un franc — seule la soumission le
     * fait, et on ne la fait pas. La réponse est gardée quelques minutes pour ne
     * pas sonder à chaque envoi.
     */
    /** Ce qu'un sondage peut conclure. */
    public const OUVERT = 'ouvert';
    public const FERME = 'ferme';
    public const INDETERMINE = 'indetermine';

    /**
     * Demande au fournisseur si le canal de versement répond.
     *
     * Sans risque : `disburse/get-invoice` réserve un ordre et ne déplace rien —
     * seule la soumission, jamais appelée ici, ferait bouger de l'argent.
     *
     * Trois issues, et la nuance compte : « fermé » est une affirmation du
     * fournisseur, qu'on peut retenir pour tout le monde ; « indéterminé »
     * couvre le refus ambigu (mode inconnu OU numéro invalide), qui ne doit
     * jamais couper un réseau à cause d'une saisie client.
     */
    public static function sonderVersement(Paydunya $pd, string $code, ?string $phone = null, int $montant = 500): string
    {
        $phone ??= self::numeroDeSondage($code);

        $r = $pd->disbursePeek([
            'account_alias' => $phone,
            'amount'        => max(500, $montant),
            'withdraw_mode' => Paydunya::modeDeRetrait($code),
            'callback_url'  => url('/api/paydunya/ipn'),
        ]);

        // Liaison impossible : ça ne dit rien du réseau, seulement de la route
        // entre nous et le fournisseur.
        if ($r['http'] === null) {
            return self::INDETERMINE;
        }

        // Le fournisseur a servi sa page d'erreur : son traitement plante sur ce
        // mode. Le réseau ne versera pas tant que ce n'est pas corrigé chez lui.
        if ($r['http'] >= 500 || $r['json'] === null) {
            return self::FERME;
        }

        $code_r = $r['json']['response_code'] ?? null;
        $texte  = $r['json']['response_text'] ?? null;

        $m = mb_strtolower((string) $texte);

        /*
         * « 4002 » sert deux réponses très différentes chez le fournisseur.
         *
         * « You don't have enough funds » : le mode a passé la validation, seul
         * notre solde manque — le canal est ouvert. Mais « the callback is not
         * accessible » porte le même code, et signale une faute de notre côté :
         * l'adresse envoyée ne correspond pas à l'IPN déclarée sur le compte.
         * Sans cette distinction, une IPN mal réglée ferait paraître TOUS les
         * réseaux sains pendant que plus aucun versement ne partirait.
         */
        if (str_contains($m, 'callback')) {
            \Illuminate\Support\Facades\Log::error(
                'Sonde versement '.$code.' : le fournisseur refuse notre URL de rappel — '
                .'elle doit correspondre exactement à l’IPN déclarée sur le compte PayDunya. '
                .'Réponse : '.$texte
            );

            return self::INDETERMINE;
        }

        // « Accès restreint pour effectuer des opérations dans cette région » (MTN
        // Cameroun, 26 sept. 2026) porte aussi le code 4002, mais le canal est fermé.
        if (str_contains($m, 'restreint') || str_contains($m, 'restricted')) {
            return self::FERME;
        }

        // « 5000 An error occured from our side » à la préparation (Yas Sénégal, 26 sept.
        // 2026, quel que soit le montant) : rien ne peut partir. Fermé ; la sonde le
        // rouvrira dès que le fournisseur répondra de nouveau.
        if ((string) $code_r === '5000') {
            return self::FERME;
        }

        /*
         * « You don't have enough funds » : d'ordinaire le canal est ouvert et seul
         * notre compte du pays manque d'argent (RetraitsArgent::financer le
         * complète). Mais si ce compte A de quoi payer et que le réseau refuse quand
         * même (Orange Money CI, 26 sept. 2026 : refus à 200 F avec 8 116 F sur le
         * compte CI, quand MTN, Moov et Wave CI acceptent), ce réseau ne versera pas.
         */
        if ((string) $code_r === '4002' && str_contains($m, 'enough funds')) {
            $pays = self::paysDe($code);
            $solde = $pays ? (\App\Services\RetraitsArgent::soldes()[$pays] ?? null) : null;

            return ($solde !== null && $solde >= max(500, $montant) * 1.1 + 100) ? self::FERME : self::OUVERT;
        }

        if (in_array((string) $code_r, ['00', '4002'], true)) {
            return self::OUVERT;
        }

        // Nom reconnu, mais rien de branché derrière chez le fournisseur.
        if (str_contains($m, 'no provider define')) {
            return self::FERME;
        }
        if (self::canalFerme($texte)) {
            return self::FERME;
        }

        // « Invalid withdraw mode or account alias » : on ne sait pas lequel des
        // deux est en cause. Un numéro mal saisi ne doit pas couper un réseau.
        if (self::canalRefuse($texte)) {
            return self::INDETERMINE;
        }

        return self::OUVERT;
    }

    /** Le pays d'un réseau (code Tchin), d'après le catalogue. */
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

    /** Le numéro bidon du pays de l'opérateur, au bon format national. */
    public static function numeroDeSondage(string $code): string
    {
        foreach (config('operators.methods', []) as $cc => $liste) {
            foreach ($liste as $m) {
                if (($m['code'] ?? null) === $code) {
                    return (string) (config('operators.probe_phones.'.$cc) ?? '70000000');
                }
            }
        }

        return '70000000';
    }

    /** Ce que la dernière sonde a conclu, et quand — pour l'écran admin. */
    public static function dernierSondage(string $code): array
    {
        return [
            'issue' => Cache::get('op_out_probe_issue:'.$code),
            'le'    => Cache::get('op_out_probe_at:'.$code),
        ];
    }

    public static function noterSondage(string $code, string $issue): void
    {
        Cache::put('op_out_probe_issue:'.$code, $issue, now()->addHours(6));
        Cache::put('op_out_probe_at:'.$code, now()->toDateTimeString(), now()->addHours(6));
    }

    /**
     * Qu'est-ce qui empêche de verser sur ce réseau, à ce numéro ?
     *
     * Renvoie null si la voie est libre, sinon la phrase à montrer. Les deux
     * refus n'appellent pas la même réaction : un réseau coupé demande d'en
     * choisir un autre ou d'attendre, un numéro non reconnu demande de le
     * corriger. Les confondre laisse le client sans rien à faire.
     */
    public static function obstacleAuVersement(Paydunya $pd, string $code, string $phone, int $montant): ?string
    {
        $coupe = 'Ce réseau ne peut pas recevoir de versement en ce moment. '
               .'Choisissez un autre réseau, ou réessayez plus tard.';

        if (! self::versementPrisEnCharge($code)) {
            return 'Ce réseau ne permet pas de recevoir un versement.';
        }
        if (self::isPayoutDown($code)) {
            return $coupe;
        }
        if (Cache::get('op_out_probe:'.$code) === false) {
            return $coupe;
        }

        $issue = self::sonderVersement($pd, $code, $phone, $montant);
        self::noterSondage($code, $issue);

        if ($issue === self::FERME) {
            Cache::put('op_out_probe:'.$code, false, now()->addMinutes(self::PROBE_TTL));
            Cache::put('op_out_down:'.$code, true, now()->addMinutes(self::OUT_DOWN_TTL));
            self::prevenir($code, 'out', true);

            return $coupe;
        }

        if ($issue === self::INDETERMINE) {
            // Rien n'est mis en cache : le numéro du client suivant sera
            // peut-être bon, et un réseau qui marche ne doit pas tomber pour
            // une faute de frappe.
            return 'Ce numéro n’a pas été reconnu par ce réseau. Vérifiez-le, '
                 .'ou choisissez le réseau auquel il appartient vraiment.';
        }

        Cache::put('op_out_probe:'.$code, true, now()->addMinutes(self::PROBE_TTL));

        return null;
    }

    public static function canalVersementOuvert(Paydunya $pd, string $code, string $phone, int $montant): bool
    {
        if (self::isPayoutDown($code)) {
            return false;
        }

        $cache = Cache::get('op_out_probe:'.$code);
        if ($cache !== null) {
            return (bool) $cache;
        }

        $issue = self::sonderVersement($pd, $code, $phone, $montant);
        self::noterSondage($code, $issue);

        if ($issue === self::FERME) {
            Cache::put('op_out_probe:'.$code, false, now()->addMinutes(self::PROBE_TTL));
            Cache::put('op_out_down:'.$code, true, now()->addMinutes(self::OUT_DOWN_TTL));
            self::prevenir($code, 'out', true);

            return false;
        }

        // Refus ambigu : on refuse cet envoi-ci sans rien retenir — le numéro du
        // client suivant sera peut-être bon.
        if ($issue === self::INDETERMINE) {
            return false;
        }

        Cache::put('op_out_probe:'.$code, true, now()->addMinutes(self::PROBE_TTL));

        return true;
    }

    /** Le fournisseur dit lui-même que le canal est fermé. */
    private static function canalFerme(?string $message): bool
    {
        $m = mb_strtolower((string) $message);

        return str_contains($m, 'withdraw mode')
            && (str_contains($m, 'unvailable') || str_contains($m, 'unavailable'));
    }

    /** Refus qui touche au mode de retrait, sans dire si c'est le mode ou le numéro. */
    private static function canalRefuse(?string $message): bool
    {
        return str_contains(mb_strtolower((string) $message), 'withdraw mode');
    }

    /* ================= SANTÉ EN DIRECT (27 sept. 2026) =================
     *
     * Les encaissements ne se sondent pas (ce serait faire sonner le téléphone de
     * quelqu'un) : toutes les 30 s, on relit les VRAIS paiements des 15 dernières
     * minutes. Un réseau qui, sans aucune réussite, a refusé TOUT DE SUITE (en
     * 25 s au plus : l'opérateur n'a même pas demandé le code secret) au moins 4
     * fois, pour au moins 3 numéros différents, est grisé 10 minutes — puis rouvert
     * à l'essai ; un seul paiement réussi le rouvre aussitôt. Un seul numéro qui
     * échoue (compte du client) ne coupe jamais un réseau.
     */
    public const EVAL_MINUTES = 15;
    public const EVAL_REFUS = 4;
    public const EVAL_NUMEROS = 3;
    public const EVAL_COUPURE = 10;

    /** @return array<string, array{reussis:int, refus:int, numeros:int, coupe:bool}> */
    public static function evaluerEncaissements(): array
    {
        $depuis = now()->subMinutes(self::EVAL_MINUTES);
        $essais = [];
        foreach (\Illuminate\Support\Facades\DB::table('transactions')->whereIn('type', ['payment', 'payin', 'deposit'])->where('env', 'live')
            ->where('created_at', '>=', $depuis)->whereNotNull('method')->whereNotIn('method', ['crypto-tron', 'transfert'])->where('method', 'not like', 'crypto-%')
            ->get(['method', 'status', 'customer_phone', 'created_at', 'updated_at']) as $t) {
            $essais[$t->method][] = ['ok' => $t->status === 'completed', 'refus' => $t->status === 'failed', 'tel' => (string) $t->customer_phone,
                'duree' => abs(strtotime((string) $t->updated_at) - strtotime((string) $t->created_at))];
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('transferts')) {
            foreach (\Illuminate\Support\Facades\DB::table('transferts')->where('created_at', '>=', $depuis)
                ->get(['de_methode', 'statut', 'de_tel', 'paye_at', 'created_at', 'updated_at']) as $t) {
                $essais[$t->de_methode][] = ['ok' => $t->paye_at !== null, 'refus' => $t->statut === 'echoue' && $t->paye_at === null, 'tel' => (string) $t->de_tel,
                    'duree' => abs(strtotime((string) $t->updated_at) - strtotime((string) $t->created_at))];
            }
        }

        $bilan = [];
        foreach ($essais as $code => $liste) {
            $reussis = count(array_filter($liste, fn ($e) => $e['ok']));
            $refus = array_filter($liste, fn ($e) => $e['refus'] && $e['duree'] <= 25);
            $numeros = count(array_unique(array_column($refus, 'tel')));
            $coupe = $reussis === 0 && count($refus) >= self::EVAL_REFUS && $numeros >= self::EVAL_NUMEROS;
            if ($coupe) {
                if (! self::isDown($code)) {
                    Log::warning('Réseau '.$code.' grisé : '.count($refus).' refus immédiats pour '.$numeros.' numéros en '.self::EVAL_MINUTES.' min, aucune réussite.');
                    self::prevenir($code, 'in', true);
                }
                Cache::put('op_down:'.$code, true, now()->addMinutes(self::EVAL_COUPURE));
                Cache::put('op_down_eval:'.$code, count($refus).' refus immédiats pour '.$numeros.' numéros, aucune réussite', now()->addMinutes(self::EVAL_COUPURE));
            } elseif ($reussis > 0 && Cache::get('op_down_eval:'.$code)) {
                // Coupé par cette évaluation, et un paiement vient de passer : rouvert.
                Cache::forget('op_down:'.$code);
                Cache::forget('op_down_eval:'.$code);
                Cache::forget('op_fail:'.$code);
                self::prevenir($code, 'in', false);
            }
            $bilan[$code] = ['reussis' => $reussis, 'refus' => count($refus), 'numeros' => $numeros, 'coupe' => $coupe];
        }

        return $bilan;
    }

    /**
     * L'état de chaque réseau, là, maintenant : peut-il encaisser (payer) ? verser
     * (recevoir) ? — droits de l'admin, catalogue en base, santé en direct. Ce que
     * les fenêtres relisent toutes les 30 s pour griser (route « reseaux.etat »).
     */
    public static function instantane(): array
    {
        $enBase = \App\Models\PaymentMethod::where('type', 'mobile_money')->where('active', true)->get(['country', 'code', 'payin', 'payout'])
            ->keyBy(fn ($m) => $m->country.'|'.$m->code);
        $payin = $payout = [];
        foreach (config('operators.methods', []) as $cc => $liste) {
            foreach ($liste as $m) {
                $code = $m['code'] ?? null;
                if (! $code) {
                    continue;
                }
                $b = $enBase[$cc.'|'.$code] ?? null;
                $actif = (bool) ($m['active'] ?? false);
                $payin[$code] = $actif && $b && $b->payin && self::available($code, true);
                $payout[$code] = $actif && $b && $b->payout && self::availableForPayout($code);
            }
        }

        return ['at' => now()->toIso8601String(), 'payin' => $payin, 'payout' => $payout];
    }

    /** Forçage manuel (admin). */
    public static function forceDown(string $code, bool $down): void
    {
        if ($down) {
            Cache::put('op_down:'.$code, true, now()->addHours(6));
        } else {
            Cache::forget('op_down:'.$code);
            Cache::forget('op_fail:'.$code);
            Cache::forget('op_down_eval:'.$code);
        }
        self::prevenir($code, 'in', $down);
    }

    /** Forçage manuel du canal de versement (admin). */
    public static function forcePayoutDown(string $code, bool $down, int $heures = 6): void
    {
        if ($down) {
            Cache::put('op_out_down:'.$code, true, now()->addHours($heures));
            Cache::put('op_out_probe:'.$code, false, now()->addHours($heures));
        } else {
            Cache::forget('op_out_down:'.$code);
            Cache::forget('op_out_fail:'.$code);
            Cache::forget('op_out_probe:'.$code);
        }
        self::prevenir($code, 'out', $down);
    }

    private static function looksUnavailable(?string $message): bool
    {
        $m = mb_strtolower((string) $message);
        if ($m === '') {
            return true; // échec sans détail -> on le compte
        }
        // Erreurs de saisie -> on IGNORE (ce n'est pas l'opérateur qui est down).
        foreach (['invalid mobile', 'numéro', 'number', 'otp', 'password', 'mot de passe', 'solde', 'balance', 'insufficient'] as $userErr) {
            if (str_contains($m, $userErr)) {
                return false;
            }
        }

        return true;
    }
}
