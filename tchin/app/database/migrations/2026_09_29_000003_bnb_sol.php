<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * BNB (BNB Chain) et SOL (Solana), 29 sept. 2026 (App\Services\DepotsChaines).
 *
 *  - adresses_reseaux : l'adresse fixe de chaque client sur ces réseaux. BNB Chain :
 *    la clé de son adresse TRON (« cle » vide) ; Solana : une clé Ed25519 à lui,
 *    chiffrée avec APP_KEY. « compte » (BNB) : les wei déjà comptés — un dépôt de
 *    BNB se lit au solde du bloc finalisé plus nos propres envois (voir le service).
 *  - envois_reseaux : nos envois depuis ces adresses (renvois au portefeuille
 *    principal), avec leurs frais réels, pour ce calcul.
 *  - users.solde_bnb, users.solde_sol : les soldes, dans leur monnaie.
 *  - depots_crypto.txid : 100 caractères (une signature Solana en fait jusqu'à 88).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adresses_reseaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('reseau', 8);
            $table->string('adresse', 64)->unique();
            $table->text('cle')->nullable();
            $table->decimal('compte', 38, 0)->default(0);
            $table->unsignedBigInteger('bloc')->nullable();
            $table->boolean('a_rapatrier')->default(false);
            $table->timestamp('a_rapatrier_depuis')->nullable();
            $table->decimal('rapatrie', 38, 0)->default(0);
            $table->string('rapatrie_txid', 100)->nullable();
            $table->timestamp('rapatrie_at')->nullable();
            $table->timestamp('verifiee_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'reseau']);
        });

        Schema::create('envois_reseaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adresse_id')->index();
            $table->string('reseau', 8);
            $table->string('txid', 100)->unique();
            $table->string('vers', 64);
            $table->unsignedBigInteger('nonce')->nullable();
            $table->decimal('valeur', 38, 0);
            $table->decimal('frais', 38, 0)->nullable();
            $table->unsignedBigInteger('bloc')->nullable();
            $table->string('statut', 12)->default('envoye');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('solde_bnb', 20, 6)->default(0)->after('solde_usdt');
            $table->decimal('solde_sol', 20, 6)->default(0)->after('solde_bnb');
        });

        Schema::table('depots_crypto', function (Blueprint $table) {
            $table->string('txid', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('depots_crypto', function (Blueprint $table) {
            $table->string('txid', 80)->nullable()->change();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['solde_bnb', 'solde_sol']);
        });
        Schema::dropIfExists('envois_reseaux');
        Schema::dropIfExists('adresses_reseaux');
    }
};
