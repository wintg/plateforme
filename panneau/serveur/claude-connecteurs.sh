#!/bin/bash
# Connecteurs, outils de sécurité et compétences choisis par Wintg le 10 nov. 2026 (une fois, en root ; relancer sans risque).
# Versions publiées depuis au moins deux semaines, téléchargées chez leurs éditeurs officiels, sommes de contrôle vérifiées.
# - Connecteur GitHub officiel (binaire github/github-mcp-server, lancé en lecture seule par le service)
# - Trivy (Aqua Security), Nuclei (ProjectDiscovery), Semgrep (dans /opt/semgrep), OWASP ZAP (image Docker officielle)
# - Compétences officielles : skill-creator, web-artifacts-builder, doc-coauthoring
# Chrome DevTools et Hostinger sont des paquets npm du service (package.json), installés par deploy.sh.
set -euo pipefail
T=$(mktemp -d)
trap 'rm -rf "$T"' EXIT
telecharger() { curl -fsSL --retry 3 -o "$T/$2" "$1"; }

# --- GitHub MCP ---
V=2.0.3
telecharger "https://github.com/github/github-mcp-server/releases/download/v$V/github-mcp-server_Linux_x86_64.tar.gz" gh.tgz
telecharger "https://github.com/github/github-mcp-server/releases/download/v$V/github-mcp-server_${V}_checksums.txt" gh.sums
(cd "$T" && grep " github-mcp-server_Linux_x86_64.tar.gz$" gh.sums | sed 's/github-mcp-server_Linux_x86_64.tar.gz/gh.tgz/' | sha256sum -c --quiet)
tar xzf "$T/gh.tgz" -C "$T" github-mcp-server
install -m 755 "$T/github-mcp-server" /usr/local/bin/github-mcp-server
echo "OK GitHub MCP $(/usr/local/bin/github-mcp-server --version 2>/dev/null | head -1)"

# --- Trivy ---
V=0.76.1
telecharger "https://github.com/aquasecurity/trivy/releases/download/v$V/trivy_${V}_Linux-64bit.deb" trivy.deb
telecharger "https://github.com/aquasecurity/trivy/releases/download/v$V/trivy_${V}_checksums.txt" trivy.sums
(cd "$T" && grep " trivy_${V}_Linux-64bit.deb$" trivy.sums | sed "s/trivy_${V}_Linux-64bit.deb/trivy.deb/" | sha256sum -c --quiet)
dpkg -i "$T/trivy.deb" >/dev/null
echo "OK $(trivy --version | head -1)"

# --- Nuclei ---
V=3.11.1
telecharger "https://github.com/projectdiscovery/nuclei/releases/download/v$V/nuclei_${V}_linux_amd64.zip" nuclei.zip
telecharger "https://github.com/projectdiscovery/nuclei/releases/download/v$V/nuclei_${V}_checksums.txt" nuclei.sums
(cd "$T" && grep " nuclei_${V}_linux_amd64.zip$" nuclei.sums | sed "s/nuclei_${V}_linux_amd64.zip/nuclei.zip/" | sha256sum -c --quiet)
unzip -o -q "$T/nuclei.zip" nuclei -d "$T"
install -m 755 "$T/nuclei" /usr/local/bin/nuclei
sudo -u wintg -H /usr/local/bin/nuclei -update-templates -silent >/dev/null 2>&1 || echo "Attention : modèles Nuclei non téléchargés"
echo "OK Nuclei $V"

# --- Semgrep : dans son propre environnement Python (sinon ses dépendances gênent wapiti et les autres) ---
[ -x /opt/semgrep/bin/semgrep ] || python3 -m venv /opt/semgrep
/opt/semgrep/bin/pip install -q --disable-pip-version-check semgrep==1.181.1
ln -sf /opt/semgrep/bin/semgrep /usr/local/bin/semgrep
echo "OK Semgrep $(semgrep --version 2>/dev/null | head -1)"

# --- OWASP ZAP (image officielle, lancée par wintg via Docker ; dossier de travail partagé) ---
docker pull -q zaproxy/zap-stable:20261026 >/dev/null
install -d -o wintg -g wintg -m 750 /home/wintg/projets/sorties/zap
echo "OK ZAP $(docker run --rm zaproxy/zap-stable:20261026 zap.sh -version 2>/dev/null | tail -1)"

# --- Compétences officielles choisies (même version que les autres : avant le 27 oct. 2026) ---
git clone -q https://github.com/anthropics/skills.git "$T/s"
git -C "$T/s" checkout -q "$(git -C "$T/s" rev-list -1 --before=2026-10-27T00:00:00Z HEAD)"
for s in skill-creator web-artifacts-builder doc-coauthoring; do
  if [ -d "$T/s/skills/$s" ]; then rsync -a --delete "$T/s/skills/$s/" "/home/wintg/.claude/skills/$s/"; else echo "Absente : $s"; fi
done
chown -R wintg:wintg /home/wintg/.claude/skills
echo "OK compétences : $(ls /home/wintg/.claude/skills | tr '\n' ' ')"
