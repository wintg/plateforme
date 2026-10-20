<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Parrainage v2 (17 oct. 2026) : la date du lien parrain-filleul (90 jours de cartes Cashback). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'parraine_le')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('parraine_le')->nullable()->after('referred_by');
            });
        }
        DB::table('users')->whereNotNull('referred_by')->whereNull('parraine_le')->update(['parraine_le' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('parraine_le');
        });
    }
};
