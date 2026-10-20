<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le paiement d'un marchand en crypto (2 oct. 2026, API et page de paiement) : le client envoie
 * un montant UNIQUE sur l'adresse fixe du marchand ; le virement qui arrive avec exactement ce
 * montant paie la commande (App\Services\PaiementsCrypto). La crypto va au solde crypto du marchand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements_crypto', function (Blueprint $table) {
            $table->id();
            $table->uuid('jeton')->unique();
            $table->foreignId('payment_link_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();   // le marchand
            $table->string('devise', 8);                                     // USDT, TRX, BNB, SOL
            $table->string('adresse', 64);                                    // l'adresse fixe du marchand
            $table->unsignedBigInteger('montant_xof');                        // ce que vaut la commande
            $table->decimal('montant', 20, 6);                                // ce que le client envoie (unique)
            $table->decimal('taux_frais', 6, 4);
            $table->decimal('frais', 20, 6);
            $table->decimal('credite', 20, 6);                                // ce qui va au solde du marchand
            $table->boolean('frais_client')->default(false);
            $table->decimal('cours', 20, 6)->nullable();                      // F CFA pour 1 unité, au moment
            $table->string('env', 10)->default('live');                       // live, sandbox
            $table->string('statut', 12)->default('attente');                 // attente, paye, expire, remplace
            $table->string('txid', 120)->nullable()->unique();
            $table->string('expediteur', 64)->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expire_at')->nullable();
            $table->timestamp('paye_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'devise', 'statut']);
            $table->index(['payment_link_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements_crypto');
    }
};
