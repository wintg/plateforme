<?php

namespace App\Services;

use App\Models\AdresseCrypto;
use App\Models\PaymentMethod;
use App\Models\RetraitCrypto;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\Bsc;
use App\Support\Pays;
use App\Support\Sceau;
use App\Support\Solana;
use App\Support\Tron;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les retraits automatiques en USDT (TRC-20), BNB et SOL (30 sept. 2026, demandé : « pour
 * la crypto il faut les retraits automatiques »), sur le modèle éprouvé des retraits TRON
 * (App\Services\RetraitsCrypto, qui garde le TRX) : même table (retraits_crypto, colonne
 * devise), même fenêtre, même Tchin PIN.
 *
 *  - Ils partent des PORTEFEUILLES PRINCIPAUX (choix de l'utilisateur le 30 sept.) : l'USDT
 *    du compte TRON principal (clé déjà enregistrée pour le TRX), le BNB de 0x5343…, le SOL
 *    de 8iyL… — leurs clés privées sont saisies par l'administrateur dans /wintg, vérifiées
 *    (elles doivent ouvrir exactement ces adresses), chiffrées, jamais réaffichées.
 *  - Frais (règle du 29 sept.) : 1 % (payment_methods.payout_fee de la crypto) + le VRAI
 *    coût du réseau mesuré à l'instant + 5 % (20 % jusqu'au 2 oct. 2026), pris dans le montant. La fenêtre montre le
 *    devis (devis()) ; si le réseau devient plus cher entre-temps, le retrait est refusé
 *    avec le nouveau devis (le client reçoit toujours exactement ce qui était affiché).
 *  - Plafond : 1 000 000 F de retraits crypto par client et par 24 h, toutes cryptos
 *    (réglage « crypto_retrait_plafond_jour », choisi le 30 sept.).
 *  - Jamais deux envois : la transaction est notée (txid, nonce BNB, hauteur de validité
 *    SOL) AVANT l'envoi ; sans réponse du réseau, on cherche ce qui est parti avant de
 *    refaire. Remboursé seulement quand on est SÛR que rien n'est parti.
 *  - crypto:retraits (chaque minute) envoie ce qui attend et confirme ce qui est parti.
 */
class RetraitsChaines
{
    public const DEVISES = [
        'USDT' => ['reseau' => 'tron', 'nom' => 'USDT', 'minimum' => 5, 'recu_minimum' => 1, 'lien' => 'https://tronscan.org/#/transaction/'],
        'BNB'  => ['reseau' => 'bsc', 'nom' => 'BNB', 'minimum' => 0.001, 'recu_minimum' => 0.0005, 'lien' => 'https://bscscan.com/tx/'],
        'SOL'  => ['reseau' => 'sol', 'nom' => 'SOL', 'minimum' => 0.005, 'recu_minimum' => 0.001, 'lien' => 'https://solscan.io/tx/'],
        // GRAM (l'ancien Toncoin), réseau TON (17 oct. 2026) : depuis le portefeuille principal, signé ici (App\Support\Ton).
        'GRAM' => ['reseau' => 'ton', 'nom' => 'GRAM', 'minimum' => 0.5, 'recu_minimum' => 0.05, 'lien' => 'https://tonviewer.com/transaction/'],
    ];

    /** GRAM : le coût mesuré d'un virement (≈ 0,0008 GRAM le 17 oct. 2026), arrondi avec de la marge ; plus l'activation du portefeuille au tout premier. */
    public const TON_RESEAU = 0.004;

    public const TON_ACTIVATION = 0.002;

    /** GRAM : ce que le principal garde toujours (le stockage de son contrat se paie dessus). */
    public const TON_RESERVE = 0.05;

    /** Le coût du réseau est facturé + 5 % (2 oct. 2026 : « frais minimum pour l'utilisateur sans entamer les gains de Tchin »). */
    public const MARGE = 1.05;

    /** Retraits crypto par client et par 24 h, toutes cryptos, en F CFA (réglage « crypto_retrait_plafond_jour »). */
    public const PLAFOND_JOUR = 1_000_000;

    /** La bande passante d'un virement d'USDT (octets × 1 000 sun si elle n'est pas gratuite). */
    public const OCTETS_JETON = 345;

    /** L'énergie d'un virement d'USDT quand le nœud ne sait pas la simuler : adresse qui a déjà de l'USDT / jamais. */
    public const ENERGIE_DEJA = 64_285;

    public const ENERGIE_NEUVE = 130_285;

    /** Ce que le portefeuille TRON garde pour l'énergie d'un envoi d'USDT, en plus de son coût : 5 TRX. */
    public const MARGE_TRX_USDT = 5_000_000;

    /** Un envoi BNB sans reçu après ce délai : l'équipe est prévenue. */
    public const ALERTE_BNB_MINUTES = 30;

    public const MESSAGE_RESEAU = 'Le réseau ne répond pas. Réessayez dans un instant.';

    // ------------------------------------------------------------------ Réglages

    public static function devise(?string $d): ?string
    {
        $d = strtoupper((string) $d);

        return isset(self::DEVISES[$d]) ? $d : null;
    }

    /** L'adresse d'où part cette crypto, seulement si sa clé est enregistrée et l'ouvre bien ; sinon null. */
    public static function adresse(string $devise): ?string
    {
        return match ($devise) {
            'USDT'  => RetraitsCrypto::adresse(),
            'BNB'   => self::adresseBsc(),
            'SOL'   => self::adresseSol(),
            'GRAM'  => self::cleTon() ? DepotsTon::principal() : null,
            default => null,
        };
    }

    /**
     * La clé du portefeuille GRAM principal : celle, tirée de la phrase enregistrée dans /wintg,
     * qui ouvre EXACTEMENT l'adresse du principal (format TON ou BIP39, v4R2 ou W5) ; null sinon.
     * Le calcul (100 000 tours de PBKDF2) est gardé une heure en mémoire, jamais en clair sur disque.
     */
    public static function cleTon(bool $avecGraine = false): ?array
    {
        $principal = DepotsTon::principal();
        $phrase = Setting::getSecret('crypto_ton_cle');
        if (! $principal || ! $phrase) {
            return null;
        }
        // En cache : seulement QUELLE combinaison ouvre le principal (jamais la clé elle-même).
        $id = hash('sha256', $principal.'|'.$phrase);
        $info = Cache::remember('ton_cle_'.$id, 3600, function () use ($phrase, $principal) {
            $t = \App\Support\Ton::trouverCle($phrase, $principal);

            return $t ? ['version' => $t['version'], 'methode' => $t['methode']] : false;
        });
        if (! $info) {
            return null;
        }
        if (! $avecGraine) {
            return $info;
        }
        // Pour signer : la clé, recalculée à l'instant, de la combinaison trouvée.
        foreach (\App\Support\Ton::clesPossibles($phrase) as [$methode, $graine]) {
            if ($methode === $info['methode']) {
                $publique = substr(sodium_crypto_sign_seed_keypair($graine), 32, 32);
                if (\App\Support\Ton::memeAdresse(\App\Support\Ton::adresseDe($info['version'], $publique), $principal)) {
                    return $info + ['graine' => $graine, 'publique' => $publique];
                }
            }
        }

        return null;
    }

