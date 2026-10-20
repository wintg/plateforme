<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * La biométrie (28 sept. 2026) : l'empreinte ou le visage du téléphone
 * confirment un envoi à la place du Tchin PIN (App\Support\Biometrie, WebAuthn).
 * On ne garde que la CLÉ PUBLIQUE de chaque appareil : l'empreinte, elle, ne
 * quitte jamais le téléphone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biometries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('credential_id', 512)->unique();          // base64url, donné par l'appareil
            $table->text('cle_publique');                            // PEM (SubjectPublicKeyInfo)
            $table->smallInteger('alg');                             // -7 (ES256) ou -257 (RS256)
            $table->unsignedBigInteger('compteur')->default(0);      // signCount de l'appareil
            $table->string('appareil', 120)->nullable();             // le navigateur, pour s'y retrouver
            $table->timestamp('utilisee_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometries');
    }
};
