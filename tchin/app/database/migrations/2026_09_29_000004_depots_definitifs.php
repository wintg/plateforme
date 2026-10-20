<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Crédit rapide des dépôts TRON (29 sept. 2026) : un virement est crédité dès
 * son premier bloc (≈ 3 à 10 s) au lieu d'attendre qu'il soit solidifié
 * (≈ 1 min). « definitif_at » dit quand le réseau l'a rendu irréversible ;
 * tant qu'il est vide, ce montant ne peut pas sortir de Tchin
 * (DepotsCrypto::enConfirmation). Les dépôts déjà reçus sont définitifs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('depots_crypto', function (Blueprint $table) {
            $table->timestamp('definitif_at')->nullable()->after('recu_at');
        });
        DB::table('depots_crypto')->where('statut', 'recu')->update(['definitif_at' => DB::raw('COALESCE(recu_at, updated_at)')]);
    }

    public function down(): void
    {
        Schema::table('depots_crypto', fn (Blueprint $t) => $t->dropColumn('definitif_at'));
    }
};
