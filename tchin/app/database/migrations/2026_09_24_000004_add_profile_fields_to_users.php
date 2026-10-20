<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le profil : le nom d'utilisateur (qui fait le Tchin ID, « nom@tchin »), le
 * numéro WhatsApp et le sexe. Le nom d'utilisateur est unique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
            $table->string('whatsapp', 30)->nullable()->after('phone');
            $table->string('sexe', 10)->nullable()->after('whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'whatsapp', 'sexe']);
        });
    }
};
