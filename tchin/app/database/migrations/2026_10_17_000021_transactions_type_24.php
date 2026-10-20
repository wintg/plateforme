<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** 17 oct. 2026 : « referral_transfer » (17 lettres) ne tenait pas dans varchar(12) ; les valeurs ne changent pas (sceau intact). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE transactions MODIFY type VARCHAR(24) NOT NULL DEFAULT 'payment'");
    }

    public function down(): void
    {
    }
};
