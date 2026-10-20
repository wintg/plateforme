<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');           // personnel | etudiant | business
            $table->string('doc_type');       // cni | passeport | carte_etudiant | carte_electeur
            $table->string('doc_recto');
            $table->string('doc_verso')->nullable();
            $table->string('selfie');         // selfie pris en live
            $table->string('selfie_doc');     // selfie avec le document
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_submissions');
    }
};
