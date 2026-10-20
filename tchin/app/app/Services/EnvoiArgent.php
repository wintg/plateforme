<?php

namespace App\Services;

use App\Models\Envoi;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Envoi d'argent d'un mobile money vers un autre, sans compte Tchin.
 *
 * L'opération se fait en deux temps que l'utilisateur ne voit pas : on encaisse
 * chez l'expéditeur, puis on verse au destinataire dès que l'encaissement est
 * confirmé. Le second temps est déclenché par l'IPN PayDunya, jamais par la
 * page — un navigateur fermé ne doit pas laisser l'argent en route.
 *
 * Le franc CFA d'Afrique de l'Ouest (XOF) et celui d'Afrique centrale (XAF)
 * ne passent pas de l'un à l'autre chez PayDunya : le Cameroun n'échange
 * qu'avec le Cameroun (EnvoiController le refuse, Paydunya::accountTransfer
 * aussi).
 */
class EnvoiArgent
{
    public function __construct(protected Paydunya $paydunya) {}

    /* ----------------------------------------------------------------- devis */

    public static function frais(int $montant): int
    {
        return (int) ceil($montant * (float) config('tchin.envoi.frais', 0.06));
    }

    /** @return array{montant:int,frais:int,net:int} */
    public static function devis(int $montant): array
    {
        $frais = self::frais($montant);

        return ['montant' => $montant, 'frais' => $frais, 'net' => max(0, $montant - $frais)];
    }

    /* --------------------------------------------------------------- limites */

    /**
     * Garde-fous anti-fraude : un plafond par opération et un nombre d'envois
     * par jour et par numéro. Renvoie le message à afficher, ou null si tout va
     * bien.
     */
    public static function limite(string $telExpediteur, int $montant): ?string
    {
        $min = (int) config('tchin.envoi.min', 500);
        $max = (int) config('tchin.envoi.max', 100_000);

        if ($montant < $min) {
            return 'Le montant minimum est de '.number_format($min, 0, ',', ' ').' FCFA.';
        }
        if ($montant > $max) {
            return 'Le montant maximum par envoi est de '.number_format($max, 0, ',', ' ').' FCFA.';
        }

        $parJour = (int) config('tchin.envoi.par_jour', 2);
        $faits   = Envoi::where('from_phone', self::chiffres($telExpediteur))
            ->where('status', '!=', Envoi::ECHOUE)
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if ($faits >= $parJour) {
            return 'Ce numéro a déjà effectué '.$parJour.' envois aujourd’hui. Réessayez demain.';
        }

        return null;
    }

    /** Un numéro se compare sur ses chiffres seuls : « +228 90 00 00 00 » = « 22890000000 ». */
    public static function chiffres(string $tel): string
    {
        return preg_replace('/\D/', '', $tel) ?: '';
    }

    /* -------------------------------------------------------------- création */

    public function creer(array $in, ?string $ip = null): Envoi
    {
        $d = self::devis((int) $in['montant']);

        return Envoi::create([
            'reference'    => 'ENV'.strtoupper(Str::random(9)),
            'from_country' => $in['from_country'],
            'from_method'  => $in['from_method'],
            'from_phone'   => self::chiffres($in['from_phone']),
            'to_country'   => $in['to_country'],
            'to_method'    => $in['to_method'],
            'to_phone'     => self::chiffres($in['to_phone']),
            'amount'       => $d['montant'],
            'fee'          => $d['frais'],
            'net'          => $d['net'],
            'status'       => Envoi::EN_ATTENTE,
            'ip'           => $ip,
        ]);
    }

    /* ------------------------------------------------------- jambe 1 : payer */

