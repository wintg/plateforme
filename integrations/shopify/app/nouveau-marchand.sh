#!/bin/bash
# L'app Tchin d'UN marchand Shopify (app personnalisée : Shopify n'en autorise qu'une boutique par app), du début à la
# fin, en une commande (4 nov. 2026) :
#   bash nouveau-marchand.sh <nom-court> <boutique.myshopify.com> [id de la demande]
#   ex. bash nouveau-marchand.sh awa-mode awa-mode.myshopify.com 12
# 1. crée l'app dans le Dev Dashboard (organisation WINTG) ;
# 2. attend les 3 réglages que Shopify ne laisse faire qu'à la main (distribution, données protégées, accès réseau) ;
# 3. déploie la configuration, les webhooks et les deux blocs ;
# 4. pose la clé secrète sur tchin.tech SANS l'afficher (lue chez Shopify, envoyée par ssh sur l'entrée standard) ;
# 5. avec le lien d'installation : marque la demande prête, le marchand reçoit le lien par e-mail.
# Relancer la commande reprend là où elle s'est arrêtée (l'app déjà créée est réutilisée).
set -e
cd "$(dirname "$0")"
NOM=${1:?nom court, ex. awa-mode}
DOMAINE=${2:?boutique, ex. awa-mode.myshopify.com}
DEMANDE=${3:-}
ORG=245097943
PARTNER=5302124
CLE=${TCHIN_CLE_SSH:-C:/Users/Administrateur/.ssh/wintg_ops}
SERVEUR=root@72.61.231.11
APP=/home/admin/domains/tchin.tech/tchin_app
[[ "$NOM" =~ ^[a-z0-9-]{2,40}$ ]] || { echo "Nom court : minuscules, chiffres et tirets."; exit 1; }
[[ "$DOMAINE" =~ ^[a-z0-9][a-z0-9-]{0,60}\.myshopify\.com$ ]] || { echo "Boutique : xxx.myshopify.com"; exit 1; }
[[ -z "$DEMANDE" || "$DEMANDE" =~ ^[0-9]+$ ]] || { echo "Demande : un numéro."; exit 1; }
F="shopify.app.$NOM.toml"
ETAT=".marchands/$NOM.json"
mkdir -p .marchands

# 1. L'app
if [ -f "$ETAT" ]; then
  ID=$(node -e "console.log(require('./$ETAT').clientId)")
  APPID=$(node -e "console.log(require('./$ETAT').id)")
  echo "1. App déjà créée : $ID"
else
  echo "1. Création de l'app « Tchin - $NOM »…"
  TMP=".marchands/tmp-$NOM"   # dans le projet : un chemin que node lit aussi sous Windows
  rm -rf "$TMP" && mkdir -p "$TMP"
  npx shopify app init --name "Tchin - $NOM" --organization-id "$ORG" --template none --no-input --json -p "$TMP" > "$TMP/init.json" 2>/dev/null || true
  node -e "
    const fs = require('fs');
    const lignes = fs.readFileSync('$TMP/init.json', 'utf8').split(/\r?\n/).filter(Boolean);
    let r = null;
    for (const l of lignes) { try { const j = JSON.parse(l); if (j.status === 'success' && j.app) r = j.app; } catch (e) {} }
    if (!r) { try { const j = JSON.parse(lignes.join('')); if (j.app) r = j.app; } catch (e) {} }
    if (!r) { console.error('Création refusée :\n' + lignes.join('\n')); process.exit(1); }
    fs.writeFileSync('$ETAT', JSON.stringify({ id: r.id, clientId: r.clientId, nom: r.name, domaine: '$DOMAINE' }, null, 2));
  "
  rm -rf "$TMP"
  ID=$(node -e "console.log(require('./$ETAT').clientId)")
  APPID=$(node -e "console.log(require('./$ETAT').id)")
  echo "   App créée : $ID"
fi
sed -e "s/^client_id = \".*\"/client_id = \"$ID\"/" -e "s/^name = \"Tchin\"/name = \"Tchin - $NOM\"/" shopify.app.toml > "$F"

# 2. Les réglages faits à la main chez Shopify
cat <<EOF

2. Dans le Partner Dashboard (compte WINTG), pour « Tchin - $NOM » :
   a. Distribution › Custom distribution › boutique $DOMAINE › Generate link (garder le lien) :
      https://partners.shopify.com/$PARTNER/apps/$APPID/distribution
   b. API access requests › « Allow network access in checkout and account UI extensions » › Allow network
      access (accordé tout de suite ; une app personnalisée n'a pas à déclarer les données protégées) :
      https://partners.shopify.com/$PARTNER/apps/$APPID/api_access
EOF
read -r -p "   Entrée quand c'est fait… " _

# 3. Configuration, webhooks, blocs
echo "3. Déploiement…"
npx shopify app deploy --config "$NOM" --allow-updates --no-color --message "Tchin pour $NOM ($DOMAINE)"

# 4. La clé secrète : de Shopify au serveur, sans passer par l'écran
echo "4. Clé de l'app posée sur tchin.tech…"
npx shopify app env show --client-id "$ID" --json 2>/dev/null \
  | node -e "
      let s = ''; process.stdin.on('data', d => s += d).on('end', () => {
        let v = null;
        const lire = j => { for (const x of (j.variables || [])) if (x.name === 'SHOPIFY_API_SECRET' && x.value) v = x.value; };
        try { lire(JSON.parse(s)); } catch (e) { for (const l of s.split(/\r?\n/)) { try { lire(JSON.parse(l)); } catch (e2) {} } }
        if (!v) { process.exit(1); }
        process.stdout.write(v);
      });" \
  | ssh -i "$CLE" "$SERVEUR" "cd $APP && sudo -u admin /usr/local/php84/bin/php artisan shopify:app-cle $ID --domaine=$DOMAINE --nom='Tchin - $NOM'" 2>&1 \
  | grep -v -i "quantum\|store now\|upgraded"

# 5. Le lien d'installation au marchand
echo
read -r -p "5. Lien d'installation (étape 2a), ou Entrée pour plus tard : " LIEN
if [ -n "$LIEN" ] && [ -n "$DEMANDE" ]; then
  ssh -i "$CLE" "$SERVEUR" "cd $APP && sudo -u admin /usr/local/php84/bin/php artisan shopify:demandes --prete=$DEMANDE --client=$ID --lien='$LIEN'" < /dev/null 2>&1 | grep -v -i "quantum\|store now\|upgraded"
elif [ -n "$LIEN" ]; then
  echo "   Sans numéro de demande : envoyez ce lien au marchand vous-même."
fi
echo "Fini pour $DOMAINE."
