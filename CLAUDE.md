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
- **API partenaire** (22 oct. 2026) : letou agit sur le compte Tchin de l'utilisateur. À la connexion, le jeton signé
  est échangé (`POST tchin.tech/api/partner/acces`) contre un accès `tpa_…` propre à l'utilisateur, gardé chiffré dans
  `User.tchinAcces`. Appels : `callTchinTool(user, outil, args)` (`letou/src/lib/tchin.ts`), ou depuis le navigateur
  `POST /api/tchin/<outil>` ; liste des outils (format MCP, prêts pour une IA) : `GET /api/tchin`. Côté Tchin :
  `Api\PartenaireController`, `AccesPartenaires`, outils dans `OutilsMarchand::definitionsPartenaire()` (liens et
  formulaires : créer, lire, modifier, activer, supprimer ; ventes, rapport, paiements, abonnements, retraits, réponses
  aux formulaires). Jamais de retrait ni d'envoi d'argent. L'utilisateur coupe l'accès sur Tchin › API.
  Tests : `tchin/app/tests/Feature/PartenaireApiTest.php` (base MySQL/MariaDB, les migrations ne passent pas sur SQLite).
- **Accueil** (22 oct. 2026) : `letou/src/app/page.tsx` + `letou/src/components/site/` (Entete avec méga-menus Solutions
  et Ressources, contenu provisoire dans `menus.ts` ; PiedDePage ; Toasts) + styles `letou/src/app/site.css` (classes
  `lt-*`, thème clair et sombre). Connexion = conversation avec letou (`Connexion.tsx`) : bulle sous l'en-tête sur
  ordinateur, feuille en bas sur téléphone. Vérifie d'abord la session Tchin (`/connexion/tchin?depuis=accueil`), sinon
  retour sur `/?connexion=email`. Code envoyé dans l'e-mail du kit letou (`LetouOtpMail`, images servies par letou
  dans `public/kit/email/`), puis passage par `tchin.tech/sso/connecter` (lien à usage unique, 2 min) pour ouvrir
  aussi la session Tchin. Le ton : letou tutoie et dit « je ».
- Prochaine étape voulue : l'IA de letou utilise ces outils pour créer le site (paiements intégrés), puis refaire tout
  le site au kit letou v2.0.

## Règles de l'utilisateur (tous les sites Wintg)

- Sur téléphone, toutes les tailles sont proportionnelles à l'écran (rem lié à la largeur, %, vw/vh), jamais en px fixes,
  animations JS comprises.
- Jamais de tiret long « — » ni « – » dans les textes des sites : toujours « - ».
- Pas de `<select>` natif ni d'`alert/confirm/prompt` : listes déroulantes faites main, modale ou bottom sheet.
- Messages en toast en haut, jamais de bandeau dans la page.
- Tchin : bottom sheets sans trait ni croix, un seul bouton « Fermer » ; tout montant affiché passe par la devise choisie.
- Blade : jamais de `<x-…>` dans un `<script>`, même en commentaire ; `@json([...])` avec des virgules casse (utiliser
  `{{ json_encode([...]) }}`) ; `throttle:N,M` toujours avec le 3e paramètre (nom) sinon le compteur est partagé.
