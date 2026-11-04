# Shopify (4 nov. 2026) : l'app officielle (paiements) dans le contrôleur : installation et liaison par sorte
# d'app, configuration chez Shopify après la liaison, sessions de paiement et de remboursement, retour du client.
from pathlib import Path
import sys

p = Path(sys.argv[1] if len(sys.argv) > 1 else 'app/Http/Controllers/ShopifyController.php')
t = p.read_text(encoding='utf-8')
if 'function paiementSession(' in t:
    print('déjà fait')
    raise SystemExit


def remplacer(avant, apres):
    global t
    assert t.count(avant) == 1, avant[:80]
    t = t.replace(avant, apres)


remplacer("use App\\Models\\ShopifyDemande;\n", "use App\\Models\\ShopifyDemande;\nuse App\\Models\\ShopifySession;\n")
remplacer("use App\\Services\\Shopify;\n", "use App\\Services\\Shopify;\nuse App\\Services\\ShopifyPaiements;\n")

# app() : la boutique de la même sorte que l'app (attente ou paiements).
remplacer("""        $b = ShopifyBoutique::attente($domaine);
        // Pas encore installée, sans jeton valable""", """        $sorte = $app['sorte'] ?? 'attente';
        $b = ShopifyBoutique::where('domaine', $domaine)->where('sorte', $sorte)->first();
        // Pas encore installée, sans jeton valable""")
# retour()
remplacer("""        $b = ShopifyBoutique::firstOrNew(['domaine' => $domaine, 'sorte' => 'attente']);""",
          """        $b = ShopifyBoutique::firstOrNew(['domaine' => $domaine, 'sorte' => $app['sorte'] ?? 'attente']);""")
# versLaPage : l'app officielle repart vers ses réglages dans Shopify.
remplacer("""        if ($b->user_id) {
            return redirect()->route('shopify');
        }
        // Pas encore reliée à un compte""", """        if ($b->user_id) {
            if ($b->sorte === 'paiements' && $b->prete()) {
                ShopifyPaiements::configurer($b);

                return redirect()->away(ShopifyPaiements::pageShopify($b));
            }

            return redirect()->route('shopify');
        }
        // Pas encore reliée à un compte""")
# webhooks : la boutique de l'app qui signe.
remplacer("""        $b = ShopifyBoutique::attente($domaine);

        switch ($sujet) {""", """        $b = $domaine ? ShopifyBoutique::where('domaine', $domaine)->where('sorte', $app['sorte'] ?? 'attente')->first() : null;

        switch ($sujet) {""")
remplacer("""                if ($b && $b->prete() && isset($d['id']) && Shopify::avecTchin(""", """                if ($b && $b->sorte === 'attente' && $b->prete() && isset($d['id']) && Shopify::avecTchin(""")
remplacer("""                    ShopifyCommande::where('shopify_boutique_id', $b->id)->whereIn('commande_id', array_map('intval', (array) ($d['orders_to_redact'] ?? [])))->delete();""",
          """                    ShopifyCommande::where('shopify_boutique_id', $b->id)->whereIn('commande_id', array_map('intval', (array) ($d['orders_to_redact'] ?? [])))->delete();
                    // L'app officielle garde l'e-mail du client (pour un remboursement) : effacé.
                    ShopifySession::where('shopify_boutique_id', $b->id)->whereNotNull('email')->where('created_at', '<', now()->subDays(1))
                        ->update(['email' => null]);""")

# Le webhook de Tchin : une commande (app d'attente) ou une session (app officielle).
remplacer("""        $c = $lien ? ShopifyCommande::where('payment_link_id', $lien->id)->first() : null;
        if ($c) {
            Shopify::synchroniser($c, 'webhook');
        }""", """        $c = $lien ? ShopifyCommande::where('payment_link_id', $lien->id)->first() : null;
        if ($c) {
            Shopify::synchroniser($c, 'webhook');
        } elseif ($lien && ($s = ShopifySession::where('sorte', 'paiement')->where('payment_link_id', $lien->id)->first())) {
            ShopifyPaiements::suivre($s, 'webhook');
        }""")

