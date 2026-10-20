<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Le menu de l'en-tête du site public (17 oct. 2026) : Produits (méga-menu), Agent IA (Letou),
 * Développeurs (méga-menu), Tarifs, Contact. Une seule source pour l'en-tête, les pages
 * d'attente de chaque lien et l'administration des images (/wintg/menu).
 *
 * Un méga-menu = des colonnes de liens par catégorie (icône + nom), et à droite des cartes mises
 * en avant (étiquette, titre, phrase, image). Les images des cartes sont envoyées dans
 * l'administration et gardées dans le réglage « menu_images » ({cle: url}).
 */
class Menu
{
    public const REGLAGE = 'menu_images';
    public const DOCUMENTATION = 'https://doc.wintg.group';

    /** Les icônes (tracés SVG, trait). */
    protected const I = [
        'encaisser' => 'M12 3v12m0 0-4.5-4.5M12 15l4.5-4.5M4 15v3a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3v-3',
        'decaisser' => 'M12 21V9m0 0-4.5 4.5M12 9l4.5 4.5M4 9V6a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v3',
        'abonnements' => 'M4 12a8 8 0 0 1 13.7-5.6L20 9M20 4v5h-5M20 12a8 8 0 0 1-13.7 5.6L4 15m0 5v-5h5',
        'liens' => 'M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1',
        'formulaire' => 'M6 3h9l3 3v15H6zM9 9h6M9 13h6M9 17h3',
        'crypto' => 'M12 3l7 4v10l-7 4-7-4V7zM12 3v18M5 7l14 10M19 7 5 17',
        'integration' => 'M8 7 3 12l5 5M16 7l5 5-5 5M14 4l-4 16',
        'documentation' => 'M5 4h10l4 4v12H5zM14 4v5h5M8 13h8M8 17h5',
        'mcp' => 'M4 7h16v10H4zM8 7V4M16 7V4M8 21v-4M16 21v-4M9 12h.01M15 12h.01',
    ];

    public static function megas(): array
    {
        return [
            'produits' => [
                'titre' => 'Produits',
                'colonnes' => [
                    ['titre' => 'Acceptez les paiements', 'liens' => [
                        ['cle' => 'encaisser', 'titre' => 'Encaisser', 'texte' => 'Recevez des paiements en Mobile Money, sur votre site ou en boutique.', 'icone' => self::I['encaisser']],
                        ['cle' => 'liens-de-paiement', 'titre' => 'Liens de paiement', 'texte' => 'Un lien à partager sur WhatsApp, et vous êtes payé, sans site web.', 'icone' => self::I['liens']],
                        ['cle' => 'formulaire-de-paiement', 'titre' => 'Formulaire de paiement', 'texte' => 'Un formulaire prêt à l’emploi pour vendre, collecter ou recevoir des dons.', 'icone' => self::I['formulaire']],
                        ['cle' => 'abonnements', 'titre' => 'Abonnements', 'texte' => 'Un montant prélevé chaque mois, trimestre, semestre ou année.', 'icone' => self::I['abonnements']],
                    ]],
                    ['titre' => 'Crypto', 'liens' => [
                        ['cle' => 'crypto', 'titre' => 'Encaissement par crypto', 'texte' => 'USDT, TRON, BNB et Solana, versés sur votre solde crypto.', 'icone' => self::I['crypto']],
                    ]],
                    ['titre' => 'Envoyer de l’argent', 'liens' => [
                        ['cle' => 'decaisser', 'titre' => 'Décaisser', 'texte' => 'Payez vos fournisseurs et vos équipes, vers n’importe quel numéro.', 'icone' => self::I['decaisser']],
                    ]],
                ],
                'cartes' => [
                    ['cle' => 'carte-agent', 'etiquette' => 'Agent IA', 'titre' => 'Letou répond avec vos chiffres', 'texte' => 'Encaissements, soldes, liens : posez la question en français.', 'route' => 'agent-ia', 'ton' => 'nuit'],
                    ['cle' => 'carte-crypto', 'etiquette' => 'Crypto', 'titre' => 'Encaissez en USDT, TRON, BNB et Solana', 'texte' => 'Versés sur votre solde crypto, retirables à tout moment.', 'lien' => 'crypto', 'ton' => 'sable'],
                ],
            ],
            'developpeurs' => [
                'titre' => 'Développeurs',
                'colonnes' => [
                    ['titre' => 'Intégrer Tchin', 'liens' => [
                        ['cle' => 'integration', 'titre' => 'Intégration', 'texte' => 'Brancher Tchin sur votre site ou votre application, pas à pas.', 'icone' => self::I['integration']],
                        ['cle' => 'documentation', 'titre' => 'Documentation', 'texte' => 'Toute l’API, les webhooks et les exemples de code.', 'icone' => self::I['documentation'], 'url' => self::DOCUMENTATION],
                    ]],
                    ['titre' => 'Intelligence artificielle', 'liens' => [
                        ['cle' => 'serveur-mcp', 'titre' => 'Serveur MCP', 'texte' => 'Laissez les assistants d’IA créer et suivre vos paiements.', 'icone' => self::I['mcp']],
                    ]],
                ],
                'cartes' => [
                    ['cle' => 'carte-mcp', 'etiquette' => 'Serveur MCP', 'titre' => 'Des paiements pensés pour l’ère de l’IA', 'texte' => 'ChatGPT, Claude : vos clients paient dans la conversation.', 'lien' => 'serveur-mcp', 'ton' => 'nuit'],
                    ['cle' => 'carte-doc', 'etiquette' => 'Documentation', 'titre' => 'Une seule API pour tout', 'texte' => 'Paiements, retraits, crypto, abonnements et webhooks signés.', 'url' => self::DOCUMENTATION, 'ton' => 'orange'],
                ],
            ],
        ];
    }