    /** Ouvert au retrait : crypto ouverte, clé enregistrée, et sa ligne des moyens de paiement allumée en décaissement. */
    public static function ouvert(string $devise): bool
    {
        $devise = (string) self::devise($devise);
        if ($devise === '' || ! Setting::get('type_actif:crypto') || self::adresse($devise) === null) {
            return false;
        }

        return PaymentMethod::where('type', 'crypto')->where('code', DepotsCrypto::DEVISES[$devise]['moyen'])
            ->where('active', true)->where('payout', true)->pluck('country')->contains(fn ($p) => Pays::actif($p));
    }

    /** Le taux Tchin du retrait : ses frais personnalisés, sinon le décaissement de la crypto en base (1 %). */
    public static function tauxFrais(?User $u, string $devise): float
    {
        if ($u && ($perso = \App\Models\FraisMarchand::taux($u->id, 'retrait_crypto')) !== null) {
            return round($perso, 5);
        }
        $m = PaymentMethod::where('type', 'crypto')->where('code', DepotsCrypto::DEVISES[$devise]['moyen'])
            ->when($u?->country, fn ($q) => $q->orderByRaw('country = ? desc', [$u->country]))
            ->orderByDesc('active')->orderBy('id')->first();

        return round(((float) ($m?->payout_fee ?? 1)) / 100, 5);
    }

    public static function plafondJour(): int
    {
        $v = Setting::get('crypto_retrait_plafond_jour');

        return is_numeric($v) && (int) $v > 0 ? (int) $v : self::PLAFOND_JOUR;
    }

    /** Ce que ce client a retiré en crypto ces 24 dernières heures (toutes cryptos, TRX compris), en F CFA. */
    public static function retireAujourdhui(int $userId): int
    {
        return (int) Transaction::where('user_id', $userId)->where('type', 'payout')->where('method', 'like', 'crypto-%')
            ->whereIn('status', ['pending', 'completed'])->where('created_at', '>=', now()->subDay())->sum('amount');
    }

    /** Refuse si ce retrait (en F CFA) dépasse le plafond du jour. Sert aussi au TRX (RetraitsCrypto). */
    public static function verifierPlafond(User $u, int $xof): void
    {
        $deja = self::retireAujourdhui($u->id);
        $plafond = self::plafondJour();
        if ($deja + $xof > $plafond) {
            throw new \DomainException('Limite de '.number_format($plafond, 0, ',', "\u{202F}").' F de retraits crypto par 24 heures : il vous reste '
                .number_format(max(0, $plafond - $deja), 0, ',', "\u{202F}").' F.');
        }
    }

    // ------------------------------------------------------------------ Les clés (administration)

    public static function adresseBsc(): ?string
    {
        $principal = DepotsChaines::principal('bsc');
        $pem = Setting::getSecret('crypto_bsc_cle');

        return $principal && $pem && strtolower((string) Bsc::adresseDeCle($pem)) === strtolower($principal) ? $principal : null;
    }

    public static function adresseSol(): ?string
    {
        $principal = DepotsChaines::principal('sol');
        $s = self::secretSol();

        return $principal && $s && Solana::adresseDeCle($s) === $principal ? $principal : null;
    }

    private static function secretSol(): ?string
    {
        $b = Setting::getSecret('crypto_sol_cle');
        $s = $b ? base64_decode($b, true) : false;

        return $s !== false && strlen($s) === 64 ? $s : null;
    }

    /** La clé du portefeuille BNB principal (exportée de MetaMask, clé EVM : 64 caractères hexadécimaux). Null si bonne, sinon le message. */
    public static function enregistrerCleBsc(string $hex): ?string
    {
        $principal = DepotsChaines::principal('bsc');
        if (! $principal) {
            return 'L’adresse du portefeuille BNB principal n’est pas réglée.';
        }
        $pem = Tron::cleDepuisHex($hex);
        if (! $pem) {
            return 'Ce n’est pas une clé privée BNB (64 caractères 0-9 et a-f, avec ou sans « 0x »).';
        }
        $adresse = Bsc::adresseDeCle($pem);
        if (strtolower((string) $adresse) !== strtolower($principal)) {
            return 'Cette clé ouvre l’adresse '.$adresse.', pas '.$principal.'. Exportez la clé de CE compte depuis MetaMask.';
        }
        Setting::putSecret('crypto_bsc_cle', $pem);

        return null;
    }

