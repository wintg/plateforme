# AideTchin (4 nov. 2026) : une page dont le TITRE contient un mot de la question (« Shopify », « WooCommerce »…) passe
# devant les pages qui ne font que répéter les mots courants ; 6 pages lues au lieu de 4 avant le tri des passages.
from pathlib import Path

f = Path('/home/admin/domains/tchin.tech/tchin_app/app/Services/AideTchin.php')
t = f.read_text(encoding='utf-8')
if '$bonusTitre' in t:
    print('déjà fait')
    raise SystemExit
avant = "->orderByDesc('score')->take(4)->get();"
assert t.count(avant) == 1
t = t.replace(avant, "->orderByDesc('score')->take(6)->get();")
avant = """            foreach ($res as $r) {
                // Les sections de la ressource, notées par les mots de la question qu'elles contiennent."""
assert t.count(avant) == 1
t = t.replace(avant, """            foreach ($res as $r) {
                // Un mot de la question dans le titre de la page (sauf « tchin ») : la page est celle du sujet.
                $titreBas = Str::lower(Str::ascii((string) $r->titre));
                $bonusTitre = 5 * count(array_filter($mots, fn ($m) => $m !== 'tchin' && str_contains($titreBas, rtrim($m, 's'))));
                // Les sections de la ressource, notées par les mots de la question qu'elles contiennent.""")
avant = "'pertinence' => $x['n'] + (float) $r->score];"
assert t.count(avant) == 1
t = t.replace(avant, "'pertinence' => $x['n'] + (float) $r->score + $bonusTitre];")
avant = "->filter(fn ($x) => $x['n'] > 0 && mb_strlen($x['s']) > 40)->sortByDesc('n')->take(2);"
assert t.count(avant) == 1
f.write_text(t, encoding='utf-8')
print('ok')
