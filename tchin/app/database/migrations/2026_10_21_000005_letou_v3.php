<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Letou v3 (21 oct. 2026) : régénérer et modifier (la suite chez le modèle avant chaque réponse), l'avis sur
 * une réponse, ses graphiques et fichiers, sa voix ; le partage d'une discussion ; sa mémoire ; ses tâches programmées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letou_messages', function (Blueprint $t) {
            $t->string('reponse_avant', 120)->nullable()->after('etapes'); // la suite chez le modèle AVANT cette réponse
            $t->tinyInteger('avis')->nullable()->after('reponse_avant');    // 1 utile, -1 pas utile
            $t->json('visuels')->nullable()->after('avis');                 // graphiques et fichiers montrés sous la réponse
            $t->string('voix', 255)->nullable()->after('visuels');           // la réponse lue à voix haute (mp3 gardé)
        });
        Schema::table('letou_discussions', function (Blueprint $t) {
            $t->string('partage', 40)->nullable()->unique()->after('verrouillee'); // le lien en lecture seule
        });
        Schema::create('letou_memoires', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('texte', 300);
            $t->timestamps();
        });
        Schema::create('letou_taches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('discussion_id')->nullable()->constrained('letou_discussions')->nullOnDelete();
            $t->string('genre', 12)->default('consigne');   // consigne (Letou fait la demande), alerte (il surveille)
            $t->string('titre', 120);
            $t->text('consigne')->nullable();
            $t->json('condition')->nullable();               // alerte : paiement_echoue, paiement_recu (min), solde_bas (pays, seuil)
            $t->string('frequence', 10)->default('semaine'); // heure, jour, semaine, mois
            $t->unsignedTinyInteger('jour')->nullable();     // 1 (lundi) à 7, ou 1 à 28 pour le mois
            $t->string('heure', 5)->default('08:00');
            $t->timestamp('prochaine_at')->nullable();
            $t->timestamp('derniere_at')->nullable();
            $t->boolean('actif')->default(true);
            $t->timestamps();
            $t->index(['actif', 'prochaine_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letou_taches');
        Schema::dropIfExists('letou_memoires');
        Schema::table('letou_discussions', fn (Blueprint $t) => $t->dropColumn('partage'));
        Schema::table('letou_messages', fn (Blueprint $t) => $t->dropColumn(['reponse_avant', 'avis', 'visuels', 'voix']));
    }
};
