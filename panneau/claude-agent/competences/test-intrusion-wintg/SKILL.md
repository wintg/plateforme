---
name: test-intrusion-wintg
description: Test d'intrusion et audit de sécurité de CE serveur wintg-fr1 (2.24.63.55) et des domaines qu'il héberge, autorisé par Wintg. À utiliser quand un administrateur demande de pirater, attaquer, tester ou auditer la sécurité du serveur, ou pour la tâche planifiée de sécurité.
---

# Test d'intrusion de wintg-fr1

Autorisation : Wintg, propriétaire du serveur, demande ces tests. **Périmètre : 2.24.63.55 et les domaines qui pointent dessus
(voir `/etc/caddy/sites/*.caddy`). Jamais une autre adresse, jamais un service tiers** (Hostinger, Cloudflare, Telegram, Anthropic…).
Pas de déni de service : débit limité (nmap `-T3`, nikto `-Pause 1`), une seule chose à la fois, rien qui remplit le disque.

## Méthode (du plus probable au plus rare)

1. **Surface** : `sudo ss -tulpn` (ce qui écoute), `sudo ufw status verbose`, `nmap -Pn -T3 --top-ports 1000 2.24.63.55`
   puis `nmap -Pn -sU --top-ports 50 2.24.63.55`. Tout port ouvert sur l'extérieur hors 52022/80/443 = faille.
2. **SSH** : `sudo sshd -T | grep -Ei 'passwordauth|permitroot|pubkey|kbdinteractive|maxauth|allowtcp|x11'`, algorithmes
   (`nmap -p52022 --script ssh2-enum-algos 2.24.63.55`). Mot de passe coupé, root par clé seulement.
3. **Web et TLS** (chaque domaine) : `testssl --quiet --severity MEDIUM https://domaine`, en-têtes (`curl -sI`), fichiers
   exposés (`/.env`, `/.git/`, `/storage/logs/laravel.log`, `/phpinfo.php`, `/vendor/`, sauvegardes `.zip/.sql`), listage de
   dossiers, `nikto -h https://domaine -Tuning 123bde -Pause 1 -maxtime 15m`. Codes 200 sur un fichier sensible = faille grave.
4. **Applications** (Laravel) : `APP_DEBUG` faux, `APP_ENV=production`, droits de `storage/` et `.env` (600), routes d'admin
   protégées, limites d'essais sur les connexions, CSRF, en-têtes CSP.
5. **Système** : `sudo lynis audit system --quick --no-colors | tail -40`, paquets à mettre à jour
   (`apt list --upgradable`), comptes (`awk -F: '$3>=1000' /etc/passwd`, `sudo -l -U <compte>`), fichiers SUID inhabituels
   (`sudo find / -xdev -perm -4000 -newer /etc/hostname 2>/dev/null`), crons, services en échec, `sudo cscli alerts list -l 20`,
   `sudo fail2ban-client status sshd`, intégrité (`sudo aide --check` est long : seulement si demandé).
6. **Bases et services internes** : MariaDB, Redis, Docker n'écoutent que sur 127.0.0.1 ; pas d'utilisateur MariaDB sans mot
   de passe ; Redis exige un mot de passe ; aucun conteneur `--privileged` ni port publié sur 0.0.0.0.

## Quand tu trouves une faille

- Classe-la : **grave** (accès possible, fuite de données), **moyenne**, **faible**.
- Corrige tout de suite si c'est sûr, avec la compétence `intervention-serveur` (copie, validation, rechargement, vérification),
  puis **refais le test** pour prouver que c'est fermé.
- Si la correction peut couper un site, l'accès SSH ou le pare-feu : ne la fais pas, explique-la dans les points à décider.

## Rapport

Une ligne de bilan, puis par faille : gravité, ce qui était ouvert, ce que tu as fait (✅) ou ce qu'il faut décider (⚠️).
Jamais de mot de passe, clé ou jeton dans le rapport. Si rien n'est trouvé, dis-le simplement.
