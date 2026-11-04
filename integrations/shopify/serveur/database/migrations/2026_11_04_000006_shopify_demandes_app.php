<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Shopify (4 nov. 2026) : la demande d'app se fait en étapes depuis la page API (boutique, application Tchin,
 * récapitulatif) ; l'application choisie est gardée et présélectionnée quand le marchand relie la boutique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopify_demandes', function (Blueprint $t) {
            $t->foreignId('api_app_id')->nullable()->after('domaine')->constrained('api_apps')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shopify_demandes', function (Blueprint $t) {
            $t->dropConstrainedForeignId('api_app_id');
        });
    }
};
