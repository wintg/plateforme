<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\LienRetrait;
use App\Models\User;
use App\Support\NumerosMobile;
use App\Support\Pays;
use App\Support\PortefeuillesTest;

/**
 * « Recevoir » par l'API, au choix du client (19 oct. 2026) : le marchand donne un montant en F CFA ;
 * dans la feuille, le client choisit Mobile Money (pays, réseau, numéro) ou crypto (sa crypto, son adresse).
 *
 *  - Mobile Money : versé depuis le solde du pays de réception ; s'il ne suffit pas, les autres soldes de la
 *    même zone le complètent (Deplacements : entre soldes, puis chez PayDunya), puis RetraitsArgent.
 *  - Crypto : le montant converti au cours du jour, pris sur le solde de CETTE crypto du marchand ;
 *    pas assez = refusé.
 *  - Les frais : selon le réglage de l'application (retrait_frais_destinataire) ; à la charge du
 *    marchand, le client reçoit exactement le montant et le marchand paie le montant + les frais.
 * Lien de type moyen = « choix » (liens_retrait) ; après le choix : pays = solde débité, devise = crypto.
 */
class VersementsChoix
{
    public static function fraisMarchand(LienRetrait $l): bool
    {
        $app = $l->api_app_id ? \App\Models\ApiApp::find($l->api_app_id) : null;

        return $app ? ! $app->retrait_frais_destinataire : false;
    }

    /** Les moyens proposés : ceux de l'application (Mobile Money, crypto). */
    public static function moyens(LienRetrait $l): array
    {
        $app = $l->api_app_id ? \App\Models\ApiApp::find($l->api_app_id) : null;
        $m = [];
        if (! $app || ($app->moyen_momo ?? true)) {
            $m[] = 'momo';
        }
        if (! $app || $app->moyen_crypto) {
            $m[] = 'crypto';
        }

        return $m ?: ['momo'];
    }

    /* ---------------- Mobile Money ---------------- */

    /** [frais, net] d'un retrait brut (source → réception). */
    protected static function fraisArgent(User $u, string $source, string $reception, string $methode, int $brut): array
    {
        $ft = RetraitsArgent::fraisTransfert($source, $reception, $brut);
        $frais = $ft + RetraitsArgent::frais($brut - $ft, RetraitsArgent::tauxFrais($u, $reception, $methode));

        return [$frais, $brut - $frais];
    }

    /** Le montant à retirer du solde pour que le client reçoive $net (frais à la charge du marchand). */
    protected static function brutArgent(User $u, string $source, string $reception, string $methode, int $net): int
    {
        $brut = $net;
        for ($i = 0; $i < 12; $i++) {
            [, $recu] = self::fraisArgent($u, $source, $reception, $methode, $brut);
            if ($recu >= $net) {
                return $brut;
            }
            $brut += max(1, $net - $recu);
        }

        return $brut;
    }

    /**
     * Le devis Mobile Money (19 oct. 2026, demandé) : versé depuis le solde du PAYS DE RÉCEPTION ; s'il ne suffit pas,
     * les autres soldes de la même zone le complètent (déplacements entre soldes, et le même mouvement chez PayDunya).
     * Rend ['source' (le pays de réception, null = pas assez en tout), 'brut', 'frais', 'net', 'apports' => [[pays, montant], …]].
     */
    public static function devisArgent(LienRetrait $l, string $reception, string $methode): array
    {
        $u = $l->user;
        $montant = (int) $l->montant;
        $brut = self::fraisMarchand($l) ? self::brutArgent($u, $reception, $reception, $methode, $montant) : $montant;
        [$frais, $net] = self::fraisArgent($u, $reception, $reception, $methode, $brut);
        $devis = ['source' => $reception, 'brut' => $brut, 'frais' => $frais, 'net' => $net, 'apports' => []];
        if ($l->test()) {
            return $devis;
        }
        $soldes = CountryBalance::where('user_id', $u->id)->pluck('balance', 'country');
        $manque = $brut - (int) ($soldes[$reception] ?? 0);
        foreach ($soldes->sortDesc() as $pays => $solde) {
            if ($manque <= 0) {
                break;
            }
            if ($pays === $reception || (int) $solde <= 0 || ! Pays::actif($pays) || ! RetraitsArgent::memeZone($pays, $reception)) {
                continue;
            }
            // Ce qu'il faut déplacer pour que le pays de réception reçoive le manque (frais de déplacement compris),
            // au moins le minimum d'un déplacement, sans dépasser ce solde.
            $a = $manque;
            while ($a - Deplacements::frais($a) < $manque) {
                $a++;
            }
            $a = min((int) $solde, max($a, Deplacements::minimum()));
            if ($a < Deplacements::minimum()) {
                continue;
            }
            $devis['apports'][] = [$pays, $a];
            $manque -= $a - Deplacements::frais($a);
        }
        if ($manque > 0) {
            $devis['source'] = null;
        }

        return $devis;
    }

