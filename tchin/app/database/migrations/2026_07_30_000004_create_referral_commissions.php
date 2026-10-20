<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            // Une seule commission par transaction (garde-fou anti double-paiement).
            $table->unsignedBigInteger('transaction_id')->unique();
            $table->unsignedBigInteger('parrain_id')->index();   // celui qui touche
            $table->unsignedBigInteger('filleul_id')->index();   // le marchand
            $table->string('kind', 10)->default('momo');         // momo | crypto
            $table->integer('amount')->default(0);               // commission versée au parrain
            $table->integer('tchin_fee')->default(0);            // frais Tchin sur la transaction
            $table->integer('provider_fee')->default(0);         // frais PayDunya estimés
            $table->integer('margin')->default(0);               // marge réelle Tchin
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
    }
};