# relier : l'app officielle est configurée chez Shopify, puis le marchand repart vers ses réglages.
remplacer("""        $b->forceFill(['user_id' => $u->id, 'api_app_id' => $app->id, 'liaison' => null, 'liaison_expire' => null])->save();
""", """        $b->forceFill(['user_id' => $u->id, 'api_app_id' => $app->id, 'liaison' => null, 'liaison_expire' => null])->save();
        if ($b->sorte === 'paiements') {
            if (! ShopifyPaiements::configurer($b->refresh())) {
                return redirect()->route('shopify')->withErrors(['shopify' => 'Boutique reliée, mais Shopify n’a pas encore accepté l’activation : rouvrez l’app Tchin depuis Shopify.']);
            }

            return redirect()->away(ShopifyPaiements::pageShopify($b));
        }
""")
remplacer("""            'boutiques' => ShopifyBoutique::where('user_id', $u->id)->where('sorte', 'attente')->with(""",
          """            'boutiques' => ShopifyBoutique::where('user_id', $u->id)->with(""")

# Les adresses appelées par Shopify (mTLS) et le retour du client.
fin = t.rstrip()
assert fin.endswith('}')
t = fin[:-1].rstrip() + """

    // ------------------------------------------------------------------ l'app officielle (Payments Partner)

    /** La boutique de l'app officielle qui appelle (en-tête Shopify-Shop-Domain), si l'appel vient bien de Shopify. */
    private function boutiquePaiements(Request $request): ?ShopifyBoutique
    {
        if (! ShopifyPaiements::app() || ! ShopifyPaiements::mtls($request)) {
            return null;
        }
        $domaine = Shopify::domaine($request->header('Shopify-Shop-Domain'));

        return $domaine ? ShopifyBoutique::where('domaine', $domaine)->where('sorte', 'paiements')->whereNull('desinstallee_le')->first() : null;
    }

    /** Shopify ouvre une session de paiement : l'adresse de la page de paiement Tchin. */
    public function paiementSession(Request $request)
    {
        $b = $this->boutiquePaiements($request);
        if (! $b) {
            return response()->json(['error' => 'Refusé.'], 401);
        }
        [$code, $corps] = ShopifyPaiements::session($b, (array) $request->json()->all());

        return response()->json((object) $corps, $code);
    }

    /** Shopify ouvre une session de remboursement : 201, puis le lien de retrait du client. */
    public function remboursementSession(Request $request)
    {
        $b = $this->boutiquePaiements($request);
        if (! $b) {
            return response()->json(['error' => 'Refusé.'], 401);
        }
        [$code, $corps] = ShopifyPaiements::remboursement($b, (array) $request->json()->all());

        return $code === 201 ? response('', 201) : response()->json((object) $corps, $code);
    }

    /**
     * Le client revient de la page de paiement Tchin : payé → la page de Shopify ; Mobile Money à valider → on attend
     * un peu (la page se recharge), puis Shopify met la commande en attente ; rien payé → réessayer ou revenir à la caisse.
     */
    public function paiementRetour(Request $request, string $jeton)
    {
        $s = ShopifySession::where('sorte', 'paiement')->where('jeton', $jeton)->first();
        if (! $s) {
            return response()->view('shopify.message', ['message' => 'Paiement introuvable.'], 404);
        }
        $tx = \\App\\Models\\Transaction::where('payment_link_id', $s->payment_link_id)->latest('id')->first();
        // Mobile Money à valider depuis plus d'une minute et demie : la commande passe « en attente » chez Shopify.
        $attendre = $tx && $tx->status === 'pending' && $tx->created_at->lt(now()->subSeconds(90));
        ShopifyPaiements::suivre($s, 'retour', $attendre);
        $s->refresh();
        if ($s->suite_url && in_array($s->statut, ['resolue', 'en_attente', 'rejetee'], true)) {
            return redirect()->away($s->suite_url);
        }
        if ($tx && $tx->status === 'pending') {
            return response()->view('shopify.message', [
                'titre'    => 'Validez le paiement sur votre téléphone',
                'message'  => 'Tchin attend la confirmation de votre opérateur. Cette page se met à jour toute seule.',
                'boutique' => $s->boutique,
                'recharger' => 5,
            ]);
        }

        return response()->view('shopify.message', [
            'titre'    => 'Le paiement n’est pas terminé',
            'message'  => 'Vous pouvez réessayer, ou revenir à la caisse pour choisir un autre moyen de paiement.',
            'boutique' => $s->boutique,
            'actions'  => [['Réessayer', $s->paymentLink?->url()], ['Revenir à la caisse', $s->annuler_url]],
        ]);
    }
}
"""
p.write_text(t, encoding='utf-8')
print('ok')
