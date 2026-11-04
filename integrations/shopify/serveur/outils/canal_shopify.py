# Shopify (4 nov. 2026, demandé) : les paiements des commandes Shopify (liens de genre « shopify ») se voient dans les
# transactions (titre de la commande, logo Shopify, « Canal : Shopify ») et Letou peut les compter (mes_transactions,
# filtre canal = shopify ; chaque ligne porte canal).
from pathlib import Path
import re

app = Path('/home/admin/domains/tchin.tech/tchin_app')


def maj(rel, rempl):
    p = app / rel
    t = p.read_text(encoding='utf-8')
    for a, b in rempl:
        if b in t:
            continue
        assert t.count(a) == 1, (rel, a[:70])
        t = t.replace(a, b)
    p.write_text(t, encoding='utf-8')


maj('app/Support/AffichageTransaction.php', [
    ("""        $moment = $tx->created_at->fuseau()->locale('fr');""",
     """        // Une commande Shopify (4 nov. 2026) : son titre, le logo Shopify en pastille, « Shopify » dans le détail.
        if ($tx->paymentLink?->kind === 'shopify') {
            $titre = $tx->paymentLink->title;
            $a['pastille'] = asset('images/integrations/shopify.jpg');
            $a['pInitiale'] = null;
            $a['canal'] = 'Shopify';
        }

        $moment = $tx->created_at->fuseau()->locale('fr');"""),
    ("""            'Moyen'      => $tx->method_name,""", """            'Canal'      => $a['canal'] ?? null,
            'Moyen'      => $tx->method_name,"""),
])

maj('app/Services/ReleveTransactions.php', [
    ("""            ->when(preg_match('/^[A-Z]{2}$/', $pays), fn ($q) => $q->where('country', $pays))""",
     """            ->when(preg_match('/^[A-Z]{2}$/', $pays), fn ($q) => $q->where('country', $pays))
            ->when(($a['canal'] ?? '') === 'shopify', fn ($q) => $q->whereHas('paymentLink', fn ($l) => $l->where('kind', 'shopify')))"""),
    ("""            'operation'   => $a['titre'],""", """            'operation'   => $a['titre'],
            'canal'       => $a['canal'] ?? null,"""),
])

maj('app/Services/OutilsMarchand.php', [
    ("""                    .'Filtres : genre, sens (entrees/sorties), statut, pays, période (AAAA-MM-JJ), mode (reel par défaut, test, tous). Rend aussi les totaux du filtre (entrées, sorties, frais). Page par page (25 par défaut, 100 au plus).',""",
     """                    .'Filtres : genre, sens (entrees/sorties), statut, pays, canal (shopify : les paiements des commandes Shopify), période (AAAA-MM-JJ), mode (reel par défaut, test, tous). Rend aussi les totaux du filtre (entrées, sorties, frais). Page par page (25 par défaut, 100 au plus). Chaque ligne d’une commande Shopify porte canal = Shopify.',"""),
    ("""                    'pays' => ['type' => 'string', 'description' => 'TG, BJ ou BF.'],
                    'du' => ['type' => 'string', 'description' => 'Premier jour (AAAA-MM-JJ).'], 'au' => ['type' => 'string', 'description' => 'Dernier jour inclus (AAAA-MM-JJ).'],
                    'mode' => $mode, 'limite' =>""",
     """                    'pays' => ['type' => 'string', 'description' => 'TG, BJ ou BF.'],
                    'canal' => ['type' => 'string', 'enum' => ['shopify'], 'description' => 'shopify : seulement les paiements des commandes des boutiques Shopify.'],
                    'du' => ['type' => 'string', 'description' => 'Premier jour (AAAA-MM-JJ).'], 'au' => ['type' => 'string', 'description' => 'Dernier jour inclus (AAAA-MM-JJ).'],
                    'mode' => $mode, 'limite' =>"""),
])

# Le genre du lien doit être chargé avec la transaction.
n = 0
for f in list((app / 'app').rglob('*.php')) + list((app / 'resources/views').rglob('*.php')):
    t = f.read_text(encoding='utf-8')
    if 'paymentLink:id,title,logo' in t:
        t2 = re.sub(r"paymentLink:id,title,logo(?!,kind)\b", 'paymentLink:id,title,logo,kind', t)
        t2 = t2.replace('paymentLink:id,token,title,logo\'', 'paymentLink:id,token,title,logo,kind\'')
        if t2 != t:
            f.write_text(t2, encoding='utf-8')
            n += 1
            print('genre chargé :', f.relative_to(app))
print('ok', n)
