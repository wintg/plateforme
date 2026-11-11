#!/bin/bash
# Page « Réglages du serveur » du panneau (une fois, en root). Le panneau dépose ses demandes dans
# /srv/sites/wintg.org/donnees/demandes/ ; wintg-reglages.path lance /usr/local/sbin/wintg-reglages qui les vérifie,
# les applique et écrit l'état dans /srv/sites/wintg.org/donnees/reglages.json.
# Adapte aussi wintg-sante (seuils réglables) et wintg-sauvegarde (quand sauvegarder, combien garder).
set -euo pipefail
ICI=$(dirname "$0")

install -m 755 -o root -g root "$ICI/wintg-reglages" /usr/local/sbin/wintg-reglages
install -d -m 700 -o panneau -g panneau /srv/sites/wintg.org/donnees/demandes
install -d -m 755 /etc/wintg

cat > /etc/systemd/system/wintg-reglages.service <<'UNIT'
[Unit]
Description=Appliquer les réglages du serveur demandés par le panneau wintg.org
# Plusieurs cartes enregistrées coup sur coup ne doivent jamais bloquer le service
StartLimitIntervalSec=0

[Service]
Type=oneshot
ExecStart=/usr/local/sbin/wintg-reglages
TimeoutStartSec=20min
UNIT
cat > /etc/systemd/system/wintg-reglages.path <<'UNIT'
[Unit]
Description=Demandes de réglages du panneau wintg.org

[Path]
DirectoryNotEmpty=/srv/sites/wintg.org/donnees/demandes

[Install]
WantedBy=paths.target
UNIT
# L'état est relu après chaque inventaire (toutes les 15 min) : un changement fait à la main se voit dans la page
install -d /etc/systemd/system/wintg-inventaire.service.d
cat > /etc/systemd/system/wintg-inventaire.service.d/reglages.conf <<'UNIT'
[Service]
ExecStartPost=-/usr/local/sbin/wintg-reglages --etat
UNIT

# PHP-FPM : un rechargement laisse 10 s aux pages en cours pour finir (sinon elles sont coupées net)
for v in 8.4 8.3; do
  f=/etc/php/$v/fpm/php-fpm.conf
  [ -f "$f" ] || continue
  if grep -q '^;process_control_timeout = 0$' "$f"; then
    cp -a "$f" "$f.avant-$(date +%Y%m%d-%H%M)"
    sed -i 's/^;process_control_timeout = 0$/process_control_timeout = 10s/' "$f"
    php-fpm$v -t
    systemctl reload php$v-fpm
  fi
done

# wintg-sante et wintg-sauvegarde lisent leurs réglages dans /etc/wintg (valeurs d'avant par défaut)
python3 - <<'PY'
import re, shutil, time

def adapter(chemin, remplacements):
    t = open(chemin, encoding='utf-8').read()
    if 'Réglages du serveur' in t:
        print(f'{chemin} : déjà adapté')
        return
    for avant, apres in remplacements:
        if t.count(avant) != 1:
            raise SystemExit(f'{chemin} : texte attendu introuvable : {avant[:60]}')
        t = t.replace(avant, apres)
    shutil.copy2(chemin, chemin + time.strftime('.avant-%Y%m%d-%H%M'))
    open(chemin, 'w', encoding='utf-8').write(t)
    print(f'{chemin} : adapté')

adapter('/usr/local/bin/wintg-sante', [
    ('touch "$ETAT"\n',
     'touch "$ETAT"\n'
     '# Seuils réglés dans le panneau (Réglages du serveur), sinon 85 % de disque et 10 % de mémoire libre\n'
     'reglage() { v=$(grep -E "^$1=[0-9]+$" /etc/wintg/sante.conf 2>/dev/null | tail -1 | cut -d= -f2); echo "${v:-$2}"; }\n'
     'DISQUE_MAX=$(reglage DISQUE_MAX 85); MEMOIRE_MIN=$(reglage MEMOIRE_MIN 10)\n'),
    ('[ "$disque" -ge 85 ] && problemes+=("disque|💾 Disque plein à <b>${disque} %</b>|💾 Disque revenu sous 85 %")',
     '[ "$disque" -ge "$DISQUE_MAX" ] && problemes+=("disque|💾 Disque plein à <b>${disque} %</b>|💾 Disque revenu sous ${DISQUE_MAX} %")'),
    ('[ "$dispo" -le 10 ]', '[ "$dispo" -le "$MEMOIRE_MIN" ]'),
    ("| sed 's/erreurs=0 /OK, /; s/taille=//')\n",
     "| sed 's/erreurs=0 /OK, /; s/taille=//')\n"
     '  [ -z "$sauv" ] && tail -1 /var/log/wintg-sauvegarde.log 2>/dev/null | grep -q sautee && sauv="sautée"\n'),
])

