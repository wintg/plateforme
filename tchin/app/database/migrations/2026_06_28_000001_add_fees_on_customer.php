<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_links', function (Blueprint $t) {
            $t->boolean('fees_on_customer')->default(false)->after('is_fixed');
        });
        Schema::table('api_apps', function (Blueprint $t) {
            $t->boolean('fees_on_customer')->default(false)->after('webhook_url');
        });
    }

    public function down(): void
    {
        Schema::table('payment_links', function (Blueprint $t) {
            $t->dropColumn('fees_on_customer');
        });
        Schema::table('api_apps', function (Blueprint $t) {
            $t->dropColumn('fees_on_customer');
        });
    }
};
