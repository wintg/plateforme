<?php

namespace App\Providers;


use Illuminate\Pagination\Paginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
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
        /*
         * Les dates à l'heure du marchand : `$date->fuseau()` convertit pour
         * l'affichage seulement — la base reste en UTC. Le fuseau se règle
         * dans Paramètres (App\Support\Fuseau).
         */
        \Illuminate\Support\Carbon::macro('fuseau', function (?string $fuseau = null) {
            return $this->copy()->setTimezone($fuseau ?: \App\Support\Fuseau::actuel());
        });

        /*
         * Le catalogue vient de la base.
         *
         * On remplace `operators.methods` au démarrage plutôt que de réécrire
         * les vingt-six endroits qui le lisent — dont tous les chemins de
         * l'argent. Aucun d'eux ne sait d'où vient la liste, et c'est très
         * bien ainsi.
         *
         * Si la table est vide ou la base injoignable, la valeur du fichier
         * reste en place : une panne de base n'éteint pas les paiements.
         */
        $catalogue = \App\Services\Catalogue::mobileMoney();
        if ($catalogue) {
            config(['operators.methods' => $catalogue]);
        }

        // La vue de pagination Laravel vit dans vendor/, que Tailwind ne scanne pas :
        // ses classes n'étaient jamais compilées. On passe sur notre propre vue.
        Paginator::defaultView('vendor.pagination.tchin');
        Paginator::defaultSimpleView('vendor.pagination.tchin');

        /*
         | Avis de mouvement : au marchand par mail, a l'equipe sur le bot.
         |
         | Un observateur plutot que des appels disperses dans les controleurs :
         | il attrape TOUS les types de transaction, quel que soit le chemin qui
         | les cree, y compris ceux qu'on ajoutera plus tard.
         */
        \App\Models\Transaction::observe(\App\Observers\TransactionObserver::class);
        \App\Models\Envoi::observe(\App\Observers\EnvoiObserver::class);
        // Identité, compte suspendu ou réactivé, e-mail, numéro, suppression : WhatsApp (3 nov. 2026).
        \App\Models\User::observe(\App\Observers\UserObserver::class);

        // Débit de l'API publique : compté par clé marchand (à défaut par IP).
        // Sans plafond, un client bavard ou un abus fait tomber le service pour tous.
        RateLimiter::for('api', fn (Request $r) => [
            Limit::perMinute(120)->by($r->header('TCHIN-PUBLIC-KEY') ?: $r->ip()),
            Limit::perMinute(300)->by($r->ip()),
        ]);

        // Le tunnel de paiement public : on borne aussi, par IP.
        RateLimiter::for('pay', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));

        //
    }
}
