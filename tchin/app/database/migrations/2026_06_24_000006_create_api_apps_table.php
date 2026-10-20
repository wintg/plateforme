<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_apps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('webhook_url')->nullable();
            $table->string('public_key')->unique();
            $table->string('secret_key');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_apps');
    }
};
