<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le paiement en caisse (20 oct. 2026) : des « écrans clients » (tablette ou téléphone face au client)
 * associés à un compte Business par un code ; la caisse du marchand y envoie un montant par l'API, le
 * client y montre son visage puis tape son Tchin PIN. Les paiements réutilisent paiements_visage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecrans_caisse', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('uid', 40)->unique();            // l'identifiant donné à l'API : ecr_…
            $t->string('nom', 60);
            $t->string('jeton', 64)->nullable()->unique(); // sha256 du jeton gardé par l'appareil
            $t->string('code', 6)->nullable()->index();   // le code d'association, 10 minutes
            $t->dateTime('code_expire')->nullable();
            $t->dateTime('associe_le')->nullable();
            $t->dateTime('vu_le')->nullable();
            $t->dateTime('retire_le')->nullable();
            $t->timestamps();
        });
        Schema::table('paiements_visage', function (Blueprint $t) {
            $t->string('jeton', 40)->nullable()->unique()->after('cle');   // l'identifiant donné à l'API : pvc_…
            $t->unsignedBigInteger('ecran_id')->nullable()->index()->after('marchand_id');
            $t->unsignedBigInteger('api_app_id')->nullable()->after('ecran_id');
            $t->string('env', 5)->default('live')->after('pays');
            $t->string('reference', 120)->nullable()->after('env');
            $t->string('callback_url', 500)->nullable()->after('reference');
            $t->unsignedTinyInteger('essais')->default(0)->after('callback_url');   // essais du visage sur l'écran client
        });
    }

    public function down(): void
    {
        Schema::table('paiements_visage', function (Blueprint $t) {
            $t->dropColumn(['jeton', 'ecran_id', 'api_app_id', 'env', 'reference', 'callback_url', 'essais']);
        });
        Schema::dropIfExists('ecrans_caisse');
    }
};
