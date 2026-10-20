<?php

namespace App\Notifications;

use App\Models\AbonnementPush;
use App\Models\User;
use App\Notifications\Canaux\CanalPush;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Une notification dans l'espace du marchand : un titre, une phrase, et au
 * besoin un montant et un lien. Elle s'affiche sur la page /notifications et
 * compte dans la bulle de la cloche tant qu'elle n'a pas été vue. Si le
 * marchand a activé les notifications sur un appareil, elle y arrive aussi en
 * push (App\Services\WebPush).
 *
 * `genre` choisit l'icône : encaissement, retrait, recharge, transfert, envoi,
 * recu, epargne, ajustement, echec, verification, verification_refusee,
 * partenaire, mouvement, message, promotion.
 *
 * `type` est le type de préférence (App\Support\Preferences : encaissement,
 * decaissement, promotion, admin…) : c'est lui qu'on coupe en glissant la
 * notification vers la droite. Sans type (vérification, sceau), elle ne se
 * coupe pas.
 */
class Avis extends Notification
{
    public function __construct(
        public string $genre,
        public string $titre,
        public string $texte,
        public ?int $montant = null,
        // « + » quand l'argent arrive sur le solde, « - » quand il en part.
        public string $sens = '',
        public ?string $lien = null,
        public ?string $type = null,
        // Une photo (celle du compte qui vous a envoyé de l'argent) : l'avis en direct la montre.
        public ?string $image = null,
    ) {}

    public function via(object $notifiable): array
    {
        $canaux = ['database'];

        // Et sur le téléphone ou l'ordinateur, si un navigateur s'y est abonné.
        try {
            if (($notifiable->notif_actives ?? true) && AbonnementPush::where('user_id', $notifiable->getKey())->exists()) {
                $canaux[] = CanalPush::class;
            }
        } catch (\Throwable $e) {
            Log::warning('Push, abonnements illisibles : '.$e->getMessage());
        }

        return $canaux;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'genre'   => $this->genre,
            'titre'   => $this->titre,
            'texte'   => $this->texte,
            'montant' => $this->montant,
            'sens'    => $this->sens,
            'lien'    => $this->lien,
            'type'    => $this->type,
            'image'   => $this->image,
        ];
    }

    /**
     * Le message poussé sur l'appareil. Les textes seront réécrits avec les
     * fonctions d'encaissement et de décaissement ; la mécanique est là.
     */
    public function toPush(object $notifiable): array
    {
        // L'adresse du site écrite en dur (config) : la notification peut partir
        // d'une tâche planifiée, d'un webhook ou de la file, sans requête sous la main.
        $site = rtrim((string) config('tchin.url', 'https://tchin.tech'), '/');

        return [
            'titre' => $this->titre,
            'texte' => $this->texte,
            'lien'  => $this->lien ?: $site.'/notifications',
            // Deux paiements ne s'écrasent pas : chaque notification a son étiquette.
            'tag'   => $this->genre.'-'.bin2hex(random_bytes(4)),
            'icone' => $site.'/images/notif-icone.png',
        ];
    }

    /** L'argent qui bouge passe en priorité chez le service push. */
    public function urgencePush(): string
    {
        return in_array($this->type, ['encaissement', 'decaissement'], true) ? 'high' : 'normal';
    }

    /**
     * Le type de préférence d'une notification déjà enregistrée. Les anciennes
     * n'en portent pas : on le déduit du genre (et du titre pour un échec).
     */
    public static function typeDe(array $donnees): ?string
    {
        if (! empty($donnees['type'])) {
            return $donnees['type'];
        }

        $titre = (string) ($donnees['titre'] ?? '');

        return match ($donnees['genre'] ?? '') {
            'encaissement'     => 'encaissement',
            'retrait', 'envoi' => 'decaissement',
            'promotion'        => 'promotion',
            'message'          => 'admin',
            'echec'            => str_starts_with($titre, 'Paiement') ? 'encaissement'
                                : ((str_starts_with($titre, 'Retrait') || str_starts_with($titre, 'Envoi')) ? 'decaissement' : null),
            default            => null,
        };
    }

    /**
     * Enregistre la notification sans jamais faire échouer l'appelant : un
     * paiement ou une validation passe avant la cloche.
     */
    public static function envoyer(?User $user, self $avis): void
    {
        if (! $user) {
            return;
        }

        try {
            $user->notify($avis);
        } catch (\Throwable $e) {
            Log::warning('Notification #'.$user->id.' ('.$avis->genre.') : '.$e->getMessage());
        }
    }
}
