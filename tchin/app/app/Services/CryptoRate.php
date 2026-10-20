<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Taux USDT ⇄ FCFA, en direct.
 *
 * Le FCFA (XOF et XAF) est arrimé à l'euro à un taux FIXE et officiel :
 *   1 EUR = 655,957 FCFA.
 * On récupère donc seulement le cours EUR/USDT en direct, ce qui est fiable et gratuit.
 *
 * Sources (dans l'ordre) :
 *   1. Binance  — EURUSDT
 *   2. CoinGecko — tether en EUR
 *   3. Dernier taux connu (cache longue durée) puis valeur de repli en config.
 */
class CryptoRate
{
    /** Parité fixe officielle FCFA / euro. */
    public const XOF_PER_EUR = 655.957;

    protected const CACHE_KEY = 'crypto.rate.usdt_xof';
    protected const LAST_GOOD = 'crypto.rate.usdt_xof.last';

    /** Combien de FCFA vaut 1 USDT (taux en direct, mis en cache quelques minutes). */
    public static function xofPerUsdt(): float
    {
        $ttl = (int) config('paydunya_fees.crypto.rate_ttl', 300);

        return (float) Cache::remember(self::CACHE_KEY, $ttl, function () {
            $rate = self::fromBinance() ?? self::fromCoinGecko();

            if ($rate && $rate > 100 && $rate < 5000) {   // garde-fou : valeur plausible
                Cache::forever(self::LAST_GOOD, $rate);

                return $rate;
            }

            Log::warning('CryptoRate: aucune source disponible, repli sur le dernier taux connu.');

            return (float) Cache::get(self::LAST_GOOD, config('paydunya_fees.crypto.fallback_xof', 600));
        });
    }

    /** Convertit un montant FCFA en USDT (6 décimales, comme l'USDT TRC-20). */
    public static function toUsdt(int $xof): float
    {
        $rate = self::xofPerUsdt();

        return $rate > 0 ? round($xof / $rate, 6) : 0.0;
    }

    /** Convertit un montant USDT en FCFA (entier). */
    public static function toXof(float $usdt): int
    {
        return (int) round($usdt * self::xofPerUsdt());
    }

    /** Force le rafraîchissement (utile en admin / debug). */
    public static function refresh(): float
    {
        Cache::forget(self::CACHE_KEY);

        return self::xofPerUsdt();
    }

    protected static function fromBinance(): ?float
    {
        try {
            $r = Http::timeout(8)->get('https://api.binance.com/api/v3/ticker/price', ['symbol' => 'EURUSDT']);
            $p = (float) ($r->json()['price'] ?? 0);

            return $p > 0 ? self::XOF_PER_EUR / $p : null;   // 1 USDT = 655,957 / (USDT par EUR)
        } catch (\Throwable $e) {
            Log::warning('CryptoRate Binance: '.$e->getMessage());

            return null;
        }
    }

    protected static function fromCoinGecko(): ?float
    {
        try {
            $r = Http::timeout(8)->get('https://api.coingecko.com/api/v3/simple/price', [
                'ids' => 'tether', 'vs_currencies' => 'eur',
            ]);
            $eur = (float) ($r->json()['tether']['eur'] ?? 0);

            return $eur > 0 ? $eur * self::XOF_PER_EUR : null;   // 1 USDT = x EUR × 655,957
        } catch (\Throwable $e) {
            Log::warning('CryptoRate CoinGecko: '.$e->getMessage());

            return null;
        }
    }
}
