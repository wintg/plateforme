<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Que faut-il rejouer sur cet envoi bloqué : le versement, ou le remboursement ?
 *
 * Les deux se retentent automatiquement, mais jamais en même temps sur le même
 * argent — ce drapeau tranche.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->boolean('refund_wanted')->default(false)->after('next_retry_at');
        });
    }

    public function down(): void
    {
        Schema::table('envois', function (Blueprint $t) {
            $t->dropColumn('refund_wanted');
        });
    }
};
