<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('country_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('country', 2);
            $table->unsignedBigInteger('balance')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'country']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('country_balances');
    }
};
