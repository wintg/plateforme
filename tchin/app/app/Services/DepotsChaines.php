<?php

namespace App\Services;

use App\Models\AdresseCrypto;
use App\Models\DepotCrypto;
use App\Models\Setting;
use App\Models\User;
use App\Support\Bsc;
use App\Support\Solana;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les dépôts de BNB (BNB Chain) et de SOL (Solana), 29 sept. 2026.
 *
 *  - Chaque client a UNE adresse fixe par réseau (table adresses_reseaux) :
 *      BNB Chain : la clé de son adresse TRON (même clé, adresse « 0x… ») ;
 *      Solana    : une clé Ed25519 à lui, chiffrée avec APP_KEY.
 *  - SOL : chaque transaction finalisée où le solde de l'adresse MONTE est un
 *    dépôt (signature unique dans depots_crypto). Nos renvois (le solde baisse)
 *    ne comptent pas.
 *  - BNB : les nœuds publics ne listent pas les virements reçus. On compte donc,
 *    au bloc FINALISÉ N : solde(N) + tout ce que NOUS avons envoyé depuis
 *    l'adresse et qui est miné au plus tard au bloc N (valeur + frais réels, pris
 *    au reçu). Seul Tchin a la clé : c'est exactement tout ce qu'elle a reçu. Ce
 *    qui dépasse le déjà-compté (« compte ») est un nouveau dépôt. Un envoi dont
 *    on n'a pas encore le reçu fait sous-compter (jamais sur-compter) : on attend
 *    le passage suivant. Identifiant du dépôt : « adresse:N ».
 *  - Crédit : DepotsCrypto::enregistrerCredit (frais 2 %, relevé scellé), puis
 *    avis, cashback, e-mail (DepotsCrypto::apresCredit).
 *  - Renvoi : ensuite, tout part vers le portefeuille principal (réglages
 *    « crypto_bsc_address », « crypto_sol_address ») ; les frais du réseau sont
 *    infimes (≈ 0,000001 BNB, 0,000005 SOL). Chaque signature est vérifiée avant
 *    l'envoi, et la destination est toujours le principal.
 */
class DepotsChaines
{
    public const DEVISES = ['BNB' => 'bsc', 'SOL' => 'sol'];

    /** Un renvoi ne part pas pour moins que ça (en wei, en lamports). */
    /** Le plus petit renvoi au principal : la moitié du dépôt minimum (le renvoi coûte ≈ 1 à 2 % à ce niveau). */
    public const RENVOI_MINIMUM = ['bsc' => '50000000000000', 'sol' => 500_000];

    // ------------------------------------------------------------------ Réglages

    /** Le portefeuille principal de Tchin sur ce réseau ; null s'il n'est pas réglé (dépôts fermés). */
    public static function principal(string $reseau): ?string
    {
        $a = (string) Setting::get('crypto_'.$reseau.'_address');

        return match ($reseau) {
            'bsc'   => Bsc::adresseValide($a) ? $a : null,
            'sol'   => Solana::adresseValide($a) ? $a : null,
            default => null,
        };
    }

    public static function ouvert(string $devise): bool
    {
        $r = self::DEVISES[strtoupper($devise)] ?? null;

        // Et sa ligne des moyens de paiement allumée (29 sept. 2026 : les cryptos sont en base).
        return $r !== null && self::principal($r) !== null && DepotsCrypto::ouvert($devise);
    }

    // ------------------------------------------------------------------ Adresses

