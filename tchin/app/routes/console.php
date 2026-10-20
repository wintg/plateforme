<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Réconcilie les retraits restés « pending » (statut PayDunya asynchrone).
Schedule::command('payouts:reconcile')->everyTwoMinutes()->withoutOverlapping();

// Encaissements restés « pending » : on va lire le statut réel chez PayDunya
// toutes les 5 minutes, on met à jour, et on renotifie le serveur du marchand.
Schedule::command('payins:reconcile')->everyFiveMinutes()->withoutOverlapping();
// Les relances des clients des liens de paiement (18 oct. 2026) : abandons, échecs, remises.
Schedule::command('liens:relancer')->everyTenMinutes()->withoutOverlapping();
// Le rapport du soir des liens de paiement (PDF + CSV + conseils de Letou), 18 oct. 2026.
Schedule::command('liens:rapport')->dailyAt('20:30')->withoutOverlapping();

// Abonnements : prélèvement des échéances (toutes les heures) et rappel au client
// trois jours avant (une fois par jour, le matin).
Schedule::command('subscriptions:charge')->hourly()->withoutOverlapping();
// Abonnements v2 (19 oct. 2026) : rappels 3 jours avant, demandes Mobile Money le jour J, fin à J+3.
Schedule::command('subscriptions:echeances')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('subscriptions:remind')->dailyAt('08:00')->withoutOverlapping();

// Épargne : une passe par nuit pour compter la journée écoulée ; le 1er du mois,
// la commande verse d'elle-même les intérêts accumulés.
Schedule::command('savings:accrue')->dailyAt('00:20')->withoutOverlapping();

// Relance des comptes qui n'ont jamais démarré. La commande passe tous les
// matins, mais c'est elle qui garde l'écart de trois jours compte par compte :
// le cron ne sait pas qui a été relancé hier.
Schedule::command('mail:relance-activation')->dailyAt('09:00')->withoutOverlapping();

// Bon week-end le vendredi soir, bon début de mois le 1er au matin.
// Horloge en UTC : le Bénin et le Cameroun reçoivent une heure plus tard.
Schedule::command('mail:bon-week-end')->fridays()->at('18:30')->withoutOverlapping();
Schedule::command('mail:debut-de-mois')->monthlyOn(1, '08:30')->withoutOverlapping();

// Sauvegarde de la base, chaque nuit. Les quatorze dernieres sont conservees.
Schedule::command('db:sauvegarder')->dailyAt('02:30')->withoutOverlapping();

// Envois d'argent : rattrape ceux restes en route. PayDunya accepte souvent un
// decaissement en « pending » puis le confirme de son cote, sans que rien ne
// nous previenne ; sans cette passe, l'envoi reste affiche « versement en
// cours » alors que le destinataire est paye depuis longtemps.
Schedule::command('envois:reconcile')->everyTwoMinutes()->withoutOverlapping();

/*
 * Santé des réseaux, chaque minute.
 *
 * La commande ne sonde pas les vingt opérateurs à chaque passage : chacun a son
 * tour (dix minutes quand tout va bien, une minute quand il est coupé, pour
 * rouvrir vite). Le sondage ne déplace aucun argent — il réserve un ordre de
 * retrait sans le soumettre.
 */
// Depuis le 27 sept. 2026 : toutes les 30 s (encaissements d'après les vrais paiements, versements sondés).
Schedule::command('reseaux:sonder')->everyThirtySeconds()->withoutOverlapping(2);

// Le relevé du mois passé, le 1er au matin, à ceux qui l'ont activé (Paramètres).
Schedule::command('mail:releve-mensuel')->monthlyOn(1, '07:00')->withoutOverlapping();
// Comptes supprimés par leur titulaire : effacés pour de bon dix ans après.
Schedule::command('comptes:purger')->dailyAt('03:10')->withoutOverlapping();

// La vérification automatique des dossiers KYC en attente (scripts/kyc/verifier.py).
// Sans moteur installé, la commande ne fait rien. Elle guette les nouveaux
// dossiers toutes les 2 s pendant 50 s : le verdict tombe quelques secondes après
// l'envoi (le site ne peut pas lancer le moteur lui-même). En arrière-plan pour
// ne retarder aucune autre tâche ; verrou de 2 min si elle venait à tomber.
Schedule::command('kyc:verifier --veille=50')->everyMinute()->withoutOverlapping(2)->runInBackground();
// Le paiement par visage (20 oct. 2026) : guetté toutes les 0,2 s, toute la minute ; chaque paiement n'est pris qu'une fois.
Schedule::command('tpe:visage --veille=59')->everyMinute()->runInBackground();
// Le moteur résident des visages (20 oct. 2026) : relancé s'il est tombé, remis à jour avec la base.
Schedule::command('visages:moteur')->everyMinute()->withoutOverlapping(5)->runInBackground();

// Les dépôts en TRON : une passe toutes les 15 s pendant 50 s (App\Services\DepotsCrypto) —
// un dépôt est crédité moins d'une minute après sa confirmation sur la blockchain,
// puis rapatrié vers le portefeuille principal de Tchin.
Schedule::command('crypto:surveiller --veille=50')->everyMinute()->withoutOverlapping(2)->runInBackground();
// Les retraits en TRON : envoyer ce qui attend, confirmer ce qui est parti.
Schedule::command('crypto:retraits')->everyMinute()->withoutOverlapping(5)->runInBackground();
// Les retraits Mobile Money : rattrapage (transfert, versement, statut PayDunya).
Schedule::command('retraits:avancer')->everyMinute()->withoutOverlapping(5)->runInBackground();
// Les multi-envois : rattrapage des lots qui ne bougent plus.
Schedule::command('envois:avancer')->everyMinute()->withoutOverlapping(5)->runInBackground();
// Recharges payées depuis un autre pays : le transfert vers le solde rechargé (rattrapage).
Schedule::command('recharges:transferer')->everyMinute()->withoutOverlapping(5)->runInBackground();
// Transferts Mobile Money → Mobile Money (espace connecté) : paiements qui tardent, versements à lancer.
Schedule::command('transferts:avancer')->everyMinute()->withoutOverlapping(5)->runInBackground();
// Le coffre de la banque (20 oct. 2026) : dépôts demandés, paiements suivis, coffres ouverts à leur date.
Schedule::command('coffres:avancer')->everyMinute()->withoutOverlapping(5)->runInBackground();
// Letou lit les PDF de ses ressources et apprend des discussions calmes (21 oct. 2026).
Schedule::command('letou:apprendre')->everyFifteenMinutes()->withoutOverlapping(20)->runInBackground();
// Contrôle d'intégrité : sceaux des transactions, suppressions, cohérence des soldes.
Schedule::command('tchin:integrite')->everyTenMinutes()->withoutOverlapping(10)->runInBackground();
