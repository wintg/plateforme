<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retraits USDT/BNB/SOL (30 sept. 2026) : une signature Solana fait jusqu'à 88 caractères
 * (txid passe à 100, comme depots_crypto) ; et la transaction signée elle-même (« brut »),
 * pour la rediffuser À L'IDENTIQUE (même hash, même signature) si le réseau l'a perdue —
 * jamais une seconde transaction pour le même retrait.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retraits_crypto', function (Blueprint $table) {
            $table->string('txid', 100)->nullable()->change();
            $table->text('brut')->nullable()->after('hauteur_max');
        });
    }

    public function down(): void
    {
        Schema::table('retraits_crypto', function (Blueprint $table) {
            $table->dropColumn('brut');
        });
    }
};
