<?php

namespace App\Services;

use App\Jobs\AvancerRetraitArgent;
use App\Models\CountryBalance;
use App\Models\FraisMarchand;
use App\Models\PaymentMethod;
use App\Models\RetraitArgent;
use App\Models\Transaction;
use App\Models\User;
use App\Support\NumerosMobile;
use App\Support\Sceau;
use App\Support\Tarifs;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les retraits Mobile Money du tableau de bord (26 sept. 2026).
 *
 * Le client choisit le solde à retirer, le pays où il reçoit (même zone : le
 * FCFA CEMAC du Cameroun ne sort qu'au Cameroun), son numéro (le réseau est
 * reconnu par le numéro) et le montant. Les frais sont PRIS DANS le montant :
 * vers un autre pays, d'abord le transfert entre soldes (Tarifs::transfertSoldes,
 * réglé dans l'admin), puis le taux du réseau en base (payment_methods.payout_fee)
 * ou ses frais personnalisés (« retrait_mobile_money ») sur le reste.
 *
 * demander() débite le solde tout de suite (réservation atomique), puis le
 * travail se fait hors de la page : un travail en file (AvancerRetraitArgent)
 * par étape, et la commande retraits:avancer chaque minute en rattrapage :
 *
 *  1. TRANSFERT (seulement si le pays de réception n'est pas celui du solde) :
 *     un vrai transfert entre soldes, comme « Déplacer » (27 sept. 2026) — au
 *     relevé du marchand dès la demande (« Transfert Bénin → Togo », frais de
 *     l'admin), puis chez PayDunya : compte du pays du solde → compte du pays de
 *     réception (withdraw_mode « paydunya », debit_account_number), le montant
 *     moins les frais du transfert. Le versement part ensuite du solde du pays de
 *     réception ; un échec y rend l'argent.
 *  2. VERSEMENT sur le numéro (get-invoice → submit-invoice). Avant, le compte
 *     du pays de réception est approvisionné s'il n'a pas de quoi payer
 *     (financer() : depuis le compte UEMOA le mieux garni).
 *
 * La règle de PayDunya est appliquée à la lettre : un jeton est noté AVANT sa
 * soumission ; toute réponse autre que « 00 » (ou pas de réponse) se tranche
 * avec check-status : « created » → resoumettre le même jeton, « pending » →
 * attendre, « success » → clore, « failed » → clore et rembourser. On ne
 * rembourse que quand on est SÛR que rien n'est parti.
 */
class RetraitsArgent
{
    public const MINIMUM = 500;

    public const MAXIMUM = 1_500_000;

    /** Ce que le numéro reçoit au moins, frais déduits (minimum de PayDunya). */
    public const NET_MINIMUM = 200;

    /** Les réseaux au minimum plus haut chez PayDunya (réponse à get-invoice, 26 sept. 2026). */
    public const MINIMUMS = ['djamo-senegal' => 500, 'djamo-ci' => 500, 'orange-money-mali' => 500];

    public static function minimumNet(string $methode): int
    {
        return max(self::NET_MINIMUM, self::MINIMUMS[$methode] ?? 0);
    }

    public const MESSAGE_SECURITE = 'Retrait suspendu par un contrôle de sécurité. Notre équipe vérifie votre compte, contactez le support.';

    // ------------------------------------------------------------------ Règles

    public static function xaf(string $pays): bool
    {
        return in_array($pays, config('tchin.xaf_countries', ['CM']), true);
    }

    public static function memeZone(string $a, string $b): bool
    {
        return self::xaf($a) === self::xaf($b);
    }

    /** Le réseau verse-t-il dans ce pays (en base, et sain d'après la sonde) ? */
    public static function verse(string $pays, string $code): bool
    {
        return PaymentMethod::where('country', $pays)->where('code', $code)->where('type', 'mobile_money')
            ->where('active', true)->where('payout', true)->exists()
            && OperatorStatus::availableForPayout($code);
    }

    /** Taux des frais : personnalisés du marchand, sinon celui du réseau en base, sinon la grille. */
    public static function tauxFrais(User $u, string $pays, string $code): float
    {
        if (($perso = FraisMarchand::taux($u->id, 'retrait_mobile_money')) !== null) {
            return $perso;
        }
        $fee = PaymentMethod::where('country', $pays)->where('code', $code)->value('payout_fee');
        if ($fee !== null) {
            return round((float) $fee / 100, 5);
        }

        return FeeSchedule::payoutRate($pays, FeeSchedule::monthlyPayoutVolume($u->id));
    }

    public static function frais(int $montant, float $taux): int
    {
        return (int) ceil($montant * $taux - 1e-9);
    }

    /** Les frais du transfert entre soldes, vers un autre pays : le tarif de l'admin (Tarifs::transfertSoldes, en %). */
    public static function fraisTransfert(string $source, string $reception, int $montant): int
    {
        return $source === $reception ? 0 : (int) ceil($montant * Tarifs::transfertSoldes() / 100 - 1e-9);
    }

    // ------------------------------------------------------------------ La demande

    /**
     * Débite le solde et lance le retrait. Lève \DomainException (message pour
     * le client) si ce n'est pas possible ; rien n'est alors débité.
     */
    public static function demander(User $u, array $d): RetraitArgent
    {
        $source = strtoupper((string) $d['source']);
        $reception = strtoupper((string) $d['reception']);
        $methode = (string) $d['methode'];
        $montant = (int) $d['montant'];
        $cle = (string) $d['cle'];

        if ($deja = RetraitArgent::where('user_id', $u->id)->where('cle', $cle)->first()) {
            return $deja; // la même demande envoyée deux fois
        }
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour effectuer un retrait.');
        }
        $comptes = config('tchin.paydunya_accounts', []);
        if (empty($comptes[$source]) || empty($comptes[$reception])) {
            throw new \DomainException('Pays non pris en charge.');
        }
        if (! self::memeZone($source, $reception)) {
            throw new \DomainException('Le solde Cameroun (FCFA CEMAC) ne peut être retiré qu’au Cameroun, et les soldes UEMOA seulement dans les pays UEMOA.');
        }
        if (! self::verse($reception, $methode)) {
            throw new \DomainException('Ce réseau ne verse pas pour le moment. Choisissez-en un autre.');
        }
        $telephone = NumerosMobile::national($reception, (string) $d['telephone']);
        $v = NumerosMobile::verifier($reception, $methode, $telephone);
        if ($v['ok'] === false) {
            throw new \DomainException($v['message'] ?? 'Ce numéro ne correspond pas à ce réseau.');
        }
        if ($montant < self::MINIMUM || $montant > self::MAXIMUM) {
            throw new \DomainException('Le retrait doit être entre '.number_format(self::MINIMUM, 0, ',', ' ').' et '.number_format(self::MAXIMUM, 0, ',', ' ').' FCFA.');
        }
        $taux = self::tauxFrais($u, $reception, $methode);
        // Vers un autre pays : d'abord le transfert entre soldes (tarif de l'admin), puis le réseau sur le reste.
        $fraisTransfert = self::fraisTransfert($source, $reception, $montant);
        $frais = $fraisTransfert + self::frais($montant - $fraisTransfert, $taux);
        $net = $montant - $frais;
        if ($net < self::minimumNet($methode)) {
            throw new \DomainException('Après les frais, le numéro recevrait moins de '.self::minimumNet($methode).' FCFA, le minimum de ce réseau : augmentez le montant.');
        }
        if (! Sceau::compteSain($u->id)) {
            throw new \DomainException(self::MESSAGE_SECURITE);
        }

        try {
            $r = DB::transaction(function () use ($u, $source, $reception, $methode, $telephone, $montant, $taux, $frais, $fraisTransfert, $net, $cle) {
                // Réservation atomique : deux demandes en même temps ne dépensent pas deux fois.
                $pris = CountryBalance::where('user_id', $u->id)->where('country', $source)
                    ->where('balance', '>=', $montant)->decrement('balance', $montant);
                if (! $pris) {
                    throw new \DomainException('Solde insuffisant.');
                }
                User::whereKey($u->id)->decrement('balance', $montant);

                $jeton = (string) Str::uuid();
                $croise = $reception !== $source;
                // Vers un autre pays : le transfert entre soldes, au relevé tout de suite (le registre est
                // déjà juste : le solde source vient d'être débité de tout). Sans avis : celui du retrait suffit.
                if ($croise) {
                    $trf = Transaction::withoutEvents(fn () => Transaction::create([
                        'user_id' => $u->id, 'type' => 'transfer', 'country' => $source, 'method' => 'transfer-'.strtolower($reception),
                        'method_name' => 'Transfert '.$source.' → '.$reception, 'amount' => $montant, 'fee' => $fraisTransfert,
                        'net' => $montant - $fraisTransfert, 'status' => 'completed', 'env' => 'live',
                        'provider_token' => 'trf_'.$jeton, 'credited' => true, 'source' => 'retrait',
                    ]));
                    Sceau::sceller($trf->id);
                }
                $tx = Transaction::create([
                    'user_id'        => $u->id,
                    'type'           => 'payout',
                    'country'        => $reception,         // versé depuis le solde du pays de réception (après le transfert)
                    'method'         => $methode,
                    'method_name'    => Payments::methodName($methode),
                    'amount'         => $montant - $fraisTransfert,
                    'fee'            => $frais - $fraisTransfert,
                    'net'            => $net,
                    'customer_phone' => $telephone,
                    'status'         => 'pending',
                    'env'            => 'live',
                    'provider_token' => 'ret_'.$jeton,
                    'credited'       => true,               // débité
                    'source'         => 'retrait',          // suivi par RetraitsArgent, pas par payouts:reconcile
                ]);

                return RetraitArgent::create([
                    'jeton' => $jeton, 'user_id' => $u->id, 'transaction_id' => $tx->id, 'cle' => $cle,
                    'pays_source' => $source, 'pays_reception' => $reception, 'methode' => $methode,
                    'telephone' => $telephone, 'montant' => $montant, 'taux_frais' => $taux, 'frais' => $frais,
                    'frais_transfert' => $fraisTransfert, 'net' => $net, 'etape' => $croise ? 'transfert' : 'versement', 'statut' => 'en_cours',
                    // Remboursé, en cas d'échec, sur le solde du pays de réception : l'argent y a été déplacé.
                    'repartition' => $croise ? [$reception => $montant - $fraisTransfert] : null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return RetraitArgent::where('user_id', $u->id)->where('cle', $cle)->firstOrFail();
        }

        AvancerRetraitArgent::dispatch($r->id);

        return $r;
    }

    // ------------------------------------------------------------------ L'avancement

    /**
     * Fait avancer un retrait d'UNE étape (transfert, ou versement). Un seul
     * travail à la fois par retrait (verrou). Renvoie son statut.
     */
    public static function avancer(int $id): string
    {
        $verrou = Cache::lock('retrait_argent_'.$id, 170);
        if (! $verrou->get()) {
            return (string) (RetraitArgent::whereKey($id)->value('statut') ?? 'en_cours');
        }
        try {
            @set_time_limit(170);
            $r = RetraitArgent::find($id);
            if (! $r || $r->statut !== 'en_cours') {
                return $r?->statut ?? 'echoue';
            }
            $r->touch();
            if ($r->etape === 'transfert') {
                self::transfert($r);
                $r->refresh();
                // Le transfert est fait : le versement dans un travail à part (chacun < 2 min).
                if ($r->statut === 'en_cours' && $r->etape === 'versement') {
                    AvancerRetraitArgent::dispatch($r->id);
                }

                return $r->statut;
            }
            self::versement($r);

            return $r->fresh()->statut;
        } catch (\Throwable $e) {
            Log::error('Retrait #'.$id.' : '.$e->getMessage());

            return 'en_cours';
        } finally {
            $verrou->release();
        }
    }

    /** 1. Le transfert entre les comptes PayDunya des deux pays. */
    private static function transfert(RetraitArgent $r): void
    {
        $pd = app(Paydunya::class);
        $comptes = config('tchin.paydunya_accounts', []);

        if (! $r->jeton_transfert) {
            $init = $pd->disburseInitiate([
                'account_alias'        => $comptes[$r->pays_reception],
                'amount'               => (int) $r->montant - (int) $r->frais_transfert,
                'withdraw_mode'        => 'paydunya',
                'debit_account_number' => $comptes[$r->pays_source],
                'callback_url'         => url('/api/paydunya/ipn'),
            ]);
            if (($init['response_code'] ?? null) === '00' && ! empty($init['disburse_token'])) {
                $r->update(['jeton_transfert' => $init['disburse_token']]);
            } else {
                // Refusé (le compte du pays du solde n'a pas assez, ou autre) : rien n'est
                // parti. Après 3 essais, on passe au versement : financer() approvisionnera
                // le compte du pays de réception depuis un autre compte.
                $r->update(['tentatives' => $r->tentatives + 1, 'erreur' => 'Transfert : '.self::texte($init)]);
                if (self::manqueDeFonds($init) || $r->tentatives >= 3) {
                    $r->update(['etape' => 'versement', 'tentatives' => 0]);
                }

                return;
            }
        }

        $st = self::soumettreOuLire($r->jeton_transfert, $r->transfert_soumis_at,
            fn () => $r->update(['transfert_soumis_at' => now()]));
        if ($st === 'success') {
            $r->update(['etape' => 'versement', 'transfere_at' => now(), 'erreur' => null, 'tentatives' => 0]);
            Cache::forget('soldes_paydunya');
        } elseif ($st === 'failed') {
            // Le transfert n'a pas eu lieu : on en refait un (3 fois), sinon on passe au versement.
            $r->update(['jeton_transfert' => null, 'transfert_soumis_at' => null, 'tentatives' => $r->tentatives + 1,
                'erreur' => 'Transfert refusé par PayDunya']);
            if ($r->tentatives >= 3) {
                $r->update(['etape' => 'versement', 'tentatives' => 0]);
            }
        }
        // pending, created (resoumis au prochain passage), inconnu : on attend.
    }

    /** 2. Le versement sur le numéro. */
    private static function versement(RetraitArgent $r): void
    {
        $pd = app(Paydunya::class);

        if (! $r->jeton_versement) {
            // Le transfert a déjà amené tout le montant : pas besoin d'approvisionner.
            if (! $r->transfere_at) {
                self::financer($r->pays_reception, (int) $r->net);
            }
            $init = $pd->disburseInitiate([
                'account_alias' => $r->telephone,
                'amount'        => (int) $r->net,
                'withdraw_mode' => Paydunya::modeDeRetrait($r->methode),
                'callback_url'  => url('/api/paydunya/ipn'),
            ]);
            if (($init['response_code'] ?? null) === '00' && ! empty($init['disburse_token'])) {
                $r->update(['jeton_versement' => $init['disburse_token'], 'erreur' => null]);
                // Le relevé porte le vrai jeton PayDunya (support, recherche).
                if ($tx = Transaction::find($r->transaction_id)) {
                    $tx->provider_token = $init['disburse_token'];
                    $tx->save();
                }
            } else {
                $texte = self::texte($init);
                $m = mb_strtolower($texte);
                $r->update(['tentatives' => $r->tentatives + 1, 'erreur' => 'Versement : '.$texte]);
                if (str_contains($m, 'restreint') || str_contains($m, 'restricted')) {
                    self::echouer($r, 'Ce réseau n’accepte pas les retraits pour le moment. Votre solde est recrédité.');
                } elseif (preg_match('/minimum\D*(\d+)/u', $m, $min)) {
                    self::echouer($r, 'Ce réseau demande au moins '.$min[1].' FCFA reçus. Votre solde est recrédité.');
                } elseif (str_contains($m, 'numéro de téléphone correct')) {
                    self::echouer($r, 'L’opérateur ne reconnaît pas ce numéro. Vérifiez-le. Votre solde est recrédité.');
                } elseif (str_contains($m, 'invalid withdraw mode or account alias')) {
                    self::echouer($r, 'L’opérateur a refusé ce numéro. Vérifiez le numéro et le réseau. Votre solde est recrédité.');
                } elseif (self::manqueDeFonds($init)) {
                    self::financer($r->pays_reception, (int) $r->net, true);
                    if ($r->tentatives >= 6) {
                        self::alerte('⚠️ Retrait #'.$r->id.' : le compte PayDunya '.$r->pays_reception.' ne peut pas payer '.$r->net.' F, même après approvisionnement. Remboursé.');
                        self::echouer($r, 'Retrait momentanément impossible vers ce pays. Votre solde est recrédité, réessayez plus tard.');
                    }
                } elseif ($r->tentatives >= 10) {
                    self::echouer($r, 'Le service de paiement ne répond pas. Votre solde est recrédité, réessayez plus tard.');
                }

                return;
            }
        }

        $st = self::soumettreOuLire($r->jeton_versement, $r->soumis_at,
            fn () => $r->update(['soumis_at' => now(), 'soumissions' => $r->soumissions + 1]));
        $r->update(['statut_pd' => $st]);
        match ($st) {
            'success' => self::reussir($r),
            'failed'  => self::echouer($r, 'L’opérateur n’a pas pu créditer ce numéro. Votre solde est recrédité.'),
            // « created » : jamais parti chez l'opérateur. Resoumis au prochain passage ; après 5 fois, abandon sans risque.
            'created' => $r->soumissions >= 5 ? self::echouer($r, 'Le versement n’a pas pu partir. Votre solde est recrédité, réessayez plus tard.') : null,
            default   => self::surveillerAttente($r),
        };
    }

    /**
     * La règle de PayDunya. Déjà soumis une fois ? On lit d'abord le vrai statut ;
     * seul « created » autorise à resoumettre le même jeton. Sinon on soumet, et
     * toute réponse autre que « 00 » se tranche par check-status.
     *
     * @return string success | failed | pending | created | inconnu
     */
    public static function soumettreOuLire(string $jeton, $dejaSoumis, callable $noter): string
    {
        $pd = app(Paydunya::class);
        if ($dejaSoumis) {
            $st = self::lireStatut($pd->disburseStatus($jeton));
            if ($st !== 'created') {
                return $st;
            }
        }
        $noter(); // noté AVANT l'envoi
        $sub = $pd->disburseSubmit($jeton);
        if (($sub['response_code'] ?? null) === '00') {
            $st = strtolower((string) ($sub['status'] ?? 'success'));

            return in_array($st, ['success', 'pending', 'failed'], true) ? $st : 'pending';
        }

        return self::lireStatut($pd->disburseStatus($jeton));
    }

    private static function lireStatut(array $s): string
    {
        if (($s['response_code'] ?? null) !== '00' || empty($s['status'])) {
            return 'inconnu';
        }
        $st = strtolower((string) $s['status']);

        return in_array($st, ['success', 'failed', 'pending', 'created'], true) ? $st : 'inconnu';
    }

    /** Un versement « pending » ne se rembourse jamais tout seul : après 2 h, l'équipe le sait. */
    private static function surveillerAttente(RetraitArgent $r): void
    {
        if ($r->created_at->lt(now()->subHours(2)) && Cache::add('retrait_long_'.$r->id, 1, now()->addHours(12))) {
            self::alerte('⏳ Retrait #'.$r->id.' ('.$r->net.' F, '.$r->methode.', '.$r->telephone.') toujours en attente chez PayDunya depuis 2 h — jeton '.$r->jeton_versement.'.');
        }
    }

    // ------------------------------------------------------------------ Fin

    private static function reussir(RetraitArgent $r): void
    {
        $tx = DB::transaction(function () use ($r) {
            $pris = RetraitArgent::whereKey($r->id)->where('statut', 'en_cours')
                ->update(['statut' => 'reussi', 'etape' => 'fini', 'fini_at' => now(), 'erreur' => null]);
            if (! $pris) {
                return null;
            }
            // Le versement d'un transfert Mobile Money → Mobile Money : pas de retrait au relevé.
            // Le versement d'un coffre arrivé à sa date (20 oct. 2026) : pas de retrait au relevé.
            if ($r->coffre_id) {
                Coffres::verse($r);

                return null;
            }
            if ($r->transfert_id) {
                Transferts::reussi($r);

                return null;
            }
            $tx = Transaction::find($r->transaction_id);
            if ($tx) {
                $tx->status = 'completed';
                self::enregistrer($tx, $r); // avis « Retrait réussi » (sauf pendant un multi-envoi) et sceau
            }

            return $tx;
        });
        if ($tx) {
            try {
                Referral::award($tx->fresh());
            } catch (\Throwable $e) {
                Log::warning('Parrainage retrait #'.$r->id.' : '.$e->getMessage());
            }
        }
    }

    /** Rembourse le solde : seulement quand on est SÛR que rien n'est parti. */
    public static function echouer(RetraitArgent $r, string $motif): void
    {
        DB::transaction(function () use ($r, $motif) {
            $pris = RetraitArgent::whereKey($r->id)->where('statut', 'en_cours')
                ->update(['statut' => 'echoue', 'etape' => 'fini', 'fini_at' => now(), 'motif' => mb_substr($motif, 0, 250)]);
            if (! $pris) {
                return;
            }
            // Le versement d'un transfert : rien n'avait été débité ; l'argent déjà chez nous
            // est rendu sur le solde du pays où il se trouve (App\Services\Transferts::rendre).
            // Le versement d'un coffre : rien n'avait été débité d'un solde ; tout le coffre va sur le solde Tchin du pays.
            if ($r->coffre_id) {
                Coffres::rendre($r->fresh(), $motif);

                return;
            }
            if ($r->transfert_id) {
                Transferts::rendre($r->fresh(), $motif);

                return;
            }
            // Rendu là où il se trouve : le solde débité ; vers un autre pays, le solde du pays de
            // réception (le transfert entre soldes a eu lieu) ; un ancien multi-envoi, plusieurs soldes.
            $repartition = is_array($r->repartition) && $r->repartition ? $r->repartition : [$r->pays_source => (int) $r->montant];
            foreach ($repartition as $pays => $part) {
                CountryBalance::firstOrCreate(['user_id' => $r->user_id, 'country' => $pays], ['balance' => 0])
                    ->increment('balance', (int) $part);
            }
            User::whereKey($r->user_id)->increment('balance', (int) array_sum($repartition));
            if ($r->pays_reception !== $r->pays_source && ! $r->lot_id) {
                $nom = collect(config('operators.countries', []))->firstWhere('code', $r->pays_reception)['name'] ?? $r->pays_reception;
                RetraitArgent::whereKey($r->id)->update(['motif' => mb_substr($motif.' L’argent est sur votre solde '.$nom.'.', 0, 250)]);
            }
            if ($tx = Transaction::find($r->transaction_id)) {
                $tx->status = 'failed';
                self::enregistrer($tx, $r); // avis d'échec (sauf pendant un multi-envoi) et sceau
            }
        });
    }

    /**
     * Enregistre le nouveau statut. Pendant un multi-envoi, sans les avis ligne par
     * ligne (un seul avis pour le lot, à la fin) — le sceau est alors posé à la main.
     */
    private static function enregistrer(Transaction $tx, RetraitArgent $r): void
    {
        if (EnvoisMultiples::enCours($r->lot_id)) {
            Transaction::withoutEvents(fn () => $tx->save());
            Sceau::sceller($tx->id);

            return;
        }
        $tx->save();
    }

    // ------------------------------------------------------------------ La trésorerie PayDunya

    /** Les soldes PayDunya par pays (« BF » => 79450.0), gardés 30 s ; [] si illisibles. */
    public static function soldes(bool $frais = false): array
    {
        if ($frais) {
            Cache::forget('soldes_paydunya');
        }

        return Cache::remember('soldes_paydunya', 30, function () {
            $b = app(Paydunya::class)->balance();
            $out = [];
            foreach (($b['balances'] ?? []) as $pays => $v) {
                $pays = strtoupper(trim((string) $pays));
                if (preg_match('/^[A-Z]{2}$/', $pays)) {
                    $out[$pays] = (float) $v;
                }
            }

            return $out;
        });
    }

    /**
     * Le compte PayDunya du pays de réception a-t-il de quoi payer ce versement
     * (net + ses frais, ≈ 3 %) ? Sinon on le complète depuis le compte UEMOA le
     * mieux garni (transfert de compte à compte, sans frais chez PayDunya).
     */
    public static function financer(string $pays, int $besoin, bool $frais = false): bool
    {
        if (self::xaf($pays)) {
            return false;
        }
        $verrou = Cache::lock('tresorerie_paydunya', 120);
        if (! $verrou->get()) {
            return false;
        }
        try {
            $soldes = self::soldes($frais);
            if (! $soldes) {
                return false; // soldes illisibles : on essaie quand même le versement
            }
            $cible = (int) ceil($besoin * 1.05) + 200;
            $dispo = (float) ($soldes[$pays] ?? 0);
            if ($dispo >= $cible) {
                return true;
            }
            $manque = (int) ceil($cible - $dispo);
            $comptes = config('tchin.paydunya_accounts', []);
            $candidats = collect($soldes)->except([$pays])
                ->filter(fn ($v, $p) => ! self::xaf($p) && ! empty($comptes[$p]) && $v >= $manque + 500)
                ->sortDesc();
            $de = $candidats->keys()->first();
            if (! $de) {
                if (Cache::add('tresorerie_vide_'.$pays, 1, now()->addMinutes(30))) {
                    self::alerte('⚠️ Trésorerie PayDunya : aucun compte ne peut compléter '.$pays.' ('.$manque.' F manquants). Soldes : '.json_encode($soldes));
                }

                return false;
            }
            $mv = app(Paydunya::class)->accountTransfer($comptes[$de], $comptes[$pays], $manque, url('/api/paydunya/ipn'));
            Cache::forget('soldes_paydunya');
            self::alerte(($mv['ok'] ? '🔁' : '⚠️').' Trésorerie PayDunya : '.$manque.' F de '.$de.' vers '.$pays.' pour un retrait — '
                .($mv['ok'] ? ($mv['status'] ?? 'ok') : 'refusé : '.($mv['error'] ?? $mv['message'] ?? '?')));

            return (bool) $mv['ok'];
        } catch (\Throwable $e) {
            Log::warning('Financement '.$pays.' : '.$e->getMessage());

            return false;
        } finally {
            $verrou->release();
        }
    }

    // ------------------------------------------------------------------ Rattrapage, rappel, fenêtre

    /** Chaque minute : tout retrait en cours avance (le travail en file a pu échouer ou attendre). */
    public static function rattraper(): int
    {
        $n = 0;
        RetraitArgent::where('statut', 'en_cours')->where('updated_at', '<', now()->subSeconds(45))
            // Les lignes d'un multi-envoi en cours partent à leur tour (EnvoisMultiples).
            ->where(fn ($q) => $q->whereNull('lot_id')->orWhereIn('lot_id', \App\Models\EnvoiMultiple::where('statut', 'termine')->select('id')))
            ->orderBy('id')->limit(30)->pluck('id')
            ->each(function ($id) use (&$n) { self::avancer((int) $id) !== 'en_cours' && $n++; });

        return $n;
    }

    /** Un rappel de PayDunya (callback) : on ne le croit pas, on relit le statut tout de suite. */
    public static function surRappel(string $jeton): bool
    {
        $id = RetraitArgent::where('statut', 'en_cours')
            ->where(fn ($q) => $q->where('jeton_versement', $jeton)->orWhere('jeton_transfert', $jeton))->value('id');
        if ($id) {
            AvancerRetraitArgent::dispatch((int) $id);
        }

        return (bool) $id;
    }

    public static function etat(RetraitArgent $r): array
    {
        return [
            'jeton'   => $r->jeton,
            'statut'  => $r->statut,
            'etape'   => $r->etape,
            'montant' => (int) $r->montant,
            'frais'   => (int) $r->frais,
            'net'     => (int) $r->net,
            'methode' => $r->methode,
            'telephone' => $r->telephone,
            'motif'   => $r->motif,
            'attente' => $r->statut_pd === 'pending',
        ];
    }

    // ------------------------------------------------------------------ Outils

    private static function manqueDeFonds(array $r): bool
    {
        return ($r['response_code'] ?? null) === '4002' && str_contains(mb_strtolower((string) ($r['response_text'] ?? '')), 'enough funds');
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
