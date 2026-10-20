<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * De quoi prévenir le marchand quand son décaissement se résout.
 *
 * Un versement demandé par l'API n'a pas de lien de paiement : il n'y avait
 * donc nulle part où retrouver l'adresse à rappeler, ni la clé pour signer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->string('callback_url', 500)->nullable()->after('source');
            $t->unsignedBigInteger('api_app_id')->nullable()->after('payment_link_id');
            $t->index('api_app_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->dropIndex(['api_app_id']);
            $t->dropColumn(['callback_url', 'api_app_id']);
        });
    }
};
