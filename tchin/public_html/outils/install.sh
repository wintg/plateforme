#!/usr/bin/env sh
# Installe la ligne de commande Tchin dans ~/.tchin/bin (Node 18+ requis). https://doc.wintg.group/tchin/outils-ia/#cli
set -e
command -v node >/dev/null 2>&1 || { echo "Node.js 18+ est requis : https://nodejs.org"; exit 1; }
mkdir -p "$HOME/.tchin/bin"
curl -fsSL https://tchin.tech/outils/tchin.js -o "$HOME/.tchin/bin/tchin"
chmod +x "$HOME/.tchin/bin/tchin"
echo "✓ Tchin CLI installée : $HOME/.tchin/bin/tchin"
case ":$PATH:" in *":$HOME/.tchin/bin:"*) ;; *) echo "Ajoutez-la à votre PATH :  export PATH=\"\$HOME/.tchin/bin:\$PATH\"";; esac
echo "Ensuite :  tchin configurer --publique tchin_pk_... --secrete tchin_sk_..."
