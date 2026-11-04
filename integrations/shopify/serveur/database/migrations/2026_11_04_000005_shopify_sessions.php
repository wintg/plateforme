<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Shopify (4 nov. 2026) : l'app officielle « Tchin » dans la caisse de Shopify (Payments Partner, extension de
 * paiement « offsite »). Shopify ouvre une session de paiement (le client est redirigé vers la page Tchin), puis des
 * sessions de remboursement. Une ligne par session, identifiée par l'id que donne Shopify (idempotence).
 * Voir App\Services\ShopifyPaiements.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopify_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shopify_boutique_id')->constrained()->cascadeOnDelete();
            $t->string('sorte', 14);                              // paiement, remboursement
            $t->string('shopify_id', 120);                        // l'id de la session chez Shopify
            $t->string('gid', 190);                               // gid://shopify/PaymentSession/… ou RefundSession/…
            $t->string('groupe', 120)->nullable();                // paiement : le groupe (la commande) chez Shopify
            $t->string('paiement_id', 120)->nullable();           // remboursement : la session de paiement remboursée
            $t->string('jeton', 40)->nullable()->unique();        // paiement : l'adresse de retour du client
            $t->unsignedBigInteger('montant');                    // en F CFA
            $t->boolean('test')->default(false);
            $t->foreignId('payment_link_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('lien_retrait_id')->nullable(); // remboursement : le lien de retrait du client
            $t->unsignedBigInteger('rembourse')->nullable();      // remboursement : la part créditée rendue (avant frais de retrait)
            $t->text('email')->nullable();                        // chiffré : l'e-mail du client (pour un remboursement)
            $t->text('annuler_url')->nullable();                  // paiement : le retour à la caisse si le client renonce
            $t->text('suite_url')->nullable();                    // la page où Shopify attend le client après la résolution
            $t->string('statut', 14)->default('ouverte');         // ouverte, en_attente, resolue, rejetee
            $t->timestamp('attente_expire')->nullable();          // paiement en attente (Mobile Money à valider)
            $t->string('erreur', 255)->nullable();
            $t->timestamps();
            $t->unique(['sorte', 'shopify_id']);
            $t->index(['statut', 'created_at']);
            $t->index('paiement_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopify_sessions');
    }
};
