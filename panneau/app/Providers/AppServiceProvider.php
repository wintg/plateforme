<?php

namespace App\Providers;

use App\Support\Reglages;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Laravel efface une session restée sans action plus longtemps que session.lifetime : on suit le réglage du panneau
        config(['session.lifetime' => Reglages::panneau('session_inactivite')]);
    }
}
