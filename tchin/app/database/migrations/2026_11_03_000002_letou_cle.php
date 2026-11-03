<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** L'adresse d'une discussion de Letou : une clé de 24 signes au lieu du numéro (3 nov. 2026). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('letou_discussions', 'cle')) {
            Schema::table('letou_discussions', function (Blueprint $t) {
                $t->string('cle', 32)->nullable()->after('id');
            });
        }
        DB::table('letou_discussions')->whereNull('cle')->orderBy('id')->pluck('id')->each(function ($id) {
            DB::table('letou_discussions')->where('id', $id)->update(['cle' => Str::random(24)]);
        });
        Schema::table('letou_discussions', function (Blueprint $t) {
            $t->unique('cle');
        });
    }

    public function down(): void
    {
        Schema::table('letou_discussions', function (Blueprint $t) {
            $t->dropUnique(['cle']);
            $t->dropColumn('cle');
        });
    }
};
