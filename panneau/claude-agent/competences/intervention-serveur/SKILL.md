---
name: intervention-serveur
description: Procédure sûre pour modifier la configuration du serveur wintg (Caddy, PHP-FPM, MariaDB, Redis, SSH, pare-feu, sysctl, services) sans casser les sites ni couper l'accès. À utiliser avant tout changement de configuration ou correction de faille.
---

# Intervenir sur le serveur wintg sans rien casser

1. **Comprendre avant de toucher** : lis le fichier concerné (morceau utile seulement), et `CLAUDE.md` pour le plan du serveur.
2. **Copie** : `sudo cp -a fichier fichier.avant-$(date +%Y%m%d-%H%M)` (une copie par intervention).
3. **Modifier** le minimum, avec un commentaire court en français (`# Wintg AAAA-MM-JJ : raison`).
4. **Valider** avant de recharger :
   - Caddy : `caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile`
   - PHP-FPM : `sudo php-fpm8.4 -t` (ou 8.3)
   - SSH : `sudo sshd -t` (et ne JAMAIS fermer le port 52022 ni couper l'accès par clé)
   - MariaDB : `sudo mariadbd --validate-config` ; sysctl : `sudo sysctl -p fichier` ; nftables : `sudo nft -c -f fichier`
5. **Recharger** plutôt que redémarrer (`sudo systemctl reload caddy`, `php8.4-fpm`…), puis **vérifier** :
   `systemctl is-active <service>`, `curl -sI https://<site>` (code 200/302 attendu), `sudo journalctl -u <service> -n 20 --no-pager`.
6. **En cas de problème** : remets la copie (`sudo cp -a fichier.avant-… fichier`), recharge, vérifie. Dis-le dans le rapport.

Jamais : redémarrer le serveur, couper UFW/CrowdSec, changer le port SSH, supprimer une sauvegarde ou une base, sans
l'accord explicite d'un administrateur. Les garde-fous du panneau bloquent ou demandent un accord pour ces actions.
