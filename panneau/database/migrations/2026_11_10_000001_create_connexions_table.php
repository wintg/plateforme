<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le journal des connexions : chaque essai, réussi ou non (identifiant tapé, adresse IP, navigateur, motif d'un refus).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connexions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('username_tape', 80);
            $table->string('ip', 45);
            $table->string('navigateur', 255)->nullable();
            $table->boolean('reussie')->default(false);
            $table->string('motif', 40)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connexions');
    }
};
