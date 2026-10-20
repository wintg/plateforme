<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Les réglages de la page Paramètres, et la fermeture d'un compte.
 *
 *  - notif_actives / notif_types : les notifications qu'il veut recevoir
 *    (types null = tous) ;
 *  - releve_mensuel : le relevé du mois passé par e-mail, le 1er ;
 *  - timezone : le fuseau dans lequel le site lui montre les dates ;
 *  - closed_at / closed_email / purge_at : un compte supprimé par son
 *    titulaire. Le compte est fermé tout de suite ; ses vérifications, ses
 *    transactions et ses contrats restent conservés jusqu'à purge_at (dix ans).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notif_actives')->default(true)->after('partner');
            $table->json('notif_types')->nullable()->after('notif_actives');
            $table->boolean('releve_mensuel')->default(false)->after('notif_types');
            $table->string('timezone', 64)->nullable()->after('releve_mensuel');
            $table->timestamp('closed_at')->nullable()->after('timezone');
            $table->string('closed_email')->nullable()->after('closed_at');
            $table->timestamp('purge_at')->nullable()->index()->after('closed_email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['purge_at']);
            $table->dropColumn(['notif_actives', 'notif_types', 'releve_mensuel', 'timezone', 'closed_at', 'closed_email', 'purge_at']);
        });
    }
};
