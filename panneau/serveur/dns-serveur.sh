#!/bin/bash
# Nos serveurs de noms : ns1.wintg.org et ns2.wintg.org (PowerDNS sur ce serveur).
# Faisant autorité seulement (jamais résolveur pour les autres), transferts de zone fermés.
# Les zones sont une COPIE de celles de Hostinger, tenue à jour par le panneau (php artisan panneau:dns-copie,
# toutes les 15 min et après chaque modification dans Administration DNS) par l'API locale 127.0.0.1:8081.
# Relançable sans risque : bash dns-serveur.sh
set -euo pipefail
IP4=2.24.63.55
IP6=2a02:4780:83:3c2b::1
ENVF=/srv/sites/wintg.org/app/.env
DB=/var/lib/powerdns/pdns.sqlite3
CONF=/etc/powerdns/pdns.d/wintg.conf

DEBIAN_FRONTEND=noninteractive apt-get install -y -q pdns-server pdns-backend-sqlite3 sqlite3 >/dev/null
systemctl stop pdns 2>/dev/null || true
rm -f /etc/powerdns/pdns.d/bind.conf   # le moteur « bind » du paquet ne sert pas

# Base des zones
install -d -o pdns -g pdns -m 750 /var/lib/powerdns
[ -s "$DB" ] || sqlite3 "$DB" < /usr/share/pdns-backend-sqlite3/schema/schema.sqlite3.sql
chown pdns:pdns "$DB"; chmod 640 "$DB"

# Clé de l'API locale : en clair seulement dans le .env du panneau, hachée dans la configuration de PowerDNS
HACHE=$(grep -oP '^api-key=\K.*' "$CONF" 2>/dev/null || true)
if ! grep -q '^PDNS_CLE=' "$ENVF"; then
  CLE=$(openssl rand -hex 32)
  printf '\n# Nos serveurs de noms (PowerDNS, API locale 127.0.0.1:8081)\nPDNS_CLE=%s\n' "$CLE" >> "$ENVF"
  HACHE=$(printf %s "$CLE" | pdnsutil hash-password)
  unset CLE
elif [ -z "$HACHE" ]; then
  HACHE=$(grep -oP '^PDNS_CLE=\K.*' "$ENVF" | tr -d '\n' | pdnsutil hash-password)
fi

cat > "$CONF" <<EOF
# Nos serveurs de noms (installé par dns-serveur.sh) : faisant autorité seulement, aucune récursion
launch=gsqlite3
gsqlite3-database=$DB
local-address=$IP4, $IP6
local-port=53
version-string=anonymous
default-soa-content=ns1.wintg.org. hostmaster.wintg.org. 0 10800 3600 604800 300
default-ttl=3600
# ALIAS (racine d'un domaine vers un autre nom) : résolu par le résolveur local du serveur
expand-alias=yes
resolver=127.0.0.53
# API locale pour le panneau
api=yes
api-key=$HACHE
webserver=yes
webserver-address=127.0.0.1
webserver-port=8081
webserver-allow-from=127.0.0.1,::1
loglevel=4
EOF
chown root:pdns "$CONF"; chmod 640 "$CONF"
# Transferts de zone : réglés par la page Configuration multi-serveur (wintg-reglages) ; fermés au départ
MULTI=/etc/powerdns/pdns.d/wintg-multi.conf
[ -f "$MULTI" ] || printf '# Serveurs liés (page Configuration multi-serveur du panneau) : aucun, transferts de zone fermés\nprimary=no\ndisable-axfr=yes\n' > "$MULTI"
chown root:pdns "$MULTI"; chmod 640 "$MULTI"

install -d /etc/systemd/system/pdns.service.d
cat > /etc/systemd/system/pdns.service.d/wintg.conf <<'EOF'
[Unit]
After=network-online.target
Wants=network-online.target
[Service]
Restart=on-failure
RestartSec=5
EOF
systemctl daemon-reload
systemctl enable --now pdns >/dev/null 2>&1
sleep 2
systemctl is-active --quiet pdns || { journalctl -u pdns -n 20 --no-pager; exit 1; }

# Pare-feu : port 53 ouvert, mais au plus 20 questions par seconde et par adresse (jamais « amplificateur »)
ufw allow 53 comment 'DNS ns1/ns2.wintg.org' >/dev/null
for v in 4 6; do
  if [ $v = 4 ]; then f=/etc/ufw/before.rules; c=ufw-before-input; ipt=iptables; m=""
  else f=/etc/ufw/before6.rules; c=ufw6-before-input; ipt=ip6tables; m="--hashlimit-srcmask 64"; fi
  grep -q 'wintg-dns' "$f" && continue
  regle="-p udp --dport 53 -m hashlimit --hashlimit-above 20/sec --hashlimit-burst 40 --hashlimit-mode srcip $m --hashlimit-name wintg-dns$v -j DROP"
  # La règle doit être acceptée telle quelle avant de toucher au fichier
  $ipt -N wintg-essai-dns; $ipt -A wintg-essai-dns $regle; $ipt -F wintg-essai-dns; $ipt -X wintg-essai-dns
  grep -q '^# End required lines' "$f"
  cp -a "$f" "$f.avant-dns"
  sed -i "/^# End required lines/a # wintg-dns : au plus 20 questions DNS par seconde et par adresse\n-A $c $regle" "$f"
done
if ! ufw reload >/dev/null; then
  for f in /etc/ufw/before.rules /etc/ufw/before6.rules; do [ -f "$f.avant-dns" ] && cp -a "$f.avant-dns" "$f"; done
  ufw reload; echo "Pare-feu : règle refusée, ancien fichier remis"; exit 1
fi

# Surveillance (alerte Telegram si le service s'arrête)
grep -q ' pdns' /usr/local/bin/wintg-sante || sed -i 's/^SERVICES="\(.*\)"/SERVICES="\1 pdns"/' /usr/local/bin/wintg-sante

# Le panneau relit son .env
cd /srv/sites/wintg.org/app && sudo -u panneau php artisan config:cache >/dev/null
echo "OK : PowerDNS en marche sur $IP4 et $IP6 (port 53), API sur 127.0.0.1:8081"
