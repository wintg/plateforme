<?php

namespace App\Services;

use App\Models\KycSubmission;
use App\Notifications\Avis;

/**
 * Trancher un dossier de vérification — que ce soit l'automate
 * (`kyc:verifier`) ou, plus tard, l'administration.
 *
 * Une vérification approuvée donne au compte le nom de l'entreprise et du
 * titulaire qu'elle a établis : c'est ce que voient les clients sur les pages
 * de paiement. Le profil, lui, ne les modifie pas.
 */
class DecisionKyc
{
    public static function approuver(KycSubmission $kyc, ?int $adminId = null): void
    {
        $kyc->forceFill([
            'status'      => 'approved',
            'review_note' => null,
            'reviewed_by' => $adminId,
            'reviewed_at' => now(),
            'decide_par'  => $adminId ? 'admin' : 'auto',
        ])->save();

        if (! $user = $kyc->user) {
            return;
        }

        $user->kyc_status = 'approved';
        if ($kyc->entreprise) {
            $user->business_name = $kyc->entreprise;
        }
        if ($kyc->nom) {
            $user->owner_name = trim($kyc->prenom.' '.$kyc->nom);
        }
        $user->save();

        Avis::envoyer($user, new Avis(
            'verification', 'Identité vérifiée',
            'Votre compte est vérifié : vous pouvez encaisser et voir votre solde.',
            lien: route('profil', ['onglet' => 'kyc']),
        ));
    }

    public static function refuser(KycSubmission $kyc, ?string $motif, ?int $adminId = null): void
    {
        $motif = trim((string) $motif, " .") ?: null;
        // Le motif peut réunir plusieurs raisons (colonne TEXT depuis le 25 sept. 2026).
        $motif = $motif ? mb_substr($motif, 0, 1000) : null;

        $kyc->forceFill([
            'status'      => 'rejected',
            'review_note' => $motif,
            'reviewed_by' => $adminId,
            'reviewed_at' => now(),
            'decide_par'  => $adminId ? 'admin' : 'auto',
        ])->save();

        if (! $user = $kyc->user) {
            return;
        }

        $user->kyc_status = 'rejected';
        $user->save();

        Avis::envoyer($user, new Avis(
            'verification_refusee', 'Vérification refusée',
            'Vos documents n’ont pas pu être validés.'.($motif ? ' Motif : '.$motif.'.' : '').' Vous pouvez les envoyer à nouveau.',
            lien: route('profil', ['onglet' => 'kyc']),
        ));
    }
}
