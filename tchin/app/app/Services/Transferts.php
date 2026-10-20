<?php

namespace App\Services;

use App\Jobs\AvancerRetraitArgent;
use App\Models\CountryBalance;
use App\Models\FraisMarchand;
use App\Models\PaymentMethod;
use App\Models\RetraitArgent;
use App\Models\Transaction;
use App\Models\Transfert;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\NumerosMobile;
use App\Support\Sceau;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Le transfert d'un Mobile Money à un autre, depuis l'espace connecté (27 sept.
 * 2026) — le même que la page publique /envoi, mais gardé dans l'historique du
 * marchand, avec de plus hauts plafonds (200 à 1 000 000 FCFA par transfert,
 * 10 000 000 par jour).
 *
 *  1. PAIEMENT : il paie le montant depuis son Mobile Money (facture PayDunya,
 *     `kind` « transfert ») ; l'argent arrive sur notre compte PayDunya du pays
 *     qui paie. Rien ne passe par son solde marchand.
 *  2. CONVERSION : confirmé (IPN relue chez PayDunya, ou la fenêtre qui
 *     interroge), un versement est lancé — un RetraitArgent rattaché
 *     (`transfert_id`), qui ne débite aucun solde : vers un autre pays, d'abord
 *     le transfert de compte à compte PayDunya (pays qui paie → pays qui reçoit),
 *     avec la règle du jeton ;
 *  3. ENVOI : puis le versement sur le numéro, même règle (jeton noté avant,
 *     check-status, « pending » jamais remboursé seul).
 *
 * Frais : ceux du réseau qui paie (taux d'encaissement, ou frais personnalisés
 * « depot_mobile_money ») + ceux du réseau qui reçoit (taux de versement, ou
 * « retrait_mobile_money »), chacun sur le montant ; pris dedans : le numéro
 * reçoit le montant moins les deux.
 *
 * Programmé (27 sept. 2026) : il paie tout de suite ; le versement part à
 * l'heure choisie (statut « programme » ; transferts:avancer le lance). Avant
 * l'heure, il peut l'envoyer maintenant ou l'annuler (l'argent, moins les frais
 * d'encaissement, est rendu sur son solde du pays qui a payé).
 *
 * Échec du versement (réseau qui refuse, numéro refusé…) : l'argent déjà chez
 * nous — le montant moins les frais d'encaissement, déjà dépensés — est rendu
 * sur le SOLDE du marchand, dans le pays où il se trouve (celui qui reçoit si le
 * transfert PayDunya a eu lieu), avec une ligne au relevé ; il peut le retirer
 * ou le renvoyer. Pas de remboursement Mobile Money (qui pourrait échouer lui
 * aussi).
 */
class Transferts
{
    public const MINIMUM = 200;

    public const MAXIMUM = 1_000_000;

    public const MAX_JOUR = 10_000_000;

    /** Après ce délai sans confirmation, le paiement est abandonné. */
    public const DELAI_PAIEMENT_MIN = 30;

    /** Un transfert programmé : au plus tôt dans 5 minutes, au plus tard dans 30 jours. */
    public const PROGRAMME_MIN_MINUTES = 5;

    public const PROGRAMME_MAX_JOURS = 30;

    // ------------------------------------------------------------------ Le catalogue

    /** Les pays possibles : UEMOA avec un compte PayDunya (le Cameroun, autre monnaie, n'en est pas). */
    public static function pays(): array
    {
        $comptes = config('tchin.paydunya_accounts', []);

        // Seulement les pays où Tchin travaille (App\Support\Pays, 28 sept. 2026).
        return collect(\App\Support\Pays::codes())
            ->filter(fn ($c) => ! RetraitsArgent::xaf($c) && ! empty($comptes[$c]))->values()->all();
    }

    /** Ce réseau peut-il encaisser (le paiement de l'expéditeur) ? */
    public static function encaisse(string $pays, string $code): bool
    {
        // Wizall demande un code reçu par SMS après coup : pas dans cette fenêtre.
        if ($code === 'wizall-senegal') {
            return false;
        }
        $actif = collect(config('operators.methods.'.$pays, []))->where('active', true)->contains('code', $code);

        return $actif && PaymentMethod::where('type', 'mobile_money')->where('country', $pays)->where('code', $code)
            ->where('active', true)->where('payin', true)->exists()
            && OperatorStatus::available($code, true);
    }

