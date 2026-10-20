<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Le lien de retrait a une image, un titre et une description, comme un lien d'encaissement (19 oct. 2026). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liens_retrait', function (Blueprint $t) {
            $t->string('titre', 80)->nullable()->after('montant');
            $t->string('description', 255)->nullable()->after('titre');
            $t->string('image')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('liens_retrait', function (Blueprint $t) {
            $t->dropColumn(['titre', 'description', 'image']);
        });
    }
};
