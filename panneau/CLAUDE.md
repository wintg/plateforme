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
  1.111vw ordinateur), jamais de px. Aucun script ni style écrit dans les pages (politique CSP stricte) : tout dans
  `public/js/panneau.js` et `public/css/panneau.css`. Pas de `<select>` ni d'`alert/confirm` : fenêtres `<dialog>`.
- Tests : `php artisan test` (sur le serveur, PHP 8.4).
