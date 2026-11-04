# Shopify (4 nov. 2026) : l'app officielle (paiements) dans App\Services\Shopify : connue parmi les apps (sorte
# « paiements »), ses autorisations, et l'API « payments_apps ».
from pathlib import Path
import sys

p = Path(sys.argv[1] if len(sys.argv) > 1 else 'app/Services/Shopify.php')
t = p.read_text(encoding='utf-8')
if "'sorte' => 'paiements'" in t or 'payments_apps' in t:
    print('déjà fait')
    raise SystemExit


def remplacer(avant, apres):
    global t
    assert t.count(avant) == 1, avant[:70]
    t = t.replace(avant, apres)


remplacer("""            $apps[$a->client_id] = ['client_id' => $a->client_id, 'secret' => (string) $a->client_secret];""",
          """            $apps[$a->client_id] = ['client_id' => $a->client_id, 'secret' => (string) $a->client_secret, 'sorte' => 'attente'];""")
remplacer("""        if ($id !== '' && $secret !== '' && ! isset($apps[$id])) {
            $apps[$id] = ['client_id' => $id, 'secret' => $secret];
        }

        return array_values($apps);""", """        if ($id !== '' && $secret !== '' && ! isset($apps[$id])) {
            $apps[$id] = ['client_id' => $id, 'secret' => $secret, 'sorte' => 'attente'];
        }
        // L'app officielle de la caisse (Payments Partner), quand Shopify l'aura acceptée.
        if (($p = ShopifyPaiements::app()) && ! isset($apps[$p['client_id']])) {
            $apps[$p['client_id']] = $p;
        }

        return array_values($apps);""")
remplacer("""            'scope'        => self::PORTEES,""", """            'scope'        => ($app['sorte'] ?? 'attente') === 'paiements' ? ShopifyPaiements::PORTEES : self::PORTEES,""")
remplacer("""    /** Un appel GraphQL à l'API Admin de la boutique. Rend ['data' => …] ou ['erreur' => '…']. */
    public static function graphql(ShopifyBoutique $b, string $requete, array $variables = []): array""",
          """    /** Un appel GraphQL à l'API Admin de la boutique (ou « payments_apps »). Rend ['data' => …] ou ['erreur' => '…']. */
    public static function graphql(ShopifyBoutique $b, string $requete, array $variables = [], string $api = 'admin'): array""")
remplacer("""            ->post('https://'.$b->domaine.'/admin/api/'.self::VERSION.'/graphql.json', ['query' => $requete, 'variables' => (object) $variables]);""",
          """            ->post('https://'.$b->domaine.'/'.($api === 'payments_apps' ? 'payments_apps' : 'admin').'/api/'.self::VERSION.'/graphql.json', ['query' => $requete, 'variables' => (object) $variables]);""")
p.write_text(t, encoding='utf-8')
print('ok')
