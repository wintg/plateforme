<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Renvoi cumulé des dépôts TRON (27 sept. 2026) : les dépôts d'un client
 * s'accumulent sur son adresse et partent vers le principal quand l'envoi est
 * gratuit. `a_rapatrier_depuis` = depuis quand l'adresse garde des TRON à
 * renvoyer (au-delà de 24 h, on renvoie quoi qu'il en coûte). `depuis` = l'adresse
 * qui a payé un retrait (le principal, ou une adresse de dépôt).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adresses_crypto', function (Blueprint $table) {
            $table->timestamp('a_rapatrier_depuis')->nullable();
        });
        DB::table('adresses_crypto')->where('a_rapatrier', true)->update(['a_rapatrier_depuis' => now()]);

        Schema::table('retraits_crypto', function (Blueprint $table) {
            $table->string('depuis', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('retraits_crypto', fn (Blueprint $t) => $t->dropColumn('depuis'));
        Schema::table('adresses_crypto', fn (Blueprint $t) => $t->dropColumn('a_rapatrier_depuis'));
    }
};
