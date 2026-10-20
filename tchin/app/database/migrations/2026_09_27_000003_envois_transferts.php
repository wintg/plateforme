<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Multi-envoi Mobile Money (27 sept. 2026) : les transferts entre soldes qui
 * couvrent le lot. Au relevé du marchand, ce sont des transactions « transfer » ;
 * ici, leur miroir chez PayDunya (compte du pays d'où vient l'argent → compte du
 * pays du numéro), fait avant les versements : de, vers, montant, frais, net,
 * statut (attente · fait · abandon · suspens), jeton, soumis_at, tentatives.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envois_multiples', function (Blueprint $table) {
            $table->json('transferts')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('envois_multiples', fn (Blueprint $t) => $t->dropColumn('transferts'));
    }
};
