<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Shopify (4 nov. 2026) : plusieurs apps. L'app publique « Tchin » (clés dans .env) et, pour chaque marchand en
 * attendant la caisse officielle, une app « personnalisée » liée à SA boutique (Shopify n'autorise qu'une boutique par
 * app personnalisée). Chaque boutique retient l'app qui l'a installée (client_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopify_apps', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 80);
            $t->string('client_id', 64)->unique();
            $t->text('client_secret');                    // chiffré (APP_KEY), jamais affiché
            $t->string('domaine', 120)->nullable()->index(); // la boutique d'une app personnalisée ; vide = toutes
            $t->timestamps();
        });

        Schema::table('shopify_boutiques', function (Blueprint $t) {
            $t->string('client_id', 64)->nullable()->after('domaine');
        });
    }

    public function down(): void
    {
        Schema::table('shopify_boutiques', function (Blueprint $t) {
            $t->dropColumn('client_id');
        });
        Schema::dropIfExists('shopify_apps');
    }
};
