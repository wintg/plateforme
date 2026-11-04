# Shopify (4 nov. 2026) : les routes, la protection CSRF des deux webhooks, la configuration et la tâche planifiée.
# Lancé une fois sur le serveur (python3 patch_shopify.py), après la sauvegarde.
from pathlib import Path

app = Path('/home/admin/domains/tchin.tech/tchin_app')


def remplacer(chemin, avant, apres, compte=1):
    f = app / chemin
    t = f.read_text(encoding='utf-8')
    if apres in t:
        print(chemin, ': déjà fait')
        return
    assert t.count(avant) == compte, (chemin, 'motif introuvable')
    f.write_text(t.replace(avant, apres), encoding='utf-8')
    print(chemin, ': ok')


C = '\\App\\Http\\Controllers\\ShopifyController::class'
routes = f"""
// Shopify (4 nov. 2026) : l'app « Tchin » de Shopify et le paiement des commandes (App\\Services\\Shopify).
Route::prefix('shopify')->group(function () {{
    Route::get('/app', [{C}, 'app'])->middleware('throttle:60,1,shopify.app')->name('shopify.app');
    Route::get('/retour', [{C}, 'retour'])->middleware('throttle:30,1,shopify.retour')->name('shopify.retour');
    Route::post('/webhooks', [{C}, 'webhooks'])->middleware('throttle:600,1,shopify.webhooks')->name('shopify.webhooks');
    Route::get('/payer', [{C}, 'payer'])->middleware('throttle:30,1,shopify.payer')->name('shopify.payer');
    Route::get('/etat', [{C}, 'etat'])->middleware('throttle:120,1,shopify.etat')->name('shopify.etat');
    Route::post('/tchin', [{C}, 'tchin'])->middleware('throttle:600,1,shopify.tchin')->name('shopify.tchin');
}});
Route::middleware(['auth', 'notblocked'])->group(function () {{
    Route::get('/shopify', [{C}, 'page'])->name('shopify');
    Route::post('/shopify/relier', [{C}, 'relier'])->middleware('throttle:10,1,shopify.relier')->name('shopify.relier');
    Route::post('/shopify/{{boutique}}/reglages', [{C}, 'reglages'])->whereNumber('boutique')->middleware('throttle:20,1,shopify.reglages')->name('shopify.reglages');
    Route::post('/shopify/{{boutique}}/retirer', [{C}, 'retirer'])->whereNumber('boutique')->middleware('throttle:10,1,shopify.retirer')->name('shopify.retirer');
}});
"""
f = app / 'routes/web.php'
t = f.read_text(encoding='utf-8')
if "name('shopify.app')" in t:
    print('routes/web.php : déjà fait')
else:
    f.write_text(t.rstrip('\n') + '\n' + routes, encoding='utf-8')
    print('routes/web.php : ok')

remplacer('bootstrap/app.php', "'whatsapp/flux', 'w/*']", "'whatsapp/flux', 'w/*', 'shopify/webhooks', 'shopify/tchin']")

f = app / 'config/services.php'
t = f.read_text(encoding='utf-8')
if "'shopify'" in t:
    print('config/services.php : déjà fait')
else:
    i = t.rstrip().rfind('];')
    t = t[:i] + """    // Shopify (4 nov. 2026) : l'app « Tchin » du compte Shopify Partner (voir App\\Services\\Shopify).
    'shopify' => [
        'client_id'     => env('SHOPIFY_CLIENT_ID'),
        'client_secret' => env('SHOPIFY_CLIENT_SECRET'),
    ],

""" + t[i:]
    f.write_text(t, encoding='utf-8')
    print('config/services.php : ok')

f = app / 'routes/console.php'
t = f.read_text(encoding='utf-8')
if 'shopify:rattraper' in t:
    print('routes/console.php : déjà fait')
else:
    f.write_text(t.rstrip('\n') + "\nSchedule::command('shopify:rattraper')->everyFiveMinutes()->withoutOverlapping(); // Shopify (4 nov. 2026) : commandes payées avec Tchin\n", encoding='utf-8')
    print('routes/console.php : ok')
