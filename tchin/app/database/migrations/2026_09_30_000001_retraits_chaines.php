<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les retraits USDT, BNB et SOL (30 sept. 2026, App\Services\RetraitsChaines) dans la
 * table des retraits TRON : le nonce d'un envoi BNB et la dernière hauteur de bloc où un
 * envoi SOL peut passer — notés AVANT l'envoi, pour ne jamais envoyer deux fois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retraits_crypto', function (Blueprint $table) {
            $table->unsignedBigInteger('nonce')->nullable()->after('txid');
            $table->unsignedBigInteger('hauteur_max')->nullable()->after('nonce');
            $table->index(['devise', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::table('retraits_crypto', function (Blueprint $table) {
            $table->dropIndex(['devise', 'statut']);
            $table->dropColumn(['nonce', 'hauteur_max']);
        });
    }
};
