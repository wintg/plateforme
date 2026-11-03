<?php

namespace App\Observers;

use App\Models\User;
use App\Services\AvisEmail;
use App\Services\AvisWhatsApp;

/**
 * Les changements importants d'un compte, quel que soit le chemin (Paramètres, Letou, administration, vérification
 * automatique) : un e-mail (App\Services\AvisEmail) et un message WhatsApp quand le modèle est approuvé par Meta
 * (App\Services\AvisWhatsApp). 3 nov. 2026.
 */
class UserObserver
{
    /** Le mot de bienvenue, à l'ouverture du compte. */
    public function created(User $u): void
    {
        AvisEmail::envoyer($u, 'Bienvenue sur Tchin',
            "Votre compte Tchin est ouvert. Pour bien commencer :\n\n"
            ."1. Vérifiez votre identité depuis votre téléphone (Profil) : quelques minutes, et vous pourrez encaisser et retirer.\n"
            ."2. Créez votre Tchin PIN : il confirme chaque sortie d’argent de votre compte.\n"
            ."3. Créez votre premier lien de paiement, ou demandez à Letou, votre assistant, de le faire pour vous.\n\n"
            .'Vos clients paient comme ils veulent : Mobile Money au Togo, au Bénin et au Burkina Faso, crypto, ou compte Tchin.',
            route('dashboard'), 'Ouvrir Tchin', 'bienvenue');
    }

    public function updated(User $u): void
    {
        $p = AvisWhatsApp::prenom($u);

        // Supprimé par son titulaire (SuppressionCompte) : le dernier message, au numéro d'avant.
        if ($u->wasChanged('closed_at') && $u->closed_at) {
            AvisWhatsApp::envoyer($u, 'tchin_compte_supprime', [$p], [], 'supprime', (string) ($u->getOriginal('whatsapp') ?: $u->whatsapp));

            return;
        }
        if ($u->closed_at) {
            return;
        }

        if ($u->wasChanged('kyc_status')) {
            if ($u->kyc_status === 'approved') {
                AvisEmail::envoyer($u, 'Votre identité est vérifiée',
                    'Bonne nouvelle : votre identité est vérifiée. Votre compte Tchin est complet : vous pouvez encaisser, retirer et créer vos liens de paiement dès maintenant.',
                    route('dashboard'), 'Ouvrir Tchin', 'kyc-ok');
                AvisWhatsApp::envoyer($u, 'tchin_identite_verifiee', [$p], [], 'kyc');
                // Les relances d'activation repartent de zéro : celles de la vérification ne comptent plus.
                User::whereKey($u->id)->update(['relance_activation_count' => 0, 'relance_activation_at' => null]);
            } elseif ($u->kyc_status === 'rejected') {
                $k = \App\Models\KycSubmission::where('user_id', $u->id)->where('status', 'rejected')->latest('id')->first();
                $motif = $k?->review_note ?: 'les documents ne sont pas lisibles, reprenez-les bien nets';
                AvisEmail::envoyer($u, 'Votre vérification d’identité n’a pas abouti',
                    'Ce qu’il faut corriger : '.$motif.".\n\nVous pouvez la refaire tout de suite depuis votre profil, sur votre téléphone : une photo nette de votre pièce, puis un selfie bien éclairé.",
                    route('profil', ['onglet' => 'kyc']), 'Refaire la vérification', 'kyc-refus:'.$k?->id);
                AvisWhatsApp::envoyer($u, 'tchin_identite_refusee', [$p, $motif], [], 'kyc-refus:'.$k?->id);
            }
        }

        if ($u->wasChanged('blocked')) {
            $heure = now()->format('YmdH');
            if ($u->blocked) {
                $motif = $u->motif_blocage ?: 'des vérifications sont en cours sur votre compte';
                AvisEmail::envoyer($u, 'Votre compte Tchin est suspendu',
                    'La raison : '.$motif.".\n\nVotre argent reste en sécurité. Pour comprendre et débloquer votre compte, écrivez à Letou depuis votre compte : il vous explique tout et transmet vos documents à notre équipe.",
                    route('letou'), 'Écrire à Letou', 'b1:'.$heure);
                AvisWhatsApp::envoyer($u, 'tchin_compte_suspendu', [$p, $motif], [], 'b1:'.$heure);
            } else {
                AvisEmail::envoyer($u, 'Votre compte Tchin est réactivé',
                    'Bonne nouvelle : votre compte Tchin est de nouveau actif. Vous pouvez encaisser et retirer comme avant. Merci pour votre patience.',
                    route('dashboard'), 'Ouvrir Tchin', 'b0:'.$heure);
                AvisWhatsApp::envoyer($u, 'tchin_compte_reactive', [$p], [], 'b0:'.$heure);
            }
        }

        if ($u->wasChanged('email') && filled($u->getOriginal('email'))) {
            AvisWhatsApp::envoyer($u, 'tchin_email_modifie', [$p, AvisWhatsApp::masquerEmail((string) $u->email)], [], 'email:'.$u->email);
        }

        // Le numéro WhatsApp CHANGE (pas la première fois) : le nouveau numéro est prévenu.
        if ($u->wasChanged('whatsapp') && filled($u->whatsapp) && filled($u->getOriginal('whatsapp'))) {
            AvisWhatsApp::envoyer($u, 'tchin_numero_modifie', [$p], [], 'numero:'.$u->whatsapp, (string) $u->whatsapp);
        }
    }
}
