<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Le panneau ne parle plus que du serveur actuel : les mesures de l'ancien serveur sont effacées. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('mesures_vps')->where('serveur', '!=', 'nouveau')->delete();
    }

    public function down(): void
    {
        //
    }
};
