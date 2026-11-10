---
name: audit-securite-wintg
description: Audit de sécurité COMPLET et offensif de CE serveur wintg-fr1 (2.24.63.55) et des domaines qu'il héberge, autorisé par Wintg - tous les tests (réseau, web, TLS, DNS, courriel, système, élévation de droits, secrets, conteneurs, bases, dépendances, surveillance), en pensant comme un attaquant, puis correction. À utiliser dès qu'on parle de sécurité, de pirater, attaquer, tester, auditer ou durcir le serveur, et pour la tâche planifiée de sécurité.
---

# Audit de sécurité offensif de wintg-fr1

**Autorisation** : Wintg, propriétaire, demande ces tests. **Périmètre : 2.24.63.55 et les domaines qui pointent dessus**
(`grep -h '^[a-z0-9.-]* {' /etc/caddy/sites/*.caddy`). Jamais une autre adresse ni un service tiers (Hostinger, Cloudflare,
Telegram, Anthropic, PayDunya…). **Jamais de déni de service** : débit limité (nmap `-T3`, ffuf `-rate 20`, sqlmap `--delay 1`),
rien qui remplit le disque ou bloque un site. Le serveur est sur la liste blanche de CrowdSec : tes attaques ne le bannissent pas.

**État d'esprit** : tu es un attaquant patient. Pour chaque domaine : 1) ce qu'un inconnu voit d'Internet, 2) ce qu'un compte
web compromis permet, 3) ce que l'utilisateur `wintg` ou un service compromis permet (élévation de droits). Une faille = une
preuve (commande + résultat). Pas de « peut-être » dans le rapport : prouve ou écarte.

**Vitesse** : lance un agent `auditeur-securite` par domaine ci-dessous, en parallèle, puis regroupe leurs preuves.

## 1. Réseau et services
- Ports vus de dehors : `nmap -Pn -T3 -sV --top-ports 2000 2.24.63.55`, UDP `nmap -Pn -sU --top-ports 100 2.24.63.55`, IPv6 aussi.
  Attendu ouvert : 52022, 80, 443 (tcp et udp). Tout le reste = faille.
- Ce qui écoute dedans : `sudo ss -tulpn` ; MariaDB, Redis, Docker, Caddy admin (2019), PHP-FPM, le service Claude (7801) :
  127.0.0.1 ou socket seulement. Essaie de les joindre depuis l'adresse publique.
- SSH : `sudo sshd -T` (mot de passe, root, kbdinteractive, MaxAuthTries, tunnels, X11), algorithmes faibles
  (`nmap -p52022 --script ssh2-enum-algos,ssh-auth-methods 2.24.63.55`). Pare-feu : `sudo ufw status verbose`, `sudo nft list ruleset | head -80`.

## 2. Web et applications (chaque domaine)
- Empreinte : `whatweb -a 3 https://domaine`, en-têtes (`curl -sI`), versions affichées (Server, X-Powered-By), pages d'erreur bavardes.
- Fichiers et dossiers cachés : `ffuf -u https://domaine/FUZZ -w /usr/share/dirb/wordlists/common.txt -rate 20 -mc 200,301,302,403`
  et les classiques `/.env`, `/.git/HEAD`, `/storage/logs/laravel.log`, `/vendor/`, `/phpinfo.php`, `/.DS_Store`, `/backup.zip`, `/*.sql`,
  `/server-status`, `/telescope`, `/horizon`, `/_ignition`. Un 200 sur un fichier sensible = grave.
