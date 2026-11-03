# Plateforme Wintg

Dépôt privé qui réunit les produits Wintg et leurs kits de marque.

| Dossier | Produit | Site |
|---|---|---|
| `letou/` | letou, l'IA qui crée des sites web (Next.js) | https://lètou.dev |
| `tchin/` | Tchin, paiement Mobile Money et crypto (Laravel) | https://tchin.tech |
| `wintg/` | Site vitrine de Wintg (PHP) | https://wintg.group |
| `kits/` | Kits de marque Wintg v1.5, Tchin v1.0, letou v2.0 | |
| `doc/` | La documentation des API (Tchin), le playground en dépend | https://doc.wintg.group |
| `integrations/woocommerce/` | Le module Tchin pour WooCommerce et le thème de la boutique de démonstration | https://woo.tchin.tech |

**letou** se met en ligne tout seul à chaque push sur `main` (voir `.github/workflows/letou.yml`).
Tchin et wintg.group se mettent en ligne depuis le PC.

Les secrets (`.env`, clés, bases de données, fichiers des clients) ne sont jamais dans ce dépôt : ils restent sur le serveur.
L'historique de letou vient du dépôt `wintg/l-tou`, qui n'est plus mis à jour : on travaille ici.
