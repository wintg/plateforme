#!/bin/bash
# Après l'approbation de Tchin par wordpress.org : dépose une version dans le SVN de wordpress.org (trunk, tags/X,
# et les images de la page : icône, bannière, captures).
#   bash /root/deposer-wporg.sh 1.1.1
# Le mot de passe SVN est demandé à la fin : c'est le « mot de passe SVN » du compte wintg (wordpress.org › profil ›
# Account & Security), à taper soi-même. L'archive vient de publier.php (/root/tchin-publication), déjà vérifiée par
# Plugin Check ; les images de /root/wporg-assets.
set -e
V=${1:?Indiquez la version, par exemple 1.1.1}
Z=/root/tchin-publication/tchin-wordpress-org-$V.zip
[ -f "$Z" ] || { echo "Archive absente : $Z (lancer publier.php d'abord)"; exit 1; }
command -v svn > /dev/null || dnf -y install subversion
D=/root/wporg-svn
[ -d $D/.svn ] || svn checkout --depth immediates https://plugins.svn.wordpress.org/tchin $D
svn update --set-depth infinity $D/trunk $D/assets
[ -d $D/tags/$V ] && { echo "tags/$V existe déjà : changer le numéro de version"; exit 1; }
rm -rf /tmp/wporg-zip && mkdir /tmp/wporg-zip && unzip -q "$Z" -d /tmp/wporg-zip
rsync -a --delete --exclude=.svn /tmp/wporg-zip/tchin/ $D/trunk/
rsync -a --exclude=.svn /root/wporg-assets/ $D/assets/
cd $D
svn add --force trunk assets > /dev/null
svn status | awk '/^!/ {print $2}' | xargs -r svn delete
svn propset svn:mime-type image/png assets/*.png > /dev/null
svn cp trunk tags/$V
svn status | head -60
echo "Envoi à wordpress.org (mot de passe SVN du compte wintg) :"
svn commit -m "Tchin $V" --username wintg
