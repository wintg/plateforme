<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le visage enregistré pour le paiement par visage (17 oct. 2026). On ne garde pas les
 * photos : seulement l'empreinte (SFace, 128 nombres par vue), chiffrée avec la clé de
 * l'application. Un enregistrement par essai ; un seul « actif » par compte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visages_paiement', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            // analyse → actif | refuse ; un ancien actif devient « remplace », un retiré « supprime ».
            $t->string('statut', 20)->default('analyse')->index();
            $t->longText('gabarit')->nullable();      // chiffré (Crypt) : les empreintes
            $t->json('vues')->nullable();             // les photos, le temps de l'analyse seulement
            $t->json('rapport')->nullable();          // les mesures (sans empreinte)
            $t->string('motif', 300)->nullable();
            $t->string('modele', 40)->default('sface-2021dec');
            $t->timestamp('analyse_le')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visages_paiement');
    }
};
