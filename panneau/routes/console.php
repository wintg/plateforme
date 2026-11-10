<?php

use App\Support\Reglages;
use Illuminate\Support\Facades\Schedule;

// Les commandes du panneau sont dans app/Console/Commands (php artisan panneau:admin, panneau:sonder).
// Planificateur lancé chaque minute par /etc/cron.d/wintg-panneau.
Schedule::command('panneau:sonder')->everyMinute()->withoutOverlapping(5);
Schedule::command('panneau:claude-battement')->everyMinute()->withoutOverlapping(2);
Schedule::command('panneau:hostinger')->everyThirtyMinutes()->withoutOverlapping(10);
// L'historique des connexions est gardé le temps choisi dans Réglages du serveur (365 jours par défaut)
Schedule::call(fn () => Reglages::purgerConnexions())->dailyAt('03:15')->name('purger-connexions')->withoutOverlapping();
