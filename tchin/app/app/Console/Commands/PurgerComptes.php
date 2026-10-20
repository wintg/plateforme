<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Efface pour de bon les comptes supprimés dont le délai de conservation est
 * passé (dix ans après la suppression : `purge_at`).
 *
 * Ne touche QUE les comptes fermés par leur titulaire (`closed_at` rempli) :
 * un compte simplement bloqué par l'administration n'est jamais concerné.
 */
class PurgerComptes extends Command
{
    protected $signature = 'comptes:purger {--essai : liste les comptes concernés sans rien effacer}';

    protected $description = 'Efface les comptes supprimés dont la conservation de dix ans est échue';

    /** Les tables rattachées à un compte, effacées avant lui. */
    private const TABLES = [
        'notifications'        => 'notifiable_id',
        'transactions'         => 'user_id',
        'payment_links'        => 'user_id',
        'subscriptions'        => 'user_id',
        'api_apps'             => 'user_id',
        'country_balances'     => 'user_id',
        'savings_accounts'     => 'user_id',
        'bank_contracts'       => 'user_id',
        'kyc_submissions'      => 'user_id',
    ];

    public function handle(): int
    {
        $comptes = User::whereNotNull('closed_at')->whereNotNull('purge_at')
            ->where('purge_at', '<=', now())->orderBy('id')->get();

        if ($this->option('essai') || $comptes->isEmpty()) {
            $this->info(($this->option('essai') ? 'ESSAI — ' : '').$comptes->count().' compte(s) à effacer.');

            return self::SUCCESS;
        }

        foreach ($comptes as $user) {
            $this->effacer($user);
        }

        $this->info($comptes->count().' compte(s) effacé(s).');

        return self::SUCCESS;
    }

    private function effacer(User $user): void
    {
        // Les fichiers d'abord : pièces d'identité, contrats signés, logos.
        foreach (DB::table('kyc_submissions')->where('user_id', $user->id)->get() as $k) {
            foreach (['doc_recto', 'doc_verso', 'selfie', 'selfie_doc'] as $champ) {
                if ($k->$champ) {
                    Storage::disk('local')->delete($k->$champ);
                    Storage::disk('public')->delete($k->$champ);
                }
            }
        }
        foreach (DB::table('bank_contracts')->where('user_id', $user->id)->get() as $c) {
            foreach (['signature_path', 'pdf_path'] as $champ) {
                if ($c->$champ) {
                    Storage::disk('local')->delete($c->$champ);
                    Storage::disk('public')->delete($c->$champ);
                }
            }
        }
        foreach (DB::table('payment_links')->where('user_id', $user->id)->whereNotNull('logo')->pluck('logo') as $logo) {
            Storage::disk('public')->delete($logo);
        }

        DB::transaction(function () use ($user) {
            DB::table('subscription_charges')->whereIn('subscription_id',
                DB::table('subscriptions')->where('user_id', $user->id)->pluck('id'))->delete();
            if (Schema::hasTable('savings_entries')) {
                DB::table('savings_entries')->whereIn('savings_account_id',
                    DB::table('savings_accounts')->where('user_id', $user->id)->pluck('id'))->delete();
            }

            foreach (self::TABLES as $table => $colonne) {
                $q = DB::table($table)->where($colonne, $user->id);
                if ($table === 'notifications') {
                    $q->where('notifiable_type', User::class);
                }
                $q->delete();
            }

            // Ses filleuls restent : ils perdent seulement leur parrain.
            User::where('referred_by', $user->id)->update(['referred_by' => null]);

            $user->delete();
        });

        Log::info('Compte #'.$user->id.' effacé : conservation échue le '.$user->purge_at->format('d/m/Y').'.');
    }
}
