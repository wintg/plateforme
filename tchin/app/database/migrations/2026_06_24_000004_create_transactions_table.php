<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_link_id')->nullable()->constrained()->nullOnDelete();
            $table->string('country', 2)->nullable();
            $table->string('method')->nullable();        // code opérateur
            $table->string('method_name')->nullable();   // nom affiché
            $table->unsignedBigInteger('amount');        // montant payé par le client
            $table->unsignedBigInteger('fee')->default(0);   // commission Tchin (5%)
            $table->unsignedBigInteger('net')->default(0);   // crédité au marchand
            $table->string('customer_name')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('status')->default('completed');
            $table->string('env', 10)->default('live');
            $table->string('provider_token')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
