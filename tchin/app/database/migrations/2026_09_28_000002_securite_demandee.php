<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * La première visite (28 sept. 2026) : le Tchin PIN et la biométrie ne se
 * demandent qu'UNE fois. Qu'il les règle ou qu'il passe (« Plus tard »), la
 * date est notée ; ensuite, tout se fait dans Paramètres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('securite_demandee_at')->nullable()->after('tchin_pin_bloque_jusqu');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('securite_demandee_at');
        });
    }
};
