<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Les relances et les remises des liens de paiement (18 oct. 2026) : voir App\Services\Relances. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reponses_formulaire', 'relance_le')) {
            Schema::table('reponses_formulaire', function (Blueprint $t) {
                $t->timestamp('relance_le')->nullable();
            });
        }
        if (! Schema::hasTable('remises_paiement')) {
            Schema::create('remises_paiement', function (Blueprint $t) {
                $t->id();
                $t->uuid('code')->unique();
                $t->foreignId('payment_link_id')->index();
                $t->string('email', 160);
                $t->decimal('taux', 6, 4);
                $t->string('raison', 12);              // abandon | echec
                $t->string('provider_token', 120)->nullable();
                $t->unsignedInteger('montant')->default(0); // F offerts par Tchin
                $t->timestamp('expire_le');
                $t->timestamp('utilise_le')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remises_paiement');
    }
};
