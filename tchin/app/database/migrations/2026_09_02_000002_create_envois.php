<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Envois d'argent publics : d'un mobile money vers un autre, sans compte Tchin.
 *
 * Table séparée des `transactions` marchandes : il n'y a ici ni marchand, ni
 * application, ni solde crédité. Ce qu'on doit pouvoir relire plus tard, c'est
 * qui a envoyé à qui, combien, et où en est chacune des deux jambes de
 * l'opération — l'encaissement puis le décaissement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envois', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->unique();

            // Jambe 1 — d'où part l'argent
            $t->string('from_country', 2);
            $t->string('from_method', 60);
            $t->string('from_phone', 30);

            // Jambe 2 — où il arrive
            $t->string('to_country', 2);
            $t->string('to_method', 60);
            $t->string('to_phone', 30);

            $t->unsignedInteger('amount');   // débité de l'expéditeur
            $t->unsignedInteger('fee');      // notre commission
            $t->unsignedInteger('net');      // reçu par le destinataire

            // en_attente → paye → verse → termine, ou echoue / a_rembourser
            $t->string('status', 20)->default('en_attente');
            $t->string('payin_token')->nullable();
            $t->string('payout_token')->nullable();
            $t->text('motif')->nullable();   // raison d'un échec, lisible par l'admin

            $t->string('ip', 45)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();

            // Le plafond « 2 par jour et par numéro » se lit sur ces deux colonnes.
            $t->index(['from_phone', 'created_at']);
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envois');
    }
};
