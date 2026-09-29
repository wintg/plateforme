# Lètou

**Crée ton site web avec l'IA, en quelques minutes.** Plateforme SaaS (type Lovable / Emergent) pensée pour l'Afrique de l'Ouest francophone : Togo, Bénin, Burkina Faso, Sénégal et Côte d'Ivoire.

L'utilisateur décrit son activité en français, l'IA génère un site complet (HTML + Tailwind), il l'ajuste par la discussion puis le publie en un clic. Paiement en FCFA par mobile money.

## Fonctionnalités (MVP)

- Inscription / connexion (e-mail + mot de passe, sessions sécurisées), choix du pays parmi les 5 pays de lancement
- Génération de sites **en streaming** avec 3 fournisseurs d'IA : **Anthropic (Claude)**, **OpenAI (GPT)**, **Google (Gemini)**
- Éditeur : discussion à gauche, aperçu en direct à droite (ordinateur / mobile), vue du code
- Historique des versions et restauration
- Publication en un clic (`/p/<slug>`) avec badge « Créé avec Lètou », téléchargement du HTML
- **Crédits prépayés** (1 crédit = 1 FCFA), facturés selon les tokens réellement consommés
- Paiement mobile money via **CinetPay** (Flooz, T-Money, MTN, Orange, Moov, Wave, carte)
- Interface 100 % en français, responsive mobile

## Stack

| Couche | Choix |
|---|---|
| Framework | Next.js 16 (App Router) + TypeScript |
| UI | Tailwind CSS 4 |
| Base de données | PostgreSQL + Prisma 6 |
| IA | `@anthropic-ai/sdk`, `openai`, `@google/genai` |
| Paiement | CinetPay (API REST) |
| Déploiement | Docker Compose + Caddy (HTTPS auto) sur VPS AlmaLinux, via GitHub Actions |

## Démarrer en local

Prérequis : Node.js 22+, PostgreSQL 16+.

```bash
npm install
cp .env.example .env        # puis remplis DATABASE_URL (et au moins une clé API, ou AI_MOCK=true)
npx prisma migrate dev      # crée les tables
npm run dev                 # http://localhost:3000
```

Astuce : sans clé API, mets `AI_MOCK=true` et `ALLOW_MOCK_PAYMENTS=true` dans `.env` pour tester tout le parcours (modèle « démo » + paiements factices).

### Commandes utiles

| Commande | Rôle |
|---|---|
| `npm run dev` | Serveur de développement |
| `npm run lint` / `npm run typecheck` | Vérifications |
| `npm run build` | Build de production |
| `npm run db:migrate` | Nouvelle migration après modification de `prisma/schema.prisma` |
| `npm run db:studio` | Explorer la base de données dans le navigateur |
| `npm run credits:add -- email@x.com 1000` | Ajouter des crédits à un utilisateur |

## Structure

```
prisma/schema.prisma          Modèle de données (utilisateurs, projets, versions, crédits, paiements)
src/app/                      Pages et routes API (Next.js App Router)
  page.tsx                    Page d'accueil
  tableau-de-bord/            Liste des sites + création
  projets/[id]/               Éditeur
  credits/                    Achat de crédits + historique
  p/[slug]/                   Sites publiés (isolés par CSP sandbox)
  api/                        Auth, projets, génération (streaming), paiements, santé
src/lib/ai/                   Catalogue des modèles, fournisseurs, prompts, génération
src/lib/payments/             CinetPay + logique de crédit idempotente
src/components/               Composants UI (éditeur, formulaires...)
deploy/setup-almalinux.sh     Préparation du VPS
docs/DEPLOIEMENT.md           Guide de mise en production
```

## Modèle économique

- Pas d'abonnement (le mobile money ne gère pas bien le prélèvement récurrent) : **packs de crédits prépayés**.
- Coût d'une génération = tokens réels × prix du modèle × `USD_TO_XOF` × `CREDIT_MARGIN` (3 par défaut).
- Les modèles et leurs prix sont définis dans `src/lib/ai/models.ts` (à revérifier régulièrement sur les pages tarifs des fournisseurs).
- Les packs sont dans `src/lib/credits.ts`.

## Sécurité

- Mots de passe hachés (bcrypt), jetons de session stockés hachés (SHA-256), cookies `httpOnly` + `SameSite=Lax`
- Protection CSRF (JSON obligatoire + vérification de l'origine) et limitation des tentatives de connexion/inscription
- Le HTML généré par l'IA est isolé : iframe `sandbox` sans `allow-same-origin` dans l'éditeur, en-tête `Content-Security-Policy: sandbox` sur les sites publiés. En production, sers les sites publiés depuis un **domaine séparé** (`SITES_URL`).
- Webhook de paiement : le statut est toujours revérifié auprès de CinetPay, et le crédit est idempotent.

Mise en production : voir [docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md).
