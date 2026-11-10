<?php

use Illuminate\Support\Facades\Schedule;

// Les commandes du panneau sont dans app/Console/Commands (php artisan panneau:admin, panneau:sonder).
// Planificateur lancé chaque minute par /etc/cron.d/wintg-panneau.
Schedule::command('panneau:sonder')->everyMinute()->withoutOverlapping(5);
Schedule::command('panneau:claude-battement')->everyMinute()->withoutOverlapping(2);
Schedule::command('panneau:hostinger')->everyThirtyMinutes()->withoutOverlapping(10);
