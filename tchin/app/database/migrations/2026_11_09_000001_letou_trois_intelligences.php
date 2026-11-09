<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Letou sur trois intelligences (9 nov. 2026) : la discussion d'une action en attente est gardée chez nous (fil),
 * et chaque réponse retient l'intelligence qui l'a écrite (fournisseur), pour la lire avec sa voix.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letou_actions', function (Blueprint $t) {
            if (! Schema::hasColumn('letou_actions', 'fil')) {
                $t->longText('fil')->nullable();
            }
        });
        Schema::table('letou_messages', function (Blueprint $t) {
            if (! Schema::hasColumn('letou_messages', 'fournisseur')) {
                $t->string('fournisseur', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('letou_actions', fn (Blueprint $t) => $t->dropColumn('fil'));
        Schema::table('letou_messages', fn (Blueprint $t) => $t->dropColumn('fournisseur'));
    }
};
