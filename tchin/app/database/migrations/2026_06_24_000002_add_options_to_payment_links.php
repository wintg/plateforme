<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_links', function (Blueprint $table) {
            $table->string('logo')->nullable();
            $table->boolean('is_fixed')->default(true);
            $table->string('env', 10)->default('sandbox');
        });

        Schema::table('payment_links', function (Blueprint $table) {
            $table->unsignedBigInteger('amount')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payment_links', function (Blueprint $table) {
            $table->dropColumn(['logo', 'is_fixed', 'env']);
        });
    }
};
