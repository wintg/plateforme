# Plateforme Wintg

Dépôt commun des produits de **Wintg** (entreprise togolaise de technologie, Lomé). L'utilisateur parle français :
réponses en français, simples, sans jargon.

```
letou/      letou, l'IA qui crée des sites web (Next.js 16 + Prisma/PostgreSQL). lètou.dev. Lire letou/AGENTS.md avant d'écrire du code.
tchin/      Tchin, plateforme de paiement Mobile Money + crypto (Laravel). tchin.tech
  app/          le code Laravel (sans vendor/, storage/, .env ni base : ils restent sur le serveur)
  public_html/  la racine web réelle du site (contenu de public/ + images, css, js, doc, sdk…)
wintg/      wintg.group, le site vitrine (PHP sans framework : wintg/site, outils dans wintg/tools)
kits/       kits de marque : 1_Wintg_kit_v1.5, 2_tchin_kit_v1.0, 3_letou_kit_v2.0 (lire LISEZ-MOI.txt de chaque kit)
deploy/     wintg-deploy.sh, le script de mise en ligne installé sur le serveur
```

## Mise en ligne

- **letou** : tout push sur `main` qui touche `letou/` lance `.github/workflows/letou.yml` (lint, types, build) puis la mise en
  ligne sur le serveur (`/opt/letou`, Docker compose, app sur 127.0.0.1:3100 derrière OpenLiteSpeed). Les migrations Prisma
  passent toutes seules. Vérifier le résultat dans l'onglet Actions.
- **Tchin et wintg.group** : PAS de mise en ligne automatique. Les fichiers de `tchin/` sont une copie du serveur au
  20 oct. 2026 : on y travaille, on pousse, et la mise en ligne se fait depuis le PC de l'utilisateur.
- Il n'y a pas d'accès SSH au serveur depuis le cloud. Ne jamais mettre de clé, mot de passe ou `.env` dans le dépôt.

## letou

- Le nom s'écrit **letou** : minuscules, sans accent (le domaine reste lètou.dev = xn--ltou-5oa.dev).
- Kit letou v2.0 : Orange #E67A1E, Cacao #3A1C0A, Sable #F2E8D9, Crème #FFF4E3, Nuit #171310, Terre cuite #A84A08 ;
  jamais de texte orange sur fond clair (Terre cuite à la place) ; sur l'orange, le texte est Cacao.
  Polices Figtree (texte) et JetBrains Mono (titres, labels, code). Le « o » animé : `letou/public/kit/letou-o.js`.
- **Compte letou = compte Tchin** : `/connexion` → `tchin.tech/sso` (jeton HMAC signé avec la clé partagée) → `/connexion/retour`,
  sinon e-mail + code à 6 chiffres envoyé par Tchin (`/api/auth/tchin/*` → `api/partner/otp/*`). Code : `letou/src/lib/tchin.ts`,
  `signInWithTchin` dans `letou/src/lib/auth.ts`. Plus de mot de passe.
- **Accueil** (en ligne) : `letou/src/app/page.tsx` + `letou/src/components/site/` (Entete avec méga-menus Solutions
  et Ressources, contenu provisoire dans `menus.ts` ; PiedDePage ; Toasts) + styles `letou/src/app/site.css` (classes
  `lt-*`). Sombre par défaut ; mode clair au choix (soleil / lune en bas du pied, `ChoixTheme.tsx`, cookie `letou_theme`,
  `<html data-theme="clair">`) : aucune partie sombre en clair. Couleurs toujours par variables (`--bg`, `--surface`,
  `--carte`, `--ink`…), jamais en dur. Connexion = conversation avec letou (`Connexion.tsx`) : bulle sous l'en-tête sur
  ordinateur, feuille en bas sur téléphone. Elle passe d'abord par `tchin.tech/sso` avec la même adresse de retour
  qu'avant (`/connexion/retour`) ; le cookie `letou_depuis` (5 min) ramène sur `/?connexion=email`. Le ton : letou
  tutoie et dit « je ». Sur téléphone, rien ne doit dépasser en largeur (sinon le navigateur dézoome la page).
  Menu du téléphone : mêmes rubriques et carte orange que les méga-menus, burger qui devient une croix, plus de
  bouton Connexion dans l'en-tête quand il est ouvert : « Connexion / Inscription » flotte en bas (`.lt-menu-pied`).
