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
panneau/    le panneau d'administration interne des serveurs (Laravel 13, SQLite), wintg.org. Lire panneau/CLAUDE.md.
```

## Mise en ligne

- **letou** : tout push sur `main` qui touche `letou/` lance `.github/workflows/letou.yml` (lint, types, build) puis la mise en
  ligne sur le serveur (`/opt/letou`, Docker compose, app sur 127.0.0.1:3100 derrière OpenLiteSpeed). Les migrations Prisma
  passent toutes seules. Vérifier le résultat dans l'onglet Actions.
- **Tchin et wintg.group** : PAS de mise en ligne automatique. Les fichiers de `tchin/` sont une copie du serveur au
  20 oct. 2026 : on y travaille, on pousse, et la mise en ligne se fait depuis le PC de l'utilisateur.
- **Panneau (wintg.org)** : sur le nouveau serveur wintg-fr1 (2.24.63.55). Mise en ligne depuis le PC :
  `bash panneau/deploy.sh --tests` (envoie, teste, migre, met en cache).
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
  et Ressources, contenu provisoire dans `menus.ts`, Ressources mène aussi à wintg.group/partenaires ; PiedDePage ; Toasts) + styles `letou/src/app/site.css` (classes
  `lt-*`). Sombre par défaut ; mode clair au choix (soleil / lune en bas du pied, `ChoixTheme.tsx`, cookie `letou_theme`,
  `<html data-theme="clair">`) : aucune partie sombre en clair. Couleurs toujours par variables (`--bg`, `--surface`,
  `--carte`, `--ink`…), jamais en dur. Connexion (`Connexion.tsx`) : bulle sous l'en-tête sur
  ordinateur, feuille en bas sur téléphone. Depuis le 21 oct. 2026 ce n'est plus une conversation : simple comme sur Tchin
  (bandeau avec le logo et « Fermer » bien visible ; chargement = le « o » de letou puis les pièces de Tchin qui se posent ;
  puis « Bienvenue. » + adresse, « Ton code. » + 6 chiffres). Connecté, chaque bouton Connexion devient « Tableau de bord ». Elle passe d'abord par `tchin.tech/sso` avec la même adresse de retour
  qu'avant (`/connexion/retour`) ; le cookie `letou_depuis` (5 min) ramène sur `/?connexion=email`. Le ton : letou
  tutoie et dit « je ». Sur téléphone, rien ne doit dépasser en largeur (sinon le navigateur dézoome la page).
  Menu du téléphone : mêmes rubriques et carte orange que les méga-menus, burger qui devient une croix, plus de
  bouton Connexion dans l'en-tête quand il est ouvert : « Connexion / Inscription » flotte en bas (`.lt-menu-pied`).
- **Accueil = discussion seule** (21 oct. 2026) : la carte du haut (`Createur.tsx`, styles `cr-*`), les logos des
  partenaires de Wintg qui défilent (`wintg.group/partenaires.json`, `lib/partenaires.ts`, sans letou ; `Partenaires.tsx`),
  puis directement le pied. La zone de saisie est partagée (`components/site/Saisie.tsx`) : « + » pour 3 images ou PDF
  au plus, texte, logo de letou + « Discussion libre », l'effort (les 6 niveaux visibles, Faible ou Moyen seulement,
  le reste grisé : `EFFORTS_DISCUSSION` dans `lib/discussion.ts`), micro (transcrit par OpenAI
  `gpt-4o-transcribe` via `/api/transcription`, sinon dictée du navigateur ; `Permissions-Policy` doit garder
  `microphone=(self)`), Envoyer = bouton rond orange avec l'avion de Telegram (devient Arrêter pendant la réponse).
  **Il faut un compte pour utiliser un modèle** (discussion et dictée) : sans compte, Envoyer et le micro gardent le
  message (sessionStorage + cookie `letou_apres`) et ouvrent la connexion ; après la connexion on arrive sur
  `/tableau-de-bord/discussion` où il part tout seul. `/tableau-de-bord/discussion` sans compte renvoie vers `/?connexion=email`, l'API répond 401.
  Envoyer depuis l'accueil ouvre **`/tableau-de-bord/discussion`** : l'en-tête du site, ni pied ni barre latérale (design de la page letou de
  Tchin, `components/discussion/Discussion.tsx`, styles `dc-*`), réponse écrite au fil de l'eau (NDJSON de
  `/api/discussion`), « letou réfléchit… » puis « Réflexion · N s » dépliable, historique dans l'onglet (sessionStorage).
  La barre latérale des discussions viendra ensuite. Toujours l'offre « Discussion de l'accueil » (Proverbe), limitée par compte. Listes faites main : `Choix.tsx`.
- **Pied de page** : `PiedDePage.tsx` (styles `lp-*`) : carte calée sur l'en-tête, liens dans `components/site/pied.ts`
  (un lien sans adresse = « Bientôt » ; on ajoute les vrais liens au fur et à mesure), nouvelles WhatsApp (`/api/lettre`,
  table `AbonneWhatsapp`), réseaux comme Tchin dont les liens se règlent dans `/wintg/pied` (table `Reglage`,
  `lib/reglages.ts`), grand logo avec badge rond. Pages `/contact` et `/plan-du-site`.
- **Communauté** (`/communaute`, 21 oct. 2026), inspirée de GitHub Discussions, « Mind Matters » et « Works with your
  favorite tools », au kit letou, léger (pas de lueurs ni de couleurs qui ressortent, pas de photos ; styles `cm-*`) :
  1. la grande carte au motif comme l'accueil : « La maison des créateurs letou » au milieu de grands cercles coupés par
  le cadre (pas de petit cercle autour du titre) ; les bulles sont posées SUR un cercle et le fil suit ce cercle (arc), avec de petites branches
  à angle droit arrondi comme un historique git (SVG, `components/communaute/Orbites.tsx`, une scène ordinateur et une scène téléphone) ; boutons « Voir les événements »
  (event.wintg.group, `SITE_EVENEMENTS` dans `lib/communaute.ts`) et « Devenir ambassadeur ou ambassadrice » (lien réglé dans
  `/wintg/pied`, réglage `ambassadeur` ; sans lien, pas de bouton) ;
  2. sur le fond, devenir ambassadeur ou ambassadrice : un grand texte sur plusieurs lignes (une grisée) sur une grille
  légère et un seul bouton « Devenir ambassadeur ou ambassadrice » (lien `ambassadeur` de `/wintg/pied`, grisé sans lien) ;
  sur ordinateur, de petites cartes d'ambassadeurs (droites, jamais penchées) et de vrais curseurs qui pointent vers le texte ; sur téléphone, le texte seul ;
  3. dans une carte au motif aussi : nos réseaux en rond autour de « Retrouve-nous sur tes réseaux préférés… », cliquables quand le lien est réglé dans
  `/wintg/pied` (grisés sinon). Le même écart entre les trois parties et avant le pied. Les événements et les candidatures
  se gèrent ailleurs. Pas de Discord, pas de chiffres.
- **Tarifs** (`/tarifs`, `components/tarifs/Tarifs.tsx`, styles `tf-*`) : page pour **montrer** les plans, sans aucun
  bouton d'achat tant que le paiement n'est pas branché. **Peu de texte** (le public lit peu : badges et chiffres plutôt que
  phrases). En haut la carte au motif (« Un plan, ton rythme. », « Plus tu prends long, moins tu paies. », badge orange
  « -10 % sur ton 1er mois »). Puis **un seul grand panneau** : « Ton plan » et « Tu paies » (sur ordinateur, deux
  rangées de cases toutes de même largeur, en pilule, pastille qui glisse, réductions en badges « -5 % » ; sur
  téléphone, deux champs pleine largeur en pilule qui ouvrent la feuille du bas de `Choix.tsx`, pas de rangée
  horizontale de mots), puis le plan choisi : nom, slogan, ancien prix barré + badge de réduction, **en grand le prix
  total de la période** (« 19 200 FCFA / an »), en petit « soit 1 600 FCFA par mois », badge « 1er paiement : … » ; et ce
  qu'il inclut (pas de « Pas inclus »). Panneau orange pour le plan « mis en avant » (ouvert par défaut) ; compteur
  de personnes pour Équipe. Puis les crédits en liste comme un menu (prix à droite, l'API en dernière ligne). Le choix
  du rythme revient en barre flottante en bas en descendant. Même écart entre toutes les parties et avant le pied.
  Rythmes : mensuel, trimestriel -5 %, semestriel -10 %, annuel -20 % sur tout le prix ; premier abonnement : -10 % en
  plus sur le premier mois (`lib/tarifs.ts`, `calculer`).
  Tout se règle dans **`/wintg/tarifs`** : remises et recharge API minimum (table `Reglage`, clés `tarif_*` et
  `api_minimum`), plans (table `PlanAbonnement` : Éveil 2 000, Bâtisseur 5 000, Maître 10 000, Envol 35 000, Équipe
  9 000 par personne), avantages écrits à la main et cochés plan par plan (`AvantagePlan.plans`), packs de crédits
  (`PackCredits`, contenu ligne par ligne : crédits IA, ElevenLabs…).
- **Offres letou** (nos noms, table `Offre`) : Proverbe (léger), Conte (milieu), Épopée (puissant), Légende (Fable 5.1).
  Chaque offre a une liste de modèles réels **écrits à la main** dans `/wintg/modeles` (`Offre.modeles` JSON
  `[{id, entree, sortie}]`, prix USD / million de tokens), essayés dans l'ordre : si l'un ne répond pas avant d'écrire
  (pas de clé, crédit épuisé, panne), le suivant prend le relais (`streamAvecRepli` dans `lib/ai/providers.ts`) ; on facture
  au prix du modèle qui a répondu. Fournisseur deviné au nom (gpt-/o… OpenAI, gemini- Google, claude- Anthropic,
  `lib/ai/models.ts`). Effort Faible / Moyen / Élevé / Extra / Max / Ultra code par offre (`NIVEAUX` dans `models.ts` ;
  OpenAI et Anthropic reçoivent le niveau le plus proche, Gemini 3+ bas ou haut ; Ultra code = max + la plus longue réponse).
  `lib/ai/offres.ts`. Pas de mode démo : tout passe par une vraie API.
- **Clés d'API** : collées dans `/wintg/ressources`, gardées chiffrées en base (table `CleApi`, AES-256-GCM, clé de
  chiffrement = `SECRETS_KEY` sinon `DATABASE_URL` du serveur ; `lib/cles.ts`), sinon lues dans le .env.
- **Erreurs côté utilisateur** : jamais de détail technique (fournisseur, clé, « pas branché »). Message unique :
  « letou est très demandé en ce moment… » ; le détail reste dans les journaux du serveur.
- **Admin = `/wintg`**, séparée des comptes utilisateurs (un compte Tchin ne donne jamais accès) : e-mail + mot de passe
  (tables `AdminCompte` / `AdminSession`, empreinte scrypt, cookie `letou_admin` 12 h, 5 essais / 15 min), `lib/admin.ts`.
  Pages `/wintg/modeles`, `/wintg/ressources` (clés d'API), `/wintg/depenses`, `/wintg/tarifs`, `/wintg/pied`, `/wintg/compte` (changer le mot de passe).
- **Dépenses IA** (`/wintg/depenses`) : chaque essai de modèle est noté dans la table `AppelIA` (`lib/ai/journal.ts`,
  appelé par `streamAvecRepli`) : origine (discussion / génération), modèle, réussi / raté (+ raison) / coupé, tokens,
  coût en $, visiteur (empreinte de l'IP, jamais l'IP). La page montre le coût, les modèles qui répondent, les derniers
  appels et une projection pour 1 000 000 d'utilisateurs (`Simulateur.tsx`). Jamais de mot de passe en clair dans le dépôt.
- **Ne pas modifier Tchin depuis ici** : la copie `tchin/` n'est pas la dernière version du serveur. letou doit marcher
  avec Tchin tel qu'il est en ligne. Les PR #1 (API partenaire) et #2 (e-mail au gabarit letou, session Tchin ouverte
  depuis letou) attendent une mise à jour de Tchin faite par l'utilisateur ; elles ne sont pas en ligne.
- Prochaine étape voulue : letou agit sur le compte Tchin de l'utilisateur pour lui créer son site (paiements, etc.),
  puis refaire tout le site au kit letou v2.0.

## Règles de l'utilisateur (tous les sites Wintg)

- Toutes les tailles sont proportionnelles à l'écran, sur téléphone comme sur ordinateur : chacun voit la même page à
  l'échelle de son écran (écran deux fois plus large = tout deux fois plus grand). 1rem suit la largeur sans plancher
  ni plafond (letou : `globals.css`, 4.4vw sur téléphone, 1.92vw de 768 à 1023, 1.111vw dès 1024) ; tout le reste en
  rem, %, vw ou vh, animations JS comprises. Jamais de px fixes (seuls les points de rupture des media queries et les
  unités internes d'un dessin SVG restent en px). Pas de point de rupture au milieu des téléphones (400 px…) : ils ont tous
  la même place. Les sites créés par letou suivent la même règle (`lib/ai/prompt.ts`).
- Design nickel, l'utilisateur est très exigeant : rien de penché (aucune carte tournée), les mêmes espaces entre les
  parties, des cartes alignées et de même hauteur. Un bouton, un choix, une barre ou une phrase courte tiennent sur
  **une seule ligne** (raccourcir le texte sur téléphone plutôt que de passer à la ligne). Pas d'animation qui fait
  tomber ou glisser les textes à l'arrivée ; on veut des **effets au défilement** (zones qui restent à l'écran,
  défilement horizontal, barre flottante, fondu des cartes). Reprendre les idées des pages déjà faites (carte au motif
  en haut, etc.). Pas de bouton pour une fonction qui n'existe pas encore.
- Public africain qui lit peu : le moins de texte possible, des badges, des chiffres et des visuels qui se comprennent
  d'un coup d'œil. Un prix affiché en grand = ce que la personne paiera vraiment (le total), le détail en petit.
- Jamais de tiret long « — » ni « – » dans les textes des sites : toujours « - ».
- **Icônes : Heroicons partout** (choix de l'utilisateur le 10 nov. 2026, un seul thème pour tous les sites Wintg) :
  Laravel `blade-ui-kit/blade-heroicons` (`<x-heroicon-o-user class="size-5" />`), React `@heroicons/react`, sinon les SVG de heroicons.com.
- Pas de `<select>` natif ni d'`alert/confirm/prompt` : listes déroulantes faites main, modale ou bottom sheet.
- Pas de notification en haut de l'écran sur les pages du site (accueil, contact…) : les messages s'affichent sur place
  (sous la zone de saisie, dans la conversation de connexion, sous le champ). Les toasts restent seulement dans l'admin.
- Tchin : bottom sheets sans trait ni croix, un seul bouton « Fermer » ; tout montant affiché passe par la devise choisie.
- Blade : jamais de `<x-…>` dans un `<script>`, même en commentaire ; `@json([...])` avec des virgules casse (utiliser
  `{{ json_encode([...]) }}`) ; `throttle:N,M` toujours avec le 3e paramètre (nom) sinon le compteur est partagé.
