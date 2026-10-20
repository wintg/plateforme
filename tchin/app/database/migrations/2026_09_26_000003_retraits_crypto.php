<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Les retraits en TRON (26 sept. 2026) : une ligne par demande. Le solde TRX du
 * client est débité à la demande ; le portefeuille de retrait de Tchin signe et
 * diffuse le virement tout seul (App\Services\RetraitsCrypto).
 *
 * `txid` est noté AVANT la diffusion : si le réseau ne répond pas, on sait
 * quelle transaction chercher avant d'en refaire une (jamais deux envois).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retraits_crypto', function (Blueprint $table) {
            $table->id();
            $table->uuid('jeton')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('transaction_id')->nullable()->index();
            $table->string('cle', 64);                         // anti double envoi (fenêtre du client)
            $table->string('devise', 8)->default('TRX');
            $table->string('adresse', 64)->index();            // l'adresse qui reçoit
            $table->decimal('montant', 20, 6);                 // débité du solde TRX
            $table->decimal('taux_frais', 8, 5);
            $table->decimal('frais', 20, 6);                   // frais Tchin
            $table->decimal('activation', 20, 6)->default(0);  // 1,1 TRX pris par le réseau si l'adresse est neuve
            $table->decimal('envoye', 20, 6);                  // ce que reçoit l'adresse
            $table->string('statut', 16)->default('attente');  // attente · envoye · confirme · echoue
            $table->string('txid', 80)->nullable()->unique();
            $table->timestamp('expire_tx_at')->nullable();     // après : la transaction notée ne peut plus passer
            $table->decimal('frais_reseau', 20, 6)->nullable();// ce que le réseau a réellement pris
            $table->unsignedInteger('tentatives')->default(0);
            $table->string('erreur', 255)->nullable();
            $table->timestamp('envoye_at')->nullable();
            $table->timestamp('confirme_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'cle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retraits_crypto');
    }
};
