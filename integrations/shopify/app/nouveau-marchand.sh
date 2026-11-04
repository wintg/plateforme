#!/bin/bash
# Déploie l'app Tchin pour UN marchand (app personnalisée : Shopify n'en autorise qu'une boutique par app).
#   bash nouveau-marchand.sh <nom-court> <client_id>
#   ex. bash nouveau-marchand.sh awa-mode 0123456789abcdef0123456789abcdef
# Avant : créer l'app dans le Dev Dashboard (voir README.md). Après : poser ses clés sur le serveur
# (bash /root/shopify-cles.sh, avec le domaine de la boutique) puis envoyer le lien d'installation au marchand.
set -e
cd "$(dirname "$0")"
NOM=${1:?nom court, ex. awa-mode}
ID=${2:?client_id de l app du marchand}
[[ "$NOM" =~ ^[a-z0-9-]{2,40}$ ]] || { echo "Nom court : minuscules, chiffres et tirets."; exit 1; }
[[ "$ID" =~ ^[a-f0-9]{32}$ ]] || { echo "client_id : 32 caractères hexadécimaux."; exit 1; }
F="shopify.app.$NOM.toml"
sed -e "s/^client_id = \".*\"/client_id = \"$ID\"/" -e "s/^name = \"Tchin\"/name = \"Tchin - $NOM\"/" shopify.app.toml > "$F"
echo "Configuration : $F"
npx shopify app deploy --config "$NOM" --allow-updates --no-color --message "Tchin pour $NOM"
