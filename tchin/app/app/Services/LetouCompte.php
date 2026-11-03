<?php

namespace App\Services;

use App\Models\User;
use App\Support\Biometrie;
use App\Support\MasqueDonnees;
use App\Support\NomUtilisateur;
use App\Support\Pays;
use App\Support\Preferences;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Letou v5, étape 4 (3 nov. 2026) : le compte et ses réglages, depuis la discussion, avec les MÊMES règles que les pages
 * Paramètres et Profil. Toute écriture est confirmée par le marchand ; l'e-mail et la suppression du compte passent par
 * un code envoyé à l'adresse ACTUELLE ; supprimer le compte et retirer la biométrie demandent aussi le Tchin PIN.
 */
class LetouCompte
{
    /** Les écritures (confirmées). */
    public const A_CONFIRMER = ['modifier_reglage', 'supprimer_notifications', 'modifier_profil', 'changer_photo_profil',
        'demander_changement_email', 'confirmer_changement_email', 'demander_suppression_compte', 'supprimer_compte', 'retirer_biometrie',
        'changer_tchin_pin', 'activer_biometrie'];

    /** Pas à la voix : le clavier du Tchin PIN et l'empreinte se font à l'écran. */
    public const PAS_EN_LIVE = ['changer_tchin_pin', 'activer_biometrie'];

    /** Celles qui demandent en plus le Tchin PIN (ou la biométrie). */
    public const AVEC_PIN = ['supprimer_compte', 'retirer_biometrie'];

    public static function noms(): array
    {
        return array_column(self::definitions(), 'name');
    }

    public static function definitions(): array
    {
        $vide = ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false];
        $code = ['type' => 'string', 'description' => 'Le code à 6 chiffres reçu par e-mail, demandé avec demander_code.'];

