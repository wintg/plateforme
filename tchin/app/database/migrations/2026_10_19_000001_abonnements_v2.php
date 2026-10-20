<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abonnements v2 (19 oct. 2026) : le client choisit son moyen dans la feuille de paiement
 * (Mobile Money, compte Tchin, crypto) ; chaque échéance a son lien de paiement ; le client
 * Tchin peut annuler une échéance (« Demandes de paiement »).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $t) {
            if (! Schema::hasColumn('subscriptions', 'moyen')) {
                $t->string('moyen', 10)->nullable()->after('method');            // momo | tchin | crypto | lien
                $t->foreignId('payeur_id')->nullable()->after('moyen');            // le compte Tchin qui paie
                $t->string('source', 10)->nullable()->after('payeur_id');          // combine | cfa | crypto (Tchin)
                $t->string('crypto_devise', 8)->nullable()->after('source');
                $t->timestamp('consent_at')->nullable()->after('crypto_devise');
                $t->unsignedInteger('skip_period')->nullable()->after('consent_at'); // échéance annulée par le client
            }
        });
        Schema::table('subscriptions', function (Blueprint $t) {
            $t->string('customer_phone', 24)->nullable()->change();
            $t->string('country', 2)->nullable()->change();
            $t->string('method', 60)->nullable()->change();
        });
        Schema::table('subscription_charges', function (Blueprint $t) {
            if (! Schema::hasColumn('subscription_charges', 'payment_link_id')) {
                $t->foreignId('payment_link_id')->nullable()->after('transaction_id')->index();
            }
        });
        Schema::table('payment_links', function (Blueprint $t) {
            if (! Schema::hasColumn('payment_links', 'subscription_id')) {
                $t->foreignId('subscription_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_links', fn (Blueprint $t) => $t->dropColumn('subscription_id'));
        Schema::table('subscription_charges', fn (Blueprint $t) => $t->dropColumn('payment_link_id'));
        Schema::table('subscriptions', fn (Blueprint $t) => $t->dropColumn(['moyen', 'payeur_id', 'source', 'crypto_devise', 'consent_at', 'skip_period']));
    }
};
