<?php

namespace App\Console\Commands;

use App\Services\NotificationEquipe;
use App\Support\Sceau;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Contrôle d'intégrité (26 sept. 2026), toutes les 10 minutes :
 *  1. le sceau de chaque transaction (App\Support\Sceau) : une ligne modifiée
 *     directement en base ne correspond plus à son empreinte ;
 *  2. aucune transaction supprimée depuis le dernier contrôle (points de
 *     contrôle : nombre de lignes jusqu'au plus grand identifiant vu) ;
 *  3. le solde global de chaque compte égale la somme de ses soldes pays ;
 *  4. le solde TRX de chaque compte égale ses dépôts moins ses retraits en TRON.
 * Toute anomalie nouvelle part à l'équipe (Telegram) ; rien n'est modifié.
 *
 * --sceller-tout : scelle toutes les transactions telles qu'elles sont (mise en
 * service, ou après un changement de clé décidé par l'équipe).
 */
class ControlerIntegrite extends Command
{
    protected $signature = 'tchin:integrite {--sceller-tout : scelle toutes les transactions telles qu’elles sont}';

    protected $description = 'Vérifie les sceaux des transactions, les suppressions et la cohérence des soldes';

    public function handle(NotificationEquipe $equipe): int
    {
        if (! Sceau::actif()) {
            $this->error('Clé TCHIN_CLE_SCEAU absente : contrôle en veille.');
            if (Cache::add('integrite_sans_cle', 1, now()->addHours(6))) {
                $equipe->alerte('⚠️ Contrôle d’intégrité en veille : la clé TCHIN_CLE_SCEAU est absente du serveur.');
            }

            return self::FAILURE;
        }

        if ($this->option('sceller-tout')) {
            $n = 0;
            DB::table('transactions')->orderBy('id')->select('id')->chunk(500, function ($ids) use (&$n) {
                foreach ($ids as $l) {
                    Sceau::sceller($l->id);
                    $n++;
                }
            });
            $this->info($n.' transaction(s) scellée(s).');
            $this->point(0);

            return self::SUCCESS;
        }

        // 1. Les sceaux
        $mauvaises = [];
        DB::table('transactions')->orderBy('id')->chunk(500, function ($lignes) use (&$mauvaises) {
            foreach ($lignes as $l) {
                if (! Sceau::valide($l)) {
                    $mauvaises[] = $l->id.($l->sceau ? '' : ' (sans sceau)');
                }
            }
        });

        // 2. Les suppressions depuis le dernier point
        $supprimees = 0;
        $dernier = DB::table('integrite_points')->latest('id')->first();
        if ($dernier) {
            $restant = DB::table('transactions')->where('id', '<=', $dernier->max_id)->count();
            $supprimees = max(0, (int) $dernier->total - $restant);
        }

        // 3. Solde global = somme des soldes pays
        $ecarts = DB::table('users')
            ->leftJoinSub(DB::table('country_balances')->selectRaw('user_id, SUM(balance) s')->groupBy('user_id'), 'cb', 'cb.user_id', '=', 'users.id')
            ->whereRaw('users.balance <> COALESCE(cb.s, 0)')
            ->selectRaw('users.id AS i, users.balance AS b, COALESCE(cb.s, 0) AS s')->get()
            ->map(fn ($r) => '#'.$r->i.' '.(int) $r->b.' ≠ '.(int) $r->s)->all();

        // 4. Solde TRX = dépôts crypto crédités − retraits crypto (transactions scellées)
        $ecartsTrx = [];
        $comptesTrx = DB::table('users')->where('solde_trx', '<>', 0)
            ->orWhereIn('id', DB::table('transactions')->where('method', 'crypto-tron')->select('user_id'))
            ->get(['id', 'solde_trx']);
        foreach ($comptesTrx as $c) {
            $attendu = \App\Services\RetraitsCrypto::soldeAttendu((int) $c->id);
            if (abs((float) $c->solde_trx - $attendu) >= 0.00001) {
                $ecartsTrx[] = '#'.$c->id.' '.(float) $c->solde_trx.' ≠ '.$attendu.' TRX';
            }
        }

        // 5. Soldes USDT, BNB, SOL (29 sept. 2026) = dépôts crédités − sorties (transactions scellées)
        $ecartsUsdt = [];
        foreach (['USDT', 'BNB', 'SOL'] as $code) {
            $p = \App\Services\DepotsCrypto::DEVISES[$code];
            $comptes = DB::table('users')->where($p['colonne'], '<>', 0)
                ->orWhereIn('id', DB::table('transactions')->where('method', $p['methode'])->select('user_id'))
                ->get(['id', $p['colonne']]);
            foreach ($comptes as $c) {
                $attendu = \App\Services\DepotsCrypto::soldeAttendu((int) $c->id, $code);
                if (abs((float) $c->{$p['colonne']} - $attendu) >= 0.00001) {
                    $ecartsUsdt[] = '#'.$c->id.' '.(float) $c->{$p['colonne']}.' ≠ '.$attendu.' '.$code;
                }
            }
        }

        $this->point(count($mauvaises) + $supprimees + count($ecarts) + count($ecartsTrx) + count($ecartsUsdt));

        $lignes = [];
        if ($mauvaises) {
            $lignes[] = count($mauvaises).' transaction(s) au sceau invalide : #'.implode(', #', array_slice($mauvaises, 0, 15));
        }
        if ($supprimees) {
            $lignes[] = $supprimees.' transaction(s) supprimée(s) depuis le dernier contrôle';
        }
        if ($ecarts) {
            $lignes[] = count($ecarts).' compte(s) au solde global ≠ soldes pays : '.implode(', ', array_slice($ecarts, 0, 10));
        }
        if ($ecartsTrx) {
            $lignes[] = count($ecartsTrx).' compte(s) au solde TRX ≠ transactions : '.implode(', ', array_slice($ecartsTrx, 0, 10));
        }
        if ($ecartsUsdt) {
            $lignes[] = count($ecartsUsdt).' compte(s) au solde crypto (USDT, BNB, SOL) ≠ transactions : '.implode(', ', array_slice($ecartsUsdt, 0, 10));
        }
        if (! $lignes) {
            $this->info('Intégrité : tout est en ordre.');

            return self::SUCCESS;
        }

        $texte = "🚨 Contrôle d’intégrité Tchin\n".implode("\n", $lignes);
        Log::critical($texte);
        $this->warn($texte);
        // Une même anomalie n'est signalée qu'une fois toutes les 6 heures.
        if (Cache::add('integrite_alerte_'.md5(implode('|', $lignes)), 1, now()->addHours(6))) {
            $equipe->alerte($texte);
        }

        return self::FAILURE;
    }

    private function point(int $anomalies): void
    {
        DB::table('integrite_points')->insert([
            'max_id'     => (int) DB::table('transactions')->max('id'),
            'total'      => DB::table('transactions')->count(),
            'anomalies'  => $anomalies,
            'created_at' => now(),
        ]);
        // On garde un mois de points de contrôle.
        DB::table('integrite_points')->where('created_at', '<', now()->subMonth())->delete();
    }
}
