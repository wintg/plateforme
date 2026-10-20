<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * « Recevoir » par l'API (19 oct. 2026) : le marchand crée le lien de retrait depuis son serveur et
 * l'ouvre dans la feuille du kit (TchinPay.receive) ; l'e-mail devient facultatif ; le webhook part
 * vers son callback_url à chaque changement d'état.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liens_retrait', function (Blueprint $t) {
            $t->foreignId('api_app_id')->nullable()->after('user_id')->index();
            $t->string('callback_url', 500)->nullable()->after('message');
            $t->string('external_ref', 80)->nullable()->after('callback_url');
            $t->string('notifie', 12)->nullable()->after('statut');   // le dernier état envoyé au webhook
            $t->string('email', 160)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('liens_retrait', function (Blueprint $t) {
            $t->dropColumn(['api_app_id', 'callback_url', 'external_ref', 'notifie']);
        });
    }
};
