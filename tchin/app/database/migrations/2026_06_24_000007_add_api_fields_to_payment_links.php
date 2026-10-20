<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_links', function (Blueprint $table) {
            $table->foreignId('api_app_id')->nullable()->constrained()->nullOnDelete();
            $table->string('return_url')->nullable();
            $table->string('callback_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_links', function (Blueprint $table) {
            $table->dropConstrainedForeignId('api_app_id');
            $table->dropColumn(['return_url', 'callback_url']);
        });
    }
};
