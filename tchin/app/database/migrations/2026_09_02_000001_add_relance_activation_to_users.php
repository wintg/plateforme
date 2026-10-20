<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mémoire des relances d'activation.
 *
 * Sans ces deux colonnes, la commande quotidienne ne saurait pas distinguer un
 * compte relancé hier d'un compte jamais contacté, et enverrait tous les jours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('relance_activation_at')->nullable();
            $t->unsignedInteger('relance_activation_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['relance_activation_at', 'relance_activation_count']);
        });
    }
};
