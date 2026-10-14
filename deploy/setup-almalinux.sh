#!/usr/bin/env bash
# Préparation d'un VPS AlmaLinux (8/9) pour Lètou : Docker, pare-feu, dossier de l'app.
# Usage (en root sur le VPS) :
#   curl -fsSL https://raw.githubusercontent.com/wintg/l-tou/main/deploy/setup-almalinux.sh -o setup.sh && bash setup.sh
# ou copie ce fichier sur le serveur puis : bash setup-almalinux.sh
set -euo pipefail

APP_DIR=/opt/wintg-letou-reunion/l-tou
DEPLOY_USER=letou

if [[ $EUID -ne 0 ]]; then
  echo "Lance ce script en root (sudo -i)." >&2
  exit 1
fi

echo "==> Mise à jour du système"
dnf -y update
dnf -y install dnf-plugins-core git curl firewalld

echo "==> Installation de Docker"
if ! command -v docker >/dev/null 2>&1; then
  dnf config-manager --add-repo https://download.docker.com/linux/rhel/docker-ce.repo
  dnf -y install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi
systemctl enable --now docker

echo "==> Pare-feu : ouverture HTTP/HTTPS (+ SSH)"
systemctl enable --now firewalld
firewall-cmd --permanent --add-service=ssh
firewall-cmd --permanent --add-service=http
firewall-cmd --permanent --add-service=https
firewall-cmd --permanent --add-port=443/udp
firewall-cmd --reload

echo "==> Utilisateur de déploiement '$DEPLOY_USER'"
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
  useradd -m -s /bin/bash "$DEPLOY_USER"
fi
usermod -aG docker "$DEPLOY_USER"
mkdir -p "/home/$DEPLOY_USER/.ssh"
chmod 700 "/home/$DEPLOY_USER/.ssh"
touch "/home/$DEPLOY_USER/.ssh/authorized_keys"
chmod 600 "/home/$DEPLOY_USER/.ssh/authorized_keys"
chown -R "$DEPLOY_USER:$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh"

echo "==> Dossier de l'application : $APP_DIR"
mkdir -p "$APP_DIR"
chown "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR"

echo "==> Swap de 2 Go (évite les plantages mémoire pendant le build)"
if ! swapon --show | grep -q /swapfile; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

cat <<MSG

✅ Serveur prêt.

Étapes suivantes (voir docs/DEPLOIEMENT.md) :
  1. Ajoute la clé publique SSH de GitHub Actions dans /home/$DEPLOY_USER/.ssh/authorized_keys
  2. En tant que '$DEPLOY_USER' : clone le repo dans $APP_DIR
  3. Crée $APP_DIR/.env à partir de .env.example
  4. Lance : cd $APP_DIR && docker compose up -d --build
MSG
