#!/bin/bash
# Essais pour les agents, sur le serveur, dans une COPIE à part (/srv/essais/<nom>) : jamais le site en ligne, jamais deploy.sh.
#   bash serveur/essai.sh <nom-court> [filtre]          tests du panneau (php artisan test --filter <filtre>)
#   bash serveur/essai.sh <nom-court> --module <fichier.py>   état d'un module (wintg-reglages --essai-module : lecture seule)
# À lancer depuis le dossier panneau (celui de ce dépôt ou d'un worktree).
set -euo pipefail
cd "$(dirname "$0")/.."
NOM=${1:-}
[[ "$NOM" =~ ^[a-z0-9-]{2,30}$ ]] || { echo "Usage : bash serveur/essai.sh <nom-court> [filtre | --module fichier.py]"; exit 1; }
shift
HOTE=root@2.24.63.55
SSH=(ssh -i ~/.ssh/wintg_ops -o IdentitiesOnly=yes -o ServerAliveInterval=15 -p 52022 "$HOTE")
SCP=(scp -q -i ~/.ssh/wintg_ops -o IdentitiesOnly=yes -P 52022)

if [ "${1:-}" = "--module" ]; then
  F=${2:?fichier du module}
  python -c "import ast,sys; ast.parse(open(sys.argv[1], encoding='utf-8').read())" "$F" 2>/dev/null \
    || python3 -c "import ast,sys; ast.parse(open(sys.argv[1], encoding='utf-8').read())" "$F"
  "${SCP[@]}" "$F" "$HOTE:/root/essai-module-$NOM.py"
  "${SSH[@]}" "timeout 120 /usr/local/sbin/wintg-reglages --essai-module /root/essai-module-$NOM.py; r=\$?; rm -f /root/essai-module-$NOM.py; exit \$r" < /dev/null
  exit $?
fi

FILTRE=${1:-}
ARCHIVE=$(mktemp)
tar czf "$ARCHIVE" --exclude=./vendor --exclude=./node_modules --exclude=./public/build --exclude=./.env --exclude='./database/*.sqlite' \
  --exclude='./storage/logs/*' --exclude='./storage/framework/*/*' --exclude='./bootstrap/cache/*.php' --exclude=./claude-agent \
  --exclude=./public/_apercu --exclude=./serveur .
"${SCP[@]}" "$ARCHIVE" "$HOTE:/root/essai-$NOM.tgz"
rm -f "$ARCHIVE"
"${SSH[@]}" "NOM='$NOM' FILTRE='$FILTRE' bash -s" <<'DISTANT'
set -euo pipefail
L=/srv/sites/wintg.org/app
B=/srv/essais/_base
E=/srv/essais/$NOM
A="sudo -u panneau -H env COMPOSER_HOME=/home/panneau/.composer"
install -d -o panneau -g panneau -m 700 /srv/essais
# Le « vendor » avec les outils de test, partagé (liens durs) : refait seulement si composer.lock change
(
  flock 9
  if [ ! -d "$B/vendor/phpunit" ] || ! cmp -s "$L/composer.lock" "$B/composer.lock"; then
    install -d -o panneau -g panneau "$B"
    cp "$L/composer.json" "$L/composer.lock" "$B/"; chown panneau:panneau "$B"/composer.*
    (cd "$B" && $A composer install --no-interaction --prefer-dist --no-scripts -q)
  fi
) 9>/srv/essais/.verrou
rm -rf "$E"; install -d -o panneau -g panneau "$E"
tar xzf "/root/essai-$NOM.tgz" -C "$E"; rm -f "/root/essai-$NOM.tgz"
cp -al "$B/vendor" "$E/vendor"
cp -a "$L/public/build" "$E/public/build"
cp "$L/.env" "$E/.env"
mkdir -p "$E"/storage/{logs,framework/{cache/data,sessions,views,testing}} "$E/bootstrap/cache"
chown -R panneau:panneau "$E"; chmod 600 "$E/.env"
cd "$E"
$A php artisan package:discover -q >/dev/null 2>&1 || true
if [ -n "$FILTRE" ]; then $A php artisan test --compact --filter "$FILTRE"; else $A php artisan test --compact; fi
DISTANT
