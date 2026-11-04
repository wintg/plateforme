# Shopify (4 nov. 2026) : jetons d'accès qui expirent (1 heure) et leur renouvellement.
import pathlib

racine = pathlib.Path(__file__).resolve().parent.parent


def remplacer(texte, avant, apres):
    assert texte.count(avant) == 1, avant[:80]
    return texte.replace(avant, apres)


p = racine / 'app/Services/Shopify.php'
s = p.read_text(encoding='utf-8')

s = remplacer(s, """    /** Échange le code de l'installation contre le jeton d'accès (hors ligne) de la boutique. */
    public static function echangerCode(string $domaine, string $code, array $app): ?array
    {
        $r = Http::timeout(15)->asJson()->post('https://'.$domaine.'/admin/oauth/access_token', [
            'client_id'     => $app['client_id'],
            'client_secret' => $app['secret'],
            'code'          => $code,
        ]);
        if (! $r->successful() || ! is_string($r->json('access_token'))) {
            Log::warning('Shopify : échange du code refusé pour '.$domaine.' ('.$r->status().')');

            return null;
        }

        return ['jeton' => $r->json('access_token'), 'portees' => (string) $r->json('scope')];
    }""", """    /**
     * Échange le code de l'installation contre un jeton d'accès hors ligne QUI EXPIRE (Shopify n'accepte plus les
     * autres depuis déc. 2025) : 1 heure, avec un jeton de renouvellement de 90 jours.
     */
    public static function echangerCode(string $domaine, string $code, array $app): ?array
    {
        $r = Http::timeout(15)->asJson()->post('https://'.$domaine.'/admin/oauth/access_token', [
            'client_id'     => $app['client_id'],
            'client_secret' => $app['secret'],
            'code'          => $code,
            'expiring'      => 1,
        ]);
        if (! $r->successful() || ! is_string($r->json('access_token'))) {
            Log::warning('Shopify : échange du code refusé pour '.$domaine.' ('.$r->status().')');

            return null;
        }

        return self::champsJeton((array) $r->json()) + ['portees' => (string) $r->json('scope')];
    }

    /** Les colonnes de la boutique tirées d'une réponse de jeton de Shopify. */
    private static function champsJeton(array $j): array
    {
        return [
            'jeton_acces'           => (string) $j['access_token'],
            'jeton_expire'          => isset($j['expires_in']) ? now()->addSeconds((int) $j['expires_in']) : null,
            'jeton_renouvellement'  => isset($j['refresh_token']) ? (string) $j['refresh_token'] : null,
            'renouvellement_expire' => isset($j['refresh_token_expires_in']) ? now()->addSeconds((int) $j['refresh_token_expires_in']) : null,
        ];
    }

    /**
     * Le jeton d'accès valable de la boutique : renouvelé s'il expire dans moins de 5 minutes (ou si $forcer), un seul
     * renouvellement à la fois (chacun retire le précédent). Le renouvellement refusé : le marchand rouvrira l'app.
     */
    public static function jeton(ShopifyBoutique $b, bool $forcer = false): ?string
    {
        if (! $b->jeton_acces) {
            return null;
        }
        if (! $forcer && (! $b->jeton_expire || $b->jeton_expire->gt(now()->addMinutes(5)))) {
            return $b->jeton_acces;
        }
        if (! $b->jeton_renouvellement) {
            return $b->jeton_expire && $b->jeton_expire->isFuture() ? $b->jeton_acces : null;
        }
        $verrou = Cache::lock('shopify-jeton-'.$b->id, 20);
        if (! $verrou->block(15)) {
            $b->refresh();

            return $b->jeton_acces;
        }
        try {
            $b->refresh();
            if (! $forcer && $b->jeton_expire && $b->jeton_expire->gt(now()->addMinutes(5))) {
                return $b->jeton_acces; // renouvelé entre-temps par un autre appel
            }
            $app = self::app($b->client_id, $b->domaine);
            if (! $app) {
                return null;
            }
            $r = Http::timeout(15)->asForm()->post('https://'.$b->domaine.'/admin/oauth/access_token', [
                'client_id'     => $app['client_id'],
                'client_secret' => $app['secret'],
                'grant_type'    => 'refresh_token',
                'refresh_token' => $b->jeton_renouvellement,
            ]);
            if (! $r->successful() || ! is_string($r->json('access_token'))) {
                Log::warning('Shopify : renouvellement du jeton refusé pour '.$b->domaine.' ('.$r->status().')');
                if (in_array($r->status(), [400, 401, 403], true)) {
                    $b->forceFill(['jeton_acces' => null, 'jeton_expire' => null, 'jeton_renouvellement' => null, 'renouvellement_expire' => null])->save();
                }

                return null;
            }
            $b->forceFill(self::champsJeton((array) $r->json()))->save();

            return $b->jeton_acces;
        } finally {
            $verrou->release();
        }
    }

    /** L'app d'un client_id (celle qui a installé une boutique). */
    public static function app(?string $clientId, ?string $domaine): ?array
    {
        foreach (self::apps($domaine) as $a) {
            if ($clientId && hash_equals($a['client_id'], (string) $clientId)) {
                return $a;
            }
        }

        return null;
    }""")

s = remplacer(s, """        if (! $b->jeton_acces) {
            return ['erreur' => 'Boutique non installée.'];
        }
        $r = Http::timeout(20)->withHeaders(['X-Shopify-Access-Token' => $b->jeton_acces])->asJson()""", """        $jeton = self::jeton($b);
        if (! $jeton) {
            return ['erreur' => 'Boutique non installée (ou accès à renouveler : rouvrez l’app Tchin dans Shopify).'];
        }
        $r = Http::timeout(20)->withHeaders(['X-Shopify-Access-Token' => $jeton])->asJson()""")
p.write_text(s, encoding='utf-8', newline='\n')

p = racine / 'app/Http/Controllers/ShopifyController.php'
c = p.read_text(encoding='utf-8')
c = remplacer(c, """        $b->forceFill(['client_id' => $app['client_id'], 'jeton_acces' => $acces['jeton'], 'portees' => $acces['portees'], 'installee_le' => now(), 'desinstallee_le' => null])->save();""",
              """        $b->forceFill(['client_id' => $app['client_id'], 'installee_le' => now(), 'desinstallee_le' => null] + $acces)->save();""")
c = remplacer(c, """                    $b->forceFill(['jeton_acces' => null, 'desinstallee_le' => now()])->save();""",
              """                    $b->forceFill(['jeton_acces' => null, 'jeton_expire' => null, 'jeton_renouvellement' => null, 'renouvellement_expire' => null, 'desinstallee_le' => now()])->save();""")
p.write_text(c, encoding='utf-8', newline='\n')

p = racine / 'app/Models/ShopifyBoutique.php'
m = p.read_text(encoding='utf-8')
m = remplacer(m, "'jeton_acces', 'portees',", "'jeton_acces', 'jeton_expire', 'jeton_renouvellement', 'renouvellement_expire', 'portees',")
m = remplacer(m, """        'jeton_acces'     => 'encrypted',""", """        'jeton_acces'     => 'encrypted',
        'jeton_renouvellement'  => 'encrypted',
        'jeton_expire'          => 'datetime',
        'renouvellement_expire' => 'datetime',""")
m = remplacer(m, "protected $hidden = ['jeton_acces', 'liaison'];", "protected $hidden = ['jeton_acces', 'jeton_renouvellement', 'liaison'];")
p.write_text(m, encoding='utf-8', newline='\n')
print('ok')
