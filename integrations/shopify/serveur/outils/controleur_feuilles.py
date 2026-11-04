# Shopify (4 nov. 2026, demandé) : tout se fait dans la page API (onglet Shopify, feuilles) : /shopify y renvoie ;
# relier, régler, délier répondent en JSON aux feuilles ; la demande vérifie que la boutique existe chez Shopify.
from pathlib import Path
import sys

p = Path(sys.argv[1] if len(sys.argv) > 1 else 'app/Http/Controllers/ShopifyController.php')
t = p.read_bytes().decode('utf-8').replace('\r\n', '\n')
if 'function feuille(' in t or "route('api', ['onglet' => 'shopify'" in t:
    print('déjà fait')
    raise SystemExit

debut = t.index("    public function page(Request $request)\n")
fin = t.index("    /**\n     * Un marchand demande l'app Tchin de sa boutique")
nouveau = '''    /** L'ancienne page Shopify : tout est dans la page API, onglet Shopify (et la feuille « relier »). */
    public function page(Request $request)
    {
        $jeton = (string) $request->query('relier', '');

        return redirect()->route('api', $jeton !== '' ? ['onglet' => 'shopify', 'relier' => $jeton] : ['onglet' => 'shopify']);
    }

    /** Une réponse aux feuilles de la page API : JSON (ok, message, et où aller si besoin). */
    private static function json(bool $ok, string $message, int $code = 200, array $plus = [])
    {
        return response()->json(['ok' => $ok, 'message' => $message] + $plus, $code);
    }

    public function relier(Request $request)
    {
        $data = $request->validate(['jeton' => 'required|string|size:48', 'app' => 'required|integer']);
        $u = $request->user();
        $app = ApiApp::where('id', $data['app'])->where('user_id', $u->id)->first();
        $b = ShopifyBoutique::where('liaison', $data['jeton'])->where('liaison_expire', '>', now())->whereNull('user_id')->first();
        if (! $app || ! $b) {
            return self::json(false, 'Ce lien a expiré : rouvrez l’app Tchin depuis votre administration Shopify.', 422);
        }
        $b->forceFill(['user_id' => $u->id, 'api_app_id' => $app->id, 'liaison' => null, 'liaison_expire' => null])->save();
        if ($b->sorte === 'paiements') {
            if (! ShopifyPaiements::configurer($b->refresh())) {
                return self::json(false, 'Boutique reliée, mais Shopify n’a pas encore accepté l’activation : rouvrez l’app Tchin depuis Shopify.', 422);
            }

            return self::json(true, 'Boutique reliée : activez Tchin dans vos réglages de paiement Shopify.', 200, ['aller' => ShopifyPaiements::pageShopify($b)]);
        }

        return self::json(true, 'La boutique '.($b->nom ?: $b->domaine).' est reliée à votre compte.');
    }

    public function reglages(Request $request, ShopifyBoutique $boutique)
    {
        abort_unless((int) $boutique->user_id === (int) $request->user()->id, 404);
        $data = $request->validate([
            'app'       => 'required|integer',
            'mode'      => 'required|in:test,live',
            'nom_moyen' => 'required|string|min:2|max:80',
            'relance'   => 'required|boolean',
            'annuler'   => 'required|in:0,24,48,72,168',
        ]);
        $app = ApiApp::where('id', $data['app'])->where('user_id', $request->user()->id)->first();
        if (! $app) {
            return self::json(false, 'Application introuvable.', 422);
        }
        $boutique->forceFill(['api_app_id' => $app->id, 'mode' => $data['mode'], 'nom_moyen' => trim(strip_tags($data['nom_moyen'])),
            'relance' => (bool) $data['relance'], 'annuler_apres' => (int) $data['annuler']])->save();

        return self::json(true, 'Réglages enregistrés.');
    }

    public function retirer(Request $request, ShopifyBoutique $boutique)
    {
        abort_unless((int) $boutique->user_id === (int) $request->user()->id, 404);
        $boutique->forceFill(['user_id' => null, 'api_app_id' => null])->save();

        return self::json(true, 'La boutique n’est plus reliée à votre compte. Désinstallez aussi l’app Tchin dans Shopify.');
    }

    /** La boutique existe-t-elle chez Shopify ? (« Store unavailable » = non ; sans réponse, on ne bloque pas.) */
    private static function boutiqueExiste(string $domaine): bool
    {
        try {
            $r = \\Illuminate\\Support\\Facades\\Http::timeout(8)->withoutRedirecting()->get('https://'.$domaine.'/');
        } catch (\\Throwable) {
            return true;
        }

        return ! ($r->status() === 404 && str_contains(Str::lower($r->body()), 'unavailable'));
    }

'''
t = t[:debut] + nouveau + t[fin:]

avant = """        $app = ApiApp::where('id', (int) $request->input('app'))->where('user_id', $u->id)->first();
        if (! $app) {
            return $repondre(false, 'Choisissez l’application Tchin qui recevra les paiements.', 422);
        }"""
assert t.count(avant) == 1
t = t.replace(avant, avant + """
        if (! self::boutiqueExiste($domaine)) {
            return $repondre(false, 'Cette boutique n’existe pas chez Shopify : vérifiez l’adresse dans Shopify › Réglages › Domaines.', 422);
        }""")
p.write_bytes(t.encode('utf-8'))
print('ok')
