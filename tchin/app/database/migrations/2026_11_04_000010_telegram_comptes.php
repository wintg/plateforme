<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'assistance Telegram (@tchin_ia_bot, 4 nov. 2026) : une ligne par discussion Telegram. Sans compte relié, c'est
 * l'assistance publique ; reliée (e-mail + code), Letou agit sur le compte avec les mêmes règles que sur tchin.tech.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_comptes', function (Blueprint $t) {
            $t->id();
            $t->bigInteger('chat_id')->unique();
            $t->bigInteger('tg_user_id')->nullable()->index();
            $t->string('tg_username', 64)->nullable();
            $t->string('tg_nom', 120)->nullable();
            $t->foreignId('user_id')->nullable()->index();
            $t->unsignedBigInteger('discussion_id')->nullable();
            $t->string('reponse_id', 120)->nullable();
            $t->json('etat')->nullable();
            $t->timestamp('relie_le')->nullable();
            $t->timestamp('vu_le')->nullable();
            $t->unsignedInteger('messages')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_comptes');
    }
};
