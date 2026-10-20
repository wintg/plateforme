<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les plateformes du groupe (letou, Kiakou) agissent sur le compte Tchin de leurs utilisateurs (22 oct. 2026).
 * Un accès par utilisateur et par plateforme, ouvert à la connexion, coupé depuis Tchin. Seule l'empreinte
 * SHA-256 du jeton est gardée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acces_partenaires', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('partenaire', 30);
            $t->string('jeton_hash', 64)->unique();
            $t->dateTime('dernier_usage_at')->nullable();
            $t->dateTime('revoque_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'partenaire']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acces_partenaires');
    }
};
