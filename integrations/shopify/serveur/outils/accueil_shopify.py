# Accueil (4 nov. 2026) : un paiement de commande Shopify porte le logo Shopify en pastille, comme dans Transactions.
from pathlib import Path

p = Path('/home/admin/domains/tchin.tech/tchin_app/resources/views/pages/dashboard.blade.php')
t = p.read_text(encoding='utf-8')
if "kind === 'shopify'" in t:
    print('déjà fait')
    raise SystemExit
avant = """                                $jour = $tx->created_at->fuseau();
                                $quand = ($jour->isToday() ? 'Aujourd’hui'"""
assert t.count(avant) == 1
t = t.replace(avant, """                                if ($tx->paymentLink?->kind === 'shopify') {
                                    // Une commande Shopify (4 nov. 2026) : son titre et le logo Shopify en pastille.
                                    $titre = $tx->paymentLink->title;
                                    $affiche['pastille'] = asset('images/integrations/shopify.jpg');
                                    $affiche['pInitiale'] = null;
                                }
""" + avant)
p.write_text(t, encoding='utf-8')
print('ok')
