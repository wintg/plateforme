<?php

namespace App\Services;

use App\Models\User;
use App\Support\Pays;
use App\Support\Relecture;
use App\Support\TchinPin;
use App\Support\TchinPinRefuse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Les outils d'ACTION du serveur MCP (1er nov. 2026), en plus de la lecture (OutilsMarchand).
 *
 * Quand de l'argent sort (envoyer à un Tchin ID, retirer vers Mobile Money, déplacer entre pays, lien de retrait
 * réel) ou qu'une intégration peut casser (supprimer une application), l'IA ne fait RIEN elle-même : elle prépare
 * une DEMANDE et rend une adresse tchin.tech/ia/confirmer/… L'utilisateur, connecté à Tchin, vérifie chaque ligne
 * et confirme avec son Tchin PIN. La demande vit 15 minutes, ne sert qu'une fois, ne s'ouvre qu'à son compte ;
 * seule l'empreinte du jeton est gardée. L'exécution passe par le même code que Letou (LetouAgent::faire), donc
 * par les mêmes contrôles (solde, plafonds, sceau, sécurité).
 *
 * Les petites modifications (lien, application, cashback vers son solde) se font directement : l'hôte (ChatGPT,
 * Claude…) demande lui-même la permission avant un outil qui écrit.
 */
class McpDemandes
{
    public const MINUTES = 15;

    public const PAR_HEURE = 10;

    /** Les plafonds de l'argent préparé par une IA : par demande, et sur 24 heures (demandes faites ou en cours). */
    public const PLAFOND_DEMANDE = 500_000;

    public const PLAFOND_JOUR = 1_000_000;

    /** Le montant en F CFA d'une demande d'argent (0 pour une demande sans argent ou en crypto). */
    private static function montantXof(string $outil, array $x): int
    {
        return in_array($outil, ['envoyer_argent', 'retirer_mobile_money', 'deplacer_argent'], true)
            || ($outil === 'creer_lien_retrait' && ($x['moyen'] ?? 'momo') === 'momo') ? (int) ($x['montant'] ?? 0) : 0;
    }

    /** Le plafond sur 24 heures, compté sur les demandes déjà faites ou en cours. Lève \DomainException. */
    private static function plafonds(User $u, string $outil, array $x): void
    {
        $m = self::montantXof($outil, $x);
        if ($m <= 0) {
            return;
        }
        if ($m > self::PLAFOND_DEMANDE) {
            throw new \DomainException('Une IA ne prépare pas plus de '.number_format(self::PLAFOND_DEMANDE, 0, ',', ' ').' F à la fois : faites cette opération vous-même sur tchin.tech.');
        }
        $jour = DB::table('mcp_demandes')->where('user_id', $u->id)->whereIn('statut', ['fait', 'en_cours'])->where('updated_at', '>=', now()->subDay())
            ->get(['outil', 'arguments'])->sum(fn ($d) => self::montantXof($d->outil, (array) ((json_decode($d->arguments, true) ?: [])['x'] ?? [])));
        if ($jour + $m > self::PLAFOND_JOUR) {
            throw new \DomainException('Plafond atteint : '.number_format(self::PLAFOND_JOUR, 0, ',', ' ').' F par 24 heures pour l’argent préparé par une IA. Faites cette opération vous-même sur tchin.tech.');
        }
    }

    /** Ce qui attend la confirmation sur Tchin, avec le Tchin PIN. */
    public const A_CONFIRMER = ['envoyer_argent', 'retirer_mobile_money', 'deplacer_argent', 'creer_lien_retrait', 'supprimer_application'];

    /** Ce qui change quelque chose (refusé à un accès « lecture seule »). */
    public const ECRITURE = ['envoyer_argent', 'retirer_mobile_money', 'deplacer_argent', 'creer_lien_retrait', 'supprimer_application',
        'modifier_lien', 'supprimer_lien', 'annuler_lien_retrait', 'creer_application', 'convertir_cashback'];

