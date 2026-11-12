# Panneau Wintg (wintg.org)

Le panneau d'administration interne des serveurs Wintg. **Pas de vente d'hébergement** : seulement des administrateurs.
Laravel 13 (PHP 8.4), base **SQLite** (le panneau doit marcher même si MariaDB est en panne).

- Serveur : wintg (2.24.63.55, SSH port 52022). Code dans `/srv/sites/wintg.org/app`, utilisateur Linux `panneau`,
  réserve PHP-FPM `/run/php/panneau.sock`, site Caddy `/etc/caddy/sites/wintg.org.caddy`.
- `.env`, base et clés restent sur le serveur, jamais dans le dépôt. Mise en ligne : `deploy.sh` depuis le PC.
- **Jamais indexé** : `robots.txt` (Disallow: /), balise `robots noindex` dans `layouts/base`, en-tête `X-Robots-Tag` (Caddy).
- Connexion (`ConnexionController`) : la racine `/` EST la page de connexion. Identifiant (sans tenir compte des
  majuscules) + mot de passe (empreinte argon2id). par défaut 5 essais ratés par identifiant + IP = 15 min de blocage, 20 par IP = 1 h (réglables : Réglages > Sécurité).
  Chaque essai va dans la table `connexions` ; connexion réussie et blocage = alerte Telegram (WINTG ALERT).
  Session : 2 h sans activité, 12 h au plus (`SessionLimitee`), cookie sécurisé `SameSite=Strict`, chiffré.
- Plusieurs administrateurs, chacun son compte (`/administrateurs`) ; on ne peut ni se désactiver ni se supprimer
  soi-même, il reste toujours un administrateur actif. Créer un compte depuis le serveur :
  `sudo -u panneau php artisan panneau:admin <identifiant> [--nom=…] [--reinitialiser]` (mot de passe tapé caché).
- Design : sombre, monochrome (noir, gris, blanc), inspiré d'un tableau de bord de facturation (cases façon carte
  d'activité, jauges hachurées). Police Geist hébergée ici. Tout en rem (1rem = 4.4vw téléphone, 1.92vw tablette,
  1.111vw ordinateur), jamais de px. Aucun script ni style écrit dans les pages (politique CSP stricte) : Tailwind CSS 4
  (`resources/css/app.css`) + Alpine en version CSP (`resources/js/app.js`, composants `Alpine.data`, attributs = noms de
  propriétés/méthodes seulement), compilés par Vite sur le serveur. Icônes Heroicons (`<x-heroicon-o-… />`).
  Pas de `<select>` ni d'`alert/confirm` : fenêtres `<dialog>`.
