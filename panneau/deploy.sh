#!/bin/bash
# Mise en ligne du panneau (wintg.org) depuis le PC : envoie le code, installe, migre, teste (--tests), met en cache.
# Usage : bash panneau/deploy.sh [--tests]
set -euo pipefail
cd "$(dirname "$0")"
HOTE=root@2.24.63.55
CLE=~/.ssh/wintg_ops
ARCHIVE=$(mktemp)
tar czf "$ARCHIVE" --exclude=./vendor --exclude=./node_modules --exclude=./public/build --exclude=./.env --exclude='./database/*.sqlite' \
  --exclude='./storage/logs/*' --exclude='./storage/framework/*/*' --exclude=./deploy.sh --exclude=./claude-agent/node_modules --exclude='./bootstrap/cache/*.php' --exclude=./public/_apercu .
scp -q -i $CLE -o IdentitiesOnly=yes "$ARCHIVE" $HOTE:/root/panneau-envoi.tgz
rm -f "$ARCHIVE"
TESTS=${1:-}
ssh -i $CLE -o IdentitiesOnly=yes $HOTE "TESTS='$TESTS' bash -s" <<'DISTANT'
set -euo pipefail
D=/srv/sites/wintg.org/app
N=$(mktemp -d /tmp/panneau-XXXX)
tar xzf /root/panneau-envoi.tgz -C "$N"
rm -f /root/panneau-envoi.tgz
chown -R panneau:panneau "$N"
# Le service Claude (Agent SDK) vit à part : /opt/wintg-claude (root), lancé sous wintg. Redémarré seulement s'il change.
C=/opt/wintg-claude
CHANGE=0
for f in agent.mjs agents.mjs garde.mjs taches.mjs package.json package-lock.json; do
  [ -f "$N/claude-agent/$f" ] || continue
  cmp -s "$N/claude-agent/$f" "$C/$f" || { install -o root -g root -m 644 "$N/claude-agent/$f" "$C/$f"; CHANGE=1; }
done
if [ ! -d "$C/node_modules" ] || ! cmp -s "$C/package.json" "$C/.installe"; then
  (cd "$C" && npm ci --omit=dev --no-audit --no-fund --loglevel=error && cp package.json .installe)
  CHANGE=1
fi
# Le plan du serveur et les compétences sur mesure, lus par Claude (sans redémarrage)
install -o wintg -g wintg -m 640 "$N/claude-agent/CLAUDE.projets.md" /home/wintg/projets/CLAUDE.md
install -d -o wintg -g wintg -m 750 /home/wintg/.claude /home/wintg/.claude/skills
for s in "$N"/claude-agent/competences/*/; do
  rsync -a --delete --chown=wintg:wintg "$s" "/home/wintg/.claude/skills/$(basename "$s")/"
done
if [ "$CHANGE" = 1 ] || ! systemctl is-active -q wintg-claude; then systemctl restart wintg-claude; echo "Service Claude relancé"; fi
rm -rf "$N/claude-agent"
# Le script root des réglages et les modules des pages (docs/MODULES.md) : vérifiés avant d'être installés
R=0
for f in "$N/serveur/wintg-reglages" "$N"/serveur/modules/*.py; do
  [ -f "$f" ] || continue
  python3 -c "import ast,sys; ast.parse(open(sys.argv[1], encoding='utf-8').read())" "$f" || { echo "Erreur de syntaxe : $f (rien n'est installé)"; exit 1; }
done
if [ -f "$N/serveur/wintg-reglages" ] && ! cmp -s "$N/serveur/wintg-reglages" /usr/local/sbin/wintg-reglages; then
  install -m 755 -o root -g root "$N/serveur/wintg-reglages" /usr/local/sbin/wintg-reglages; R=1
fi
install -d -m 755 -o root -g root /usr/local/lib/wintg-reglages
if [ -d "$N/serveur/modules" ]; then
  A_AVANT=$(cd /usr/local/lib/wintg-reglages && sha1sum *.py 2>/dev/null | sort || true)
  rsync -a --delete --chown=root:root --chmod=F644,D755 --include='*.py' --exclude='*' "$N/serveur/modules/" /usr/local/lib/wintg-reglages/
  [ "$A_AVANT" = "$(cd /usr/local/lib/wintg-reglages && sha1sum *.py 2>/dev/null | sort || true)" ] || R=1
fi
if [ "$R" = 1 ]; then /usr/local/sbin/wintg-reglages --etat && echo "Réglages root et modules installés"; fi
rm -rf "$N/serveur"
rsync -a --delete --exclude=/vendor --exclude=/node_modules --exclude=/public/build --exclude=/.env --exclude=/storage --exclude='/database/*.sqlite' "$N/" "$D/"
rm -rf "$N"
cd "$D"
A="sudo -u panneau -H env COMPOSER_HOME=/home/panneau/.composer"
# Tailwind + Alpine : compilés sur le serveur (Node 22), versions figées par package-lock.json
$A npm ci --no-audit --no-fund --loglevel=error
$A npm run build --silent
if [ "$TESTS" = "--tests" ]; then
  $A composer install --no-interaction --prefer-dist -q
  # Jamais de cache de configuration pendant les tests (sinon ils viseraient la vraie base) ; on ne vide pas le cache
  # applicatif (les blocages de connexion en cours y sont gardés).
  $A php artisan config:clear -q
  $A php artisan route:clear -q
  $A php artisan view:clear -q
  $A php artisan test --compact
fi
$A composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader -q
$A php artisan migrate --force
$A php artisan optimize -q
$A php artisan icons:cache -q
# Les caches (config.php contient des secrets) et les journaux : lisibles par le compte du panneau seulement
chmod 640 "$D"/bootstrap/cache/*.php
find "$D/storage/logs" -type f -exec chmod 640 {} +
setfacl -R -m u:caddy:rX "$D/public"
echo "OK en ligne : $(date -u '+%d/%m %H:%M UTC')"
DISTANT
