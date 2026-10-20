<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le marchand branche son compte Tchin à une IA (20 oct. 2026) : OAuth 2.1 du serveur MCP marchand.
 * Les clients (Claude, ChatGPT…) s'enregistrent eux-mêmes ; les jetons ne sont gardés que hachés.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_clients', function (Blueprint $t) {
            $t->id();
            $t->string('client_id', 64)->unique();
            $t->string('nom', 120);
            $t->json('redirect_uris');
            $t->timestamps();
        });
        Schema::create('mcp_jetons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('client_id', 64)->index();
            $t->string('acces_hash', 64)->unique();
            $t->dateTime('acces_expire_at');
            $t->string('rafraichir_hash', 64)->nullable()->unique();
            $t->dateTime('rafraichir_expire_at')->nullable();
            $t->string('portee', 60)->default('marchand');
            $t->dateTime('dernier_usage_at')->nullable();
            $t->dateTime('revoque_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_jetons');
        Schema::dropIfExists('mcp_clients');
    }
};
