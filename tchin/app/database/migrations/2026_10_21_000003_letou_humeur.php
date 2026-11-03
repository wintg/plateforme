<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** L'humeur de Letou pour chaque réponse (21 oct. 2026) : l'état animé montré à côté (images/letou/) ; et ses étapes de réflexion. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letou_messages', function (Blueprint $t) {
            $t->string('humeur', 20)->nullable()->after('live');
            $t->json('etapes')->nullable()->after('humeur'); // ce que Letou a fait pour répondre (la réflexion visible)
        });
    }

    public function down(): void
    {
        Schema::table('letou_messages', function (Blueprint $t) {
            $t->dropColumn(['humeur', 'etapes']);
        });
    }
};
