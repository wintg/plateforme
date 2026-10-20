<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les vérifications d'identité demandées par l'API (17 oct. 2026) : un marchand
 * vérifie SES clients avec notre moteur, dans notre fenêtre (bottom sheet sur
 * téléphone, code QR sur ordinateur), et chaque vérification est payée sur son
 * solde Tchin. Rien à voir avec le KYC des comptes Tchin (kyc_submissions).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_api_verifications', function (Blueprint $t) {
            $t->id();
            $t->string('jeton', 40)->unique();                 // l'identifiant public : kyc_…
            $t->foreignId('api_app_id')->constrained('api_apps')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();   // le marchand, qui paie
            $t->string('env', 10)->default('live');
            $t->string('reference', 120)->nullable();         // la référence du marchand
            $t->string('callback_url', 500)->nullable();
            // cree → ouvert → soumis → approuve | refuse | a_revoir ; ou expire (jamais envoyé, rien de payé).
            $t->string('statut', 20)->default('cree')->index();

            $t->string('nom', 80)->nullable();
            $t->string('prenom', 80)->nullable();
            $t->date('date_naissance')->nullable();
            $t->string('doc_type', 30)->nullable();
            $t->string('doc_numero', 40)->nullable();
            $t->date('doc_expiration')->nullable();
            $t->string('doc_recto')->nullable();
            $t->string('doc_verso')->nullable();
            $t->string('selfie')->nullable();
            $t->string('vivacite', 40)->nullable();

            $t->json('auto_rapport')->nullable();
            $t->unsignedTinyInteger('score')->nullable();
            $t->string('motif', 500)->nullable();

            $t->unsignedInteger('frais')->default(0);
            $t->unsignedBigInteger('transaction_id')->nullable();

            $t->timestamp('ouvert_le')->nullable();
            $t->timestamp('soumis_le')->nullable();
            $t->timestamp('termine_le')->nullable();
            $t->timestamp('expire_le')->nullable();
            $t->timestamp('photos_effacees_le')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_api_verifications');
    }
};