    /** Les pages de Tchin que l'IA peut ouvrir à l'utilisateur (ce qui se fait mieux sur l'écran de Tchin). */
    public const PAGES = [
        'accueil' => ['dashboard', 'L’accueil : soldes, recharger (Mobile Money ou crypto), retirer en crypto, scanner un QR'],
        'transactions' => ['transactions', 'Toutes les opérations, avec les statistiques'],
        'envoyer' => ['envoi', 'Envoyer de l’argent à un compte Tchin'],
        'liens' => ['links', 'Les liens de paiement et formulaires'],
        'cashback' => ['cashback', 'Le cashback et les cartes à gratter'],
        'parrainage' => ['parrainage', 'Le parrainage'],
        'banque' => ['banque', 'La banque Tchin et les coffres'],
        'prelevements' => ['prelevements', 'Les prélèvements (abonnements payés)'],
        'api' => ['api', 'Les applications API et leurs clés (la clé secrète avec le Tchin PIN)'],
        'parametres' => ['parametres', 'Les paramètres : Tchin PIN, biométrie, notifications, relevé mensuel'],
        'profil' => ['profil', 'Le profil et la photo'],
        'verification' => ['verification', 'La vérification d’identité (KYC), depuis le téléphone'],
        'letou' => ['letou', 'Letou, l’assistant de Tchin'],
    ];

    /** Absents de l'édition annuaire (/mcp/app) : tout ce qui fait sortir ou bouger de l'argent. */
    public const HORS_ANNUAIRE = ['envoyer_argent', 'retirer_mobile_money', 'deplacer_argent', 'creer_lien_retrait', 'supprimer_application', 'etat_demande', 'convertir_cashback'];

