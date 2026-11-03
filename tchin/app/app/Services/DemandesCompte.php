<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\DemandeCompte;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Les demandes du marchand déposées par Letou (3 nov. 2026) : Letou étudie et donne son avis, l'ÉQUIPE décide
 * (décision de l'utilisateur : la loi anti-blanchiment veut qu'une personne contrôle). Telegram à chaque demande ;
 * le marchand est prévenu de la décision par e-mail, WhatsApp (modèles approuvés) et dans sa cloche.
 */
class DemandesCompte
{
    /** Déposer une demande (depuis Letou, après confirmation du marchand). */
    public static function deposer(User $u, string $genre, array $x, ?int $discussionId): DemandeCompte
    {
        if (! isset(DemandeCompte::GENRES[$genre])) {
            throw new \DomainException('Demande inconnue.');
        }
        if ($genre === 'deblocage' && ! $u->blocked) {
            throw new \DomainException('Votre compte n’est pas suspendu.');
        }
        if ($genre !== 'deblocage') {
            if ($u->blocked) {
                throw new \DomainException('Votre compte est suspendu : demandez d’abord son déblocage.');
            }
            if (($u->kyc_status ?? 'none') !== 'approved') {
                throw new \DomainException('Faites d’abord la vérification d’identité (Profil, sur le téléphone).');
            }
        }
        if (DemandeCompte::where('user_id', $u->id)->where('genre', $genre)->where('statut', 'attente')->exists()) {
            throw new \DomainException('Une demande de ce genre attend déjà l’équipe : elle répond au plus vite.');
        }
        $nouvelle = Str::limit(trim(strip_tags((string) ($x['nouvelle_valeur'] ?? ''))), 191, '');
        if ($genre === 'type_compte' && ! in_array($nouvelle, ['etudiant', 'individuel', 'business'], true)) {
            throw new \DomainException('Type de compte possible : etudiant, individuel ou business.');
        }
        if (in_array($genre, ['entreprise', 'nom'], true) && mb_strlen($nouvelle) < 2) {
            throw new \DomainException('Dites le nouveau '.($genre === 'nom' ? 'nom' : 'nom de l’entreprise').'.');
        }
        $pieces = $discussionId ? \App\Models\LetouPiece::where('user_id', $u->id)
            ->whereIn('message_id', \App\Models\LetouMessage::where('discussion_id', $discussionId)->pluck('id'))
            ->latest('id')->take(10)->pluck('id')->all() : [];
        if ($genre !== 'deblocage' && ! $pieces) {
            throw new \DomainException('Joignez d’abord les pièces (photo ou PDF) dans la discussion : l’ancien et le nouveau document.');
        }
        $actuelle = match ($genre) {
            'entreprise' => $u->business_name, 'nom' => $u->owner_name,
            'type_compte' => optional(\App\Models\KycSubmission::where('user_id', $u->id)->where('status', 'approved')->latest('id')->first())->role,
            default => $u->motif_blocage ?: 'suspendu',
        };
        $d = DemandeCompte::create(['user_id' => $u->id, 'discussion_id' => $discussionId, 'genre' => $genre, 'valeur_actuelle' => $actuelle,
            'nouvelle_valeur' => $nouvelle ?: null, 'explication' => Str::limit(trim(strip_tags((string) ($x['explication'] ?? ''))), 2000, ''),
            'analyse' => Str::limit(trim(strip_tags(str_replace(['—', '–'], '-', (string) ($x['analyse'] ?? '')))), 4000, ''),
            'avis' => in_array($x['avis'] ?? '', ['favorable', 'defavorable', 'a_verifier'], true) ? $x['avis'] : 'a_verifier', 'pieces' => $pieces]);
        try {
            (new Telegram())->message('🟠 <b>Demande #'.$d->id.' · '.e(DemandeCompte::GENRES[$genre]).'</b>'."\n"
                .'👤 '.e($u->business_name ?: $u->email).' (#'.$u->id.')'."\n"
                .($d->nouvelle_valeur ? '➡️ '.e($d->nouvelle_valeur)."\n" : '')
                .'🤖 Avis de Letou : '.e(DemandeCompte::AVIS[$d->avis]).($d->analyse ? ' - '.e(Str::limit($d->analyse, 300)) : '')."\n"
                .'📎 '.count($pieces).' pièce(s)'."\n"
                .'👉 <a href="'.rtrim((string) config('tchin.url'), '/').'/wintg/demandes/'.$d->id.'">Décider</a>');
        } catch (\Throwable $e) {
            Log::warning('Telegram demande #'.$d->id.' : '.$e->getMessage());
        }

        return $d;
    }

