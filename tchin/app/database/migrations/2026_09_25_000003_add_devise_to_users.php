<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * La devise choisie par le marchand (bouton rond en haut de l'accueil) :
 * XOF, XAF, USD, EUR, INR ou CNY (App\Support\Devises). Vide : celle de son
 * pays (XAF au Cameroun, XOF ailleurs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->char('devise', 3)->nullable()->after('timezone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('devise');
        });
    }
};