    public static function definitions(bool $app = false): array
    {
        $pages = $app ? array_diff_key(self::PAGES, ['envoyer' => 1]) : self::PAGES;
        $lecture = ['readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false];
        $prepare = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false];
        $ecrit = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
        $efface = ['readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => true, 'openWorldHint' => false];
        $pays = ['type' => 'string', 'enum' => ['TG', 'BJ', 'BF'], 'description' => 'TG (Togo), BJ (Bénin) ou BF (Burkina Faso).'];
        $lien = ['type' => 'string', 'description' => 'L’adresse du lien (https://tchin.tech/pay/…) ou son code.'];
        $confirme = ' NE FAIT RIEN TOUT DE SUITE : prépare une demande et rend une adresse tchin.tech où l’utilisateur vérifie et confirme lui-même avec son Tchin PIN (15 minutes). Ensuite, appelez etat_demande.';
        $d = fn (string $nom, string $titre, string $desc, array $props, array $requis, array $notes) => [
            'name' => $nom, 'title' => $titre, 'description' => $desc,
            'inputSchema' => ['type' => 'object', 'properties' => $props ?: new \stdClass] + ($requis ? ['required' => $requis] : []) + ['additionalProperties' => false],
            'annotations' => ['title' => $titre] + $notes,
        ];

        $liste = [
            $d('envoyer_argent', 'Envoyer de l’argent', 'Envoie de l’argent d’un solde pays de l’utilisateur vers le compte Tchin d’une autre personne (son Tchin ID, ex. boutique@tchin). Frais : tarif des envois entre comptes.'.$confirme,
                ['tchin_id' => ['type' => 'string'], 'montant' => ['type' => 'integer', 'minimum' => 1, 'description' => 'En F CFA.'],
                    'depuis' => $pays + ['description' => 'Le solde qui paie.'], 'vers' => $pays + ['description' => 'Le solde du destinataire (par défaut, le même pays).']],
                ['tchin_id', 'montant', 'depuis'], $prepare),
            $d('retirer_mobile_money', 'Retirer vers Mobile Money', 'Retire de l’argent d’un solde pays vers un numéro Mobile Money (frais pris dans le montant). Appelez d’abord reseaux_retrait pour connaître les réseaux et leurs frais.'.$confirme,
                ['depuis' => $pays + ['description' => 'Le solde qui paie.'], 'pays' => $pays + ['description' => 'Le pays du numéro (par défaut, le même).'],
                    'reseau' => ['type' => 'string', 'description' => 'Le code du réseau (donné par reseaux_retrait).'], 'telephone' => ['type' => 'string'],
                    'montant' => ['type' => 'integer', 'minimum' => 1, 'description' => 'En F CFA.']],
                ['depuis', 'reseau', 'telephone', 'montant'], $prepare),
            $d('deplacer_argent', 'Déplacer entre mes soldes', 'Déplace de l’argent entre deux soldes pays de l’utilisateur (ex. du Bénin vers le Togo).'.$confirme,
                ['depuis' => $pays, 'vers' => $pays, 'montant' => ['type' => 'integer', 'minimum' => 1, 'description' => 'En F CFA.']], ['depuis', 'vers', 'montant'], $prepare),
            $d('creer_lien_retrait', 'Envoyer un lien de retrait', 'Crée un lien de retrait : la personne reçoit un e-mail et retire elle-même le montant (Mobile Money ou crypto), payé par le solde de l’utilisateur. '
                .'En test (test=true) : créé tout de suite, sans argent réel. En réel :'.$confirme,
                ['moyen' => ['type' => 'string', 'enum' => ['momo', 'crypto']], 'pays' => $pays, 'devise' => ['type' => 'string', 'enum' => ['USDT', 'TRX', 'BNB', 'SOL']],
                    'montant' => ['type' => 'number', 'description' => 'En F CFA pour momo, en unités de la crypto sinon.'], 'email' => ['type' => 'string'],
                    'titre' => ['type' => 'string', 'maxLength' => 80], 'message' => ['type' => 'string', 'maxLength' => 255], 'test' => ['type' => 'boolean']],
                ['moyen', 'montant', 'email', 'titre'], $prepare),
            $d('supprimer_application', 'Supprimer une application API', 'Supprime une application API (ses clés ne marcheront plus).'.$confirme,
                ['application' => ['type' => 'string', 'description' => 'Le nom ou le numéro de l’application.']], ['application'], $prepare + ['destructiveHint' => true]),
            $d('etat_demande', 'État d’une demande', 'Dit si une demande préparée (envoyer_argent, retirer_mobile_money, deplacer_argent…) a été confirmée et faite, refusée, a échoué ou attend encore. '
                .'Ne dites jamais à l’utilisateur que c’est fait avant que ceci réponde « fait ».',
                ['demande' => ['type' => 'string', 'description' => 'La référence rendue (D123).']], ['demande'], $lecture),
            $d('reseaux_retrait', 'Réseaux de retrait', 'Les réseaux Mobile Money qui peuvent recevoir un retrait dans un pays (code, nom), avec leurs frais, et ceux qui marchent en ce moment.',
                ['pays' => $pays], ['pays'], $lecture),
            $d('mes_applications', 'Mes applications API', 'Les applications API du compte : nom, description, moyens acceptés, qui paie les frais, date. Jamais les clés secrètes.', [], [], $lecture),
            $d('mes_liens_retrait', 'Mes liens de retrait', 'Les liens de retrait envoyés : à qui, montant, statut (ouvert, retiré, annulé…), adresse.',
                ['limite' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]], [], $lecture),
            $d('modifier_lien', 'Modifier un lien', 'Modifie un lien de paiement ou un formulaire : titre, montant (0 = montant libre), description, moyens, test/réel.',
                ['lien' => $lien, 'titre' => ['type' => 'string', 'maxLength' => 80], 'montant' => ['type' => 'integer', 'description' => 'En F CFA ; 0 pour un montant libre.'],
                    'description' => ['type' => 'string', 'maxLength' => 255], 'moyens' => ['type' => 'string', 'enum' => ['momo', 'crypto', 'both']], 'test' => ['type' => 'boolean']],
                ['lien'], ['destructiveHint' => true] + $ecrit), // un lien déjà partagé : montant ou passage en réel
            $d('supprimer_lien', 'Supprimer un lien', 'Supprime définitivement un lien de paiement ou un formulaire (les paiements déjà reçus restent).', ['lien' => $lien], ['lien'], $efface),
            $d('annuler_lien_retrait', 'Annuler un lien de retrait', 'Annule un lien de retrait encore ouvert : la personne ne pourra plus retirer.',
                ['lien' => ['type' => 'string', 'description' => 'L’adresse du lien de retrait ou son code.']], ['lien'], $efface),
            $d('creer_application', 'Créer une application API', 'Crée une application API (pour encaisser depuis un site ou une appli). Rend la clé publique ; la clé secrète se lit seulement sur Tchin, page API, avec le Tchin PIN.',
                ['nom' => ['type' => 'string', 'maxLength' => 80], 'description' => ['type' => 'string', 'maxLength' => 255], 'mobile_money' => ['type' => 'boolean'],
                    'crypto' => ['type' => 'boolean'], 'compte_tchin' => ['type' => 'boolean'], 'frais_paiement' => ['type' => 'string', 'enum' => ['client', 'marchand']]],
                ['nom'], $prepare),
            $d('convertir_cashback', 'Convertir mon cashback', 'Convertit des Tchin du cashback en argent sur un solde pays de l’utilisateur (sans frais, 500 F au moins ; 1 000 Tchin = 10 F).',
                ['pays' => $pays, 'montant' => ['type' => 'integer', 'minimum' => Cashbacks::MINIMUM_FCFA, 'description' => 'Le montant en F CFA à recevoir.']], ['pays', 'montant'], $prepare),
            $d('ouvrir_tchin', 'Ouvrir une page de Tchin', 'Rend l’adresse d’une page de Tchin, pour ce qui se fait sur l’écran de Tchin (recharger son solde, retrait crypto, coffres, Tchin PIN, vérification d’identité…). '
                .'Pages : '.implode(' ; ', array_map(fn ($k, $p) => $k.' ('.$p[1].')', array_keys($pages), $pages)).'.',
                ['page' => ['type' => 'string', 'enum' => array_keys($pages)]], ['page'], $lecture),
        ];

        return $app ? array_values(array_filter($liste, fn ($t) => ! in_array($t['name'], self::HORS_ANNUAIRE, true))) : $liste;
    }

