# Shopify (4 nov. 2026) : statusPageUrl est un champ protégé (approbation de Shopify) ; le client revient sur une page
# Tchin « Paiement reçu » (l'onglet de la boutique, resté ouvert, affiche « Paiement reçu » de lui-même).
import pathlib

racine = pathlib.Path(__file__).resolve().parent.parent


def remplacer(texte, avant, apres):
    assert texte.count(avant) == 1, avant[:80]
    return texte.replace(avant, apres)


p = racine / 'app/Services/Shopify.php'
s = p.read_text(encoding='utf-8')
s = remplacer(s, "displayFinancialStatus paymentGatewayNames statusPageUrl totalOutstandingSet", "displayFinancialStatus paymentGatewayNames totalOutstandingSet")
s = remplacer(s, """                'return_url'       => $o['statusPageUrl'],
                'cancel_url'       => $o['statusPageUrl'],""", """                // La page de la commande (statusPageUrl) est un champ protégé chez Shopify : retour sur une page Tchin.
                'return_url'       => route('shopify.merci', ['shop' => $b->domaine, 'commande' => $id]),
                'cancel_url'       => 'https://'.$b->domaine,""")
s = remplacer(s, """                'mode' => $b->mode === 'live' ? 'live' : 'test', 'page_commande' => Str::limit((string) $o['statusPageUrl'], 495, ''), 'erreur' => null]""",
              """                'mode' => $b->mode === 'live' ? 'live' : 'test', 'erreur' => null]""")
p.write_text(s, encoding='utf-8', newline='\n')

p = racine / 'app/Http/Controllers/ShopifyController.php'
c = p.read_text(encoding='utf-8')
c = remplacer(c, """    /** L'état d'une commande, pour le bloc de la page de confirmation""", """    /** Après le paiement : le client revient ici (la page de la commande chez Shopify est un champ protégé). */
    public function merci(Request $request)
    {
        $domaine = Shopify::domaine($request->query('shop'));
        $b = $domaine ? ShopifyBoutique::where('domaine', $domaine)->first() : null;

        return response()->view('shopify.message', [
            'titre'    => 'Merci, votre paiement est envoyé.',
            'message'  => 'Votre commande est confirmée dès que Tchin reçoit le paiement : la page de la boutique se met à jour toute seule. Vous pouvez fermer cet onglet.',
            'boutique' => $b,
        ]);
    }

    /** L'état d'une commande, pour le bloc de la page de confirmation""")
c = remplacer(c, """            return redirect()->away($r->page_commande ?: 'https://'.$b->domaine);""", """            return redirect()->route('shopify.merci', ['shop' => $b->domaine, 'commande' => $id]);""")
p.write_text(c, encoding='utf-8', newline='\n')

p = racine / 'resources/views/shopify/message.blade.php'
v = p.read_text(encoding='utf-8')
v = remplacer(v, """            Le paiement ne peut pas s’ouvrir.""", """            {{ $titre ?? 'Le paiement ne peut pas s’ouvrir.' }}""")
p.write_text(v, encoding='utf-8', newline='\n')
print('ok')
