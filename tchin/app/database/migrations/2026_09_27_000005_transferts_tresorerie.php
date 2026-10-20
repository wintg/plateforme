<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Les transferts entre comptes PayDunya qui suivent un mouvement entre les
 * soldes d'un marchand (27 sept. 2026 ; d'abord les recharges payées depuis un
 * autre pays). Le relevé du marchand est déjà juste ; ici, le même mouvement
 * chez PayDunya, avec la règle du jeton : noté AVANT la soumission, tout doute
 * tranché par check-status (App\Services\TresoreriePaydunya).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferts_tresorerie', function (Blueprint $table) {
            $table->id();
            $table->string('origine', 64)->unique();              // « recharge:1165 »…
            $table->unsignedBigInteger('transaction_id')->nullable(); // la ligne « Transfert X → Y » du relevé
            $table->string('de', 2);
            $table->string('vers', 2);
            $table->unsignedInteger('montant');
            $table->string('jeton', 64)->nullable()->index();
            $table->timestamp('soumis_at')->nullable();
            $table->string('statut', 10)->default('attente');     // attente · fait · abandon · suspens
            $table->unsignedSmallInteger('tentatives')->default(0);
            $table->string('erreur', 250)->nullable();
            $table->timestamp('fait_at')->nullable();
            $table->timestamps();
            $table->index(['statut', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferts_tresorerie');
    }
};
