<?php

namespace App\Support;

use App\Models\User;

/**
 * Un compte suspendu (blocked) ou fermé (closed_at) ne fait RIEN par une IA (1er nov. 2026) : ni lire, ni créer, ni
 * confirmer, ni tâche programmée. Le site le déconnecte déjà (EnsureNotBlocked) ; ce contrôle est posé à chaque porte
 * des IA (serveur MCP, demandes, Letou et ses tâches), parce que certaines tournent hors des pages (tâches de fond).
 */
class CompteActif
{
    public const MESSAGE = 'Compte suspendu : aucune action n’est possible. Contactez le support de Tchin (https://tchin.tech/contact).';

    public const NON_VERIFIE = 'Compte non vérifié : faites d’abord la vérification d’identité sur tchin.tech, depuis votre téléphone (https://tchin.tech/verification). '
        .'Tant qu’elle n’est pas faite, votre IA ne peut ni lire ni utiliser votre compte Tchin : elle peut seulement répondre à vos questions sur Tchin et vous aider à payer un lien.';

    /** Utiliser son compte par une IA (serveur MCP) : actif ET vérifié. Le compte de relecture des annuaires est une démonstration, en test. */
    public static function pourIA(?User $u): bool
    {
        return self::est($u) && (($u->kyc_status ?? 'none') === 'approved' || Relecture::est($u));
    }

    /** Lève \DomainException : suspendu, fermé ou non vérifié. */
    public static function exigerPourIA(?User $u): void
    {
        self::exiger($u);
        if (! self::pourIA($u)) {
            throw new \DomainException(self::NON_VERIFIE);
        }
    }

    public static function est(?User $u): bool
    {
        return $u !== null && ! $u->blocked && ! $u->closed_at;
    }

    /** Lève \DomainException si le compte est suspendu ou fermé. */
    public static function exiger(?User $u): void
    {
        if (! self::est($u)) {
            throw new \DomainException(self::MESSAGE);
        }
    }
}
