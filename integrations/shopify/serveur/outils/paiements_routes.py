# Shopify (4 nov. 2026) : les adresses de l'app officielle (sessions de paiement et de remboursement, retour du
# client), hors CSRF pour celles que Shopify appelle ; la tâche shopify:paiements ; la configuration ; l'autorité mTLS.
from pathlib import Path

app = Path('/home/admin/domains/tchin.tech/tchin_app')

r = app / 'routes/web.php'
t = r.read_text(encoding='utf-8')
if 'shopify.paiements.session' not in t:
    avant = "    Route::post('/tchin', [\\App\\Http\\Controllers\\ShopifyController::class, 'tchin'])->middleware('throttle:600,1,shopify.tchin')->name('shopify.tchin');\n"
    assert t.count(avant) == 1
    t = t.replace(avant, avant
        + "    // L'app officielle (Payments Partner) : appelées par Shopify (mTLS), et le retour du client.\n"
        + "    Route::post('/paiements/session', [\\App\\Http\\Controllers\\ShopifyController::class, 'paiementSession'])->middleware('throttle:600,1,shopify.paiements.session')->name('shopify.paiements.session');\n"
        + "    Route::post('/paiements/remboursement', [\\App\\Http\\Controllers\\ShopifyController::class, 'remboursementSession'])->middleware('throttle:300,1,shopify.paiements.remboursement')->name('shopify.paiements.remboursement');\n"
        + "    Route::get('/paiements/retour/{jeton}', [\\App\\Http\\Controllers\\ShopifyController::class, 'paiementRetour'])->where('jeton', '[A-Za-z0-9]{40}')->middleware('throttle:60,1,shopify.paiements.retour')->name('shopify.paiements.retour');\n")
    r.write_text(t, encoding='utf-8')
    print('routes ajoutées')

# Hors CSRF : là où sont déjà les webhooks Shopify.
for f in [app / 'bootstrap/app.php', app / 'app/Http/Middleware/VerifyCsrfToken.php']:
    if not f.exists():
        continue
    t = f.read_text(encoding='utf-8')
    if "'shopify/webhooks'" in t and "'shopify/paiements/*'" not in t:
        t = t.replace("'shopify/webhooks'", "'shopify/webhooks', 'shopify/paiements/*'", 1)
        f.write_text(t, encoding='utf-8')
        print('CSRF :', f.name)

c = app / 'routes/console.php'
t = c.read_text(encoding='utf-8')
if 'shopify:paiements' not in t:
    avant = "Schedule::command('shopify:suivi')"
    assert t.count(avant) == 1
    i = t.index(avant)
    fin = t.index('\n', i) + 1
    t = t[:fin] + "Schedule::command('shopify:paiements')->everyFiveMinutes()->withoutOverlapping(); // Shopify (4 nov. 2026) : app officielle, paiements et remboursements\n" + t[fin:]
    c.write_text(t, encoding='utf-8')
    print('tâche ajoutée')

s = app / 'config/services.php'
t = s.read_text(encoding='utf-8')
if 'shopify_paiements' not in t:
    avant = """    'shopify' => [
        'client_id'     => env('SHOPIFY_CLIENT_ID'),
        'client_secret' => env('SHOPIFY_CLIENT_SECRET'),
    ],
"""
    assert t.count(avant) == 1
    t = t.replace(avant, avant + """
    // L'app officielle de la caisse Shopify (Payments Partner), quand Shopify l'aura acceptée (4 nov. 2026).
    'shopify_paiements' => [
        'client_id'     => env('SHOPIFY_PAIEMENTS_CLIENT_ID'),
        'client_secret' => env('SHOPIFY_PAIEMENTS_CLIENT_SECRET'),
    ],
""")
    s.write_text(t, encoding='utf-8')
    print('configuration ajoutée')
