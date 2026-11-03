<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wintg Académie v2 (24 oct. 2026) : une formation = des leçons, chacune faite de blocs (texte, image,
 * vidéo envoyée par nous, astuce, quiz). Les blocs sont rangés en JSON dans la leçon.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formation_lecons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('formation_id')->constrained('formations')->cascadeOnDelete();
            $t->unsignedInteger('ordre')->default(0);
            $t->string('titre', 160);
            $t->string('duree', 40)->nullable();
            $t->json('blocs')->nullable();
            $t->timestamps();
        });
        Schema::table('formations', function (Blueprint $t) {
            $t->string('niveau', 40)->nullable()->after('duree');
            $t->text('objectifs')->nullable()->after('niveau'); // une ligne = un objectif
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formation_lecons');
        Schema::table('formations', function (Blueprint $t) {
            $t->dropColumn(['niveau', 'objectifs']);
        });
    }
};
