<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Les mesures des serveurs lues chez Hostinger (un point toutes les 30 min) : processeur, mémoire, disque, trafic. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesures_vps', function (Blueprint $table) {
            $table->id();
            $table->string('serveur', 20);
            $table->timestamp('moment');
            $table->float('cpu')->default(0);
            $table->unsignedBigInteger('ram')->default(0);
            $table->unsignedBigInteger('disque')->default(0);
            $table->unsignedBigInteger('entrant')->default(0);
            $table->unsignedBigInteger('sortant')->default(0);
            $table->unsignedInteger('uptime')->default(0);
            $table->unique(['serveur', 'moment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesures_vps');
    }
};
