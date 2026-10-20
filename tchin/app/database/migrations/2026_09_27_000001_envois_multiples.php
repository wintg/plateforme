<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le multi-envoi (27 sept. 2026) : un lot = plusieurs destinataires payés en une
 * fois. Chaque ligne est un retrait ordinaire (retraits_argent ou
 * retraits_crypto) rattaché au lot, qui part à son tour, dans l'ordre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envois_multiples', function (Blueprint $table) {
            $table->id();
            $table->uuid('jeton')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('genre', 8);                          // argent · crypto
            $table->string('cle', 64);                           // anti double envoi
            $table->unsignedSmallInteger('nb');
            $table->decimal('total_recu', 20, 6);                // ce que reçoivent les destinataires
            $table->decimal('total_frais', 20, 6);               // frais (et activations TRON)
            $table->decimal('total_debite', 20, 6);
            $table->string('statut', 12)->default('en_cours');   // en_cours · termine
            $table->json('resultat')->nullable();                // réussis, échoués, chez l'opérateur
            $table->timestamp('fini_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'cle']);
        });

        Schema::table('retraits_argent', function (Blueprint $table) {
            $table->unsignedBigInteger('lot_id')->nullable()->index();
            $table->unsignedSmallInteger('ordre')->nullable();
            $table->json('repartition')->nullable();             // soldes débités : {"TG": 3000, "BJ": 2000}
        });

        Schema::table('retraits_crypto', function (Blueprint $table) {
            $table->unsignedBigInteger('lot_id')->nullable()->index();
            $table->unsignedSmallInteger('ordre')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('retraits_crypto', fn (Blueprint $t) => $t->dropColumn(['lot_id', 'ordre']));
        Schema::table('retraits_argent', fn (Blueprint $t) => $t->dropColumn(['lot_id', 'ordre', 'repartition']));
        Schema::dropIfExists('envois_multiples');
    }
};
