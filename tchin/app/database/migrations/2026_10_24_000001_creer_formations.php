<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wintg Académie (24 oct. 2026) : les formations, écrites depuis l'admin de Tchin (/wintg/academie)
 * et publiées sur etude.wintg.group. Le détail du contenu (leçons, vidéos…) viendra ensuite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formations', function (Blueprint $t) {
            $t->id();
            $t->string('titre', 160);
            $t->string('slug', 180)->unique();
            $t->string('produit', 30)->default('tchin'); // tchin, letou, wintg, autre
            $t->string('resume', 400)->nullable();
            $t->string('couverture')->nullable();          // images/academie/couvertures/…, 1280×720 (format d'une vidéo YouTube)
            $t->longText('contenu')->nullable();
            $t->string('duree', 40)->nullable();
            $t->boolean('publiee')->default(false);
            $t->unsignedInteger('ordre')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formations');
    }
};
