<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Le moteur résident des visages relit les visages changés depuis sa dernière mise à jour (20 oct. 2026). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visages_paiement', function (Blueprint $t) {
            $t->index('updated_at');
            $t->index(['user_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::table('visages_paiement', function (Blueprint $t) {
            $t->dropIndex(['updated_at']);
            $t->dropIndex(['user_id', 'statut']);
        });
    }
};
