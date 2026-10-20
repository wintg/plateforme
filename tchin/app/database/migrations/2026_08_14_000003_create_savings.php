<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un compte d'épargne par pays : l'argent ne traverse pas les zones
        // monétaires, l'épargne suit donc le même découpage que les soldes.
        Schema::create('savings_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('country', 2);
            $table->unsignedBigInteger('balance')->default(0);
            // Intérêts courus non encore versés : on garde les décimales, un
            // franc se gagne en plusieurs jours.
            $table->decimal('accrued', 20, 6)->default(0);
            $table->unsignedBigInteger('interest_total')->default(0);
            $table->date('last_accrued_on')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'country']);
        });

        // Le relevé de l'épargne : dépôts, retraits et intérêts versés.
        Schema::create('savings_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('savings_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('country', 2);
            $table->string('type', 20);                     // deposit | withdraw | interest
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('balance_after');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'country', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_entries');
        Schema::dropIfExists('savings_accounts');
    }
};
