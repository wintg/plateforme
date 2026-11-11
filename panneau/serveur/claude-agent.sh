#!/bin/bash
# Installation du service Claude du panneau sur le serveur wintg (une seule fois, en root ; relancer sans risque).
# - Code dans /opt/wintg-claude (root), le service tourne sous l'utilisateur wintg, dossier de travail /home/wintg/projets.
# - Secret partagé panneau <-> service : créé ici, jamais affiché (/etc/wintg/claude-agent.env + .env du panneau).
# - La clé API Claude n'est PAS ici : elle est collée dans le panneau, gardée chiffrée dans sa base.
set -euo pipefail
D=/srv/sites/wintg.org/app
S=/opt/wintg-claude

install -d -o wintg -g wintg -m 755 /home/wintg/projets
install -d -o root -g root -m 755 "$S"

# --- Secret partagé (créé une fois) ---
if [ ! -s /etc/wintg/claude-agent.env ]; then
  umask 077
  echo "WINTG_CLAUDE_SECRET=$(openssl rand -hex 32)" > /etc/wintg/claude-agent.env
fi
chown root:root /etc/wintg/claude-agent.env
chmod 600 /etc/wintg/claude-agent.env
SECRET=$(grep -E '^WINTG_CLAUDE_SECRET=' /etc/wintg/claude-agent.env | cut -d= -f2-)
grep -q '^CLAUDE_AGENT_URL=' "$D/.env" || echo 'CLAUDE_AGENT_URL=http://127.0.0.1:7801' >> "$D/.env"
if grep -q '^CLAUDE_AGENT_SECRET=' "$D/.env"; then
  sed -i "s|^CLAUDE_AGENT_SECRET=.*|CLAUDE_AGENT_SECRET=${SECRET}|" "$D/.env"
else
  echo "CLAUDE_AGENT_SECRET=${SECRET}" >> "$D/.env"
fi
unset SECRET

# --- Le service ---
cat > /etc/systemd/system/wintg-claude.service <<'EOF'
[Unit]
Description=Claude du panneau Wintg (Agent SDK, une discussion partagée)
After=network-online.target
Wants=network-online.target

[Service]
User=wintg
Group=wintg
WorkingDirectory=/home/wintg/projets
EnvironmentFile=/etc/wintg/claude-agent.env
EnvironmentFile=-/etc/wintg/telegram.env
Environment=HOME=/home/wintg NODE_ENV=production WINTG_CLAUDE_PORT=7801 WINTG_CLAUDE_CWD=/home/wintg/projets
ExecStart=/usr/bin/node /opt/wintg-claude/agent.mjs
Restart=always
RestartSec=3
TimeoutStopSec=15
MemoryMax=6G

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable wintg-claude -q

# --- PHP du panneau : jusqu'à 10 fichiers de 20 Mo par message ---
P=/etc/php/8.4/fpm/pool.d/panneau.conf
sed -i 's|^php_admin_value\[upload_max_filesize\].*|php_admin_value[upload_max_filesize] = 20M|; s|^php_admin_value\[post_max_size\].*|php_admin_value[post_max_size] = 64M|' "$P"
grep -q 'max_file_uploads' "$P" || echo 'php_admin_value[max_file_uploads] = 12' >> "$P"
systemctl reload php8.4-fpm

echo "OK service Claude installé (démarrage par deploy.sh)"
