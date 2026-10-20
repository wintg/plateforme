<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un tarif fixe par moyen de paiement, en pour cent : un pour encaisser,
     * un pour verser, seulement quand le type le permet.
     *
     * Publiés sur la page Tarifs. La facturation ne les lit pas encore : elle
     * garde son barème actuel jusqu'à ce qu'on les y branche.
     */
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $t) {
            $t->decimal('payin_fee', 5, 2)->nullable()->after('payout');
            $t->decimal('payout_fee', 5, 2)->nullable()->after('payin_fee');
        });

        // Tarifs de départ, fixés par l'administrateur le 17 sept. 2026.
        DB::table('payment_methods')->where('type', 'mobile_money')->where('payin', true)->update(['payin_fee' => 4.00]);
        DB::table('payment_methods')->where('type', 'mobile_money')->where('payout', true)->update(['payout_fee' => 3.40]);
        DB::table('payment_methods')->where('type', 'card')->where('payin', true)->update(['payin_fee' => 5.00]);

        // Transferts internes : gratuits.
        Setting::put('tarif_transfert_comptes', '0');
        Setting::put('tarif_transfert_soldes', '0');
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $t) {
            $t->dropColumn(['payin_fee', 'payout_fee']);
        });

        Setting::put('tarif_transfert_comptes', null);
        Setting::put('tarif_transfert_soldes', null);
    }
};
