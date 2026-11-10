<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les administrateurs du panneau (pas d'adresse e-mail : un identifiant et un mot de passe), et les sessions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 40)->unique();
            $table->string('name')->nullable();
            $table->string('password');
            $table->boolean('actif')->default(true);
            $table->foreignId('cree_par')->nullable();
            $table->timestamp('derniere_connexion_at')->nullable();
            $table->string('derniere_connexion_ip', 45)->nullable();
            $table->timestamp('mot_de_passe_change_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
