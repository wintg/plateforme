<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le transfert d'un Mobile Money à un autre depuis l'espace connecté (27 sept.
 * 2026) : le même que la page publique /envoi, mais gardé dans l'historique du
 * marchand, avec de plus hauts plafonds et les frais du réseau qui paie + ceux
 * du réseau qui reçoit (App\Services\Transferts). L'argent ne passe pas par son
 * solde : il paie depuis son Mobile Money (compte PayDunya du pays qui paie), on
 * le transfère au compte PayDunya du pays qui reçoit, puis on verse — ce
 * dernier temps est un RetraitArgent rattaché (`retraits_argent.transfert_id`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferts', function (Blueprint $table) {
            $table->id();
            $table->uuid('jeton')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('cle', 64);                              // anti double envoi
            $table->string('de_pays', 2);
            $table->string('de_methode', 60);
            $table->string('de_tel', 20);
            $table->string('vers_pays', 2);
            $table->string('vers_methode', 60);
            $table->string('vers_tel', 20);
            $table->unsignedInteger('montant');                     // ce qu'il paie
            $table->decimal('taux_depot', 6, 5);
            $table->decimal('taux_retrait', 6, 5);
            $table->unsignedInteger('frais_depot');
            $table->unsignedInteger('frais_retrait');
            $table->unsignedInteger('frais');
            $table->unsignedInteger('net');                         // ce que reçoit le numéro
            $table->string('statut', 12)->default('paiement');     // paiement · envoi · reussi · echoue · rendu
            $table->string('payin_token', 64)->nullable()->index();
            $table->timestamp('paye_at')->nullable();
            $table->unsignedBigInteger('retrait_argent_id')->nullable();
            $table->string('rendu_pays', 2)->nullable();            // échec du versement : rendu sur ce solde
            $table->unsignedInteger('rendu_montant')->nullable();
            $table->string('motif', 250)->nullable();
            $table->timestamp('fini_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'cle']);
            $table->index(['user_id', 'created_at']);
            $table->index(['statut', 'updated_at']);
        });

        Schema::table('retraits_argent', function (Blueprint $table) {
            $table->unsignedBigInteger('transfert_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('retraits_argent', fn (Blueprint $t) => $t->dropColumn('transfert_id'));
        Schema::dropIfExists('transferts');
    }
};