    /** L'équipe accepte : le changement est fait tout de suite, le marchand est prévenu. */
    public static function accepter(DemandeCompte $d, ?string $note = null): void
    {
        if ($d->statut !== 'attente') {
            throw new \DomainException('Cette demande est déjà tranchée.');
        }
        $u = $d->user;
        switch ($d->genre) {
            case 'deblocage':
                $u->blocked = false;
                $u->motif_blocage = null;
                $u->save();
                AdminAuditLog::record('merchant.unblock', $u, ['demande' => $d->id]);
                break;
            case 'entreprise':
                $u->forceFill(['business_name' => $d->nouvelle_valeur])->save();
                break;
            case 'nom':
                $u->forceFill(['owner_name' => $d->nouvelle_valeur])->save();
                break;
            case 'type_compte':
                $k = \App\Models\KycSubmission::where('user_id', $u->id)->where('status', 'approved')->latest('id')->first();
                if (! $k) {
                    throw new \DomainException('Aucune vérification d’identité approuvée sur ce compte.');
                }
                $k->forceFill(['role' => $d->nouvelle_valeur])->save();
                break;
        }
        $d->forceFill(['statut' => 'acceptee', 'decide_par' => session('admin_id'), 'decide_le' => now(), 'motif_decision' => $note])->save();
        AdminAuditLog::record('demande.acceptee', $u, ['demande' => $d->id, 'genre' => $d->genre]);
        $texte = match ($d->genre) {
            'deblocage' => 'Votre compte Tchin est de nouveau actif. Merci pour votre patience.',
            'entreprise' => 'Nouveau nom d’entreprise : '.$d->nouvelle_valeur.'.',
            'nom' => 'Nouveau nom : '.$d->nouvelle_valeur.'.',
            default => 'Nouveau type de compte : '.['etudiant' => 'Étudiant', 'individuel' => 'Individuel', 'business' => 'Business'][$d->nouvelle_valeur].'.',
        };
        self::prevenir($u, $d->genre === 'deblocage' ? 'Votre compte Tchin est réactivé' : 'Votre demande est acceptée', $texte,
            $d->genre === 'deblocage' ? ['tchin_compte_reactive', [LetouAgent::nomAppel($u)]] : ['tchin_changement_valide', [LetouAgent::nomAppel($u), $texte]]);
    }

    /** L'équipe refuse, avec la raison donnée au marchand. */
    public static function refuser(DemandeCompte $d, string $motif): void
    {
        if ($d->statut !== 'attente') {
            throw new \DomainException('Cette demande est déjà tranchée.');
        }
        $motif = trim($motif) ?: 'les pièces ne suffisent pas pour le moment';
        $d->forceFill(['statut' => 'refusee', 'decide_par' => session('admin_id'), 'decide_le' => now(), 'motif_decision' => $motif])->save();
        AdminAuditLog::record('demande.refusee', $d->user, ['demande' => $d->id, 'genre' => $d->genre]);
        self::prevenir($d->user, 'Votre demande n’est pas acceptée', 'La raison : '.$motif.'. Écrivez à Letou dans votre compte pour envoyer d’autres pièces.',
            ['tchin_changement_refuse', [LetouAgent::nomAppel($d->user), $motif]]);
    }

    /** E-mail, cloche, et WhatsApp si le modèle est approuvé (un message, pas plus). */
    private static function prevenir(User $u, string $titre, string $texte, array $wa): void
    {
        // Le déblocage : l'observateur des comptes (UserObserver) envoie déjà « Votre compte Tchin est réactivé ».
        if ($wa[0] !== 'tchin_compte_reactive') {
            try {
                Mail::to($u->email)->send(new \App\Mail\MessageAdmin($u, $titre, $texte, route('letou'), 'Ouvrir Letou'));
            } catch (\Throwable $e) {
                Log::warning('E-mail demande #'.$u->id.' : '.$e->getMessage());
            }
        }
        try {
            \App\Notifications\Avis::envoyer($u, new \App\Notifications\Avis('admin', $titre, $texte, null, null, route('letou')));
        } catch (\Throwable $e) {
            Log::info('Avis demande #'.$u->id.' : '.$e->getMessage());
        }
        // Le déblocage : l'observateur des comptes (UserObserver) envoie déjà tchin_compte_reactive.
        if ($wa[0] !== 'tchin_compte_reactive') {
            $wa[1][0] = AvisWhatsApp::prenom($u);
            AvisWhatsApp::envoyer($u, $wa[0], $wa[1], [], 'demande:'.md5(json_encode($wa[1])));
        }
    }
}
