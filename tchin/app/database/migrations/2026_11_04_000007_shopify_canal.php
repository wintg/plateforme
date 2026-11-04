<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Shopify (4 nov. 2026, demandé) :
 * - les liens de paiement des commandes Shopify sont du genre « shopify » : leurs paiements se voient « Shopify » dans
 *   les transactions et Letou peut les compter à part (les liens déjà créés sont marqués ici) ;
 * - un remboursement Mobile Money part au numéro qui a payé (RetraitsArgent) : son jeton est gardé pour le suivre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopify_sessions', function (Blueprint $t) {
            $t->string('retrait_jeton', 64)->nullable()->after('lien_retrait_id');
        });
        $liens = DB::table('shopify_commandes')->whereNotNull('payment_link_id')->pluck('payment_link_id')
            ->merge(DB::table('shopify_sessions')->whereNotNull('payment_link_id')->pluck('payment_link_id'))->unique()->values();
        if ($liens->isNotEmpty()) {
            DB::table('payment_links')->whereIn('id', $liens)->update(['kind' => 'shopify']);
        }
    }

    public function down(): void
    {
        Schema::table('shopify_sessions', function (Blueprint $t) {
            $t->dropColumn('retrait_jeton');
        });
        DB::table('payment_links')->where('kind', 'shopify')->update(['kind' => null]);
    }
};
