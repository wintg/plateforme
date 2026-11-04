<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Shopify (4 nov. 2026) : l'API Admin n'accepte plus les jetons qui n'expirent pas. Le jeton d'accès dure 1 heure ; le
 * jeton de renouvellement (90 jours, remplacé à chaque renouvellement) en donne un nouveau sans le marchand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopify_boutiques', function (Blueprint $t) {
            $t->timestamp('jeton_expire')->nullable()->after('jeton_acces');
            $t->text('jeton_renouvellement')->nullable()->after('jeton_expire');   // chiffré
            $t->timestamp('renouvellement_expire')->nullable()->after('jeton_renouvellement');
        });
    }

    public function down(): void
    {
        Schema::table('shopify_boutiques', function (Blueprint $t) {
            $t->dropColumn(['jeton_expire', 'jeton_renouvellement', 'renouvellement_expire']);
        });
    }
};
