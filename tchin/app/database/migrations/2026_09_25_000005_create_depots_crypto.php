<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Les dépôts en TRON (25 sept. 2026) : une adresse neuve par dépôt, dont la clé
 * privée est gardée chiffrée ; le serveur surveille la blockchain, crédite le
 * solde TRX du marchand, puis rapatrie les TRON vers le portefeuille principal
 * de Tchin (réglage « crypto_tron_address »).
 *
 * Montants en TRX, 6 décimales (1 TRX = 1 000 000 sun). Les TRON reçus restent
 * des TRON : users.solde_trx. Le relevé (transactions) garde aussi le montant
 * en TRX à côté de son équivalent en FCFA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depots_crypto', function (Blueprint $table) {
            $table->id();
            $table->uuid('jeton')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('devise', 8)->default('TRX');
            $table->string('adresse', 64)->unique();
            $table->text('cle');                           // clé privée PEM, chiffrée (Crypt)
            $table->decimal('montant', 20, 6);             // ce que le marchand veut sur son solde
            $table->decimal('taux_frais', 6, 4);           // 0.02 = 2 %, ajoutés au montant
            $table->decimal('frais', 20, 6);
            $table->decimal('total', 20, 6);               // ce qu'il doit envoyer
            $table->decimal('recu', 20, 6)->default(0);    // tout ce qui est arrivé et a été crédité
            $table->decimal('credite', 20, 6)->default(0); // ce qui est allé sur son solde
            $table->decimal('rapatrie', 20, 6)->default(0); // parti vers le portefeuille principal
            $table->string('statut', 12)->default('attente'); // attente, recu, expire
            $table->string('txid', 80)->nullable();
            $table->string('expediteur', 64)->nullable();
            $table->string('rapatrie_txid', 80)->nullable();
            $table->timestamp('rapatrie_at')->nullable();
            $table->timestamp('recu_at')->nullable();
            $table->timestamp('expire_at')->nullable();
            $table->timestamps();
            $table->index(['statut', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('solde_trx', 20, 6)->default(0);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('crypto_montant', 20, 6)->nullable();
            $table->string('crypto_devise', 8)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', fn (Blueprint $t) => $t->dropColumn(['crypto_montant', 'crypto_devise']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('solde_trx'));
        Schema::dropIfExists('depots_crypto');
    }
};
