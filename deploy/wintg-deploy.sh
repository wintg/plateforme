#!/bin/bash
# Mise en ligne depuis GitHub Actions (installé sur le serveur dans /usr/local/bin/wintg-deploy).
#
# La clé SSH de GitHub Actions est attachée à ce script dans authorized_keys
# (restrict,command=...) : elle ne peut rien faire d'autre que l'appeler.
# La cible arrive dans SSH_ORIGINAL_COMMAND : « letou » (seule cible pour l'instant).
set -euo pipefail

CIBLE="${SSH_ORIGINAL_COMMAND:-${1:-}}"
DEPOT=/opt/plateforme
JOURNAL=/var/log/wintg-deploy.log

exec > >(tee -a "$JOURNAL") 2>&1
echo "=== $(date '+%F %T') mise en ligne : ${CIBLE:-(rien)}"

# Le serveur lit le dépôt avec sa propre clé en lecture seule (clé de déploiement GitHub).
export GIT_SSH_COMMAND="ssh -i /root/.ssh/plateforme_lecture -o IdentitiesOnly=yes"
if [ ! -d "$DEPOT/.git" ]; then
  git clone -q git@github.com:wintg/plateforme.git "$DEPOT"
fi
git -C "$DEPOT" fetch -q origin main
git -C "$DEPOT" reset -q --hard origin/main
echo "commit $(git -C "$DEPOT" log -1 --format='%h %s')"

case "$CIBLE" in
  letou)
    # Le .env, l'override Docker (pas de Caddy, port 127.0.0.1:3100) et le journal restent ceux du serveur.
    rsync -a --delete \
      --exclude=.env --exclude=docker-compose.override.yml --exclude=build.log \
      --exclude=node_modules --exclude=.next --exclude=kits \
      "$DEPOT/letou/" /opt/letou/
    cd /opt/letou
    docker compose up -d --build --remove-orphans
    docker image prune -f >/dev/null
    for i in $(seq 1 30); do
      if curl -fs http://127.0.0.1:3100/api/health >/dev/null; then echo "letou en ligne"; exit 0; fi
      sleep 2
    done
    echo "letou ne répond pas après la mise en ligne"; docker compose logs app --tail 30; exit 1
    ;;
  *)
    echo "Cible inconnue : « $CIBLE ». Tchin et wintg.group se mettent en ligne depuis le PC pour l'instant."
    exit 2
    ;;
esac
