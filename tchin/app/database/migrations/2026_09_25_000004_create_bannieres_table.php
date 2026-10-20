<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Les bannières publicitaires des partenaires, sous la carte de solde de
 * l'accueil : l'admin en dépose plusieurs, elles défilent une à une. Image
 * recadrée à 1600 × 400 (d'abord 1500 × 500, jugé trop haut) (App\Support\Photo::banniere), lien facultatif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bannieres', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('titre', 120)->nullable();
            $table->string('lien', 500)->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bannieres');
    }
};
