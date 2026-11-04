#!/bin/bash
# Envoie l'extension Tchin sur la boutique d'essai (woo.tchin.tech) et dans /root/tchin-src (la source de publier.php).
# Ne touche ni aux réglages ni aux tables : seulement aux fichiers de l'extension.
set -e
cd /c/money_project/travail/integrations/tchin
for f in tchin/tchin.php tchin/uninstall.php tchin/includes/*.php; do
	/c/xampp/php/php -l "$f" > /dev/null
done
tar -czf /tmp/tchin-src.tgz tchin readme-fr.txt
scp -q -i /c/Users/Administrateur/.ssh/wintg_ops /tmp/tchin-src.tgz publier.php essai/*.php root@72.61.231.11:/tmp/
ssh -i /c/Users/Administrateur/.ssh/wintg_ops root@72.61.231.11 '
W=/home/admin/domains/tchin.tech/public_html/woo/wp-content/plugins
rm -rf /root/tchin-src && mkdir -p /root/tchin-src && tar -xzf /tmp/tchin-src.tgz -C /root/tchin-src
rm -rf $W/tchin.nouveau && cp -r /root/tchin-src/tchin $W/tchin.nouveau && chown -R admin:admin $W/tchin.nouveau
rm -rf $W/tchin.ancien; [ -d $W/tchin ] && mv $W/tchin $W/tchin.ancien; mv $W/tchin.nouveau $W/tchin; rm -rf $W/tchin.ancien
for f in /tmp/activer.php /tmp/essai_*.php; do [ -f "$f" ] && cp "$f" /tmp/tchin_$(basename $f) && chmod 644 /tmp/tchin_$(basename $f); done
echo "Extension envoyée : $(grep -m1 "Version:" $W/tchin/tchin.php)"
' < /dev/null 2>&1 | grep -v -i "quantum\|store now\|upgraded"
