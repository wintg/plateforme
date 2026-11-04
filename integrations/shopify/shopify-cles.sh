#!/bin/bash
# Les clés d'une app Shopify de Tchin (Dev Dashboard › l'app › Settings › Client credentials). La clé secrète est
# collée sans s'afficher, et n'est jamais montrée ensuite.
#   bash /root/shopify-cles.sh
# - Boutique vide : l'app publique « Tchin » (clés dans le .env de tchin.tech).
# - Boutique remplie (marchand.myshopify.com) : l'app personnalisée de ce marchand (gardée chiffrée en base).
set -e
A=/home/admin/domains/tchin.tech/tchin_app
read -r -p "Boutique de l'app personnalisée (vide = app publique Tchin) : " DOMAINE
read -r -p "Client ID : " ID
read -r -s -p "Client secret (ne s'affiche pas) : " SECRET; echo
[ -n "$ID" ] && [ -n "$SECRET" ] || { echo "Le Client ID et la clé secrète sont nécessaires."; exit 1; }
cd $A
if [ -z "$DOMAINE" ]; then
	cp $A/.env /root/sauvegarde-env-shopify-$(date +%Y%m%d-%H%M%S)
	chmod 600 /root/sauvegarde-env-shopify-*
	sed -i '/^SHOPIFY_CLIENT_ID=/d; /^SHOPIFY_CLIENT_SECRET=/d' $A/.env
	printf 'SHOPIFY_CLIENT_ID=%s\nSHOPIFY_CLIENT_SECRET=%s\n' "$ID" "$SECRET" >> $A/.env
	sudo -u admin /usr/local/php84/bin/php artisan config:cache > /dev/null
	echo "Clés de l'app publique enregistrées."
else
	printf '%s' "$SECRET" | sudo -u admin /usr/local/php84/bin/php artisan shopify:app-cle "$ID" --domaine="$DOMAINE" --nom="Tchin - $DOMAINE"
fi
chown -R admin:admin storage bootstrap/cache
unset SECRET