    public static function tauxDepot(User $u, string $pays, string $code): float
    {
        if (($perso = FraisMarchand::taux($u->id, 'depot_mobile_money')) !== null) {
            return $perso;
        }

        return round((float) PaymentMethod::where('country', $pays)->where('code', $code)->value('payin_fee') / 100, 5);
    }

    public static function tauxRetrait(User $u, string $pays, string $code): float
    {
        return RetraitsArgent::tauxFrais($u, $pays, $code);
    }

    public static function fraisSur(int $montant, float $taux): int
    {
        return (int) ceil($montant * $taux - 1e-9);
    }

    /** Ce qu'il a déjà transféré aujourd'hui (paiements échoués exclus). */
    public static function faitAujourdhui(User $u): int
    {
        return (int) Transfert::where('user_id', $u->id)->where('statut', '!=', 'echoue')
            ->where('created_at', '>=', now()->startOfDay())->sum('montant');
    }

    // ------------------------------------------------------------------ Le devis

    /**
     * Vérifie tout et calcule les frais ; lève \DomainException (message pour le
     * client) si ce n'est pas possible. Rien n'est créé.
     */
    public static function devis(User $u, array $d): array
    {
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour transférer de l’argent.');
        }
        $dePays = strtoupper((string) ($d['de_pays'] ?? ''));
        $versPays = strtoupper((string) ($d['vers_pays'] ?? ''));
        $deMethode = (string) ($d['de_methode'] ?? '');
        $versMethode = (string) ($d['vers_methode'] ?? '');
        $montant = (int) ($d['montant'] ?? 0);
        $pays = self::pays();
        if (! in_array($dePays, $pays, true) || ! in_array($versPays, $pays, true)) {
            throw new \DomainException('Pays non pris en charge.');
        }
        if (! self::encaisse($dePays, $deMethode)) {
            throw new \DomainException('Ce réseau ne peut pas payer en ce moment. Choisissez-en un autre.');
        }
        if (! RetraitsArgent::verse($versPays, $versMethode)) {
            throw new \DomainException('Ce réseau ne peut pas recevoir en ce moment. Choisissez-en un autre.');
        }
        $deTel = NumerosMobile::national($dePays, (string) ($d['de_tel'] ?? ''));
        $v = NumerosMobile::verifier($dePays, $deMethode, $deTel);
        if ($v['ok'] === false) {
            throw new \DomainException('Numéro qui paie : '.($v['message'] ?? 'numéro invalide pour ce réseau.'));
        }
        $versTel = NumerosMobile::national($versPays, (string) ($d['vers_tel'] ?? ''));
        $v = NumerosMobile::verifier($versPays, $versMethode, $versTel);
        if ($v['ok'] === false) {
            throw new \DomainException('Numéro qui reçoit : '.($v['message'] ?? 'numéro invalide pour ce réseau.'));
        }
        if ($dePays === $versPays && $deTel === $versTel && $deMethode === $versMethode) {
            throw new \DomainException('Le numéro qui paie et celui qui reçoit sont les mêmes.');
        }
        if ($montant < self::MINIMUM || $montant > self::MAXIMUM) {
            throw new \DomainException('Entre '.self::f(self::MINIMUM).' et '.self::f(self::MAXIMUM).' par transfert.');
        }
        $deja = self::faitAujourdhui($u);
        if ($deja + $montant > self::MAX_JOUR) {
            throw new \DomainException('Limite de '.self::f(self::MAX_JOUR).' par jour : il vous reste '.self::f(max(0, self::MAX_JOUR - $deja)).'.');
        }
        $tauxDepot = self::tauxDepot($u, $dePays, $deMethode);
        $tauxRetrait = self::tauxRetrait($u, $versPays, $versMethode);
        $fraisDepot = self::fraisSur($montant, $tauxDepot);
        $fraisRetrait = self::fraisSur($montant, $tauxRetrait);
        $net = $montant - $fraisDepot - $fraisRetrait;
        if ($net < RetraitsArgent::minimumNet($versMethode)) {
            throw new \DomainException('Après les frais, le numéro recevrait moins de '.self::f(RetraitsArgent::minimumNet($versMethode)).', le minimum de ce réseau : augmentez le montant.');
        }
        $prevu = null;
        if (! empty($d['envoi_prevu'])) {
            try {
                $prevu = \Illuminate\Support\Carbon::parse((string) $d['envoi_prevu'])->utc();
            } catch (\Throwable) {
                throw new \DomainException('Heure d’envoi invalide.');
            }
            if ($prevu->lt(now()->addMinutes(self::PROGRAMME_MIN_MINUTES - 1))) {
                throw new \DomainException('Programmez l’envoi au moins '.self::PROGRAMME_MIN_MINUTES.' minutes à l’avance.');
            }
            if ($prevu->gt(now()->addDays(self::PROGRAMME_MAX_JOURS))) {
                throw new \DomainException('Programmez l’envoi dans les '.self::PROGRAMME_MAX_JOURS.' prochains jours.');
            }
        }

