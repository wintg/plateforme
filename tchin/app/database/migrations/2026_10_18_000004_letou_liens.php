<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Letou dans le paiement et le rapport du soir (18 oct. 2026) : échanges gardés pour apprendre, visites des liens. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('letou_echanges')) {
            Schema::create('letou_echanges', function (Blueprint $t) {
                $t->id();
                $t->foreignId('payment_link_id')->nullable()->index();
                $t->foreignId('user_id')->nullable()->index(); // le marchand
                $t->text('question');
                $t->text('reponse');
                $t->boolean('utile')->nullable();              // l'avis du client
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('liens_visites')) {
            Schema::create('liens_visites', function (Blueprint $t) {
                $t->foreignId('payment_link_id');
                $t->date('jour');
                $t->unsignedInteger('vues')->default(0);
                $t->primary(['payment_link_id', 'jour']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('letou_echanges');
        Schema::dropIfExists('liens_visites');
    }
};
