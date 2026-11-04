# Shopify (4 nov. 2026) : plusieurs apps (publique + une personnalisée par marchand) dans le service et le contrôleur.
import pathlib

racine = pathlib.Path(__file__).resolve().parent.parent

p = racine / 'app/Services/Shopify.php'
s = p.read_text(encoding='utf-8')
a = s[s.index("    public static function idClient(): string"):s.index("    /** Un domaine de boutique valable")]
b = '''    /**
     * Les apps qui peuvent servir une boutique (4 nov. 2026) : d'abord celles qui lui sont réservées (une app
     * « personnalisée » par marchand), puis celles pour toutes (l'app publique « Tchin » de .env, et celles de la
     * table sans boutique). Chacune : ['client_id' => ..., 'secret' => ...].
     */
    public static function apps(?string $domaine): array
    {
        $apps = [];
        $q = ShopifyApp::query()->where(fn ($w) => $w->whereNull('domaine')->when($domaine, fn ($x) => $x->orWhere('domaine', $domaine)));
        foreach ($q->orderByRaw('domaine is null')->orderBy('id')->get() as $a) {
            $apps[$a->client_id] = ['client_id' => $a->client_id, 'secret' => (string) $a->client_secret];
        }
        $id = (string) config('services.shopify.client_id');
        $secret = (string) config('services.shopify.client_secret');
        if ($id !== '' && $secret !== '' && ! isset($apps[$id])) {
            $apps[$id] = ['client_id' => $id, 'secret' => $secret];
        }

        return array_values($apps);
    }

    /** Au moins une app est déclarée (clés de l'app publique dans .env, ou apps personnalisées en base). */
    public static function prete(): bool
    {
        return (string) config('services.shopify.client_id') !== '' || ShopifyApp::exists();
    }

'''
s = s.replace(a, b)

avant = """    public static function urlAutorisation(string $domaine, string $etat): string
    {
        return 'https://'.$domaine.'/admin/oauth/authorize?'.http_build_query([
            'client_id'    => self::idClient(),"""
assert s.count(avant) == 1
s = s.replace(avant, """    public static function urlAutorisation(string $domaine, string $etat, array $app): string
    {
        return 'https://'.$domaine.'/admin/oauth/authorize?'.http_build_query([
            'client_id'    => $app['client_id'],""")

a = s[s.index("    /** La signature d'une adresse envoyée par Shopify"):s.index("    /** Échange le code de l'installation")]
b = '''    /**
     * La signature d'une adresse envoyée par Shopify (installation, ouverture de l'app) : HMAC-SHA256 hex des
     * paramètres triés, avec la clé secrète de l'une des apps de la boutique. Rend cette app, ou null.
     */
    public static function adresseSignee(array $requete): ?array
    {
        $hmac = Str::lower((string) ($requete['hmac'] ?? ''));
        $ts = (int) ($requete['timestamp'] ?? 0);
        if ($hmac === '' || abs(time() - $ts) >= 86400) {
            return null;
        }
        unset($requete['hmac'], $requete['signature']);
        ksort($requete);
        $morceaux = [];
        foreach ($requete as $k => $v) {
            $morceaux[] = $k.'='.(is_array($v) ? '["'.implode('", "', $v).'"]' : $v);
        }
        $message = implode('&', $morceaux);
        foreach (self::apps(self::domaine($requete['shop'] ?? null)) as $a) {
            if (hash_equals(hash_hmac('sha256', $message, $a['secret']), $hmac)) {
                return $a;
            }
        }

        return null;
    }

    /** La signature d'un webhook de Shopify : HMAC-SHA256 en base64 du corps brut. Rend l'app qui l'a signé, ou null. */
    public static function webhookSigne(string $corps, ?string $entete, ?string $domaine): ?array
    {
        if (! $entete) {
            return null;
        }
        foreach (self::apps($domaine) as $a) {
            if (hash_equals(base64_encode(hash_hmac('sha256', $corps, $a['secret'], true)), $entete)) {
                return $a;
            }
        }

        return null;
    }

'''
s = s.replace(a, b)

avant = """    public static function echangerCode(string $domaine, string $code): ?array
    {
        $r = Http::timeout(15)->asJson()->post('https://'.$domaine.'/admin/oauth/access_token', [
            'client_id'     => self::idClient(),
            'client_secret' => self::secret(),"""
assert s.count(avant) == 1
s = s.replace(avant, """    public static function echangerCode(string $domaine, string $code, array $app): ?array
    {
        $r = Http::timeout(15)->asJson()->post('https://'.$domaine.'/admin/oauth/access_token', [
            'client_id'     => $app['client_id'],
            'client_secret' => $app['secret'],""")
