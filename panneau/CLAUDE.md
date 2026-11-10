# Panneau Wintg (wintg.org)

Le panneau d'administration interne des serveurs Wintg. **Pas de vente d'hébergement** : seulement des administrateurs.
Laravel 13 (PHP 8.4), base **SQLite** (le panneau doit marcher même si MariaDB est en panne).

- Serveur : wintg-fr1 (2.24.63.55, SSH port 52022). Code dans `/srv/sites/wintg.org/app`, utilisateur Linux `panneau`,
  réserve PHP-FPM `/run/php/panneau.sock`, site Caddy `/etc/caddy/sites/wintg.org.caddy`.
- `.env`, base et clés restent sur le serveur, jamais dans le dépôt. Mise en ligne : `deploy.sh` depuis le PC.
- **Jamais indexé** : `robots.txt` (Disallow: /), balise `robots noindex` dans `layouts/base`, en-tête `X-Robots-Tag` (Caddy).
- Connexion (`ConnexionController`) : la racine `/` EST la page de connexion. Identifiant (sans tenir compte des
  majuscules) + mot de passe (empreinte argon2id). 5 essais ratés par identifiant + IP = 15 min de blocage, 20 par IP = 1 h.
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
- **Volet Claude** (bouton en haut à droite, sur toutes les pages) : UNE discussion partagée par tous les administrateurs
  avec Claude sur le serveur. Service local `claude-agent/agent.mjs` (Agent SDK, figé) installé dans `/opt/wintg-claude`,
  unité systemd `wintg-claude` sous l'utilisateur `wintg` (dossier `/home/wintg/projets`), écoute 127.0.0.1:7801 avec un
  secret partagé (`/etc/wintg/claude-agent.env` + `CLAUDE_AGENT_SECRET` du .env ; installation : `serveur/claude-agent.sh`).
  Fil gardé dans `/home/wintg/.wintg-claude/fil.jsonl` (+ images), session reprise après redémarrage. Lire est libre (sauf
  secrets : .env, /etc/wintg, /proc, .ssh…), toute commande ou modification attend « Autoriser » dans le volet.
  `ClaudeController` relaie (fil, message + 5 images, décision, arrêt, image) ; le fil est dessiné par
  `resources/js/claude.js` (textContent seulement, petit Markdown maison). La clé API Claude est collée dans la vue
  d'ensemble (carte PROVISOIRE, table `reglages`, chiffrée avec APP_KEY, jamais réaffichée) et part avec chaque message.
  Les discussions de l'application Claude (environnement SSH) ne sont PAS dans ce volet.
- Aperçus des pages connectées : jamais avec le vrai compte sur wintg.org ; rendu sur le serveur avec de faux comptes en
  base `:memory:`, copié dans `public/_apercu/` (exclu de git ET de deploy.sh).
- Tests : `php artisan test` (sur le serveur, PHP 8.4).
