#!/bin/bash
# Mise en ligne du panneau (wintg.org) depuis le PC : envoie le code, installe, migre, teste (--tests), met en cache.
# Usage : bash panneau/deploy.sh [--tests]
set -euo pipefail
cd "$(dirname "$0")"
HOTE=root@2.24.63.55
CLE=~/.ssh/wintg_ops
ARCHIVE=$(mktemp)
tar czf "$ARCHIVE" --exclude=./vendor --exclude=./node_modules --exclude=./public/build --exclude=./.env --exclude='./database/*.sqlite' \
  --exclude='./storage/logs/*' --exclude='./storage/framework/*/*' --exclude=./deploy.sh --exclude=./serveur .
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
setfacl -R -m u:caddy:rX "$D/public"
echo "OK en ligne : $(date -u '+%d/%m %H:%M UTC')"
DISTANT
