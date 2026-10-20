<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Letou dans Tchin (21 oct. 2026) : les discussions du marchand avec Letou, leurs messages,
 * les pièces jointes, les actions qui attendent sa confirmation (Tchin PIN ou biométrie),
 * et les ressources d'étude (données par l'admin, ou apprises des discussions).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letou_discussions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('titre', 120)->nullable();
            $t->boolean('verrouillee')->default(false);   // ouverte avec le Tchin PIN ou la biométrie
            $t->string('reponse_id', 120)->nullable();    // la suite de la conversation chez le modèle
            $t->timestamp('apprise_at')->nullable();      // ce que Letou en a retenu (letou:apprendre)
            $t->timestamps();
            $t->index(['user_id', 'updated_at']);
        });

        Schema::create('letou_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('discussion_id')->constrained('letou_discussions')->cascadeOnDelete();
            $t->string('role', 10);                       // moi, letou
            $t->longText('texte')->nullable();
            $t->json('carte')->nullable();                // une action ou une question montrée sous la réponse
            $t->boolean('live')->default(false);          // dit à voix haute (mode live)
            $t->timestamps();
            $t->index(['discussion_id', 'id']);
        });

        Schema::create('letou_pieces', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('message_id')->nullable()->constrained('letou_messages')->cascadeOnDelete();
            $t->string('genre', 10);                      // image, pdf, document
            $t->string('nom', 160);
            $t->string('mime', 120)->nullable();
            $t->string('chemin', 255);
            $t->unsignedInteger('taille')->default(0);
            $t->longText('texte')->nullable();            // le texte lu dans un document (Word, Excel…)
            $t->timestamps();
        });

        Schema::create('letou_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('discussion_id')->constrained('letou_discussions')->cascadeOnDelete();
            $t->foreignId('message_id')->nullable()->constrained('letou_messages')->nullOnDelete();
            $t->string('call_id', 120);
            $t->string('reponse_id', 120)->nullable();
            $t->string('outil', 60);
            $t->json('arguments')->nullable();
            $t->string('statut', 12)->default('attente'); // attente, fait, annule, echoue
            $t->json('resultat')->nullable();
            $t->boolean('live')->default(false);
            $t->timestamps();
            $t->index(['discussion_id', 'statut']);
        });

        Schema::create('letou_ressources', function (Blueprint $t) {
            $t->id();
            $t->string('titre', 160);
            $t->longText('contenu');
            $t->string('origine', 10)->default('admin'); // admin, appris
            $t->string('fichier', 255)->nullable();
            $t->foreignId('discussion_id')->nullable()->constrained('letou_discussions')->nullOnDelete();
            $t->boolean('actif')->default(true);
            $t->timestamps();
        });
        DB::statement('ALTER TABLE letou_ressources ADD FULLTEXT letou_ressources_texte (titre, contenu)');
    }

    public function down(): void
    {
        Schema::dropIfExists('letou_ressources');
        Schema::dropIfExists('letou_actions');
        Schema::dropIfExists('letou_pieces');
        Schema::dropIfExists('letou_messages');
        Schema::dropIfExists('letou_discussions');
    }
};