adapter('/usr/local/bin/wintg-sauvegarde', [
    ('export RESTIC_REPOSITORY=/srv/sauvegardes/restic RESTIC_PASSWORD_FILE=/etc/wintg/restic.pass\n',
     'export RESTIC_REPOSITORY=/srv/sauvegardes/restic RESTIC_PASSWORD_FILE=/etc/wintg/restic.pass\n'
     '# Réglages du serveur (panneau) : toujours, jamais, ou seulement si le disque a de la place ; combien en garder\n'
     'reglage() { v=$(grep -E "^$1=[a-z0-9]+$" /etc/wintg/sauvegarde.conf 2>/dev/null | tail -1 | cut -d= -f2); echo "${v:-$2}"; }\n'
     'MODE=$(reglage MODE toujours); DISQUE_MAX=$(reglage DISQUE_MAX 90)\n'
     'JOURS=$(reglage JOURS 7); SEMAINES=$(reglage SEMAINES 4); MOIS=$(reglage MOIS 6)\n'
     'if [ "$MODE" = jamais ]; then\n'
     '  echo "$(date -Is) sautee=reglage" >> /var/log/wintg-sauvegarde.log; exit 0\n'
     'fi\n'
     'occupe=$(df --output=pcent /srv/sauvegardes | tail -1 | tr -dc 0-9)\n'
     'if [ "$MODE" = place ] && [ "${occupe:-0}" -ge "$DISQUE_MAX" ]; then\n'
     '  /usr/local/bin/wintg-telegram "🟠 <b>$(hostname)</b>\n'
     '🗄️ Sauvegarde de la nuit sautée : disque à <b>${occupe} %</b> (limite ${DISQUE_MAX} %)."\n'
     '  echo "$(date -Is) sautee=disque occupe=${occupe}" >> /var/log/wintg-sauvegarde.log; exit 0\n'
     'fi\n'),
    ('restic forget --quiet --prune --keep-daily 7 --keep-weekly 4 --keep-monthly 6',
     'restic forget --quiet --prune --group-by paths,tags --keep-daily "$JOURS" --keep-weekly "$SEMAINES" --keep-monthly "$MOIS"'),
])

# Bases SQLite des sites (la base du panneau…) : copie cohérente avec « .backup » (10 nov. 2026). Copiée telle quelle
# pendant une écriture, une base SQLite peut être restaurée abîmée.
s = '/usr/local/bin/wintg-sauvegarde'
t = open(s, encoding='utf-8').read()
if 'Bases SQLite' in t:
    print(f'{s} : SQLite déjà sauvegardé')
else:
    ancre = 'CHEMINS="/etc /srv/sites $DUMP'
    if t.count(ancre) != 1:
        raise SystemExit(f'{s} : texte attendu introuvable : {ancre}')
    bloc = ('# Bases SQLite des sites (le panneau...) : copie cohérente, même si elles sont écrites pendant la sauvegarde\n'
            "while IFS= read -r -d '' f; do\n"
            '  sqlite3 "$f" ".backup \'$DUMP/sqlite_$(echo "${f#/srv/sites/}" | tr / _)\'" || erreurs=$((erreurs+1))\n'
            "done < <(find /srv/sites -name '*.sqlite' -type f -not -path '*/vendor/*' -not -path '*/node_modules/*' -print0 2>/dev/null)\n")
    shutil.copy2(s, s + time.strftime('.avant-%Y%m%d-%H%M'))
    open(s, 'w', encoding='utf-8').write(t.replace(ancre, bloc + ancre, 1))
    print(f'{s} : SQLite ajouté')

