# Shopify (4 nov. 2026) : modifier ou annuler une demande d'app (feuille de la page API).
from pathlib import Path
r = Path('/home/admin/domains/tchin.tech/tchin_app/routes/web.php')
t = r.read_text(encoding='utf-8')
if 'shopify.demande.modifier' not in t:
    avant = "    Route::post('/shopify/demande', [\App\Http\Controllers\ShopifyController::class, 'demande'])->middleware('throttle:6,10,shopify.demande')->name('shopify.demande');\n"
    assert t.count(avant) == 1
    t = t.replace(avant, avant
        + "    Route::post('/shopify/demandes/{demande}/modifier', [\App\Http\Controllers\ShopifyController::class, 'demandeModifier'])->whereNumber('demande')->middleware('throttle:20,1,shopify.demande.modifier')->name('shopify.demande.modifier');\n"
        + "    Route::post('/shopify/demandes/{demande}/annuler', [\App\Http\Controllers\ShopifyController::class, 'demandeAnnuler'])->whereNumber('demande')->middleware('throttle:20,1,shopify.demande.annuler')->name('shopify.demande.annuler');\n")
    r.write_text(t, encoding='utf-8')
    print('routes ajoutées')
