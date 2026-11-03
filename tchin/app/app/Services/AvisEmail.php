<?php

namespace App\Services;

use App\Mail\MessageAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Les e-mails des événements du compte (3 nov. 2026, décidés avec l'utilisateur) : bienvenue, identité vérifiée ou
 * refusée, compte suspendu ou réactivé, Tchin PIN changé, trophée, coffre. Le gabarit de MessageAdmin (titre, texte,
 * bouton). Envoyé après la validation de la transaction (un essai annulé n'envoie rien), après la réponse sur le web
 * (jamais lent), et une seule fois par compte et par sujet en 24 heures.
 */
class AvisEmail
{
    /** Ce qui a été demandé dans cette requête (pour les essais). */
    public static array $journal = [];

    public static function envoyer(User $u, string $titre, string $texte, ?string $url = null, string $bouton = 'Ouvrir Tchin', string $sujet = '', ?string $mailer = null): void
    {
        $email = trim((string) $u->email);
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || str_ends_with($email, '.invalid') || app()->runningUnitTests()) {
            return;
        }
        self::$journal[] = [$u->id, $titre];
        $cle = 'mail_avis:'.$u->id.':'.md5($sujet !== '' ? $sujet : $titre);
        $id = $u->id;
        $envoi = function () use ($id, $email, $titre, $texte, $url, $bouton, $cle, $mailer) {
            try {
                $u = User::find($id);
                if (! $u || ! Cache::add($cle, 1, now()->addDay())) {
                    return;
                }
                Mail::mailer($mailer)->to($email)->send(new MessageAdmin($u, $titre, $texte, $url, $bouton));
            } catch (\Throwable $e) {
                Log::info('E-mail « '.$titre.' » #'.$id.' : '.$e->getMessage());
            }
        };
        // En console (tâches planifiées, file d'attente) : tout de suite ; sur le web : après la réponse.
        DB::afterCommit(fn () => app()->runningInConsole() ? $envoi() : dispatch($envoi)->afterResponse());
    }
}
