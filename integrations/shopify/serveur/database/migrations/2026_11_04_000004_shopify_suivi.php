<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Shopify (4 nov. 2026), le suivi des commandes :
 * - relance : le client qui n'a pas payé reçoit le lien par e-mail (30 min, puis 24 h) ;
 * - annuler_apres : une commande jamais payée est annulée chez Shopify après N heures (0 = jamais) ;
 * - sorte : « attente » (l'app d'attente, moyen manuel) ou « paiements » (l'app officielle de la caisse), une ligne
 *   de chaque par boutique au plus ;
 * - shopify_demandes : un marchand demande l'app Tchin de sa boutique depuis tchin.tech/shopify.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopify_boutiques', function (Blueprint $t) {
            $t->string('sorte', 12)->default('attente')->after('domaine');
            $t->boolean('relance')->default(true)->after('nom_moyen');
            $t->unsignedSmallInteger('annuler_apres')->default(48)->after('relance'); // en heures, 0 = jamais
        });
        Schema::table('shopify_boutiques', function (Blueprint $t) {
            $t->dropUnique(['domaine']);
            $t->unique(['domaine', 'sorte']);
        });

        Schema::table('shopify_commandes', function (Blueprint $t) {
            $t->unsignedTinyInteger('relances')->default(0)->after('statut');
            $t->timestamp('relance_le')->nullable()->after('relances');
            $t->timestamp('annulee_le')->nullable()->after('marquee_le');
        });

        Schema::create('shopify_demandes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('domaine', 120);
            $t->string('statut', 12)->default('nouvelle');   // nouvelle, prete, refusee
            $t->string('lien', 500)->nullable();             // le lien d'installation de l'app du marchand
            $t->string('client_id', 32)->nullable();         // l'app créée pour lui
            $t->string('note', 255)->nullable();             // un mot de Wintg (refus, précision)
            $t->timestamps();
            $t->index(['statut', 'created_at']);
            $t->unique(['user_id', 'domaine']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopify_demandes');
        Schema::table('shopify_commandes', function (Blueprint $t) {
            $t->dropColumn(['relances', 'relance_le', 'annulee_le']);
        });
        Schema::table('shopify_boutiques', function (Blueprint $t) {
            $t->dropUnique(['domaine', 'sorte']);
            $t->unique(['domaine']);
            $t->dropColumn(['sorte', 'relance', 'annuler_apres']);
        });
    }
};
