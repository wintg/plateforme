<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les liens de retrait (18 oct. 2026) : un marchand envoie à quelqu'un (par e-mail) un lien pour
 * retirer un montant de SON solde, en Mobile Money ou en crypto. Voir App\Services\LiensRetrait.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('liens_retrait')) {
            return;
        }
        Schema::create('liens_retrait', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index();          // le marchand qui paie
            $t->string('token', 24)->unique();
            $t->string('moyen', 8);                       // momo | crypto
            $t->string('pays', 2)->nullable();            // solde débité (Mobile Money)
            $t->string('devise', 8)->nullable();          // USDT, TRX, BNB, SOL, GRAM
            $t->decimal('montant', 24, 8);                // F (Mobile Money) ou crypto
            $t->string('email', 160);                     // le bénéficiaire
            $t->string('message', 255)->nullable();       // un mot du marchand
            $t->string('env', 8)->default('sandbox');
            $t->string('statut', 12)->default('ouvert'); // ouvert, en_cours, paye, echoue, annule
            $t->json('beneficiaire')->nullable();         // pays, réseau, numéro ou adresse
            $t->string('reference', 80)->nullable();      // jeton du retrait (argent) ou id (crypto)
            $t->decimal('frais', 24, 8)->nullable();
            $t->decimal('net', 24, 8)->nullable();
            $t->string('motif', 255)->nullable();         // raison d'un échec
            $t->timestamp('envoye_le')->nullable();
            $t->timestamp('retire_le')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liens_retrait');
    }
};
