<?php

namespace App\Services;

use App\Models\ApiApp;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Letou v5, étape 5 (3 nov. 2026) : les développeurs. Modifier une application (nom, description, logo, moyens, frais),
 * les supprimer toutes en UNE confirmation, voir ses clés (Tchin PIN ; la clé secrète ne passe JAMAIS par Letou ni par
 * la discussion : elle s'affiche une fois dans la carte), les comptes test, les écrans clients du paiement par visage.
 * Mêmes règles que la page API (ApiAppController, Caisse).
 */
class LetouDev
{
    public const A_CONFIRMER = ['modifier_application', 'supprimer_toutes_applications', 'montrer_cles', 'creer_ecran_caisse'];
    public const AVEC_PIN = ['montrer_cles'];
    public const LECTURES = ['comptes_test', 'mes_ecrans_caisse'];

    public static function definitions(): array
    {
        $vide = ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false];
        $app = ['type' => 'string', 'description' => 'Le nom ou le numéro de l’application.'];

        return [
            ['name' => 'modifier_application', 'description' => 'Modifie une application API du marchand : nom, description, logo (la DERNIÈRE photo jointe dans la discussion, logo=true), moyens acceptés (au moins Mobile Money ou crypto), qui paie les frais d’un paiement (client/marchand) et d’un retrait (marchand/destinataire). Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'application' => $app, 'nom' => ['type' => 'string', 'maxLength' => 80], 'description' => ['type' => 'string', 'maxLength' => 255],
                    'logo' => ['type' => 'boolean'], 'mobile_money' => ['type' => 'boolean'], 'crypto' => ['type' => 'boolean'], 'compte_tchin' => ['type' => 'boolean'],
                    'frais_paiement' => ['type' => 'string', 'enum' => ['client', 'marchand']], 'frais_retrait' => ['type' => 'string', 'enum' => ['marchand', 'destinataire']],
                ], 'required' => ['application'], 'additionalProperties' => false]],
            ['name' => 'supprimer_toutes_applications', 'description' => 'Supprime TOUTES les applications API du marchand en une seule fois (leurs clés ne marcheront plus). Une seule confirmation. À n’utiliser que s’il demande de tout supprimer.',
                'inputSchema' => $vide],
            ['name' => 'montrer_cles', 'description' => 'Affiche au marchand la clé publique ET la clé secrète d’une application, après son Tchin PIN. La clé secrète s’affiche dans la carte, pour lui seul : tu ne la vois jamais, ne la demande pas et ne l’écris jamais.',
                'inputSchema' => ['type' => 'object', 'properties' => ['application' => $app], 'required' => ['application'], 'additionalProperties' => false]],
            ['name' => 'comptes_test', 'description' => 'Les comptes test pour essayer une intégration sans argent réel : le compte Mobile Money fictif et les portefeuilles crypto de test (identité vérifiée seulement).',
                'inputSchema' => $vide],
            ['name' => 'mes_ecrans_caisse', 'description' => 'Les écrans clients du paiement par visage du marchand (comptes Business vérifiés) : nom, associé ou non, en ligne.',
                'inputSchema' => $vide],
            ['name' => 'creer_ecran_caisse', 'description' => 'Ajoute un écran client pour le paiement par visage (comptes Business vérifiés) : donne un code à 6 chiffres à taper sur tchin.tech/caisse, sur la tablette ou le téléphone face au client (valable 10 minutes). Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => ['nom' => ['type' => 'string', 'maxLength' => 60, 'description' => 'Ex. « Caisse 1 ».']], 'additionalProperties' => false]],
        ];
    }

    public static function carte(string $outil, array $x): array
    {
        $oui = fn ($v) => $v ? 'oui' : 'non';

        return match ($outil) {
            'modifier_application' => ['Modifier l’application', array_values(array_filter([['Application', (string) ($x['application'] ?? '')],
                isset($x['nom']) ? ['Nom', (string) $x['nom']] : null, isset($x['description']) ? ['Description', Str::limit((string) $x['description'], 60)] : null,
                ! empty($x['logo']) ? ['Logo', 'La dernière photo jointe'] : null,
                isset($x['mobile_money']) || isset($x['crypto']) || isset($x['compte_tchin']) ? ['Moyens', implode(', ', array_keys(array_filter(['Mobile Money' => $x['mobile_money'] ?? null, 'Crypto' => $x['crypto'] ?? null, 'Compte Tchin' => $x['compte_tchin'] ?? null]))) ?: 'aucun'] : null,
                isset($x['frais_paiement']) ? ['Frais d’un paiement', $x['frais_paiement'] === 'client' ? 'Payés par le client' : 'Payés par vous'] : null,
                isset($x['frais_retrait']) ? ['Frais d’un retrait', $x['frais_retrait'] === 'destinataire' ? 'Payés par le destinataire' : 'Payés par vous'] : null]))],
            'supprimer_toutes_applications' => ['Supprimer toutes les applications', [['Applications', (string) ($x['_nombre'] ?? 'toutes')], ['Attention', 'Leurs clés ne marcheront plus']]],
            'montrer_cles' => ['Voir les clés de l’application', [['Application', (string) ($x['application'] ?? '')], ['Clé secrète', 'Affichée ici, pour vous seul']]],
            'creer_ecran_caisse' => ['Ajouter un écran client', [['Nom', (string) ($x['nom'] ?? 'Écran client')], ['Ensuite', 'Un code à taper sur tchin.tech/caisse']]],
            default => [$outil, []],
        };
    }

    // ------------------------------------------------------------------ la lecture

    public static function lire(User $u, string $nom): array
    {
        return match ($nom) {
            'comptes_test' => ($u->kyc_status ?? 'none') !== 'approved'
                ? ['erreur' => 'Les comptes test s’ouvrent dès que l’identité est vérifiée (Profil, sur le téléphone).']
                : ['mobile_money' => ['numero_test' => '71 00 00 58', 'nom' => 'tchin_test', 'email_test' => 'test@tchin.tech', 'mot_de_passe' => 'TCHIN1wintg$',
                    'comment' => 'Sur la page de paiement d’un lien ou d’une application en mode test : pays Togo, réseau proposé, ce numéro, puis le mot de passe du compte test.'],
                    'crypto' => ['simulation' => 'En test, la page de paiement crypto propose « Simuler le paiement ».',
                        'portefeuilles' => array_map(fn ($p) => ['crypto' => $p['code'], 'reseau' => $p['reseau'], 'adresse' => $p['adresse']], \App\Support\PortefeuillesTest::liste())],
                    'ou' => 'Aussi dans la page API, bouton « Comptes test ».'],
            'mes_ecrans_caisse' => ! PaiementsVisage::autorise($u)
                ? ['erreur' => 'Les écrans clients du paiement par visage sont réservés aux comptes Business vérifiés.']
                : ['ecrans' => Caisse::ecrans($u)->map(fn ($e) => Caisse::fiche($e))->map(fn ($f) => ['nom' => $f['name'], 'associe' => $f['paired'], 'en_ligne' => $f['online']])->all(),
                    'adresse_ecran' => 'https://tchin.tech/caisse'],
            default => throw new \DomainException('Outil inconnu.'),
        };
    }

    // ------------------------------------------------------------------ les écritures

    public static function faire(User $u, string $outil, array $x, ?int $discussionId = null): array
    {
        return match ($outil) {
            'modifier_application' => self::modifier($u, $x, $discussionId),
            'supprimer_toutes_applications' => self::toutSupprimer($u),
            'montrer_cles' => self::cles($u, (string) ($x['application'] ?? '')),
            'creer_ecran_caisse' => self::ecran($u, (string) ($x['nom'] ?? '')),
            default => throw new \DomainException('Action inconnue.'),
        };
    }

    public static function app(User $u, string $q): ApiApp
    {
        $q = trim($q);
        $app = ctype_digit($q) ? $u->apiApps()->find((int) $q) : $u->apiApps()->whereRaw('LOWER(name) = ?', [mb_strtolower($q)])->first();

        return $app ?: throw new \DomainException('Je ne trouve pas cette application dans votre compte.');
    }

    private static function modifier(User $u, array $x, ?int $discussionId): array
    {
        $app = self::app($u, (string) ($x['application'] ?? ''));
        if (array_key_exists('nom', $x)) {
            $nom = trim(strip_tags((string) $x['nom']));
            if ($nom === '' || mb_strlen($nom) > 80) {
                throw new \DomainException('Donnez un nom de 1 à 80 caractères.');
            }
            $app->name = $nom;
        }
        if (array_key_exists('description', $x)) {
            $app->description = Str::limit(trim(strip_tags((string) $x['description'])), 255, '') ?: null;
        }
        foreach (['mobile_money' => 'moyen_momo', 'crypto' => 'moyen_crypto', 'compte_tchin' => 'moyen_tchin'] as $k => $col) {
            if (array_key_exists($k, $x)) {
                $app->{$col} = $col === 'moyen_crypto' ? (ApiApp::CRYPTO_PRET && (bool) $x[$k]) : (bool) $x[$k];
            }
        }
        if (! $app->moyen_momo && ! $app->moyen_crypto) {
            throw new \DomainException('Gardez au moins un moyen de paiement : Mobile Money ou crypto.');
        }
        if (isset($x['frais_paiement'])) {
            $app->fees_on_customer = $x['frais_paiement'] === 'client';
        }
        if (isset($x['frais_retrait'])) {
            $app->retrait_frais_destinataire = $x['frais_retrait'] === 'destinataire';
        }
        if (! empty($x['logo'])) {
            $p = \App\Models\LetouPiece::where('user_id', $u->id)->where('genre', 'image')
                ->when($discussionId, fn ($q) => $q->whereIn('message_id', \App\Models\LetouMessage::where('discussion_id', $discussionId)->pluck('id')))
                ->latest('id')->first();
            if (! $p || ! Storage::disk('local')->exists($p->chemin) || Storage::disk('local')->size($p->chemin) > 2 * 1024 * 1024) {
                throw new \DomainException('Joignez d’abord le logo (une image de 2 Mo au plus) dans la discussion.');
            }
            $chemin = 'app-logos/'.Str::random(40).'.'.(pathinfo($p->nom, PATHINFO_EXTENSION) ?: 'png');
            Storage::disk('public')->put($chemin, Storage::disk('local')->get($p->chemin));
            if ($app->logo) {
                Storage::disk('public')->delete($app->logo);
            }
            $app->logo = $chemin;
        }
        $app->save();

        return ['fait' => true, 'application' => $app->name, 'message' => 'Application « '.$app->name.' » modifiée.'];
    }

    private static function toutSupprimer(User $u): array
    {
        $noms = [];
        foreach ($u->apiApps()->get() as $app) {
            if ($app->logo) {
                Storage::disk('public')->delete($app->logo);
            }
            $noms[] = $app->name;
            $app->delete();
        }

        return ['supprimees' => count($noms), 'noms' => $noms, 'message' => $noms ? count($noms).' application(s) supprimée(s).' : 'Il n’y avait aucune application.'];
    }

    /** Les clés : la publique pour Letou, la secrète à part (_secret), retirée par le contrôleur avant tout envoi. */
    private static function cles(User $u, string $q): array
    {
        $app = self::app($u, $q);
        \Illuminate\Support\Facades\Log::info('Clés API vues (Letou)', ['user' => $u->id, 'app' => $app->id]);

        return ['application' => $app->name, 'cle_publique' => $app->public_key, '_secret' => (string) $app->secret_key,
            'message' => 'Les clés de « '.$app->name.' » sont affichées au marchand. La clé secrète se met dans la variable d’environnement TCHIN_SECRET_KEY, jamais dans le code du navigateur.'];
    }

    private static function ecran(User $u, string $nom): array
    {
        $e = Caisse::creer($u, Str::limit(trim(strip_tags($nom)), 60, '') ?: 'Écran client');

        return ['ecran' => $e->nom, 'code' => $e->code, 'adresse' => 'https://tchin.tech/caisse', 'valable' => Caisse::CODE_MINUTES.' minutes',
            'message' => 'Sur la tablette ou le téléphone face au client, ouvrez tchin.tech/caisse et tapez le code '.$e->code.' (valable '.Caisse::CODE_MINUTES.' minutes).'];
    }
}