s = s.replace("use App\\Models\\PaymentLink;\n", "use App\\Models\\PaymentLink;\nuse App\\Models\\ShopifyApp;\n")
assert 'idClient' not in s and 'self::secret()' not in s
p.write_text(s, encoding='utf-8', newline='\n')

p = racine / 'app/Http/Controllers/ShopifyController.php'
c = p.read_text(encoding='utf-8')
remplacements = [
("""        $domaine = Shopify::domaine($request->query('shop'));
        if (! Shopify::prete() || ! $domaine || ! Shopify::adresseSignee($request->query())) {
            abort(403);
        }
        $b = ShopifyBoutique::where('domaine', $domaine)->first();
        if (! $b || ! $b->jeton_acces || $b->desinstallee_le) {
            $etat = Str::random(40);
            $request->session()->put('shopify_etat', ['etat' => $etat, 'domaine' => $domaine]);

            return redirect()->away(Shopify::urlAutorisation($domaine, $etat));
        }""",
"""        $domaine = Shopify::domaine($request->query('shop'));
        $app = $domaine ? Shopify::adresseSignee($request->query()) : null;
        if (! $app) {
            abort(403);
        }
        $b = ShopifyBoutique::where('domaine', $domaine)->first();
        // Pas encore installée, désinstallée, ou installée par une autre app (nouvelle app du marchand) : l'autorisation.
        if (! $b || ! $b->jeton_acces || $b->desinstallee_le || ($b->client_id && $b->client_id !== $app['client_id'])) {
            $etat = Str::random(40);
            $request->session()->put('shopify_etat', ['etat' => $etat, 'domaine' => $domaine, 'client_id' => $app['client_id']]);

            return redirect()->away(Shopify::urlAutorisation($domaine, $etat, $app));
        }"""),
("""        if (! $domaine || ! is_array($attendu) || ! hash_equals((string) $attendu['etat'], (string) $request->query('state'))
            || $attendu['domaine'] !== $domaine || ! Shopify::adresseSignee($request->query())) {
            abort(403);
        }
        $acces = Shopify::echangerCode($domaine, (string) $request->query('code'));""",
"""        $app = $domaine ? Shopify::adresseSignee($request->query()) : null;
        if (! $app || ! is_array($attendu) || ! hash_equals((string) $attendu['etat'], (string) $request->query('state'))
            || $attendu['domaine'] !== $domaine || ($attendu['client_id'] ?? '') !== $app['client_id']) {
            abort(403);
        }
        $acces = Shopify::echangerCode($domaine, (string) $request->query('code'), $app);"""),
("""        $b->forceFill(['jeton_acces' => $acces['jeton'], 'portees' => $acces['portees'], 'installee_le' => now(), 'desinstallee_le' => null])->save();""",
"""        $b->forceFill(['client_id' => $app['client_id'], 'jeton_acces' => $acces['jeton'], 'portees' => $acces['portees'], 'installee_le' => now(), 'desinstallee_le' => null])->save();"""),
("""        $corps = $request->getContent();
        if (! Shopify::webhookSigne($corps, $request->header('X-Shopify-Hmac-Sha256'))) {
            return response('', 401);
        }
        $sujet = (string) $request->header('X-Shopify-Topic');
        $domaine = Shopify::domaine($request->header('X-Shopify-Shop-Domain'));""",
"""        $corps = $request->getContent();
        $domaine = Shopify::domaine($request->header('X-Shopify-Shop-Domain'));
        $app = Shopify::webhookSigne($corps, $request->header('X-Shopify-Hmac-Sha256'), $domaine);
        if (! $app) {
            return response('', 401);
        }
        $sujet = (string) $request->header('X-Shopify-Topic');"""),
("""            case 'app/uninstalled':
                $b?->forceFill(['jeton_acces' => null, 'desinstallee_le' => now()])->save();""",
"""            case 'app/uninstalled':
                // Seulement si c'est l'app qui a installé la boutique (une ancienne app désinstallée ne coupe rien).
                if ($b && (! $b->client_id || $b->client_id === $app['client_id'])) {
                    $b->forceFill(['jeton_acces' => null, 'desinstallee_le' => now()])->save();
                }"""),
]
for avant, apres in remplacements:
    assert c.count(avant) == 1, avant[:70]
    c = c.replace(avant, apres)
p.write_text(c, encoding='utf-8', newline='\n')

p = racine / 'app/Models/ShopifyBoutique.php'
m = p.read_text(encoding='utf-8')
m = m.replace("protected $fillable = ['domaine', 'user_id',", "protected $fillable = ['domaine', 'client_id', 'user_id',")
p.write_text(m, encoding='utf-8', newline='\n')
print('ok')
