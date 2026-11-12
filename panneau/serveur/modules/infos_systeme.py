# Module de la page « Infos système » (modèle pour les autres modules, voir docs/MODULES.md).
# Lecture seule : la machine (système, processeur, mémoire, disques, réseau) et les versions des logiciels du serveur.
import os
import re
import socket
import time

CLE = 'infos_systeme'
AGE_MAX = 300          # état relu s'il a plus de 5 min
LONGUES = set()        # aucune action longue

# Les logiciels du serveur : [nom affiché, commande, motif qui extrait la version]
LOGICIELS = [
    ('Caddy (serveur web)', ['caddy', 'version'], r'v?(\d+\.\d+\.\d+)'),
    ('PHP 8.3', ['php8.3', '-v'], r'PHP (\d+\.\d+\.\d+)'),
    ('PHP 8.4', ['php8.4', '-v'], r'PHP (\d+\.\d+\.\d+)'),
    ('PHP 8.5', ['php8.5', '-v'], r'PHP (\d+\.\d+\.\d+)'),
    ('MariaDB', ['mariadb', '--version'], r'(\d+\.\d+\.\d+)-MariaDB'),
    ('Redis', ['redis-server', '--version'], r'v=(\d+\.\d+\.\d+)'),
    ('PowerDNS', ['pdns_server', '--version'], r'PowerDNS Authoritative Server (\d+\.\d+\.\d+)'),
    ('Postfix', ['postconf', '-h', 'mail_version'], r'(\d+\.\d+\.\d+)'),
    ('Node.js', ['node', '-v'], r'v(\d+\.\d+\.\d+)'),
    ('Docker', ['docker', '--version'], r'(\d+\.\d+\.\d+)'),
    ('Python', ['python3', '--version'], r'(\d+\.\d+\.\d+)'),
    ('OpenSSL', ['openssl', 'version'], r'OpenSSL (\d+\.\d+\.\d+)'),
    ('restic (sauvegardes)', ['restic', 'version'], r'restic (\d+\.\d+\.\d+)'),
    ('CrowdSec', ['crowdsec', '-version'], r'v(\d+\.\d+\.\d+)'),
    ('fail2ban', ['fail2ban-client', '--version'], r'v?(\d+\.\d+\.\d+)'),
]


def _lire(chemin):
    try:
        with open(chemin, encoding='utf-8', errors='replace') as f:
            return f.read()
    except OSError:
        return ''


def _meminfo():
    vals = {}
    for l in _lire('/proc/meminfo').splitlines():
        m = re.match(r'(\w+):\s+(\d+)', l)
        if m:
            vals[m.group(1)] = int(m.group(2)) * 1024
    return vals


def etat():
    osr = dict(re.findall(r'^(\w+)="?([^"\n]*)"?$', _lire('/etc/os-release'), re.M))
    cpu = _lire('/proc/cpuinfo')
    modele = re.search(r'model name\s*:\s*(.+)', cpu)
    mem = _meminfo()
    disques = []
    for l in W.sortie(['df', '-B1', '--output=target,fstype,size,used,avail', '-x', 'tmpfs', '-x', 'devtmpfs', '-x', 'squashfs', '-x', 'overlay', '-x', 'efivarfs']).splitlines()[1:]:
        p = l.split()
        if len(p) == 5 and p[2].isdigit():
            disques.append({'point': p[0], 'type': p[1], 'total': int(p[2]), 'utilise': int(p[3]), 'libre': int(p[4])})
    logiciels = []
    for nom, cmd, motif in LOGICIELS:
        sortie = W.sortie(cmd)
        m = re.search(motif, sortie)
        logiciels.append({'nom': nom, 'version': m.group(1) if m else None})
    debut = float((_lire('/proc/uptime').split() or ['0'])[0])
    charge = os.getloadavg()
    return {
        'machine': {
            'nom': socket.gethostname(),
            'systeme': osr.get('PRETTY_NAME', '?'),
            'noyau': os.uname().release,
            'architecture': os.uname().machine,
            'fuseau': W.sortie(['timedatectl', 'show', '-p', 'Timezone', '--value']) or 'UTC',
            'demarre_depuis_s': int(debut),
            'demarre_le': time.strftime('%Y-%m-%dT%H:%M:%SZ', time.gmtime(time.time() - debut)),
            'redemarrage_attendu': os.path.exists('/var/run/reboot-required'),
        },
        'processeur': {
            'modele': modele.group(1).strip() if modele else '?',
            'coeurs': os.cpu_count(),
            'charge': [round(x, 2) for x in charge],
        },
        'memoire': {
            'total': mem.get('MemTotal', 0), 'disponible': mem.get('MemAvailable', 0),
            'echange_total': mem.get('SwapTotal', 0), 'echange_libre': mem.get('SwapFree', 0),
        },
        'disques': disques,
        'adresses': [a for a in W.ICI] if hasattr(W, 'ICI') else [],
        'logiciels': logiciels,
    }


def appliquer(d, par, recharger):
    return False, ['Cette page ne fait que lire : rien à changer.']
