<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Une adresse TRON FIXE par client (25 sept. 2026), comme sur les plateformes
 * d'échange. Avant, chaque dépôt avait son adresse neuve : le réseau TRON
 * faisait payer 1,1 TRX de « déblocage » (activation) au client à CHAQUE dépôt.
 * Désormais seulement au premier.
 *
 * depots_crypto garde l'historique : une ligne par demande de dépôt, remplie par
 * le virement qui arrive (txid unique : un virement n'est crédité qu'une fois).
 * Un virement arrivé sans demande en cours crée sa propre ligne.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adresses_crypto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('reseau', 12)->default('TRON');
            $table->string('adresse', 64)->unique();
            $table->text('cle');                                 // clé privée PEM, chiffrée (Crypt / APP_KEY)
            $table->timestamp('activee_at')->nullable();         // a déjà reçu : plus de déblocage à payer
            $table->boolean('a_rapatrier')->default(false);      // un crédit attend son renvoi vers le principal
            $table->decimal('rapatrie', 20, 6)->default(0);
            $table->string('rapatrie_txid', 80)->nullable();
            $table->timestamp('rapatrie_at')->nullable();
            $table->timestamp('verifiee_at')->nullable();
            $table->timestamps();
        });

        Schema::table('depots_crypto', function (Blueprint $table) {
            $table->dropUnique(['adresse']);
            $table->index('adresse');
            $table->text('cle')->nullable()->change();           // les nouvelles demandes n'ont plus de clé à elles
            $table->unique('txid');
        });

        // Reprise : l'adresse d'un client qui a déjà reçu des TRON (donc déjà
        // débloquée) devient son adresse fixe.
        foreach (DB::table('depots_crypto')->where('recu', '>', 0)->whereNotNull('cle')->orderBy('id')->get() as $d) {
            DB::table('adresses_crypto')->updateOrInsert(['user_id' => $d->user_id], [
                'adresse'     => $d->adresse,
                'cle'         => $d->cle,
                'activee_at'  => $d->recu_at ?? $d->created_at,
                'rapatrie'    => $d->rapatrie,
                'rapatrie_txid' => $d->rapatrie_txid,
                'rapatrie_at' => $d->rapatrie_at,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // Les demandes d'essai jamais payées (adresses à usage unique) : expirées.
        DB::table('depots_crypto')->where('statut', 'attente')->update(['statut' => 'expire']);
    }

    public function down(): void
    {
        Schema::table('depots_crypto', function (Blueprint $table) {
            $table->dropUnique(['txid']);
            $table->dropIndex(['adresse']);
        });
        Schema::dropIfExists('adresses_crypto');
    }
};
