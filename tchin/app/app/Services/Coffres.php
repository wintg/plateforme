<?php

namespace App\Services;

use App\Models\BankContract;
use App\Models\Coffre;
use App\Models\CoffreVersement;
use App\Models\CountryBalance;
use App\Models\RetraitArgent;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use App\Jobs\AvancerRetraitArgent;
use App\Support\NumerosMobile;
use App\Support\Sceau;
use App\Support\TchinPin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Le coffre de la banque Tchin (20 oct. 2026).
 *
 * Le titulaire choisit : tous les combien (1, 2, 3 ou 5 jours ; 1, 2 ou 4 semaines ; 1 à 12 mois), le
 * montant de chaque dépôt, le pays, le réseau et le numéro qui paient (Mobile Money seulement), la durée
 * du blocage (le coffre s'ouvre à cette date, comptée depuis le premier dépôt) et le numéro qui recevra.
 *
 * À chaque échéance, `coffres:avancer` envoie une demande de paiement sur ce numéro (facture PayDunya
 * « coffre », comme le transfert Mobile Money) : validée, le dépôt entre au coffre (moins les frais
 * d'encaissement du réseau, les mêmes que pour un paiement) ; pas validée dans les 30 minutes, il est
 * « manqué » (aucune pénalité). Trois dépôts manqués de suite mettent le coffre en pause.
 *
 * À la date de fin, tout part sur le numéro de réception (moins les frais de versement du réseau,
 * 3,4 % aujourd'hui), par un RetraitArgent rattaché. Au-delà de 1 000 000 F, ou si le versement échoue,
 * l'argent est crédité sur le solde Tchin du pays du coffre. Aucun retrait avant la date.
 *
 * L'argent du coffre reste sur le compte PayDunya du pays ; il n'est dans aucun solde Tchin tant que
 * le coffre est fermé (registre propre : coffres.solde, coffre_versements).
 */
class Coffres
{
    public const MINIMUM = 200;

    public const MAXIMUM = 500_000;

    public const PLAFOND_VERSEMENT = 1_000_000;   // au-delà, crédité sur le solde Tchin

    public const DELAI_PAIEMENT_MIN = 30;

    public const MANQUES_PAUSE = 3;

    public const MAX_ACTIFS = 5;

    /** Les périodes possibles : unité => valeurs de n. */
    public const FREQUENCES = ['jour' => [1, 2, 3, 5], 'semaine' => [1, 2, 4], 'mois' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]];

    /** Les durées de blocage proposées, en mois. */
    public const DUREES = [1, 3, 6, 12, 24, 36, 60];

    // ------------------------------------------------------------------ Le catalogue

    /** Les réseaux qui peuvent payer chaque dépôt : une simple demande sur le téléphone (pas de code à composer avant). */
    public static function reseauxDepot(string $pays): array
    {
        return collect(config('operators.methods.'.$pays, []))
            ->filter(fn ($m) => ($m['active'] ?? false) && ($m['flow'] ?? 'push') === 'push' && Transferts::encaisse($pays, $m['code']))
            ->map(fn ($m) => ['code' => $m['code'], 'nom' => $m['name'], 'logo' => asset('images/operators/'.$m['img'])])
            ->values()->all();
    }

    public static function reseauxReception(string $pays): array
    {
        return collect(config('operators.methods.'.$pays, []))
            ->filter(fn ($m) => ($m['active'] ?? false) && RetraitsArgent::verse($pays, $m['code']))
            ->map(fn ($m) => ['code' => $m['code'], 'nom' => $m['name'], 'logo' => asset('images/operators/'.$m['img'])])
            ->values()->all();
    }

    /** Ce que la fenêtre de création charge. */
    public static function catalogue(User $u): array
    {
        $noms = collect(config('operators.countries', []))->keyBy('code');

        return collect(Transferts::pays())->map(fn ($c) => [
            'code' => $c, 'nom' => $noms[$c]['name'] ?? $c, 'drapeau' => asset('images/country/'.($noms[$c]['flag'] ?? '')),
            'dial' => $noms[$c]['dial'] ?? '', 'depot' => self::reseauxDepot($c), 'reception' => self::reseauxReception($c),
        ])->filter(fn ($p) => $p['depot'])->values()->all();
    }

    // ------------------------------------------------------------------ Les dates

    public static function suivante(Carbon $d, string $unite, int $n): Carbon
    {
        return match ($unite) {
            'jour'    => $d->copy()->addDays($n),
            'semaine' => $d->copy()->addWeeks($n),
            default   => $d->copy()->addMonthsNoOverflow($n),
        };
    }

    /** Le nombre d'échéances entre le début et la fin (la fin elle-même exclue). */
    public static function echeances(Carbon $debut, Carbon $fin, string $unite, int $n): int
    {
        $k = 0;
        for ($d = $debut->copy(); $d->lt($fin) && $k < 5000; $d = self::suivante($d, $unite, $n)) {
            $k++;
        }

        return $k;
    }

    public static function libellePeriode(string $unite, int $n): string
    {
        if ($n === 1) {
            return ['jour' => 'chaque jour', 'semaine' => 'chaque semaine', 'mois' => 'chaque mois'][$unite];
        }

        return 'tous les '.$n.' '.['jour' => 'jours', 'semaine' => 'semaines', 'mois' => 'mois'][$unite];
    }

    public static function libelleDuree(int $mois): string
    {
        return $mois % 12 === 0 ? ($mois / 12).' an'.($mois > 12 ? 's' : '') : $mois.' mois';
    }

    // ------------------------------------------------------------------ Le contrat

    /** Le contrat du coffre (version 2.0), signé ? */
    public static function contratSigne(User $u): ?BankContract
    {
        return BankContract::where('user_id', $u->id)->where('version', '2.0')->whereNotNull('signed_at')->latest('id')->first();
    }

    // ------------------------------------------------------------------ Le devis et la création

    /** Vérifie tout et chiffre ; lève \DomainException (message pour le client). Rien n'est créé. */
    public static function devis(User $u, array $d): array
    {
        if (($u->kyc_status ?? 'none') !== 'approved' || $u->blocked) {
            throw new \DomainException('Votre compte doit être vérifié pour ouvrir un coffre.');
        }
        if (! self::contratSigne($u)) {
            throw new \DomainException('Signez d’abord le contrat de la banque.');
        }
        $pays = strtoupper((string) ($d['pays'] ?? ''));
        $methode = (string) ($d['methode'] ?? '');
        // L'argent revient toujours sur le numéro qui paie (20 oct. 2026) : plus de choix du titulaire.
        $versMethode = $methode;
        $unite = (string) ($d['unite'] ?? '');
        $n = (int) ($d['n'] ?? 0);
        $montant = (int) ($d['montant'] ?? 0);
        $duree = (int) ($d['duree'] ?? 0);

        if (! in_array($n, self::FREQUENCES[$unite] ?? [], true)) {
            throw new \DomainException('Choisissez tous les combien.');
        }
        if ($montant < self::MINIMUM || $montant > self::MAXIMUM) {
            throw new \DomainException('Chaque dépôt : de '.self::f(self::MINIMUM).' à '.self::f(self::MAXIMUM).'.');
        }
        if ($duree < 1 || $duree > 120) {
            throw new \DomainException('Choisissez combien de temps l’argent reste bloqué.');
        }
        if (! in_array($pays, Transferts::pays(), true)) {
            throw new \DomainException('Pays non pris en charge.');
        }
        if (! collect(self::reseauxDepot($pays))->contains('code', $methode)) {
            throw new \DomainException('Ce réseau ne peut pas payer les dépôts du coffre. Choisissez-en un autre.');
        }
        $tel = NumerosMobile::national($pays, (string) ($d['telephone'] ?? ''));
        $v = NumerosMobile::verifier($pays, $methode, $tel);
        if ($v['ok'] === false) {
            throw new \DomainException('Numéro qui paie : '.($v['message'] ?? 'numéro invalide pour ce réseau.'));
        }
        // Si ce réseau ne verse pas, l'argent ira sur le solde Tchin du pays à l'ouverture (voir debloquer()).
        $versTel = $tel;
        $taux = Transferts::tauxDepot($u, $pays, $methode);
        $frais = Transferts::fraisSur($montant, $taux);
        $net = $montant - $frais;
        $debut = now()->second(0);
        $fin = $debut->copy()->addMonthsNoOverflow($duree);
        $nb = self::echeances($debut, $fin, $unite, $n);
        if ($nb < 1) {
            throw new \DomainException('Le coffre doit recevoir au moins un dépôt avant de s’ouvrir.');
        }
        $total = $nb * $net;
        $tauxVersement = RetraitsArgent::tauxFrais($u, $pays, $versMethode);
        $credite = $total > self::PLAFOND_VERSEMENT;
        $fraisVersement = $credite ? 0 : Transferts::fraisSur($total, $tauxVersement);

        return [
            'pays' => $pays, 'methode' => $methode, 'telephone' => $tel, 'montant' => $montant,
            'frequence_unite' => $unite, 'frequence_n' => $n, 'taux_depot' => $taux,
            'vers_methode' => $versMethode, 'vers_tel' => $versTel, 'debut_at' => $debut, 'fin_at' => $fin,
            // Pour l'écran : ce que vaut chaque dépôt, combien il y en aura, ce qui arrivera à la fin (si tous sont faits).
            'apercu' => [
                'frais' => $frais, 'net' => $net, 'taux' => round($taux * 100, 2), 'nombre' => $nb, 'total' => $total,
                'tauxVersement' => round($tauxVersement * 100, 2), 'fraisVersement' => $fraisVersement,
                'recu' => $total - $fraisVersement, 'credite' => $credite,
                'periode' => self::libellePeriode($unite, $n), 'duree' => self::libelleDuree($duree),
                'fin' => $fin->fuseau()->locale('fr')->translatedFormat('j F Y'),
            ],
        ];
    }

    /** Ouvre le coffre (Tchin PIN), puis demande tout de suite le premier dépôt. */
    public static function creer(User $u, array $d, string $pin): Coffre
    {
        $p = self::devis($u, $d);
        if (Coffre::where('user_id', $u->id)->whereIn('statut', ['actif', 'pause'])->count() >= self::MAX_ACTIFS) {
            throw new \DomainException('Vous avez déjà '.self::MAX_ACTIFS.' coffres en cours.');
        }
        TchinPin::verifier($u, $pin);
        $c = Coffre::create(collect($p)->except('apercu')->all() + [
            'jeton' => (string) Str::uuid(), 'user_id' => $u->id, 'contrat_id' => self::contratSigne($u)?->id,
            'prochaine_at' => $p['debut_at'], 'statut' => 'actif',
        ]);
        self::alerte('🔒 Coffre #'.$c->id.' ouvert par le compte #'.$u->id.' : '.self::f($c->montant).' '.self::libellePeriode($c->frequence_unite, $c->frequence_n)
            .', ouverture le '.$c->fin_at->format('d/m/Y').'.');
        self::appeler($c);

        return $c->fresh();
    }

    /** Plus de dépôts : l'argent reste bloqué jusqu'à la date prévue. */
    public static function arreter(Coffre $c): bool
    {
        return (bool) Coffre::whereKey($c->id)->whereIn('statut', ['actif', 'pause'])->update(['statut' => 'arrete', 'prochaine_at' => null]);
    }

    /** Reprendre les dépôts après une pause (3 dépôts manqués de suite). */
    public static function reprendre(Coffre $c): bool
    {
        if ($c->statut !== 'pause') {
            return false;
        }
        $prochaine = now()->second(0);

        return (bool) Coffre::whereKey($c->id)->where('statut', 'pause')->update(['statut' => 'actif', 'manques_suite' => 0,
            'prochaine_at' => $prochaine->lt($c->fin_at) ? $prochaine : null]);
    }

    // ------------------------------------------------------------------ Les dépôts

    /** L'échéance est arrivée : la demande de paiement part sur le numéro. */
    public static function appeler(Coffre $c): void
    {
        $echeance = $c->prochaine_at;
        if (! $echeance || $c->statut !== 'actif') {
            return;
        }
        // La suivante d'abord (une seule fois, même si deux processus passent) : pas de double demande.
        $suivante = self::suivante($echeance, $c->frequence_unite, $c->frequence_n);
        while ($suivante->lt(now()->subHours(12))) {   // de longs retards (panne) : on ne rattrape pas les échéances passées
            $suivante = self::suivante($suivante, $c->frequence_unite, $c->frequence_n);
        }
        if (! Coffre::whereKey($c->id)->where('statut', 'actif')->where('prochaine_at', $echeance)
            ->update(['prochaine_at' => $suivante->lt($c->fin_at) ? $suivante : null])) {
            return;
        }
        $frais = Transferts::fraisSur($c->montant, (float) $c->taux_depot);
        try {
            $v = CoffreVersement::create(['coffre_id' => $c->id, 'user_id' => $c->user_id, 'echeance_at' => $echeance,
                'montant' => $c->montant, 'frais' => $frais, 'net' => $c->montant - $frais, 'statut' => 'demande']);
        } catch (UniqueConstraintViolationException) {
            return;
        }
        $u = $c->user;
        $pd = app(Paydunya::class);
        $inv = $pd->createInvoice(
            $c->montant,
            'Coffre '.config('tchin.name', 'Tchin'),
            config('tchin.name', 'Tchin'),
            ['return_url' => url('/banque'), 'cancel_url' => url('/banque'), 'callback_url' => url('/api/paydunya/ipn')],
            ['kind' => 'coffre', 'coffre' => $c->jeton, 'versement' => $v->id, 'user_id' => $c->user_id, 'country' => $c->pays, 'method' => $c->methode],
            'live',
        );
        if (! ($inv['ok'] ?? false) || empty($inv['token'])) {
            self::manque($v, 'Le service de paiement n’a pas répondu.');

            return;
        }
        $v->update(['payin_token' => $inv['token']]);
        $res = $pd->charge('live', $c->methode, [
            'name' => $u?->business_name ?: ($u?->email ?: 'Client'), 'email' => $u?->email, 'phone' => $c->telephone,
            'otp' => '', 'token' => $inv['token'], 'country' => $c->pays,
        ]);
        OperatorStatus::record($c->methode, (bool) ($res['ok'] ?? false), $res['message'] ?? ($res['error'] ?? null));
        if (! ($res['ok'] ?? false) && empty($res['url'])) {
            self::manque($v, mb_substr((string) ($res['message'] ?? $res['error'] ?? 'Demande refusée par le réseau.'), 0, 240));

            return;
        }
        $code = \App\Http\Controllers\DepositController::CODE_APRES[$c->methode] ?? null;
        self::avis($u, new Avis('coffre', 'Dépôt du coffre',
            'Validez '.self::f($c->montant).' sur le '.$c->telephone.($code ? ' (composez '.$code.')' : '').' : ils vont dans votre coffre.', $c->montant, '-', route('banque')));
    }

    /** L'IPN (déjà relue chez PayDunya) ou le rattrapage : le dépôt a abouti, ou non. Une seule fois. */
    public static function surPaiement(string $token, string $status, int $montantPaye = 0, ?string $raison = null): void
    {
        $v = CoffreVersement::where('payin_token', $token)->first();
        if (! $v || $v->statut !== 'demande') {
            return;
        }
        if ($status !== 'completed') {
            if (in_array($status, ['failed', 'cancelled'], true)) {
                self::manque($v, 'Paiement '.($status === 'cancelled' ? 'annulé' : 'refusé').(trim((string) $raison) !== '' ? ' : '.trim($raison) : '.'));
            }

            return;
        }
        if ($montantPaye > 0 && $montantPaye !== (int) $v->montant) {
            self::alerte('🚨 Coffre : PayDunya dit '.$montantPaye.' F payés, le dépôt #'.$v->id.' en attend '.$v->montant.' - rien crédité.');

            return;
        }
        DB::transaction(function () use ($v) {
            if (! CoffreVersement::whereKey($v->id)->where('statut', 'demande')->update(['statut' => 'paye', 'paye_at' => now()])) {
                return;
            }
            Coffre::whereKey($v->coffre_id)->increment('solde', (int) $v->net, ['deposes' => DB::raw('deposes + 1'), 'manques_suite' => 0]);
        });
        $c = Coffre::find($v->coffre_id);
        self::avis($c?->user, new Avis('coffre', 'Dépôt reçu', self::f((int) $v->net).' de plus dans votre coffre ('.self::f((int) $c?->solde).' au total).', (int) $v->net, '+', route('banque')));
        if ($c?->user) {
            \App\Services\AvisWhatsApp::envoyer($c->user, 'tchin_coffre_depot', [\App\Services\AvisWhatsApp::prenom($c->user), \App\Services\AvisWhatsApp::f((int) $v->net), \App\Services\AvisWhatsApp::f((int) $c->solde)], [], 'versement:'.$v->id);
        }
    }

    private static function manque(CoffreVersement $v, string $motif): void
    {
        if (! CoffreVersement::whereKey($v->id)->where('statut', 'demande')->update(['statut' => 'manque', 'motif' => mb_substr($motif, 0, 250)])) {
            return;
        }
        Coffre::whereKey($v->coffre_id)->update(['manques' => DB::raw('manques + 1'), 'manques_suite' => DB::raw('manques_suite + 1')]);
        $c = Coffre::find($v->coffre_id);
        if ($c && $c->statut === 'actif' && $c->manques_suite >= self::MANQUES_PAUSE) {
            Coffre::whereKey($c->id)->where('statut', 'actif')->update(['statut' => 'pause']);
            self::avis($c->user, new Avis('coffre', 'Coffre en pause', self::MANQUES_PAUSE.' dépôts n’ont pas été validés : les demandes s’arrêtent. Reprenez-les dans la Banque quand vous voulez.', null, '', route('banque')));
        }
    }

    // ------------------------------------------------------------------ Le déblocage

    /** La date est arrivée : tout part sur le numéro de réception, ou sur le solde Tchin. */
    public static function debloquer(Coffre $c): void
    {
        if (! in_array($c->statut, ['actif', 'pause', 'arrete'], true) || $c->fin_at->gt(now())) {
            return;
        }
        // Un dépôt encore en attente de validation : on attend son issue.
        if (CoffreVersement::where('coffre_id', $c->id)->where('statut', 'demande')->exists()) {
            return;
        }
        $solde = (int) Coffre::whereKey($c->id)->value('solde');
        if ($solde <= 0) {
            Coffre::whereKey($c->id)->whereIn('statut', ['actif', 'pause', 'arrete'])->update(['statut' => 'vide', 'prochaine_at' => null, 'debloque_at' => now()]);

            return;
        }
        $u = $c->user;
        $taux = RetraitsArgent::tauxFrais($u, $c->pays, $c->vers_methode);
        $frais = Transferts::fraisSur($solde, $taux);
        $net = $solde - $frais;
        if ($solde > self::PLAFOND_VERSEMENT || $net < RetraitsArgent::minimumNet($c->vers_methode) || ! RetraitsArgent::verse($c->pays, $c->vers_methode)) {
            self::crediter($c, $solde > self::PLAFOND_VERSEMENT ? 'plus de '.self::f(self::PLAFOND_VERSEMENT) : 'versement impossible sur ce réseau');

            return;
        }
        if (! Coffre::whereKey($c->id)->whereIn('statut', ['actif', 'pause', 'arrete'])->update(['statut' => 'versement', 'prochaine_at' => null, 'debloque_at' => now()])) {
            return;
        }
        try {
            $r = RetraitArgent::create([
                'jeton' => (string) Str::uuid(), 'user_id' => $c->user_id, 'transaction_id' => null, 'cle' => 'cof'.$c->id,
                'pays_source' => $c->pays, 'pays_reception' => $c->pays, 'methode' => $c->vers_methode, 'telephone' => $c->vers_tel,
                'montant' => $solde, 'taux_frais' => $taux, 'frais' => $frais, 'frais_transfert' => 0, 'net' => $net,
                'etape' => 'versement', 'statut' => 'en_cours', 'coffre_id' => $c->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            $r = RetraitArgent::where('user_id', $c->user_id)->where('cle', 'cof'.$c->id)->firstOrFail();
        }
        Coffre::whereKey($c->id)->update(['retrait_argent_id' => $r->id, 'verse_net' => $net]);
        AvancerRetraitArgent::dispatch($r->id);
    }

    /** Appelé par RetraitsArgent::reussir : le numéro a reçu. */
    public static function verse(RetraitArgent $r): void
    {
        $c = Coffre::find($r->coffre_id);
        if (! $c || ! Coffre::whereKey($c->id)->where('statut', 'versement')->update(['statut' => 'verse'])) {
            return;
        }
        self::avis($c->user, new Avis('coffre', 'Coffre ouvert', self::f((int) $r->net).' envoyés au '.$c->vers_tel.' ('.Payments::methodName($c->vers_methode).').', (int) $r->net, '+', route('banque')));
    }

    /** Appelé par RetraitsArgent::echouer : le versement n'a pas pu se faire, tout va sur le solde Tchin du pays. */
    public static function rendre(RetraitArgent $r, string $motif): void
    {
        $c = Coffre::find($r->coffre_id);
        if (! $c || $c->statut !== 'versement') {
            return;
        }
        self::crediter($c, 'versement non abouti : '.$motif, 'versement');
    }

    /** Le solde du coffre, entier (sans frais de versement), sur le solde Tchin du pays du coffre. */
    private static function crediter(Coffre $c, string $raison, string $depuis = 'ouvert'): void
    {
        $fait = DB::transaction(function () use ($c, $depuis) {
            $statuts = $depuis === 'versement' ? ['versement'] : ['actif', 'pause', 'arrete'];
            $solde = (int) Coffre::whereKey($c->id)->lockForUpdate()->value('solde');
            if (! Coffre::whereKey($c->id)->whereIn('statut', $statuts)->update(['statut' => 'credite', 'prochaine_at' => null, 'debloque_at' => now(), 'verse_net' => $solde])) {
                return 0;
            }
            CountryBalance::firstOrCreate(['user_id' => $c->user_id, 'country' => $c->pays], ['balance' => 0])->increment('balance', $solde);
            User::whereKey($c->user_id)->increment('balance', $solde);
            $tx = Transaction::withoutEvents(fn () => Transaction::create([
                'user_id' => $c->user_id, 'type' => 'deposit', 'country' => $c->pays, 'method' => 'coffre',
                'method_name' => 'Coffre ouvert', 'amount' => $solde, 'fee' => 0, 'net' => $solde,
                'status' => 'completed', 'env' => 'live', 'provider_token' => 'cof_'.$c->jeton, 'credited' => true, 'source' => 'coffre',
            ]));
            Sceau::sceller($tx->id);

            return $solde;
        });
        if ($fait) {
            $nom = collect(config('operators.countries', []))->firstWhere('code', $c->pays)['name'] ?? $c->pays;
            self::avis($c->user, new Avis('coffre', 'Coffre ouvert', self::f($fait).' sont sur votre solde '.$nom.'.', $fait, '+', route('dashboard')));
            self::alerte('🔓 Coffre #'.$c->id.' : '.$fait.' F crédités sur le solde '.$c->pays.' du compte #'.$c->user_id.' ('.$raison.').');
        }
    }

    // ------------------------------------------------------------------ Chaque minute

    public static function avancer(): int
    {
        $n = 0;
        // Les échéances arrivées.
        Coffre::where('statut', 'actif')->whereNotNull('prochaine_at')->where('prochaine_at', '<=', now())->orderBy('prochaine_at')->limit(50)->get()
            ->each(function (Coffre $c) use (&$n) {
                try {
                    self::appeler($c);
                    $n++;
                } catch (\Throwable $e) {
                    Log::error('Coffre #'.$c->id.' : demande non envoyée - '.$e->getMessage());
                }
            });
        // Les dépôts qui attendent : on relit la facture ; abandonnés après 30 minutes.
        CoffreVersement::where('statut', 'demande')->where('updated_at', '<', now()->subMinute())->orderBy('id')->limit(40)->get()
            ->each(function (CoffreVersement $v) use (&$n) {
                $v->touch();
                if ($v->payin_token) {
                    try {
                        $res = app(Paydunya::class)->invoiceStatus('live', (string) $v->payin_token);
                        if (($res['ok'] ?? false) && in_array($res['status'] ?? '', ['completed', 'failed', 'cancelled'], true)) {
                            self::surPaiement((string) $v->payin_token, $res['status'], (int) ($res['amount'] ?? 0));
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Coffre, dépôt #'.$v->id.' illisible : '.$e->getMessage());
                    }
                }
                $v->refresh();
                if ($v->statut === 'demande' && $v->created_at->lt(now()->subMinutes(self::DELAI_PAIEMENT_MIN))) {
                    self::manque($v, 'Non validé dans les '.self::DELAI_PAIEMENT_MIN.' minutes.');
                }
                $n++;
            });
        // Les coffres arrivés à leur date.
        Coffre::whereIn('statut', ['actif', 'pause', 'arrete'])->where('fin_at', '<=', now())->orderBy('fin_at')->limit(30)->get()
            ->each(function (Coffre $c) use (&$n) { self::debloquer($c); $n++; });

        return $n;
    }

    // ------------------------------------------------------------------ Pour l'écran

    public static function fiche(Coffre $c): array
    {
        $total = max(1, $c->debut_at->diffInSeconds($c->fin_at));
        $passe = min($total, max(0, $c->debut_at->diffInSeconds(now())));
        $reseau = fn ($code) => collect(config('operators.methods.'.$c->pays, []))->firstWhere('code', $code);

        return [
            'jeton' => $c->jeton, 'statut' => $c->statut, 'solde' => (int) $c->solde, 'montant' => (int) $c->montant,
            'periode' => self::libellePeriode($c->frequence_unite, (int) $c->frequence_n),
            'pays' => $c->pays, 'telephone' => $c->telephone, 'versTel' => $c->vers_tel,
            'reseau' => $reseau($c->methode)['name'] ?? $c->methode, 'logo' => asset('images/operators/'.($reseau($c->methode)['img'] ?? '')),
            'versReseau' => $reseau($c->vers_methode)['name'] ?? $c->vers_methode,
            'deposes' => (int) $c->deposes, 'manques' => (int) $c->manques,
            'prochaine' => $c->prochaine_at?->fuseau()->locale('fr')->translatedFormat('j M à H:i'),
            'fin' => $c->fin_at->fuseau()->locale('fr')->translatedFormat('j F Y'),
            'progres' => round($passe / $total * 100, 1),
            'verseNet' => $c->verse_net !== null ? (int) $c->verse_net : null,
            'historique' => CoffreVersement::where('coffre_id', $c->id)->latest('echeance_at')->limit(6)->get()->map(fn ($v) => [
                'quand' => $v->echeance_at->fuseau()->locale('fr')->translatedFormat('j M'), 'statut' => $v->statut, 'net' => (int) $v->net,
            ])->values()->all(),
        ];
    }

    public static function liste(User $u): array
    {
        return Coffre::where('user_id', $u->id)->latest('id')->limit(20)->get()->map(fn ($c) => self::fiche($c))->values()->all();
    }

    private static function f(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}")."\u{00A0}F";
    }

    private static function avis(?User $u, Avis $avis): void
    {
        if (! $u) {
            return;
        }
        try {
            Avis::envoyer($u, $avis);
        } catch (\Throwable $e) {
            Log::warning('Avis coffre : '.$e->getMessage());
        }
        // L'épargne garde son e-mail (3 nov. 2026).
        \App\Services\AvisEmail::envoyer($u, $avis->titre, $avis->texte, $avis->lien ?: route('banque'), 'Voir mon coffre', 'coffre:'.md5($avis->titre.$avis->texte));
    }

    private static function alerte(string $texte): void
    {
        try {
            app(NotificationEquipe::class)->alerte($texte);
        } catch (\Throwable $e) {
            Log::warning('Alerte coffre : '.$e->getMessage());
        }
    }
}