    /**
     * Débite l'expéditeur. Résultat normalisé, comme Checkout : c'est l'appelant
     * qui décide de la présentation.
     *
     * @return array{ok:bool,action:?string,redirect_url:?string,message:?string}
     */
    public function payer(Envoi $e, array $in): array
    {
        $inv = $this->paydunya->createInvoice(
            $e->amount,
            'Envoi d’argent '.$e->reference,
            config('tchin.name', 'Tchin'),
            [
                'return_url'   => route('envoi.suivi', $e->reference),
                'cancel_url'   => route('envoi.suivi', $e->reference),
                'callback_url' => url('/api/paydunya/ipn'),
            ],
            ['kind' => 'envoi', 'envoi' => $e->reference, 'country' => $e->from_country, 'method' => $e->from_method],
            'live',
        );

        if (! ($inv['ok'] ?? false) || empty($inv['token'])) {
            $e->update(['status' => Envoi::ECHOUE, 'motif' => $inv['error'] ?? 'Facture refusée.']);

            return ['ok' => false, 'action' => null, 'redirect_url' => null,
                    'message' => $inv['error'] ?? 'Service de paiement indisponible.'];
        }

        $e->update(['payin_token' => $inv['token']]);

        $res = $this->paydunya->charge('live', $e->from_method, [
            'name'    => 'Expéditeur',
            'email'   => $e->from_phone.'@envoi.tchin.tech',
            'phone'   => $e->from_phone,
            'otp'     => $in['otp'] ?? '',
            'token'   => $inv['token'],
            'country' => $e->from_country,
        ]);

        OperatorStatus::record($e->from_method, $res['ok'] ?? false, $res['message'] ?? ($res['error'] ?? null));

        // Ce que l'operateur a repondu, gardé tel quel : l'IPN qui suivra ne
        // donne souvent aucun motif, et c'est ici qu'on trouve la seule trace
        // exploitable pour comprendre un echec.
        Log::info('Envoi '.$e->reference.' — reponse operateur '.$e->from_method.' : '.json_encode([
            'ok'      => $res['ok'] ?? false,
            'message' => $res['message'] ?? null,
            'error'   => $res['error'] ?? null,
            'url'     => ! empty($res['url']),
            'montant' => $e->amount,
        ], JSON_UNESCAPED_UNICODE));

        if (! empty($res['url'])) {
            return ['ok' => true, 'action' => 'redirect', 'redirect_url' => $res['url'], 'message' => null];
        }

        if ($res['ok'] ?? false) {
            return ['ok' => true, 'action' => 'confirm_on_phone', 'redirect_url' => null,
                    'message' => 'Validez le paiement sur votre téléphone.'];
        }

        $e->update(['status' => Envoi::ECHOUE, 'motif' => $res['message'] ?? $res['error'] ?? 'Charge refusée.']);

        return ['ok' => false, 'action' => null, 'redirect_url' => null,
                'message' => $res['message'] ?? $res['error'] ?? 'Paiement refusé par l’opérateur.'];
    }

    /* ------------------------------------------------------ jambe 2 : verser */

    /**
     * Appelé depuis l'IPN quand l'encaissement est confirmé.
     *
     * Idempotent : l'IPN peut arriver plusieurs fois pour la même facture, le
     * destinataire ne doit être payé qu'une seule fois.
     */
    public function surPaiement(string $token, string $status, ?string $raison = null): void
    {
        $e = Envoi::where('payin_token', $token)->first();
        if (! $e) {
            return;
        }

        if ($status !== 'completed') {
            if ($e->status === Envoi::EN_ATTENTE) {
                // Sans cette trace on ne sait jamais POURQUOI un encaissement a
                // echoue : l'operateur laisse souvent le motif vide, et le dire
                // explicitement vaut mieux qu'un silence qu'on prendrait pour un
                // oubli de notre part.
                $raison = trim((string) $raison);
                $e->update([
                    'status' => Envoi::ECHOUE,
                    'motif'  => 'Encaissement '.$status.'. '.($raison !== ''
                        ? 'Motif de l’opérateur : '.$raison
                        : 'Aucun motif transmis par l’opérateur.'),
                ]);
                Log::warning('Envoi '.$e->reference.' : encaissement '.$status
                    .($raison !== '' ? ' — '.$raison : ' — sans motif'));
            }

            return;
        }

        /*
         * Le passage « en attente » -> « payé » est la porte d'entrée du
         * versement : il doit être franchi par un seul appel. Le fournisseur
         * envoie parfois deux notifications pour le même paiement, et deux
         * lectures simultanées du statut feraient partir l'argent deux fois.
         */
        $pris = Envoi::whereKey($e->id)
            ->where('status', Envoi::EN_ATTENTE)
            ->update(['status' => Envoi::PAYE, 'paid_at' => now()]);

        if (! $pris) {
            return;   // une autre notification s'en occupe déjà
        }

        $this->verser($e->fresh());
    }

