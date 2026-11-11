#!/bin/bash
# Outils de Claude sur le serveur wintg (une fois, en root ; relancer sans risque), le 10 nov. 2026 :
# - tests de sécurité (nmap, nikto, testssl.sh, sslscan) et Python pour créer fichiers et graphiques ;
# - navigateur Chromium pour le connecteur Playwright (utilisateur wintg) ;
# - compétences officielles d'Anthropic (github.com/anthropics/skills, Apache 2.0, version d'au moins deux semaines) ;
# - accès Telegram pour les rapports des tâches planifiées ; envois jusqu'à 10 fichiers ; en-têtes Caddy (caméra, aperçus isolés).
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

apt-get install -y -qq nmap nikto testssl.sh sslscan whatweb ffuf dirb wapiti sqlmap jq python3-venv \
  python3-matplotlib python3-pandas python3-openpyxl python3-docx python3-reportlab python3-pypdf python3-pil >/dev/null
# python-pptx n'est pas dans Ubuntu : environnement Python à part (qui voit aussi les paquets du système), en tête du PATH du service
[ -x /opt/wintg-python/bin/python3 ] || python3 -m venv --system-site-packages /opt/wintg-python
/opt/wintg-python/bin/pip install -q --disable-pip-version-check python-pptx==1.0.2
echo "OK outils"

# --- Navigateur pour Playwright (dépendances système en root, Chromium dans le dossier de wintg) ---
PW=/opt/wintg-claude/node_modules/playwright/cli.js
node "$PW" install-deps chromium >/dev/null 2>&1 || echo "Attention : dépendances de Chromium incomplètes"
sudo -u wintg -H node "$PW" install chromium >/dev/null
echo "OK navigateur"

# --- Compétences officielles, figées sur une version publiée avant le 27 oct. 2026 ---
T=$(mktemp -d)
git clone -q https://github.com/anthropics/skills.git "$T/s"
git -C "$T/s" checkout -q "$(git -C "$T/s" rev-list -1 --before=2026-10-27T00:00:00Z HEAD)"
install -d -o wintg -g wintg -m 750 /home/wintg/.claude /home/wintg/.claude/skills
for s in pdf docx xlsx pptx webapp-testing frontend-design skill-creator web-artifacts-builder doc-coauthoring; do
  [ -d "$T/s/skills/$s" ] && rsync -a --delete "$T/s/skills/$s/" "/home/wintg/.claude/skills/$s/"
done
echo "Compétences officielles : $(git -C "$T/s" log -1 --format='%h du %cd' --date=short)"
rm -rf "$T"
chown -R wintg:wintg /home/wintg/.claude/skills

# --- Le service lit aussi les accès Telegram (rapports des tâches) ; il ne les transmet jamais à Claude ---
U=/etc/systemd/system/wintg-claude.service
grep -q 'telegram.env' "$U" || sed -i 's|^EnvironmentFile=/etc/wintg/claude-agent.env$|EnvironmentFile=/etc/wintg/claude-agent.env\nEnvironmentFile=-/etc/wintg/telegram.env|' "$U"
grep -q '^Environment=PATH=' "$U" || sed -i 's|^ExecStart=|Environment=PATH=/opt/wintg-python/bin:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin\nExecStart=|' "$U"
systemctl daemon-reload
systemctl restart wintg-claude

# --- PHP du panneau : jusqu'à 10 fichiers de 20 Mo par message ---
P=/etc/php/8.4/fpm/pool.d/panneau.conf
sed -i 's|^php_admin_value\[upload_max_filesize\].*|php_admin_value[upload_max_filesize] = 20M|; s|^php_admin_value\[post_max_size\].*|php_admin_value[post_max_size] = 64M|; s|^php_admin_value\[max_file_uploads\].*|php_admin_value[max_file_uploads] = 12|' "$P"
systemctl reload php8.4-fpm

# --- Caddy : caméra autorisée (photo dans le volet), fichiers créés par Claude affichés dans un bac à sable ---
C=/etc/caddy/sites/wintg.org.caddy
cp -a "$C" "$C.avant-$(date +%Y%m%d-%H%M)"
cat > "$C" <<'EOF'
# Panneau Wintg (10 nov. 2026)
www.wintg.org {
	redir https://wintg.org{uri} permanent
}

wintg.org {
	import commun
	header {
		X-Robots-Tag "noindex, nofollow, noarchive, nosnippet, noimageindex"
		Permissions-Policy "camera=(self), microphone=(), geolocation=(), payment=(), usb=()"
		Cross-Origin-Opener-Policy "same-origin"
		Cross-Origin-Resource-Policy "same-origin"
	}
	# Les pages du panneau : politique stricte
	@page not path /claude/fichier/*
	header @page {
		X-Frame-Options "DENY"
		Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; media-src 'self'; font-src 'self'; connect-src 'self'; form-action 'self'; frame-src 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'"
	}
	# Fichiers créés par Claude (graphiques, schémas HTML) : affichés dans le volet, isolés (bac à sable, sans cookies ni réseau)
	@fichier path /claude/fichier/*
	header @fichier {
		X-Frame-Options "SAMEORIGIN"
		Content-Security-Policy "sandbox allow-scripts allow-downloads; default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data: blob:; font-src data:; media-src data: blob:; frame-ancestors 'self'; base-uri 'none'; form-action 'none'"
	}
	@statique path /css/* /js/* /fonts/* /img/* /favicon.svg
	header @statique Cache-Control "public, max-age=604800"
	root * /srv/sites/wintg.org/app/public
	php_fastcgi unix//run/php/panneau.sock
	file_server
}
EOF
if caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile >/dev/null 2>&1; then
  systemctl reload caddy
  echo "OK Caddy"
else
  cp -a "$(ls -t "$C".avant-* | head -1)" "$C"
  echo "Caddy refusé : ancienne configuration remise"
fi
