#!/usr/bin/env bash
# Photo d'une pièce 3D, en Chrome sans fenêtre (WebGL logiciel).
#   tools/photo.sh "pieces=hall&cam=3,1.65,-4.5&vise=-5,1.9,-8.5" sortie.png [1280x720] [budget_ms]
# La page de test : site/static/js/dev/piece.html (paramètres décrits dedans).
# Une page complète du site : tools/photo.sh "@/" sortie.png  (chemin après @)
set -euo pipefail
cd "$(dirname "$0")/.."
REQ="$1"; OUT="$2"; TAILLE="${3:-1280x720}"; BUDGET="${4:-20000}"
W="${TAILLE%x*}"; H="${TAILLE#*x}"

# Le serveur local (PHP intégré) sur 127.0.0.1:8090, lancé s'il ne répond pas.
if ! curl -s -o /dev/null -m 2 http://127.0.0.1:8090/static/css/polices.css; then
  ROUTEUR=""; [ -f tools/routeur.php ] && ROUTEUR="tools/routeur.php"
  (nohup php -S 127.0.0.1:8090 -t site $ROUTEUR > tools/php-server.log 2>&1 &)
  for i in 1 2 3 4 5 6 7 8 9 10; do curl -s -o /dev/null -m 1 http://127.0.0.1:8090/static/css/polices.css && break; sleep 0.5; done
fi

if [[ "$REQ" == @* ]]; then URL="http://127.0.0.1:8090${REQ#@}"; else URL="http://127.0.0.1:8090/static/js/dev/piece.html?${REQ}"; fi
PROFIL="$(mktemp -d)"
OUTW="$(cygpath -w "$(realpath -m "$OUT")" 2>/dev/null || echo "$OUT")"
"/c/Program Files/Google/Chrome/Application/chrome.exe" --headless=new --user-data-dir="$(cygpath -w "$PROFIL" 2>/dev/null || echo "$PROFIL")" \
  --disable-gpu-sandbox --use-angle=swiftshader --enable-unsafe-swiftshader --ignore-gpu-blocklist \
  --hide-scrollbars --mute-audio --autoplay-policy=no-user-gesture-required \
  --window-size="$W,$H" --virtual-time-budget="$BUDGET" --run-all-compositor-stages-before-draw \
  --screenshot="$OUTW" "$URL" > /dev/null 2>&1 || true
rm -rf "$PROFIL"
if [ -f "$OUT" ]; then echo "photo : $OUT ($URL)"; else echo "ÉCHEC : pas de photo pour $URL"; exit 1; fi