    /**
     * Verse au destinataire — en deux temps, comme le retrait marchand.
     *
     * L'argent encaissé est arrivé sur notre compte PayDunya du pays de DÉPART.
     * Or le décaissement, lui, débite le compte du pays d'ARRIVÉE. Sans le
     * transfert compte-à-compte, le compte d'arrivée se viderait envoi après
     * envoi pendant que celui de départ gonflerait, jusqu'à ce que plus rien ne
     * puisse partir.
     *
     * Le jeton de transfert sert de verrou : une relance après un transfert
     * réussi mais un décaissement raté ne déplace pas l'argent deux fois.
     */
    public function verser(Envoi $e): void
    {
        /*
         * Second verrou, celui qui protège vraiment la sortie d'argent.
         *
         * `verser()` est appelée depuis quatre endroits — la notification, la
         * reprise, la relance automatique, le bouton de l'admin. Un seul de ces
         * appels doit pouvoir décaisser à la fois : on revendique le versement
         * par une écriture conditionnelle, et `bloquer()` rend la main en cas
         * d'échec pour que la relance suivante puisse reprendre.
         */
        $pris = Envoi::whereKey($e->id)
            ->whereNull('payout_token')
            ->whereNull('payout_claimed_at')
            ->update(['payout_claimed_at' => now()]);

        if (! $pris) {
            Log::info('Envoi '.$e->reference.' : versement déjà en cours ou déjà fait — appel ignoré.');

            return;
        }

        $comptes = (array) config('tchin.paydunya_accounts', []);
        $rappel  = url('/api/paydunya/ipn');

        // 1) Amener le net sur le compte du pays d'arrivée.
        if ($e->from_country !== $e->to_country && ! $e->transfer_token) {
            $depart  = $comptes[$e->from_country] ?? null;
            $arrivee = $comptes[$e->to_country] ?? null;

            if (! $depart || ! $arrivee) {
                $this->bloquer($e, 'Compte PayDunya manquant pour '.($depart ? $e->to_country : $e->from_country).'.');

                return;
            }

            try {
                $mv = $this->paydunya->accountTransfer($depart, $arrivee, $e->net, $rappel);
            } catch (\Throwable $ex) {
                $mv = ['error' => $ex->getMessage()];
            }

            if (! ($mv['ok'] ?? false)) {
                $this->bloquer($e, 'Transfert interne '.$e->from_country.' → '.$e->to_country.' refusé : '
                    .($mv['message'] ?? $mv['error'] ?? 'raison inconnue'));

                return;
            }

            $e->update(['transfer_token' => $mv['token'] ?? 'sans-jeton']);
        }

        // 2) Décaisser vers le numéro du destinataire.
        try {
            $res = $this->paydunya->payout($e->to_method, $e->to_phone, $e->net, $rappel);
        } catch (\Throwable $ex) {
            $res = ['error' => $ex->getMessage()];
        }

        OperatorStatus::recordPayout($e->to_method, (bool) ($res['ok'] ?? false),
            $res['message'] ?? $res['error'] ?? null);

        if ($res['ok'] ?? false) {
            // PayDunya distingue « success » (le destinataire est crédité) de
            // « pending » (l'ordre est parti, la confirmation viendra).
            $e->update([
                'status'       => ($res['status'] ?? null) === 'success' ? Envoi::TERMINE : Envoi::VERSE,
                'payout_token' => $res['token'] ?? null,
                'sent_at'      => now(),
            ]);

            return;
        }

        $this->bloquer($e, 'Décaissement refusé : '.($res['message'] ?? $res['error'] ?? 'raison inconnue'));
    }

    /**
     * Encaissé mais pas versé.
     *
     * L'argent est chez nous et quelqu'un l'attend : ça se règle à la main, et
     * ça doit se voir — d'où le statut visible en tête de la page admin.
     */
    /** Au-delà de ce délai après l'encaissement, on cesse d'essayer de verser. */
    public const DELAI_VERSEMENT_MIN = 60;

    /**
     * Quand repasser sur un envoi bloqué ?
     *
     * Serré tant qu'il reste une chance — un canal fermé chez le fournisseur
     * rouvre sans prévenir, et l'expéditeur attend. Puis on espace, et on
     * s'arrête au bout d'un jour : à ce stade, ce n'est plus une question de
     * patience mais de dossier à traiter.
     */
    public static function prochaineRelance(Envoi $e): ?\Illuminate\Support\Carbon
    {
        $depuis = $e->paid_at ?? $e->created_at;
        $age    = $depuis ? $depuis->diffInMinutes(now()) : 0;

        if ($age < 180) {
            return now()->addMinute();          // les trois premières heures : chaque minute
        }
        if ($age < 1440) {
            return now()->addMinutes(15);       // ensuite, toutes les quarts d'heure
        }

        return null;                             // au bout d'un jour, on laisse la main
    }

    /**
     * Faut-il encore essayer de verser, ou rendre l'argent ?
     *
     * Une heure d'essais infructueux suffit à conclure : le destinataire ne sera
     * pas payé aujourd'hui, et l'expéditeur a mieux à faire qu'attendre.
     */
    public static function doitRembourser(Envoi $e): bool
    {
        if ($e->refund_wanted) {
            return true;
        }
        $depuis = $e->paid_at ?? $e->created_at;

        return $depuis !== null && $depuis->lt(now()->subMinutes(self::DELAI_VERSEMENT_MIN));
    }

    protected function bloquer(Envoi $e, string $motif): void
    {
        $e->update([
            'status'            => Envoi::A_REMBOURSER,
            'motif'             => $motif,
            'next_retry_at'     => self::prochaineRelance($e),
            'payout_claimed_at' => null,   // on rend la main : la relance pourra reprendre
        ]);
        Log::error('Envoi '.$e->reference.' : '.$motif);
    }

