#!/bin/bash
# Données du tableau de bord du panneau (une fois, en root) : inventaire du serveur toutes les 15 min (wintg-inventaire),
# lu par le panneau dans /srv/sites/wintg.org/donnees/. Les mesures Hostinger sont lues par le panneau lui-même.
set -euo pipefail
install -m 755 "$(dirname "$0")/wintg-inventaire" /usr/local/sbin/wintg-inventaire
cat > /etc/systemd/system/wintg-inventaire.service <<'UNIT'
[Unit]
Description=Inventaire du serveur pour le panneau wintg.org

[Service]
Type=oneshot
ExecStart=/usr/local/sbin/wintg-inventaire
Nice=10
IOSchedulingClass=idle
UNIT
cat > /etc/systemd/system/wintg-inventaire.timer <<'UNIT'
[Unit]
Description=Inventaire du serveur toutes les 15 minutes

[Timer]
OnBootSec=2min
OnUnitActiveSec=15min

[Install]
WantedBy=timers.target
UNIT
systemctl daemon-reload
systemctl enable --now wintg-inventaire.timer
systemctl start wintg-inventaire.service
echo "OK inventaire"
