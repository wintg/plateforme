<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Les retraits Mobile Money du tableau de bord (26 sept. 2026), suivis étape par
 * étape (App\Services\RetraitsArgent) : le transfert entre les comptes PayDunya
 * des deux pays s'il le faut, puis le versement sur le numéro. Chaque jeton
 * PayDunya est noté AVANT de soumettre : on relit toujours son vrai statut avant
 * de refaire quoi que ce soit (doc PayDunya : created → resoumettre, pending →
 * attendre, success / failed → clore).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retraits_argent', function (Blueprint $table) {
            $table->id();
            $table->uuid('jeton')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('transaction_id')->nullable()->index();
            $table->string('cle', 64);                          // anti double envoi (fenêtre du client)
            $table->char('pays_source', 2);                     // le solde débité
            $table->char('pays_reception', 2);                  // le pays du numéro qui reçoit
            $table->string('methode', 40);                      // le réseau (code Tchin)
            $table->string('telephone', 20);                    // numéro national
            $table->unsignedInteger('montant');                 // débité du solde
            $table->decimal('taux_frais', 8, 5);
            $table->unsignedInteger('frais');
            $table->unsignedInteger('net');                     // ce que reçoit le numéro
            $table->string('etape', 12);                        // transfert · versement · fini
            $table->string('statut', 12)->default('en_cours');  // en_cours · reussi · echoue
            $table->string('jeton_transfert', 80)->nullable()->index();
            $table->timestamp('transfert_soumis_at')->nullable();
            $table->timestamp('transfere_at')->nullable();
            $table->string('jeton_versement', 80)->nullable()->index();
            $table->timestamp('soumis_at')->nullable();
            $table->unsignedInteger('soumissions')->default(0);
            $table->string('statut_pd', 12)->nullable();        // le dernier statut lu chez PayDunya
            $table->unsignedInteger('tentatives')->default(0);
            $table->string('erreur', 255)->nullable();          // pour l'équipe
            $table->string('motif', 255)->nullable();           // pour le client, en cas d'échec
            $table->timestamp('fini_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'cle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retraits_argent');
    }
};