    public static function noms(bool $app = false): array
    {
        return array_column(self::definitions($app), 'name');
    }

    /** Exécute un outil pour ce compte. Lève \DomainException (message lisible). */
    public static function appeler(User $u, string $nom, array $a, string $portee, ?string $client = null): array
    {
        Log::info('mcp.compte.outil', ['user' => $u->id, 'outil' => $nom, 'portee' => $portee, 'client' => $client]);
        \App\Support\CompteActif::exiger($u);
        if ($portee !== McpOAuth::PORTEE && in_array($nom, self::ECRITURE, true)) {
            throw new \DomainException('Votre IA est branchée en lecture seule : elle peut lire votre compte, pas agir. Pour lui permettre d’agir, rebranchez Tchin sans cocher « lecture seule ».');
        }
        if (Relecture::est($u) && in_array($nom, [...self::A_CONFIRMER, 'convertir_cashback', 'creer_application'], true)) {
            throw new \DomainException('Compte de démonstration des annuaires : il ne fait sortir ni ne déplace d’argent, et ne crée pas d’application.');
        }
        if ($nom === 'creer_lien_retrait' && ! empty($a['test'])) {
            return LetouAgent::faire($u, 'creer_lien_retrait', $a, 'mcp-'.Str::random(16));
        }
        if (in_array($nom, self::A_CONFIRMER, true)) {
            return self::preparer($u, $nom, $a, $client);
        }

        return match ($nom) {
            'etat_demande' => self::etat($u, (string) ($a['demande'] ?? '')),
            'reseaux_retrait', 'mes_applications', 'mes_liens_retrait' => self::lire($u, $nom, $a),
            'modifier_lien', 'supprimer_lien', 'annuler_lien_retrait', 'creer_application' => LetouAgent::faire($u, $nom, $a, 'mcp-'.Str::random(16)),
            'convertir_cashback' => self::convertir($u, $a),
            'ouvrir_tchin' => self::page((string) ($a['page'] ?? '')),
            default => throw new \DomainException('Outil inconnu : '.$nom),
        };
    }

    private static function lire(User $u, string $nom, array $a): array
    {
        $d = json_decode(LetouAgent::lire($u, $nom, $a), true) ?: [];
        if (isset($d['erreur'])) {
            throw new \DomainException($d['erreur']);
        }

        return $d;
    }