        return [
            ['name' => 'mes_reglages', 'description' => 'Les réglages du compte : notifications (et leurs types), relevé mensuel par e-mail, fuseau horaire, devise, biométrie, paiement par visage, nom d’utilisateur, pays, numéro WhatsApp, sexe, e-mail, photo.',
                'inputSchema' => $vide],
            ['name' => 'modifier_reglage', 'description' => 'Change un réglage : notifications (valeur true/false), types_notifications (valeur = liste parmi '.implode(', ', array_keys(Preferences::TYPES)).'), releve_mensuel (true/false), fuseau (ex. Africa/Lome), devise (XOF, XAF, USD, EUR, INR, CNY), paiement_visage (true/false). Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'reglage' => ['type' => 'string', 'enum' => ['notifications', 'types_notifications', 'releve_mensuel', 'fuseau', 'devise', 'paiement_visage']],
                    'valeur' => ['description' => 'true/false, un texte, ou une liste de types.'],
                ], 'required' => ['reglage', 'valeur'], 'additionalProperties' => false]],
            ['name' => 'supprimer_notifications', 'description' => 'Efface toutes les notifications du marchand (sa cloche). Confirmé par le marchand.', 'inputSchema' => $vide],
            ['name' => 'modifier_profil', 'description' => 'Change le nom d’utilisateur (son Tchin ID), le pays, le numéro WhatsApp ou le sexe (homme, femme). Changer de pays oblige à donner le numéro WhatsApp du nouveau pays. Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'nom_utilisateur' => ['type' => 'string', 'maxLength' => 30], 'pays' => ['type' => 'string', 'description' => 'TG, BJ ou BF.'],
                    'whatsapp' => ['type' => 'string', 'description' => 'Le numéro WhatsApp avec l’indicatif.'], 'sexe' => ['type' => 'string', 'enum' => ['homme', 'femme']],
                ], 'additionalProperties' => false]],
            ['name' => 'changer_photo_profil', 'description' => 'Met comme photo de profil la DERNIÈRE photo que le marchand a jointe dans cette discussion. Confirmé par le marchand.', 'inputSchema' => $vide],
            ['name' => 'demander_changement_email', 'description' => 'Étape 1 pour changer d’e-mail : envoie un code à son adresse ACTUELLE. Ensuite, demande-lui ce code avec demander_code, puis confirmer_changement_email. Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => ['nouvel_email' => ['type' => 'string']], 'required' => ['nouvel_email'], 'additionalProperties' => false]],
            ['name' => 'confirmer_changement_email', 'description' => 'Étape 2 : avec le code reçu sur l’adresse actuelle, met la nouvelle adresse sur le compte. Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => ['code' => $code], 'required' => ['code'], 'additionalProperties' => false]],
            ['name' => 'demander_suppression_compte', 'description' => 'Étape 1 pour SUPPRIMER le compte : vérifie qu’il est vide (soldes, coffres, retraits en cours) et envoie un code à son e-mail. Ensuite, demande-lui le code avec demander_code, puis supprimer_compte. Confirmé par le marchand.',
                'inputSchema' => $vide],
            ['name' => 'supprimer_compte', 'description' => 'Étape 2 : supprime définitivement le compte avec le code reçu par e-mail. Confirmé par le Tchin PIN.',
                'inputSchema' => ['type' => 'object', 'properties' => ['code' => $code], 'required' => ['code'], 'additionalProperties' => false]],
            ['name' => 'changer_tchin_pin', 'description' => 'Change son Tchin PIN (ou le crée s’il n’en a pas) : le clavier apparaît à l’écran, il tape lui-même son code actuel puis le nouveau deux fois. Tu ne vois JAMAIS les chiffres : ne les demande jamais dans la discussion.',
                'inputSchema' => $vide],
            ['name' => 'activer_biometrie', 'description' => 'Active la biométrie (empreinte ou visage) sur l’appareil qu’il utilise en ce moment, pour confirmer ensuite sans taper le Tchin PIN. Il touche « Oui », puis son appareil lui demande son empreinte ou son visage.',
                'inputSchema' => $vide],
            ['name' => 'retirer_biometrie', 'description' => 'Retire l’empreinte ou le visage enregistrés pour confirmer (biométrie) sur tous ses appareils ; le Tchin PIN reste. Pour l’activer : activer_biometrie. Confirmé par le Tchin PIN.',
                'inputSchema' => $vide],
        ];
    }

    /** La carte de confirmation : [titre, lignes]. */
    public static function carte(string $outil, array $x): array
    {
        $oui = fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN) ? 'Activé' : 'Désactivé';

        return match ($outil) {
            'modifier_reglage' => ['Changer un réglage', [['Réglage', ['notifications' => 'Notifications', 'types_notifications' => 'Types de notifications', 'releve_mensuel' => 'Relevé mensuel par e-mail',
                'fuseau' => 'Fuseau horaire', 'devise' => 'Devise', 'paiement_visage' => 'Paiement par visage'][$x['reglage'] ?? ''] ?? '-'],
                ['Nouveau', in_array($x['reglage'] ?? '', ['notifications', 'releve_mensuel', 'paiement_visage'], true) ? $oui($x['valeur'] ?? false)
                    : (is_array($x['valeur'] ?? null) ? implode(', ', array_map(fn ($t) => Preferences::TYPES[$t] ?? $t, $x['valeur'])) : (string) ($x['valeur'] ?? ''))]]],
            'supprimer_notifications' => ['Effacer toutes les notifications', [['Attention', 'Elles ne reviendront pas']]],
            'modifier_profil' => ['Modifier le profil', array_values(array_filter([
                isset($x['nom_utilisateur']) ? ['Tchin ID', NomUtilisateur::normaliser($x['nom_utilisateur']).NomUtilisateur::DOMAINE] : null,
                isset($x['pays']) ? ['Pays', Pays::actifs()->firstWhere('code', strtoupper((string) $x['pays']))['name'] ?? strtoupper((string) $x['pays'])] : null,
                isset($x['whatsapp']) ? ['WhatsApp', (string) $x['whatsapp']] : null, isset($x['sexe']) ? ['Sexe', ucfirst((string) $x['sexe'])] : null]))],
            'changer_photo_profil' => ['Changer la photo de profil', [['Photo', 'La dernière jointe dans la discussion']]],
            'demander_changement_email' => ['Changer d’e-mail', [['Nouveau', (string) ($x['nouvel_email'] ?? '')], ['Code', 'Envoyé à votre adresse actuelle']]],
            'confirmer_changement_email' => ['Confirmer le nouvel e-mail', [['Code', '••••••']]],
            'demander_suppression_compte' => ['Supprimer mon compte', [['Étape 1', 'Un code part à votre e-mail'], ['Attention', 'La suppression est définitive']]],
            'supprimer_compte' => ['Supprimer définitivement le compte', [['Attention', 'Irréversible : le compte, ses liens et ses applications disparaissent']]],
            'changer_tchin_pin' => ['Changer mon Tchin PIN', [['Étapes', 'Le code actuel, puis le nouveau deux fois'], ['Letou', 'Ne voit jamais vos chiffres']]],
            'activer_biometrie' => ['Activer la biométrie', [['Appareil', 'Celui-ci (empreinte ou visage)'], ['Ensuite', 'Vous confirmez sans taper le Tchin PIN']]],
            'retirer_biometrie' => ['Retirer la biométrie', [['Appareils', 'Tous'], ['Reste', 'Votre Tchin PIN']]],
            default => [$outil, []],
        };
    }

    // ------------------------------------------------------------------ la lecture

    public static function lire(User $u, string $nom): array
    {
        if ($nom !== 'mes_reglages') {
            throw new \DomainException('Outil inconnu.');
        }
        $pays = Pays::actifs()->keyBy('code');
        $visage = \Illuminate\Support\Facades\Schema::hasTable('visages_paiement')
            && \Illuminate\Support\Facades\DB::table('visages_paiement')->where('user_id', $u->id)->where('statut', 'actif')->exists();

        return [
            'notifications' => (bool) ($u->notif_actives ?? true),
            'types_notifications' => array_map(fn ($t) => Preferences::TYPES[$t] ?? $t, Preferences::choisis($u->notif_types)),
            'releve_mensuel' => (bool) ($u->releve_mensuel ?? true),
            'fuseau' => $u->timezone ?: 'Africa/Lome', 'devise' => $u->devise ?: 'XOF',
            'biometrie' => Biometrie::nombre($u) > 0 ? Biometrie::nombre($u).' appareil(s)' : 'aucune',
            'tchin_pin' => \App\Support\TchinPin::defini($u) ? 'défini' : 'pas encore défini',
            'paiement_visage' => ['autorise' => (bool) ($u->paiement_visage ?? true), 'visage_enregistre' => $visage],
            'tchin_id' => $u->tchinId(), 'pays' => $pays[strtoupper((string) $u->country)]['name'] ?? $u->country,
            'whatsapp' => $u->whatsapp ?: $u->phone, 'sexe' => $u->sexe, 'email' => $u->email, 'photo' => (bool) $u->avatar,
            'identite' => ($u->kyc_status ?? 'none') === 'approved' ? 'vérifiée' : 'non vérifiée',
        ];
    }

    // ------------------------------------------------------------------ les écritures

    public static function faire(User $u, string $outil, array $x, ?int $discussionId = null): array
    {
        return match ($outil) {
            'modifier_reglage' => self::reglage($u, (string) ($x['reglage'] ?? ''), $x['valeur'] ?? null),
            'supprimer_notifications' => self::effacerNotifications($u),
            'modifier_profil' => self::profil($u, $x),
            'changer_photo_profil' => self::photo($u, $discussionId),
            'demander_changement_email' => self::codeEmail($u, (string) ($x['nouvel_email'] ?? '')),
            'confirmer_changement_email' => self::changerEmail($u, (string) ($x['code'] ?? '')),
            'demander_suppression_compte' => self::codeSuppression($u),
            'supprimer_compte' => self::supprimerCompte($u, (string) ($x['code'] ?? '')),
            'retirer_biometrie' => self::retirerBiometrie($u),
            'changer_tchin_pin' => throw new \DomainException('Tapez vos codes sur le clavier.'),
            'activer_biometrie' => self::biometrieActivee($u),
            default => throw new \DomainException('Action inconnue.'),
        };
    }

    private static function reglage(User $u, string $reglage, mixed $valeur): array
    {
        $bool = fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN);
        switch ($reglage) {
            case 'notifications':
                $u->forceFill(['notif_actives' => $bool($valeur)])->save();
                break;
            case 'types_notifications':
                $types = array_values(array_intersect(array_keys(Preferences::TYPES), array_map('strval', (array) $valeur)));
                if (! $types) {
                    throw new \DomainException('Choisissez au moins un type : '.implode(', ', Preferences::TYPES).'.');
                }
                $tous = count(array_diff(array_keys(Preferences::TYPES), $types)) === 0;
                $u->forceFill(['notif_actives' => true, 'notif_types' => $tous ? null : $types])->save();
                break;
            case 'releve_mensuel':
                $u->forceFill(['releve_mensuel' => $bool($valeur)])->save();
                break;
            case 'fuseau':
                if (! in_array((string) $valeur, \DateTimeZone::listIdentifiers(), true)) {
                    throw new \DomainException('Ce fuseau horaire n’existe pas (ex. Africa/Lome, Africa/Porto-Novo, Africa/Ouagadougou).');
                }
                $u->forceFill(['timezone' => (string) $valeur])->save();
                break;
            case 'devise':
                $d = strtoupper((string) $valeur);
                if (! isset(\App\Support\Devises::LISTE[$d])) {
                    throw new \DomainException('Devises possibles : '.implode(', ', array_keys(\App\Support\Devises::LISTE)).'.');
                }
                $u->forceFill(['devise' => $d])->save();
                break;
            case 'paiement_visage':
                $u->forceFill(['paiement_visage' => $bool($valeur)])->save();
                break;
            default:
                throw new \DomainException('Ce réglage ne se change pas ici.');
        }

        return ['fait' => true, 'reglage' => $reglage, 'message' => 'Réglage enregistré.'];
    }

    private static function effacerNotifications(User $u): array
    {
        $n = $u->notifications()->delete();

        return ['effacees' => $n, 'message' => $n ? $n.' notification(s) effacée(s).' : 'Il n’y avait aucune notification.'];
    }

    private static function profil(User $u, array $x): array
    {
        $avant = ['username' => $u->username, 'country' => $u->country, 'whatsapp' => $u->whatsapp ?: $u->phone, 'sexe' => $u->sexe];
        $d = [
            'username' => array_key_exists('nom_utilisateur', $x) ? NomUtilisateur::normaliser((string) $x['nom_utilisateur']) : $u->username,
            'country' => array_key_exists('pays', $x) ? strtoupper((string) $x['pays']) : $u->country,
            'phone' => array_key_exists('whatsapp', $x) ? trim((string) $x['whatsapp']) : ($u->whatsapp ?: $u->phone),
            'sexe' => array_key_exists('sexe', $x) ? (string) $x['sexe'] : $u->sexe,
        ];
        if ($d['country'] !== $u->country && ! array_key_exists('whatsapp', $x)) {
            throw new \DomainException('Pour changer de pays, donnez aussi votre numéro WhatsApp de ce pays.');
        }
        $v = Validator::make($d, [
            'username' => NomUtilisateur::regles($u->id), 'country' => 'required|string|size:2|in:'.implode(',', Pays::codesPour($u)),
            'phone' => 'required|string|max:30', 'sexe' => 'nullable|in:homme,femme',
        ], NomUtilisateur::messages());
        if ($v->fails()) {
            throw new \DomainException($v->errors()->first());
        }
        $chiffres = preg_replace('/\D/', '', preg_replace('/^\s*\+\d{1,4}/', '', $d['phone']));
        if (strlen($chiffres) < 6) {
            throw new \DomainException('Indiquez votre numéro WhatsApp, avec l’indicatif.');
        }
        $u->forceFill(['username' => $d['username'], 'country' => $d['country'], 'phone' => $d['phone'], 'whatsapp' => $d['phone'], 'sexe' => $d['sexe'] ?: null])->save();
        $change = array_keys(array_filter(['Tchin ID' => $avant['username'] !== $u->username, 'pays' => $avant['country'] !== $u->country,
            'numéro WhatsApp' => $avant['whatsapp'] !== $u->whatsapp, 'sexe' => $avant['sexe'] !== $u->sexe]));
        // Un nouveau numéro : un message de sécurité, sur ce numéro, dès que Meta a approuvé le modèle.
        if ($avant['whatsapp'] !== $u->whatsapp) {
            try {
                WhatsAppTchin::modele((string) $u->whatsapp, 'tchin_numero_modifie', [\App\Services\LetouAgent::nomAppel($u)]);
            } catch (\Throwable $e) {
                Log::info('WhatsApp numéro modifié #'.$u->id.' : '.$e->getMessage());
            }
        }

        return ['fait' => true, 'change' => $change ?: ['rien'], 'tchin_id' => $u->tchinId(), 'message' => $change ? 'Profil mis à jour : '.implode(', ', $change).'.' : 'Rien n’a changé.'];
    }

    private static function photo(User $u, ?int $discussionId): array
    {
        $p = \App\Models\LetouPiece::where('user_id', $u->id)->where('genre', 'image')
            ->when($discussionId, fn ($q) => $q->whereIn('message_id', \App\Models\LetouMessage::where('discussion_id', $discussionId)->pluck('id')))
            ->latest('id')->first();
        if (! $p || ! Storage::disk('local')->exists($p->chemin)) {
            throw new \DomainException('Joignez d’abord la photo dans la discussion.');
        }
        $binaire = \App\Support\Photo::carre(Storage::disk('local')->path($p->chemin), $p->mime);
        if (! $binaire) {
            throw new \DomainException('Cette photo n’a pas pu être lue : essayez une image JPG ou PNG.');
        }
        $chemin = 'avatars/'.$u->id.'-'.Str::lower(Str::random(10)).'.webp';
        Storage::disk('public')->put($chemin, $binaire);
        $ancien = $u->avatar;
        $u->forceFill(['avatar' => $chemin])->save();
        if ($ancien && str_starts_with($ancien, 'avatars/')) {
            Storage::disk('public')->delete($ancien);
        }

        return ['fait' => true, 'message' => 'Photo de profil mise à jour.'];
    }

    private static function codeEmail(User $u, string $nouvel): array
    {
        $nouvel = mb_strtolower(trim($nouvel));
        if ($souci = \App\Support\Courriel::probleme($nouvel)) {
            throw new \DomainException($souci);
        }
        if ($nouvel === mb_strtolower((string) $u->email)) {
            throw new \DomainException('C’est déjà votre adresse.');
        }
        if (User::whereRaw('LOWER(email) = ?', [$nouvel])->exists()) {
            throw new \DomainException('Cette adresse est déjà celle d’un autre compte Tchin.');
        }
        if (! Cache::add('letou-email-limite:'.$u->id, 1, now()->addMinute())) {
            throw new \DomainException('Un code vient de partir : patientez une minute.');
        }
        $code = (string) random_int(100000, 999999);
        Cache::put('letou-email:'.$u->id, ['hash' => Hash::make($code), 'nouvel' => $nouvel, 'essais' => 0], now()->addMinutes(10));
        Mail::mailer('connexion')->to($u->email)->send(new \App\Mail\MessageAdmin($u, 'Votre code pour changer d’e-mail',
            'Vous avez demandé à Letou de remplacer l’adresse de votre compte Tchin par '.$nouvel.".\n\nVotre code : ".$code
            ."\n\nIl est valable 10 minutes. Si ce n’est pas vous, ne donnez ce code à personne et changez votre Tchin PIN."));

        return ['code_envoye' => true, 'a' => MasqueDonnees::appliquer(['email' => $u->email])['email'], 'message' => 'Code envoyé à votre adresse actuelle : demandez-le au marchand avec demander_code.'];
    }

    private static function changerEmail(User $u, string $code): array
    {
        $rec = Cache::get('letou-email:'.$u->id);
        if (! $rec) {
            throw new \DomainException('Le code a expiré : redemandez-en un.');
        }
        if ($rec['essais'] >= 5) {
            Cache::forget('letou-email:'.$u->id);
            throw new \DomainException('Trop d’essais : redemandez un code.');
        }
        if (! preg_match('/^\d{6}$/', trim($code)) || ! Hash::check(trim($code), $rec['hash'])) {
            $rec['essais']++;
            Cache::put('letou-email:'.$u->id, $rec, now()->addMinutes(10));
            throw new \DomainException('Code incorrect.');
        }
        if (User::whereRaw('LOWER(email) = ?', [$rec['nouvel']])->whereKeyNot($u->id)->exists()) {
            throw new \DomainException('Cette adresse est déjà celle d’un autre compte Tchin.');
        }
        Cache::forget('letou-email:'.$u->id);
        $ancien = (string) $u->email;
        $u->forceFill(['email' => $rec['nouvel'], 'email_verified_at' => now()])->save();
        // L'ancienne adresse est prévenue (si ce n'était pas lui, il peut réagir), et son WhatsApp aussi dès que possible.
        try {
            Mail::mailer('connexion')->to($ancien)->send(new \App\Mail\MessageAdmin($u, 'L’adresse de votre compte Tchin a changé',
                'L’adresse de votre compte Tchin est maintenant '.MasqueDonnees::appliquer(['email' => $rec['nouvel']])['email']
                .".\n\nSi ce n’est pas vous, répondez à ce message tout de suite : nous bloquerons le compte."));
            if ($u->whatsapp) {
                WhatsAppTchin::modele((string) $u->whatsapp, 'tchin_email_modifie', [LetouAgent::nomAppel($u), MasqueDonnees::appliquer(['email' => $rec['nouvel']])['email']]);
            }
        } catch (\Throwable $e) {
            Log::info('Avis changement e-mail #'.$u->id.' : '.$e->getMessage());
        }

        return ['fait' => true, 'email' => $rec['nouvel'], 'message' => 'Votre nouvelle adresse est enregistrée ; l’ancienne a été prévenue.'];
    }

    private static function codeSuppression(User $u): array
    {
        if ($raison = SuppressionCompte::empechement($u)) {
            throw new \DomainException($raison);
        }
        if (! Cache::add('letou-suppression-limite:'.$u->id, 1, now()->addMinute())) {
            throw new \DomainException('Un code vient de partir : patientez une minute.');
        }
        $code = (string) random_int(100000, 999999);
        // La même clé que la page Paramètres : un seul code de suppression à la fois.
        Cache::put('suppression:'.$u->id, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(10));
        Mail::mailer('connexion')->to($u->email)->send(new \App\Mail\CodeSuppression($code));

        return ['code_envoye' => true, 'a' => MasqueDonnees::appliquer(['email' => $u->email])['email'], 'message' => 'Code de suppression envoyé : demandez-le avec demander_code, puis supprimer_compte.'];
    }

    private static function supprimerCompte(User $u, string $code): array
    {
        $rec = Cache::get('suppression:'.$u->id);
        if (! $rec) {
            throw new \DomainException('Le code a expiré : redemandez-en un.');
        }
        if ($rec['tries'] >= 5) {
            Cache::forget('suppression:'.$u->id);
            throw new \DomainException('Trop d’essais : redemandez un code.');
        }
        if (! preg_match('/^\d{6}$/', trim($code)) || ! Hash::check(trim($code), $rec['hash'])) {
            $rec['tries']++;
            Cache::put('suppression:'.$u->id, $rec, now()->addMinutes(10));
            throw new \DomainException('Code incorrect.');
        }
        if ($raison = SuppressionCompte::empechement($u)) {
            throw new \DomainException($raison);
        }
        Cache::forget('suppression:'.$u->id);
        $whatsapp = (string) ($u->whatsapp ?: '');
        $appel = LetouAgent::nomAppel($u);
        SuppressionCompte::supprimer($u);
        if ($whatsapp !== '') {
            try {
                WhatsAppTchin::modele($whatsapp, 'tchin_compte_supprime', [$appel]);
            } catch (\Throwable $e) {
                Log::info('WhatsApp compte supprimé : '.$e->getMessage());
            }
        }

        return ['fait' => true, '_compte_supprime' => true, 'suite' => route('compte.supprime'), 'message' => 'Votre compte est supprimé. Au revoir, et merci d’avoir utilisé Tchin.'];
    }

    /** L'appareil vient d'enregistrer sa clé (routes securite.biometrie, comme Paramètres) : on le vérifie ici. */
    private static function biometrieActivee(User $u): array
    {
        if (! \App\Models\Biometrie::where('user_id', $u->id)->where('created_at', '>=', now()->subMinutes(10))->exists()) {
            throw new \DomainException('La biométrie n’a pas été enregistrée sur cet appareil. Réessayez, ou faites-le dans Paramètres › Sécurité.');
        }

        return ['fait' => true, 'appareils' => Biometrie::nombre($u), 'message' => 'Biométrie activée sur cet appareil : vous pouvez confirmer avec votre empreinte ou votre visage.'];
    }

    private static function retirerBiometrie(User $u): array
    {
        $n = 0;
        foreach (Biometrie::identifiants($u) as $id) {
            $n += Biometrie::retirer($u, (string) $id) ? 1 : 0;
        }

        return ['fait' => true, 'retirees' => $n, 'message' => $n ? 'Biométrie retirée de '.$n.' appareil(s). Votre Tchin PIN reste.' : 'Aucune biométrie n’était enregistrée.'];
    }
}