    /**
     * La clé du portefeuille SOL principal : celle que Phantom exporte (Base58), ou un
     * fichier de clé Solana ([64 nombres]). Null si bonne, sinon le message.
     */
    public static function enregistrerCleSol(string $texte): ?string
    {
        $principal = DepotsChaines::principal('sol');
        if (! $principal) {
            return 'L’adresse du portefeuille Solana principal n’est pas réglée.';
        }
        $t = trim($texte);
        $s = null;
        if (str_starts_with($t, '[')) {
            $a = json_decode($t, true);
            if (is_array($a) && count($a) === 64) {
                $s = implode('', array_map(fn ($n) => chr(((int) $n) & 255), $a));
            }
        } elseif (preg_match('/^(0x)?([0-9a-fA-F]{64}|[0-9a-fA-F]{128})$/', $t)) {
            // En hexadécimal : la graine (32 octets) ou la clé entière (64 octets).
            $o = hex2bin(preg_replace('/^0x/', '', $t));
            $s = strlen($o) === 64 ? $o : sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($o));
        } else {
            $o = Solana::base58decode($t);
            if ($o !== null && strlen($o) === 64) {
                $s = $o;
            } elseif ($o !== null && strlen($o) === 32) {
                $s = sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($o));
            }
        }
        if (! $s) {
            return 'Ce n’est pas une clé privée Solana (celle que Phantom affiche : Paramètres → Gérer les comptes → Afficher la clé privée).';
        }
        // La clé publique incluse doit être celle de la graine.
        if (sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair(substr($s, 0, 32))) !== substr($s, 32)) {
            return 'Cette clé privée Solana est incohérente.';
        }
        $adresse = Solana::adresseDeCle($s);
        if ($adresse !== $principal) {
            return 'Cette clé ouvre l’adresse '.$adresse.', pas '.$principal.'. Exportez la clé de CE compte depuis Phantom.';
        }
        Setting::putSecret('crypto_sol_cle', base64_encode($s));

        return null;
    }

    public static function retirerCle(string $reseau): void
    {
        if (in_array($reseau, ['bsc', 'sol'], true)) {
            Setting::putSecret('crypto_'.$reseau.'_cle', null);
        }
    }

    // ------------------------------------------------------------------ Le devis

    /** Une adresse de Tchin (dépôt d'un client ou principal) sur ce réseau ? */
    public static function adresseInterne(string $devise, string $adresse): bool
    {
        return match (self::DEVISES[$devise]['reseau']) {
            'tron'  => RetraitsCrypto::adresseInterne($adresse),
            'bsc'   => strtolower($adresse) === strtolower((string) DepotsChaines::principal('bsc'))
                || DB::table('adresses_reseaux')->where('reseau', 'bsc')->whereRaw('LOWER(adresse) = ?', [strtolower($adresse)])->exists(),
            'sol'   => $adresse === DepotsChaines::principal('sol')
                || DB::table('adresses_reseaux')->where('reseau', 'sol')->where('adresse', $adresse)->exists(),
            'ton'   => DepotsTon::principal() !== null && \App\Support\Ton::memeAdresse($adresse, (string) DepotsTon::principal()),
        };
    }

    public static function adresseValide(string $devise, string $adresse): bool
    {
        return match (self::DEVISES[$devise]['reseau']) {
            'tron' => Tron::adresseValide($adresse),
            'bsc'  => Bsc::adresseValide($adresse),
            'sol'  => Solana::adresseValide($adresse),
            'ton'  => \App\Support\Ton::adresse($adresse) !== null,
        };
    }

    private static function arrondiHaut(float $x): float
    {
        return ceil(round($x * 1_000_000, 3)) / 1_000_000;
    }

    /**
     * Le coût du réseau pour envoyer vers cette adresse, MESURÉ maintenant, en crypto :
     * ['brut' => coût réel, 'frais' => coût + 5 % (6 décimales, arrondi vers le haut),
     * 'rente' => ce qu'une adresse Solana vide doit recevoir au moins (0 sinon)] ;
     * null si le réseau ne répond pas.
     */
    public static function devis(string $devise, string $adresse, float $montant = 0): ?array
    {
        switch ($devise) {
            case 'USDT':
                $de = self::adresse('USDT') ?? DepotsCrypto::portefeuille();
                $energie = $de ? Tron::energieVirementJeton($de, $adresse, max(1, (int) round(max($montant, 1) * Tron::USDT_UNITE))) : null;
                if ($energie === null) {
                    $solde = Tron::soldeJeton($adresse);
                    if ($solde === null) {
                        return null;
                    }
                    $energie = $solde > 0 ? self::ENERGIE_DEJA : self::ENERGIE_NEUVE;
                }
                $xofTrx = Taux::xofParTrx();
                $xofUsdt = CryptoRate::xofPerUsdt();
                if (! $xofTrx || ! $xofUsdt) {
                    return null;
                }
                $trx = ($energie * Tron::prixEnergie() + self::OCTETS_JETON * 1000) / Tron::SUN;
                $brut = $trx * $xofTrx / $xofUsdt;

                return ['brut' => round($brut, 6), 'frais' => self::arrondiHaut($brut * self::MARGE), 'rente' => 0.0, 'energie' => $energie, 'trx' => round($trx, 6)];

            case 'BNB':
                $prix = Bsc::prixGaz();
                if ($prix === null) {
                    return null;
                }
                $brut = (float) bcdiv(bcmul($prix, (string) Bsc::GAZ_VIREMENT), Bsc::WEI, 12);

                return ['brut' => $brut, 'frais' => self::arrondiHaut($brut * self::MARGE), 'rente' => 0.0, 'gaz' => $prix];

            case 'SOL':
                $existe = Solana::compteExiste($adresse);
                if ($existe === null) {
                    return null;
                }
                $brut = Solana::FRAIS_SIGNATURE / Solana::LAMPORTS;

                return ['brut' => $brut, 'frais' => self::arrondiHaut($brut * self::MARGE),
                    'rente' => $existe ? 0.0 : self::arrondiHaut(Solana::renteMinimum() / Solana::LAMPORTS)];

            case 'GRAM':
                // Le premier virement active le portefeuille principal (son contrat est déployé avec).
                $e = DepotsTon::principal() ? \App\Support\Ton::etat((string) DepotsTon::principal()) : null;
                if ($e === null) {
                    return null;
                }
                $brut = self::TON_RESEAU + ($e['actif'] ? 0.0 : self::TON_ACTIVATION);

                return ['brut' => $brut, 'frais' => self::arrondiHaut($brut * self::MARGE), 'rente' => 0.0];
        }

        return null;
    }

    /** [frais (Tchin + réseau), reçu par l'adresse] pour ce montant retiré du solde. */
    public static function calcul(?User $u, string $devise, float $montant, float $reseau): array
    {
        $frais = round(round($montant * self::tauxFrais($u, $devise), 6) + $reseau, 6);

        return [$frais, round($montant - $frais, 6)];
    }

    // ------------------------------------------------------------------ La demande

    /**
     * Le retrait demandé par le client (Tchin PIN déjà vérifié par le contrôleur).
     * $reseauVu : les frais du réseau du devis qu'il a vu (le client reçoit exactement
     * ce qui était affiché ; si le réseau est devenu plus cher, refus avec le nouveau).
     */
    public static function demander(User $u, string $devise, float $montant, string $adresse, string $cle, ?float $reseauVu = null, ?string $memo = null): RetraitCrypto
    {
        $memo = $devise === 'GRAM' && $memo !== null && trim($memo) !== '' ? mb_substr(trim($memo), 0, 120) : null;
        $montant = round($montant, 6);
        $adresse = trim($adresse);
        $p = self::DEVISES[$devise] ?? null;
        if (! $p) {
            throw new \DomainException('Crypto inconnue.');
        }
        $d = DepotsCrypto::DEVISES[$devise];

        if ($deja = RetraitCrypto::where('user_id', $u->id)->where('cle', $cle)->first()) {
            return $deja; // la même demande envoyée deux fois
        }
        if (! self::ouvert($devise)) {
            throw new \DomainException('Les retraits en '.$p['nom'].' sont momentanément fermés.');
        }
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour effectuer un retrait.');
        }
        if ($montant < $p['minimum']) {
            throw new \DomainException('Le retrait minimum est de '.self::nb($p['minimum']).' '.$p['nom'].'.');
        }
        if (! self::adresseValide($devise, $adresse)) {
            throw new \DomainException('Cette adresse n’est pas une adresse '.$d['nom'].' valide. Vérifiez-la.');
        }
        if (self::adresseInterne($devise, $adresse)) {
            throw new \DomainException('Cette adresse appartient à Tchin : indiquez celle de votre propre portefeuille.');
        }
        if ($p['reseau'] === 'bsc') {
            $contrat = Bsc::estContrat($adresse);
            if ($contrat === null) {
                throw new \DomainException(self::MESSAGE_RESEAU);
            }
            if ($contrat) {
                throw new \DomainException('Cette adresse est un contrat, pas un portefeuille : indiquez l’adresse de votre portefeuille BNB.');
            }
        }
        if (! Sceau::compteSain($u->id) || abs(DepotsCrypto::soldeAttendu($u->id, $devise) - (float) $u->fresh()->{$d['colonne']}) >= 0.00001) {
            if (Cache::add('retrait_bloque_'.$u->id.'_'.$devise, 1, now()->addHour())) {
                app(NotificationEquipe::class)->alerte('🚨 Retrait '.$p['nom'].' bloqué — compte #'.$u->id.' : solde '.$u->fresh()->{$d['colonne']}.' ≠ '
                    .DepotsCrypto::soldeAttendu($u->id, $devise).' d’après ses transactions (ou sceau invalide).');
            }
            throw new \DomainException(RetraitsCrypto::MESSAGE_SECURITE);
        }
        if ((float) $u->fresh()->{$d['colonne']} < $montant) {
            throw new \DomainException('Solde '.$p['nom'].' insuffisant.');
        }
        if ((float) $u->fresh()->{$d['colonne']} - DepotsCrypto::enConfirmation($u->id, $devise) < $montant) {
            throw new \DomainException(DepotsCrypto::MESSAGE_CONFIRMATION);
        }
        $xof = (float) (DepotsCrypto::xofPar($devise) ?? 0);
        self::verifierPlafond($u, (int) round($montant * $xof));

        // Le coût du réseau, maintenant ; le client paie celui du devis qu'il a vu s'il couvre le vrai coût.
        $dv = self::devis($devise, $adresse, $montant);
        if ($dv === null) {
            throw new \DomainException(self::MESSAGE_RESEAU);
        }
        $reseau = $dv['frais'];
        if ($reseauVu !== null && $reseauVu > 0) {
            if ($dv['brut'] > $reseauVu + 1e-9) {
                throw new \DomainException('Les frais du réseau viennent d’augmenter (≈ '.self::nb($dv['frais']).' '.$p['nom'].') : vérifiez le montant reçu et recommencez.');
            }
            $reseau = min($reseauVu, $dv['frais']); // plus bas qu'affiché : il reçoit un peu plus
        }
        [$frais, $envoye] = self::calcul($u, $devise, $montant, $reseau);
        if ($envoye < $p['recu_minimum']) {
            throw new \DomainException('Après les frais, l’adresse recevrait moins de '.self::nb($p['recu_minimum']).' '.$p['nom'].' : augmentez le montant.');
        }
        if (($dv['rente'] ?? 0) > 0 && $envoye < $dv['rente']) {
            throw new \DomainException('Cette adresse Solana est neuve : elle doit recevoir au moins '.self::nb($dv['rente']).' SOL (réserve du réseau). Augmentez le montant.');
        }

        // Tchin doit pouvoir payer, en comptant les retraits de cette crypto qui attendent.
        $manque = self::liquiditeManquante($devise, $envoye, $dv);
        if ($manque === null) {
            throw new \DomainException(self::MESSAGE_RESEAU);
        }
        if ($manque !== '') {
            if (Cache::add('retrait_portefeuille_vide_'.$devise, 1, now()->addMinutes(30))) {
                app(NotificationEquipe::class)->alerte('⚠️ Portefeuille '.$p['nom'].' principal à recharger : '.$manque
                    .' (retrait de '.self::nb($montant).' '.$p['nom'].' demandé par le compte #'.$u->id.'). Adresse : '.self::adresse($devise));
            }
            throw new \DomainException('Les retraits en '.$p['nom'].' sont momentanément indisponibles : notre portefeuille est en cours de réapprovisionnement. Réessayez dans quelques minutes.');
        }

        try {
            $r = DB::transaction(function () use ($u, $devise, $d, $p, $montant, $adresse, $cle, $frais, $envoye, $xof, $memo) {
                // Débit atomique : deux demandes en même temps ne peuvent pas dépenser deux fois.
                $pris = User::whereKey($u->id)->where($d['colonne'], '>=', $montant)->decrement($d['colonne'], $montant);
                if (! $pris) {
                    throw new \DomainException('Solde '.$p['nom'].' insuffisant.');
                }
                $jeton = (string) Str::uuid();
                // Au relevé, sans les avis automatiques en FCFA (l'avis part dans la crypto, à la confirmation).
                $tx = Transaction::withoutEvents(fn () => Transaction::create([
                    'user_id'        => $u->id,
                    'type'           => 'payout',
                    'country'        => $u->country,
                    'method'         => $d['methode'],
                    'method_name'    => $d['nom'],
                    'amount'         => (int) round($montant * $xof),
                    'fee'            => (int) round($frais * $xof),
                    'net'            => (int) round($envoye * $xof),
                    'status'         => 'pending',
                    'env'            => 'live',
                    'provider_token' => strtolower($devise).'out_'.$jeton,
                    'credited'       => true,
                    'source'         => 'crypto',
                    'crypto_montant' => $montant,
                    'crypto_devise'  => $devise,
                ]));
                Sceau::sceller($tx->id);

                return RetraitCrypto::create([
                    'jeton' => $jeton, 'user_id' => $u->id, 'transaction_id' => $tx->id, 'cle' => $cle, 'devise' => $devise,
                    'adresse' => $adresse, 'montant' => $montant, 'taux_frais' => self::tauxFrais($u, $devise),
                    'frais' => $frais, 'activation' => 0, 'envoye' => $envoye, 'statut' => 'attente', 'memo' => $memo,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return RetraitCrypto::where('user_id', $u->id)->where('cle', $cle)->firstOrFail();
        }

        app(NotificationEquipe::class)->alerte('💸 Retrait '.$p['nom'].' #'.$r->id.' : '.self::nb($montant).' '.$p['nom'].' du compte #'.$u->id
            .' → '.self::nb($envoye).' '.$p['nom'].' vers '.$adresse);

        self::envoyer($r);

        return $r->fresh();
    }

    /**
     * Ce qui manque au portefeuille pour payer ce retrait et ceux qui attendent : '' si tout
     * va bien, sinon une phrase pour l'équipe ; null si le réseau ne répond pas.
     */
    public static function liquiditeManquante(string $devise, float $envoye, array $dv, int $lignes = 1): ?string
    {
        // $lignes : un multi-envoi en paie plusieurs d'un coup (gaz et signatures de chacune ; USDT : $dv['trx'] = leur énergie à toutes).
        $de = (string) self::adresse($devise);
        $engage = (float) RetraitCrypto::where('devise', $devise)->whereIn('statut', ['attente', 'envoye'])->whereNull('confirme_at')->sum('envoye');
        switch ($devise) {
            case 'USDT':
                $usdt = Tron::soldeJeton($de);
                $trx = Tron::solde($de);
                if ($usdt === null || $trx === null) {
                    return null;
                }
                $besoinUsdt = (int) round(($envoye + $engage) * Tron::USDT_UNITE);
                $besoinTrx = (int) round(($dv['trx'] ?? 14) * Tron::SUN) + self::MARGE_TRX_USDT;
                if ($usdt < $besoinUsdt) {
                    return self::nb($usdt / Tron::USDT_UNITE).' USDT, il en faut '.self::nb($besoinUsdt / Tron::USDT_UNITE);
                }

                return $trx < $besoinTrx ? self::nb($trx / Tron::SUN).' TRX pour l’énergie, il en faut '.self::nb($besoinTrx / Tron::SUN) : '';

            case 'BNB':
                $wei = Bsc::solde($de, 'latest');
                $prix = Bsc::prixGaz();
                if ($wei === null || $prix === null) {
                    return null;
                }
                $n = $lignes + RetraitCrypto::where('devise', 'BNB')->whereIn('statut', ['attente', 'envoye'])->whereNull('confirme_at')->count();
                $besoin = bcadd(Bsc::enWei($envoye + $engage), bcmul($prix, (string) (Bsc::GAZ_VIREMENT * $n)));

                return bccomp($wei, $besoin) < 0 ? self::nb(Bsc::enBnb($wei)).' BNB, il en faut '.self::nb((float) bcdiv($besoin, Bsc::WEI, 6)) : '';

            case 'SOL':
                $lamports = Solana::solde($de, 'confirmed');
                if ($lamports === null) {
                    return null;
                }
                $n = $lignes + RetraitCrypto::where('devise', 'SOL')->whereIn('statut', ['attente', 'envoye'])->whereNull('confirme_at')->count();
                // Le principal garde sa propre réserve de rente.
                $besoin = Solana::enLamports($envoye + $engage) + Solana::FRAIS_SIGNATURE * $n + Solana::renteMinimum();

                return $lamports < $besoin ? self::nb(Solana::enSol($lamports)).' SOL, il en faut '.self::nb(Solana::enSol($besoin)) : '';

            case 'GRAM':
                $e = \App\Support\Ton::etat($de);
                if ($e === null) {
                    return null;
                }
                $n = $lignes + RetraitCrypto::where('devise', 'GRAM')->whereIn('statut', ['attente', 'envoye'])->whereNull('confirme_at')->count();
                $besoin = $envoye + $engage + (self::TON_RESEAU * $n) + self::TON_ACTIVATION + self::TON_RESERVE;
                $solde = (float) bcdiv($e['solde'], '1000000000', 9);

                return $solde < $besoin ? self::nb($solde).' GRAM, il en faut '.self::nb($besoin) : '';
        }

        return null;
    }

    // ------------------------------------------------------------------ L'envoi

    /** Signe et envoie un retrait « attente ». Un seul envoi à la fois par réseau. */
    public static function envoyer(RetraitCrypto $r): string
    {
        $reseau = self::DEVISES[$r->devise]['reseau'] ?? null;
        if (! $reseau) {
            return $r->statut;
        }
        // L'USDT part du même compte TRON que les retraits en TRX : même verrou.
        $verrou = Cache::lock($reseau === 'tron' ? 'crypto_retrait_envoi' : 'crypto_retrait_envoi_'.$reseau, 90);
        if (! $verrou->get()) {
            return $r->statut; // un autre envoi est en cours : la tâche planifiée reprendra
        }
        try {
            $r = RetraitCrypto::find($r->id);
            if (! $r || $r->statut !== 'attente') {
                return $r?->statut ?? 'echoue';
            }

            return match ($reseau) {
                'tron' => self::envoyerUsdt($r),
                'bsc'  => self::envoyerBnb($r),
                'sol'  => self::envoyerSol($r),
                'ton'  => self::envoyerGram($r),
            };
        } catch (\Throwable $e) {
            Log::error('Retrait '.$r->devise.' #'.$r->id.' : '.$e->getMessage());

            return 'attente';
        } finally {
            $verrou->release();
        }
    }

    private static function envoyerUsdt(RetraitCrypto $r): string
    {
        // Une tentative précédente est peut-être partie malgré une réponse perdue.
        if ($r->txid) {
            $info = Tron::infoTransaction($r->txid);
            if ($info === null) {
                return 'attente';
            }
            if (! empty($info['blockNumber'])) {
                $r->update(['statut' => 'envoye', 'envoye_at' => $r->envoye_at ?? now()]);

                return self::verifier($r);
            }
            if ($r->expire_tx_at && now()->lt($r->expire_tx_at->copy()->addSeconds(30))) {
                return 'attente'; // elle peut encore passer : on attend son expiration
            }
        }
        $de = self::adresse('USDT');
        $pem = RetraitsCrypto::clePrincipale();
        if (! $de || ! $pem) {
            $r->update(['erreur' => 'Clé du portefeuille TRON principal absente']);

            return 'attente';
        }
        $tx = Tron::preparerVirementJeton($de, $r->adresse, (int) round((float) $r->envoye * Tron::USDT_UNITE));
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
        foreach ([0, 1] as $v) {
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
        self::alerteRefus($r, trim($code.' '.$message));

        return 'attente';
    }

    private static function envoyerBnb(RetraitCrypto $r): string
    {
        $de = self::adresse('BNB');
        $pem = $de ? Setting::getSecret('crypto_bsc_cle') : null;
        if (! $de || ! $pem) {
            $r->update(['erreur' => 'Clé du portefeuille BNB principal absente']);

            return 'attente';
        }
        // Une tentative précédente a peut-être été reçue malgré une réponse perdue.
        if ($r->txid) {
            $recu = Bsc::recu($r->txid);
            if ($recu === null) {
                return 'attente';
            }
            if ($recu !== []) {
                $r->update(['statut' => 'envoye', 'envoye_at' => $r->envoye_at ?? now()]);

                return self::verifier($r);
            }
            // Pas minée. Jamais rien de nouveau avant 5 minutes : un nœud en retard pourrait ne pas
            // encore montrer son reçu. Son nonce toujours libre : on rediffuse LA MÊME transaction
            // (même hash) ; pris par une autre : elle ne passera jamais, on en fait une nouvelle.
            $mine = Bsc::nonceMine($de);
            if ($mine === null || $r->nonce === null || ! $r->expire_tx_at || now()->lt($r->expire_tx_at)) {
                return 'attente';
            }
            if ($mine <= (int) $r->nonce) {
                if ($r->brut) {
                    Bsc::envoyer($r->brut);
                }
                $r->update(['expire_tx_at' => now()->addMinutes(5)]);

                return 'attente';
            }
            // Le nonce est pris : un dernier regard au reçu avant de faire une nouvelle transaction.
            $encore = Bsc::recu($r->txid);
            if ($encore === null) {
                return 'attente';
            }
            if ($encore !== []) {
                $r->update(['statut' => 'envoye', 'envoye_at' => $r->envoye_at ?? now()]);

                return self::verifier($r);
            }
            Log::warning('Retrait BNB #'.$r->id.' : nonce '.$r->nonce.' pris sans '.$r->txid.', nouvelle transaction.');
        }
        $nonce = Bsc::nonce($de);
        $prix = Bsc::prixGaz();
        if ($nonce === null || $prix === null) {
            return 'attente';
        }
        // Le nonce suivi par Tchin : jamais celui d'un retrait encore en route, ni d'un retrait déjà miné
        // (un nœud en retard peut ne pas les voir — 2 oct. 2026 : les lignes d'un multi-envoi se suivent vite).
        $local = RetraitCrypto::where('devise', 'BNB')->whereKeyNot($r->id)->whereNotNull('nonce')->where('depuis', $de)
            ->where(fn ($q) => $q->whereIn('statut', ['attente', 'envoye'])->orWhere(fn ($q) => $q->where('statut', 'confirme')->where('confirme_at', '>=', now()->subDay())))
            ->max('nonce');
        if ($local !== null) {
            $nonce = max($nonce, (int) $local + 1);
        }
        [$brut, $hash] = Bsc::virementSigne($pem, $r->adresse, Bsc::enWei((float) $r->envoye), $nonce, $prix);
        // Noter le hash et le nonce AVANT d'envoyer.
        $r->update(['txid' => $hash, 'nonce' => $nonce, 'brut' => $brut, 'tentatives' => $r->tentatives + 1, 'depuis' => $de, 'expire_tx_at' => now()->addMinutes(5)]);
        [$ok, , $message, $refuse] = Bsc::envoyer($brut);
        if ($ok) {
            $r->update(['statut' => 'envoye', 'envoye_at' => now(), 'erreur' => null]);

            return 'envoye';
        }
        if ($refuse) {
            // Refusée par le nœud : rien n'est parti.
            $r->update(['txid' => null, 'nonce' => null, 'brut' => null, 'expire_tx_at' => null, 'erreur' => mb_substr((string) $message, 0, 250)]);
            self::alerteRefus($r, (string) $message);
        }

        return 'attente'; // sans réponse : le reçu dira si elle est partie
    }

    private static function envoyerSol(RetraitCrypto $r): string
    {
        $de = self::adresse('SOL');
        $secret = $de ? self::secretSol() : null;
        if (! $de || ! $secret) {
            $r->update(['erreur' => 'Clé du portefeuille Solana principal absente']);

            return 'attente';
        }
        // Une tentative précédente est peut-être passée malgré une réponse perdue.
        if ($r->txid) {
            $etat = Solana::etatSignature($r->txid);
            if ($etat === null) {
                return 'attente';
            }
            if ($etat !== 'inconnue') {
                $r->update(['statut' => 'envoye', 'envoye_at' => $r->envoye_at ?? now()]);

                return self::verifier($r);
            }
            // Inconnue : tant que sa durée de validité court, elle peut encore passer — on la
            // rediffuse À L'IDENTIQUE (même signature) ; jamais rien de nouveau avant 3 minutes.
            $h = Solana::hauteurBloc();
            if ($h === null || $r->hauteur_max === null || $h <= (int) $r->hauteur_max || ! $r->expire_tx_at || now()->lt($r->expire_tx_at)) {
                if ($r->brut && $h !== null && $r->hauteur_max !== null && $h <= (int) $r->hauteur_max) {
                    Solana::envoyerBrut($r->brut);
                }

                return 'attente';
            }
        }
        $prep = Solana::preparerVirement($secret, $r->adresse, Solana::enLamports((float) $r->envoye));
        sodium_memzero($secret);
        if (! $prep) {
            $r->update(['tentatives' => $r->tentatives + 1, 'erreur' => 'Le réseau n’a pas donné de bloc récent']);

            return 'attente';
        }
        [$brut, $signature, $hauteur] = $prep;
        // Noter la signature et sa limite de validité AVANT d'envoyer.
        $r->update(['txid' => $signature, 'hauteur_max' => $hauteur, 'brut' => $brut, 'tentatives' => $r->tentatives + 1, 'depuis' => $de, 'expire_tx_at' => now()->addMinutes(3)]);
        [$ok, $message, $refuse] = Solana::envoyerBrut($brut);
        if ($ok) {
            $r->update(['statut' => 'envoye', 'envoye_at' => now(), 'erreur' => null]);

            return 'envoye';
        }
        if ($refuse) {
            $r->update(['txid' => null, 'hauteur_max' => null, 'brut' => null, 'expire_tx_at' => null, 'erreur' => mb_substr((string) $message, 0, 250)]);
            self::alerteRefus($r, (string) $message);
        }

        return 'attente';
    }

    /**
     * GRAM (17 oct. 2026). Le portefeuille numérote ses virements (seqno) : un message signé
     * pour le numéro N ne passe qu'une fois, et seulement avant son heure limite (2 min).
     * On note le numéro et le message AVANT d'envoyer ; tant qu'il peut encore passer, on le
     * rediffuse à l'identique ; un seul retrait GRAM en route à la fois (le suivant attend).
     */
    private static function envoyerGram(RetraitCrypto $r): string
    {
        $de = self::adresse('GRAM');
        $cle = $de ? self::cleTon(true) : null;
        if (! $de || ! $cle) {
            $r->update(['erreur' => 'Clé du portefeuille GRAM principal absente ou ne correspondant pas à son adresse']);

            return 'attente';
        }
        if (RetraitCrypto::where('devise', 'GRAM')->where('statut', 'envoye')->where('id', '!=', $r->id)->exists()) {
            return 'attente';
        }
        $e = \App\Support\Ton::etat($de);
        if ($e === null) {
            return 'attente';
        }
        // Une tentative précédente : partie (le numéro a avancé), encore valable, ou expirée sans passer.
        if ($r->txid && $r->nonce !== null) {
            if ($e['seqno'] > (int) $r->nonce) {
                $r->update(['statut' => 'envoye', 'envoye_at' => $r->envoye_at ?? now()]);

                return self::verifier($r);
            }
            if ($r->expire_tx_at && now()->lt($r->expire_tx_at->copy()->addSeconds(20))) {
                if ($r->brut) {
                    \App\Support\Ton::envoyer($r->brut);
                }

                return 'attente';
            }
        }
        $nano = bcmul(number_format((float) $r->envoye, 9, '.', ''), '1000000000', 0);
        $boc = \App\Support\Ton::virement($cle, $e['seqno'], $e['actif'], $r->adresse, $nano, $r->memo ?: null, 120);
        // Noter le numéro et le message signé AVANT d'envoyer.
        $r->update(['txid' => 'seqno:'.$e['seqno'], 'nonce' => $e['seqno'], 'brut' => $boc, 'depuis' => $de,
            'tentatives' => $r->tentatives + 1, 'expire_tx_at' => now()->addSeconds(120)]);
        $refus = \App\Support\Ton::envoyer($boc);
        if ($refus === null) {
            $r->update(['statut' => 'envoye', 'envoye_at' => now(), 'erreur' => null]);

            return 'envoye';
        }
        $r->update(['txid' => null, 'nonce' => null, 'brut' => null, 'expire_tx_at' => null, 'erreur' => mb_substr($refus, 0, 250)]);
        self::alerteRefus($r, $refus);

        return 'attente';
    }

    /**
     * GRAM : le virement du retrait dans les transactions du principal. [hash, frais, sortie vers
     * l'adresse ?] ; [] si le numéro n'a pas encore avancé ; null si le réseau ne répond pas.
     */
    private static function transactionGram(RetraitCrypto $r): ?array
    {
        $de = (string) ($r->depuis ?: DepotsTon::principal());
        $e = \App\Support\Ton::etat($de);
        if ($e === null) {
            return null;
        }
        if ($e['seqno'] <= (int) $r->nonce) {
            return [];
        }
        try {
            $liste = \Illuminate\Support\Facades\Http::timeout(15)->acceptJson()
                ->get(\App\Support\Ton::API3.'/transactions', ['account' => $de, 'limit' => 30, 'sort' => 'desc'])->json('transactions');
        } catch (\Throwable) {
            return null;
        }
        if (! is_array($liste)) {
            return null;
        }
        $depuis = ($r->envoye_at ?? $r->updated_at)->copy()->subMinutes(3)->timestamp;
        foreach (array_reverse($liste) as $t) {
            $in = $t['in_msg'] ?? null;
            // Nos retraits : les seuls messages EXTERNES reçus par le principal (les dépôts sont internes).
            if (! $in || ! empty($in['source']) || (int) ($t['now'] ?? 0) < $depuis) {
                continue;
            }
            $hash = bin2hex((string) base64_decode((string) $t['hash'], true));
            if (RetraitCrypto::where('devise', 'GRAM')->where('txid', $hash)->where('id', '!=', $r->id)->exists()) {
                continue; // déjà celle d'un autre retrait
            }
            $sortie = false;
            foreach ($t['out_msgs'] ?? [] as $o) {
                if (\App\Support\Ton::memeAdresse((string) ($o['destination'] ?? ''), $r->adresse)) {
                    $sortie = true;
                }
            }

            return [$hash, (float) bcdiv((string) ($t['total_fees'] ?? '0'), '1000000000', 9), $sortie];
        }

        return null; // le numéro a avancé mais la transaction n'est pas encore lisible
    }

    private static function alerteRefus(RetraitCrypto $r, string $message): void
    {
        Log::warning('Retrait '.$r->devise.' #'.$r->id.' refusé par le réseau : '.$message);
        if (Cache::add('retrait_refuse_'.$r->devise.'_'.md5($message), 1, now()->addMinutes(30))) {
            app(NotificationEquipe::class)->alerte('⚠️ Retrait '.$r->devise.' #'.$r->id.' refusé par le réseau ('.self::nb((float) $r->envoye).' '.$r->devise.') : '
                .mb_substr($message, 0, 200).'. Il repartira tout seul.');
        }
    }

    /** Un retrait parti : réussi dans un bloc ? échoué ? toujours en route ? */
    public static function verifier(RetraitCrypto $r): string
    {
        $r = RetraitCrypto::find($r->id);
        if (! $r || $r->statut !== 'envoye' || ! $r->txid) {
            return $r?->statut ?? 'echoue';
        }
        switch (self::DEVISES[$r->devise]['reseau'] ?? '') {
            case 'tron':
                $info = Tron::infoTransaction($r->txid);
                if ($info === null) {
                    return 'envoye';
                }
                if (! empty($info['blockNumber'])) {
                    // Un appel de contrat peut échouer DANS le bloc (énergie, refus du contrat) : l'USDT n'a pas bougé.
                    if (($info['result'] ?? '') === 'FAILED' || ($info['receipt']['result'] ?? 'SUCCESS') !== 'SUCCESS') {
                        self::rembourser($r, 'refusé par le réseau TRON ('.($info['receipt']['result'] ?? 'FAILED').')');

                        return 'echoue';
                    }
                    self::confirmer($r, isset($info['fee']) ? (int) $info['fee'] / Tron::SUN : 0.0);

                    return 'confirme';
                }
                if ($r->expire_tx_at && now()->gt($r->expire_tx_at->copy()->addSeconds(30))) {
                    $r->update(['statut' => 'attente']);
                    Log::warning('Retrait USDT #'.$r->id.' : '.$r->txid.' jamais inclus, renvoi.');
                }
                break;

            case 'bsc':
                $recu = Bsc::recu($r->txid);
                if ($recu === null) {
                    return 'envoye';
                }
                if ($recu !== []) {
                    [, $statut, $fraisWei] = $recu;
                    if ($statut !== 1) {
                        self::rembourser($r, 'refusé par BNB Chain (transaction échouée)');

                        return 'echoue';
                    }
                    self::confirmer($r, Bsc::enBnb((string) $fraisWei));

                    return 'confirme';
                }
                // Pas minée : son nonce pris par une autre transaction → elle ne passera jamais, on la refait.
                $de = (string) ($r->depuis ?: self::adresse('BNB'));
                $mine = $de ? Bsc::nonceMine($de) : null;
                if ($mine !== null && $r->nonce !== null && $mine > (int) $r->nonce && $r->expire_tx_at && now()->gt($r->expire_tx_at) && Bsc::recu($r->txid) === []) {
                    $r->update(['statut' => 'attente']);
                    Log::warning('Retrait BNB #'.$r->id.' : nonce '.$r->nonce.' pris sans '.$r->txid.', renvoi.');
                } elseif ($r->envoye_at && $r->envoye_at->lt(now()->subMinutes(self::ALERTE_BNB_MINUTES))
                    && Cache::add('retrait_bnb_lent_'.$r->id, 1, now()->addHours(6))) {
                    app(NotificationEquipe::class)->alerte('⏳ Retrait BNB #'.$r->id.' envoyé il y a plus de '.self::ALERTE_BNB_MINUTES.' min, toujours pas miné : https://bscscan.com/tx/'.$r->txid);
                }
                break;

            case 'ton':
                $t = self::transactionGram($r);
                if ($t === null) {
                    return 'envoye';
                }
                if ($t === []) {
                    // Pas encore passé : à l'heure limite dépassée, il ne passera plus, on le refait.
                    if ($r->expire_tx_at && now()->gt($r->expire_tx_at->copy()->addSeconds(30))) {
                        $r->update(['statut' => 'attente']);
                        Log::warning('Retrait GRAM #'.$r->id.' : numéro '.$r->nonce.' jamais passé, renvoi.');
                    }
                    break;
                }
                [$hash, $fraisReseau, $sortie] = $t;
                $r->update(['txid' => $hash]);
                if (! $sortie) {
                    // Le portefeuille a accepté le message mais n'a rien envoyé (solde, adresse) : rien n'est parti.
                    self::rembourser($r, 'refusé par le réseau TON (aucun virement sorti)');

                    return 'echoue';
                }
                self::confirmer($r, $fraisReseau);

                return 'confirme';

            case 'sol':
                $etat = Solana::etatSignature($r->txid);
                if ($etat === null) {
                    return 'envoye';
                }
                if ($etat === 'echouee') {
                    self::rembourser($r, 'refusé par Solana (transaction échouée)');

                    return 'echoue';
                }
                if ($etat === 'finalisee' || $etat === 'confirmee') {
                    self::confirmer($r, Solana::FRAIS_SIGNATURE / Solana::LAMPORTS);

                    return 'confirme';
                }
                // Inconnue et plus valable : elle ne passera plus, on la refait.
                $h = Solana::hauteurBloc();
                if ($h !== null && $r->hauteur_max !== null && $h > (int) $r->hauteur_max && $r->expire_tx_at && now()->gt($r->expire_tx_at) && Solana::etatSignature($r->txid) === 'inconnue') {
                    $r->update(['statut' => 'attente']);
                    Log::warning('Retrait SOL #'.$r->id.' : '.$r->txid.' expirée sans passer, renvoi.');
                }
                break;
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
                ->update(['statut' => 'confirme', 'confirme_at' => now(), 'frais_reseau' => round($fraisReseau, 6)]);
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
            self::webhookApi($r);
        }
        if (! $fait || EnvoisMultiples::enCours($r->lot_id)) {
            return; // pendant un multi-envoi : un seul avis, à la fin du lot
        }
        try {
            $nom = self::DEVISES[$r->devise]['nom'];
            $texte = self::nb((float) $r->envoye)."\u{00A0}".$nom.' envoyés sur '.RetraitsCrypto::court($r->adresse).'.';
            Avis::envoyer($r->user, new Avis('retrait', 'Retrait de '.$nom.' envoyé', $texte, null, '-', route('dashboard')));
        } catch (\Throwable $e) {
            Log::warning('Avis retrait '.$r->devise.' : '.$e->getMessage());
        }
    }

    /** Un retrait demandé par l'API (2 oct. 2026) : le marchand est prévenu (webhook de décaissement). */
    public static function webhookApi(RetraitCrypto $r): void
    {
        try {
            $tx = $r->transaction_id ? Transaction::find($r->transaction_id) : null;
            if ($tx && $tx->api_app_id) {
                Payments::webhookPayout($tx);
            }
        } catch (\Throwable $e) {
            Log::warning('Webhook retrait crypto API #'.$r->id.' : '.$e->getMessage());
        }
    }

    /** Rend la crypto au client : seulement quand on est SÛR que rien n'est parti. */
    public static function rembourser(RetraitCrypto $r, string $raison): bool
    {
        $colonne = DepotsCrypto::DEVISES[$r->devise]['colonne'] ?? null;
        if (! $colonne || ! isset(self::DEVISES[$r->devise])) {
            return false;
        }
        $fait = DB::transaction(function () use ($r, $raison, $colonne) {
            $pris = RetraitCrypto::whereKey($r->id)->whereIn('statut', ['attente', 'envoye'])
                ->update(['statut' => 'echoue', 'erreur' => mb_substr($raison, 0, 250)]);
            if (! $pris) {
                return false;
            }
            User::whereKey($r->user_id)->increment($colonne, (float) $r->montant);
            if ($r->transaction_id) {
                Transaction::whereKey($r->transaction_id)->update(['status' => 'failed']);
                Sceau::sceller($r->transaction_id);
            }

            return true;
        });
        if ($fait) {
            self::webhookApi($r);
            $nom = self::DEVISES[$r->devise]['nom'];
            if (! EnvoisMultiples::enCours($r->lot_id)) {
                try {
                    Avis::envoyer($r->user, new Avis('retrait', 'Retrait de '.$nom.' annulé',
                        self::nb((float) $r->montant)."\u{00A0}".$nom.' rendus sur votre solde crypto.', null, '+', route('dashboard')));
                } catch (\Throwable) {
                }
            }
            app(NotificationEquipe::class)->alerte('↩️ Retrait '.$nom.' #'.$r->id.' remboursé ('.self::nb((float) $r->montant).' '.$nom.', compte #'.$r->user_id.') : '.$raison);
        }

        return $fait;
    }

    // ------------------------------------------------------------------ La tâche planifiée

    /** Une passe : confirmer ce qui est parti, envoyer ce qui attend, rembourser ce qui n'a pas pu partir en 24 h. */
    public static function traiter(): array
    {
        $bilan = ['envoyes' => 0, 'confirmes' => 0, 'rembourses' => 0];
        $devises = array_keys(self::DEVISES);
        foreach (RetraitCrypto::whereIn('devise', $devises)->where('statut', 'envoye')->orderBy('id')->limit(50)->get() as $r) {
            self::verifier($r) === 'confirme' && $bilan['confirmes']++;
        }
        // Les lignes d'un multi-envoi en cours partent à leur tour (EnvoisMultiples).
        $lotsFinis = \App\Models\EnvoiMultiple::where('statut', 'termine')->select('id');
        foreach (RetraitCrypto::whereIn('devise', $devises)->where('statut', 'attente')->where(fn ($q) => $q->whereNull('lot_id')->orWhereIn('lot_id', $lotsFinis))
            ->orderBy('id')->limit(20)->get() as $r) {
            if ($r->created_at->lt(now()->subDay()) && self::jamaisParti($r)) {
                self::rembourser($r, 'pas pu partir en 24 heures') && $bilan['rembourses']++;

                continue;
            }
            self::envoyer($r) === 'envoye' && $bilan['envoyes']++;
        }

        return $bilan;
    }

    /** Aucune transaction de ce retrait n'est partie, ni ne peut encore partir ? */
    private static function jamaisParti(RetraitCrypto $r): bool
    {
        if (! $r->txid) {
            return true;
        }

        return match (self::DEVISES[$r->devise]['reseau'] ?? '') {
            'tron'  => Tron::infoTransaction($r->txid) === [] && $r->expire_tx_at && now()->gt($r->expire_tx_at->copy()->addMinutes(2)),
            'bsc'   => $r->expire_tx_at && now()->gt($r->expire_tx_at) && Bsc::recu($r->txid) === [] && ($m = Bsc::nonceMine((string) $r->depuis)) !== null && $r->nonce !== null && $m > (int) $r->nonce,
            'sol'   => $r->expire_tx_at && now()->gt($r->expire_tx_at) && Solana::etatSignature($r->txid) === 'inconnue' && ($h = Solana::hauteurBloc()) !== null && $r->hauteur_max !== null && $h > (int) $r->hauteur_max,
            'ton'   => $r->expire_tx_at && now()->gt($r->expire_tx_at->copy()->addMinutes(1)) && ($e = \App\Support\Ton::etat((string) $r->depuis)) !== null && $e['seqno'] <= (int) $r->nonce,
            default => false,
        };
    }

    // ------------------------------------------------------------------ Pour la fenêtre

    public static function etat(RetraitCrypto $r): array
    {
        $parti = in_array($r->statut, ['envoye', 'confirme'], true);
        $lien = self::DEVISES[$r->devise]['lien'] ?? null;

        return [
            'jeton'   => $r->jeton,
            'devise'  => $r->devise,
            'statut'  => $r->statut,
            'montant' => (float) $r->montant,
            'envoye'  => (float) $r->envoye,
            'adresse' => $r->adresse,
            'txid'    => $parti && ! str_starts_with((string) $r->txid, 'seqno:') ? $r->txid : null,
            'lien'    => $parti && $r->txid && $lien && ! str_starts_with((string) $r->txid, 'seqno:') ? $lien.$r->txid : null,
        ];
    }

    /** Les dernières adresses où ce client a bien reçu cette crypto. */
    public static function adressesRecentes(int $userId, string $devise): array
    {
        return RetraitCrypto::where('user_id', $userId)->where('devise', $devise)->where('statut', 'confirme')->latest('id')->limit(20)
            ->pluck('adresse')->unique()->take(3)->values()->all();
    }

    private static function nb(float $n): string
    {
        return rtrim(rtrim(number_format($n, 6, ',', "\u{202F}"), '0'), ',');
    }
}
