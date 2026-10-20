<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les cryptos en base (29 sept. 2026, demandé : « ajoute-les en base avec leurs tarifs,
 * c'est ce qu'on lit pour la page Tarifs et l'accueil »). Jusque-là seul le TRON y était
 * (code « tron ») ; USDT, BNB et SOL n'existaient que dans le code. Une ligne par pays où
 * le TRON existe, à sa position : encaissement (dépôt) 2 %, pas de versement (les
 * retraits de ces trois-là ne sont pas encore construits). Le TRON prend son logo officiel
 * (images/cryptos) et son réseau. Les frais du dépôt sont lus ICI (DepotsCrypto::tauxFrais),
 * modifiables dans /wintg/moyens ; éteindre une ligne ferme le dépôt de cette crypto.
 */
return new class extends Migration
{
    private const NOUVEAUX = [
        'usdt' => ['name' => 'USDT (TRC-20)', 'img' => '/images/cryptos/usdt.svg', 'reseau' => 'TRC-20'],
        'bnb'  => ['name' => 'BNB', 'img' => '/images/cryptos/bnb.svg', 'reseau' => 'BNB Smart Chain'],
        'sol'  => ['name' => 'Solana', 'img' => '/images/cryptos/sol.svg', 'reseau' => 'Solana'],
    ];

    public function up(): void
    {
        $tron = DB::table('payment_methods')->where('type', 'crypto')->where('code', 'tron')->get();
        foreach ($tron as $t) {
            foreach (self::NOUVEAUX as $code => $m) {
                if (DB::table('payment_methods')->where('country', $t->country)->where('code', $code)->exists()) {
                    continue;
                }
                DB::table('payment_methods')->insert([
                    'country' => $t->country, 'type' => 'crypto', 'code' => $code, 'name' => $m['name'], 'img' => $m['img'],
                    'flow' => null, 'payin' => true, 'payout' => false, 'payin_fee' => 2, 'payout_fee' => null,
                    'active' => (bool) $t->active, 'position' => $t->position, 'meta' => json_encode(['reseau' => $m['reseau']]),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        DB::table('payment_methods')->where('type', 'crypto')->where('code', 'tron')
            ->update(['name' => 'TRON', 'img' => '/images/cryptos/trx.svg', 'meta' => json_encode(['reseau' => 'TRON']), 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('type', 'crypto')->whereIn('code', array_keys(self::NOUVEAUX))->delete();
        DB::table('payment_methods')->where('type', 'crypto')->where('code', 'tron')
            ->update(['name' => 'Tron', 'img' => '/images/moyens/tron.svg', 'meta' => null, 'updated_at' => now()]);
    }
};
