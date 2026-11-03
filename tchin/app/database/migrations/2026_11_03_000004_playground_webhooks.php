<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** La boîte à webhooks du playground (demo.tchin.tech, 3 nov. 2026) : gardée 3 jours, 200 par boîte au plus. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('playground_webhooks')) {
            return;
        }
        Schema::create('playground_webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('boite', 32)->index();
            $t->json('entetes')->nullable();
            $t->json('donnees')->nullable();
            $t->boolean('signature_ok')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playground_webhooks');
    }
};
