#!/usr/bin/env bash
# Analyse du trajet de la caméra (page static/js/dev/collisions.html), en Chrome sans fenêtre.
#   tools/collisions.sh [sortie.json] [paramètres, ex. "n=2000"]
# Écrit le rapport JSON (window.__rapport) dans le fichier de sortie.
set -euo pipefail
cd "$(dirname "$0")/.."
OUT="${1:-tools/photos/rapport-collisions.json}"; REQ="${2:-n=2000}"
if ! curl -s -o /dev/null -m 2 http://127.0.0.1:8090/static/css/polices.css; then
  ROUTEUR=""; [ -f tools/routeur.php ] && ROUTEUR="tools/routeur.php"
  (nohup php -S 127.0.0.1:8090 -t site $ROUTEUR > tools/php-server.log 2>&1 &)
  for i in 1 2 3 4 5 6 7 8 9 10; do curl -s -o /dev/null -m 1 http://127.0.0.1:8090/static/css/polices.css && break; sleep 0.5; done
fi
PROFIL="$(mktemp -d)"
"/c/Program Files/Google/Chrome/Application/chrome.exe" --headless=new --user-data-dir="$(cygpath -w "$PROFIL" 2>/dev/null || echo "$PROFIL")" \
  --disable-gpu-sandbox --use-angle=swiftshader --enable-unsafe-swiftshader --ignore-gpu-blocklist --mute-audio \
  --window-size=400,300 --virtual-time-budget=600000 --dump-dom \
  "http://127.0.0.1:8090/static/js/dev/collisions.html?${REQ}" > "$PROFIL/dom.html" 2>/dev/null || true
python - "$PROFIL/dom.html" "$OUT" <<'PY'
import sys, re, html, json
d = open(sys.argv[1], encoding='utf-8', errors='replace').read()
etat = re.search(r'<pre id="etat">(.*?)</pre>', d, re.S)
r = re.search(r'<pre id="rapport">(.*?)</pre>', d, re.S)
print('état :', html.unescape(etat.group(1)) if etat else '(page vide)')
if r and r.group(1).strip():
    t = html.unescape(r.group(1))
    open(sys.argv[2], 'w', encoding='utf-8').write(t)
    print('rapport :', sys.argv[2])
PY
rm -rf "$PROFIL"
