<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * 26 sept. 2026.
 *
 * 1. Recharger un solde depuis un autre pays (ex. le solde Togo payé avec Moov
 *    Côte d'Ivoire) : le paiement arrive sur le solde du pays d'où il paie
 *    (transactions.country), puis un transfert interne l'envoie vers le solde
 *    à recharger (transactions.destination). frais_transfert : les frais de
 *    transfert entre soldes annoncés au moment du paiement ; transfere_at :
 *    le transfert est fait (App\Services\RechargesCroisees).
 *
 * 2. Frais personnalisés par marchand (fixés dans l'administration, fiche du
 *    marchand) : une ligne par opération (« depot_mobile_money »,
 *    « depot_crypto »), un taux en % et, pour la crypto, un minimum en TRX.
 *    Sans ligne, le tarif normal s'applique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('destination', 2)->nullable();
            $table->integer('frais_transfert')->nullable();
            $table->timestamp('transfere_at')->nullable();
        });

        Schema::create('frais_marchands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('operation', 40);
            $table->decimal('taux', 6, 3)->nullable();       // en %, ex. 2.5
            $table->decimal('minimum', 20, 6)->nullable();   // ex. 0,5 TRX pour la crypto
            $table->timestamps();
            $table->unique(['user_id', 'operation']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frais_marchands');
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['destination', 'frais_transfert', 'transfere_at']);
        });
    }
};
