<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les demandes déposées par Letou pour le marchand (3 nov. 2026) : déblocage du compte, changement d'entreprise, de nom
 * ou de type de compte. Letou étudie les pièces et donne son avis ; l'ÉQUIPE décide en un clic (/wintg/demandes).
 * Et la raison d'un blocage, notée par l'équipe, que Letou peut expliquer au marchand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes_compte', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('discussion_id')->nullable();
            $t->string('genre', 20);                 // deblocage | entreprise | nom | type_compte
            $t->string('valeur_actuelle', 191)->nullable();
            $t->string('nouvelle_valeur', 191)->nullable();
            $t->text('explication')->nullable();     // ce que dit le marchand
            $t->text('analyse')->nullable();         // ce que Letou a vu dans les pièces
            $t->string('avis', 20)->default('a_verifier'); // favorable | defavorable | a_verifier
            $t->json('pieces')->nullable();          // ids de letou_pieces
            $t->string('statut', 20)->default('attente'); // attente | acceptee | refusee
            $t->unsignedBigInteger('decide_par')->nullable();
            $t->timestamp('decide_le')->nullable();
            $t->text('motif_decision')->nullable();
            $t->timestamps();
            $t->index(['statut', 'created_at']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->text('motif_blocage')->nullable()->after('blocked');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes_compte');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('motif_blocage');
        });
    }
};
