<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\LienRetrait;
use App\Models\RetraitArgent;
use App\Models\RetraitCrypto;
use App\Models\User;
use App\Support\Pays;
use App\Support\PortefeuillesTest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Les liens de retrait (18 oct. 2026, demandé) : le marchand choisit Mobile Money (le solde d'un
 * pays + un montant en F) ou crypto (une devise + un montant), l'e-mail du bénéficiaire, test ou
 * réel ; le lien part par e-mail. Le bénéficiaire ouvre la page, choisit où recevoir (pays, réseau,
 * numéro ; ou son adresse crypto) et lance : c'est un VRAI retrait du marchand, par les mêmes
 * chemins que son tableau de bord (RetraitsArgent : frais pris dans le montant, transfert entre
 * pays chez Tchin et PayDunya si le pays diffère ; RetraitsChaines : 1 % + réseau).
 *
 * Le solde n'est pas bloqué à la création : il est vérifié à la création ET au retrait (le
 * bénéficiaire voit un message clair si le marchand n'a plus de quoi payer).
 * Mode test (PayDunya n'en a pas) : tout se déroule, rien n'est débité ni envoyé.
 * Un lien ne sert qu'UNE fois (passage atomique ouvert → en_cours).
 */
class LiensRetrait
{
    public const MOYENS = ['momo', 'crypto'];

    public static function cryptos(): array
    {
        return array_keys(DepotsCrypto::DEVISES);
    }

    /** Le minimum de retrait d'une crypto (TRX passe par RetraitsCrypto, les autres par RetraitsChaines). */
    public static function minimum(string $devise): float
    {
        return $devise === 'TRX' ? (float) RetraitsCrypto::MINIMUM : (float) (RetraitsChaines::DEVISES[$devise]['minimum'] ?? 0);
    }

    /** Le taux de frais Tchin d'un retrait crypto. */
    public static function tauxCrypto(User $u, string $devise): float
    {
        return $devise === 'TRX' ? (float) RetraitsCrypto::tauxFrais($u) : (float) RetraitsChaines::tauxFrais($u, $devise);
    }

    /** Le solde du marchand pour ce lien : F du pays (momo) ou crypto. */
    public static function solde(User $u, string $moyen, ?string $pays, ?string $devise): float
    {
        if ($moyen === 'momo') {
            return (float) (CountryBalance::where('user_id', $u->id)->where('country', strtoupper((string) $pays))->value('balance') ?? 0);
        }
        $col = DepotsCrypto::DEVISES[$devise]['colonne'] ?? null;

        return $col ? (float) (User::whereKey($u->id)->value($col) ?? 0) : 0.0;
    }

    /** Les soldes du marchand, pour le formulaire de création. */
    public static function soldes(User $u): array
    {
        $pays = Pays::pour($u)->map(fn ($p) => [
            'code' => $p['code'], 'nom' => $p['code'] === 'BF' ? 'Burkina' : $p['name'],
            'drapeau' => asset('images/country/'.$p['flag']), 'solde' => self::solde($u, 'momo', $p['code'], null),
        ])->values()->all();
        $cryptos = collect(self::cryptos())->map(fn ($d) => [
            'code' => $d, 'nom' => DepotsCrypto::DEVISES[$d]['nom'], 'logo' => DepotsCrypto::logo($d),
            'solde' => self::solde($u, 'crypto', null, $d), 'minimum' => self::minimum($d),
        ])->values()->all();

        return ['pays' => $pays, 'cryptos' => $cryptos];
    }

    /** Créer (ou modifier, si $lien est donné et encore ouvert) un lien. Lève \DomainException. */
    public static function enregistrer(User $u, array $d, ?LienRetrait $lien = null): LienRetrait
    {
        $moyen = (string) $d['moyen'];
        $pays = $moyen === 'momo' ? strtoupper((string) $d['pays']) : null;
        $devise = $moyen === 'crypto' ? strtoupper((string) $d['devise']) : null;
        $montant = $moyen !== 'crypto' ? (float) (int) $d['montant'] : round((float) $d['montant'], 6);
        $env = $d['env'] === 'live' ? 'live' : 'sandbox';

        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour créer un lien de retrait.');
        }
        if ($lien && $lien->statut !== 'ouvert') {
            throw new \DomainException('Ce lien a déjà été utilisé : il ne peut plus être modifié.');
        }
        if ($moyen === 'choix') {
            // « Recevoir » au choix du client (API, 19 oct. 2026) : un montant en F CFA, le moyen choisi dans la feuille.
            if ($montant < RetraitsArgent::MINIMUM || $montant > RetraitsArgent::MAXIMUM) {
                throw new \DomainException('Le montant doit être entre '.number_format(RetraitsArgent::MINIMUM, 0, ',', ' ').' et '.number_format(RetraitsArgent::MAXIMUM, 0, ',', ' ').' F.');
            }
            if ($env === 'live') {
                $cfa = (int) CountryBalance::where('user_id', $u->id)->whereIn('country', Pays::codes())->sum('balance');
                $crypto = collect(self::cryptos())->map(fn ($c) => self::solde($u, 'crypto', null, $c) * (float) (DepotsCrypto::xofPar($c) ?? 0))->max();
                if ($cfa < $montant && $crypto < $montant) {
                    throw new \DomainException('Votre solde ne couvre pas ce montant.');
                }
            }
        } elseif ($moyen === 'momo') {
            if (! Pays::actif($pays)) {
                throw new \DomainException('Pays non pris en charge.');
            }
            if ($montant < RetraitsArgent::MINIMUM || $montant > RetraitsArgent::MAXIMUM) {
                throw new \DomainException('Le montant doit être entre '.number_format(RetraitsArgent::MINIMUM, 0, ',', ' ').' et '.number_format(RetraitsArgent::MAXIMUM, 0, ',', ' ').' F.');
            }
        } else {
            if (! isset(DepotsCrypto::DEVISES[$devise])) {
                throw new \DomainException('Crypto inconnue.');
            }
            $min = self::minimum($devise);
            if ($montant <= 0 || $montant < $min) {
                throw new \DomainException('Le minimum est de '.rtrim(rtrim(number_format($min, 6, ',', ' '), '0'), ',').' '.$devise.'.');
            }
        }
        // Le solde doit couvrir le lien (en réel) ; en test on le dit seulement s'il manque.
        if ($moyen !== 'choix' && $env === 'live' && self::solde($u, $moyen, $pays, $devise) + 1e-9 < $montant) {
            throw new \DomainException('Votre solde '.($moyen === 'momo' ? Pays::actifs()->firstWhere('code', $pays)['name'] ?? $pays : $devise).' ne couvre pas ce montant.');
        }

        $valeurs = [
            'moyen' => $moyen, 'pays' => $pays, 'devise' => $devise, 'montant' => $montant,
            'email' => mb_strtolower(trim((string) ($d['email'] ?? ''))) ?: null, 'message' => trim((string) ($d['message'] ?? '')) ?: null, 'env' => $env,
        ];
        // Créé par l'API (19 oct. 2026) : l'application, le callback_url et la référence du marchand.
        // Le lien : titre, description, image (une nouvelle image remplace l'ancienne).
        foreach (['titre', 'description'] as $c) {
            if (array_key_exists($c, $d)) {
                $valeurs[$c] = trim((string) $d[$c]) ?: null;
            }
        }
        if (! empty($d['image'])) {
            if ($lien && $lien->image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($lien->image);
            }
            $valeurs['image'] = $d['image'];
        }
        foreach (['api_app_id', 'callback_url', 'external_ref'] as $c) {
            if (array_key_exists($c, $d)) {
                $valeurs[$c] = $d[$c];
            }
        }
        $changeEmail = ! $lien || $lien->email !== $valeurs['email'];
        if ($lien) {
            $lien->update($valeurs);
        } else {
            do {
                $token = Str::lower(Str::random(14));
            } while (LienRetrait::where('token', $token)->exists());
            $lien = LienRetrait::create($valeurs + ['user_id' => $u->id, 'token' => $token, 'statut' => 'ouvert']);
        }
        if ($changeEmail && $lien->email) {
            self::envoyer($lien);
        }

        return $lien->fresh();
    }

    /** L'e-mail au bénéficiaire (création, changement d'adresse, « renvoyer »). */
    public static function envoyer(LienRetrait $l): bool
    {
        try {
            Mail::to($l->email)->send(new \App\Mail\LienRetraitMail($l));
            $l->forceFill(['envoye_le' => now()])->save();

            return true;
        } catch (\Throwable $e) {
            Log::warning('Lien de retrait #'.$l->id.' : e-mail non parti : '.$e->getMessage());

            return false;
        }
    }

    public static function annuler(LienRetrait $l): void
    {
        if (! LienRetrait::whereKey($l->id)->where('statut', 'ouvert')->update(['statut' => 'annule'])) {
            throw new \DomainException('Ce lien a déjà été utilisé.');
        }
        self::notifier($l->fresh());
    }

    /** Le statut pour l'API : open, processing, completed, failed, cancelled. */
    public static function statutApi(string $statut): string
    {
        return ['ouvert' => 'open', 'en_cours' => 'processing', 'paye' => 'completed', 'echoue' => 'failed', 'annule' => 'cancelled'][$statut] ?? $statut;
    }

    /** Le webhook du marchand (lien créé par l'API), une fois par état. */
    public static function notifier(LienRetrait $l): void
    {
        if (! $l->api_app_id || $l->statut === 'ouvert' || $l->notifie === $l->statut) {
            return;
        }
        if (! LienRetrait::whereKey($l->id)->where(fn ($q) => $q->whereNull('notifie')->orWhere('notifie', '!=', $l->statut))->update(['notifie' => $l->statut])) {
            return;
        }
        try {
            Payments::webhookLienRetrait($l);
        } catch (\Throwable $e) {
            Log::warning('Webhook lien de retrait #'.$l->id.' : '.$e->getMessage());
        }
    }

    /**
     * Le bénéficiaire retire. $d : momo → pays, methode, telephone ; crypto → adresse (+ memo GRAM).
     * Lève \DomainException (message pour le bénéficiaire) ; le lien redevient alors ouvert.
     */
    public static function retirer(LienRetrait $l, array $d): LienRetrait
    {
        // Un seul retrait par lien, même avec deux clics ou deux appareils.
        if (! LienRetrait::whereKey($l->id)->where('statut', 'ouvert')->update(['statut' => 'en_cours'])) {
            throw new \DomainException($l->fresh()->statut === 'annule' ? 'Ce lien a été annulé par le marchand.' : 'Ce lien a déjà été utilisé.');
        }
        $l->refresh();
        $u = $l->user;

        try {
            if ($l->moyen === 'choix') {
                VersementsChoix::retirer($l, $d);
                self::notifier($l->fresh());

                return $l->fresh();
            }
            if ($l->moyen === 'momo') {
                $reception = strtoupper((string) $d['pays']);
                if (! Pays::actif($reception)) {
                    throw new \DomainException('Pays non pris en charge.');
                }
                $benef = ['pays' => $reception, 'methode' => (string) $d['methode'], 'telephone' => (string) $d['telephone']];
                if ($l->test()) {
                    return self::finirTest($l, $benef, self::devisArgent($u, $l, $reception, (string) $d['methode']));
                }
                $r = RetraitsArgent::demander($u, [
                    'source' => $l->pays, 'reception' => $reception, 'methode' => $benef['methode'],
                    'telephone' => $benef['telephone'], 'montant' => (int) $l->montant, 'cle' => 'lien_'.$l->token,
                ]);
                $l->update(['beneficiaire' => $benef + ['telephone' => $r->telephone], 'reference' => $r->jeton, 'frais' => (float) $r->frais, 'net' => (float) $r->net]);
            } else {
                $adresse = trim((string) $d['adresse']);
                $benef = ['adresse' => $adresse] + (! empty($d['memo']) ? ['memo' => mb_substr((string) $d['memo'], 0, 120)] : []);
                if ($l->test()) {
                    if (! RetraitsChaines::adresseValide($l->devise === 'TRX' ? 'USDT' : $l->devise, $adresse)) {
                        throw new \DomainException('Cette adresse n’est pas une adresse '.DepotsCrypto::DEVISES[$l->devise]['nom'].' valide.');
                    }
                    $frais = round((float) $l->montant * self::tauxCrypto($u, $l->devise), 6);
                    $net = round((float) $l->montant - $frais, 6);

                    return self::finirTest($l, $benef, ['frais' => $frais, 'net' => $net]);
                }
                if (PortefeuillesTest::estTest($adresse)) {
                    throw new \DomainException('Cette adresse est une adresse de test : indiquez celle de votre propre portefeuille.');
                }
                $r = $l->devise === 'TRX'
                    ? RetraitsCrypto::demander($u, (float) $l->montant, $adresse, 'lien_'.$l->token)
                    : RetraitsChaines::demander($u, $l->devise, (float) $l->montant, $adresse, 'lien_'.$l->token, null, $benef['memo'] ?? null);
                $l->update(['beneficiaire' => $benef, 'reference' => (string) $r->id, 'frais' => (float) $r->frais, 'net' => (float) ($r->envoye ?? 0)]);
            }
            self::notifier($l->fresh());
        } catch (\DomainException $e) {
            // Rien n'est parti : le lien redevient utilisable.
            LienRetrait::whereKey($l->id)->where('statut', 'en_cours')->whereNull('reference')->update(['statut' => 'ouvert']);
            throw new \DomainException(self::pourBeneficiaire($e->getMessage()));
        }

        return $l->fresh();
    }

    /** Le devis Mobile Money (frais pris dans le montant), comme RetraitsArgent::demander. */
    public static function devisArgent(User $u, LienRetrait $l, string $reception, string $methode): array
    {
        $montant = (int) $l->montant;
        $ft = RetraitsArgent::fraisTransfert($l->pays, $reception, $montant);
        $frais = $ft + RetraitsArgent::frais($montant - $ft, RetraitsArgent::tauxFrais($u, $reception, $methode));

        return ['frais' => $frais, 'net' => $montant - $frais];
    }

    /** Mode test : tout est noté, rien n'est débité ni envoyé. */
    public static function finirTest(LienRetrait $l, array $benef, array $devis): LienRetrait
    {
        $l->update(['beneficiaire' => $benef, 'reference' => 'test_'.Str::lower(Str::random(12)), 'frais' => $devis['frais'], 'net' => $devis['net'], 'statut' => 'paye', 'retire_le' => now()]);
        self::notifier($l->fresh());

        return $l->fresh();
    }

    /** Où en est le retrait (pour la page et la liste du marchand) ; met le lien à jour. */
    public static function suivre(LienRetrait $l): LienRetrait
    {
        if ($l->statut !== 'en_cours' || ! $l->reference) {
            return $l;
        }
        if ($l->moyen === 'momo' || ($l->moyen === 'choix' && ($l->beneficiaire['moyen'] ?? null) === 'momo')) {
            $s = RetraitArgent::where('jeton', $l->reference)->first(['statut', 'motif']);
            if ($s && $s->statut === 'reussi') {
                $l->update(['statut' => 'paye', 'retire_le' => now()]);
            } elseif ($s && $s->statut === 'echoue') {
                $l->update(['statut' => 'echoue', 'motif' => $s->motif]);
            }
        } else {
            $s = RetraitCrypto::whereKey((int) $l->reference)->first(['statut', 'erreur']);
            if ($s && $s->statut === 'confirme') {
                $l->update(['statut' => 'paye', 'retire_le' => now()]);
            } elseif ($s && in_array($s->statut, ['echoue', 'rembourse'], true)) {
                $l->update(['statut' => 'echoue', 'motif' => $s->erreur]);
            }
        }
        self::notifier($l->fresh());

        return $l->fresh();
    }

    /** Les messages du retrait du tableau de bord, dits au bénéficiaire. */
    protected static function pourBeneficiaire(string $m): string
    {
        if (str_contains($m, 'Solde insuffisant') || str_contains($m, 'solde')) {
            return 'Le marchand n’a plus assez de solde pour ce retrait. Prévenez-le.';
        }
        if (str_contains($m, 'compte doit être vérifié')) {
            return 'Le compte du marchand n’est pas vérifié : ce retrait est impossible pour le moment.';
        }

        return $m;
    }
}
