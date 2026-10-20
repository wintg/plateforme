<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le jeton du verrou de versement.
 *
 * Tant qu'il est posé, aucun autre appel ne peut décaisser sur cet envoi. Il est
 * rendu dès qu'un essai échoue, pour que la relance suivante reprenne la main.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->timestamp('payout_claimed_at')->nullable()->after('payout_token');
        });
    }

    public function down(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->dropColumn('payout_claimed_at');
        });
    }
};
