<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les IA de Tchin (1er nov. 2026) : les traces (ia_traces, 30 jours), les évaluations (ia_evals), l'adresse à laquelle
 * un jeton OAuth est lié (mcp_jetons.ressource : un jeton de l'édition annuaire ne sert pas sur /mcp), et les index de
 * l'historique (les outils lisent les opérations d'un compte par date).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ia_traces', function (Blueprint $t) {
            $t->id();
            $t->string('source', 10);            // mcp, letou
            $t->char('trace', 16)->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('client', 64)->nullable();
            $t->string('edition', 10)->nullable(); // complete, annuaire
            $t->string('quoi', 60);              // outil ou méthode
            $t->string('modele', 40)->nullable();
            $t->string('niveau', 10)->nullable(); // simple, difficile
            $t->string('statut', 12);            // ok, erreur, refus, cache
            $t->unsignedInteger('duree_ms')->default(0);
            $t->unsignedInteger('jetons_entree')->nullable();
            $t->unsignedInteger('jetons_sortie')->nullable();
            $t->unsignedInteger('taille')->default(0);
            $t->unsignedSmallInteger('garde')->default(0);
            $t->char('ip', 16)->nullable();
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['source', 'created_at']);
        });
        Schema::create('ia_evals', function (Blueprint $t) {
            $t->id();
            $t->string('lot', 32)->index();
            $t->string('suite', 20);
            $t->string('cas', 120);
            $t->boolean('ok');
            $t->text('detail')->nullable();
            $t->unsignedInteger('duree_ms')->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });
        Schema::table('mcp_jetons', function (Blueprint $t) {
            $t->string('ressource', 120)->nullable()->after('portee');
        });
        Schema::table('transactions', function (Blueprint $t) {
            $t->index(['user_id', 'created_at'], 'transactions_compte_date');
            $t->index(['user_id', 'type', 'env'], 'transactions_compte_type');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->dropIndex('transactions_compte_date');
            $t->dropIndex('transactions_compte_type');
        });
        Schema::table('mcp_jetons', fn (Blueprint $t) => $t->dropColumn('ressource'));
        Schema::dropIfExists('ia_evals');
        Schema::dropIfExists('ia_traces');
    }
};
