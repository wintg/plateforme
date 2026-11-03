<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les agents du marchand (21 oct. 2026) : il crée ses propres agents (nom, rôle, outils permis, couleur), leur assigne
 * une discussion ou leur confie une tâche (maintenant ou répétée). Letou peut aussi en créer et leur déléguer du travail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letou_agents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('nom', 40);
            $t->text('role');                       // ce qu'il fait, ses consignes
            $t->json('outils')->nullable();         // groupes permis : compte, liens, argent, dev, taches
            $t->string('couleur', 9)->default('#E67A1E');
            $t->timestamps();
        });
        Schema::table('letou_discussions', function (Blueprint $t) {
            $t->foreignId('agent_id')->nullable()->after('user_id')->constrained('letou_agents')->nullOnDelete();
        });
        Schema::table('letou_taches', function (Blueprint $t) {
            $t->foreignId('agent_id')->nullable()->after('discussion_id')->constrained('letou_agents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('letou_taches', fn (Blueprint $t) => $t->dropConstrainedForeignId('agent_id'));
        Schema::table('letou_discussions', fn (Blueprint $t) => $t->dropConstrainedForeignId('agent_id'));
        Schema::dropIfExists('letou_agents');
    }
};
