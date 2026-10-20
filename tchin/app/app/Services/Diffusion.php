<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi d'un même mail à une liste de marchands.
 *
 * Aucun worker de file n'écoute sur ce serveur : l'envoi est donc synchrone.
 * Deux conséquences assumées ici — on souffle entre deux messages pour ne pas
 * saturer le SMTP mutualisé, et une adresse morte ne doit jamais interrompre
 * la tournée : on la journalise, on la compte, on continue.
 */
class Diffusion
{
    /** Cinq envois par seconde au plus. */
    protected const PAUSE_US = 200_000;

    /**
     * @param  iterable  $users     les destinataires
     * @param  callable  $fabrique  fn (User $u) => Mailable
     * @param  ?callable $apres     fn (User $u) => void, appelé après un envoi réussi
     * @return array{0:int,1:int}   [envoyés, échecs]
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
                Mail::to($adresse)->send($fabrique($u));
                $envoyes++;

                if ($apres) {
                    $apres($u);
                }
            } catch (\Throwable $e) {
                $echecs++;
                Log::warning('Diffusion : échec vers '.$adresse.' — '.$e->getMessage());
            }

            usleep(self::PAUSE_US);
        }

        return [$envoyes, $echecs];
    }
}
