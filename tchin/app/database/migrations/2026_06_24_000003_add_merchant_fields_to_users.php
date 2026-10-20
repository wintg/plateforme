<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('business_name')->nullable()->after('name');
            $table->string('kyc_status')->default('none')->after('business_name'); // none | pending | approved | rejected
            $table->unsignedBigInteger('balance')->default(0)->after('kyc_status'); // solde en FCFA
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['business_name', 'kyc_status', 'balance']);
        });
    }
};
