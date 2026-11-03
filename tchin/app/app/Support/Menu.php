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
        'identite' => 'M3 5h18v14H3zM7 9.5h5M7 13h4M7 16h6M16 12.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM13.5 16c.4-1.2 1.3-1.9 2.5-1.9s2.1.7 2.5 1.9',
        'mcp' => 'M4 7h16v10H4zM8 7V4M16 7V4M8 21v-4M16 21v-4M9 12h.01M15 12h.01',
        'demarrer' => 'M8 5.5v13l10.5-6.5z',
        'paiements' => 'M3 6h18v12H3zM3 10h18M7 15h4',
        'webhooks' => 'M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 20.5a2 2 0 0 0 4 0',
        'kits' => 'M12 3 4 7v10l8 4 8-4V7zM4 7l8 4 8-4M12 11v10',
        'reference' => 'M5 4h9a5 5 0 0 1 5 5v11H10a5 5 0 0 1-5-5zM9 9h6M9 13h6',
    ];

    public static function megas(): array
    {
        return [
            'produits' => [
                'titre' => 'Produits',
                // 1er nov. 2026, à sa demande : une seule liste (plus de colonnes de 1 lien à côté d'une de 4), chaque lien avec
                // sa phrase ; la crypto et l'identité ne sont QUE dans les deux grandes cartes, avec une illustration 3D en bas à droite.
                'riche' => true,
                'colonnes' => [
                    ['titre' => 'Paiements', 'liens' => [
                        ['cle' => 'encaisser', 'titre' => 'Encaisser', 'texte' => 'Recevez des paiements en Mobile Money, sur votre site ou en boutique.', 'icone' => self::I['encaisser']],
                        ['cle' => 'liens-de-paiement', 'titre' => 'Liens de paiement', 'texte' => 'Un lien à partager sur WhatsApp, et vous êtes payé, sans site web.', 'icone' => self::I['liens']],
                        ['cle' => 'formulaire-de-paiement', 'titre' => 'Formulaire de paiement', 'texte' => 'Un formulaire prêt à l’emploi pour vendre, collecter ou recevoir des dons.', 'icone' => self::I['formulaire']],
                        ['cle' => 'abonnements', 'titre' => 'Abonnements', 'texte' => 'Un montant prélevé chaque mois, trimestre, semestre ou année.', 'icone' => self::I['abonnements']],
                        ['cle' => 'decaisser', 'titre' => 'Décaisser', 'texte' => 'Payez vos fournisseurs et vos équipes, vers n’importe quel numéro.', 'icone' => self::I['decaisser']],
                    ]],
                ],
                'cartes' => [
                    ['cle' => 'carte-crypto', 'etiquette' => 'Crypto', 'titre' => 'Encaissement par crypto', 'texte' => 'USDT, TRON, BNB, Solana et Gram, versés sur votre solde crypto.', 'lien' => 'crypto', 'ton' => 'nuit', 'illustration' => '/images/menu/crypto-3d.webp',
                        'page' => ['cle' => 'crypto', 'titre' => 'Encaissement par crypto', 'texte' => 'USDT, TRON, BNB, Solana et Gram, versés sur votre solde crypto.', 'icone' => self::I['crypto']]],
                    ['cle' => 'carte-identite', 'etiquette' => 'Identité', 'titre' => 'Vérification d’identité', 'texte' => 'Pièce d’identité et selfie, vérifiés automatiquement en quelques secondes.', 'lien' => 'verification-identite', 'ton' => 'nuit', 'illustration' => '/images/menu/identite-3d.webp',
                        'page' => ['cle' => 'verification-identite', 'titre' => 'Vérification d’identité', 'texte' => 'Vérifiez vos clients : pièce d’identité et selfie, contrôlés automatiquement.', 'icone' => self::I['identite']]],
                ],
            ],
            'developpeurs' => [
                'titre' => 'Développeurs',
                // 1er nov. 2026, à sa demande : comme Produits, une seule liste (le serveur MCP et des liens directs vers des pages
                // de la documentation) et deux grandes cartes illustrées, Intégration et Documentation.
                'riche' => true,
                'colonnes' => [
                    ['titre' => 'Pour les développeurs', 'liens' => [
                        ['cle' => 'serveur-mcp', 'titre' => 'Serveur MCP', 'texte' => 'Laissez les assistants d’IA créer et suivre vos paiements.', 'icone' => self::I['mcp']],
                        ['cle' => 'doc-demarrer', 'titre' => 'Démarrer en 5 minutes', 'texte' => 'Créez votre application, prenez vos clés, encaissez un premier paiement de test.', 'icone' => self::I['demarrer'], 'url' => self::DOCUMENTATION.'/tchin/demarrer/'],
                        ['cle' => 'doc-paiements', 'titre' => 'Paiements', 'texte' => 'Créer un paiement, ouvrir la feuille Tchin, suivre son état.', 'icone' => self::I['paiements'], 'url' => self::DOCUMENTATION.'/tchin/paiements/'],
                        ['cle' => 'doc-webhooks', 'titre' => 'Webhooks et signature', 'texte' => 'Recevez chaque changement d’état et vérifiez qu’il vient bien de Tchin.', 'icone' => self::I['webhooks'], 'url' => self::DOCUMENTATION.'/tchin/webhooks/'],
                        ['cle' => 'doc-kits', 'titre' => 'Kits à télécharger', 'texte' => 'PHP, Node.js, Python, Java, Go, Android, iOS, Flutter et plus.', 'icone' => self::I['kits'], 'url' => self::DOCUMENTATION.'/tchin/kits/'],
                        ['cle' => 'doc-reference', 'titre' => 'Référence de l’API', 'texte' => 'Tous les points d’entrée de l’API de Tchin.', 'icone' => self::I['reference'], 'url' => self::DOCUMENTATION.'/tchin/reference/'],
                    ]],
                ],
                'cartes' => [
                    ['cle' => 'carte-integration', 'etiquette' => 'Intégration', 'titre' => 'Branchez Tchin sur votre site', 'texte' => 'Votre site ou votre application, pas à pas, avec des kits prêts à l’emploi.', 'lien' => 'integration', 'ton' => 'nuit', 'illustration' => '/images/menu/integration-3d.webp',
                        'page' => ['cle' => 'integration', 'titre' => 'Intégration', 'texte' => 'Brancher Tchin sur votre site ou votre application, pas à pas.', 'icone' => self::I['integration']]],
                    ['cle' => 'carte-doc', 'etiquette' => 'Documentation', 'titre' => 'Une seule API pour tout', 'texte' => 'Paiements, retraits, crypto, abonnements et webhooks signés.', 'url' => self::DOCUMENTATION.'/tchin/', 'ton' => 'nuit', 'illustration' => '/images/menu/documentation-3d.webp',
                        'page' => ['cle' => 'documentation', 'titre' => 'Documentation', 'texte' => 'Toute l’API, les webhooks et les exemples de code.', 'icone' => self::I['documentation'], 'url' => self::DOCUMENTATION.'/tchin/']],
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
                'image'   => $images[$k['cle']] ?? ($k['illustration'] ?? null),
            ], $m['cartes']);
            // Le menu du téléphone n'a pas de cartes : leurs pages (crypto, identité) rejoignent la liste des liens.
            $pages = array_map(fn ($k) => $k['page'] + ['href' => self::href($groupe, $k['page']), 'externe' => isset($k['page']['url'])], array_filter($m['cartes'], fn ($k) => isset($k['page'])));
            $m['liens'] = array_merge(array_merge(...array_column($m['colonnes'], 'liens')), array_values($pages));
            $out[$groupe] = $m;
        }

        return $out;
    }

    /** Tous les liens d'un groupe, à plat. */
    protected static function liens(string $groupe): array
    {
        $m = self::megas()[$groupe] ?? ['colonnes' => [['liens' => []]], 'cartes' => []];
        $pages = array_values(array_map(fn ($k) => $k['page'], array_filter($m['cartes'], fn ($k) => isset($k['page']))));

        return array_merge(array_merge(...array_column($m['colonnes'], 'liens')), $pages);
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
