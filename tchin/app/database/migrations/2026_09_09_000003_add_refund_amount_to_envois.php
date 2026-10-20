<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Somme à rendre, quand elle diffère du net.
 *
 * La règle est de rembourser le net — les frais ont déjà payé la commission du
 * fournisseur sur l'encaissement. Mais un dossier traité à la main peut mériter
 * un geste : cette colonne porte alors le montant décidé, et les relances
 * automatiques le respectent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->unsignedInteger('refund_amount')->nullable()->after('refund_wanted');
        });
    }

    public function down(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->dropColumn('refund_amount');
        });
    }
};
