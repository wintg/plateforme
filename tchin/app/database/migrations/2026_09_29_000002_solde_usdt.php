<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * L'USDT sur TRON (TRC-20), 29 sept. 2026 : son solde, dans sa monnaie, comme
 * les TRON (users.solde_trx). Crédité par App\Services\DepotsCrypto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('solde_usdt', 20, 6)->default(0)->after('solde_trx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('solde_usdt');
        });
    }
};
