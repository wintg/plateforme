<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le catalogue des moyens de paiement, par pays et par sens.
 *
 * Encaisser et verser sont deux droits distincts : un réseau peut prendre de
 * l'argent sans pouvoir en rendre. Deux colonnes, donc, et non un seul
 * interrupteur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $t) {
            $t->id();
            $t->string('country', 2)->index();

            // mobile_money · card · crypto · bank
            $t->string('type', 20)->index();

            // Pour le Mobile Money, c'est l'identifiant du fournisseur : il fait
            // circuler l'argent et ne se change pas à la légère.
            $t->string('code', 60);
            $t->string('name', 80);
            $t->string('img', 255)->nullable();

            // push · otp · redirect — comment le client valide.
            $t->string('flow', 20)->nullable();

            $t->boolean('payin')->default(true);    // peut encaisser
            $t->boolean('payout')->default(false);  // peut verser
            $t->boolean('active')->default(true);   // visible et utilisable

            $t->unsignedInteger('position')->default(0);

            // Le reste, propre au type : payout_mode, ussd, otp_hint, réseau
            // d'une crypto, nom d'une banque…
            $t->json('meta')->nullable();

            $t->timestamps();

            $t->unique(['country', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
