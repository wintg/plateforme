# Les canaux (4 nov. 2026, demandé) : comme Shopify, les paiements venus de l'extension WordPress / WooCommerce se voient
# dans les transactions (logo en pastille, « Canal : WooCommerce » ou « WordPress ») et Letou peut les compter.
#  - l'API note l'origine du lien : en-tête X-Tchin-Origine, sinon l'extension (agent « TchinWooCommerce/… ») avec une
#    description « Commande n° … » = woocommerce, autre = wordpress (bouton de paiement) ;
#  - une seule règle d'affichage, App\Support\Canaux, pour Transactions, l'accueil et Letou.
from pathlib import Path
import re

app = Path('/home/admin/domains/tchin.tech/tchin_app')
pub = Path('/home/admin/domains/tchin.tech/public_html/images/integrations')

# Le logo WooCommerce en tuile pleine (fond violet, dessin blanc), comme les autres logos.
woo = (pub / 'woocommerce.svg').read_text(encoding='utf-8')
d = re.search(r'<path d="([^"]+)"', woo).group(1)
(pub / 'woocommerce-tuile.svg').write_text(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect width="24" height="24" fill="#7F54B3"/>'
    '<g transform="translate(3 3) scale(0.75)" fill="#fff"><path d="' + d + '"/></g></svg>\n', encoding='utf-8')
print('tuile WooCommerce')

(app / 'app/Support/Canaux.php').write_text(r'''<?php

namespace App\Support;

use App\Models\Transaction;

/**
 * D'où vient un paiement (4 nov. 2026) : une boutique Shopify, WooCommerce ou un bouton WordPress. Le genre (« kind »)
 * du lien de paiement le dit ; les transactions montrent le logo en pastille et « Canal : … », Letou peut filtrer.
 */
class Canaux
{
    public const LISTE = [
        'shopify'     => ['nom' => 'Shopify', 'logo' => 'images/integrations/shopify.jpg'],
        'woocommerce' => ['nom' => 'WooCommerce', 'logo' => 'images/integrations/woocommerce-tuile.svg'],
        'wordpress'   => ['nom' => 'WordPress', 'logo' => 'images/integrations/wordpress.jpg'],
    ];

    /** Le canal d'une transaction (['nom', 'logo' en URL]), ou null. */
    public static function de(Transaction $tx): ?array
    {
        $c = self::LISTE[$tx->paymentLink?->kind ?? ''] ?? null;

        return $c ? ['nom' => $c['nom'], 'logo' => asset($c['logo'])] : null;
    }

    /** L'origine d'un paiement créé par l'API : l'en-tête X-Tchin-Origine, sinon l'extension WordPress (son agent). */
    public static function origine(\Illuminate\Http\Request $r, ?string $description): ?string
    {
        $dit = strtolower((string) $r->header('X-Tchin-Origine'));
        if (in_array($dit, ['woocommerce', 'wordpress'], true)) {
            return $dit;
        }
        if (! str_starts_with((string) $r->userAgent(), 'TchinWooCommerce/')) {
            return null;
        }

        return preg_match('/^(Commande n°|Order (#|n°|no))/iu', trim((string) $description)) ? 'woocommerce' : 'wordpress';
    }
}
''', encoding='utf-8')
print('Canaux')


def maj(rel, rempl):
    p = app / rel
    t = p.read_text(encoding='utf-8')
    for a, b in rempl:
        if b in t:
            continue
        assert t.count(a) == 1, (rel, a[:70])
        t = t.replace(a, b)
    p.write_text(t, encoding='utf-8')
    print('ok', rel)


maj('app/Support/AffichageTransaction.php', [
    ("""        // Une commande Shopify (4 nov. 2026) : son titre, le logo Shopify en pastille, « Shopify » dans le détail.
        if ($tx->paymentLink?->kind === 'shopify') {
            $titre = $tx->paymentLink->title;
            $a['pastille'] = asset('images/integrations/shopify.jpg');
            $a['pInitiale'] = null;
            $a['canal'] = 'Shopify';
        }""", """        // Une boutique Shopify, WooCommerce ou un bouton WordPress (4 nov. 2026) : le titre, le logo en pastille, le canal.
        if ($canal = Canaux::de($tx)) {
            $titre = $tx->paymentLink->title;
            $a['pastille'] = $canal['logo'];
            $a['pInitiale'] = null;
            $a['canal'] = $canal['nom'];
        }"""),
])
t = (app / 'app/Support/AffichageTransaction.php').read_text(encoding='utf-8')
# même espace de noms (App\Support) : rien à importer.

maj('resources/views/pages/dashboard.blade.php', [
    ("""                                if ($tx->paymentLink?->kind === 'shopify') {
                                    // Une commande Shopify (4 nov. 2026) : son titre et le logo Shopify en pastille.
                                    $titre = $tx->paymentLink->title;
                                    $affiche['pastille'] = asset('images/integrations/shopify.jpg');
                                    $affiche['pInitiale'] = null;
                                }""", """                                if ($canal = \\App\\Support\\Canaux::de($tx)) {
                                    // Shopify, WooCommerce ou un bouton WordPress (4 nov. 2026) : le titre et le logo en pastille.
                                    $titre = $tx->paymentLink->title;
                                    $affiche['pastille'] = $canal['logo'];
                                    $affiche['pInitiale'] = null;
                                }"""),
])

maj('app/Services/ReleveTransactions.php', [
    ("""            ->when(($a['canal'] ?? '') === 'shopify', fn ($q) => $q->whereHas('paymentLink', fn ($l) => $l->where('kind', 'shopify')))""",
     """            ->when(isset(\\App\\Support\\Canaux::LISTE[$a['canal'] ?? '']), fn ($q) => $q->whereHas('paymentLink', fn ($l) => $l->where('kind', $a['canal'])))"""),
])

maj('app/Services/OutilsMarchand.php', [
    ("""canal (shopify : les paiements des commandes Shopify)""", """canal (shopify, woocommerce, wordpress : les paiements venus de ces boutiques ou des boutons WordPress)"""),
    ("""Chaque ligne d’une commande Shopify porte canal = Shopify.""", """Chaque ligne venue d’un canal porte canal (Shopify, WooCommerce, WordPress)."""),
    ("""                    'canal' => ['type' => 'string', 'enum' => ['shopify'], 'description' => 'shopify : seulement les paiements des commandes des boutiques Shopify.'],""",
     """                    'canal' => ['type' => 'string', 'enum' => ['shopify', 'woocommerce', 'wordpress'], 'description' => 'Seulement les paiements venus de ce canal : boutiques Shopify, boutiques WooCommerce, boutons de paiement WordPress.'],"""),
])

maj('app/Http/Controllers/Api/PublicApiController.php', [
    ("""            // Les moyens que l'application accepte (2 oct. 2026) : momo, crypto ou both.
            'payment_methods' => $app->moyensPaiement(),
        ]);""", """            // Les moyens que l'application accepte (2 oct. 2026) : momo, crypto ou both.
            'payment_methods' => $app->moyensPaiement(),
            // D'où vient le paiement (4 nov. 2026) : WooCommerce ou un bouton WordPress (l'extension Tchin) ; sinon
            // le genre reste « encaissement » (la colonne ne peut pas être vide).
        ] + (($origine = \\App\\Support\\Canaux::origine($request, $data['description'] ?? null)) ? ['kind' => $origine] : []));"""),
])
