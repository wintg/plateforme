# Shopify (4 nov. 2026) : le lien d'installation de la nouvelle app (caisse Shopify), quand Shopify l'aura acceptée.
from pathlib import Path

s = Path('/home/admin/domains/tchin.tech/tchin_app/config/services.php')
t = s.read_text(encoding='utf-8')
if "'lien'" not in t.split("'shopify_paiements'")[1][:400]:
    avant = """        'client_secret' => env('SHOPIFY_PAIEMENTS_CLIENT_SECRET'),
    ],"""
    assert t.count(avant) == 1
    t = t.replace(avant, """        'client_secret' => env('SHOPIFY_PAIEMENTS_CLIENT_SECRET'),
        'lien'          => env('SHOPIFY_PAIEMENTS_LIEN'), // l'app dans l'App Store de Shopify (pour passer les marchands à la nouvelle app)
    ],""")
    s.write_text(t, encoding='utf-8')
    print('lien ajouté')
