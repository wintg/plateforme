<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le motif d'un refus peut réunir plusieurs raisons (« nom … ; numéro … ») :
 * 255 caractères ne suffisent plus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->text('review_note')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->string('review_note', 255)->nullable()->change();
        });
    }
};
