<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 20)->nullable()->unique();
            $table->boolean('referral_code_locked')->default(false);
            $table->unsignedBigInteger('referred_by')->nullable();
            $table->integer('referral_balance_momo')->default(0);
            $table->integer('referral_balance_crypto')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'referral_code',
                'referral_code_locked',
                'referred_by',
                'referral_balance_momo',
                'referral_balance_crypto',
            ]);
        });
    }
};
