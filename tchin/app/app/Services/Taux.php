<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Les taux du moment, pour afficher un solde en francs CFA dans la devise
 * choisie par le marchand (App\Support\Devises) et le solde crypto en TRON.
 *
 *   - XOF et XAF : parité officielle 1 pour 1 (les deux sont arrimés à l'euro
 *     au même taux) ; EUR : parité fixe officielle, 1 € = 655,957 F ;
 *   - USD, INR, CNY : en direct chez Coinbase (API publique, sans clé) ;
 *   - TRX : en direct chez Binance (TRX/USDT), puis USDT → F (CryptoRate).
 *
 * Mis en cache 5 minutes ; si la source ne répond pas, le dernier taux connu
 * sert, et à défaut la devise reste affichée en francs CFA.
 */
class Taux
{
    protected const CACHE = 'taux.xof';
    protected const DERNIER = 'taux.xof.dernier';
    protected const CACHE_TRX = 'taux.trx';
    protected const DERNIER_TRX = 'taux.trx.dernier';
    protected const CACHE_CRYPTOS = 'taux.cryptos';
    protected const DERNIER_CRYPTOS = 'taux.cryptos.dernier';

    /**
     * Ce que vaut 1 franc CFA dans chaque devise proposée, et l'heure du taux :
     * ['taux' => ['XOF' => 1, 'XAF' => 1, 'EUR' => …, 'USD' => …], 'le' => ISO].
     */
    public static function depuisXof(): array
    {
        return Cache::remember(self::CACHE, 300, function () {
            $fixes = ['XOF' => 1.0, 'XAF' => 1.0, 'EUR' => 1 / CryptoRate::XOF_PER_EUR];
            try {
                $brut = Http::timeout(8)->get('https://api.coinbase.com/v2/exchange-rates', ['currency' => 'XOF'])->json('data.rates') ?? [];
                $direct = [];
                foreach (['USD', 'INR', 'CNY'] as $code) {
                    $v = (float) ($brut[$code] ?? 0);
                    if ($v > 0) {
                        $direct[$code] = $v;
                    }
                }
                if (count($direct) === 3) {
                    $frais = ['taux' => $fixes + $direct, 'le' => now()->toIso8601String()];
                    Cache::forever(self::DERNIER, $frais);

                    return $frais;
                }
            } catch (\Throwable $e) {
                Log::warning('Taux Coinbase : '.$e->getMessage());
            }

            return Cache::get(self::DERNIER, ['taux' => $fixes, 'le' => null]);
        });
    }

    /**
     * Ce que vaut une unité de chaque crypto de Tchin en francs CFA (App\Support\Cryptos,
     * 28 sept. 2026) : l'USDT au cours USDT → F (CryptoRate) ; les autres en direct chez
     * Binance, contre l'USDT, en UNE requête pour toutes. Cache 5 minutes ; un cours qui
     * manque reprend le dernier connu.
     *
     * @return array<string, float>
     */
    public static function xofParCryptos(): array
    {
        return Cache::remember(self::CACHE_CRYPTOS, 300, function () {
            $usdt = CryptoRate::xofPerUsdt();
            $cours = (array) Cache::get(self::DERNIER_CRYPTOS, []);
            $cours['USDT'] = $usdt;
            $codes = array_values(array_diff(array_keys(\App\Support\Cryptos::ACTIFS), ['USDT']));
            try {
                $liste = Http::timeout(5)->get('https://api.binance.com/api/v3/ticker/price', [
                    'symbols' => json_encode(array_map(fn ($c) => $c.'USDT', $codes)),
                ])->json();
                foreach ((array) $liste as $l) {
                    if (! is_array($l)) {
                        continue;
                    }
                    $code = substr((string) ($l['symbol'] ?? ''), 0, -4);
                    $prix = (float) ($l['price'] ?? 0);
                    if ($prix > 0 && in_array($code, $codes, true)) {
                        $cours[$code] = $prix * $usdt;
                    }
                }
                Cache::forever(self::DERNIER_CRYPTOS, $cours);
            } catch (\Throwable $e) {
                Log::warning('Cours crypto Binance : '.$e->getMessage());
            }

            return $cours;
        });
    }

    /** Combien de francs CFA vaut 1 TRX, ou null si aucune source ne répond. */
    public static function xofParTrx(): ?float
    {
        return Cache::remember(self::CACHE_TRX, 300, function () {
            try {
                $prix = (float) (Http::timeout(8)->get('https://api.binance.com/api/v3/ticker/price', ['symbol' => 'TRXUSDT'])->json('price') ?? 0);
                if ($prix > 0) {
                    $xof = $prix * CryptoRate::xofPerUsdt();
                    Cache::forever(self::DERNIER_TRX, $xof);

                    return $xof;
                }
            } catch (\Throwable $e) {
                Log::warning('Taux TRX Binance : '.$e->getMessage());
            }

            return Cache::get(self::DERNIER_TRX);
        });
    }
}