    /* ---------------- Crypto ---------------- */

    public static function cours(string $devise): float
    {
        return (float) (DepotsCrypto::xofPar($devise) ?? 0);
    }

    /** Ce que vaut le montant (F CFA) dans cette crypto, au cours du jour. */
    public static function unites(LienRetrait $l, string $devise): float
    {
        $c = self::cours($devise);

        return $c > 0 ? round((int) $l->montant / $c, 6) : 0.0;
    }

    public static function taux(User $u, string $devise): float
    {
        return $devise === 'TRX' ? (float) RetraitsCrypto::tauxFrais($u) : (float) RetraitsChaines::tauxFrais($u, $devise);
    }

    /** Les frais du réseau pour cette adresse (null : le réseau ne répond pas). */
    protected static function reseau(string $devise, string $adresse): ?array
    {
        if ($devise === 'TRX') {
            // Une adresse TRON neuve : 1,155 TRX d'activation en plus (payés par le client ou le marchand, selon le réglage des frais).
            $active = \Illuminate\Support\Facades\Cache::get('tron_active_'.$adresse);
            if ($active === null) {
                $active = \App\Support\Tron::compteActive($adresse);
                if ($active === null) {
                    return null;
                }
                \Illuminate\Support\Facades\Cache::put('tron_active_'.$adresse, $active, $active ? now()->addDay() : now()->addSeconds(30));
            }

            return ['frais' => RetraitsCrypto::reseau(), 'rente' => $active ? 0.0 : RetraitsCrypto::activation()];
        }
        $d = RetraitsChaines::devis($devise, $adresse, 1);

        return $d ? ['frais' => (float) $d['frais'], 'rente' => (float) ($d['rente'] ?? 0)] : null;
    }

    /** Le devis crypto : ['brut' (retiré du solde), 'frais', 'net' (reçu), 'reseau']. */
    public static function devisCrypto(LienRetrait $l, string $devise, string $adresse): array
    {
        $u = $l->user;
        $n = self::unites($l, $devise);
        $r = self::reseau($devise, $adresse);
        if ($r === null) {
            throw new \DomainException(RetraitsChaines::MESSAGE_RESEAU);
        }
        $taux = self::taux($u, $devise);
        $fixe = $r['frais'] + $r['rente'];
        $brut = self::fraisMarchand($l) ? ceil(($n + $fixe) / max(0.0001, 1 - $taux) * 1_000_000) / 1_000_000 : $n;
        $frais = round($brut * $taux + $fixe, 6);

        return ['brut' => round($brut, 6), 'frais' => $frais, 'net' => round($brut - $frais, 6), 'reseau' => $r['frais']];
    }

    /* ---------------- Le retrait ---------------- */

