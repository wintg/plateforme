# Shopify (4 nov. 2026) : le contrôleur pour les relances, l'annulation automatique, la réinstallation (à relier de
# nouveau) et les demandes d'app des marchands.
from pathlib import Path
import sys

p = Path(sys.argv[1] if len(sys.argv) > 1 else 'app/Http/Controllers/ShopifyController.php')
t = p.read_text(encoding='utf-8')
if 'function demande(' in t:
    print('déjà fait')
    raise SystemExit


def remplacer(avant, apres, n=1):
    global t
    assert t.count(avant) == n, (t.count(avant), avant[:80])
    t = t.replace(avant, apres)


remplacer("use App\\Models\\ShopifyCommande;\n", "use App\\Models\\ShopifyCommande;\nuse App\\Models\\ShopifyDemande;\n")
remplacer("use App\\Services\\Shopify;\n", "use App\\Services\\Shopify;\nuse App\\Services\\Telegram;\n")

# Les boutiques de l'app d'attente : une par domaine (sorte « attente »).
remplacer("        $b = ShopifyBoutique::where('domaine', $domaine)->first();\n        // Pas encore installée",
          "        $b = ShopifyBoutique::attente($domaine);\n        // Pas encore installée")
remplacer("""        $b = ShopifyBoutique::firstOrNew(['domaine' => $domaine]);
        $b->forceFill(['client_id' => $app['client_id'], 'installee_le' => now(), 'desinstallee_le' => null] + $acces)->save();""",
          """        $b = ShopifyBoutique::firstOrNew(['domaine' => $domaine, 'sorte' => 'attente']);
        // Réinstallée après une désinstallation : elle est reliée de nouveau (la boutique a pu changer de mains).
        $relier = $b->exists && $b->desinstallee_le ? ['user_id' => null, 'api_app_id' => null] : [];
        $b->forceFill(['client_id' => $app['client_id'], 'installee_le' => now(), 'desinstallee_le' => null] + $relier + $acces)->save();""")
remplacer("        $b = $domaine ? ShopifyBoutique::where('domaine', $domaine)->first() : null;\n\n        switch ($sujet) {",
          "        $b = ShopifyBoutique::attente($domaine);\n\n        switch ($sujet) {")
remplacer("""                    $b->forceFill(['jeton_acces' => null, 'jeton_expire' => null, 'jeton_renouvellement' => null, 'renouvellement_expire' => null, 'desinstallee_le' => now()])->save();
                }""", """                    $b->forceFill(['jeton_acces' => null, 'jeton_expire' => null, 'jeton_renouvellement' => null, 'renouvellement_expire' => null, 'desinstallee_le' => now()])->save();
                    // Plus de paiement possible pour ses commandes en attente : elles ne pourraient plus être marquées payées.
                    PaymentLink::whereIn('id', ShopifyCommande::where('shopify_boutique_id', $b->id)->where('statut', 'pending')->whereNotNull('payment_link_id')->pluck('payment_link_id'))
                        ->update(['active' => false]);
                }""")
remplacer("        $b = $domaine ? ShopifyBoutique::where('domaine', $domaine)->first() : null;\n        if (! $b || ! $id) {",
          "        $b = ShopifyBoutique::attente($domaine);\n        if (! $b || ! $id) {")
remplacer("        $b = $domaine ? ShopifyBoutique::where('domaine', $domaine)->first() : null;\n\n        return response()->view('shopify.message', [",
          "        $b = ShopifyBoutique::attente($domaine);\n\n        return response()->view('shopify.message', [")
remplacer("        $b = $domaine && $id ? ShopifyBoutique::where('domaine', $domaine)->first() : null;",
          "        $b = $id ? ShopifyBoutique::attente($domaine) : null;")

# État : annulée ou réglée autrement, le bloc se cache.
remplacer("""                $reponse = ['tchin' => true, 'statut' => in_array($c->statut, ['marquee', 'test'], true) ? 'payee' : 'a_payer'];""",
          """                $reponse = in_array($c->statut, ['cancelled', 'reglee'], true) ? ['tchin' => false, 'statut' => 'non']
                    : ['tchin' => true, 'statut' => in_array($c->statut, ['marquee', 'test'], true) ? 'payee' : 'a_payer'];""")

# La page du marchand : ses demandes.
remplacer("""            'boutiques' => ShopifyBoutique::where('user_id', $u->id)->with(""",
          """            'boutiques' => ShopifyBoutique::where('user_id', $u->id)->where('sorte', 'attente')->with(""")
remplacer("""            'pret'      => Shopify::prete(),
        ]);""", """            'pret'      => Shopify::prete(),
            'demandes'  => ShopifyDemande::where('user_id', $u->id)->whereIn('statut', ['nouvelle', 'prete', 'refusee'])->latest('id')->limit(5)->get(),
        ]);""")

# Réglages : relance et annulation.
remplacer("""            'nom_moyen' => 'required|string|min:2|max:80',
        ]);""", """            'nom_moyen' => 'required|string|min:2|max:80',
            'relance'   => 'required|in:0,1',
            'annuler'   => 'required|in:0,24,48,72,168',
        ]);""")
remplacer("""        $boutique->forceFill(['api_app_id' => $app->id, 'mode' => $data['mode'], 'nom_moyen' => trim(strip_tags($data['nom_moyen']))])->save();""",
          """        $boutique->forceFill(['api_app_id' => $app->id, 'mode' => $data['mode'], 'nom_moyen' => trim(strip_tags($data['nom_moyen'])),
            'relance' => $data['relance'] === '1', 'annuler_apres' => (int) $data['annuler']])->save();""")

# La demande d'app d'un marchand.
fin = t.rstrip()
assert fin.endswith('}')
t = fin[:-1].rstrip() + """

    /**
     * Un marchand demande l'app Tchin de sa boutique (Shopify n'en autorise qu'une boutique par app) : Wintg est
     * prévenu, prépare l'app, et le lien d'installation arrive par e-mail et sur cette page (shopify:demandes).
     */
    public function demande(Request $request)
    {
        $domaine = Shopify::domaine($request->input('domaine'));
        if (! $domaine) {
            return back()->withErrors(['shopify' => 'Indiquez l’adresse en .myshopify.com de votre boutique (Shopify › Réglages › Domaines).'])->withInput();
        }
        $u = $request->user();
        if (ShopifyBoutique::where('domaine', $domaine)->where('user_id', $u->id)->exists()) {
            return back()->with('ok', 'Cette boutique est déjà reliée à votre compte.');
        }
        if (ShopifyDemande::where('user_id', $u->id)->where('statut', 'nouvelle')->count() >= 3) {
            return back()->withErrors(['shopify' => 'Vous avez déjà 3 demandes en cours : Wintg vous répond au plus vite.']);
        }
        $d = ShopifyDemande::firstOrNew(['user_id' => $u->id, 'domaine' => $domaine]);
        if ($d->exists && $d->statut === 'prete') {
            return back()->with('ok', 'L’app de cette boutique est déjà prête : installez-la avec le bouton ci-dessous.');
        }
        $d->forceFill(['statut' => 'nouvelle', 'note' => null])->save();
        (new Telegram)->message('🛍 <b>Shopify</b> : demande d’app #'.$d->id.' pour '.e($domaine).' ('.e($u->email).'). php artisan shopify:demandes');
        Log::info('Shopify : demande d’app #'.$d->id.' pour '.$domaine.' (compte #'.$u->id.').');

        return back()->with('ok', 'Demande envoyée : Wintg prépare l’app de votre boutique et vous envoie son lien par e-mail.');
    }
}
"""
p.write_text(t, encoding='utf-8')
print('ok')