- **Accueil = discussion seule** (21 oct. 2026) : la carte du haut (`Createur.tsx`, styles `cr-*`), les logos des
  partenaires de Wintg qui défilent (`wintg.group/partenaires.json`, `lib/partenaires.ts`, sans letou ; `Partenaires.tsx`),
  puis directement le pied. La discussion est la même pour tous : « + » pour 3 images ou PDF au plus, texte, micro
  (enregistrement transcrit par OpenAI `gpt-4o-transcribe` via `/api/transcription`, sinon dictée du navigateur ;
  `Permissions-Policy` doit garder `microphone=(self)`), Envoyer (carré orange avec flèche, jamais le logo). Pas de choix
  de type, de modèle ni de mode : toujours l'offre « Discussion de l'accueil » (Proverbe, la plus légère), effort faible
  (`/api/discussion`, limité par IP). Tout le haut est en JetBrains Mono. Listes faites main : `Choix.tsx`.
- **Pied de page** : `PiedDePage.tsx` (styles `lp-*`) : carte calée sur l'en-tête, liens dans `components/site/pied.ts`
  (un lien sans adresse = « Bientôt » ; on ajoute les vrais liens au fur et à mesure), nouvelles WhatsApp (`/api/lettre`,
  table `AbonneWhatsapp`), réseaux comme Tchin dont les liens se règlent dans `/wintg/pied` (table `Reglage`,
  `lib/reglages.ts`), grand logo avec badge rond. Pages `/contact` (= Communauté) et `/plan-du-site`.
- **Offres letou** (nos noms, table `Offre`) : Proverbe (léger), Conte (milieu), Épopée (puissant), Légende (Fable 5.1).
  Chaque offre a une liste de modèles réels **écrits à la main** dans `/wintg/modeles` (`Offre.modeles` JSON
  `[{id, entree, sortie}]`, prix USD / million de tokens), essayés dans l'ordre : si l'un ne répond pas avant d'écrire
  (pas de clé, crédit épuisé, panne), le suivant prend le relais (`streamAvecRepli` dans `lib/ai/providers.ts`) ; on facture
  au prix du modèle qui a répondu. Fournisseur deviné au nom (gpt-/o… OpenAI, gemini- Google, claude- Anthropic,
  `lib/ai/models.ts`). Effort Faible / Moyen / Élevé par offre (appliqué aux modèles GPT et Claude qui en ont un).
  `lib/ai/offres.ts`. Pas de mode démo : tout passe par une vraie API.
- **Clés d'API** : collées dans `/wintg/ressources`, gardées chiffrées en base (table `CleApi`, AES-256-GCM, clé de
  chiffrement = `SECRETS_KEY` sinon `DATABASE_URL` du serveur ; `lib/cles.ts`), sinon lues dans le .env.
- **Erreurs côté utilisateur** : jamais de détail technique (fournisseur, clé, « pas branché »). Message unique :
  « letou est très demandé en ce moment… » ; le détail reste dans les journaux du serveur.
- **Admin = `/wintg`**, séparée des comptes utilisateurs (un compte Tchin ne donne jamais accès) : e-mail + mot de passe
  (tables `AdminCompte` / `AdminSession`, empreinte scrypt, cookie `letou_admin` 12 h, 5 essais / 15 min), `lib/admin.ts`.
  Pages `/wintg/modeles`, `/wintg/ressources` (clés d'API), `/wintg/pied`, `/wintg/compte` (changer le mot de passe). Jamais de mot de passe en clair dans le dépôt.
- **Ne pas modifier Tchin depuis ici** : la copie `tchin/` n'est pas la dernière version du serveur. letou doit marcher
  avec Tchin tel qu'il est en ligne. Les PR #1 (API partenaire) et #2 (e-mail au gabarit letou, session Tchin ouverte
  depuis letou) attendent une mise à jour de Tchin faite par l'utilisateur ; elles ne sont pas en ligne.
- Prochaine étape voulue : letou agit sur le compte Tchin de l'utilisateur pour lui créer son site (paiements, etc.),
  puis refaire tout le site au kit letou v2.0.

## Règles de l'utilisateur (tous les sites Wintg)

- Sur téléphone, toutes les tailles sont proportionnelles à l'écran (rem lié à la largeur, %, vw/vh), jamais en px fixes,
  animations JS comprises.
- Jamais de tiret long « — » ni « – » dans les textes des sites : toujours « - ».
- Pas de `<select>` natif ni d'`alert/confirm/prompt` : listes déroulantes faites main, modale ou bottom sheet.
- Pas de notification en haut de l'écran sur les pages du site (accueil, contact…) : les messages s'affichent sur place
  (sous la zone de saisie, dans la conversation de connexion, sous le champ). Les toasts restent seulement dans l'admin.
- Tchin : bottom sheets sans trait ni croix, un seul bouton « Fermer » ; tout montant affiché passe par la devise choisie.
- Blade : jamais de `<x-…>` dans un `<script>`, même en commentaire ; `@json([...])` avec des virgules casse (utiliser
  `{{ json_encode([...]) }}`) ; `throttle:N,M` toujours avec le 3e paramètre (nom) sinon le compteur est partagé.
