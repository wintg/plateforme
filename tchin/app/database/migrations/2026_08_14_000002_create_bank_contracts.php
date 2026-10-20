<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Contrat d'ouverture de la banque Tchin.
 |
 | Tant qu'il n'est pas signé, la page Banque n'affiche que le contrat.
 | Une fois signé, on garde le texte servi, les informations saisies et la
 | signature : un contrat doit rester lisible tel qu'il a été accepté, même
 | si le modèle change ensuite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('reference', 40)->unique();
            $table->string('version', 20)->default('1.0');

            $table->json('fields')->nullable();          // ce que le titulaire a rempli
            $table->string('signature_path', 200)->nullable();
            $table->string('pdf_path', 200)->nullable();

            $table->timestamp('signed_at')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_agent', 255)->nullable();

            $table->timestamps();
            $table->index(['user_id', 'signed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_contracts');
    }
};