    private static function convertir(User $u, array $a): array
    {
        $r = Cashbacks::convertir($u, strtoupper((string) ($a['pays'] ?? '')), (int) ($a['montant'] ?? 0));

        return ['converti_xof' => $r['fcfa'], 'tchin_utilises' => $r['tchin'], 'vers' => 'Votre solde '.$r['nom'], 'tchin_restants' => $r['solde'],
            'message' => number_format($r['fcfa'], 0, ',', ' ').' F sont arrivés sur votre solde '.$r['nom'].'.'];
    }

    private static function page(string $page): array
    {
        $p = self::PAGES[$page] ?? throw new \DomainException('Page inconnue.');

        return ['page' => $page, 'adresse' => route($p[0]), 'contenu' => $p[1],
            'note' => 'Donnez cette adresse à l’utilisateur ; Tchin lui demandera de se connecter s’il ne l’est pas.'];
    }

    // ------------------------------------------------------------------ préparer une demande

    private static function preparer(User $u, string $outil, array $a, ?string $client): array
    {
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Le compte doit d’abord être vérifié : vérification d’identité sur tchin.tech, depuis le téléphone ('.route('verification').').');
        }
        if (! TchinPin::defini($u)) {
            throw new \DomainException('Créez d’abord votre Tchin PIN sur tchin.tech, dans Paramètres › Sécurité ('.route('parametres').') : il confirme chaque opération.');
        }
        $limite = 'mcp-demande:'.$u->id;
        if (RateLimiter::tooManyAttempts($limite, self::PAR_HEURE)) {
            throw new \DomainException('Trop de demandes préparées en une heure. Réessayez plus tard.');
        }
        [$x, $titre, $lignes] = self::verifier($u, $outil, $a);
        self::plafonds($u, $outil, $x);
        RateLimiter::hit($limite, 3600);
        $jeton = Str::random(48);
        $id = DB::table('mcp_demandes')->insertGetId([
            'user_id' => $u->id, 'client_id' => $client, 'jeton_hash' => hash('sha256', $jeton), 'outil' => $outil,
            'arguments' => json_encode(['x' => $x, 'titre' => $titre, 'lignes' => $lignes], JSON_UNESCAPED_UNICODE),
            'statut' => 'attente', 'expire_at' => now()->addMinutes(self::MINUTES), 'created_at' => now(), 'updated_at' => now(),
        ]);
        Log::info('mcp.demande.creee', ['demande' => $id, 'user' => $u->id, 'outil' => $outil, 'client' => $client]);

