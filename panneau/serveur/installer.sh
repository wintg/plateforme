#!/bin/bash
# Installation du panneau sur wintg-fr1 (une seule fois, en root) : réserve PHP-FPM, .env, droits, site Caddy.
# Le .env et la base restent sur le serveur. Les accès Telegram sont copiés depuis /etc/wintg/telegram.env.
set -euo pipefail
D=/srv/sites/wintg.org/app

# --- Réserve PHP-FPM à part (utilisateur panneau) ---
cat > /etc/php/8.4/fpm/pool.d/panneau.conf <<'EOF'
; Panneau Wintg (wintg.org)
[panneau]
user = panneau
group = panneau
listen = /run/php/panneau.sock
listen.owner = caddy
listen.group = caddy
listen.mode = 0660
pm = ondemand
pm.max_children = 8
pm.process_idle_timeout = 30s
pm.max_requests = 500
request_terminate_timeout = 120s
request_slowlog_timeout = 5s
slowlog = /var/log/php8.4-fpm-panneau-lent.log
php_admin_value[open_basedir] = /srv/sites/wintg.org/:/tmp/:/proc/meminfo:/proc/loadavg:/proc/uptime:/proc/cpuinfo
php_admin_value[disable_functions] = exec,shell_exec,system,passthru,popen,proc_open,pcntl_exec
php_admin_value[upload_max_filesize] = 20M
php_admin_value[post_max_size] = 64M
php_admin_value[max_file_uploads] = 12
php_admin_flag[expose_php] = off
php_admin_value[error_log] = /srv/sites/wintg.org/app/storage/logs/php.log
EOF
systemctl reload php8.4-fpm

# --- .env de production (APP_KEY gardée) ---
CLE=$(grep -E '^APP_KEY=' "$D/.env" | cut -d= -f2-)
. /etc/wintg/telegram.env
sudo -u panneau cp "$D/.env.example" "$D/.env.nouveau"
sed -i "s|^APP_KEY=.*|APP_KEY=${CLE}|" "$D/.env.nouveau"
sed -i "s|^DB_CONNECTION=.*|DB_CONNECTION=sqlite\nDB_DATABASE=$D/database/panneau.sqlite|" "$D/.env.nouveau"
sed -i "s|^TELEGRAM_TOKEN=.*|TELEGRAM_TOKEN=${TELEGRAM_TOKEN}|; s|^TELEGRAM_CHAT=.*|TELEGRAM_CHAT=${TELEGRAM_CHAT}|" "$D/.env.nouveau"
mv "$D/.env.nouveau" "$D/.env"
chown panneau:panneau "$D/.env"
chmod 600 "$D/.env"
sudo -u panneau touch "$D/database/panneau.sqlite"
chmod 600 "$D/database/panneau.sqlite"
rm -f "$D/database/database.sqlite"

# --- Caddy lit seulement public/ (droits par ACL, le reste du code lui est fermé) ---
setfacl -m u:caddy:x /srv/sites/wintg.org "$D"
setfacl -R -m u:caddy:rX "$D/public"
setfacl -R -d -m u:caddy:rX "$D/public"

# --- Site Caddy : wintg.org (www renvoie vers wintg.org), jamais indexé, en-têtes stricts ---
cat > /etc/caddy/sites/wintg.org.caddy <<'EOF'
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
	@page not path /claude/fichier/*
	header @page {
		X-Frame-Options "DENY"
		Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; media-src 'self'; font-src 'self'; connect-src 'self'; form-action 'self'; frame-src 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'"
	}
	# Fichiers créés par Claude : affichés dans le volet, isolés (voir serveur/claude-outils.sh)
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
caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile 2>&1 | tail -1
systemctl reload caddy
# --- Planificateur Laravel (vérification des sites chaque minute) ---
cat > /etc/cron.d/wintg-panneau <<'EOF2'
* * * * * panneau cd /srv/sites/wintg.org/app && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
EOF2
chmod 644 /etc/cron.d/wintg-panneau

echo "OK installation du panneau"
