<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Transfert programmé (27 sept. 2026) : il paie tout de suite, le versement part
 * à l'heure choisie (statut « programme » en attendant ; transferts:avancer le
 * lance à l'heure).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transferts', function (Blueprint $table) {
            $table->timestamp('envoi_prevu_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('transferts', fn (Blueprint $t) => $t->dropColumn('envoi_prevu_at'));
    }
};
