<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Ssl;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;

/** Chaque jour : le security.txt est prolongé d'un an quand il lui reste moins de 30 jours (option « Prolonger tout seul »). */
class SecuriteTxt extends Command
{
    protected $signature = 'panneau:securite-txt';

    protected $description = 'Prolonger le security.txt avant qu’il expire';

    public function handle(): int
    {
        $conf = Ssl::etat()['securite_txt']['config'] ?? [];
        $champs = $conf['champs'] ?? [];
        if (! ($conf['actif'] ?? false) || ! ($champs['auto'] ?? false) || empty($champs['expire'])) {
            $this->info('Rien à faire.');

            return self::SUCCESS;
        }
        $jours = (int) floor(now()->diffInDays(Carbon::parse($champs['expire']), false));
        if ($jours >= 30) {
            $this->info("Encore $jours jours.");

            return self::SUCCESS;
        }
        $champs['expire'] = now()->addYear()->subDay()->toDateString();
        [$ok, $message] = Ssl::demander(['action' => 'securite_txt', 'champs' => $champs], new User(['username' => 'panneau (automatique)', 'name' => 'Panneau']));
        $ok === false ? $this->error($message) : $this->info($message);

        return $ok === false ? self::FAILURE : self::SUCCESS;
    }
}
