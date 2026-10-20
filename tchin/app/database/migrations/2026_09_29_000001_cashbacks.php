<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le cashback (29 sept. 2026, demandé) : après chaque dépôt réussi, 1 % du
 * montant revient au client en « Tchin » (1 Tchin = 1 F), sur un solde de
 * carte cadeau NON retirable, affiché dans Cashback.
 *
 *  - cashbacks : une ligne par gain. « origine » est unique (depot:{id de la
 *    transaction}) : un dépôt ne rapporte qu'une fois, même si sa confirmation
 *    arrive deux fois ;
 *  - users.solde_tchin : le solde de la carte cadeau (somme des gains, moins ce
 *    qui sera dépensé plus tard).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index();
            $table->string('origine', 80)->unique();
            $table->unsignedBigInteger('transaction_id')->nullable()->index();
            $table->string('type', 20)->default('depot');
            // Le montant de l'opération en francs CFA, le taux appliqué, les Tchin gagnés.
            $table->decimal('base_xof', 16, 2);
            $table->decimal('taux', 7, 5);
            $table->integer('tchin');
            $table->string('libelle', 160)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->integer('solde_tchin')->default(0)->after('solde_trx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('solde_tchin');
        });
        Schema::dropIfExists('cashbacks');
    }
};
