<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi d'un même mail à une liste de marchands.
 *
 * 4 nov. 2026 : 60 rappels partis en 12 secondes ont fait couper le port 25 du serveur par l'hébergeur (plus aucun code
 * de connexion ne partait). Chaque mail passe donc par la file Laravel (le worker « queue:work » tourne, relancé chaque
 * minute par le cron), ESPACÉ de 6 secondes, à la suite des envois déjà prévus : 10 mails par minute au plus, rien
 * n'attend dans la page ni dans la commande, et les mails urgents (codes de connexion, envoyés tout de suite hors de
 * cette file) gardent le passage. Une adresse morte n'interrompt jamais la tournée : journalisée, comptée, on continue.
 */
class Diffusion
{
    /** Secondes entre deux mails groupés (10 par minute). */
    public const ECART_S = 6;

    /** Le prochain créneau d'envoi (réservé) : tout de suite, ou après le dernier mail déjà prévu. */
    public static function creneau(): Carbon
    {
        $verrou = Cache::lock('diffusion_creneau', 5);
        $verrou->block(5);
        try {
            $t = max(now()->getTimestamp(), (int) Cache::get('diffusion_prochain', 0));
            Cache::put('diffusion_prochain', $t + self::ECART_S, now()->addDay());

            return Carbon::createFromTimestamp($t);
        } finally {
            $verrou->release();
        }
    }

    /**
     * @param  iterable  $users     les destinataires
     * @param  callable  $fabrique  fn (User $u) => Mailable (mis en file : Queueable, SerializesModels)
     * @param  ?callable $apres     fn (User $u) => void, appelé une fois le mail mis en file
     * @return array{0:int,1:int}   [mis en file, échecs]
     */
    public function envoyer(iterable $users, callable $fabrique, ?callable $apres = null): array
    {
        $envoyes = 0;
        $echecs  = 0;

        foreach ($users as $u) {
            $adresse = strtolower(trim((string) $u->email));

            if ($adresse === '' || ! filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
                $echecs++;
                Log::warning('Diffusion : adresse inexploitable pour le compte #'.$u->id);
                continue;
            }

            try {
                Mail::to($adresse)->later(self::creneau(), $fabrique($u));
                $envoyes++;

                if ($apres) {
                    $apres($u);
                }
            } catch (\Throwable $e) {
                $echecs++;
                Log::warning('Diffusion : échec vers '.$adresse.' — '.$e->getMessage());
            }
        }

        return [$envoyes, $echecs];
    }
}
