<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\Transaction;
use App\Models\TransfertTresorerie;
use App\Models\User;
use App\Support\Sceau;
use App\Support\Tarifs;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * « Déplacer » : de l'argent d'un solde pays à un autre du même marchand
 * (27 sept. 2026, fenêtre façon « swap » du tableau de bord).
 *
 * La même règle que les autres transferts entre soldes (recharges, retraits,
 * multi-envoi) : le relevé bouge tout de suite et une seule fois (clé anti
 * double envoi) — solde de départ − montant, solde d'arrivée + montant − frais,
 * ligne « Transfert BJ → TG » — puis le même mouvement chez PayDunya, de compte
 * à compte, avec la règle du jeton (TresoreriePaydunya). Frais : le tarif de
 * l'admin (Tarifs::transfertSoldes, 0 % aujourd'hui) ; PayDunya ne prend rien.
 * Seulement dans la même zone monétaire (le FCFA CEMAC du Cameroun reste à part).
 */
class Deplacements
{
    public const MESSAGE_SECURITE = 'Déplacement suspendu par un contrôle de sécurité. Notre équipe vérifie votre compte, contactez le support.';

    public static function minimum(): int
    {
        return (int) config('tchin.transfer_min', 500);
    }

    public static function frais(int $montant): int
    {
        return (int) ceil($montant * Tarifs::transfertSoldes() / 100 - 1e-9);
    }

    /**
     * Déplace et renvoie ce qui s'est passé. Lève \DomainException (message pour
     * le client) si ce n'est pas possible ; rien ne bouge alors.
     */
    public static function deplacer(User $u, string $de, string $vers, int $montant, string $cle): array
    {
        $de = strtoupper($de);
        $vers = strtoupper($vers);
        $origine = 'deplacer:'.$u->id.':'.$cle;
        if ($deja = self::deja($u, $origine)) {
            return $deja;
        }
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour déplacer de l’argent.');
        }
        $comptes = config('tchin.paydunya_accounts', []);
        if ($de === $vers || empty($comptes[$de]) || empty($comptes[$vers])) {
            throw new \DomainException('Choisissez deux soldes différents.');
        }
        if (! RetraitsArgent::memeZone($de, $vers)) {
            throw new \DomainException('Le solde Cameroun est en FCFA CEMAC, une autre monnaie : il ne se déplace pas vers les pays UEMOA.');
        }
        if ($montant < self::minimum()) {
            throw new \DomainException('Au moins '.number_format(self::minimum(), 0, ',', ' ').' FCFA.');
        }
        if (! Sceau::compteSain($u->id)) {
            throw new \DomainException(self::MESSAGE_SECURITE);
        }
        $frais = min(self::frais($montant), $montant);
        $net = $montant - $frais;

        $verrou = Cache::lock('deplacer_'.$u->id, 30);
        if (! $verrou->get()) {
            throw new \DomainException('Un déplacement est déjà en cours. Réessayez dans un instant.');
        }
        try {
            // Sous le verrou : la même demande envoyée deux fois ne passe qu'une fois.
            if ($deja = self::deja($u, $origine)) {
                return $deja;
            }
            DB::transaction(function () use ($u, $de, $vers, $montant, $frais, $net, $origine) {
                // Réservation atomique : deux demandes en même temps ne dépensent pas deux fois.
                $pris = CountryBalance::where('user_id', $u->id)->where('country', $de)
                    ->where('balance', '>=', $montant)->decrement('balance', $montant);
                if (! $pris) {
                    throw new \DomainException('Solde insuffisant.');
                }
                CountryBalance::firstOrCreate(['user_id' => $u->id, 'country' => $vers], ['balance' => 0])->increment('balance', $net);
                if ($frais > 0) {
                    User::whereKey($u->id)->decrement('balance', $frais);
                }
                $tx = Transaction::create([
                    'user_id'        => $u->id,
                    'type'           => 'transfer',
                    'country'        => $de,
                    'method'         => 'transfer-'.strtolower($vers),
                    'method_name'    => 'Transfert '.$de.' → '.$vers,
                    'amount'         => $montant,
                    'fee'            => $frais,
                    'net'            => $net,
                    'status'         => 'completed',
                    'env'            => 'live',
                    'provider_token' => 'trf_'.substr(hash('sha256', $origine), 0, 24), // le jeton PayDunya le remplace
                    'credited'       => true,
                    'source'         => 'deplacer',
                ]);
                Sceau::sceller($tx->id);
                // Le même mouvement chez PayDunya : ce que le solde d'arrivée a reçu (nos frais restent).
                TresoreriePaydunya::creer($origine, $de, $vers, $net, $tx->id);
            });
        } catch (UniqueConstraintViolationException) {
            // La même demande, arrivée deux fois en même temps : la première a gagné.
        } finally {
            $verrou->release();
        }

        return self::resultat($u, $de, $vers, $montant);
    }

    private static function deja(User $u, string $origine): ?array
    {
        $t = TransfertTresorerie::where('origine', $origine)->first();

        return $t ? self::resultat($u, $t->de, $t->vers, (int) Transaction::whereKey($t->transaction_id)->value('amount')) : null;
    }

    private static function resultat(User $u, string $de, string $vers, int $montant): array
    {
        $soldes = CountryBalance::where('user_id', $u->id)->whereIn('country', [$de, $vers])->pluck('balance', 'country');
        $frais = min(self::frais($montant), $montant);

        return [
            'de' => $de, 'vers' => $vers, 'montant' => $montant, 'frais' => $frais, 'net' => $montant - $frais,
            'soldes' => [$de => (int) ($soldes[$de] ?? 0), $vers => (int) ($soldes[$vers] ?? 0)],
        ];
    }
}
