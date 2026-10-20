<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le paiement par visage (20 oct. 2026) : un compte Business encaisse au TPE, le client montre son visage.
 * Les photos ne restent que le temps de la reconnaissance ; le rapport garde les mesures (sans empreinte).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements_visage', function (Blueprint $t) {
            $t->id();
            $t->foreignId('marchand_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('cle', 64);
            $t->unsignedInteger('montant');
            $t->string('pays', 2);
            // analyse → paye | refuse | expire
            $t->string('statut', 12)->default('analyse')->index();
            $t->string('motif', 300)->nullable();
            $t->json('images')->nullable();
            $t->json('rapport')->nullable();
            $t->decimal('score', 5, 3)->nullable();
            $t->string('de', 2)->nullable();
            $t->unsignedBigInteger('envoi_id')->nullable();
            $t->timestamp('traite_le')->nullable();
            $t->timestamps();
            $t->unique(['marchand_id', 'cle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements_visage');
    }
};
