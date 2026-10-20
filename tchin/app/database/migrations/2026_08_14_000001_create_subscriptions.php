<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Abonnements récurrents.
 |
 | En mobile money il n'existe pas de « jeton de carte » : le moyen de paiement
 | enregistré, c'est le triplet (pays, opérateur, numéro). Le premier paiement,
 | majoré de quelques francs, sert à prouver que ce triplet fonctionne vraiment.
 |
 | Seuls les opérateurs à confirmation par téléphone (flux « push ») peuvent être
 | débités sans le client devant l'écran. Ceux qui exigent un code composé (OTP)
 | ou un passage sur une autre appli (Wave) sont refusés à la souscription.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();   // le marchand
            $table->foreignId('api_app_id')->nullable()->constrained()->nullOnDelete();

            $table->string('reference', 40)->unique();      // notre identifiant public : sub_xxx
            $table->string('external_ref', 80)->nullable(); // l'identifiant du marchand
            $table->string('plan_name', 120);
            $table->text('description')->nullable();

            $table->unsignedBigInteger('amount');                 // par période, hors frais
            $table->string('interval', 12);                       // monthly | quarterly | biannual | yearly
            $table->boolean('fees_on_customer')->default(false);

            $table->string('status', 16)->default('pending')->index(); // pending|active|past_due|cancelled|expired

            $table->string('customer_name', 120)->nullable();
            $table->string('customer_email', 160)->nullable();
            $table->string('customer_phone', 24);

            // Le moyen de paiement enregistré
            $table->string('country', 2);
            $table->string('method', 60);

            $table->unsignedInteger('setup_fee')->default(0);     // les francs ajoutés au 1er paiement
            $table->boolean('remind_email')->default(true);       // rappel au client 3 jours avant
            $table->unsignedTinyInteger('grace_days')->default(3);

            $table->timestamp('activated_at')->nullable();
            $table->timestamp('next_charge_at')->nullable()->index();
            $table->timestamp('last_charge_at')->nullable();
            $table->timestamp('grace_until')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 160)->nullable();

            $table->unsignedInteger('charges_count')->default(0);
            $table->unsignedTinyInteger('failed_streak')->default(0);

            $table->string('callback_url', 500)->nullable();
            $table->string('return_url', 500)->nullable();
            $table->string('env', 10)->default('live');

            $table->timestamps();
            $table->index(['status', 'next_charge_at']);
        });

        Schema::create('subscription_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedInteger('period_no');            // 1 = souscription, 2 = 1re échéance…
            $table->unsignedTinyInteger('attempt_no')->default(1);
            $table->string('status', 16)->default('pending'); // pending|completed|failed
            $table->unsignedBigInteger('amount');             // ce que le client paie réellement
            $table->unsignedInteger('setup_fee')->default(0);
            $table->string('error', 200)->nullable();

            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('charged_at')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'period_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_charges');
        Schema::dropIfExists('subscriptions');
    }
};