    /** L'adresse fixe du client sur ce réseau (créée à sa première demande). */
    public static function adresseDe(User $u, string $reseau): \stdClass
    {
        if ($a = DB::table('adresses_reseaux')->where('user_id', $u->id)->where('reseau', $reseau)->first()) {
            return $a;
        }
        if ($reseau === 'bsc') {
            $adresse = Bsc::depuisTron(DepotsCrypto::adresseDe($u)->adresse); // même clé que TRON
            $cle = null;
        } else {
            [$adresse, $secret] = Solana::nouvelleCle();
            $cle = Crypt::encryptString(base64_encode($secret));
            sodium_memzero($secret);
        }
        try {
            DB::table('adresses_reseaux')->insert([
                'user_id' => $u->id, 'reseau' => $reseau, 'adresse' => $adresse, 'cle' => $cle,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // créée en même temps ailleurs
        }

        return DB::table('adresses_reseaux')->where('user_id', $u->id)->where('reseau', $reseau)->first();
    }

    /** La demande de dépôt (même logique que le TRX : une seule en cours par client). */
    public static function creer(User $u, float $montant, string $devise): DepotCrypto
    {
        $devise = DepotsCrypto::devise($devise);
        $a = self::adresseDe($u, self::DEVISES[$devise]);
        $taux = DepotsCrypto::tauxDepot($u, $devise);
        $montant = round($montant, 6);
        $frais = DepotsCrypto::frais($montant, $taux, DepotsCrypto::fraisMinimum($u, $devise));
        DepotCrypto::where('user_id', $u->id)->where('statut', 'attente')->update(['statut' => 'remplace']);

        return DepotCrypto::create([
            'jeton'      => (string) Str::uuid(),
            'user_id'    => $u->id,
            'devise'     => $devise,
            'adresse'    => $a->adresse,
            'cle'        => null,
            'montant'    => $montant,
            'taux_frais' => $taux,
            'frais'      => $frais,
            'total'      => round($montant + $frais, 6),
            'statut'     => 'attente',
            'expire_at'  => now()->addMinutes(DepotsCrypto::VALIDITE_MINUTES),
        ]);
    }

    // ------------------------------------------------------------------ Surveillance

    /** Une passe : lire, créditer, renvoyer. Renvoie le nombre de dépôts crédités. */
    /** La passe rapide (17 oct. 2026, toutes les 3 s) : les adresses BNB et SOL où un dépôt ou un paiement est attendu. */
    public static function surveillerAttendus(): int
    {
        $voulues = DepotCrypto::where('statut', 'attente')->whereIn('devise', array_keys(self::DEVISES))
            ->where('created_at', '>=', now()->subMinutes(30))->pluck('adresse')
            ->merge(PaiementsCrypto::adressesAttendues())->unique()->values();
        $adresses = DB::table('adresses_reseaux')->whereIn('adresse', $voulues)->get();
        if ($adresses->isEmpty()) {
            return 0;
        }
        $bloc = $adresses->contains('reseau', 'bsc') ? Bsc::blocFinalise() : null;
        $n = 0;
        foreach ($adresses as $a) {
            try {
                $n += $a->reseau === 'bsc' ? self::passeBsc($a, $bloc) : self::passeSol($a);
            } catch (\Throwable $e) {
                Log::warning('Passe rapide '.$a->reseau.' '.$a->adresse.' : '.$e->getMessage());
            }
        }

        return $n;
    }

    public static function surveiller(): int
    {
        $n = 0;
        $tout = Cache::add('chaines_tour_complet', 1, now()->addMinutes(30));
        $adresses = DB::table('adresses_reseaux')
            ->unless($tout, fn ($q) => $q->where(fn ($q) => $q
                ->whereIn('user_id', DepotCrypto::whereIn('devise', array_keys(self::DEVISES))
                    ->where('created_at', '>=', now()->subHours(DepotsCrypto::SURVEILLANCE_HEURES))->select('user_id'))
                ->orWhere('a_rapatrier', true)
                ->orWhereIn('id', DB::table('envois_reseaux')->where('statut', 'envoye')->select('adresse_id'))
                ->orWhereIn('adresse', PaiementsCrypto::adressesAttendues())))
            ->get();
        $bloc = $adresses->contains('reseau', 'bsc') ? Bsc::blocFinalise() : null;
        foreach ($adresses as $a) {
            try {
                $n += $a->reseau === 'bsc' ? self::passeBsc($a, $bloc) : self::passeSol($a);
                if (self::principal($a->reseau)) {
                    self::renvoyer(DB::table('adresses_reseaux')->find($a->id));
                }
            } catch (\Throwable $e) {
                Log::warning('Adresse '.$a->reseau.' '.$a->adresse.' : '.$e->getMessage());
            }
        }

        return $n;
    }

    /** À la demande (un client paie une commande en BNB ou SOL, 2 oct. 2026) : regarde cette adresse maintenant. */
    public static function verifierAdresseDe(string $adresse): int
    {
        $a = DB::table('adresses_reseaux')->where('adresse', $adresse)->first();
        if (! $a) {
            return 0;
        }

        return $a->reseau === 'bsc' ? self::passeBsc($a, Bsc::blocFinalise()) : self::passeSol($a);
    }

    /** À la demande (la fenêtre du client) : « recu », « detecte » ou « attente ». */
    public static function verifier(DepotCrypto $d): string
    {
        if ($d->statut !== 'attente') {
            return $d->statut;
        }
        $vu = 'crypto_vu_'.$d->id;
        if (! Cache::add('crypto_verifie_'.$d->id, 1, 4)) {
            return Cache::has($vu) ? 'detecte' : 'attente';
        }
        try {
            $a = DB::table('adresses_reseaux')->where('adresse', $d->adresse)->first();
            if ($a) {
                $a->reseau === 'bsc' ? self::passeBsc($a, Bsc::blocFinalise()) : self::passeSol($a);
            }
            $d->refresh();
            if ($d->statut !== 'attente') {
                return $d->statut;
            }
            if ($a && ! Cache::has($vu) && self::enRoute($a)) {
                Cache::put($vu, 1, now()->addMinutes(10));
            }
        } catch (\Throwable $e) {
            Log::warning('Vérification dépôt '.$d->devise.' '.$d->jeton.' : '.$e->getMessage());
        }

        return Cache::has($vu) ? 'detecte' : 'attente';
    }

    /** Un dépôt vu sur le réseau mais pas encore finalisé ? */
    private static function enRoute(\stdClass $a): bool
    {
        if ($a->reseau === 'bsc') {
            $solde = Bsc::solde($a->adresse, 'latest');
            if ($solde === null) {
                return false;
            }
            $total = bcadd($solde, self::sortisBsc($a->id, PHP_INT_MAX));

            return bccomp(bcsub($total, (string) $a->compte), Bsc::enWei(DepotsCrypto::DEVISES['BNB']['seuil'])) >= 0;
        }
        $vus = self::dejaVus($a);
        foreach (Solana::recus($a->adresse, 'confirmed', $vus, 10) ?? [] as [$sig, $lamports]) {
            if ($lamports >= Solana::enLamports(DepotsCrypto::DEVISES['SOL']['seuil'])) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------ BNB Chain

    /** Ce que nous avons envoyé depuis l'adresse, miné au plus tard au bloc N (valeur si réussi + frais), en wei. */
    private static function sortisBsc(int $adresseId, int $bloc): string
    {
        $s = '0';
        foreach (DB::table('envois_reseaux')->where('adresse_id', $adresseId)->whereIn('statut', ['confirme', 'echoue'])
            ->whereNotNull('bloc')->where('bloc', '<=', $bloc)->get() as $e) {
            $s = bcadd($s, bcadd($e->statut === 'confirme' ? (string) $e->valeur : '0', (string) ($e->frais ?? '0')));
        }

        return $s;
    }

    /**
     * Les reçus de nos envois en cours (bloc, réussite, frais réels). BNB : un envoi
     * sans reçu dont le nonce a été pris par un autre ne sera jamais miné
     * (« remplace », définitif) ; sans reçu après 30 min, nonce libre, il est
     * « abandonne » (un nouveau renvoi peut partir) mais on continue de chercher son
     * reçu une semaine : s'il passe quand même, il compte.
     */
    private static function suivreEnvois(\stdClass $a): void
    {
        foreach (DB::table('envois_reseaux')->where('adresse_id', $a->id)->where(fn ($q) => $q->where('statut', 'envoye')
            ->orWhere(fn ($p) => $p->where('statut', 'abandonne')->where('created_at', '>=', now()->subDays(7))))->get() as $e) {
            if ($a->reseau === 'bsc') {
                $r = Bsc::recu($e->txid);
                if ($r === null) {
                    continue;
                }
                if ($r) {
                    [$bloc, $ok, $frais] = $r;
                    DB::table('envois_reseaux')->where('id', $e->id)->update(['bloc' => $bloc, 'frais' => $frais, 'statut' => $ok ? 'confirme' : 'echoue', 'updated_at' => now()]);
                } elseif ($e->statut === 'envoye' && now()->diffInMinutes($e->created_at, true) > 30) {
                    $mine = Bsc::nonceMine($a->adresse);
                    if ($mine !== null && $e->nonce !== null) {
                        DB::table('envois_reseaux')->where('id', $e->id)->update(['statut' => $mine > (int) $e->nonce ? 'remplace' : 'abandonne', 'updated_at' => now()]);
                    }
                }
            } else {
                $st = Solana::statut($e->txid);
                if ($st === 'finalise' || $st === 'echoue') {
                    DB::table('envois_reseaux')->where('id', $e->id)->update(['statut' => $st === 'finalise' ? 'confirme' : 'echoue', 'frais' => Solana::FRAIS_SIGNATURE, 'updated_at' => now()]);
                } elseif ($st === 'attente' && now()->diffInMinutes($e->created_at, true) > 30) {
                    DB::table('envois_reseaux')->where('id', $e->id)->update(['statut' => 'abandonne', 'updated_at' => now()]);
                }
            }
        }
    }

    private static function passeBsc(\stdClass $adresse, ?int $bloc): int
    {
        self::suivreEnvois($adresse);
        if ($bloc === null) {
            return 0;
        }
        $solde = Bsc::solde($adresse->adresse, $bloc);
        if ($solde === null) {
            return 0;
        }
        $seuil = Bsc::enWei(DepotsCrypto::DEVISES['BNB']['seuil']);
        $fait = DB::transaction(function () use ($adresse, $bloc, $solde, $seuil) {
            $a = DB::table('adresses_reseaux')->where('id', $adresse->id)->lockForUpdate()->first();
            if ($a->bloc !== null && (int) $a->bloc > $bloc) {
                return null; // une passe plus récente est déjà passée
            }
            $total = bcadd($solde, self::sortisBsc($a->id, $bloc));
            $delta = bcsub($total, (string) $a->compte);
            if (bccomp($delta, $seuil) < 0) {
                DB::table('adresses_reseaux')->where('id', $a->id)->update(['bloc' => $bloc, 'verifiee_at' => now()]);

                return null; // rien de nouveau (ou de la poussière qui s'accumule)
            }
            // Au millionième de BNB : le reste attend le prochain dépôt.
            $recu = Bsc::enBnb($delta);
            $recuWei = Bsc::enWei($recu);
            $txid = $a->adresse.':'.$bloc;
            if (DepotCrypto::where('txid', $txid)->exists()) {
                return null;
            }
            $u = User::whereKey($a->user_id)->lockForUpdate()->first();
            [$credite, $tx] = DepotsCrypto::enregistrerCredit($u, 'BNB', $a->adresse, $txid, $recu, null);
            DB::table('adresses_reseaux')->where('id', $a->id)->update([
                'compte' => bcadd((string) $a->compte, $recuWei), 'bloc' => $bloc, 'verifiee_at' => now(),
                'a_rapatrier' => true, 'a_rapatrier_depuis' => $a->a_rapatrier_depuis ?? now(), 'updated_at' => now(),
            ]);

            return [$u, $credite, $tx];
        });
        if (! $fait) {
            return 0;
        }
        DepotsCrypto::apresCredit(...$fait);

        return 1;
    }

    // ------------------------------------------------------------------ Solana

    /** Les signatures à ne plus regarder : nos renvois, les dépôts déjà crédités, la poussière vue. */
    private static function dejaVus(\stdClass $a): array
    {
        return array_merge(
            DB::table('envois_reseaux')->where('adresse_id', $a->id)->pluck('txid')->all(),
            DepotCrypto::where('adresse', $a->adresse)->whereNotNull('txid')->pluck('txid')->all(),
            (array) Cache::get('sol_poussiere_'.$a->id, []),
        );
    }

    private static function passeSol(\stdClass $a): int
    {
        self::suivreEnvois($a);
        // Crédité dès la confirmation du réseau (≈ 1 s ; 17 oct. 2026), plus à la finalisation (≈ 13 s) :
        // aucun bloc confirmé de Solana n'a jamais été annulé. Le renvoi au principal reste sur le finalisé.
        $recus = Solana::recus($a->adresse, 'confirmed', self::dejaVus($a));
        if ($recus === null) {
            return 0;
        }
        $seuil = Solana::enLamports(DepotsCrypto::DEVISES['SOL']['seuil']);
        $n = 0;
        foreach (array_reverse($recus) as [$sig, $lamports, $de]) { // du plus ancien au plus récent
            if ($lamports < $seuil) {
                Cache::put('sol_poussiere_'.$a->id, array_slice(array_merge((array) Cache::get('sol_poussiere_'.$a->id, []), [$sig]), -200), now()->addDays(30));

                continue;
            }
            $fait = DB::transaction(function () use ($a, $sig, $lamports, $de) {
                DB::table('adresses_reseaux')->where('id', $a->id)->lockForUpdate()->first();
                if (DepotCrypto::where('txid', $sig)->exists()) {
                    return null;
                }
                $u = User::whereKey($a->user_id)->lockForUpdate()->first();
                [$credite, $tx] = DepotsCrypto::enregistrerCredit($u, 'SOL', $a->adresse, $sig, Solana::enSol($lamports), $de);
                DB::table('adresses_reseaux')->where('id', $a->id)->update([
                    'compte' => bcadd((string) $a->compte, (string) $lamports), 'verifiee_at' => now(),
                    'a_rapatrier' => true, 'a_rapatrier_depuis' => $a->a_rapatrier_depuis ?? now(), 'updated_at' => now(),
                ]);

                return [$u, $credite, $tx];
            });
            if ($fait) {
                DepotsCrypto::apresCredit(...$fait);
                $n++;
            }
        }
        DB::table('adresses_reseaux')->where('id', $a->id)->update(['verifiee_at' => now()]);

        return $n;
    }

    // ------------------------------------------------------------------ Renvoi au principal

    /**
     * Tout ce qui est sur l'adresse part vers le portefeuille principal, frais du
     * réseau déduits — une fois le dépôt crédité, un envoi à la fois, et jamais
     * ailleurs qu'au principal. Réglage « crypto_renvoi_{reseau} » = '0' : coupé.
     */
    public static function renvoyer(?\stdClass $a): bool
    {
        if (! $a || ! $a->a_rapatrier || Setting::get('crypto_renvoi_'.$a->reseau) === '0') {
            return false;
        }
        $vers = self::principal($a->reseau);
        if (! $vers || $vers === $a->adresse) {
            return false;
        }
        if (DB::table('envois_reseaux')->where('adresse_id', $a->id)->where('statut', 'envoye')->exists()) {
            return false; // un envoi est déjà en route
        }
        if (! Cache::add('renvoi_'.$a->id, 1, 60)) {
            return false; // une tentative par minute
        }

        return $a->reseau === 'bsc' ? self::renvoyerBsc($a, $vers) : self::renvoyerSol($a, $vers);
    }

    private static function renvoyerBsc(\stdClass $a, string $vers): bool
    {
        $solde = Bsc::solde($a->adresse, 'latest');
        $prix = Bsc::prixGaz();
        $nonce = Bsc::nonce($a->adresse);
        if ($solde === null || $prix === null || $nonce === null) {
            return false;
        }
        $valeur = bcsub($solde, bcmul($prix, (string) Bsc::GAZ_VIREMENT));
        if (bccomp($valeur, self::RENVOI_MINIMUM['bsc']) < 0) {
            if (bccomp($solde, '0') === 0) {
                DB::table('adresses_reseaux')->where('id', $a->id)->update(['a_rapatrier' => false, 'a_rapatrier_depuis' => null]);
            }

            return false;
        }
        $pem = Crypt::decryptString((string) AdresseCrypto::where('user_id', $a->user_id)->value('cle'));
        if (Bsc::adresseDeCle($pem) !== $a->adresse) {
            Log::error('Renvoi BNB '.$a->adresse.' : la clé ne correspond pas.');

            return false;
        }
        [$brut, $hash] = Bsc::virementSigne($pem, $vers, $valeur, $nonce, $prix);
        // Noté AVANT l'envoi : sans réponse du réseau, le reçu dira s'il est parti.
        DB::table('envois_reseaux')->insert(['adresse_id' => $a->id, 'reseau' => 'bsc', 'txid' => $hash, 'vers' => $vers, 'nonce' => $nonce,
            'valeur' => $valeur, 'statut' => 'envoye', 'created_at' => now(), 'updated_at' => now()]);
        [$ok, , $message, $refuse] = Bsc::envoyer($brut);
        if (! $ok) {
            if ($refuse) {
                // Refusé par le nœud : rien n'est parti, on efface la trace et on réessaiera.
                DB::table('envois_reseaux')->where('txid', $hash)->delete();
            }
            Log::info('Renvoi BNB '.$a->adresse.($refuse ? ' refusé : ' : ' sans réponse : ').$message);

            return false;
        }
        DB::table('adresses_reseaux')->where('id', $a->id)->update([
            'a_rapatrier' => false, 'a_rapatrier_depuis' => null, 'rapatrie' => bcadd((string) $a->rapatrie, $valeur),
            'rapatrie_txid' => $hash, 'rapatrie_at' => now(), 'updated_at' => now(),
        ]);

        return true;
    }

    private static function renvoyerSol(\stdClass $a, string $vers): bool
    {
        $solde = Solana::solde($a->adresse, 'finalized');
        if ($solde === null) {
            return false;
        }
        $valeur = $solde - Solana::FRAIS_SIGNATURE;
        // Le principal, jamais crédité, doit recevoir au moins la réserve de rente.
        $plancher = max(self::RENVOI_MINIMUM['sol'], (Solana::solde($vers, 'finalized') ?? 0) > 0 ? 0 : Solana::RENTE_MINIMUM);
        if ($valeur < $plancher) {
            if ($solde === 0) {
                DB::table('adresses_reseaux')->where('id', $a->id)->update(['a_rapatrier' => false, 'a_rapatrier_depuis' => null]);
            }

            return false;
        }
        $secret = base64_decode(Crypt::decryptString((string) $a->cle), true);
        if (! $secret || Solana::adresseDeCle($secret) !== $a->adresse) {
            Log::error('Renvoi SOL '.$a->adresse.' : la clé ne correspond pas.');

            return false;
        }
        [$ok, $sig, $message] = Solana::virer($secret, $vers, $valeur);
        sodium_memzero($secret);
        if (! $ok) {
            Log::info('Renvoi SOL '.$a->adresse.' refusé : '.$message);

            return false;
        }
        DB::table('envois_reseaux')->insert(['adresse_id' => $a->id, 'reseau' => 'sol', 'txid' => $sig, 'vers' => $vers,
            'valeur' => $valeur, 'statut' => 'envoye', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('adresses_reseaux')->where('id', $a->id)->update([
            'a_rapatrier' => false, 'a_rapatrier_depuis' => null, 'rapatrie' => bcadd((string) $a->rapatrie, (string) $valeur),
            'rapatrie_txid' => $sig, 'rapatrie_at' => now(), 'updated_at' => now(),
        ]);

        return true;
    }
}