    /** Les images envoyées, par clé. */
    public static function images(): array
    {
        $brut = json_decode((string) Setting::get(self::REGLAGE, '{}'), true);

        return is_array($brut) ? array_filter($brut, fn ($u) => is_string($u) && $u !== '') : [];
    }

    protected static function href(string $groupe, array $l): string
    {
        return $l['url'] ?? route($groupe === 'produits' ? 'produit' : 'developpeurs', $l['cle']);
    }

    /** Les méga-menus, chaque lien avec son adresse, chaque carte avec son adresse et son image. */
    public static function complet(): array
    {
        $images = self::images();
        $out = [];
        foreach (self::megas() as $groupe => $m) {
            foreach ($m['colonnes'] as &$c) {
                $c['liens'] = array_map(fn ($l) => $l + ['href' => self::href($groupe, $l), 'externe' => isset($l['url'])], $c['liens']);
            }
            unset($c);
            $m['cartes'] = array_map(fn ($k) => $k + [
                'href'    => $k['url'] ?? (isset($k['route']) ? route($k['route']) : self::href($groupe, ['cle' => $k['lien']])),
                'externe' => isset($k['url']),
                'image'   => $images[$k['cle']] ?? null,
            ], $m['cartes']);
            $m['liens'] = array_merge(...array_column($m['colonnes'], 'liens'));
            $out[$groupe] = $m;
        }

        return $out;
    }

    /** Tous les liens d'un groupe, à plat. */
    protected static function liens(string $groupe): array
    {
        return array_merge(...array_column(self::megas()[$groupe]['colonnes'] ?? [['liens' => []]], 'liens'));
    }

    /** Un lien par sa clé (pour sa page d'attente), avec son groupe. */
    public static function lien(string $groupe, string $cle): ?array
    {
        foreach (self::liens($groupe) as $l) {
            if ($l['cle'] === $cle && ! isset($l['url'])) {
                return $l + ['groupe' => self::megas()[$groupe]['titre']];
            }
        }

        return null;
    }

    /** Les clés qui ont une page chez nous (pour les routes). */
    public static function cles(string $groupe): array
    {
        return array_values(array_map(fn ($l) => $l['cle'], array_filter(self::liens($groupe), fn ($l) => ! isset($l['url']))));
    }

    /** Toutes les cartes mises en avant (pour l'administration des images). */
    public static function cartes(): array
    {
        return array_merge(...array_map(fn ($m) => array_map(fn ($k) => $k + ['groupe' => $m['titre']], $m['cartes']), array_values(self::complet())));
    }
}
