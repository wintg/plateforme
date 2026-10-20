<?php

namespace App\Support;

/**
 * Les notifications qu'un marchand peut choisir de recevoir (Paramètres,
 * Notifications). Chaque type couvre la cloche de l'espace connecté ET les
 * e-mails du même sujet.
 *
 * Tant qu'il n'a rien choisi, il reçoit tout (`notif_types` vaut null) : un
 * type ajouté plus tard lui arrive donc aussi, sans qu'il ait à revenir ici.
 */
class Preferences
{
    public const TYPES = [
        'encaissement' => 'Encaissements',
        'decaissement' => 'Décaissements',
        // Les demandes de paiement — pas encore d'envoi : la fonction n'existe pas encore.
        'demande'      => 'Demandes',
        // Pannes et retours des réseaux Mobile Money (AlerteReseau).
        'reseau'       => 'Info réseaux',
        // Les diffusions de l'administration marquées « promotion ».
        'promotion'    => 'Promotions',
        // Les autres diffusions de l'administration (messages de Tchin).
        'admin'        => 'Annonces',
    ];

    /** Les types retenus d'un compte, sous forme de liste (null = tous). */
    public static function choisis(?array $types): array
    {
        return $types === null ? array_keys(self::TYPES) : array_values(array_intersect(array_keys(self::TYPES), $types));
    }
}