    /**
     * Rend l'argent à l'expéditeur — pour de vrai.
     *
     * Jusqu'ici « rembourser » ne faisait que poser un mot dans la colonne
     * statut : l'exploitant croyait l'argent reparti alors que rien n'avait
     * bougé. On refait donc le chemin en sens inverse — on ramène le net sur le
     * pays de départ s'il en était sorti, puis on reverse à l'expéditeur ce qui
     * reste réellement disponible : le NET. Les frais, eux, ont déjà servi à
     * payer la commission du fournisseur sur l'encaissement — elle est prélevée
     * dès que le paiement aboutit et ne revient pas.
     *
     * $montant force une autre somme, pour les dossiers réglés à la main.
     */
    public function rembourser(Envoi $e, ?int $montant = null): array
    {
        if (! $e->paid_at) {
            return ['ok' => false, 'message' => 'Rien n’a été encaissé : il n’y a rien à rembourser.'];
        }
        if ($e->payout_token) {
            return ['ok' => false, 'message' => 'Le destinataire a déjà été payé.'];
        }
        if ($e->refund_token) {
            return ['ok' => false, 'message' => 'Déjà remboursé ('.$e->refund_token.').'];
        }

        // Priorité : la somme demandée maintenant, sinon celle décidée lors d'un
        // premier essai (les relances doivent rendre le même montant), sinon le net.
        $aRendre = $montant ?? $e->refund_amount ?? $e->net;
        $e->refund_amount = $aRendre;
        if ($aRendre < 1) {
            return ['ok' => false, 'message' => 'Montant à rembourser nul.'];
        }

        // À partir d'ici, c'est le remboursement qui sera rejoué, plus le
        // versement : les deux ne doivent jamais courir sur le même argent.
        $e->update(['refund_wanted' => true, 'next_retry_at' => null]);

        $comptes = (array) config('tchin.paydunya_accounts', []);
        $rappel  = url('/api/paydunya/ipn');

        // 1) Ramener le net sur le pays de départ, s'il en est sorti.
        if ($e->transfer_token && $e->from_country !== $e->to_country) {
            $depart  = $comptes[$e->to_country] ?? null;
            $arrivee = $comptes[$e->from_country] ?? null;

            if (! $depart || ! $arrivee) {
                return $this->echecRemboursement($e, 'Compte PayDunya manquant pour le retour '.$e->to_country.' → '.$e->from_country.'.');
            }

            try {
                $mv = $this->paydunya->accountTransfer($depart, $arrivee, $e->net, $rappel);
            } catch (\Throwable $ex) {
                $mv = ['error' => $ex->getMessage()];
            }

            if (! ($mv['ok'] ?? false)) {
                return $this->echecRemboursement($e, 'Retour '.$e->to_country.' → '.$e->from_country.' refusé : '
                    .($mv['message'] ?? $mv['error'] ?? 'raison inconnue'));
            }

            // L'argent est reparti d'où il venait : le jeton d'aller ne décrit
            // plus la réalité, et un second essai de remboursement ne doit pas
            // refaire le retour.
            $e->update(['transfer_token' => null]);
        }

        // 2) Rendre le montant complet à l'expéditeur.
        try {
            $res = $this->paydunya->payout($e->from_method, $e->from_phone, $aRendre, $rappel);
        } catch (\Throwable $ex) {
            $res = ['error' => $ex->getMessage()];
        }

        OperatorStatus::recordPayout($e->from_method, (bool) ($res['ok'] ?? false),
            $res['message'] ?? $res['error'] ?? null);

        if (! ($res['ok'] ?? false)) {
            return $this->echecRemboursement($e, 'Remboursement refusé : '.($res['message'] ?? $res['error'] ?? 'raison inconnue'));
        }

        $e->update([
            'status'       => Envoi::REMBOURSE,
            'refund_token' => $res['token'] ?? null,
            'refunded_at'  => now(),
            'motif'        => trim($e->motif."\n".number_format($aRendre, 0, ',', ' ').' FCFA rendus au '.$e->from_phone.'.'),
        ]);

        return ['ok' => true, 'message' => number_format($aRendre, 0, ',', ' ').' FCFA rendus à l’expéditeur.'];
    }

    /**
     * Un remboursement refusé n'est pas un dossier clos : la raison est souvent
     * passagère (fonds pas encore disponibles côté fournisseur). On reprogramme
     * donc, au même rythme que les versements.
     */
    protected function echecRemboursement(Envoi $e, string $motif): array
    {
        $e->update([
            'motif'         => trim($e->motif."\n".$motif),
            'refund_wanted' => true,
            'next_retry_at' => self::prochaineRelance($e),
        ]);
        Log::error('Envoi '.$e->reference.' : '.$motif);

        return ['ok' => false, 'message' => $motif];
    }
}