        return [
            'de_pays' => $dePays, 'de_methode' => $deMethode, 'de_tel' => $deTel,
            'vers_pays' => $versPays, 'vers_methode' => $versMethode, 'vers_tel' => $versTel,
            'montant' => $montant, 'taux_depot' => $tauxDepot, 'taux_retrait' => $tauxRetrait,
            'frais_depot' => $fraisDepot, 'frais_retrait' => $fraisRetrait, 'frais' => $fraisDepot + $fraisRetrait, 'net' => $net,
            'envoi_prevu_at' => $prevu,
        ];
    }

    // ------------------------------------------------------------------ La demande : le paiement

    /**
     * Crée le transfert et lance le paiement chez l'opérateur. Renvoie ce que la
     * fenêtre doit montrer (valider sur le téléphone, ouvrir l'appli, composer un
     * code…). Lève \DomainException si ce n'est pas possible.
     */
    public static function demander(User $u, array $d, string $cle): array
    {
        if ($deja = Transfert::where('user_id', $u->id)->where('cle', $cle)->first()) {
            return self::etat($deja);
        }
        $p = self::devis($u, $d);
        $moyen = collect(config('operators.methods.'.$p['de_pays'], []))->firstWhere('code', $p['de_methode']) ?? [];
        $flow = $moyen['flow'] ?? 'push';
        $otp = trim((string) ($d['otp'] ?? ''));
        if ($flow === 'otp' && $otp === '') {
            throw new \DomainException('Ce réseau demande un code de validation.');
        }
        // Ne jamais encaisser ce qu'on ne pourra pas verser (réseau fermé, numéro inconnu du réseau…).
        if ($obstacle = OperatorStatus::obstacleAuVersement(app(Paydunya::class), $p['vers_methode'], $p['vers_tel'], $p['net'])) {
            throw new \DomainException($obstacle);
        }

        try {
            $t = Transfert::create($p + ['jeton' => (string) Str::uuid(), 'user_id' => $u->id, 'cle' => $cle, 'statut' => 'paiement']);
        } catch (UniqueConstraintViolationException) {
            return self::etat(Transfert::where('user_id', $u->id)->where('cle', $cle)->firstOrFail());
        }

        $pd = app(Paydunya::class);
        $inv = $pd->createInvoice(
            $t->montant,
            'Transfert '.config('tchin.name', 'Tchin'),
            $u->business_name ?: config('tchin.name', 'Tchin'),
            [
                'return_url'   => url('/tableau-de-bord?transfert='.$t->jeton),
                'cancel_url'   => url('/tableau-de-bord?transfert='.$t->jeton),
                'callback_url' => url('/api/paydunya/ipn'),
            ],
            ['kind' => 'transfert', 'transfert' => $t->jeton, 'user_id' => $u->id, 'country' => $t->de_pays, 'method' => $t->de_methode],
            'live',
        );
        if (! ($inv['ok'] ?? false) || empty($inv['token'])) {
            $t->update(['statut' => 'echoue', 'motif' => mb_substr('Facture refusée : '.($inv['error'] ?? '?'), 0, 250), 'fini_at' => now()]);
            throw new \DomainException('Le service de paiement ne répond pas. Réessayez dans un instant.');
        }
        $t->update(['payin_token' => $inv['token']]);

        $res = $pd->charge('live', $t->de_methode, [
            'name'    => $u->business_name ?: ($u->email ?: 'Client'),
            'email'   => $u->email,
            'phone'   => $t->de_tel,
            'otp'     => $otp,
            'token'   => $inv['token'],
            'country' => $t->de_pays,
        ]);
        OperatorStatus::record($t->de_methode, (bool) ($res['ok'] ?? false), $res['message'] ?? ($res['error'] ?? null));
        Log::info('Transfert #'.$t->id.' — réponse '.$t->de_methode.' : '.json_encode(['ok' => $res['ok'] ?? false,
            'message' => $res['message'] ?? null, 'error' => $res['error'] ?? null, 'url' => ! empty($res['url'])], JSON_UNESCAPED_UNICODE));

        if (! ($res['ok'] ?? false) && empty($res['url'])) {
            $message = $res['message'] ?? $res['error'] ?? 'Paiement refusé par l’opérateur.';
            $t->update(['statut' => 'echoue', 'motif' => mb_substr($message, 0, 250), 'fini_at' => now()]);
            throw new \DomainException($message);
        }

        $message = trim((string) ($res['message'] ?? ''));
        $ussd = preg_match('/[*#][0-9*#]{2,}#/', $message, $m) ? $m[0]
            : (\App\Http\Controllers\DepositController::CODE_APRES[$t->de_methode] ?? null);
        $action = ['flow' => $flow, 'url' => $res['url'] ?? null, 'liens' => $res['liens'] ?? [], 'ussd' => $ussd];
        Cache::put('transfert_action_'.$t->id, $action, now()->addHour());

        return self::etat($t->fresh());
    }

    // ------------------------------------------------------------------ Le paiement confirmé : l'envoi

    /**
     * L'IPN (déjà relue chez PayDunya) ou la fenêtre : le paiement a abouti — ou
     * non. Idempotent : le passage « paiement » → « envoi » ne se fait qu'une fois.
     */
    public static function surPaiement(string $token, string $status, int $montantPaye = 0, ?string $raison = null): void
    {
        $t = Transfert::where('payin_token', $token)->first();
        if (! $t) {
            return;
        }
        if ($status !== 'completed') {
            if (in_array($status, ['failed', 'cancelled'], true)) {
                $raison = trim((string) $raison);
                Transfert::whereKey($t->id)->where('statut', 'paiement')->update([
                    'statut' => 'echoue', 'fini_at' => now(),
                    'motif' => mb_substr('Paiement '.($status === 'cancelled' ? 'annulé' : 'refusé').($raison !== '' ? ' : '.$raison : '.'), 0, 250),
                ]);
            }

            return;
        }
        if ($montantPaye > 0 && $montantPaye !== (int) $t->montant) {
            self::alerte('🚨 Transfert #'.$t->id.' : PayDunya dit '.$montantPaye.' F payés, le transfert en attend '.$t->montant.' — rien lancé.');

            return;
        }
        // Programmé pour plus tard : payé, le versement attendra l'heure (transferts:avancer).
        if ($t->envoi_prevu_at && $t->envoi_prevu_at->gt(now())) {
            Transfert::whereKey($t->id)->where('statut', 'paiement')->update(['statut' => 'programme', 'paye_at' => now()]);

            return;
        }
        $pris = Transfert::whereKey($t->id)->where('statut', 'paiement')->update(['statut' => 'envoi', 'paye_at' => now()]);
        if ($pris) {
            self::lancerVersement($t->fresh());
        }
    }

    /** Le versement : un RetraitArgent rattaché, qui ne débite aucun solde (l'argent vient du paiement). */
    public static function lancerVersement(Transfert $t): void
    {
        if ($t->retrait_argent_id || $t->statut !== 'envoi') {
            return;
        }
        try {
            $r = RetraitArgent::create([
                'jeton' => (string) Str::uuid(), 'user_id' => $t->user_id, 'transaction_id' => null, 'cle' => 'trf'.$t->id,
                'pays_source' => $t->de_pays, 'pays_reception' => $t->vers_pays, 'methode' => $t->vers_methode,
                'telephone' => $t->vers_tel,
                // Ce qui est chez nous une fois l'encaissement payé : le montant moins ses frais.
                'montant' => $t->montant - $t->frais_depot, 'taux_frais' => $t->taux_retrait, 'frais' => $t->frais_retrait,
                'frais_transfert' => 0, 'net' => $t->net,
                'etape' => $t->de_pays !== $t->vers_pays ? 'transfert' : 'versement', 'statut' => 'en_cours',
                'transfert_id' => $t->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            $r = RetraitArgent::where('user_id', $t->user_id)->where('cle', 'trf'.$t->id)->firstOrFail();
        }
        Transfert::whereKey($t->id)->update(['retrait_argent_id' => $r->id]);
        AvancerRetraitArgent::dispatch($r->id);
    }

    /** Un transfert programmé part tout de suite (à l'heure, ou « Envoyer maintenant »). */
    public static function envoyerMaintenant(Transfert $t): bool
    {
        if (! Transfert::whereKey($t->id)->where('statut', 'programme')->update(['statut' => 'envoi', 'envoi_prevu_at' => now()])) {
            return false;
        }
        self::lancerVersement($t->fresh());

        return true;
    }

    /**
     * Annuler un transfert programmé avant son heure : rien n'est parti ; l'argent
     * (montant moins les frais d'encaissement, déjà dépensés) est rendu sur le solde
     * du pays qui a payé — c'est là, sur notre compte PayDunya, qu'il se trouve.
     */
    public static function annuler(Transfert $t): bool
    {
        $montant = (int) $t->montant - (int) $t->frais_depot;
        $fait = DB::transaction(function () use ($t, $montant) {
            if (! Transfert::whereKey($t->id)->where('statut', 'programme')->update([
                'statut' => 'rendu', 'rendu_pays' => $t->de_pays, 'rendu_montant' => $montant,
                'motif' => 'Envoi programmé annulé.', 'fini_at' => now()])) {
                return false;
            }
            CountryBalance::firstOrCreate(['user_id' => $t->user_id, 'country' => $t->de_pays], ['balance' => 0])->increment('balance', $montant);
            User::whereKey($t->user_id)->increment('balance', $montant);
            $tx = Transaction::withoutEvents(fn () => Transaction::create([
                'user_id' => $t->user_id, 'type' => 'deposit', 'country' => $t->de_pays, 'method' => 'transfert',
                'method_name' => 'Transfert programmé annulé — rendu', 'amount' => $montant, 'fee' => 0, 'net' => $montant,
                'status' => 'completed', 'env' => 'live', 'provider_token' => 'trfa_'.$t->jeton, 'credited' => true, 'source' => 'transfert',
            ]));
            Sceau::sceller($tx->id);

            return true;
        });
        if ($fait) {
            self::alerte('↩️ Transfert programmé #'.$t->id.' annulé : '.$montant.' F rendus sur le solde '.$t->de_pays.' du compte #'.$t->user_id.'.');
        }

        return $fait;
    }

    /** Appelé par RetraitsArgent::reussir (dans sa transaction) : le numéro a reçu. */
    public static function reussi(RetraitArgent $r): void
    {
        $t = Transfert::find($r->transfert_id);
        if (! $t || ! Transfert::whereKey($t->id)->where('statut', 'envoi')->update(['statut' => 'reussi', 'fini_at' => now()])) {
            return;
        }
        self::avis($t->user, new Avis('envoi', 'Transfert réussi',
            self::f((int) $t->net).' envoyés au '.$t->vers_tel.' ('.Payments::methodName($t->vers_methode).').', (int) $t->net, '-', route('dashboard')));
    }

    /**
     * Appelé par RetraitsArgent::echouer (dans sa transaction) : le versement n'a
     * pas pu se faire. L'argent (montant moins les frais d'encaissement) est rendu
     * sur le solde du pays où il se trouve, avec une ligne au relevé.
     */
    public static function rendre(RetraitArgent $r, string $motif): void
    {
        $t = Transfert::find($r->transfert_id);
        if (! $t || $t->statut !== 'envoi') {
            return;
        }
        $pays = $r->transfere_at ? $r->pays_reception : $r->pays_source;
        $montant = (int) $r->montant;
        CountryBalance::firstOrCreate(['user_id' => $t->user_id, 'country' => $pays], ['balance' => 0])->increment('balance', $montant);
        User::whereKey($t->user_id)->increment('balance', $montant);
        $tx = Transaction::withoutEvents(fn () => Transaction::create([
            'user_id' => $t->user_id, 'type' => 'deposit', 'country' => $pays, 'method' => 'transfert',
            'method_name' => 'Transfert non abouti — rendu', 'amount' => $montant, 'fee' => 0, 'net' => $montant,
            'status' => 'completed', 'env' => 'live', 'provider_token' => 'trfr_'.$t->jeton, 'credited' => true, 'source' => 'transfert',
        ]));
        Sceau::sceller($tx->id);
        Transfert::whereKey($t->id)->update(['statut' => 'rendu', 'rendu_pays' => $pays, 'rendu_montant' => $montant,
            'motif' => mb_substr($motif, 0, 250), 'fini_at' => now()]);
        $nom = collect(config('operators.countries', []))->firstWhere('code', $pays)['name'] ?? $pays;
        self::avis($t->user, new Avis('echec', 'Envoi non abouti',
            'Le transfert vers le '.$t->vers_tel.' n’a pas pu se faire. '.self::f($montant).' sont sur votre solde '.$nom.'.', $montant, '+', route('dashboard')));
        self::alerte('↩️ Transfert #'.$t->id.' non abouti ('.$motif.') : '.$montant.' F rendus sur le solde '.$pays.' du compte #'.$t->user_id.'.');
    }

    // ------------------------------------------------------------------ Suivi et rattrapage

    /** Où en est ce transfert ? (la fenêtre le demande toutes les 3 s) */
    public static function suivre(Transfert $t): array
    {
        // Le paiement tarde : on relit la facture chez PayDunya (au plus toutes les 15 s).
        if ($t->statut === 'paiement' && $t->payin_token && $t->created_at->lt(now()->subSeconds(15))
            && Cache::add('transfert_verifie_'.$t->id, 1, 15)) {
            self::relirePaiement($t);
            $t->refresh();
        }
        // Payé mais le versement n'a pas démarré (coupure entre les deux) : on le lance.
        if ($t->statut === 'envoi' && ! $t->retrait_argent_id) {
            self::lancerVersement($t);
            $t->refresh();
        }

        return self::etat($t);
    }

    public static function relirePaiement(Transfert $t): void
    {
        try {
            $res = app(Paydunya::class)->invoiceStatus('live', (string) $t->payin_token);
            if (($res['ok'] ?? false) && in_array($res['status'] ?? '', ['completed', 'failed', 'cancelled'], true)) {
                self::surPaiement((string) $t->payin_token, $res['status'], (int) ($res['amount'] ?? 0));
            }
        } catch (\Throwable $e) {
            Log::warning('Transfert #'.$t->id.' : paiement illisible — '.$e->getMessage());
        }
    }

    /** Chaque minute : les paiements qui tardent, les versements pas lancés, les paiements abandonnés. */
    public static function rattraper(): int
    {
        $n = 0;
        Transfert::where('statut', 'paiement')->whereNotNull('payin_token')->where('updated_at', '<', now()->subMinute())
            ->orderBy('id')->limit(20)->get()->each(function (Transfert $t) use (&$n) {
                $t->touch();
                self::relirePaiement($t);
                $t->refresh();
                if ($t->statut === 'paiement' && $t->created_at->lt(now()->subMinutes(self::DELAI_PAIEMENT_MIN))) {
                    Transfert::whereKey($t->id)->where('statut', 'paiement')->update(['statut' => 'echoue', 'fini_at' => now(),
                        'motif' => 'Paiement non confirmé après '.self::DELAI_PAIEMENT_MIN.' minutes.']);
                }
                $n++;
            });
        Transfert::where('statut', 'envoi')->whereNull('retrait_argent_id')->where('updated_at', '<', now()->subMinute())
            ->limit(20)->get()->each(function (Transfert $t) use (&$n) { self::lancerVersement($t); $n++; });
        // Les transferts programmés arrivés à l'heure.
        Transfert::where('statut', 'programme')->where('envoi_prevu_at', '<=', now())->orderBy('envoi_prevu_at')->limit(30)->get()
            ->each(function (Transfert $t) use (&$n) { self::envoyerMaintenant($t) && $n++; });

        return $n;
    }

    /**
     * Pour la fenêtre : le statut et les trois étapes (paiement, conversion, envoi).
     * étape : attente · en_cours · fait · echoue · operateur · rendu
     */
    public static function etat(Transfert $t): array
    {
        $r = $t->retrait_argent_id ? RetraitArgent::find($t->retrait_argent_id) : null;
        $paiement = match ($t->statut) { 'paiement' => 'en_cours', 'echoue' => 'echoue', default => 'fait' };
        $conversion = 'attente';
        $envoi = 'attente';
        // Programmé : payé ; la conversion et l'envoi attendent l'heure.
        if ($t->statut === 'programme') {
            $conversion = $envoi = 'programme';
        }
        // Rendu sans versement (programmé puis annulé) : rien n'est parti.
        if (in_array($t->statut, ['envoi', 'reussi', 'rendu'], true) && $t->retrait_argent_id) {
            $conversion = $t->statut !== 'envoi' || ($r && ($r->etape !== 'transfert')) ? 'fait' : 'en_cours';
            $envoi = match (true) {
                $t->statut === 'reussi' => 'fait',
                $t->statut === 'rendu' => 'rendu',
                $r && $r->statut_pd === 'pending' => 'operateur',
                $conversion === 'fait' => 'en_cours',
                default => 'attente',
            };
        }
        $rapide = $t->statut === 'echoue' && ! $t->paye_at && abs($t->created_at->diffInSeconds($t->updated_at)) <= 20;

        return [
            'ok' => true, 'jeton' => $t->jeton, 'statut' => $t->statut,
            'de_pays' => $t->de_pays, 'de_methode' => $t->de_methode, 'de_tel' => $t->de_tel,
            'vers_pays' => $t->vers_pays, 'vers_methode' => $t->vers_methode, 'vers_tel' => $t->vers_tel,
            'montant' => (int) $t->montant, 'frais' => (int) $t->frais, 'net' => (int) $t->net,
            'etapes' => ['paiement' => $paiement, 'conversion' => $conversion, 'envoi' => $envoi],
            'action' => $t->statut === 'paiement' ? Cache::get('transfert_action_'.$t->id) : null,
            'rapide' => $rapide, 'motif' => $t->motif,
            'rendu' => $t->statut === 'rendu' ? ['pays' => $t->rendu_pays, 'montant' => (int) $t->rendu_montant] : null,
            'annule' => $t->statut === 'rendu' && ! $t->retrait_argent_id,
            'prevu' => $t->envoi_prevu_at?->toIso8601String(),
            'date' => $t->created_at->toIso8601String(),
        ];
    }

    /** Les derniers transferts du marchand, pour l'historique de la fenêtre. */
    public static function historique(User $u, int $n = 20): array
    {
        return Transfert::where('user_id', $u->id)->latest('id')->limit($n)->get()
            ->map(fn (Transfert $t) => [
                'jeton' => $t->jeton, 'statut' => $t->statut, 'date' => $t->created_at->toIso8601String(),
                'de_pays' => $t->de_pays, 'de_methode' => $t->de_methode, 'de_tel' => $t->de_tel,
                'vers_pays' => $t->vers_pays, 'vers_methode' => $t->vers_methode, 'vers_tel' => $t->vers_tel,
                'montant' => (int) $t->montant, 'frais' => (int) $t->frais, 'net' => (int) $t->net,
                'prevu' => $t->envoi_prevu_at?->toIso8601String(),
            ])->all();
    }

    /**
     * Les numéros déjà utilisés, les plus récents d'abord (5 de chaque côté) : ceux
     * qui ont payé, ceux qui ont reçu — avec leur pays et leur réseau.
     */
    public static function recents(User $u): array
    {
        $liste = Transfert::where('user_id', $u->id)->where('statut', '!=', 'echoue')->latest('id')->limit(60)
            ->get(['de_pays', 'de_methode', 'de_tel', 'vers_pays', 'vers_methode', 'vers_tel']);
        $cote = fn (string $c) => $liste->map(fn ($t) => ['pays' => $t->{$c.'_pays'}, 'methode' => $t->{$c.'_methode'}, 'tel' => $t->{$c.'_tel'}])
            ->unique(fn ($x) => $x['pays'].$x['tel'])->take(5)->values()->all();

        return ['de' => $cote('de'), 'vers' => $cote('vers')];
    }

    // ------------------------------------------------------------------ Outils

    private static function f(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}")."\u{00A0}FCFA";
    }

    private static function avis(?User $u, Avis $avis): void
    {
        try {
            Avis::envoyer($u, $avis);
        } catch (\Throwable $e) {
            Log::warning('Avis transfert : '.$e->getMessage());
        }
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
