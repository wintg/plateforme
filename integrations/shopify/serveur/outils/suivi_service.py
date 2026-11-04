# Shopify (4 nov. 2026) : relances par e-mail, annulation des commandes jamais payées, « payée après annulation ».
# Lancé en local sur la copie de App\Services\Shopify, puis le fichier est envoyé au serveur.
from pathlib import Path
import sys

p = Path(sys.argv[1] if len(sys.argv) > 1 else 'app/Services/Shopify.php')
t = p.read_text(encoding='utf-8')
if 'function relancer(' in t:
    print('déjà fait')
    raise SystemExit

old = "use App\\Models\\PaymentLink;\n"
assert t.count(old) == 1
t = t.replace(old, "use App\\Mail\\ShopifyRappel;\nuse App\\Models\\PaymentLink;\n")
old = "use Illuminate\\Support\\Facades\\Log;\n"
assert t.count(old) == 1
t = t.replace(old, "use Illuminate\\Support\\Facades\\Log;\nuse Illuminate\\Support\\Facades\\Mail;\n")

old = """            $gid = 'gid://shopify/Order/'.$c->commande_id;
            $essai = (bool) $o['test'] || $b->developpement;"""
assert t.count(old) == 1
t = t.replace(old, """            $gid = 'gid://shopify/Order/'.$c->commande_id;
            if ($o['cancelledAt']) {
                // Payée alors que la commande était annulée (l'argent est sur le solde du marchand) : à lui de voir.
                $c->forceFill(['erreur' => 'Payée après l’annulation : rouvrez la commande ou remboursez le client.'])->save();
                self::graphql($b, 'mutation($id: ID!, $tags: [String!]!) { tagsAdd(id: $id, tags: $tags) { userErrors { message } } }', ['id' => $gid, 'tags' => ['Tchin payée après annulation']]);
                Log::warning('Shopify : commande '.$c->nom.' de '.$b->domaine.' payée après son annulation.');

                return 'payée après annulation';
            }
            $essai = (bool) $o['test'] || $b->developpement;""")

ajout = Path(__file__).with_name('suivi_service.php.txt').read_text(encoding='utf-8')
fin = t.rstrip()
assert fin.endswith('}')
t = fin[:-1].rstrip() + "\n" + ajout
p.write_text(t, encoding='utf-8')
print('ok')
