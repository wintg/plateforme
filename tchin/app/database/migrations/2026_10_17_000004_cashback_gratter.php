<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les cartes à gratter du cashback (17 oct. 2026) : chaque dépôt donne une carte ; ses Tchin
 * n'arrivent sur la carte cadeau qu'une fois grattée. Les gains d'avant sont déjà comptés :
 * ils sont marqués grattés.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cashbacks', 'gratte_le')) {
            Schema::table('cashbacks', function (Blueprint $t) {
                $t->timestamp('gratte_le')->nullable()->after('libelle');
            });
            DB::table('cashbacks')->whereNull('gratte_le')->update(['gratte_le' => DB::raw('created_at')]);
        }
    }

    public function down(): void
    {
        Schema::table('cashbacks', function (Blueprint $t) {
            $t->dropColumn('gratte_le');
        });
    }
};
