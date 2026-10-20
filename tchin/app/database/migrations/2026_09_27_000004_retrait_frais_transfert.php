<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Retrait vers un autre pays (27 sept. 2026) : les frais du transfert entre soldes
 * (tarif de l'admin), compris dans `frais`. Le transfert PayDunya déplace
 * `montant - frais_transfert`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retraits_argent', function (Blueprint $table) {
            $table->unsignedInteger('frais_transfert')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('retraits_argent', fn (Blueprint $t) => $t->dropColumn('frais_transfert'));
    }
};
