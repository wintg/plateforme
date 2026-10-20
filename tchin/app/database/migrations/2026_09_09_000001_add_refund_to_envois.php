<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * De quoi rembourser pour de vrai, et relancer tout seul.
 *
 * `refund_token` / `refunded_at` prouvent qu'un remboursement a bien ete execute
 * chez l'operateur — jusqu'ici « Rembourse » n'etait qu'un mot dans une colonne.
 * `retries` / `next_retry_at` portent la relance automatique des versements
 * bloques par une fermeture de canal chez le fournisseur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->string('refund_token')->nullable()->after('payout_token');
            $t->timestamp('refunded_at')->nullable()->after('sent_at');
            $t->unsignedSmallInteger('retries')->default(0)->after('refunded_at');
            $t->timestamp('next_retry_at')->nullable()->after('retries');
        });
    }

    public function down(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->dropColumn(['refund_token', 'refunded_at', 'retries', 'next_retry_at']);
        });
    }
};
