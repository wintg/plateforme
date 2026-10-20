<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\ReponseFormulaire;
use App\Models\Transaction;
use App\Models\User;
use App\Support\FormulairePaiement;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les outils du serveur MCP MARCHAND (20 oct. 2026) : https://tchin.tech/mcp/marchand, après connexion OAuth
 * (McpOAuth). Le marchand gère son compte depuis la conversation : créer des liens et des formulaires, les
 * lister, les activer ou désactiver, voir ses soldes et ses ventes.
 *
 * Volontairement ABSENT : retirer, transférer, envoyer de l'argent, changer les réglages de sécurité. Ces
 * actions restent sur tchin.tech, avec le Tchin PIN.
 */
class OutilsMarchand
{
    public static function definitions(): array
    {
        $lecture = ['readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false];
        $ecriture = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false];
        $moyens = ['type' => 'string', 'enum' => ['momo', 'crypto', 'both'], 'description' => 'momo (Mobile Money), crypto, ou both (les deux). Par défaut : both.'];

        return [
            [
                'name' => 'mon_compte', 'title' => 'Mon compte Tchin',
                'description' => 'Le compte Tchin du marchand connecté : nom, Tchin ID, vérification d’identité, soldes par pays (F CFA) et en crypto.',
                'inputSchema' => ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false],
                'annotations' => ['title' => 'Mon compte Tchin'] + $lecture,
            ],
            [
                'name' => 'creer_lien_paiement', 'title' => 'Créer un lien de paiement',
                'description' => 'Crée un lien de paiement Tchin au nom du marchand connecté et rend son adresse (https://tchin.tech/pay/…), à partager avec ses clients. '
                    .'Montant fixe en F CFA, ou montant libre (le client choisit) si montant est omis. Les frais sont payés par le client. N’encaisse rien par lui-même.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'titre' => ['type' => 'string', 'maxLength' => 80, 'description' => 'Ce que le client paie (ex. « Robe wax taille M »).'],
                    'montant' => ['type' => 'integer', 'minimum' => 100, 'maximum' => 100000000, 'description' => 'Montant fixe en F CFA (XOF). Omettre pour un montant libre.'],
                    'description' => ['type' => 'string', 'maxLength' => 255, 'description' => 'Facultatif : détails affichés sur la page.'],
                    'moyens' => $moyens,
                    'test' => ['type' => 'boolean', 'description' => 'true = lien de test (aucun argent réel). Par défaut : false.'],
                    'url_retour' => ['type' => 'string', 'maxLength' => 500, 'description' => 'Facultatif : adresse https où le client revient après avoir payé (ex. le site du marchand).'],
                ], 'required' => ['titre'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Créer un lien de paiement'] + $ecriture,
            ],
            [
                'name' => 'creer_formulaire', 'title' => 'Créer un formulaire de paiement',
                'description' => 'Crée un formulaire de paiement : le client répond aux questions puis paie un prix fixe (inscription, commande sur mesure, réservation…). Rend son adresse. '
                    .'Types de questions : court, long, email, telephone, nombre, date, heure, choix, cases, liste, ouinon, etoiles, echelle, satisfaction, nps, fichier, texte (bloc d’information).',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'titre' => ['type' => 'string', 'maxLength' => 80],
                    'montant' => ['type' => 'integer', 'minimum' => 100, 'maximum' => 100000000, 'description' => 'Prix fixe en F CFA (XOF).'],
                    'description' => ['type' => 'string', 'maxLength' => 255],
                    'moyens' => $moyens,
                    'test' => ['type' => 'boolean'],
                    'questions' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 60, 'items' => ['type' => 'object', 'properties' => [
                        'type' => ['type' => 'string'], 'label' => ['type' => 'string', 'maxLength' => 200], 'aide' => ['type' => 'string', 'maxLength' => 300],
                        'requis' => ['type' => 'boolean'], 'options' => ['type' => 'array', 'items' => ['type' => 'string']],
                    ], 'required' => ['type', 'label']]],
                ], 'required' => ['titre', 'montant', 'questions'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Créer un formulaire de paiement'] + $ecriture,
            ],
            [
                'name' => 'mes_liens', 'title' => 'Mes liens de paiement',
                'description' => 'Les liens de paiement et formulaires du marchand, les plus récents d’abord : titre, adresse, montant, ventes, actif ou non.',
                'inputSchema' => ['type' => 'object', 'properties' => ['limite' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]], 'additionalProperties' => false],
                'annotations' => ['title' => 'Mes liens de paiement'] + $lecture,
            ],
            [
                'name' => 'activer_lien', 'title' => 'Activer ou désactiver un lien',
                'description' => 'Active ou désactive un lien de paiement du marchand (un lien désactivé ne peut plus être payé).',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'lien' => ['type' => 'string', 'description' => 'L’adresse ou le code du lien.'], 'actif' => ['type' => 'boolean'],
                ], 'required' => ['lien', 'actif'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Activer ou désactiver un lien', 'readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false],
            ],
            [
                'name' => 'rapport_ventes', 'title' => 'Rapport des ventes',
                'description' => 'Le résumé des ventes du marchand sur une période : total encaissé, net reçu, nombre de paiements réussis et échoués, répartition par moyen, par pays et par lien. Dates au format AAAA-MM-JJ (par défaut : les 30 derniers jours).',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'du' => ['type' => 'string', 'description' => 'Premier jour (AAAA-MM-JJ).'], 'au' => ['type' => 'string', 'description' => 'Dernier jour inclus (AAAA-MM-JJ).'],
                ], 'additionalProperties' => false],
                'annotations' => ['title' => 'Rapport des ventes'] + $lecture,
            ],
            [
                'name' => 'detail_paiement', 'title' => 'Détail d’un paiement',
                'description' => 'Le parcours complet d’un paiement reçu par le marchand : montant, frais, net, moyen, pays, statut, dates, lien concerné. Avec la référence du paiement ou le code du lien.',
                'inputSchema' => ['type' => 'object', 'properties' => ['reference' => ['type' => 'string', 'description' => 'La référence (token) du paiement, ou le code d’un lien.']], 'required' => ['reference'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Détail d’un paiement'] + $lecture,
            ],
            [
                'name' => 'mes_abonnements', 'title' => 'Mes abonnements',
                'description' => 'Les abonnements des clients du marchand : formule, montant, rythme, statut, prochaine échéance, nombre d’échéances payées.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'statut' => ['type' => 'string', 'enum' => ['active', 'pending', 'cancelled']], 'limite' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
                ], 'additionalProperties' => false],
                'annotations' => ['title' => 'Mes abonnements'] + $lecture,
            ],
            [
                'name' => 'mes_retraits', 'title' => 'Mes retraits',
                'description' => 'L’historique des retraits et versements du marchand (lecture seule : l’IA ne peut pas en faire).',
                'inputSchema' => ['type' => 'object', 'properties' => ['limite' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]], 'additionalProperties' => false],
                'annotations' => ['title' => 'Mes retraits'] + $lecture,
            ],
            [
                'name' => 'mes_ventes', 'title' => 'Mes ventes',
                'description' => 'Les derniers paiements reçus par le marchand : date, montant, net, moyen, statut, lien. Sans données privées des clients.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'limite' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
                    'statut' => ['type' => 'string', 'enum' => ['completed', 'pending', 'failed']],
                ], 'additionalProperties' => false],
                'annotations' => ['title' => 'Mes ventes'] + $lecture,
            ],
        ];
    }

    /**
     * Les outils des plateformes du groupe (letou, Kiakou) : ceux du MCP, plus modifier et supprimer (l'agent
     * Letou de Tchin exécuterait sans confirmation un outil d'écriture qu'il ne connaît pas) et ceux qui
     * touchent aux données des clients du marchand (réponses aux formulaires), que l'on ne donne pas à une IA tierce.
     */
    public static function definitionsPartenaire(): array
    {
        $lecture = ['readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false];
        $moyens = ['type' => 'string', 'enum' => ['momo', 'crypto', 'both'], 'description' => 'momo (Mobile Money), crypto, ou both (les deux).'];

        return array_merge(self::definitions(), [
            [
                'name' => 'modifier_lien', 'title' => 'Modifier un lien',
                'description' => 'Modifie un lien de paiement ou un formulaire du marchand : titre, description, montant (null = montant libre, pas pour un formulaire), moyens, adresse de retour. Seuls les champs donnés changent.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'lien' => ['type' => 'string', 'description' => 'L’adresse ou le code du lien.'],
                    'titre' => ['type' => 'string', 'maxLength' => 80],
                    'description' => ['type' => ['string', 'null'], 'maxLength' => 255],
                    'montant' => ['type' => ['integer', 'null'], 'minimum' => 100, 'maximum' => 100000000, 'description' => 'F CFA ; null = montant libre.'],
                    'moyens' => $moyens,
                    'url_retour' => ['type' => ['string', 'null'], 'maxLength' => 500, 'description' => 'Adresse https où le client revient après avoir payé ; null pour l’enlever.'],
                ], 'required' => ['lien'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Modifier un lien', 'readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false],
            ],
            [
                'name' => 'supprimer_lien', 'title' => 'Supprimer un lien',
                'description' => 'Supprime un lien de paiement ou un formulaire du marchand. Un lien qui a déjà reçu des paiements n’est pas supprimé (l’historique doit rester) : il est désactivé à la place.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'lien' => ['type' => 'string', 'description' => 'L’adresse ou le code du lien.'],
                ], 'required' => ['lien'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Supprimer un lien', 'readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => true, 'openWorldHint' => false],
            ],
            [
                'name' => 'detail_lien', 'title' => 'Détail d’un lien',
                'description' => 'Un lien ou formulaire du marchand : réglages, questions du formulaire, ventes et total encaissé.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'lien' => ['type' => 'string', 'description' => 'L’adresse ou le code du lien.'],
                ], 'required' => ['lien'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Détail d’un lien'] + $lecture,
            ],
            [
                'name' => 'reponses_formulaire', 'title' => 'Réponses à un formulaire',
                'description' => 'Les réponses des clients à un formulaire de paiement du marchand, les plus récentes d’abord, avec l’état du paiement (paye, en_attente, echoue, sans_paiement).',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'lien' => ['type' => 'string', 'description' => 'L’adresse ou le code du formulaire.'],
                    'limite' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 200],
                ], 'required' => ['lien'], 'additionalProperties' => false],
                'annotations' => ['title' => 'Réponses à un formulaire'] + $lecture,
            ],
        ]);
    }

    /** Les outils qui changent quelque chose (refusés à un accès « lecture seule »). */
    public const ECRITURE = ['creer_lien_paiement', 'creer_formulaire', 'activer_lien', 'modifier_lien', 'supprimer_lien'];

    /** Réservés aux plateformes du groupe (portée « partenaire »). */
    public const PARTENAIRE = ['modifier_lien', 'supprimer_lien', 'detail_lien', 'reponses_formulaire'];

    public static function noms(): array
    {
        return array_column(self::definitions(), 'name');
    }

    /** Exécute un outil pour ce marchand. Lève \DomainException (message lisible). */

    public static function appeler(User $u, string $nom, array $a, string $portee = 'marchand'): array
    {
        Log::info('mcp.marchand.outil', ['user' => $u->id, 'outil' => $nom, 'portee' => $portee]);
        if (! in_array($portee, ['marchand', 'partenaire'], true) && in_array($nom, self::ECRITURE, true)) {
            throw new \DomainException('Votre IA est branchée en lecture seule : elle peut lire votre compte, pas le modifier. Pour lui permettre d’agir, rebranchez Tchin sans cocher « lecture seule ».');
        }

        if ($portee !== 'partenaire' && in_array($nom, self::PARTENAIRE, true)) {
            throw new \DomainException('Outil inconnu : '.$nom);
        }

        return match ($nom) {
            'mon_compte'          => self::compte($u),
            'creer_lien_paiement' => self::creerLien($u, $a),
            'creer_formulaire'    => self::creerFormulaire($u, $a),
            'mes_liens'           => self::liens($u, (int) ($a['limite'] ?? 20)),
            'activer_lien'        => self::activer($u, (string) ($a['lien'] ?? ''), (bool) ($a['actif'] ?? true)),
            'mes_ventes'          => self::ventes($u, (int) ($a['limite'] ?? 20), $a['statut'] ?? null),
            'rapport_ventes'      => self::rapport($u, $a['du'] ?? null, $a['au'] ?? null),
            'detail_paiement'     => self::detail($u, (string) ($a['reference'] ?? '')),
            'mes_abonnements'     => self::abonnements($u, $a['statut'] ?? null, (int) ($a['limite'] ?? 20)),
            'mes_retraits'        => self::retraits($u, (int) ($a['limite'] ?? 20)),
            'modifier_lien'       => self::modifier($u, $a),
            'supprimer_lien'      => self::supprimer($u, (string) ($a['lien'] ?? '')),
            'detail_lien'         => self::detailLien($u, (string) ($a['lien'] ?? '')),
            'reponses_formulaire' => self::reponses($u, (string) ($a['lien'] ?? ''), (int) ($a['limite'] ?? 50)),
            default               => throw new \DomainException('Outil inconnu : '.$nom),
        };
    }

    private static function compte(User $u): array
    {
        $s = LiensRetrait::soldes($u);

        return [
            'nom' => $u->business_name ?: $u->name, 'tchin_id' => $u->tchinId(),
            'identite_verifiee' => ($u->kyc_status ?? 'none') === 'approved',
            'soldes' => collect($s['pays'] ?? [])->map(fn ($p) => ['pays' => $p['nom'], 'code' => $p['code'], 'solde_xof' => (int) $p['solde']])->values()->all(),
            'cryptos' => collect($s['cryptos'] ?? [])->map(fn ($c) => ['devise' => $c['code'], 'solde' => (float) $c['solde']])->values()->all(),
        ];
    }

    private static function verifie(User $u): void
    {
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Le compte n’est pas encore vérifié : faites la vérification d’identité sur tchin.tech (depuis votre téléphone) avant de créer des liens.');
        }
    }

    private static function texte(?string $t, int $max): ?string
    {
        $t = trim(Str::limit(strip_tags((string) $t), $max, ''));

        return $t === '' ? null : $t;
    }

    private static function creerLien(User $u, array $a): array
    {
        self::verifie($u);
        $titre = self::texte($a['titre'] ?? null, 80) ?? throw new \DomainException('Donnez un titre au lien.');
        $montant = isset($a['montant']) ? (int) $a['montant'] : null;
        if ($montant !== null && ($montant < 100 || $montant > 100_000_000)) {
            throw new \DomainException('Le montant doit être entre 100 F et 100 000 000 F.');
        }
        $l = $u->paymentLinks()->create([
            'token' => self::nouveauJeton(), 'title' => $titre, 'description' => self::texte($a['description'] ?? null, 255),
            'is_fixed' => $montant !== null, 'amount' => $montant, 'fees_on_customer' => true,
            'payment_methods' => in_array($a['moyens'] ?? 'both', ['momo', 'crypto', 'both'], true) ? ($a['moyens'] ?? 'both') : 'both',
            'env' => ! empty($a['test']) ? 'sandbox' : 'live', 'active' => true, 'referer' => 'ia',
            'return_url' => self::urlRetour($a['url_retour'] ?? null),
        ]);

        return self::fiche($l) + ['message' => 'Lien créé. Partagez cette adresse avec vos clients.'];
    }

    private static function creerFormulaire(User $u, array $a): array
    {
        self::verifie($u);
        $titre = self::texte($a['titre'] ?? null, 80) ?? throw new \DomainException('Donnez un titre au formulaire.');
        $montant = (int) ($a['montant'] ?? 0);
        if ($montant < 100 || $montant > 100_000_000) {
            throw new \DomainException('Le prix doit être entre 100 F et 100 000 000 F.');
        }
        $questions = FormulairePaiement::nettoyer(array_map(fn ($q) => is_array($q) ? [
            'type' => (string) ($q['type'] ?? ''), 'label' => (string) ($q['label'] ?? ''), 'aide' => (string) ($q['aide'] ?? ''),
            'requis' => ! empty($q['requis']), 'options' => array_map(fn ($o) => ['label' => (string) $o], array_slice((array) ($q['options'] ?? []), 0, 50)),
        ] : [], array_slice((array) ($a['questions'] ?? []), 0, 60)));
        if (! collect($questions)->where('type', '!=', 'texte')->count()) {
            throw new \DomainException('Ajoutez au moins une question valable.');
        }
        $l = $u->paymentLinks()->create([
            'token' => self::nouveauJeton(), 'title' => $titre, 'description' => self::texte($a['description'] ?? null, 255),
            'is_fixed' => true, 'amount' => $montant, 'fees_on_customer' => true, 'kind' => 'formulaire', 'formulaire' => $questions,
            'payment_methods' => in_array($a['moyens'] ?? 'both', ['momo', 'crypto', 'both'], true) ? ($a['moyens'] ?? 'both') : 'both',
            'env' => ! empty($a['test']) ? 'sandbox' : 'live', 'active' => true, 'referer' => 'ia',
        ]);

        return self::fiche($l) + ['questions' => count($questions), 'message' => 'Formulaire créé. Partagez cette adresse ; les réponses sont dans Tchin › Liens.'];
    }

    private static function liens(User $u, int $limite): array
    {
        $liens = $u->paymentLinks()->whereNull('api_app_id')->where(fn ($q) => $q->whereNull('kind')->orWhereIn('kind', ['encaissement', 'formulaire']))
            ->withCount(['transactions as ventes' => fn ($q) => $q->where('status', 'completed')->where('env', 'live')])
            ->withSum(['transactions as encaisse' => fn ($q) => $q->where('status', 'completed')->where('env', 'live')], 'amount')
            ->latest()->take(max(1, min(50, $limite)))->get();

        return ['liens' => $liens->map(fn ($l) => self::fiche($l) + ['ventes' => (int) $l->ventes, 'encaisse_xof' => (int) $l->encaisse])->all()];
    }

    private static function activer(User $u, string $saisie, bool $actif): array
    {
        $t = PaiementsConversation::tokenDe($saisie);
        $l = $t ? $u->paymentLinks()->where('token', $t)->whereNull('api_app_id')->first() : null;
        if (! $l) {
            throw new \DomainException('Ce lien n’existe pas dans votre compte.');
        }
        $l->update(['active' => $actif]);

        return self::fiche($l) + ['message' => $actif ? 'Lien activé.' : 'Lien désactivé : il ne peut plus être payé.'];
    }

    private static function ventes(User $u, int $limite, ?string $statut): array
    {
        $q = Transaction::where('user_id', $u->id)->where('type', 'payment')->where('env', 'live')
            ->when(in_array($statut, ['completed', 'pending', 'failed'], true), fn ($q) => $q->where('status', $statut))
            ->with('paymentLink:id,token,title')->latest('id')->take(max(1, min(50, $limite)))->get();

        return ['ventes' => $q->map(fn ($t) => [
            'date' => $t->created_at?->toIso8601String(), 'montant_xof' => (int) $t->amount, 'net_xof' => (int) $t->net,
            'moyen' => $t->method_name ?: $t->method, 'pays' => $t->country, 'statut' => $t->status,
            'lien' => $t->paymentLink?->title, 'lien_code' => $t->paymentLink?->token,
        ])->all()];
    }

    private static function rapport(User $u, ?string $du, ?string $au): array
    {
        try {
            $debut = $du ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $du)->startOfDay() : now()->subDays(30)->startOfDay();
            $fin = $au ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $au)->endOfDay() : now();
        } catch (\Throwable $e) {
            throw new \DomainException('Dates au format AAAA-MM-JJ, par exemple 2026-10-01.');
        }
        if ($debut->greaterThan($fin) || $debut->diffInDays($fin) > 366) {
            throw new \DomainException('La période doit aller dans l’ordre et faire au plus un an.');
        }
        $base = Transaction::where('user_id', $u->id)->where('type', 'payment')->where('env', 'live')->whereBetween('created_at', [$debut, $fin]);
        $ok = (clone $base)->where('status', 'completed');
        $parMoyen = (clone $ok)->selectRaw('coalesce(method_name, method) m, count(*) n, sum(amount) total')->groupBy('m')->orderByDesc('total')->get()
            ->map(fn ($r) => ['moyen' => $r->m, 'paiements' => (int) $r->n, 'total_xof' => (int) $r->total])->all();
        $parPays = (clone $ok)->selectRaw('country c, count(*) n, sum(amount) total')->groupBy('c')->orderByDesc('total')->get()
            ->map(fn ($r) => ['pays' => $r->c, 'paiements' => (int) $r->n, 'total_xof' => (int) $r->total])->all();
        $parLien = (clone $ok)->whereNotNull('payment_link_id')->selectRaw('payment_link_id l, count(*) n, sum(amount) total')->groupBy('l')->orderByDesc('total')->take(10)->get();
        $titres = PaymentLink::whereIn('id', $parLien->pluck('l'))->pluck('title', 'id');

        return [
            'du' => $debut->toDateString(), 'au' => $fin->toDateString(),
            'encaisse_xof' => (int) (clone $ok)->sum('amount'), 'net_xof' => (int) (clone $ok)->sum('net'), 'frais_xof' => (int) (clone $ok)->sum('fee'),
            'paiements_reussis' => (clone $ok)->count(), 'paiements_echoues' => (clone $base)->where('status', 'failed')->count(),
            'en_attente' => (clone $base)->where('status', 'pending')->count(),
            'par_moyen' => $parMoyen, 'par_pays' => $parPays,
            'meilleurs_liens' => $parLien->map(fn ($r) => ['lien' => $titres[$r->l] ?? null, 'paiements' => (int) $r->n, 'total_xof' => (int) $r->total])->all(),
        ];
    }

    private static function detail(User $u, string $ref): array
    {
        $ref = trim($ref);
        if ($ref === '' || strlen($ref) > 120) {
            throw new \DomainException('Donnez la référence du paiement.');
        }
        $t = Transaction::where('user_id', $u->id)->where('type', 'payment')->where('provider_token', $ref)->first();
        if (! $t && ($code = PaiementsConversation::tokenDe($ref))) {
            $l = $u->paymentLinks()->where('token', $code)->first();
            $t = $l ? Transaction::where('payment_link_id', $l->id)->where('user_id', $u->id)->latest('id')->first() : null;
        }
        if (! $t) {
            throw new \DomainException('Aucun paiement de votre compte avec cette référence.');
        }
        $l = $t->payment_link_id ? PaymentLink::find($t->payment_link_id) : null;

        return [
            'reference' => $t->provider_token, 'statut' => $t->status, 'mode' => $t->env,
            'montant_xof' => (int) $t->amount, 'frais_xof' => (int) $t->fee, 'net_xof' => (int) $t->net,
            'moyen' => $t->method_name ?: $t->method, 'pays' => $t->country,
            'cree_le' => $t->created_at?->toIso8601String(), 'mis_a_jour_le' => $t->updated_at?->toIso8601String(),
            'lien' => $l ? ['titre' => $l->title, 'code' => $l->token, 'url' => $l->url()] : null,
            // Le numéro du client, masqué (assez pour le reconnaître, pas pour le réutiliser).
            'client_numero' => $t->customer_phone ? substr(preg_replace('/\D/', '', $t->customer_phone), 0, 3).'•••'.substr(preg_replace('/\D/', '', $t->customer_phone), -2) : null,
        ];
    }

    private static function abonnements(User $u, ?string $statut, int $limite): array
    {
        $q = \App\Models\Subscription::where('user_id', $u->id)
            ->when(in_array($statut, ['active', 'pending', 'cancelled'], true), fn ($q) => $q->where('status', $statut))
            ->latest('id')->take(max(1, min(50, $limite)))->get();

        return ['abonnements' => $q->map(fn ($s) => [
            'reference' => $s->reference, 'formule' => $s->plan_name, 'montant_xof' => (int) $s->amount, 'rythme' => $s->interval,
            'statut' => $s->status, 'echeances_payees' => (int) $s->charges_count,
            'prochaine_echeance' => $s->next_charge_at ? \Illuminate\Support\Carbon::parse($s->next_charge_at)->toDateString() : null,
            'client' => $s->customer_name ?: null,
        ])->all()];
    }

    private static function retraits(User $u, int $limite): array
    {
        $q = Transaction::where('user_id', $u->id)->where('type', 'payout')->latest('id')->take(max(1, min(50, $limite)))->get();

        return ['retraits' => $q->map(fn ($t) => [
            'date' => $t->created_at?->toIso8601String(), 'montant_xof' => (int) $t->amount, 'frais_xof' => (int) $t->fee,
            'moyen' => $t->method_name ?: $t->method, 'pays' => $t->country, 'statut' => $t->status,
        ])->all()];
    }

    /** Un lien du marchand (hors liens d'applications API), par adresse ou code. */
    private static function lienDe(User $u, string $saisie): PaymentLink
    {
        $t = PaiementsConversation::tokenDe($saisie);
        $l = $t ? $u->paymentLinks()->where('token', $t)->whereNull('api_app_id')->first() : null;

        return $l ?? throw new \DomainException('Ce lien n’existe pas dans votre compte.');
    }

    /** Adresse https seulement : jamais javascript:, data:… ni http en clair. */
    private static function urlRetour(?string $u): ?string
    {
        $u = trim((string) $u);
        if ($u === '') {
            return null;
        }
        if (strlen($u) > 500 || parse_url($u, PHP_URL_SCHEME) !== 'https' || ! parse_url($u, PHP_URL_HOST)) {
            throw new \DomainException('L’adresse de retour doit commencer par https://.');
        }

        return $u;
    }

    private static function modifier(User $u, array $a): array
    {
        $l = self::lienDe($u, (string) ($a['lien'] ?? ''));
        if (array_key_exists('titre', $a)) {
            $l->title = self::texte($a['titre'], 80) ?? throw new \DomainException('Le titre ne peut pas être vide.');
        }
        if (array_key_exists('description', $a)) {
            $l->description = self::texte($a['description'], 255);
        }
        if (array_key_exists('montant', $a)) {
            $montant = $a['montant'] === null ? null : (int) $a['montant'];
            if ($montant === null && $l->kind === 'formulaire') {
                throw new \DomainException('Un formulaire garde un prix fixe.');
            }
            if ($montant !== null && ($montant < 100 || $montant > 100_000_000)) {
                throw new \DomainException('Le montant doit être entre 100 F et 100 000 000 F.');
            }
            $l->is_fixed = $montant !== null;
            $l->amount = $montant;
        }
        if (array_key_exists('moyens', $a)) {
            $l->payment_methods = in_array($a['moyens'], ['momo', 'crypto', 'both'], true) ? $a['moyens'] : throw new \DomainException('Moyens : momo, crypto ou both.');
        }
        if (array_key_exists('url_retour', $a)) {
            $l->return_url = self::urlRetour($a['url_retour']);
        }
        $l->save();

        return self::fiche($l) + ['message' => 'Lien modifié.'];
    }

    private static function supprimer(User $u, string $saisie): array
    {
        $l = self::lienDe($u, $saisie);
        // Les paiements reçus doivent rester rattachés à leur lien (relevés, litiges) : on désactive.
        if ($l->transactions()->exists() || ReponseFormulaire::where('payment_link_id', $l->id)->exists()) {
            $l->update(['active' => false]);

            return self::fiche($l) + ['supprime' => false, 'message' => 'Ce lien a déjà servi : il est désactivé (plus aucun paiement possible) et garde son historique.'];
        }
        if ($l->logo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($l->logo);
        }
        $fiche = self::fiche($l);
        $l->delete();

        return ['code' => $fiche['code'], 'titre' => $fiche['titre'], 'supprime' => true, 'message' => 'Lien supprimé.'];
    }

    private static function detailLien(User $u, string $saisie): array
    {
        $l = self::lienDe($u, $saisie);
        $ok = $l->transactions()->where('status', 'completed')->where('env', 'live');

        return self::fiche($l) + [
            'description' => $l->description, 'url_retour' => $l->return_url,
            'cree_le' => $l->created_at?->toIso8601String(),
            'ventes' => (clone $ok)->count(), 'encaisse_xof' => (int) (clone $ok)->sum('amount'),
            'questions' => $l->kind === 'formulaire' ? collect((array) $l->formulaire)->map(fn ($q) => [
                'type' => $q['type'] ?? null, 'label' => $q['label'] ?? null, 'requis' => (bool) ($q['requis'] ?? false),
                'options' => array_values(array_filter(array_map(fn ($o) => is_array($o) ? ($o['label'] ?? null) : $o, (array) ($q['options'] ?? [])))),
            ])->values()->all() : null,
        ];
    }

    private static function reponses(User $u, string $saisie, int $limite): array
    {
        $l = self::lienDe($u, $saisie);
        if ($l->kind !== 'formulaire') {
            throw new \DomainException('Ce lien n’est pas un formulaire.');
        }
        $r = ReponseFormulaire::where('payment_link_id', $l->id)->latest('id')->take(max(1, min(200, $limite)))->get();

        return ['formulaire' => $l->title, 'code' => $l->token, 'reponses' => $r->map(fn ($x) => [
            'date' => $x->created_at?->toIso8601String(), 'paiement' => $x->statut(), 'reponses' => $x->reponses,
        ])->all()];
    }

    private static function fiche(PaymentLink $l): array
    {
        return [
            'titre' => $l->title, 'url' => $l->url(), 'code' => $l->token,
            'type' => $l->kind === 'formulaire' ? 'formulaire' : 'lien',
            'montant_xof' => $l->is_fixed ? (int) $l->amount : null, 'montant_libre' => ! $l->is_fixed,
            'moyens' => $l->payment_methods, 'test' => $l->isSandbox(), 'actif' => (bool) $l->active,
        ];
    }

    private static function nouveauJeton(): string
    {
        do {
            $t = Str::lower(Str::random(10));
        } while (PaymentLink::where('token', $t)->exists());

        return $t;
    }
}
