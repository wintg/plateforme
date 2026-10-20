<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * TON (Toncoin), 17 oct. 2026 : le solde du client, et sa ligne dans les moyens de paiement
 * de chaque pays où Solana en a une (encaissement seulement : le retrait viendra plus tard).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'solde_ton')) {
            Schema::table('users', function (Blueprint $t) {
                $t->decimal('solde_ton', 20, 6)->default(0)->after('solde_sol');
            });
        }
        foreach (DB::table('payment_methods')->where('type', 'crypto')->where('code', 'sol')->get() as $sol) {
            if (DB::table('payment_methods')->where('type', 'crypto')->where('code', 'ton')->where('country', $sol->country)->exists()) {
                continue;
            }
            DB::table('payment_methods')->insert([
                'country'    => $sol->country,
                'type'       => 'crypto',
                'code'       => 'ton',
                'name'       => 'Toncoin',
                'img'        => '/images/cryptos/ton.svg',
                'flow'       => null,
                'payin'      => true,
                'payout'     => false,
                'payin_fee'  => $sol->payin_fee,
                'payout_fee' => $sol->payout_fee,
                'active'     => true,
                'position'   => (int) $sol->position + 1,
                'meta'       => json_encode(['reseau' => 'TON']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('type', 'crypto')->where('code', 'ton')->delete();
    }
};
