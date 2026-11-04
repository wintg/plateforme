#!/bin/bash
# Les clés de l'app « Tchin » du compte Shopify Partner (Apps › Tchin › Settings › Client credentials), écrites dans le
# .env de tchin.tech. La clé secrète est tapée (ou collée) sans s'afficher, et n'est jamais montrée ensuite.
#   bash /root/shopify-cles.sh
set -e
A=/home/admin/domains/tchin.tech/tchin_app
read -r -p "Client ID : " ID
read -r -s -p "Client secret (ne s'affiche pas) : " SECRET; echo
[ -n "$ID" ] && [ -n "$SECRET" ] || { echo "Les deux sont nécessaires."; exit 1; }
cp $A/.env /root/sauvegarde-env-shopify-$(date +%Y%m%d-%H%M%S)
chmod 600 /root/sauvegarde-env-shopify-*
sed -i '/^SHOPIFY_CLIENT_ID=/d; /^SHOPIFY_CLIENT_SECRET=/d' $A/.env
printf 'SHOPIFY_CLIENT_ID=%s\nSHOPIFY_CLIENT_SECRET=%s\n' "$ID" "$SECRET" >> $A/.env
cd $A && sudo -u admin /usr/local/php84/bin/php artisan config:cache > /dev/null && chown -R admin:admin storage bootstrap/cache
unset SECRET
echo "Clés enregistrées. L'app Tchin de Shopify est prête côté tchin.tech."
