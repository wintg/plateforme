<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * La date d'expiration de la pièce (elle doit rester valable au moins trois
 * mois après la demande) et les gestes réussis au selfie (vivacité :
 * « gauche,droite,bouche », ou « non » s'ils n'ont pas pu être contrôlés).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->date('doc_expiration')->nullable()->after('doc_numero');
            $table->string('vivacite', 40)->nullable()->after('selfie');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->dropColumn(['doc_expiration', 'vivacite']);
        });
    }
};
