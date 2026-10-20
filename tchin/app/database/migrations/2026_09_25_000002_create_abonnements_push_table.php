<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Les appareils abonnés aux notifications push (Web Push) : un navigateur =
 * une adresse chez son service push (Google, Mozilla, Apple…) et ses deux clés
 * de chiffrement. Un compte peut en avoir plusieurs (téléphone, ordinateur).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnements_push', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // L'adresse est longue : on la retrouve par son empreinte (sha256).
            $table->char('empreinte', 64)->unique();
            $table->text('endpoint');
            $table->string('p256dh', 120);
            $table->string('auth', 40);
            $table->string('appareil', 190)->nullable();
            $table->timestamp('dernier_envoi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnements_push');
    }
};
