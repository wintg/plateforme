<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les réglages d'une application API (2 oct. 2026) : les moyens qu'elle accepte et qui paie
 * les frais. Les applications existantes gardent EXACTEMENT leur fonctionnement : Mobile Money
 * seulement, frais des retraits en plus pour le marchand (fees_on_customer, déjà là, inchangé).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_apps', function (Blueprint $table) {
            $table->boolean('moyen_momo')->default(true)->after('fees_on_customer');
            $table->boolean('moyen_crypto')->default(false)->after('moyen_momo');
            // Payer avec son compte Tchin (Tchin ID) : demandé, pas encore en service.
            $table->boolean('moyen_tchin')->default(false)->after('moyen_crypto');
            // Retraits par l'API : false = frais en plus pour le marchand (comme avant) ;
            // true = frais pris dans le montant (le destinataire reçoit montant − frais).
            $table->boolean('retrait_frais_destinataire')->default(false)->after('moyen_tchin');
        });
    }

    public function down(): void
    {
        Schema::table('api_apps', function (Blueprint $table) {
            $table->dropColumn(['moyen_momo', 'moyen_crypto', 'moyen_tchin', 'retrait_frais_destinataire']);
        });
    }
};
