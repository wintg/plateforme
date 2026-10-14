# Mise en production sur le VPS Hostinger (AlmaLinux)

Architecture : `Internet → Caddy (HTTPS auto) → app Next.js → PostgreSQL`, le tout dans Docker Compose sur le VPS.
Chaque push sur `main` déclenche la CI, puis le déploiement automatique via GitHub Actions (SSH).

## 0. Avant de commencer

- Un **nom de domaine** (ex : `letou.africa`). Dans la zone DNS, crée un enregistrement **A** `@` et un **A** `www` pointant vers l'IP du VPS.
- Les **clés API** : Anthropic (console.anthropic.com), OpenAI (platform.openai.com), Gemini (aistudio.google.com). Mets une limite de dépense mensuelle sur chaque compte.
- Un compte marchand **CinetPay** (cinetpay.com) : récupère `API KEY` et `SITE ID`.
- Dans le panneau Hostinger : vérifie que le pare-feu du VPS autorise les ports **22, 80 et 443**.

## 1. Préparer le serveur (une seule fois)

Connecte-toi en SSH en root (depuis ton PC : `ssh root@IP_DU_VPS`), puis :

```bash
curl -fsSL https://raw.githubusercontent.com/wintg/l-tou/main/deploy/setup-almalinux.sh -o setup.sh
bash setup.sh
```

> Si le repo est privé, `curl` ne marchera pas : copie le fichier `deploy/setup-almalinux.sh` sur le serveur (`scp`) et lance-le.

Le script installe Docker, ouvre le pare-feu, crée l'utilisateur `letou`, le dossier `/opt/wintg-letou-reunion/l-tou` et un swap de 2 Go.

## 2. Clés SSH

Sur **ton PC**, génère une clé dédiée au déploiement :

```bash
ssh-keygen -t ed25519 -C "github-actions-letou" -f letou_deploy
```

- Le contenu de `letou_deploy.pub` → à ajouter sur le VPS dans `/home/deploy/.ssh/authorized_keys`
- Le contenu de `letou_deploy` (clé **privée**) → à mettre dans GitHub (étape 4). Ne la partage jamais ailleurs.

Si le repo GitHub est **privé**, le VPS doit aussi pouvoir le cloner. En tant que `deploy` :

```bash
su - deploy
ssh-keygen -t ed25519 -C "vps-letou" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

Ajoute cette clé publique dans GitHub : **repo → Settings → Deploy keys → Add deploy key** (lecture seule).

## 3. Premier déploiement (manuel)

Toujours en tant que `deploy` :

```bash
cd /opt/wintg-letou-reunion/l-tou
git clone git@github.com:wintg/l-tou.git .
cp .env.example .env
nano .env
```

Dans `.env`, renseigne au minimum :

| Variable | Valeur |
|---|---|
| `DOMAIN` | `letou.africa` (sans https) |
| `APP_URL` | `https://letou.africa` |
| `POSTGRES_PASSWORD` | un mot de passe long et aléatoire (`openssl rand -hex 24`) |
| `ANTHROPIC_API_KEY` / `OPENAI_API_KEY` / `GEMINI_API_KEY` | tes clés |
| `CINETPAY_API_KEY` / `CINETPAY_SITE_ID` | tes identifiants CinetPay |
| `ALLOW_MOCK_PAYMENTS` | `false` (**obligatoire en prod**) |

Supprime la ligne `DATABASE_URL` : en prod, elle est construite automatiquement par `docker-compose.yml`.

Puis :

```bash
docker compose up -d --build
docker compose ps          # tout doit être "running" (migrate : "exited (0)")
docker compose logs -f app # logs de l'application (Ctrl+C pour quitter)
```

Ouvre `https://ton-domaine` : le certificat HTTPS est obtenu automatiquement en quelques secondes.

## 4. Déploiement automatique (GitHub Actions)

Dans GitHub : **repo → Settings → Secrets and variables → Actions → New repository secret** :

| Secret | Valeur |
|---|---|
| `VPS_HOST` | IP du VPS |
| `VPS_USER` | `letou` |
| `VPS_SSH_KEY` | clé **privée** générée sur le VPS par `letou` (`~/.ssh/gha_deploy`), dont la clé publique est dans `~/.ssh/authorized_keys` |
| `VPS_APP_DIR` | (optionnel) dossier du projet, `/opt/wintg-letou-reunion/l-tou` par défaut |
| `VPS_PORT` | (optionnel) port SSH si différent de 22 |

Crée aussi un environnement **production** (Settings → Environments) : tu peux y exiger ton approbation avant chaque déploiement.

Désormais : merge sur `main` → CI (lint, types, build) → déploiement automatique. Tu peux aussi le lancer à la main depuis l'onglet **Actions → Déploiement → Run workflow** (en choisissant la branche à déployer).

Garde-fous du déploiement : il s'arrête avec un message clair si Docker n'est pas installé, si le `.env` est absent, ou s'il reste des modifications non commitées dans le dossier du serveur (pour ne jamais écraser le travail fait sur place).

## 5. Configurer CinetPay

Dans ton espace marchand CinetPay, les URLs sont envoyées automatiquement à chaque paiement :

- Notification (webhook) : `https://ton-domaine/api/payments/cinetpay/notify`
- Retour : `https://ton-domaine/api/payments/cinetpay/return`

Teste d'abord avec un petit montant (pack Découverte à 1 000 FCFA) et vérifie que les crédits arrivent.

## Opérations courantes

```bash
cd /opt/wintg-letou-reunion/l-tou
docker compose logs -f app                        # logs
docker compose restart app                        # redémarrer l'app
docker compose run --rm migrate node scripts/add-credits.mjs email@x.com 1000   # offrir des crédits

# Sauvegarde de la base (à automatiser avec cron + copie hors du serveur)
docker compose exec -T db pg_dump -U letou letou | gzip > backup-$(date +%F).sql.gz
# Restauration
gunzip -c backup-AAAA-MM-JJ.sql.gz | docker compose exec -T db psql -U letou letou
```

## Recommandé avant l'ouverture au public

- [ ] Domaine séparé pour les sites publiés (ex : `sites.letou.africa`), à ajouter dans `Caddyfile` + `SITES_URL`
- [ ] Sauvegardes quotidiennes automatiques de la base, copiées hors du VPS
- [ ] Limites de dépense sur les 3 comptes d'API IA
- [ ] Vérifier les prix des modèles dans `src/lib/ai/models.ts`
- [ ] Pages légales : CGU, politique de confidentialité (données personnelles : lois des 5 pays + APDP/CDP), mentions légales
- [ ] Récupération de mot de passe par e-mail (non incluse dans le MVP)
