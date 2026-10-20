<?php

namespace App\Services;

use App\Models\AdresseCrypto;
use App\Models\FraisMarchand;
use App\Models\PaymentMethod;
use App\Models\RetraitCrypto;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\Sceau;
use App\Support\Tron;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les retraits en TRON (26 sept. 2026), sans intervention humaine.
 *
 *  - Le client dit combien de TRX il retire de son solde ; les frais sont PRIS
 *    DEDANS (il saisit 20, l'adresse reçoit 20 − frais). Depuis le 29 sept. 2026
 *    (règle choisie par l'utilisateur : « retrait 1 % » + le vrai coût du réseau
 *    + 20 %) : frais Tchin = moyen « tron » (payout_fee, en base : 1 %) ou ses
 *    frais personnalisés (« retrait_crypto ») ; PLUS le réseau : la bande passante
 *    d'un envoi (0,268 TRX) + 5 % = 0,2814 TRX ; adresse jamais activée : son
 *    activation (1,1 TRX) + 5 % = 1,155 TRX (+ 20 % jusqu'au 2 oct. 2026). Tchin garde toujours 1 % et la marge.
 *    Avant : 2 %, au moins 0,5 TRX, activation au prix coûtant.
 *  - demander() : contrôles (vérification du compte, sceaux, solde TRX égal à
 *    ses transactions, limite par 24 h, adresse, fonds du portefeuille), puis
 *    débit atomique du solde et diffusion immédiate.
 *  - Les retraits partent du PORTEFEUILLE PRINCIPAL (« crypto_tron_address »,
 *    le compte TronLink de Tchin, où arrivent aussi les dépôts). Choix de
 *    l'utilisateur le 26 sept. 2026 (MetaMask ne donne pas la clé de son
 *    compte TRON, TronLink si). Pour signer seul, le serveur garde la clé
 *    privée de ce compte, saisie par l'administrateur (Paramètres), vérifiée
 *    (elle doit redonner exactement cette adresse) et chiffrée avec APP_KEY
 *    (réglage « crypto_principal_cle »). Sans clé : pas de retrait en TRON.
 *    ⚠️ Qui prend le serveur peut vider ce compte : c'est le prix de
 *    l'automatique, accepté par l'utilisateur.
 *  - Jamais deux envois : le txID est noté AVANT la diffusion ; sans réponse du
 *    réseau, on cherche ce txID avant d'en préparer un autre (il expire en 60 s).
 *  - crypto:retraits (chaque minute) envoie ce qui attend et confirme ce qui
 *    est parti ; la fenêtre du client fait de même à la demande.
 */
class RetraitsCrypto
{
    /** Le plus petit retrait : 5 TRX. */
    public const MINIMUM = 5;

    /** L'adresse reçoit au moins 1 TRX, frais déduits. */
    public const RECU_MINIMUM = 1;

    /** Frais Tchin minimum : aucun depuis le 29 sept. 2026 (le réseau est facturé à part, ci-dessous). */
    public const FRAIS_MINIMUM = 0.0;

    /** Activation d'une adresse neuve par le réseau TRON : 1 TRX + 0,1 TRX, payés par l'expéditeur. */
    public const ACTIVATION = 1.1;

    /** Ce que le réseau prend pour un envoi sans bande passante gratuite : 268 octets × 1 000 sun = 0,268 TRX. */
    public const RESEAU = 0.268;

    /** Le coût du réseau est facturé + 5 % (20 % le 29 sept. 2026, 5 % depuis le 2 oct.). */
    public const MARGE_RESEAU = 1.05;

    /** Par client et par 24 h, en TRX (réglage « crypto_retrait_max_jour »). */
    public const MAX_JOUR = 5000;

    /** Sous ce solde (en TRX), le portefeuille principal est signalé à l'équipe (réglage « crypto_retrait_alerte_bas »). */
    public const ALERTE_BAS = 50;

    /** Ce que le portefeuille garde en plus d'un envoi, pour la bande passante. */
    public const MARGE_SUN = 500_000;

    public const MESSAGE_SECURITE = 'Retrait suspendu par un contrôle de sécurité. Notre équipe vérifie votre compte, contactez le support.';

    // ------------------------------------------------------------------ Réglages

    public static function actif(): bool
    {
        return (bool) Setting::get('type_actif:crypto') && self::adresse() !== null;
    }

    /** Taux des frais de retrait : les frais personnalisés du client, sinon le moyen « tron » (payout_fee, 1 %), 1 % à défaut. */
    public static function tauxFrais(?User $u = null): float
    {
        if ($u && ($perso = FraisMarchand::taux($u->id, 'retrait_crypto')) !== null) {
            return round($perso, 5);
        }
        $m = PaymentMethod::where('type', 'crypto')->where('code', 'tron')
            ->when($u?->country, fn ($q) => $q->orderByRaw('country = ? desc', [$u->country]))
            ->first();

        return round(((float) ($m->payout_fee ?? 1)) / 100, 4);
    }

    /** Le réseau d'un envoi, facturé + 5 % : 0,2814 TRX. */
    public static function reseau(): float
    {
        return round(self::RESEAU * self::MARGE_RESEAU, 6);
    }

    /** L'activation d'une adresse neuve, facturée + 5 % : 1,155 TRX. */
    public static function activation(): float
    {
        return round(self::ACTIVATION * self::MARGE_RESEAU, 6);
    }

    public static function fraisMinimum(?User $u = null): float
    {
        return $u ? (FraisMarchand::minimum($u->id, 'retrait_crypto') ?? self::FRAIS_MINIMUM) : self::FRAIS_MINIMUM;
    }

    /**
     * [frais (Tchin + réseau), activation, reçu par l'adresse] pour ce montant retiré du
     * solde. Frais = le taux (au moins son minimum personnalisé) + le réseau + 5 %.
     */
    public static function calcul(User $u, float $montant, bool $adresseActivee): array
    {
        $frais = round(max(round($montant * self::tauxFrais($u), 6), self::fraisMinimum($u)) + self::reseau(), 6);
        $activation = $adresseActivee ? 0.0 : self::activation();

        return [$frais, $activation, round($montant - $frais - $activation, 6)];
    }

    public static function maxJour(): float
    {
        return (float) Setting::get('crypto_retrait_max_jour', self::MAX_JOUR);
    }

    // ------------------------------------------------------------------ Le portefeuille principal (TronLink)

    /**
     * L'adresse d'où partent les retraits : le portefeuille principal, SEULEMENT
     * si sa clé est enregistrée et redonne bien cette adresse. Sinon null.
     */
    public static function adresse(): ?string
    {
        $principal = DepotsCrypto::portefeuille();
        $pem = self::cle();

        return $principal && $pem && Tron::adresseDeCle($pem) === $principal ? $principal : null;
    }

    private static function cle(): ?string
    {
        return Setting::getSecret('crypto_principal_cle');
    }

    /** La clé du principal, seulement si elle l'ouvre bien (l'USDT en part aussi : App\Services\RetraitsChaines). */
    public static function clePrincipale(): ?string
    {
        return self::adresse() ? self::cle() : null;
    }

    /**
     * Enregistre la clé privée du portefeuille principal (exportée depuis TronLink).
     * Refusée si elle ne redonne pas exactement l'adresse du principal.
     * Renvoie null si c'est bon, sinon le message d'erreur.
     */
    public static function enregistrerCle(string $hex): ?string
    {
        $principal = DepotsCrypto::portefeuille();
        if (! $principal) {
            return 'L’adresse du portefeuille principal n’est pas réglée.';
        }
        $pem = Tron::cleDepuisHex($hex);
        if (! $pem) {
            return 'Ce n’est pas une clé privée TRON (64 caractères 0-9 et a-f).';
        }
        $adresse = Tron::adresseDeCle($pem);
        if ($adresse !== $principal) {
            return 'Cette clé ouvre l’adresse '.$adresse.', pas '.$principal.'. Exportez la clé de ce compte depuis TronLink.';
        }
        Setting::putSecret('crypto_principal_cle', $pem);

        return null;
    }

    public static function retirerCle(): void
    {
        Setting::putSecret('crypto_principal_cle', null);
    }

    /**
     * Les TRON dont Tchin dispose, en sun : le principal + les dépôts pas encore
     * renvoyés (10 adresses au plus), moins les frais d'un envoi chacune. Null si
     * le réseau ne répond pas.
     */
    public static function liquidite(): ?int
    {
        $principal = Tron::solde((string) self::adresse());
        if ($principal === null) {
            return null;
        }
        $total = $principal;
        foreach (AdresseCrypto::where('a_rapatrier', true)->latest('id')->limit(10)->pluck('adresse') as $adr) {
            $total += max(0, (int) (Tron::solde($adr) ?? 0) - Tron::FRAIS_ENVOI_SUN);
        }

        return $total;
    }

    /** Un retrait attend-il des fonds que le principal n'a pas ? Le renvoi des dépôts part alors tout de suite. */
    public static function besoinLiquidite(): bool
    {
        return (bool) Cache::remember('trx_besoin_liquidite', 30, function () {
            $engage = (float) RetraitCrypto::where('devise', 'TRX')->where('statut', 'attente')->sum(DB::raw('envoye + activation'));
            if ($engage <= 0) {
                return 0;
            }
            $sun = Tron::solde((string) self::adresse());

            return $sun !== null && $sun < (int) round($engage * Tron::SUN) + self::MARGE_SUN ? 1 : 0;
        });
    }

    /**
     * Qui paie ce retrait : le principal s'il a de quoi ; sinon une adresse de
     * dépôt qui garde des TRON pas encore renvoyés — celle du client d'abord (un
     * marchand qui dépose puis retire tout de suite est payé depuis son propre
     * dépôt, en un seul envoi). [adresse, clé PEM] ; null sans clé du principal.
     */
    private static function payeur(RetraitCrypto $r): ?array
    {
        $besoin = (int) round(((float) $r->envoye + (float) $r->activation) * Tron::SUN) + Tron::FRAIS_ENVOI_SUN + 32_000;
        $principal = self::adresse();
        $pem = self::cle();
        if ($principal && $pem && (Tron::solde($principal) ?? 0) >= $besoin) {
            return [$principal, $pem];
        }
        $candidates = AdresseCrypto::where('a_rapatrier', true)
            ->orderByRaw('user_id = ? desc', [$r->user_id])->latest('id')->limit(10)->get(['id', 'adresse']);
        foreach ($candidates as $a) {
            if ((Tron::solde($a->adresse) ?? 0) >= $besoin) {
                return [$a->adresse, \Illuminate\Support\Facades\Crypt::decryptString((string) AdresseCrypto::whereKey($a->id)->value('cle'))];
            }
        }

        // Personne n'a de quoi : le nœud refusera, le retrait attend, et le renvoi des dépôts part d'urgence.
        return $principal && $pem ? [$principal, $pem] : null;
    }

    /** Une adresse de Tchin (adresse de dépôt d'un client ou portefeuille principal) ? */
    public static function adresseInterne(string $adresse): bool
    {
        return $adresse === DepotsCrypto::portefeuille() || AdresseCrypto::where('adresse', $adresse)->exists();
    }

    // ------------------------------------------------------------------ Contrôles

    /**
     * Le solde TRX que ses transactions scellées expliquent : dépôts crédités et
     * TRX reçus d'un autre compte (scanner) − retraits non échoués et TRX envoyés.
     */
    public static function soldeAttendu(int $userId): float
    {
        // Depuis le 2 oct. 2026 : aussi les commandes payées en TRX (type « payment », réelles).
        $entrees = (float) Transaction::where('user_id', $userId)->where('method', 'crypto-tron')
            ->where(fn ($q) => $q->whereIn('type', ['deposit', 'transfer_in'])->orWhere(fn ($p) => $p->where('type', 'payment')->where('env', 'live')))
            ->where('status', 'completed')->sum('crypto_montant');
        $sorties = (float) Transaction::where('user_id', $userId)->where('method', 'crypto-tron')
            ->where(fn ($q) => $q->where(fn ($p) => $p->where('type', 'payout')->whereIn('status', ['pending', 'completed']))
                ->orWhere(fn ($e) => $e->where('type', 'transfer_out')->where('status', 'completed')))
            ->sum('crypto_montant');

        return round($entrees - $sorties, 6);
    }

    /**
     * Le solde TRX du client est-il celui que ses transactions expliquent ? Un
     * solde gonflé directement en base ne peut pas sortir. Sinon : équipe
     * prévenue (une fois par heure et par compte).
     */
    public static function soldeSain(User $u): bool
    {
        $attendu = self::soldeAttendu($u->id);
        if (abs((float) $u->solde_trx - $attendu) < 0.00001) {
            return true;
        }
        $texte = '🚨 Retrait TRON bloqué — compte #'.$u->id.' : solde '.$u->solde_trx.' TRX ≠ '.$attendu.' TRX d’après ses transactions.';
        Log::critical($texte);
        if (Cache::add('trx_alerte_compte_'.$u->id, 1, now()->addHour())) {
            app(NotificationEquipe::class)->alerte($texte);
        }

        return false;
    }

    // ------------------------------------------------------------------ La demande

    /**
     * Débite le solde TRX et envoie. Lève \DomainException (message pour le
     * client) si le retrait n'est pas possible ; rien n'est alors débité.
     */
    public static function demander(User $u, float $montant, string $adresse, string $cle): RetraitCrypto
    {
        $montant = round($montant, 6);
        $adresse = trim($adresse);

        if ($deja = RetraitCrypto::where('user_id', $u->id)->where('cle', $cle)->first()) {
            return $deja; // la même demande envoyée deux fois
        }
        if (! self::actif()) {
            throw new \DomainException('Les retraits en TRON sont momentanément fermés.');
        }
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour effectuer un retrait.');
        }
        if ($montant < self::MINIMUM) {
            throw new \DomainException('Le retrait minimum est de '.self::MINIMUM.' TRX.');
        }
        if (! Tron::adresseValide($adresse)) {
            throw new \DomainException('Cette adresse TRON n’est pas valide. Vérifiez-la.');
        }
        if (self::adresseInterne($adresse)) {
            throw new \DomainException('Cette adresse appartient à Tchin : indiquez celle de votre propre portefeuille.');
        }
        if (! Sceau::compteSain($u->id) || ! self::soldeSain($u->fresh())) {
            throw new \DomainException(self::MESSAGE_SECURITE);
        }
        // Le plafond du jour : 1 000 000 F de retraits crypto, toutes cryptos (30 sept. 2026).
        RetraitsChaines::verifierPlafond($u, (int) round($montant * (float) (Taux::xofParTrx() ?? 0)));
        if ((float) $u->fresh()->solde_trx < $montant) {
            throw new \DomainException('Solde TRON insuffisant.');
        }
        if ((float) $u->fresh()->solde_trx - DepotsCrypto::enConfirmation($u->id) < $montant) {
            throw new \DomainException(DepotsCrypto::MESSAGE_CONFIRMATION); // crédit rapide pas encore solidifié
        }

        $activee = Tron::compteActive($adresse);
        if ($activee === null) {
            throw new \DomainException('Le réseau TRON ne répond pas. Réessayez dans un instant.');
        }
        [$frais, $activation, $envoye] = self::calcul($u, $montant, $activee);
        if ($envoye < self::RECU_MINIMUM) {
            throw new \DomainException('Après les frais, l’adresse recevrait moins de '.self::RECU_MINIMUM.' TRX : augmentez le montant.');
        }

        // Tchin doit pouvoir payer (principal + dépôts pas encore renvoyés), en comptant les envois qui attendent.
        $dispo = self::liquidite();
        if ($dispo === null) {
            throw new \DomainException('Le réseau TRON ne répond pas. Réessayez dans un instant.');
        }
        $engage = (float) RetraitCrypto::where('devise', 'TRX')->where('statut', 'attente')->sum(DB::raw('envoye + activation'));
        $besoin = (int) round(($envoye + $activation + $engage) * Tron::SUN) + self::MARGE_SUN;
        if ($dispo < $besoin) {
            if (Cache::add('trx_portefeuille_vide', 1, now()->addMinutes(30))) {
                app(NotificationEquipe::class)->alerte('⚠️ Portefeuille TRON principal (TronLink) à recharger : '.self::nb($dispo / Tron::SUN).' TRX, il en faut '
                    .self::nb($besoin / Tron::SUN).' (retrait de '.self::nb($montant).' TRX demandé par le compte #'.$u->id.'). Adresse : '.self::adresse());
            }
            throw new \DomainException('Les retraits en TRON sont momentanément indisponibles : notre portefeuille est en cours de réapprovisionnement. Réessayez dans quelques minutes.');
        }

        try {
            $r = DB::transaction(function () use ($u, $montant, $adresse, $cle, $frais, $activation, $envoye) {
                // Débit atomique : deux demandes en même temps ne peuvent pas dépenser deux fois.
                $pris = User::whereKey($u->id)->where('solde_trx', '>=', $montant)->decrement('solde_trx', $montant);
                if (! $pris) {
                    throw new \DomainException('Solde TRON insuffisant.');
                }
                $xof = (float) (Taux::xofParTrx() ?? 0);
                $jeton = (string) Str::uuid();
                // Au relevé, sans les avis automatiques en FCFA (l'avis part en TRX à la confirmation).
                $tx = Transaction::withoutEvents(fn () => Transaction::create([
                    'user_id'        => $u->id,
                    'type'           => 'payout',
                    'country'        => $u->country,
                    'method'         => 'crypto-tron',
                    'method_name'    => 'TRON',
                    'amount'         => (int) round($montant * $xof),
                    'fee'            => (int) round(($frais + $activation) * $xof),
                    'net'            => (int) round($envoye * $xof),
                    'status'         => 'pending',
                    'env'            => 'live',
                    'provider_token' => 'tronout_'.$jeton,
                    'credited'       => true,
                    'source'         => 'crypto',
                    'crypto_montant' => $montant,
                    'crypto_devise'  => 'TRX',
                ]));
                Sceau::sceller($tx->id);

                return RetraitCrypto::create([
                    'jeton' => $jeton, 'user_id' => $u->id, 'transaction_id' => $tx->id, 'cle' => $cle,
                    'adresse' => $adresse, 'montant' => $montant, 'taux_frais' => self::tauxFrais($u),
                    'frais' => $frais, 'activation' => $activation, 'envoye' => $envoye, 'statut' => 'attente',
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return RetraitCrypto::where('user_id', $u->id)->where('cle', $cle)->firstOrFail();
        }

        app(NotificationEquipe::class)->alerte('💸 Retrait TRON #'.$r->id.' : '.self::nb($montant).' TRX du compte #'.$u->id
            .' → '.self::nb($envoye).' TRX vers '.$adresse);

        self::envoyer($r);

        return $r->fresh();
    }

    // ------------------------------------------------------------------ L'envoi

    /** Signe et diffuse un retrait « attente ». Un seul envoi à la fois pour tout Tchin. */
    public static function envoyer(RetraitCrypto $r): string
    {
        $verrou = Cache::lock('crypto_retrait_envoi', 90);
        if (! $verrou->get()) {
            return $r->statut; // un autre envoi est en cours : la tâche planifiée reprendra
        }
        try {
            $r = RetraitCrypto::find($r->id);
            if (! $r || $r->statut !== 'attente') {
                return $r?->statut ?? 'echoue';
            }

            // Une tentative précédente est peut-être partie malgré une réponse perdue.
            if ($r->txid) {
                $info = Tron::infoTransaction($r->txid);
                if ($info === null) {
                    return 'attente'; // réseau muet : on regardera au prochain passage
                }
                if (! empty($info['blockNumber'])) {
                    $r->update(['statut' => 'envoye', 'envoye_at' => $r->envoye_at ?? now()]);

                    return self::verifier($r);
                }
                if ($r->expire_tx_at && now()->lt($r->expire_tx_at->copy()->addSeconds(30))) {
                    return 'attente'; // elle peut encore passer : on attend son expiration
                }
            }

            $payeur = self::payeur($r);
            if (! $payeur) {
                $r->update(['erreur' => 'Clé du portefeuille principal absente']);

                return 'attente';
            }
            [$de, $pem] = $payeur;
            $tx = Tron::preparerVirement($de, $r->adresse, (int) round((float) $r->envoye * Tron::SUN));
            if (! $tx) {
                $r->update(['tentatives' => $r->tentatives + 1, 'erreur' => 'Le nœud n’a pas préparé la transaction']);

                return 'attente';
            }
            // Noter le txID AVANT de diffuser.
            $r->update([
                'txid'         => $tx['txID'],
                'expire_tx_at' => Carbon::createFromTimestampMs((int) ($tx['raw_data']['expiration'] ?? (now()->getTimestampMs() + 60000))),
                'tentatives'   => $r->tentatives + 1,
                'depuis'       => $de,
            ]);

            $code = $message = null;
            foreach ([0, 1] as $v) { // v = 0 ou 1 : le nœud dit lequel est le bon (SIGERROR sinon)
                [$ok, $code, $message] = Tron::diffuser($tx, Tron::signer($tx['raw_data_hex'], $pem, $v));
                if ($ok || $code === 'DUP_TRANSACTION_ERROR') {
                    $r->update(['statut' => 'envoye', 'envoye_at' => now(), 'erreur' => null]);

                    return 'envoye';
                }
                if ($code !== 'SIGERROR') {
                    break;
                }
            }
            if ($code === 'RESEAU') {
                return 'attente'; // peut-être partie : on cherchera le txID avant tout nouvel envoi
            }

            // Refus net du nœud : rien n'est parti.
            $r->update(['txid' => null, 'expire_tx_at' => null, 'erreur' => mb_substr(trim($code.' '.$message), 0, 250)]);
            Log::warning('Retrait TRON #'.$r->id.' refusé par le réseau : '.$code.' '.$message);
            if (Cache::add('trx_envoi_refuse_'.md5((string) $code.$message), 1, now()->addMinutes(30))) {
                $vide = stripos((string) $message, 'balance is not sufficient') !== false;
                app(NotificationEquipe::class)->alerte(($vide ? '⚠️ Portefeuille TRON principal (TronLink) vide' : '⚠️ Retrait TRON refusé par le réseau')
                    .' — retrait #'.$r->id.' ('.self::nb((float) $r->envoye).' TRX) : '.$code.' '.$message.'. Il repartira tout seul.');
            }

            return 'attente';
        } catch (\Throwable $e) {
            Log::error('Retrait TRON #'.$r->id.' : '.$e->getMessage());

            return 'attente';
        } finally {
            $verrou->release();
        }
    }

    /** Un retrait parti : dans un bloc ? Alors il est réussi. */
    public static function verifier(RetraitCrypto $r): string
    {
        $r = RetraitCrypto::find($r->id);
        if (! $r || $r->statut !== 'envoye' || ! $r->txid) {
            return $r?->statut ?? 'echoue';
        }
        $info = Tron::infoTransaction($r->txid);
        if ($info === null) {
            return 'envoye';
        }
        if (! empty($info['blockNumber'])) {
            if (($info['result'] ?? '') === 'FAILED') {
                self::rembourser($r, 'refusé par le réseau TRON');

                return 'echoue';
            }
            self::confirmer($r, isset($info['fee']) ? (int) $info['fee'] / Tron::SUN : 0.0);

            return 'confirme';
        }
        // Dans aucun bloc et expirée : elle ne passera plus, on la renvoie.
        if ($r->expire_tx_at && now()->gt($r->expire_tx_at->copy()->addSeconds(30))) {
            $r->update(['statut' => 'attente']);
            Log::warning('Retrait TRON #'.$r->id.' : '.$r->txid.' jamais inclus, renvoi.');
        }

        return $r->fresh()->statut;
    }

    /** À la demande de la fenêtre du client : au plus une vérification toutes les 3 secondes. */
    public static function verifierVite(RetraitCrypto $r): RetraitCrypto
    {
        if (in_array($r->statut, ['attente', 'envoye'], true) && Cache::add('crypto_retrait_verif_'.$r->id, 1, 3)) {
            $r->statut === 'attente' ? self::envoyer($r) : self::verifier($r);
        }

        return $r->fresh();
    }

    private static function confirmer(RetraitCrypto $r, float $fraisReseau): void
    {
        $fait = DB::transaction(function () use ($r, $fraisReseau) {
            $pris = RetraitCrypto::whereKey($r->id)->where('statut', 'envoye')
                ->update(['statut' => 'confirme', 'confirme_at' => now(), 'frais_reseau' => $fraisReseau]);
            if (! $pris) {
                return false;
            }
            if ($r->transaction_id) {
                Transaction::whereKey($r->transaction_id)->update(['status' => 'completed']);
                Sceau::sceller($r->transaction_id);
            }

            return true;
        });
        if ($fait) {
            RetraitsChaines::webhookApi($r); // demandé par l'API : le marchand est prévenu
        }
        if (! $fait || EnvoisMultiples::enCours($r->lot_id)) {
            return; // pendant un multi-envoi : un seul avis, à la fin du lot
        }
        try {
            $texte = self::nb((float) $r->envoye)."\u{00A0}TRX envoyés sur ".self::court($r->adresse).'.';
            Avis::envoyer($r->user, new Avis('retrait', 'Retrait de TRON envoyé', $texte, null, '-', route('dashboard')));
        } catch (\Throwable $e) {
            Log::warning('Avis retrait TRON : '.$e->getMessage());
        }
    }

    /** Rend les TRX au client : seulement quand on est SÛR que rien n'est parti. */
    public static function rembourser(RetraitCrypto $r, string $raison): bool
    {
        $fait = DB::transaction(function () use ($r, $raison) {
            $pris = RetraitCrypto::whereKey($r->id)->whereIn('statut', ['attente', 'envoye'])
                ->update(['statut' => 'echoue', 'erreur' => mb_substr($raison, 0, 250)]);
            if (! $pris) {
                return false;
            }
            User::whereKey($r->user_id)->increment('solde_trx', (float) $r->montant);
            if ($r->transaction_id) {
                Transaction::whereKey($r->transaction_id)->update(['status' => 'failed']);
                Sceau::sceller($r->transaction_id);
            }

            return true;
        });
        if ($fait) {
            RetraitsChaines::webhookApi($r);
            // Pendant un multi-envoi : un seul avis, à la fin du lot.
            if (! EnvoisMultiples::enCours($r->lot_id)) {
                try {
                    Avis::envoyer($r->user, new Avis('retrait', 'Retrait de TRON annulé',
                        self::nb((float) $r->montant)."\u{00A0}TRX rendus sur votre solde crypto.", null, '+', route('dashboard')));
                } catch (\Throwable) {
                }
            }
            app(NotificationEquipe::class)->alerte('↩️ Retrait TRON #'.$r->id.' remboursé ('.self::nb((float) $r->montant).' TRX, compte #'.$r->user_id.') : '.$raison);
        }

        return $fait;
    }

    // ------------------------------------------------------------------ La tâche planifiée

    /** Une passe : envoyer ce qui attend, confirmer ce qui est parti, rembourser ce qui n'a pas pu partir en 24 h. */
    public static function traiter(): array
    {
        $bilan = ['envoyes' => 0, 'confirmes' => 0, 'rembourses' => 0];
        foreach (RetraitCrypto::where('devise', 'TRX')->where('statut', 'envoye')->orderBy('id')->limit(50)->get() as $r) {
            self::verifier($r) === 'confirme' && $bilan['confirmes']++;
        }
        // Les lignes d'un multi-envoi en cours partent à leur tour (EnvoisMultiples).
        $lotsFinis = \App\Models\EnvoiMultiple::where('statut', 'termine')->select('id');
        foreach (RetraitCrypto::where('devise', 'TRX')->where('statut', 'attente')->where(fn ($q) => $q->whereNull('lot_id')->orWhereIn('lot_id', $lotsFinis))
            ->orderBy('id')->limit(20)->get() as $r) {
            if ($r->created_at->lt(now()->subDay()) && self::jamaisParti($r)) {
                self::rembourser($r, 'pas pu partir en 24 heures') && $bilan['rembourses']++;

                continue;
            }
            self::envoyer($r) === 'envoye' && $bilan['envoyes']++;
        }

        // Le portefeuille principal sous le seuil d'alerte : l'équipe le sait (une fois toutes les 6 h).
        if (self::adresse() && Cache::add('trx_portefeuille_regarde', 1, now()->addMinutes(30))) {
            $sun = Tron::solde(self::adresse());
            $seuil = (float) Setting::get('crypto_retrait_alerte_bas', self::ALERTE_BAS);
            if ($sun !== null && $sun < $seuil * Tron::SUN && Cache::add('trx_portefeuille_bas', 1, now()->addHours(6))) {
                app(NotificationEquipe::class)->alerte('⚠️ Portefeuille TRON principal (TronLink) bas : '.self::nb($sun / Tron::SUN).' TRX (alerte sous '.self::nb($seuil).'). Adresse : '.self::adresse());
            }
        }

        return $bilan;
    }

    /** Aucune transaction de ce retrait n'est partie, ni ne peut encore partir ? */
    private static function jamaisParti(RetraitCrypto $r): bool
    {
        if (! $r->txid) {
            return true;
        }
        $info = Tron::infoTransaction($r->txid);

        return $info === [] && $r->expire_tx_at && now()->gt($r->expire_tx_at->copy()->addMinutes(2));
    }

    // ------------------------------------------------------------------ Pour la fenêtre

    public static function etat(RetraitCrypto $r): array
    {
        $parti = in_array($r->statut, ['envoye', 'confirme'], true);

        return [
            'jeton'   => $r->jeton,
            'statut'  => $r->statut,
            'montant' => (float) $r->montant,
            'envoye'  => (float) $r->envoye,
            'adresse' => $r->adresse,
            'txid'    => $parti ? $r->txid : null,
            'lien'    => $parti && $r->txid ? 'https://tronscan.org/#/transaction/'.$r->txid : null,
        ];
    }

    /** Les dernières adresses où ce client a bien reçu ses TRON. */
    public static function adressesRecentes(int $userId): array
    {
        return RetraitCrypto::where('user_id', $userId)->where('devise', 'TRX')->where('statut', 'confirme')->latest('id')->limit(20)
            ->pluck('adresse')->unique()->take(3)->values()->all();
    }

    public static function court(string $adresse): string
    {
        return substr($adresse, 0, 6).'…'.substr($adresse, -4);
    }

    private static function nb(float $n): string
    {
        return rtrim(rtrim(number_format($n, 6, ',', "\u{202F}"), '0'), ',');
    }
}
