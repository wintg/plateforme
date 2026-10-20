<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * La vérification d'identité, refaite (onglet KYC du profil) : elle garde ses
 * propres informations — nom, prénom, date de naissance, entreprise, numéro
 * de la pièce — sans plus toucher au profil. Le type de compte (étudiant,
 * individuel, business) va dans `role` ; une entreprise joint un document
 * qui l'atteste. Le selfie avec la pièce n'est plus demandé.
 *
 * Et la vérification automatique (scripts/kyc/verifier.py) y range son
 * rapport, sa décision proposée, et qui a tranché : l'admin ou l'automate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->string('selfie_doc')->nullable()->change();

            $table->string('nom', 80)->nullable()->after('role');
            $table->string('prenom', 80)->nullable()->after('nom');
            $table->date('date_naissance')->nullable()->after('prenom');
            $table->string('entreprise', 120)->nullable()->after('date_naissance');
            $table->string('doc_numero', 40)->nullable()->index()->after('doc_type');
            $table->string('doc_entreprise')->nullable()->after('doc_verso');

            $table->json('auto_rapport')->nullable()->after('review_note');
            $table->string('auto_decision', 20)->nullable()->after('auto_rapport');
            $table->timestamp('auto_verifie_le')->nullable()->after('auto_decision');
            $table->string('decide_par', 10)->nullable()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->dropIndex(['doc_numero']);
            $table->dropColumn(['nom', 'prenom', 'date_naissance', 'entreprise', 'doc_numero', 'doc_entreprise',
                'auto_rapport', 'auto_decision', 'auto_verifie_le', 'decide_par']);
        });
    }
};
