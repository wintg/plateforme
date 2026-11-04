# Shopify (4 nov. 2026) : la route de la demande d'app et la tâche shopify:suivi (toutes les 10 minutes).
from pathlib import Path

app = Path('/home/admin/domains/tchin.tech/tchin_app')

r = app / 'routes/web.php'
t = r.read_text(encoding='utf-8')
if 'shopify.demande' not in t:
    avant = "    Route::post('/shopify/relier', [\\App\\Http\\Controllers\\ShopifyController::class, 'relier'])->middleware('throttle:10,1,shopify.relier')->name('shopify.relier');\n"
    assert t.count(avant) == 1
    t = t.replace(avant, avant + "    Route::post('/shopify/demande', [\\App\\Http\\Controllers\\ShopifyController::class, 'demande'])->middleware('throttle:6,10,shopify.demande')->name('shopify.demande');\n")
    r.write_text(t, encoding='utf-8')
    print('route ajoutée')

c = app / 'routes/console.php'
t = c.read_text(encoding='utf-8')
if 'shopify:suivi' not in t:
    avant = "Schedule::command('shopify:jetons')"
    assert t.count(avant) == 1
    i = t.index(avant)
    fin = t.index('\n', i) + 1
    t = t[:fin] + "Schedule::command('shopify:suivi')->everyTenMinutes()->withoutOverlapping(); // Shopify (4 nov. 2026) : relances par e-mail, annulation des commandes jamais payées\n" + t[fin:]
    c.write_text(t, encoding='utf-8')
    print('tâche ajoutée')
