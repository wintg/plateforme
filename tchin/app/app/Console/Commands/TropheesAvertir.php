<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\User;
use App\Notifications\Avis;
use App\Services\AvisWhatsApp;
use App\Services\Telegram;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Les trophées (3 nov. 2026) : quand le total de ce qui ENTRE sur un compte passe 10 000 000 F (Pile d'argent) ou
 * 100 000 000 F (Pile d'or), le marchand est prévenu (cloche + WhatsApp tchin_trophee) et l'équipe aussi sur Telegram,
 * pour livrer le trophée. Le même calcul que la page /trophees ; chaque palier n'est annoncé qu'une fois
 * (réglage trophees_avertis : {user_id: 'argent'|'or'}). Toutes les heures.
 */
class TropheesAvertir extends Command
{
    protected $signature = 'trophees:avertir {--essai : montre sans rien envoyer}';

    protected $description = 'Annonce les trophées gagnés (Pile d’argent, Pile d’or) au marchand et à l’équipe.';

    private const PALIERS = ['argent' => ['Pile d’argent', 10_000_000], 'or' => ['Pile d’or', 100_000_000]];

    public function handle(): int
    {
        $totaux = DB::table('transactions')
            ->whereIn('type', ['payment', 'transfer_in'])->where('status', 'completed')
            ->where(fn ($q) => $q->where('env', 'live')->orWhereNull('env'))
            ->groupBy('user_id')->havingRaw('SUM(amount) >= ?', [self::PALIERS['argent'][1]])
            ->pluck(DB::raw('SUM(amount)'), 'user_id');
        $avertis = json_decode((string) Setting::get('trophees_avertis', '{}'), true) ?: [];
        $n = 0;
        foreach ($totaux as $id => $total) {
            $palier = $total >= self::PALIERS['or'][1] ? 'or' : 'argent';
            if (($avertis[$id] ?? null) === $palier || (($avertis[$id] ?? null) === 'or')) {
                continue;
            }
            $u = User::find($id);
            if (! $u || $u->closed_at) {
                continue;
            }
            [$nom, $cap] = self::PALIERS[$palier];
            $this->line('#'.$id.' '.($u->business_name ?: $u->email).' : '.$nom);
            $n++;
            if ($this->option('essai')) {
                continue;
            }
            $avertis[$id] = $palier;
            Setting::put('trophees_avertis', json_encode($avertis));
            try {
                Avis::envoyer($u, new Avis('trophee', 'Vous gagnez la '.$nom.' 🏆', 'Vos encaissements ont passé '.AvisWhatsApp::f($cap).'. L’équipe Tchin vous appelle pour la livraison de votre trophée.', null, null, route('trophees')));
            } catch (\Throwable $e) {
                Log::info('Avis trophée #'.$id.' : '.$e->getMessage());
            }
            \App\Services\AvisEmail::envoyer($u, 'Vous gagnez la '.$nom.' 🏆',
                'Bravo : vos encaissements ont passé '.AvisWhatsApp::f($cap).'. Tchin vous offre la '.$nom.', un vrai trophée en métal, gravé au nom de votre boutique.'
                ."\n\nL’équipe Tchin vous appelle très vite pour la livraison.", route('trophees'), 'Voir les trophées', 'trophee:'.$palier);
            AvisWhatsApp::envoyer($u, 'tchin_trophee', [AvisWhatsApp::prenom($u), AvisWhatsApp::f($cap), $nom], [], 'trophee:'.$palier);
            try {
                (new Telegram())->message('🏆 <b>Trophée à livrer : '.e($nom).'</b>'."\n".e($u->business_name ?: $u->name).' (#'.$u->id.') a passé '.AvisWhatsApp::f($cap)
                    ."\n".'Tél. '.e((string) ($u->whatsapp ?: $u->phone)).' · '.e((string) $u->email));
            } catch (\Throwable $e) {
                Log::info('Telegram trophée #'.$id.' : '.$e->getMessage());
            }
        }
        $this->info($n.' trophée(s) à annoncer.');

        return self::SUCCESS;
    }
}
