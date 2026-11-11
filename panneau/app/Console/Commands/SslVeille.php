<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Alerte;
use App\Support\Reglages;
use App\Support\Ssl;
use Illuminate\Console\Command;

/**
 * Chaque matin : les certificats se renouvellent tout seuls 30 jours avant la fin. S'il en reste un à moins de 20 jours,
 * c'est que le renouvellement automatique bloque (le domaine ne pointe plus ici…) : une alerte Telegram part.
 */
class SslVeille extends Command
{
    protected $signature = 'panneau:ssl-veille';

    protected $description = 'Prévenir si un certificat ne se renouvelle pas tout seul';

    public function handle(): int
    {
        // État relu sur le serveur (certificats du moment)
        $avant = Ssl::etat()['date'] ?? null;
        Reglages::deposer(['ssl' => ['action' => 'lire']], new User(['username' => 'panneau (automatique)', 'name' => 'Panneau']));
        $fin = microtime(true) + (float) config('panneau.ssl.lecture', 8) * 3;
        while (microtime(true) < $fin && (Ssl::etat()['date'] ?? null) === $avant) {
            usleep(500000);
            clearstatcache();
        }
        $bloques = collect(Ssl::etat()['certificats'] ?? [])->reject(fn ($c) => $c['origine'] === 'Caddy (local)')->filter(fn ($c) => $c['jours'] < 20);
        foreach ($bloques as $c) {
            Alerte::envoyer('🔒 Certificat de <b>'.Alerte::e($c['domaine']).'</b> : plus que '.max(0, $c['jours']).' jour(s), '
                .'le renouvellement automatique ne s’est pas fait. Le domaine pointe-t-il encore vers ce serveur ?');
        }
        $this->info($bloques->isEmpty() ? 'Tous les certificats se renouvellent bien.' : $bloques->count().' alerte(s) envoyée(s).');

        return self::SUCCESS;
    }
}