    /** Le client a choisi. Le lien est déjà passé « en_cours » (LiensRetrait::retirer). */
    public static function retirer(LienRetrait $l, array $d): void
    {
        $u = $l->user;
        $moyen = (string) ($d['moyen'] ?? '');
        if (! in_array($moyen, self::moyens($l), true)) {
            throw new \DomainException('Choisissez Mobile Money ou crypto.');
        }

        if ($moyen === 'momo') {
            $reception = strtoupper((string) $d['pays']);
            $methode = (string) $d['methode'];
            if (! Pays::actif($reception)) {
                throw new \DomainException('Pays non pris en charge.');
            }
            if (! RetraitsArgent::verse($reception, $methode)) {
                throw new \DomainException('Ce réseau ne verse pas pour le moment. Choisissez-en un autre.');
            }
            $dv = self::devisArgent($l, $reception, $methode);
            if (! $dv['source']) {
                throw new \DomainException('Le marchand n’a pas assez de solde pour ce versement. Prévenez-le.');
            }
            $benef = ['moyen' => 'momo', 'pays' => $reception, 'methode' => $methode, 'telephone' => (string) $d['telephone']];
            if ($l->test()) {
                $tel = NumerosMobile::national($reception, (string) $d['telephone']);
                $v = NumerosMobile::verifier($reception, $methode, $tel);
                if ($v['ok'] === false) {
                    throw new \DomainException($v['message'] ?? 'Ce numéro ne correspond pas à ce réseau.');
                }
                $l->update(['pays' => $dv['source']]);
                LiensRetrait::finirTest($l, $benef, ['frais' => $dv['frais'], 'net' => $dv['net']]);

                return;
            }
            // Les autres pays complètent d'abord le solde du pays de réception (le même mouvement suit chez PayDunya).
            foreach ($dv['apports'] as [$pays, $apport]) {
                Deplacements::deplacer($u, $pays, $reception, (int) $apport, 'lien_'.$l->token.'_'.$pays);
            }
            $r = RetraitsArgent::demander($u, [
                'source' => $dv['source'], 'reception' => $reception, 'methode' => $methode,
                'telephone' => $benef['telephone'], 'montant' => $dv['brut'], 'cle' => 'lien_'.$l->token,
            ]);
            $l->update(['pays' => $dv['source'], 'beneficiaire' => $benef + ['telephone' => $r->telephone], 'reference' => $r->jeton,
                'frais' => (float) $r->frais, 'net' => (float) $r->net]);

            return;
        }

        $devise = strtoupper((string) ($d['devise'] ?? ''));
        if (! in_array($devise, LiensRetrait::cryptos(), true)) {
            throw new \DomainException('Choisissez une crypto.');
        }
        $adresse = trim((string) ($d['adresse'] ?? ''));
        $valide = $devise === 'TRX' ? \App\Support\Tron::adresseValide($adresse) : RetraitsChaines::adresseValide($devise, $adresse);
        if (! $valide) {
            throw new \DomainException('Cette adresse n’est pas une adresse '.DepotsCrypto::DEVISES[$devise]['nom'].' valide.');
        }
        if (self::cours($devise) <= 0) {
            throw new \DomainException(RetraitsChaines::MESSAGE_RESEAU);
        }
        $dv = self::devisCrypto($l, $devise, $adresse);
        $min = LiensRetrait::minimum($devise);
        if ($dv['brut'] < $min) {
            throw new \DomainException('Ce montant est trop petit pour un envoi en '.$devise.' (minimum '.$min.' '.$devise.'). Choisissez Mobile Money.');
        }
        $benef = ['moyen' => 'crypto', 'devise' => $devise, 'adresse' => $adresse] + (! empty($d['memo']) ? ['memo' => mb_substr((string) $d['memo'], 0, 120)] : []);
        $l->update(['devise' => $devise]);
        if ($l->test()) {
            LiensRetrait::finirTest($l, $benef, ['frais' => $dv['frais'], 'net' => $dv['net']]);

            return;
        }
        if (PortefeuillesTest::estTest($adresse)) {
            throw new \DomainException('Cette adresse est une adresse de test : indiquez celle de votre propre portefeuille.');
        }
        $col = DepotsCrypto::DEVISES[$devise]['colonne'];
        if ((float) User::whereKey($u->id)->value($col) + 1e-9 < $dv['brut']) {
            throw new \DomainException('Le marchand n’a pas assez de '.$devise.' pour ce versement. Choisissez un autre moyen ou prévenez-le.');
        }
        $r = $devise === 'TRX'
            ? RetraitsCrypto::demander($u, (float) $dv['brut'], $adresse, 'lien_'.$l->token)
            : RetraitsChaines::demander($u, $devise, (float) $dv['brut'], $adresse, 'lien_'.$l->token, $dv['reseau'], $benef['memo'] ?? null);
        $l->update(['beneficiaire' => $benef, 'reference' => (string) $r->id, 'frais' => (float) $r->frais, 'net' => (float) ($r->envoye ?? 0)]);
    }
}
