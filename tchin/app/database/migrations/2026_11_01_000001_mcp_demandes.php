<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les demandes préparées par une IA (serveur MCP, 1er nov. 2026) et confirmées sur Tchin avec le Tchin PIN :
 * envoyer, retirer, déplacer de l'argent… Seule l'empreinte du jeton de l'adresse est gardée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_demandes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('client_id', 64)->nullable();
            $t->char('jeton_hash', 64)->unique();
            $t->string('outil', 40);
            $t->json('arguments');
            $t->string('statut', 12)->default('attente'); // attente, en_cours, fait, refuse, echec
            $t->json('resultat')->nullable();
            $t->string('message', 255)->nullable();
            $t->timestamp('expire_at')->nullable();
            $t->timestamp('fait_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_demandes');
    }
};
