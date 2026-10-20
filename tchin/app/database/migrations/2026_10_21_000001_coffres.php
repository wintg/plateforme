<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le coffre de la banque Tchin (20 oct. 2026) : de l'argent mis de côté par des dépôts Mobile Money
 * réguliers, bloqué jusqu'à une date choisie, puis versé sur un numéro (ou crédité sur le solde).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coffres', function (Blueprint $t) {
            $t->id();
            $t->uuid('jeton')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('contrat_id')->nullable();
            $t->string('pays', 2);
            $t->string('methode', 40);                 // le réseau qui paie chaque dépôt
            $t->string('telephone', 20);
            $t->unsignedInteger('montant');            // à chaque dépôt (frais compris)
            $t->string('frequence_unite', 8);          // jour · semaine · mois
            $t->unsignedTinyInteger('frequence_n');
            $t->decimal('taux_depot', 7, 5);
            $t->string('vers_methode', 40);            // le réseau qui reçoit à la fin
            $t->string('vers_tel', 20);
            $t->dateTime('debut_at');
            $t->dateTime('fin_at');                    // le déblocage
            $t->dateTime('prochaine_at')->nullable();  // le prochain dépôt demandé
            $t->unsignedBigInteger('solde')->default(0);   // ce qui est dans le coffre (net des frais de dépôt)
            $t->unsignedInteger('deposes')->default(0);
            $t->unsignedInteger('manques')->default(0);
            $t->unsignedTinyInteger('manques_suite')->default(0);
            // actif · pause (3 dépôts manqués de suite) · arrete (plus de dépôts) · versement · verse · credite · vide
            $t->string('statut', 12)->default('actif')->index();
            $t->unsignedBigInteger('retrait_argent_id')->nullable();
            $t->unsignedBigInteger('verse_net')->nullable();
            $t->string('motif', 250)->nullable();
            $t->dateTime('debloque_at')->nullable();
            $t->timestamps();
        });
        Schema::create('coffre_versements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('coffre_id')->constrained('coffres')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->dateTime('echeance_at');
            $t->unsignedInteger('montant');
            $t->unsignedInteger('frais');
            $t->unsignedInteger('net');
            $t->string('payin_token', 64)->nullable()->index();
            $t->string('statut', 10)->default('demande');  // demande · paye · manque
            $t->string('motif', 250)->nullable();
            $t->dateTime('paye_at')->nullable();
            $t->timestamps();
            $t->unique(['coffre_id', 'echeance_at']);
        });
        Schema::table('retraits_argent', function (Blueprint $t) {
            $t->unsignedBigInteger('coffre_id')->nullable()->after('transfert_id');
        });
    }

    public function down(): void
    {
        Schema::table('retraits_argent', function (Blueprint $t) {
            $t->dropColumn('coffre_id');
        });
        Schema::dropIfExists('coffre_versements');
        Schema::dropIfExists('coffres');
    }
};
