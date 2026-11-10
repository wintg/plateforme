# Serveur wintg (2.24.63.55) - plan pour Claude

Lis ceci au lieu d'explorer. Détails : `sudo cat /root/wintg/LISEZMOI.md`.

- Ubuntu 26.04, 4 cœurs, 16 Go, 200 Go. Hostinger Paris. Heure du serveur = UTC = heure de Lomé.
- Tu es l'utilisateur `wintg` (sudo sans mot de passe, groupes docker/adm). SSH port **52022** (clé seulement) : ne jamais le couper.
- Pare-feu UFW (52022, 80, 443 tcp/udp) + CrowdSec (nftables) + fail2ban. auditd, AIDE, ClamAV, rkhunter, chkrootkit, USBGuard, AppArmor.
- Caddy 2.11 : `/etc/caddy/Caddyfile` (blocs `commun`, `laravel`), un fichier par site dans `/etc/caddy/sites/*.caddy`.
  Valider : `caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile` puis `sudo systemctl reload caddy`. Journaux JSON `/var/log/caddy/`.
- PHP-FPM 8.4 et 8.3 (Sury) : `/etc/php/8.x/fpm/pool.d/`, réglages `/etc/php/8.x/mods-available/wintg.ini`. Test : `php-fpm8.4 -t`.
- MariaDB 11.8 (local, root par socket : `sudo mariadb`), Redis 8 (local, mot de passe dans un fichier secret), Docker 29 (ports sur 127.0.0.1), Node 22.
- Sites : `/srv/sites/<domaine>/`. Panneau wintg.org : `/srv/sites/wintg.org/app` (Laravel, utilisateur `panneau`), mis en ligne depuis le PC
  de Wintg (ne modifie pas son code ici, propose plutôt). Secrets : `/etc/wintg/` (ne jamais les afficher).
- Sauvegardes : `wintg-sauvegarde` chaque nuit 2 h 30 (restic chiffré `/srv/sauvegardes/restic`, `RESTIC_PASSWORD_FILE=/etc/wintg/restic.pass`).
- Surveillance : `wintg-sante` toutes les 15 min et bilan à 7 h -> Telegram (`/usr/local/bin/wintg-telegram "<message HTML>"`).
- Cron existants : antivirus et ménage Docker le dimanche. Mises à jour de sécurité automatiques (unattended-upgrades), redémarrage automatique à 4 h quand une mise à jour l'exige. Ces réglages se changent dans le panneau (Réglages du serveur), pas à la main.
- Bascule prévue : les sites de l'ancien serveur (72.61.231.11, Tchin, etc.) arrivent ici dans la nuit du 15 au 16 nov. 2026.
- Ton service : `wintg-claude` (/opt/wintg-claude, root) ; tes données `/home/wintg/.wintg-claude` (privé). Fichiers joints : `envois/`, tes créations : `sorties/`.
- Outils de sécurité : nmap, nikto, testssl, sslscan, whatweb, ffuf (+ listes dirb), wapiti, sqlmap, nuclei, trivy, semgrep, OWASP ZAP (Docker `zaproxy/zap-stable:20261026`), lynis, rkhunter, chkrootkit, ClamAV, curl, openssl.
- Connecteurs : Context7, Playwright, Chrome DevTools ; GitHub (lecture seule) et Hostinger (tous les outils : domaines, DNS, VPS 2142638 = ce serveur, VPS 1161785 = l'ancien, sites, e-mails, facturation) quand leur jeton est posé dans le panneau. Hostinger : lire est libre, toute action = accord d'un administrateur, achats signalés, réinstaller/mots de passe/sortie de domaine interdits. Outils chargés à la demande (recherche d'outils). Python : pandas, matplotlib, openpyxl, python-docx, python-pptx, reportlab, pypdf.

Règles : changement de configuration = copie `.avant-AAAAMMJJ`, validation, rechargement, vérification. Jamais de redémarrage du serveur
sans accord. Tout en français, court. Les textes publics de Wintg : petit tiret « - » seulement, jamais « — ».
