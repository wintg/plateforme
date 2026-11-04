<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Shopify (4 nov. 2026) : les boutiques reliées à un compte Tchin, et leurs commandes à payer avec Tchin.
 * La boutique choisit « Tchin » (un moyen de paiement manuel) ; la page de confirmation propose « Payer avec Tchin » ;
 * quand Tchin confirme, la commande est marquée payée dans Shopify (App\Services\Shopify).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopify_boutiques', function (Blueprint $t) {
            $t->id();
            $t->string('domaine', 120)->unique();            // boutique.myshopify.com
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('api_app_id')->nullable()->constrained('api_apps')->nullOnDelete();
            $t->text('jeton_acces')->nullable();              // chiffré (APP_KEY), jamais affiché
            $t->string('portees', 255)->nullable();
            $t->string('nom', 160)->nullable();
            $t->string('devise', 8)->nullable();
            $t->boolean('developpement')->default(false);     // boutique de développement (Shopify Partner)
            $t->string('nom_moyen', 80)->default('Tchin');    // le nom du moyen de paiement manuel dans Shopify
            $t->string('mode', 5)->default('test');           // test ou live
            $t->string('liaison', 64)->nullable()->unique();  // jeton à usage unique pour relier la boutique au compte
            $t->timestamp('liaison_expire')->nullable();
            $t->timestamp('installee_le')->nullable();
            $t->timestamp('desinstallee_le')->nullable();
            $t->timestamps();
        });

        Schema::create('shopify_commandes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shopify_boutique_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('commande_id');            // l'identifiant numérique de la commande chez Shopify
            $t->string('nom', 40)->nullable();                // #1001
            $t->unsignedBigInteger('montant');                // en F CFA
            $t->foreignId('payment_link_id')->nullable()->constrained()->nullOnDelete();
            $t->string('statut', 20)->default('pending');     // pending, marquee (payée dans Shopify), test, cancelled
            $t->string('mode', 5)->default('test');
            $t->string('page_commande', 500)->nullable();     // la page de la commande chez Shopify (retour du client)
            $t->timestamp('payee_le')->nullable();
            $t->timestamp('marquee_le')->nullable();
            $t->string('erreur', 255)->nullable();
            $t->timestamps();
            $t->unique(['shopify_boutique_id', 'commande_id']);
            $t->index(['statut', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopify_commandes');
        Schema::dropIfExists('shopify_boutiques');
    }
};