# Caches des outils (Trivy 3 Go, navigateur de test, modèles nuclei…) : jamais sauvegardés ; cache de restic à part (10 nov. 2026)
t = open(s, encoding='utf-8').read()
if 'RESTIC_CACHE_DIR' in t:
    print(f'{s} : caches déjà exclus')
else:
    for avant, apres in [
        ('export RESTIC_REPOSITORY=/srv/sauvegardes/restic RESTIC_PASSWORD_FILE=/etc/wintg/restic.pass\n',
         'export RESTIC_REPOSITORY=/srv/sauvegardes/restic RESTIC_PASSWORD_FILE=/etc/wintg/restic.pass RESTIC_CACHE_DIR=/var/cache/restic\n'),
        ("--exclude '*/node_modules/*' --tag nuit",
         "--exclude '*/node_modules/*' --exclude '/home/*/.cache' --exclude '/home/*/.npm' --exclude '/home/*/.composer/cache' "
         "--exclude '/home/*/.claude/remote' --exclude '/home/wintg/nuclei-templates' --tag nuit"),
    ]:
        if t.count(avant) != 1:
            raise SystemExit(f'{s} : texte attendu introuvable : {avant[:60]}')
        t = t.replace(avant, apres)
    shutil.copy2(s, s + time.strftime('.avant-%Y%m%d-%H%M%S'))
    open(s, 'w', encoding='utf-8').write(t)
    print(f'{s} : caches exclus')

# Contrôle réglable (11 nov. 2026) : part des données relue, durée maximale d'un export de base, alerte à chaque fois
t = open(s, encoding='utf-8').read()
if 'EXPORT_MIN' in t:
    print(f'{s} : contrôle déjà réglable')
else:
    for avant, apres in [
        ('JOURS=$(reglage JOURS 7); SEMAINES=$(reglage SEMAINES 4); MOIS=$(reglage MOIS 6)\n',
         'JOURS=$(reglage JOURS 7); SEMAINES=$(reglage SEMAINES 4); MOIS=$(reglage MOIS 6)\n'
         'VERIF=$(reglage VERIF 5); EXPORT_MIN=$(reglage EXPORT_MIN 60); ALERTE=$(reglage ALERTE erreur)\n'),
        ('  mariadb-dump --single-transaction',
         '  timeout "${EXPORT_MIN}m" mariadb-dump --single-transaction'),
        ('restic check --quiet --read-data-subset=1/20 || erreurs=$((erreurs+1))\n',
         'if [ "$VERIF" = 0 ]; then\n'
         '  restic check --quiet || erreurs=$((erreurs+1))\n'
         'else\n'
         '  restic check --quiet --read-data-subset="${VERIF}%" || erreurs=$((erreurs+1))\n'
         'fi\n'),
        ('Dépôt : ${taille}."\nfi\n',
         'Dépôt : ${taille}."\n'
         'elif [ "$ALERTE" = toujours ]; then\n'
         '  /usr/local/bin/wintg-telegram "🟢 <b>$(hostname)</b>\n'
         '🗄️ Sauvegarde de la nuit réussie. Dépôt : ${taille}."\n'
         'fi\n'),
    ]:
        if t.count(avant) != 1:
            raise SystemExit(f'{s} : texte attendu introuvable : {avant[:60]}')
        t = t.replace(avant, apres)
    shutil.copy2(s, s + time.strftime('.avant-%Y%m%d-%H%M%S'))
    open(s, 'w', encoding='utf-8').write(t)
    print(f'{s} : contrôle réglable')
PY
bash -n /usr/local/bin/wintg-sante
bash -n /usr/local/bin/wintg-sauvegarde

systemctl daemon-reload
systemctl enable --now wintg-reglages.path
/usr/local/sbin/wintg-reglages --etat
ls -l /srv/sites/wintg.org/donnees/
echo "OK réglages du serveur"
