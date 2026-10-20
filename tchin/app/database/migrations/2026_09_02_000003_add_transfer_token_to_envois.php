<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trace du transfert compte-à-compte entre nos soldes PayDunya.
 *
 * Sert aussi de verrou : si une relance intervient après un transfert réussi
 * mais un décaissement raté, la présence du jeton empêche de déplacer l'argent
 * une seconde fois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envois', fn (Blueprint $t) => $t->string('transfer_token')->nullable()->after('payin_token'));
    }

    public function down(): void
    {
        Schema::table('envois', fn (Blueprint $t) => $t->dropColumn('transfer_token'));
    }
};