- Applications (Laravel…) : `APP_DEBUG`, `APP_ENV`, droits de `.env` et `storage/`, routes d'admin sans connexion, limites
  d'essais (connexion, mot de passe oublié, OTP : 30 essais lents, pas plus), CSRF, cookies (Secure, HttpOnly, SameSite),
  CSP et en-têtes, CORS (`Origin: https://evil.example`), redirections ouvertes, téléversement de fichiers (extension, type,
  exécution dans `public/`), traversée de chemins, IDOR (changer un identifiant dans l'URL), injections :
  `wapiti -u https://domaine -m sql,xss,exec,file,ssrf,redirect,crlf --max-scan-time 900 -f txt -o /tmp/wapiti`,
  `sqlmap -u "URL?param=1" --batch --level 2 --risk 1 --delay 1` seulement sur les paramètres repérés.
  `nikto -h https://domaine -Pause 1 -maxtime 15m`.
- Failles connues (des milliers de modèles) : `nuclei -u https://domaine -severity low,medium,high,critical -rl 20 -silent`.
- Attaque complète comme un pirate (OWASP ZAP, dans Docker ; rapports dans `sorties/zap/`) :
  passive d'abord `docker run --rm --network host -v /home/wintg/projets/sorties/zap:/zap/wrk zaproxy/zap-stable:20261026 zap-baseline.py -t https://domaine -r zap-domaine.html`,
  puis active `… zap-full-scan.py -t https://domaine -m 10 -r zap-complet-domaine.html` (seulement sur nos sites, une à la fois).
- Code des sites : `semgrep scan --metrics=off --quiet --config p/php --config p/javascript --config p/secrets --config p/owasp-top-ten /srv/sites/<site>/app`
  (injections, secrets dans le code, mauvaises pratiques) ; prouve chaque alerte en lisant le code avant de la classer.
- Panneau wintg.org : seule la page de connexion est publique ; `/claude/*`, `/tableau`… doivent rediriger sans session.

## 3. TLS, DNS et courriel
- `testssl --quiet --severity LOW https://domaine` et `sslscan domaine` : protocoles, chiffrements, certificat, HSTS, OCSP.
- DNS : `dig +short` A/AAAA/CAA/MX/TXT, SPF, DKIM, DMARC (`_dmarc`), enregistrements qui pointent vers rien (prise de
  sous-domaine), transfert de zone refusé (`dig axfr`).
- Courriel : Postfix local seulement (`ss -tlpn | grep :25`), pas de relais ouvert.

## 4. Système et élévation de droits
- `sudo lynis audit system --quick --no-colors | tail -60` (avertissements et suggestions).
- Comptes : UID 0 en double, comptes sans mot de passe (afficher seulement le nom, jamais l'empreinte), shells des comptes
  de service, `sudo -l -U <compte>` pour chaque compte humain ou de service.
- Élévation : binaires SUID/SGID inhabituels (`sudo find / -xdev \( -perm -4000 -o -perm -2000 \) 2>/dev/null`), capacités
  (`getcap -r / 2>/dev/null`), crons et timers modifiables par un autre que root, scripts lancés par root mais modifiables
  (`/usr/local/bin`, `/root/wintg`), PATH, groupes puissants (`docker`, `adm`, `sudo`), services systemd en root sans raison,
  noyau et paquets avec CVE (`apt list --upgradable`, `pro security-status` si présent).
- Durcissement : sysctl, AppArmor (`sudo aa-status`), auditd, montages (`noexec` sur /tmp et /dev/shm), umask.

## 5. Secrets et fichiers
- Secrets lisibles par trop de monde : `.env`, clés, `*.pass`, sauvegardes (`sudo find /srv /home /etc -perm -o+r \( -name '*.env' -o -name '*.key' -o -name '*.pass' \)`),
  dépôts git avec secrets dans l'historique, mots de passe en clair dans les journaux, les crons ou `ps`.
- Droits des sites (`/srv/sites`), du dépôt de sauvegardes, de `/etc/wintg` (700). **Ne jamais afficher le contenu d'un secret** :
  dis seulement « lisible par X ».

## 6. Conteneurs et bases
- Docker : conteneurs `--privileged`, montages de `/` ou de la socket Docker, ports publiés sur 0.0.0.0, images anciennes.
- MariaDB : utilisateurs sans mot de passe, `%` comme hôte, droits trop larges (`sudo mariadb -e "SELECT user,host FROM mysql.user"`), écoute réseau.
- Redis : mot de passe exigé, commandes dangereuses renommées, écoute réseau.

## 7. Dépendances et surveillance
- Applications : `composer audit` et `npm audit --omit=dev` dans chaque site (`/srv/sites/*/app`), versions de PHP et des paquets.
- CVE et secrets oubliés (Trivy) : `trivy fs --quiet --scanners vuln,secret,misconfig --severity HIGH,CRITICAL /srv/sites/<site>`,
  `sudo trivy rootfs --quiet --scanners vuln --severity HIGH,CRITICAL /` (paquets du serveur), `trivy image --quiet --severity HIGH,CRITICAL <image>`
  pour chaque image Docker utilisée.
- Intégrité et maliciels : `sudo rkhunter --check --sk --rwo`, `sudo chkrootkit -q`, ClamAV sur `/srv` et `/tmp`
  (`clamdscan --fdpass`), AIDE seulement si demandé (long).
- Surveillance : les attaques de ce test apparaissent-elles dans CrowdSec (`sudo cscli alerts list -l 20`) et fail2ban ?

## Corriger
- Faille prouvée et correction sûre : applique-la avec la compétence `intervention-serveur` (copie, validation, rechargement),
  lance l'agent `verificateur`, puis **refais l'attaque** pour prouver que c'est fermé.
- Correction qui peut couper un site, l'accès SSH ou le pare-feu, ou qui touche le code d'une application : ne la fais pas,
  décris-la précisément dans les points à décider.

## Rapport
Une ligne de bilan, puis par faille : gravité, preuve courte, ce que tu as fait (✅ corrigé et revérifié) ou ce qu'il faut
décider (⚠️). Ensuite ce qui a été testé et trouvé sain (une ligne par domaine). Jamais de secret dans le rapport.
