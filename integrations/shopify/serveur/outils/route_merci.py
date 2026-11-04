# Shopify (4 nov. 2026) : la route /shopify/merci (retour du client après le paiement).
from pathlib import Path

f = Path('/home/admin/domains/tchin.tech/tchin_app/routes/web.php')
t = f.read_text(encoding='utf-8')
if "name('shopify.merci')" in t:
    print('déjà fait')
else:
    avant = "->name('shopify.payer');\n"
    assert t.count(avant) == 1
    ajout = "    Route::get('/merci', [\\App\\Http\\Controllers\\ShopifyController::class, 'merci'])->middleware('throttle:30,1,shopify.merci')->name('shopify.merci');\n"
    f.write_text(t.replace(avant, avant + ajout), encoding='utf-8')
    print('ok')
