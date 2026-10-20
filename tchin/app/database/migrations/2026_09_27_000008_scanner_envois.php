<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le scanner (27 sept. 2026) : envoyer de l'argent ou des TRX à un autre compte
 * Tchin, trouvé par son QR code (le Tchin ID) ou saisi à la main
 * (App\Services\EnvoisComptes). Chaque envoi se confirme par le Tchin PIN
 * (6 chiffres, défini au premier usage du scanner, gardé haché).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('tchin_pin')->nullable()->after('password');                      // haché (bcrypt)
            $table->unsignedTinyInteger('tchin_pin_essais')->default(0)->after('tchin_pin'); // erreurs de suite
            $table->timestamp('tchin_pin_bloque_jusqu')->nullable()->after('tchin_pin_essais');
        });

        Schema::create('envois_comptes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();          // qui envoie
            $table->foreignId('destinataire_id')->constrained('users')->cascadeOnDelete();
            $table->string('cle', 64);                                               // anti double envoi
            $table->string('nature', 8);                                             // argent · trx
            $table->string('de', 2)->nullable();                                     // argent : son solde pays
            $table->string('vers', 2)->nullable();                                   // argent : le solde pays du destinataire
            $table->decimal('montant', 20, 6);                                       // FCFA ou TRX
            $table->decimal('frais', 20, 6)->default(0);
            $table->decimal('net', 20, 6);                                           // ce que reçoit le destinataire
            $table->string('via', 8)->nullable();                                    // scan · photo · id · recent
            $table->unsignedBigInteger('transaction_out_id')->nullable();
            $table->unsignedBigInteger('transaction_in_id')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'cle']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envois_comptes');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tchin_pin', 'tchin_pin_essais', 'tchin_pin_bloque_jusqu']);
        });
    }
};
