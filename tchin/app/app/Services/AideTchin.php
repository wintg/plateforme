<?php

namespace App\Services;

use App\Models\LetouRessource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * La recherche dans la documentation de Tchin pour les IA (1er nov. 2026), outil aide_tchin du serveur MCP : une
 * recherche documentaire (RAG) sur les ressources OFFICIELLES de Letou (origine « admin » : documentation, repères UEMOA,
 * fiscalité…), jamais sur ce que Letou a appris des discussions. Recherche plein texte MySQL, puis les sections (« ## »)
 * les plus proches de la question, avec leur source. Pas de modèle ici : ChatGPT ou Claude rédigent la réponse.
 */
class AideTchin
{
    /** La page de doc de chaque ressource « Documentation développeur Tchin - … ». */
    private const SOURCES = [
        'Démarrer' => 'demarrer', 'Authentification' => 'authentification', 'Paiements' => 'paiements', 'Moyens de paiement' => 'moyens',
        'Recevoir' => 'recevoir', 'Versements directs' => 'versements-directs', 'Abonnements' => 'abonnements', 'Webhooks' => 'webhooks',
        'API KYC' => 'kyc', 'Kits' => 'kits', 'Paiement en caisse' => 'caisse', 'Référence' => 'reference', 'Passer en production' => 'production', 'WooCommerce' => 'woocommerce', 'Lovable' => 'lovable', 'Replit' => 'replit', 'Présentation' => '',
        'Questions fréquentes' => 'faq', 'Tchin et l’IA' => 'ia', 'Outils IA' => 'outils-ia',
    ];

    private const VIDES = ['pour', 'avec', 'dans', 'comment', 'quel', 'quelle', 'quels', 'quelles', 'est', 'sont', 'une', 'des', 'les', 'sur', 'que', 'qui',
        'quoi', 'mon', 'mes', 'ton', 'tes', 'votre', 'vos', 'faire', 'peux', 'peut', 'combien', 'tchin', 'what', 'how', 'the', 'and', 'does', 'with'];

    public static function chercher(string $question): array
    {
        $q = trim(preg_replace('/[^\p{L}\p{N} ]+/u', ' ', Str::limit($question, 300, '')));
        if (mb_strlen($q) < 3) {
            throw new \DomainException('Posez une question sur Tchin (par exemple « quels sont les frais Mobile Money au Bénin ? »).');
        }

        return Cache::remember('aide-tchin:'.sha1(Str::lower(Str::ascii($q))), 3600, function () use ($q) {
            $mots = array_values(array_unique(array_filter(preg_split('/\s+/', Str::lower(Str::ascii($q))), fn ($m) => mb_strlen($m) >= 3 && ! in_array($m, self::VIDES, true))));
            try {
                $res = LetouRessource::where('actif', true)->where('origine', 'admin')->where('contenu', '!=', '')
                    ->whereRaw('MATCH (titre, contenu) AGAINST (? IN NATURAL LANGUAGE MODE)', [$q])
                    ->selectRaw('id, titre, contenu, MATCH (titre, contenu) AGAINST (? IN NATURAL LANGUAGE MODE) AS score', [$q])
                    ->orderByDesc('score')->take(6)->get();
            } catch (\Throwable $e) {
                $res = collect();
            }
            $passages = [];
            foreach ($res as $r) {
                // Un mot de la question dans le titre de la page (sauf « tchin ») : la page est celle du sujet.
                $titreBas = Str::lower(Str::ascii((string) $r->titre));
                $bonusTitre = 20 * count(array_filter($mots, fn ($m) => $m !== 'tchin' && str_contains($titreBas, rtrim($m, 's'))));
                // Les sections de la ressource, notées par les mots de la question qu'elles contiennent.
                $sections = preg_split('/\n(?=#{1,3} )/u', (string) $r->contenu) ?: [(string) $r->contenu];
                $notees = collect($sections)->map(fn ($s) => ['s' => trim($s), 'n' => count(array_filter($mots, fn ($m) => str_contains(Str::lower(Str::ascii($s)), rtrim($m, 's'))))])
                    ->filter(fn ($x) => $x['n'] > 0 && mb_strlen($x['s']) > 40)->sortByDesc('n')->take(2);
                foreach ($notees as $x) {
                    $passages[] = ['titre' => $r->titre, 'extrait' => Str::limit($x['s'], 1200), 'source' => self::source((string) $r->titre), 'pertinence' => $x['n'] + (float) $r->score + $bonusTitre];
                }
            }
            usort($passages, fn ($a, $b) => $b['pertinence'] <=> $a['pertinence']);
            $passages = array_map(fn ($p) => array_diff_key($p, ['pertinence' => 1]), array_slice($passages, 0, 4));

            return [
                'question' => Str::limit($q, 300),
                'passages' => $passages,
                'note' => $passages
                    ? 'Passages de la documentation officielle de Tchin. Répondez à partir d’eux et citez la source ; s’ils ne suffisent pas, dites-le plutôt que de deviner.'
                    : 'Rien de précis dans la documentation de Tchin. Dites-le à l’utilisateur et renvoyez-le vers https://doc.wintg.group/tchin/ ou https://tchin.tech/contact, sans inventer.',
            ];
        });
    }

    private static function source(string $titre): ?string
    {
        foreach (self::SOURCES as $mot => $page) {
            if (str_contains($titre, 'Documentation développeur Tchin - '.$mot)) {
                return 'https://doc.wintg.group/tchin/'.($page !== '' ? $page.'/' : '');
            }
        }

        return null;
    }
}
