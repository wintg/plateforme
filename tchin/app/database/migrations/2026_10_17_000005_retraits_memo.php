<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** GRAM (17 oct. 2026) : le commentaire (mémo) d'un retrait, exigé par les plateformes pour créditer. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('retraits_crypto', 'memo')) {
            Schema::table('retraits_crypto', function (Blueprint $t) {
                $t->string('memo', 120)->nullable()->after('adresse');
            });
        }
    }

    public function down(): void
    {
        Schema::table('retraits_crypto', function (Blueprint $t) {
            $t->dropColumn('memo');
        });
    }
};
