<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les formulaires de paiement (18 oct. 2026) : un lien peut être un formulaire (ses questions en
 * JSON), et chaque client qui le remplit laisse une réponse, reliée ensuite à son paiement.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payment_links', 'kind')) {
            Schema::table('payment_links', function (Blueprint $t) {
                $t->string('kind', 12)->default('encaissement')->after('token');
                $t->json('formulaire')->nullable()->after('description');
            });
        }
        if (! Schema::hasTable('reponses_formulaire')) {
            Schema::create('reponses_formulaire', function (Blueprint $t) {
                $t->id();
                $t->foreignId('payment_link_id')->index();
                $t->uuid('jeton')->unique();
                $t->json('reponses');
                $t->string('email', 160)->nullable();
                $t->string('provider_token', 120)->nullable()->index(); // le paiement Mobile Money
                $t->uuid('paiement_crypto_jeton')->nullable()->index(); // ou le paiement crypto
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reponses_formulaire');
    }
};
