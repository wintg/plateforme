<?php

use App\Support\Reglages;
use Illuminate\Support\Facades\Schedule;

// Les commandes du panneau sont dans app/Console/Commands (php artisan panneau:admin, panneau:sonder).
// Planificateur lancé chaque minute par /etc/cron.d/wintg-panneau.
Schedule::command('panneau:sonder')->everyMinute()->withoutOverlapping(5);
Schedule::command('panneau:claude-battement')->everyMinute()->withoutOverlapping(2);
Schedule::command('panneau:hostinger')->everyThirtyMinutes()->withoutOverlapping(10);
// Les données lentes (Hostinger, résolveurs, serveurs DNS) préparées d'avance : les pages ne les attendent plus
Schedule::command('panneau:prechauffer')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
// security.txt : prolongé d'un an quand il lui reste moins de 30 jours (si « Prolonger tout seul »)
Schedule::command('panneau:securite-txt')->dailyAt('05:25')->withoutOverlapping(10);
// Certificats : renouvelés tout seuls ; alerte si l'un d'eux arrive à moins de 20 jours (le renouvellement bloque)
Schedule::command('panneau:ssl-veille')->dailyAt('06:10')->withoutOverlapping(10);
Schedule::command('panneau:prechauffer --domaines')->everyThirtyMinutes()->withoutOverlapping(10)->runInBackground();
// Nos serveurs de noms : copie des zones de Hostinger (seules celles qui ont changé), tout renvoyé une fois par nuit
Schedule::command('panneau:dns-copie')->everyFifteenMinutes()->withoutOverlapping(10);
Schedule::command('panneau:dns-copie --forcer')->dailyAt('04:40')->withoutOverlapping(10);
// L'historique des connexions est gardé le temps choisi dans Réglages du serveur (365 jours par défaut)
Schedule::call(fn () => Reglages::purgerConnexions())->dailyAt('03:15')->name('purger-connexions')->withoutOverlapping();
