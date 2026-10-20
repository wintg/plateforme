<?php

namespace App\Services;

use App\Models\DepotCrypto;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les dépôts de GRAM (l'ancien Toncoin, renommé le 15 juin 2026), sur le réseau TON, 17 oct. 2026.
 *
 * Sur TON, l'usage (Tonkeeper, le portefeuille de Telegram, les plateformes) est UNE adresse
 * et un COMMENTAIRE qui dit à qui revient l'argent. Chaque client a donc son commentaire fixe
 * (« TCHIN-2Q-7F1 » : son numéro en base 36 et un contrôle signé avec APP_KEY, impossible à
 * deviner pour un autre compte). Le lien ton://transfer, et son QR code, le remplit tout seul.
 *
 *  - On lit les transactions du portefeuille principal (toncenter, API v3) : chaque virement
 *    entrant réussi (non « aborted »), d'au moins le seuil, dont le commentaire est exactement
 *    celui d'un client, est un dépôt (identifiant : le hash de la transaction, unique).
 *  - TON confirme un bloc en ≈ 5 s (et il est définitif) : crédit en moins de 15 s.
 *  - Un virement sans commentaire, ou avec un commentaire inconnu : l'argent est sur le
 *    principal ; l'équipe est prévenue pour le rendre ou le créditer à la main.
 *  - Pas de renvoi : l'argent arrive déjà sur le principal.
 */
class DepotsTon
{
    public const API = 'https://toncenter.com/api/v3';

    /** Le portefeuille principal de Tchin sur TON (réglage « crypto_ton_address »), ou null. */
    public static function principal(): ?string
    {
        $a = trim((string) Setting::get('crypto_ton_address'));

        return self::adresseValide($a) ? $a : null;
    }

    public static function adresseValide(string $a): bool
    {
        return (bool) preg_match('/^(EQ|UQ|kQ|0Q)[A-Za-z0-9_-]{46}$/', $a) || (bool) preg_match('/^-?[01]:[0-9a-fA-F]{64}$/', $a);
    }

    public static function ouvert(): bool
    {
        return self::principal() !== null && DepotsCrypto::ouvert('GRAM');
    }

    /** Le commentaire fixe d'un client. */
    public static function memo(User $u): string
    {
        $id = strtoupper(base_convert((string) $u->id, 10, 36));

        return 'TCHIN-'.$id.'-'.strtoupper(substr(hash_hmac('sha256', 'ton:'.$u->id, (string) config('app.key')), 0, 3));
    }

    /** Le client d'un commentaire (exactement notre format, contrôle compris), ou null. */
    public static function clientDu(?string $commentaire): ?User
    {
        if (! preg_match('/^TCHIN-([0-9A-Z]{1,10})-([0-9A-F]{3})$/', strtoupper(trim((string) $commentaire)), $m)) {
            return null;
        }
        $u = User::find((int) base_convert(strtolower($m[1]), 36, 10));

        return $u && hash_equals(self::memo($u), 'TCHIN-'.$m[1].'-'.$m[2]) ? $u : null;
    }

    /** Le lien qui ouvre le portefeuille du client, montant et commentaire remplis. */
    public static function lien(string $adresse, float $montant, string $memo): string
    {
        return 'ton://transfer/'.$adresse.'?amount='.self::enNano($montant).'&text='.rawurlencode($memo);
    }

    public static function enNano(float $ton): string
    {
        return bcmul(number_format($ton, 9, '.', ''), '1000000000', 0);
    }

    public static function creer(User $u, float $montant): DepotCrypto
    {
        $taux = DepotsCrypto::tauxDepot($u, 'GRAM');
        $montant = round($montant, 6);
        $frais = DepotsCrypto::frais($montant, $taux, DepotsCrypto::fraisMinimum($u, 'GRAM'));
        DepotCrypto::where('user_id', $u->id)->where('statut', 'attente')->update(['statut' => 'remplace']);

        return DepotCrypto::create([
            'jeton'      => (string) Str::uuid(),
            'user_id'    => $u->id,
            'devise'     => 'GRAM',
            'adresse'    => self::principal(),
            'cle'        => null,
            'montant'    => $montant,
            'taux_frais' => $taux,
            'frais'      => $frais,
            'total'      => round($montant + $frais, 6),
            'statut'     => 'attente',
            'expire_at'  => now()->addMinutes(DepotsCrypto::VALIDITE_MINUTES),
        ]);
    }

    /** Une passe : les dernières transactions du principal ; renvoie le nombre de dépôts crédités. */
    public static function surveiller(): int
    {
        $principal = self::principal();
        if (! $principal) {
            return 0;
        }
        $liste = self::transactions($principal);
        if ($liste === null) {
            return 0;
        }
        $seuil = (float) DepotsCrypto::DEVISES['GRAM']['seuil'];
        $n = 0;
        foreach (array_reverse($liste) as $t) { // du plus ancien au plus récent
            $in = $t['in_msg'] ?? null;
            $nano = (string) ($in['value'] ?? '0');
            if (! $in || empty($in['source']) || ($t['description']['aborted'] ?? true) || $nano === '0') {
                continue;
            }
            // Le hash (base64) devient de l'hexadécimal : l'identifiant du dépôt.
            $txid = bin2hex((string) base64_decode((string) $t['hash'], true));
            if ($txid === '' || DepotCrypto::where('txid', $txid)->exists()) {
                continue;
            }
            $ton = (float) bcdiv($nano, '1000000000', 9);
            $commentaire = $in['message_content']['decoded']['comment'] ?? null;
            $u = self::clientDu($commentaire);
            if (! $u) {
                if ($ton >= $seuil && Cache::add('ton_inconnu_'.$txid, 1, now()->addDays(60))) {
                    Log::warning('GRAM reçu sans commentaire client : '.$ton.' GRAM, tx '.$txid.' (« '.Str::limit((string) $commentaire, 40).' »)');
                    try {
                        app(NotificationEquipe::class)->alerte('🪙 '.rtrim(rtrim(number_format($ton, 6, ',', ' '), '0'), ',').' GRAM reçus sur le principal sans commentaire client reconnu (« '
                            .e(Str::limit((string) $commentaire, 40)).' »). Transaction '.$txid.' : à rendre ou à créditer à la main.');
                    } catch (\Throwable) {
                    }
                }

                continue;
            }
            if ($ton < $seuil) {
                continue;
            }
            $fait = DB::transaction(function () use ($u, $txid, $ton, $in, $principal) {
                $u = User::whereKey($u->id)->lockForUpdate()->first();
                if (DepotCrypto::where('txid', $txid)->exists()) {
                    return null;
                }
                [$credite, $tx] = DepotsCrypto::enregistrerCredit($u, 'GRAM', $principal, $txid, $ton, (string) $in['source']);

                return [$u, $credite, $tx];
            });
            if ($fait) {
                DepotsCrypto::apresCredit(...$fait);
                $n++;
            }
        }

        return $n;
    }

    /** À la demande (la fenêtre du client, au plus toutes les 4 s) : « recu » ou « attente ». */
    public static function verifier(DepotCrypto $d): string
    {
        if ($d->statut !== 'attente') {
            return $d->statut;
        }
        if (Cache::add('ton_verifie', 1, 4)) {
            try {
                self::surveiller();
            } catch (\Throwable $e) {
                Log::warning('Vérification dépôt GRAM : '.$e->getMessage());
            }
        }

        return $d->fresh()->statut === 'attente' ? 'attente' : $d->fresh()->statut;
    }

    /** Les 50 dernières transactions du principal (null si le réseau ne répond pas). */
    private static function transactions(string $adresse): ?array
    {
        try {
            $cle = (string) Setting::get('toncenter_api_key', '');
            $r = Http::timeout(8)->withHeaders($cle !== '' ? ['X-API-Key' => $cle] : [])
                ->get(self::API.'/transactions', ['account' => $adresse, 'limit' => 50, 'sort' => 'desc']);
            if (! $r->ok()) {
                return null;
            }
            $j = $r->json();

            return is_array($j['transactions'] ?? null) ? $j['transactions'] : null;
        } catch (\Throwable $e) {
            Log::warning('toncenter : '.$e->getMessage());

            return null;
        }
    }
}