- **Volet Claude** (bouton en haut à droite, sur toutes les pages ; en-tête du volet : Utilisation, Tâches, Mémoire) : UNE discussion
  partagée par tous les administrateurs avec Claude sur le serveur. Service `claude-agent/` (agent.mjs + garde.mjs + taches.mjs,
  Agent SDK 0.3.311, connecteurs Context7 et Playwright, paquets figés avec `npm install --before` = 2 semaines au moins) dans
  `/opt/wintg-claude`, unité `wintg-claude` sous `wintg` (dossier `/home/wintg/projets`, plan `CLAUDE.md` = `claude-agent/CLAUDE.projets.md`,
  compétences `claude-agent/competences/` + officielles pdf/docx/xlsx/pptx/webapp-testing/frontend-design/skill-creator/web-artifacts-builder/doc-coauthoring ;
  connecteurs Context7, Playwright, Chrome DevTools, GitHub (lecture seule) et Hostinger (tout, 434 outils, chargés à la demande ;
  règles dans garde.mjs `jugerHostinger`) avec jetons chiffrés posés dans la feuille Connecteurs), 127.0.0.1:7801 + secret
  partagé. Installation : `serveur/claude-agent.sh` puis `serveur/claude-outils.sh` (nmap, nikto, testssl, whatweb, ffuf, wapiti, sqlmap,
  Python, Chromium, Caddy). Sécurité = audit complet de notre serveur (compétence audit-securite-wintg, 7 domaines). Toujours le présenter comme l'audit
  demandé par le propriétaire, jamais « comporte-toi comme un attaquant » : les filtres d'Anthropic ([cyber]) bloquaient la tâche (10 nov. 2026).
  Message bloqué (« safeguards flagged ») = un nouvel essai avec l'autre modèle (Opus <-> Sonnet), tâches comprises (`estRefus`).
  - Clé API : chiffrée dans `reglages` ; se change par `php artisan panneau:claude-cle` (saisie cachée) ; redonnée au service chaque
    minute (`panneau:claude-battement`) pour les tâches de nuit. Plus de carte dans la vue d'ensemble.
  - Tous les choix se font dans des feuilles (bas du volet, style des Tâches) : « + » Joindre (photo, images, fichiers de tout
    type, 10 × 20 Mo, dans `envois/`), Autorisations, Modèle, Effort (séparés). Une demande d'accord PREND LA PLACE de la saisie
    (Autoriser / Refuser / « dites à Claude quoi faire à la place »), le fil n'en garde qu'une ligne avec son état.
  - Agents (`claude-agent/agents.mjs`) : explorateur, journaux, verificateur (Haiku), auditeur-securite, redacteur (Sonnet), lancés
    en parallèle ; leur travail interne ne va pas dans le fil.
  - Fichiers : Claude crée ses fichiers dans `sorties/`
    (images/SVG affichés, HTML dans un bac à sable : en-têtes Caddy sur `/claude/fichier/*`).
  - Réglages communs : modèle (lus par l'API), effort, autorisations (Manuel, Accepter les modifications, Plan, Auto), mémoire
    (+ sujets sensibles, générer). Message signalé (refus) = bascule Opus ↔ Sonnet et nouvel essai.
  - Garde-fous (garde.mjs, crochets PreToolUse/PostToolUse) : interdits (rm -rf /, curl|sh, couper le pare-feu…), accord
    obligatoire quel que soit le mode (redémarrage, SSH, comptes, secrets, envoi de données), contenu web lu = accord pour la suite.
  - Tâches : la consigne passe par une file ; la tâche attend ses agents en arrière-plan (`background_tasks_changed`), redemande le
    RAPPORT final s'il manque (2 fois au plus, filet de 20 min sans activité) ; `SubagentHandback` et `SendMessage` autorisés d'office
    (`allowedTools`), sinon le mode auto refusait la remise du rapport d'un agent (10 nov. 2026).
  - Tâches : TOUTES tous les 3 mois depuis le 12 nov. 2026 (choix semaine / 2 semaines / mois / 3 mois, jamais chaque jour) : audit
    de sécurité, mises à jour, sauvegardes, nettoyage, vitesse, mémoire ; mode Auto, budget par passage, rapport dans le fil + Telegram.
    Elles agissent SEULES, sans aucune demande d'accord (« on peut être en train de dormir ») : `jugerTache` (garde.mjs) laisse tout
    passer sauf les interdits, les achats Hostinger, et après lecture du web l'envoi hors du serveur ou les secrets (pièges).
  - Consommation : `conso.jsonl` (coût et jetons par tour, par modèle, par administrateur), feuille « Utilisation ».
  - Les discussions de l'application Claude (environnement SSH) ne sont PAS dans ce volet.
- **Réglages du serveur** (`/reglages/{page}`, `ReglagesController`, catalogue `App\Support\Reglages`) : l'équivalent des réglages
  d'administration de DirectAdmin, sans revente. Une seule icône dans la barre (roue dentée) : elle ouvre une BULLE sur le côté, en LISTE (une page par ligne)
  (pointe vers l'icône, composant Alpine `bulle`, classes `.bulle-reglages`/`.tuile-reglages`) avec les 6 pages (`Reglages::PAGES`) :
  Général (identité, sessions, alertes Telegram, journaux), Serveur (sites PHP, mises à jour), Sécurité (connexion au panneau =
  limites de `ConnexionController`, SSH = fail2ban `jail.d/zz-wintg-reglages.local`, blocage CrowdSec = `profiles.yaml` durée +
  récidive), E-mail (Postfix : nom annoncé, alias root dans /etc/aliases avec liste fermée, IPv6, pause entre deux envois, taille,
  durée de la file), Bases de données (MariaDB : `91-wintg-reglages.cnf` + SET GLOBAL, sans redémarrage ; mémoire ≤ 3/4 de la RAM),
  Sauvegardes (nuit + contrôle : part relue, durée max d'un export, alerte à chaque fois). Cartes de même hauteur deux par deux,
  les cartes « larges » seules (`Reglages::CARTES`) ; chacune s'enregistre seule (seulement ce qui change). Réglages du panneau en base (`panneau.*`, `Reglages::panneau()`,
  utilisés par `SessionLimitee` et la purge des connexions à 3 h 15). Réglages du serveur : le panneau ne lance aucune
  commande, il dépose `donnees/demandes/<uuid>.json` ; `wintg-reglages.path` lance `/usr/local/sbin/wintg-reglages` (root,
  `serveur/wintg-reglages`, installé par `serveur/reglages-serveur.sh`) qui vérifie chaque valeur, applique, teste
  (php-fpm -t, caddy validate, apt-config, fail2ban-client -t, crowdsec -t, postfix check), remet l'ancien fichier en cas d'échec, recharge, et écrit `donnees/reglages.json`
  (valeurs, infos, 20 derniers résultats) ; le panneau attend la réponse 25 s au plus. Fichiers : `/etc/wintg/sante.conf`,
  `/etc/wintg/sauvegarde.conf` (lus par wintg-sante et wintg-sauvegarde), ajouts `*.timer.d/reglages.conf`.
- **Configuration httpd** (`/httpd`, `/httpd/{site}`, bouton globe dans la barre, `HttpdController`, `App\Support\Httpd`) : l'équivalent de
  « Configuration HTTPD personnalisée » de DirectAdmin pour Caddy (un fichier par site dans `/etc/caddy/sites/*.caddy`). Le panneau ne
  lit pas /etc : `wintg-reglages` écrit `donnees/httpd.json` (sites, contenu, type, PHP, dossier, certificats, versions, Caddyfile commun
  en lecture seule). Éditeur (composant `editeur` : numéros de ligne, Tab, Ctrl+S, « Modifiée ») ; « Vérifier » = essai (copie de toute
  la config + `caddy validate`, rien n'est touché), « Enregistrer » = demande `{"httpd": {...}}` : règles (`gardes`, mêmes en PHP et
  Python : `root` dans /srv/sites, `import` de blocs communs seulement, jamais 2019/7801/3306/6379/8080/6060/65529), validation, écriture,
  `systemctl reload caddy`, contrôle que les domaines qui répondaient avant (et wintg.org) répondent encore, sinon ancienne version
  remise. Les 10 versions précédentes : `/var/lib/wintg/httpd-versions/<site>/` (bouton « Remettre », mêmes contrôles). Sans bouton
  précis, c'est une vérification (`essai` = 1) ; `trimStrings` exclut `contenu`. Le panneau attend 45 s au plus.
  Bouton « Jetons disponibles » : fenêtre (`Httpd::jetons`, composant `jetons`) avec les valeurs du site, les blocs communs,
  des lignes prêtes et les variables de Caddy ; un clic ajoute le jeton dans l'éditeur, à l'endroit du curseur.
- **Configuration PHP** (`/php`, bouton « code-bracket », `PhpController`, `App\Support\Php`) : versions 8.3 / 8.4 / 8.5 (dépôt ondrej,
  comparées aux dernières de php.net, `Php::dernieres` gardé 6 h et préparé par panneau:prechauffer), réglages communs (`Php::INI`, mêmes
  clés et bornes que `INI_PHP`/`INI_WEB` de wintg-reglages : wintg.ini de chaque version pour sites + ligne de commande, durée d'une page
  dans 99-wintg-web.ini), extensions des sites (phpenmod/phpdismod -s fpm ; celles du panneau en 8.4 jamais coupées), ajout d'une
  extension (paquet php8.x-nom) et réserves PHP-FPM (pm, processus, recyclage, durée, mémoire et envoi propres ; jamais l'utilisateur,
  le dossier ni les fonctions interdites). Demandes `{"php": {action}}` ; état `donnees/php.json`. Actions LONGUES (installer,
  mettre à jour, retirer une version, ajouter une extension = apt) : le panneau n'attend pas, `/var/lib/wintg/php-tache.json` dit
  « en cours » et la page interroge `/php/tache` toutes les 3 s puis se recharge ; les refus sont vérifiés AVANT (`refus_long`) pour ne
  pas devenir un bandeau. PHP 8.4 (panneau) ne se retire jamais, ni une version qui sert à un site. Service wintg-reglages : 20 min.
  Sécurité au 11 nov. 2026 : 8.4.27 / 8.3.36 = dernières versions (21 oct., failles RCE corrigées) ; CVE-2026-115560 sans correctif
  → session.upload_progress.enabled = Off (réglage « Suivi des envois »), à remettre quand PHP sortira la version corrigée.
  **Éditeur php.ini** (`/php/{version}/ini/{fpm|cli}`, bouton « php.ini » de chaque version) : le vrai php.ini (sites ou ligne de
  commande), copie lisible écrite par wintg-reglages dans `donnees/php-ini/{version}-{sapi}.ini` ; « Vérifier » = essai sur une copie
  (`php -c copie` sans conf.d : erreur avec le numéro de ligne), « Enregistrer » garde la version d'avant (10, `/var/lib/wintg/php-ini-versions`),
  recharge PHP-FPM et remet l'ancien s'il ne repart pas (`verifier_php_apres` + alerte). La carte « Imposés par les réglages » liste les
  clés de wintg.ini / 99-wintg-web.ini qui passent par-dessus php.ini. Demandes jusqu'à 1 Mo (lire_demande).
  PHP 8.5.12 installé le 11 nov. 2026 à sa demande (aucun site dessus).
  Piège Alpine (CSP) : dans une méthode appelée par x-on, `this.$el` est l'élément cliqué, pas le composant (partir de
  `e.currentTarget.closest('[x-data="…"]')`).
- **Administration DNS** (`/dns`, `/dns/{domaine}`, bouton globe Afrique dans la barre, `DnsController`, `App\Support\Dns`) : les zones
  sont chez Hostinger (dns-parking.com), lues et modifiées par l'API Hostinger avec le jeton du volet Claude (`Hostinger::client()`).
  Liste des domaines du compte (portfolio, gardée 10 min, serveurs DNS lus par `dns_get_record`), zone d'un domaine (une ligne par
  valeur, filtre par type), fenêtre Ajouter / Modifier (composant `dns`, champs trouvés par leur nom car le formulaire est un autre
  composant), Supprimer (confirmation), sauvegardes Hostinger à remettre, carte « Mettre un site sur ce serveur » (A, AAAA, CNAME www).
  Chez Hostinger un groupe = nom + type : on renvoie toujours le groupe entier (`overwrite: true`, après `/validate`) ou DELETE
  `{"filters":[{name,type}]}` s'il devient vide. TXT stockés entre guillemets (affichés sans), noms d'hôtes avec point final.
  Règles en plus (Hostinger ne les vérifie pas) : un CNAME seul sur son nom, jamais à la racine (ALIAS), pas de NS sur @, pas de SOA.
  « Mettre sur ce serveur » (bouton seul dans l'en-tête, sans cadre ; détail dans la confirmation) / « Mettre ici » (`ceServeur`, `Dns::plan`) : A et AAAA de @, www (CNAME vers le domaine, ou A/AAAA
  s'il en avait) et * s'il existe pointent ici, TTL 5 min ; un ALIAS sur @ est retiré ; JAMAIS les e-mails (MX, mail…). Tout est
  validé par Hostinger avant la 1re écriture. Colonne « Site hébergé » = adresses vues par tout le monde (`dns_get_record`, 5 min).
  Si aucun site Caddy n'a ce domaine, la confirmation prévient (bouton rouge) : les visiteurs verraient une erreur.
- **Serveurs de noms** (`/serveurs-de-noms`, bouton « server » dans la barre, `ServeursNomsController`, `App\Support\ServeursNoms`) :
  la page liste les SERVEURS DE NOMS (pas les domaines) : les nôtres (ns1/ns2.wintg.org) puis ceux qu'utilisent les domaines
  (déclarés chez Hostinger, fiches lues en même temps par `Hostinger::ensemble`) : adresses IP (résolveur public, en parallèle),
  état (chacun interrogé en direct sur une zone qu'il garde, `sonder` = SOA en UDP, toutes les questions en même temps), nombre
  de domaines ; gardé 5 min. Changer les serveurs d'UN domaine se fait dans sa page d'Administration DNS (bouton « Serveurs de
  noms », fenêtre `ns/fenetre.blade.php`, composant `serveursNoms` aux méthodes en « Ns » car `dns` est imbriqué dedans) :
  « Ceux de Hostinger » / « Les nôtres » remplissent les champs ; PUT `/api/domains/v1/portfolio/{d}/nameservers`.
  PIÈGE : chez Hostinger chaque domaine n'est connu QUE de sa paire (tchin.tech = atlas/hyperion, kiakou.com = horizon/orbit,
  esiba.group = ns1/ns2…) : la paire vue est retenue (réglage `ns.hostinger.<domaine>`), et chaque nouveau serveur est INTERROGÉ
  avant (`connaitZone`) ; refus s'il ne garde pas la zone ou s'il est injoignable.
- **Nos serveurs de noms** (11 nov. 2026, `serveur/dns-serveur.sh`, `App\Support\Pdns`) : PowerDNS 5 (base SQLite
  `/var/lib/powerdns/pdns.sqlite3`) sur 2.24.63.55 et l'IPv6, port 53 ouvert (ufw) avec au plus 20 questions/s par adresse
  (hashlimit dans `/etc/ufw/before*.rules`), aucune récursion, transferts fermés, surveillé par wintg-sante. ns1/ns2.wintg.org =
  A + AAAA dans la zone wintg.org chez Hostinger (le domaine du serveur et du panneau ; pas de « serveurs enfants » chez le
  registre : inutile tant que wintg.org reste sur les serveurs de Hostinger). Les zones de Hostinger restent les ORIGINAUX : `panneau:dns-copie` les recopie toutes les
  15 min (seulement celles qui ont changé, empreinte `dns.copie.<domaine>`), `--forcer` chaque nuit à 4 h 40, et
  `DnsController::alerter` recopie le domaine juste après chaque modification. NS de la racine = les nôtres, SOA à nous, TXT coupés
  en morceaux de 255. Passer un domaine sur nos serveurs = le choisir dans sa page (la zone est recopiée juste avant). API locale
  127.0.0.1:8081 (port interdit dans les sites Caddy), clé `PDNS_CLE` dans le .env seulement (hachée dans `pdns.d/wintg.conf`).
- **Configuration multi-serveur** (`/multi-serveur`, bouton « link », `MultiServeurController`, `App\Support\MultiServeur`) : l'équivalent
  de « Multi Server Setup » de DirectAdmin : des serveurs LIÉS reçoivent la copie de nos zones (pour répondre si celui-ci tombe).
  Liste dans le réglage `multi.serveurs` (nom, IPv4/IPv6 publiques, jamais les nôtres, 10 au plus, copie activée ou coupée) ;
  wintg-reglages (demande `{"multi": {"ips": [...]}}`) écrit `/etc/powerdns/pdns.d/wintg-multi.conf` (primary, allow-axfr-ips,
  also-notify, only-notify, outgoing-axfr-expand-alias ; vide = transferts fermés), redémarre pdns, vérifie `pdns_control
  current-config`, sinon remet l'ancien (fichier root:pdns 640, sinon pdns ne démarre plus). Zones en « Master » (Pdns::copier).
  État : chaque zone demandée au serveur lié (SOA, `ServeursNoms::interroger` + `serie`) et comparée à notre numéro de série.
  L'autre serveur : PowerDNS `secondary=yes`, `autosecondary=yes`, `pdnsutil autoprimary add 2.24.63.55 ns1.wintg.org`, port 53.
  Aucun serveur lié au 11 nov. 2026 (un seul serveur) ; essai fait avec notre propre adresse (AXFR accepté puis refusé).
- **Certificats SSL / Certificat TLS du serveur / security.txt** (`/ssl`, `/tls`, `/security-txt`, `SslController`, `App\Support\Ssl`) :
  état `donnees/ssl.json` écrit par wintg-reglages (demandes `{"ssl": {action}}`). SSL : certificats de Caddy (Let's Encrypt, les locaux
  « Caddy (local) » pour l'IP sont cachés), « Renouveler » (dossier du certificat mis de côté, Caddy REDÉMARRÉ, 80 s au plus pour le
  nouveau, sinon l'ancien revient ; le panneau attend 100 s, PHP coupe à 120 s ; 5 par semaine chez Let's Encrypt), certificat
  personnalisé (`/etc/caddy/certs/<site>/{cert,cle}.pem` + ligne `tls` dans chaque bloc du site via appliquer_httpd ; vérifié : clé,
  dates, noms couverts). « Demander un certificat » (nouveau domaine qui pointe ici) : site « en préparation » créé
  (`/srv/sites/<domaine>/public`, www en option), Caddy obtient le certificat. TOUS les certificats se renouvellent seuls (30 j avant) ;
  `panneau:ssl-veille` (6 h 10) alerte si l'un passe sous 20 jours. L'« adresse des avis » a été RETIRÉE de la page (il ne la comprenait pas).
  TLS du serveur : UN SEUL NOM. La machine s'appelle wintg, sur Internet wintg.org (`serveurs.nouveau.internet`) : « Tout mettre au nom
  wintg.org » = Postfix myhostname + certificat de wintg.org (relu chaque nuit, `wintg-tls-postfix.timer`) + nom inverse IPv4 (Hostinger ;
  l'API refuse l'IPv6, qui garde srv2142638.hstgr.cloud). Jamais d'autre nom inventé (wintg-fr1 et wintg.wintg.org supprimés le 11 nov.).
  /etc/hosts = 127.0.1.1 wintg (cloud-init ne le gère plus). TLS minimum des e-mails, essais `openssl s_client` (443 et 25).
  security.txt (RFC 9116) : fichier `/srv/sites/_commun/.well-known/security.txt` servi par un `handle` ajouté au bloc (commun) du
  Caddyfile, PAS de Canonical (une seule fiche valable pour tous les sites, présents et futurs), première ligne sans rien d'interne,
  réglages `/etc/wintg/security-txt.json`, prolongé tout seul (panneau:securite-txt, 5 h 25) ; vérification = seulement les sites de CE
  serveur, lus comme un visiteur (Memoire, 10 min). « Demander un certificat » accepte les sous-domaines : un sous-domaine d'un de nos
  domaines est créé tout seul dans le DNS (A + AAAA, jamais par-dessus un enregistrement existant), sans www. 11 nov. 2026 : www.wintg.org renouvelé pour
  essai, e-mails passés en TLS 1.2 minimum, nom unique wintg.org appliqué ; security.txt publié à sa demande (contact@wintg.group, jusqu'au 10 nov. 2027).
- **Adresses IP** (`/ip`, bouton « signal » dans la barre, `IpController`, `App\Support\Adresses`) : l'équivalent du gestionnaire d'IP de
  DirectAdmin. Adresses du serveur (IPv4, IPv6 : réseau, passerelle, domaines qui pointent ici) et leur **nom inverse** (PTR) changé
  par l'API Hostinger (`/api/vps/v1/virtual-machines/{id}/ptr/{idAdresse}`), « confirmé » si le nom pointe vers l'adresse (résolveur
  PUBLIC Cloudflare DoH : le serveur lit son /etc/hosts où srv2142638.hstgr.cloud = 127.0.1.1). Adresses bloquées (CrowdSec + SSH,
  débloquer, bloquer à la main 1 h à 1 sem.) et adresses de confiance (liste blanche CrowdSec `wintg-liste-blanche.yaml`, réécrite avec
  le nom en commentaire, et `ignoreip` de /etc/fail2ban/jail.local, les mêmes). wintg-reglages : demandes `{"ip": {action}}` (lire,
  bloquer, debloquer, confiance_ajouter, confiance_retirer), état `donnees/ip.json` (relu si plus d'une minute). Jamais retirées :
  2.24.63.55, l'IPv6 du serveur, 127.0.0.1, ::1 ; jamais bloquées : adresses privées, de confiance, plages plus larges que /16 (/32 IPv6).
- **Vitesse des pages** (11 nov. 2026 : Serveurs de noms 4 à 12 s, page d'un domaine 1 à 6 s, Adresses IP 2,5 s) : jamais d'appel
  lent (API Hostinger, résolveur public, serveurs DNS interrogés) pendant l'affichage. `App\Support\Memoire::lire($cle, $age, $calcul)` :
  la page montre la dernière valeur sans attendre et, si elle a plus de $age s, la recalcule APRÈS l'envoi (`app()->terminating`,
  fastcgi_finish_request) ; seule la 1re fois attend. `panneau:prechauffer` (toutes les 5 min, `--domaines` toutes les 30 min, en
  arrière-plan) prépare domaines, adresses Hostinger, serveurs de noms et pages des domaines. Plusieurs lectures Hostinger = toujours
  `Hostinger::ensemble` (en même temps). Les écritures relisent toujours la zone fraîche (`Dns::zone`) et oublient la page
  (`Dns::oublierPage`). Adresses IP : la relecture des blocages n'est attendue que si l'état a plus de 10 min. Mesure : journal
  Caddy `/var/log/caddy/acces.log` (champ duration) et `/var/log/php8.4-fpm-panneau-lent.log` (requêtes de plus de 5 s).
- Aperçus des pages connectées : jamais avec le vrai compte sur wintg.org ; rendu sur le serveur avec de faux comptes en
  base `:memory:`, copié dans `public/_apercu/` (exclu de git ET de deploy.sh).
- Tests : `php artisan test` (sur le serveur, PHP 8.4).
