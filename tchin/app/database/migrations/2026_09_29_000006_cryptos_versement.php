<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les 4 cryptos aussi en DÉCAISSEMENT (29 sept. 2026, demandé : « je veux que toutes ces
 * cryptos soient disponibles aussi en décaissement, on ne l'a juste pas encore développé »).
 * Tarif du retrait = la règle choisie le 29 sept. : 1 % pour Tchin (payout_fee, ici) + le
 * vrai coût du réseau au moment du retrait + 20 % (calculé par le code : il change d'une
 * crypto à l'autre, de moins de 1 F pour BNB/SOL à ≈ 1 250–2 800 F pour l'USDT TRC-20).
 * Le TRON passe de 2 % à 1 % (+ réseau, App\Services\RetraitsCrypto::calcul).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('payment_methods')->where('type', 'crypto')->whereIn('code', ['tron', 'usdt', 'bnb', 'sol'])
            ->update(['payout' => true, 'payout_fee' => 1, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('type', 'crypto')->where('code', 'tron')->update(['payout_fee' => 2, 'updated_at' => now()]);
        DB::table('payment_methods')->where('type', 'crypto')->whereIn('code', ['usdt', 'bnb', 'sol'])
            ->update(['payout' => false, 'payout_fee' => null, 'updated_at' => now()]);
    }
};
