#!/usr/bin/env bash
# Met en ligne le site vitrine sur wintg.group.
#   tools/deployer.sh            → envoie site/ et vitrine/, puis vérifie
# Ce qui reste en place sur le serveur : public_html/assets, public_html/storage
# (l'ancien site Laravel sert encore wintg.cloud et wintg.network), vitrine/config.php,
# vitrine/cache.
set -euo pipefail
cd "$(dirname "$0")/.."
CLE=/c/Users/Administrateur/.ssh/wintg_ops
SSH="ssh -o BatchMode=yes -o IdentitiesOnly=yes -i $CLE root@72.61.231.11"
D=/home/admin/domains/wintg.group

# 1. Une archive propre (sans le banc d'essai ni les fichiers de dev).
ARCH="$(mktemp -d)/vitrine.tar.gz"
tar --exclude='./static/js/dev' --exclude='*.map' -czf "$ARCH" -C site .
tar -czf "${ARCH%.tar.gz}-lib.tar.gz" -C vitrine --exclude='./config.php' --exclude='./cache' --exclude='./dev' .
scp -q -o BatchMode=yes -o IdentitiesOnly=yes -i $CLE "$ARCH" "${ARCH%.tar.gz}-lib.tar.gz" root@72.61.231.11:/tmp/

# 2. Sur le serveur : sauvegarde de l'ancienne page d'entrée (une fois), puis copie.
$SSH bash -s <<EOF
set -e
cd $D
if [ ! -d ancien-public_html ]; then
  mkdir -p ancien-public_html && cp -a public_html/index.php public_html/.htaccess ancien-public_html/ 2>/dev/null || true
fi
mkdir -p public_html vitrine/cache
tar -xzf /tmp/$(basename "$ARCH") -C public_html
tar -xzf /tmp/$(basename "${ARCH%.tar.gz}-lib.tar.gz") -C vitrine
rm -f /tmp/$(basename "$ARCH") /tmp/$(basename "${ARCH%.tar.gz}-lib.tar.gz")
chown -R admin:admin public_html vitrine
find public_html -path public_html/storage -prune -o -type d -exec chmod 755 {} +
find public_html -path public_html/storage -prune -o -type f -exec chmod 644 {} +
chmod 700 vitrine/cache; chmod 600 vitrine/config.php 2>/dev/null || true
rm -f vitrine/cache/partenaires.json
# OpenLiteSpeed relit le .htaccess au rechargement.
PID=\$(ps -eo pid,ppid,cmd | awk '\$2==1 && /openlitespeed|lshttpd - main/ {print \$1; exit}'); [ -n "\$PID" ] && kill -USR1 "\$PID"; sleep 2
# Fichiers retirés du site (hôtesse vocale, ancienne visite 3D) : supprimés s'ils traînent encore.
rm -rf public_html/programme.php public_html/static/js/corde.js public_html/static/js/noeud-tresse.js public_html/static/js/partenaires-heros.js public_html/static/js/afrique3d.js vitrine/symboles.php public_html/static/js/globe.js public_html/site.webmanifest public_html/a-propos.php public_html/api/hotesse.php public_html/static/js/hotesse.js public_html/static/js/main.js public_html/static/js/son.js public_html/static/js/scene public_html/static/js/ui public_html/static/personnages public_html/static/sons
EOF
rm -rf "$(dirname "$ARCH")"

# 3. Vérifications.
for u in / /compte /carrieres /investisseurs /actionnaires /qui-sommes-nous /a-propos /valeurs /equipe /partenaires /contact /mentions-legales /confidentialite /qui-sommes-nous/ /carriere /partenaires.json /partenaires/logo/0 /investisseur /nexiste-pas /static/js/site.js /static/js/carte.js /favicon.ico /apercu/wintg_apercu_1200x630.jpg /signature/wintg_symbole_signature.png; do
  printf '%-42s ' "$u"; curl -s -o /dev/null -m 20 -w '%{http_code} %{content_type} %{redirect_url}\n' "https://wintg.group$u"
done
for h in wintg.cloud faucet.wintg.network esiba.wintg.group; do printf '%-42s ' "https://$h/"; curl -s -o /dev/null -m 20 -w '%{http_code}\n' "https://$h/"; done