        return [
            'a_confirmer' => true, 'demande' => 'D'.$id, 'adresse' => route('ia.confirmer', $jeton), 'expire_dans_minutes' => self::MINUTES,
            'resume' => $titre, 'details' => array_map(fn ($l) => $l[0].' : '.$l[1], $lignes),
            'message' => 'RIEN N’EST ENCORE FAIT. Donnez cette adresse à l’utilisateur : il vérifie et confirme sur Tchin avec son Tchin PIN. '
                .'Ne lui demandez jamais son Tchin PIN ici. Ensuite, appelez etat_demande avec D'.$id.'.',
        ];
    }

    /** Vérifie et range les arguments, et prépare ce que la page montre. [arguments, titre, lignes]. Lève \DomainException. */
    private static function verifier(User $u, string $outil, array $a): array
    {
        $f = fn ($n) => number_format((float) $n, 0, ',', ' ').' F';
        $pays = function ($c, string $quoi = 'Pays') {
            $c = strtoupper(trim((string) $c));

            return in_array($c, Pays::codes(), true) ? $c : throw new \DomainException($quoi.' : TG (Togo), BJ (Bénin) ou BF (Burkina Faso).');
        };
        $nom = fn ($c) => Pays::actifs()->firstWhere('code', $c)['name'] ?? $c;
        $soldes = collect(LiensRetrait::soldes($u)['pays'] ?? []);
        $assez = function (string $c, int $besoin) use ($soldes, $f, $nom) {
            $s = (int) ($soldes->firstWhere('code', $c)['solde'] ?? 0);
            if ($s < $besoin) {
                throw new \DomainException('Solde '.$nom($c).' insuffisant : '.$f($s).' pour '.$f($besoin).'.');
            }
        };
        $montant = (int) ($a['montant'] ?? 0);

        switch ($outil) {
            case 'envoyer_argent':
                $de = $pays($a['depuis'] ?? '', 'Solde qui paie');
                $vers = $pays($a['vers'] ?? $de, 'Solde du destinataire');
                $dest = EnvoisComptes::trouver((string) ($a['tchin_id'] ?? ''), $u);
                if ($montant < EnvoisComptes::minimum($de, $vers)) {
                    throw new \DomainException('Au moins '.$f(EnvoisComptes::minimum($de, $vers)).'.');
                }
                $assez($de, $montant);
                $frais = (int) EnvoisComptes::frais($montant, 'argent');

                $connu = \App\Models\EnvoiCompte::where('user_id', $u->id)->where('destinataire_id', $dest->id)->exists();

                return [['tchin_id' => $dest->tchinId(), 'montant' => $montant, 'depuis' => $de, 'vers' => $vers], 'Envoyer de l’argent', array_values(array_filter([
                    ['À', $dest->tchinId().($dest->business_name ? ' ('.Str::limit($dest->business_name, 40).')' : '')], ['Montant', $f($montant)], ['Frais', $f($frais)],
                    ['Depuis', 'Votre solde '.$nom($de)], ['Arrive sur', 'Son solde '.$nom($vers)],
                    $connu ? null : ['Attention', 'Vous n’avez jamais envoyé d’argent à ce compte : vérifiez que c’est bien lui.'],
                ]))];

            case 'retirer_mobile_money':
                $de = $pays($a['depuis'] ?? '', 'Solde qui paie');
                $recoit = $pays($a['pays'] ?? $de, 'Pays du numéro');
                if (! RetraitsArgent::memeZone($de, $recoit)) {
                    throw new \DomainException('Ces deux pays n’ont pas la même monnaie.');
                }
                $reseau = (string) ($a['reseau'] ?? '');
                $reseaux = collect(LetouAgent::reseauxRetrait($u, $recoit)['reseaux'] ?? []);
                $r = $reseaux->firstWhere('code', $reseau) ?? throw new \DomainException('Ce réseau ne reçoit pas de retrait au '.$nom($recoit).' en ce moment. Réseaux : '.($reseaux->pluck('code')->implode(', ') ?: 'aucun').'.');
                $tel = preg_replace('/\D/', '', (string) ($a['telephone'] ?? ''));
                if (strlen($tel) < 8 || strlen($tel) > 15) {
                    throw new \DomainException('Le numéro de téléphone n’est pas valable.');
                }
                if ($montant < RetraitsArgent::MINIMUM || $montant > RetraitsArgent::MAXIMUM) {
                    throw new \DomainException('Le montant doit être entre '.$f(RetraitsArgent::MINIMUM).' et '.$f(RetraitsArgent::MAXIMUM).'.');
                }
                $assez($de, $montant);
                $frais = RetraitsArgent::frais($montant, RetraitsArgent::tauxFrais($u, $recoit, $reseau)) + RetraitsArgent::fraisTransfert($de, $recoit, $montant);

                $connu = \App\Models\RetraitArgent::where('user_id', $u->id)->where('telephone', 'like', '%'.substr($tel, -8))->exists();

                return [['depuis' => $de, 'pays' => $recoit, 'reseau' => $reseau, 'telephone' => $tel, 'montant' => $montant], 'Retirer vers Mobile Money', array_values(array_filter([
                    ['Numéro', '+'.$tel], ['Réseau', $r['nom']], ['Montant', $f($montant)], ['Frais (environ)', $f($frais)],
                    ['Reçu sur le numéro', $f(max(0, $montant - $frais))], ['Depuis', 'Votre solde '.$nom($de)],
                    $connu ? null : ['Attention', 'Vous n’avez jamais retiré vers ce numéro : vérifiez qu’il est bien à vous.'],
                ]))];

            case 'deplacer_argent':
                $de = $pays($a['depuis'] ?? '', 'Solde de départ');
                $vers = $pays($a['vers'] ?? '', 'Solde d’arrivée');
                if ($de === $vers) {
                    throw new \DomainException('Choisissez deux soldes différents.');
                }
                if ($montant < Deplacements::minimum()) {
                    throw new \DomainException('Au moins '.$f(Deplacements::minimum()).'.');
                }
                $assez($de, $montant);
                $frais = min(Deplacements::frais($montant), $montant);

                return [['depuis' => $de, 'vers' => $vers, 'montant' => $montant], 'Déplacer de l’argent', [
                    ['De', 'Votre solde '.$nom($de)], ['Vers', 'Votre solde '.$nom($vers)], ['Montant', $f($montant)], ['Frais', $f($frais)], ['Arrive', $f($montant - $frais)],
                ]];

            case 'creer_lien_retrait':
                $moyen = ($a['moyen'] ?? 'momo') === 'crypto' ? 'crypto' : 'momo';
                $email = strtolower(trim((string) ($a['email'] ?? '')));
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \DomainException('L’adresse e-mail n’est pas valable.');
                }
                $titre = trim(Str::limit(strip_tags((string) ($a['titre'] ?? '')), 80, '')) ?: 'Retrait';
                $x = ['moyen' => $moyen, 'montant' => $moyen === 'crypto' ? round((float) ($a['montant'] ?? 0), 6) : (int) ($a['montant'] ?? 0), 'email' => $email,
                    'titre' => $titre, 'message' => trim(Str::limit(strip_tags((string) ($a['message'] ?? '')), 255, '')) ?: null, 'test' => false];
                if ($moyen === 'momo') {
                    $x['pays'] = $pays($a['pays'] ?? ($u->country ?: 'TG'));
                    if ($x['montant'] < RetraitsArgent::MINIMUM || $x['montant'] > RetraitsArgent::MAXIMUM) {
                        throw new \DomainException('Le montant doit être entre '.$f(RetraitsArgent::MINIMUM).' et '.$f(RetraitsArgent::MAXIMUM).'.');
                    }
                    $assez($x['pays'], (int) $x['montant']);
                } else {
                    $x['devise'] = in_array(strtoupper((string) ($a['devise'] ?? '')), ['USDT', 'TRX', 'BNB', 'SOL'], true) ? strtoupper($a['devise']) : throw new \DomainException('Devise : USDT, TRX, BNB ou SOL.');
                    if ($x['montant'] <= 0) {
                        throw new \DomainException('Donnez un montant.');
                    }
                }

                return [$x, 'Envoyer un lien de retrait', [
                    ['À', $email], ['Pour', $titre], ['Montant', $moyen === 'crypto' ? rtrim(rtrim(number_format($x['montant'], 6, ',', ' '), '0'), ',').' '.$x['devise'] : $f($x['montant'])],
                    ['Payé par', $moyen === 'crypto' ? 'Votre solde '.$x['devise'] : 'Votre solde '.$nom($x['pays'])], ['Mode', 'Réel'],
                ]];

            case 'supprimer_application':
                $q = trim((string) ($a['application'] ?? ''));
                $app = ctype_digit($q) ? $u->apiApps()->find((int) $q) : $u->apiApps()->whereRaw('LOWER(name) = ?', [mb_strtolower($q)])->first();
                if (! $app) {
                    throw new \DomainException('Je ne trouve pas cette application dans votre compte.');
                }

                return [['application' => (string) $app->id], 'Supprimer l’application', [['Application', $app->name], ['Attention', 'Ses clés ne marcheront plus']]];
        }

        throw new \DomainException('Action inconnue.');
    }

    // ------------------------------------------------------------------ suivre et confirmer

    /** La demande d'un jeton (seulement celle de ce compte). */
    public static function trouver(User $u, string $jeton): ?object
    {
        if (strlen($jeton) < 40 || strlen($jeton) > 64) {
            return null;
        }
        $d = DB::table('mcp_demandes')->where('jeton_hash', hash('sha256', $jeton))->where('user_id', $u->id)->first();
        if ($d) {
            $d->a = json_decode($d->arguments, true) ?: [];
            if ($d->statut === 'attente' && now()->greaterThan($d->expire_at)) {
                $d->statut = 'expiree';
            }
        }

        return $d;
    }

    private static function etat(User $u, string $ref): array
    {
        $id = (int) ltrim(strtoupper(trim($ref)), 'D');
        $d = $id ? DB::table('mcp_demandes')->where('id', $id)->where('user_id', $u->id)->first() : null;
        if (! $d) {
            throw new \DomainException('Aucune demande de votre compte avec cette référence.');
        }
        $statut = $d->statut === 'attente' && now()->greaterThan($d->expire_at) ? 'expiree' : $d->statut;
        $r = json_decode((string) $d->resultat, true) ?: [];

        return array_filter([
            'demande' => 'D'.$d->id, 'action' => (json_decode($d->arguments, true) ?: [])['titre'] ?? $d->outil,
            'statut' => ['attente' => 'a_confirmer', 'en_cours' => 'en_cours', 'fait' => 'fait', 'refuse' => 'refusee', 'echec' => 'echec', 'expiree' => 'expiree'][$statut] ?? $statut,
            'message' => $d->message, 'resultat' => $r ? LetouAgent::resume($r) : null,
            'note' => match ($statut) {
                'attente' => 'L’utilisateur n’a pas encore confirmé sur Tchin.',
                'expiree' => 'La demande a expiré sans être confirmée : rien n’a été fait. Préparez-en une autre si l’utilisateur le veut.',
                'refuse' => 'L’utilisateur a refusé : rien n’a été fait.',
                default => null,
            },
        ], fn ($v) => $v !== null && $v !== []);
    }

    /** L'utilisateur confirme sur Tchin avec son Tchin PIN. Lève TchinPinRefuse (il réessaie) ou \DomainException (c'est fini). */
    public static function confirmer(User $u, object $d, string $pin): array
    {
        // Suspendu entre la préparation et la confirmation : rien ne part.
        \App\Support\CompteActif::exiger($u);
        // Une seule fois, même avec deux clics : la ligne passe « en_cours » d'un coup.
        $pris = DB::table('mcp_demandes')->where('id', $d->id)->where('statut', 'attente')->where('expire_at', '>', now())
            ->update(['statut' => 'en_cours', 'updated_at' => now()]);
        if (! $pris) {
            throw new \DomainException('Cette demande a déjà été traitée ou a expiré.');
        }
        $fin = fn (string $statut, ?string $message = null, ?array $r = null) => DB::table('mcp_demandes')->where('id', $d->id)->update([
            'statut' => $statut, 'message' => $message ? Str::limit($message, 250) : null, 'resultat' => $r ? json_encode($r, JSON_UNESCAPED_UNICODE) : null,
            'fait_at' => $statut === 'fait' ? now() : null, 'updated_at' => now(),
        ]);
        try {
            self::plafonds($u, $d->outil, (array) ($d->a['x'] ?? []));
            // L'envoi vérifie lui-même le Tchin PIN (EnvoisComptes), comme avec Letou ; les autres ici.
            if ($d->outil !== 'envoyer_argent') {
                TchinPin::verifier($u, $pin);
            }
            $r = LetouAgent::faire($u, $d->outil, (array) ($d->a['x'] ?? []), 'mcp-demande-'.$d->id.'-'.substr(hash('sha256', (string) $d->created_at), 0, 12), $pin);
        } catch (TchinPinRefuse $e) {
            DB::table('mcp_demandes')->where('id', $d->id)->update(['statut' => 'attente', 'updated_at' => now()]);
            throw $e;
        } catch (\DomainException $e) {
            $fin('echec', $e->getMessage());
            Log::info('mcp.demande.echec', ['demande' => $d->id, 'user' => $u->id, 'message' => $e->getMessage()]);
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            $fin('echec', 'Erreur de Tchin.');
            throw new \DomainException('L’opération n’a pas pu se faire. Vérifiez votre solde dans Transactions, puis réessayez ou contactez le support.');
        }
        $fin('fait', LetouAgent::resume($r)['message'] ?? 'C’est fait.', $r);
        \App\Http\Controllers\McpController::invalider($u->id);
        Log::info('mcp.demande.faite', ['demande' => $d->id, 'user' => $u->id, 'outil' => $d->outil]);

        return $r;
    }

    public static function refuser(User $u, object $d): void
    {
        DB::table('mcp_demandes')->where('id', $d->id)->where('user_id', $u->id)->where('statut', 'attente')
            ->update(['statut' => 'refuse', 'updated_at' => now()]);
        Log::info('mcp.demande.refusee', ['demande' => $d->id, 'user' => $u->id]);
    }
}
