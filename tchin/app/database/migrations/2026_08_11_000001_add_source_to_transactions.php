<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Distingue l'origine d'une transaction : 'api' (appel du marchand depuis son site)
 | ou 'dashboard' (action faite dans l'espace Tchin). Nécessaire pour n'offrir les
 | décaissements gratuits du parrainage QUE sur ceux effectués par API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('source', 20)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
