<?php

namespace App\Services;

use App\Models\DemandeCompte;
use App\Models\User;

/**
 * Letou v5, étapes 7 et 8 (3 nov. 2026) : le compte suspendu (la raison, la demande de déblocage) et les changements
 * d'identité (entreprise, nom, type de compte). Letou étudie les pièces jointes et dépose la demande avec SON avis ;
 * l'équipe décide (App\Services\DemandesCompte, /wintg/demandes). Ce sont les SEULS outils d'un compte suspendu.
 */
class LetouDemandes
{
    public const A_CONFIRMER = ['deposer_demande'];
    public const LECTURES = ['raison_blocage', 'etat_demandes'];
    /** Ce qu'un compte suspendu peut encore faire avec Letou. */
    public const POUR_SUSPENDU = ['raison_blocage', 'etat_demandes', 'deposer_demande', 'poser_question', 'demander_code'];

    public static function definitions(): array
    {
        $vide = ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false];

        return [
            ['name' => 'raison_blocage', 'description' => 'Pourquoi son compte est suspendu (la raison notée par l’équipe), et ce qui aide à le débloquer.', 'inputSchema' => $vide],
            ['name' => 'etat_demandes', 'description' => 'Ses demandes à l’équipe (déblocage, changement d’entreprise, de nom, de type de compte) : en attente, acceptées ou refusées, avec la raison.', 'inputSchema' => $vide],
            ['name' => 'deposer_demande', 'description' => 'Dépose à l’équipe de Tchin une demande : deblocage (compte suspendu), entreprise (nouveau nom d’entreprise), nom (nouveau nom du titulaire) ou type_compte (etudiant, individuel, business). '
                .'AVANT : demande-lui les pièces (photo ou PDF : pour un changement, l’ancien ET le nouveau document ; pour un déblocage, ce qui répond à la raison) et une explication, ÉTUDIE-les, puis donne ton analyse honnête et ton avis. '
                .'Les pièces jointes de la discussion partent avec la demande. L’équipe décide, en général sous 24 h. Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'genre' => ['type' => 'string', 'enum' => array_keys(DemandeCompte::GENRES)],
                    'nouvelle_valeur' => ['type' => 'string', 'maxLength' => 191, 'description' => 'Le nouveau nom, la nouvelle entreprise, ou etudiant/individuel/business.'],
                    'explication' => ['type' => 'string', 'maxLength' => 2000, 'description' => 'Ce que le marchand explique, en ses mots.'],
                    'analyse' => ['type' => 'string', 'maxLength' => 4000, 'description' => 'Ce que TU as vu dans les pièces : concordances, incohérences, ce qui manque.'],
                    'avis' => ['type' => 'string', 'enum' => ['favorable', 'defavorable', 'a_verifier']],
                ], 'required' => ['genre', 'explication', 'analyse', 'avis'], 'additionalProperties' => false]],
        ];
    }

    public static function carte(string $outil, array $x): array
    {
        return ['Envoyer la demande à l’équipe', array_values(array_filter([
            ['Demande', DemandeCompte::GENRES[$x['genre'] ?? ''] ?? '-'],
            ! empty($x['nouvelle_valeur']) ? ['Nouveau', (string) $x['nouvelle_valeur']] : null,
            ['Pièces', 'Celles jointes dans la discussion'], ['Ensuite', 'L’équipe décide, en général sous 24 h']]))];
    }

    public static function lire(User $u, string $nom): array
    {
        return match ($nom) {
            'raison_blocage' => $u->blocked
                ? ['suspendu' => true, 'raison' => $u->motif_blocage ?: 'des vérifications sont en cours sur votre compte',
                    'ce_qui_aide' => 'Selon la raison : une pièce d’identité valable, un justificatif de l’activité (registre de commerce, factures, photos de la boutique), l’explication des paiements ou des retraits en question.',
                    'votre_argent' => 'Il reste sur votre compte, en sécurité, pendant la suspension.',
                    'demande_en_attente' => DemandeCompte::where('user_id', $u->id)->where('genre', 'deblocage')->where('statut', 'attente')->exists()]
                : ['suspendu' => false, 'message' => 'Votre compte est actif.'],
            'etat_demandes' => ['demandes' => DemandeCompte::where('user_id', $u->id)->latest()->take(10)->get()->map(fn ($d) => [
                'numero' => $d->id, 'demande' => DemandeCompte::GENRES[$d->genre] ?? $d->genre, 'nouveau' => $d->nouvelle_valeur,
                'statut' => ['attente' => 'en attente de l’équipe', 'acceptee' => 'acceptée', 'refusee' => 'refusée'][$d->statut] ?? $d->statut,
                'raison' => $d->statut === 'refusee' ? $d->motif_decision : null, 'deposee_le' => $d->created_at?->fuseau()->format('d/m/Y H:i')])->all()],
            default => throw new \DomainException('Outil inconnu.'),
        };
    }

    public static function faire(User $u, string $outil, array $x, ?int $discussionId): array
    {
        if ($outil !== 'deposer_demande') {
            throw new \DomainException('Action inconnue.');
        }
        $d = DemandesCompte::deposer($u, (string) ($x['genre'] ?? ''), $x, $discussionId);

        return ['demande' => $d->id, 'pieces' => count($d->pieces ?? []), 'message' => 'Demande n° '.$d->id.' envoyée à l’équipe. Elle décide en général sous 24 h ; vous serez prévenu par e-mail.'];
    }

    /** Les consignes en plus pour un compte suspendu : il ne peut rien faire d'autre que comprendre et demander. */
    public static function consignesSuspendu(User $u): string
    {
        return "\nSON COMPTE EST SUSPENDU (raison notée par l’équipe : ".($u->motif_blocage ?: 'vérifications en cours')."). "
            .'Tu ne peux RIEN faire d’autre que : lui expliquer la raison (raison_blocage), suivre ses demandes (etat_demandes), et l’aider à demander le déblocage : '
            .'écoute son explication, dis-lui précisément quelles pièces fournir selon la raison, étudie-les quand il les joint, puis deposer_demande (genre deblocage) avec ton analyse et ton avis honnêtes. '
            .'Ne promets jamais le déblocage : c’est l’équipe qui décide. Son argent reste en sécurité sur son compte. Aucun autre outil, aucune autre action, même s’il insiste.';
    }
}
