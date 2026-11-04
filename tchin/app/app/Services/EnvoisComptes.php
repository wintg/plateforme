<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\EnvoiCompte;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use App\Observers\TransactionObserver;
use App\Support\NomUtilisateur;
use App\Support\Sceau;
use App\Support\Tarifs;
use App\Support\TchinPin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Le scanner (27 sept. 2026) : envoyer à un autre compte Tchin, trouvé par son
 * QR code (le Tchin ID « awa.diop@tchin ») ou saisi à la main.
 *
 *  - De l'argent : d'un de ses soldes pays vers un solde pays du destinataire
 *    (même zone, UEMOA avec un compte PayDunya ; pas le Cameroun). Les deux
 *    relevés bougent tout de suite, une seule fois (clé anti double envoi). Si
 *    les pays diffèrent, le même montant passe ensuite chez PayDunya d'un compte
 *    pays à l'autre, avec la règle du jeton (TresoreriePaydunya), comme Déplacer.
 *  - Des TRX : de son solde TRX au sien. Rien ne bouge sur la chaîne : les TRX
 *    restent dans le portefeuille de Tchin, seuls les deux soldes changent (et
 *    leurs transactions, que le contrôle d'intégrité recompte).
 *
 * Frais : le tarif de l'admin « transfert vers un autre compte Tchin »
 * (Tarifs::transfertComptes, 0 % aujourd'hui), pris dans le montant. Chaque
 * envoi se confirme par le Tchin PIN (App\Support\TchinPin).
 */
class EnvoisComptes
{
    /** Au moins, en FCFA, entre deux soldes du même pays (sinon le minimum de Déplacer). */
    public const MINIMUM = 100;

    public const MINIMUM_TRX = 1;

    public const MAXIMUM = 100_000_000;

    public const RECENTS = 5;

    public const MESSAGE_SECURITE = 'Envoi suspendu par un contrôle de sécurité. Notre équipe vérifie votre compte, contactez le support.';

    /** Les soldes pays qui peuvent envoyer et recevoir : ceux du transfert (UEMOA + compte PayDunya). */
    public static function pays(): array
    {
        return Transferts::pays();
    }

    public static function minimum(string $de, string $vers): int
    {
        return $de === $vers ? self::MINIMUM : max(self::MINIMUM, Deplacements::minimum());
    }

    public static function frais(float $montant, string $nature): float
    {
        $taux = Tarifs::transfertComptes() / 100;

        // max(0, …) : sans tarif, 0 et non « -0 » (affiché « -0 F »).
        return $nature === 'trx'
            ? max(0.0, min($montant, ceil($montant * $taux * 1e6 - 1e-6) / 1e6))
            : max(0.0, min($montant, (float) ceil($montant * $taux - 1e-9)));
    }

    public static function trxActif(): bool
    {
        return (bool) Setting::get('type_actif:crypto');
    }

    // ------------------------------------------------------------------ Le destinataire

    /** Le compte d'un Tchin ID (« awa.diop », « @awa.diop » ou « awa.diop@tchin »). Lève \DomainException. */
    public static function trouver(string $saisie, User $moi): User
    {
        $nom = NomUtilisateur::normaliser($saisie);
        if (! preg_match('/^[a-z0-9._]{3,30}$/', $nom)) {
            throw new \DomainException('Ce n’est pas un Tchin ID.');
        }
        $u = User::where('username', $nom)->first();
        if (! $u || $u->closed_at) {
            throw new \DomainException('Aucun compte avec ce Tchin ID.');
        }
        if ($u->id === $moi->id) {
            throw new \DomainException('C’est votre propre Tchin ID.');
        }
        if ($u->blocked) {
            throw new \DomainException('Ce compte ne peut pas recevoir pour le moment.');
        }
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Ce compte n’est pas encore vérifié : il ne peut pas recevoir.');
        }

        return $u;
    }

    /** Ce que la fenêtre montre du destinataire : son Tchin ID, sa photo, son pays. */
    public static function fiche(User $u): array
    {
        $pays = in_array($u->country, self::pays(), true) ? $u->country : null;

        return [
            'id'       => $u->tchinId(),
            'nom'      => $u->username,
            'photo'    => $u->avatarUrl(),
            'initiale' => mb_strtoupper(mb_substr((string) $u->username, 0, 1)),
            'pays'     => $pays,
        ];
    }

    /** Les derniers destinataires (au plus 5, le plus récent d'abord), toujours capables de recevoir. */
    public static function recents(User $u): array
    {
        $ids = EnvoiCompte::where('user_id', $u->id)->latest('id')->limit(60)->pluck('destinataire_id')->unique()->values();
        $comptes = User::whereIn('id', $ids)->whereNull('closed_at')->where(fn ($q) => $q->whereNull('blocked')->orWhere('blocked', false))
            ->where('kyc_status', 'approved')->whereNotNull('username')->get()->keyBy('id');

        return $ids->map(fn ($id) => $comptes[$id] ?? null)->filter()->take(self::RECENTS)
            ->map(fn ($c) => self::fiche($c))->values()->all();
    }

    // ------------------------------------------------------------------ L'envoi

    /**
     * Envoie de l'argent. Renvoie ce qui s'est passé ; lève \DomainException
     * (message pour le client) si ce n'est pas possible — rien ne bouge alors.
     */
    public static function envoyerArgent(User $u, string $tchinId, string $de, string $vers, int $montant, string $cle, string $pin, ?string $via = null): array
    {
        if ($deja = self::deja($u, $cle)) {
            return $deja;
        }
        self::expediteur($u);
        $dest = self::trouver($tchinId, $u);
        $de = strtoupper($de);
        $vers = strtoupper($vers);
        $pays = self::pays();
        if (! in_array($de, $pays, true) || ! in_array($vers, $pays, true) || ! RetraitsArgent::memeZone($de, $vers)) {
            throw new \DomainException('Choisissez un de vos soldes et un solde du destinataire dans la zone UEMOA.');
        }
        if ($montant < self::minimum($de, $vers)) {
            throw new \DomainException('Au moins '.number_format(self::minimum($de, $vers), 0, ',', ' ').' FCFA'.($de !== $vers ? ' vers un autre pays' : '').'.');
        }
        if ($montant > self::MAXIMUM) {
            throw new \DomainException('Montant trop élevé.');
        }
        if ((int) CountryBalance::where('user_id', $u->id)->where('country', $de)->value('balance') < $montant) {
            throw new \DomainException('Solde insuffisant.');
        }
        // Les comptes de démonstration (Sceau::COMPTES_DEMO, 21 oct. 2026) : leur argent est fictif. Entre eux, dans le
        // même pays (aucun transfert PayDunya), l'envoi passe, comme le paiement par visage ; vers un vrai compte, jamais.
        $demo = in_array($u->id, Sceau::COMPTES_DEMO, true);
        if ($demo && ! in_array($dest->id, Sceau::COMPTES_DEMO, true)) {
            throw new \DomainException('Compte de démonstration : son argent est fictif, il ne peut aller que vers un autre compte de démonstration.');
        }
        if ($demo && $de !== $vers) {
            throw new \DomainException('Compte de démonstration : l’envoi reste dans le même pays (même solde des deux côtés).');
        }
        if (! $demo && ! Sceau::compteSain($u->id)) {
            throw new \DomainException(self::MESSAGE_SECURITE);
        }
        TchinPin::verifier($u, $pin);

        return self::executerArgent($u, $dest, $de, $vers, $montant, $cle, $via);
    }

    /**
     * Shopify (4 nov. 2026) : le remboursement d'un client qui avait payé avec son compte Tchin, vers ce même compte.
     * Pas de Tchin PIN : le marchand a cliqué « Rembourser » dans son administration Shopify. Les mêmes contrôles que
     * l'envoi (compte vérifié et sain, solde du pays, comptes de démonstration), les mêmes frais (« transfert vers un
     * autre compte Tchin », réglés par l'admin, pris dans le montant) et la même trace (relevés, avis, sceau).
     */
    public static function rembourserArgent(User $u, User $dest, string $pays, int $montant, string $cle, string $via = 'shopify'): array
    {
        if ($deja = self::deja($u, $cle)) {
            return $deja;
        }
        self::expediteur($u);
        $pays = strtoupper($pays);
        if (! in_array($pays, self::pays(), true)) {
            throw new \DomainException('Ce solde ne peut pas rembourser un compte Tchin.');
        }
        if ((int) $dest->id === (int) $u->id) {
            throw new \DomainException('Le client et le marchand sont le même compte.');
        }
        if ($montant < self::minimum($pays, $pays) || $montant > self::MAXIMUM) {
            throw new \DomainException('Montant hors limites pour un remboursement sur compte Tchin.');
        }
        if ((int) CountryBalance::where('user_id', $u->id)->where('country', $pays)->value('balance') < $montant) {
            throw new \DomainException('Solde insuffisant.');
        }
        $demo = in_array($u->id, Sceau::COMPTES_DEMO, true);
        if ($demo !== in_array($dest->id, Sceau::COMPTES_DEMO, true)) {
            throw new \DomainException('Compte de démonstration : son argent est fictif, il ne va que vers un autre compte de démonstration.');
        }
        if (! $demo && ! Sceau::compteSain($u->id)) {
            throw new \DomainException(self::MESSAGE_SECURITE);
        }

        return self::executerArgent($u, $dest, $pays, $pays, $montant, $cle, mb_substr($via, 0, 8));
    }

    /** Le mouvement d'argent d'un envoi entre comptes (après les contrôles) : une seule fois par clé. */
    private static function executerArgent(User $u, User $dest, string $de, string $vers, int $montant, string $cle, ?string $via): array
    {
        $frais = (int) self::frais($montant, 'argent');
        $net = $montant - $frais;
        if ($net <= 0) {
            throw new \DomainException('Montant trop faible.');
        }

        [$out, $in] = self::sousVerrou($u, $cle, function () use ($u, $dest, $de, $vers, $montant, $frais, $net, $cle, $via) {
            $e = EnvoiCompte::create([
                'user_id' => $u->id, 'destinataire_id' => $dest->id, 'cle' => $cle, 'nature' => 'argent',
                'de' => $de, 'vers' => $vers, 'montant' => $montant, 'frais' => $frais, 'net' => $net, 'via' => $via,
            ]);
            // Réservation atomique : deux demandes en même temps ne dépensent pas deux fois.
            $pris = CountryBalance::where('user_id', $u->id)->where('country', $de)
                ->where('balance', '>=', $montant)->decrement('balance', $montant);
            if (! $pris) {
                throw new \DomainException('Solde insuffisant.');
            }
            User::whereKey($u->id)->decrement('balance', $montant);
            CountryBalance::firstOrCreate(['user_id' => $dest->id, 'country' => $vers], ['balance' => 0])->increment('balance', $net);
            User::whereKey($dest->id)->increment('balance', $net);

            // Les avis partent après la validation (plus bas) : rien n'est annoncé d'un envoi annulé.
            $out = Transaction::withoutEvents(fn () => Transaction::create([
                'user_id' => $u->id, 'type' => 'transfer_out', 'country' => $de,
                'method' => 'user-transfer', 'method_name' => 'Envoi à '.$dest->username,
                'amount' => $montant, 'fee' => $frais, 'net' => $net,
                'customer_name' => $dest->username, 'customer_email' => $dest->email,
                'status' => 'completed', 'env' => 'live', 'provider_token' => 'envc_'.$e->id.'_out',
                'credited' => true, 'source' => 'scanner',
            ]));
            $in = Transaction::withoutEvents(fn () => Transaction::create([
                'user_id' => $dest->id, 'type' => 'transfer_in', 'country' => $vers,
                'method' => 'user-transfer', 'method_name' => 'Reçu de '.$u->username,
                'amount' => $net, 'fee' => 0, 'net' => $net,
                'customer_name' => $u->username, 'customer_email' => $u->email,
                'status' => 'completed', 'env' => 'live', 'provider_token' => 'envc_'.$e->id.'_in',
                'credited' => true, 'source' => 'scanner',
            ]));
            Sceau::sceller($out->id);
            Sceau::sceller($in->id);
            $e->update(['transaction_out_id' => $out->id, 'transaction_in_id' => $in->id]);
            // D'un pays à l'autre : le même montant suit chez PayDunya (règle du jeton).
            if ($de !== $vers) {
                TresoreriePaydunya::creer('envoi:'.$e->id, $de, $vers, $net, $out->id);
            }

            return [$out, $in];
        });

        // Les avis habituels (cloche, mail, équipe), une fois tout validé.
        if ($out) {
            foreach ([$out, $in] as $tx) {
                try {
                    app(TransactionObserver::class)->created($tx->fresh());
                } catch (\Throwable $ex) {
                    Log::warning('Avis envoi compte tx#'.$tx->id.' : '.$ex->getMessage());
                }
            }
        }

        return self::deja($u, $cle) ?? throw new \DomainException('L’envoi n’a pas pu être fait. Réessayez.');
    }

    /** Envoie des TRX, de solde TRX à solde TRX. Mêmes règles. */
    public static function envoyerTrx(User $u, string $tchinId, float $montant, string $cle, string $pin, ?string $via = null): array
    {
        if ($deja = self::deja($u, $cle)) {
            return $deja;
        }
        if (! self::trxActif()) {
            throw new \DomainException('Les envois en TRX ne sont pas ouverts pour le moment.');
        }
        self::expediteur($u);
        $dest = self::trouver($tchinId, $u);
        $montant = round($montant, 6);
        if ($montant < self::MINIMUM_TRX) {
            throw new \DomainException('Au moins '.self::MINIMUM_TRX.' TRX.');
        }
        if ((float) User::whereKey($u->id)->value('solde_trx') < $montant) {
            throw new \DomainException('Solde TRX insuffisant.');
        }
        if ((float) User::whereKey($u->id)->value('solde_trx') - DepotsCrypto::enConfirmation($u->id) < $montant) {
            throw new \DomainException(DepotsCrypto::MESSAGE_CONFIRMATION); // crédit rapide pas encore solidifié
        }
        if (! RetraitsCrypto::soldeSain($u->fresh())) {
            throw new \DomainException(self::MESSAGE_SECURITE);
        }
        TchinPin::verifier($u, $pin);

        $frais = self::frais($montant, 'trx');
        $net = round($montant - $frais, 6);
        if ($net <= 0) {
            throw new \DomainException('Montant trop faible.');
        }

        [$out, $in] = self::sousVerrou($u, $cle, function () use ($u, $dest, $montant, $frais, $net, $cle, $via) {
            $e = EnvoiCompte::create([
                'user_id' => $u->id, 'destinataire_id' => $dest->id, 'cle' => $cle, 'nature' => 'trx',
                'montant' => $montant, 'frais' => $frais, 'net' => $net, 'via' => $via,
            ]);
            $pris = User::whereKey($u->id)->where('solde_trx', '>=', $montant)->decrement('solde_trx', $montant);
            if (! $pris) {
                throw new \DomainException('Solde TRX insuffisant.');
            }
            User::whereKey($dest->id)->increment('solde_trx', $net);

            // Au relevé en FCFA (au taux du jour), le montant exact en TRX à côté, comme un retrait TRON.
            $xof = (float) (Taux::xofParTrx() ?? 0);
            $ligne = fn (array $l) => Transaction::withoutEvents(fn () => Transaction::create($l + [
                'method' => 'crypto-tron', 'status' => 'completed', 'env' => 'live', 'credited' => true,
                'source' => 'scanner', 'crypto_devise' => 'TRX',
            ]));
            $out = $ligne([
                'user_id' => $u->id, 'type' => 'transfer_out', 'country' => $u->country, 'method_name' => 'Envoi à '.$dest->username,
                'amount' => (int) round($montant * $xof), 'fee' => (int) round($frais * $xof), 'net' => (int) round($net * $xof),
                'customer_name' => $dest->username, 'customer_email' => $dest->email,
                'provider_token' => 'envc_'.$e->id.'_out', 'crypto_montant' => $montant,
            ]);
            $in = $ligne([
                'user_id' => $dest->id, 'type' => 'transfer_in', 'country' => $dest->country, 'method_name' => 'Reçu de '.$u->username,
                'amount' => (int) round($net * $xof), 'fee' => 0, 'net' => (int) round($net * $xof),
                'customer_name' => $u->username, 'customer_email' => $u->email,
                'provider_token' => 'envc_'.$e->id.'_in', 'crypto_montant' => $net,
            ]);
            Sceau::sceller($out->id);
            Sceau::sceller($in->id);
            $e->update(['transaction_out_id' => $out->id, 'transaction_in_id' => $in->id]);

            return [$out, $in];
        });

        if ($out) {
            // Les avis en TRX (ceux du relevé parleraient en FCFA). L'envoi est fait : rien ici ne doit le faire paraître raté.
            try {
                $nb = fn (float $v) => rtrim(rtrim(number_format($v, 6, ',', "\u{202F}"), '0'), ',');
                Avis::envoyer($u, new Avis('envoi', 'Envoi effectué', $nb($montant)."\u{00A0}TRX envoyés à ".$dest->username.'.', null, '-', route('dashboard'), 'decaissement'));
                Avis::envoyer($dest, new Avis('recu', 'TRX reçus', $nb($net)."\u{00A0}TRX reçus de ".$u->username.'.', null, '+', route('dashboard'), null, $u->avatarUrl()));
                app(NotificationEquipe::class)->alerte('🔁 Envoi TRX entre comptes : '.$nb($montant).' TRX du compte #'.$u->id.' → #'.$dest->id.' ('.$nb($net).' reçus)');
            } catch (\Throwable $ex) {
                Log::warning('Avis envoi TRX #'.$u->id.' : '.$ex->getMessage());
            }
        }

        return self::deja($u, $cle) ?? throw new \DomainException('L’envoi n’a pas pu être fait. Réessayez.');
    }

    // ------------------------------------------------------------------ Outils

    private static function expediteur(User $u): void
    {
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour envoyer.');
        }
        if ($u->blocked) {
            throw new \DomainException('Votre compte ne peut pas envoyer pour le moment. Contactez le support.');
        }
    }

    /**
     * Un envoi à la fois par compte ; la même clé ne passe qu'une fois (vérifiée
     * sous le verrou, et par l'unicité en base). Renvoie [sortie, entrée], ou
     * [null, null] si cette clé était déjà passée.
     */
    private static function sousVerrou(User $u, string $cle, \Closure $faire): array
    {
        $verrou = Cache::lock('envoi_compte_'.$u->id, 30);
        if (! $verrou->get()) {
            throw new \DomainException('Un envoi est déjà en cours. Réessayez dans un instant.');
        }
        try {
            if (EnvoiCompte::where('user_id', $u->id)->where('cle', $cle)->exists()) {
                return [null, null];
            }

            return DB::transaction($faire);
        } catch (UniqueConstraintViolationException) {
            return [null, null];   // la même demande, arrivée deux fois : la première a gagné
        } finally {
            $verrou->release();
        }
    }

    private static function deja(User $u, string $cle): ?array
    {
        $e = EnvoiCompte::with('destinataire')->where('user_id', $u->id)->where('cle', $cle)->first();

        return $e ? self::resultat($e) : null;
    }

    public static function resultat(EnvoiCompte $e): array
    {
        $u = User::find($e->user_id);

        return [
            'id'           => $e->id,
            'nature'       => $e->nature,
            'de'           => $e->de,
            'vers'         => $e->vers,
            'montant'      => $e->nature === 'trx' ? (float) $e->montant : (int) $e->montant,
            'frais'        => $e->nature === 'trx' ? (float) $e->frais : (int) $e->frais,
            'net'          => $e->nature === 'trx' ? (float) $e->net : (int) $e->net,
            'destinataire' => $e->destinataire ? self::fiche($e->destinataire) : null,
            'le'           => $e->created_at?->toIso8601String(),
            // Ses soldes après l'envoi, pour la fenêtre.
            'soldes'       => CountryBalance::where('user_id', $e->user_id)->pluck('balance', 'country')->map(fn ($b) => (int) $b),
            'trx'          => (float) ($u?->solde_trx ?? 0),
        ];
    }

    /** Ce que la fenêtre charge à l'ouverture. */
    public static function etat(User $u): array
    {
        $l = User::whereKey($u->id)->first(['id', 'tchin_pin', 'tchin_pin_bloque_jusqu', 'solde_trx', 'devise']);
        $bloque = $l->tchin_pin_bloque_jusqu ? \Illuminate\Support\Carbon::parse($l->tchin_pin_bloque_jusqu) : null;
        $soldes = CountryBalance::where('user_id', $u->id)->pluck('balance', 'country');
        $noms = collect(config('operators.countries', []))->keyBy('code');

        return [
            'pin'       => (string) $l->tchin_pin !== '',
            'pinBloque' => $bloque && $bloque->isFuture() ? $bloque->fuseau()->format('H:i') : null,
            'pays'      => collect(self::pays())->map(fn ($c) => [
                'code'  => $c,
                'name'  => $noms[$c]['name'] ?? $c,
                'flag'  => asset('images/country/'.($noms[$c]['flag'] ?? '')),
                'solde' => (int) ($soldes[$c] ?? 0),
            ])->values()->all(),
            'paysCompte' => $u->country,
            'trx'       => ['actif' => self::trxActif(), 'solde' => (float) $l->solde_trx, 'xof' => Taux::xofParTrx()],
            'recents'   => self::recents($u),
            'frais'     => Tarifs::transfertComptes(),
            'minimum'   => self::MINIMUM,
            'minimumPays' => max(self::MINIMUM, Deplacements::minimum()),
            'minimumTrx' => self::MINIMUM_TRX,
            'devise'    => $l->devise ?: 'XOF',
            'taux'      => Taux::depuisXof()['taux'] ?? [],
        ];
    }
}
