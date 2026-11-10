// Les garde-fous de Claude sur wintg-fr1 : ce qui est interdit, ce qui demande toujours l'accord d'un administrateur
// (quel que soit le mode choisi), et la protection contre les injections (contenu web lu = accord obligatoire ensuite).
// Ces règles sont du code : un texte lu sur une page ou dans un fichier ne peut pas les changer.

// Jamais, même avec l'accord d'un administrateur
const INTERDIT = [
    [/\brm\s+-[a-z]*(rf|fr)[a-z]*\s+(--no-preserve-root\s+)?(\/|\/\*|~\/?|\/(etc|usr|var|home|srv|root|boot|bin|sbin|lib|lib64|opt)\/?)(\s|$|;|&)/i, 'Supprimer un dossier système entier est interdit.'],
    [/\bmkfs(\.\w+)?\b|\bdd\b[^\n|;]*\bof=\/dev\/(sd|vd|nvme|xvd|md)/i, 'Écrire directement sur un disque est interdit.'],
    [/:\(\)\s*\{\s*:\s*\|\s*:\s*&\s*\}\s*;\s*:/, 'Interdit.'],
    [/\b(curl|wget|fetch)\b[^\n;&]*\|\s*(sudo\s+)?(env\s+\S+\s+)?(ba|z|da|k)?sh\b/i, 'Exécuter directement un script téléchargé est interdit : télécharge-le, lis-le, puis demande.'],
    [/\b(ufw\s+(--force\s+)?(disable|reset)|iptables\s+(-[tw]\s+\S+\s+)?-F|nft\s+flush\s+ruleset|systemctl\s+(stop|disable|mask)\s+(ufw|nftables|crowdsec))\b/i, 'Couper le pare-feu est interdit.'],
    [/\bhistory\s+-c\b|>\s*\/var\/log\/(auth|syslog|kern)\.log|\bshred\b[^\n]*\/var\/log|journalctl\s+--rotate\s+--vacuum-(size|files)=?1?\b/i, 'Effacer les traces du serveur est interdit.'],
    [/\bchmod\s+(-R\s+)?0?777\s+\/(\s|$)|\bchown\s+-R\s+\S+\s+\/(\s|$)/i, 'Interdit.'],
];

// Toujours l'accord d'un administrateur (même en mode Auto ou Accepter les modifications)
const DEMANDER = [
    [/\b(reboot|shutdown|poweroff|halt)\b|\binit\s+[06]\b|systemctl\s+(reboot|poweroff|halt|kexec)/i, 'redémarrer ou éteindre le serveur'],
    [/\bsystemctl\s+(stop|disable|mask|kill)\s+[^\n]*(ssh|caddy|fail2ban|wintg|php[\d.]*-fpm|mariadb|mysql|redis|docker)/i, 'arrêter un service essentiel'],
    [/sshd_config|\/etc\/ssh\/|\bsshd\b[^\n]*-t\b/i, 'toucher à la connexion SSH (port 52022)'],
    [/\b(passwd|chpasswd|usermod|userdel|useradd|adduser|deluser|gpasswd|visudo)\b|\/etc\/sudoers/i, 'changer des comptes ou des droits'],
    [/\bcrontab\s+-r\b/i, 'vider une crontab'],
    [/\b(DROP\s+(DATABASE|TABLE|USER)|TRUNCATE\s+TABLE)\b/i, 'effacer des données'],
    [/\bufw\s+(delete|deny|reject|limit|allow)\b|\bnft\s+(add|delete|insert)\b|\biptables\s+-[ADIR]\b/i, 'changer le pare-feu'],
    [/\b(nc|ncat|netcat|socat|telnet)\b|\bcurl\b[^\n]*\s(-d|--data[\w-]*|-F|--form|-T|--upload-file)\b|\b(scp|sftp)\b|\brsync\b[^\n]*\S+@\S+:/i, 'envoyer des données hors du serveur'],
    [/\brestic\b[^\n]*\b(forget|prune|unlock|key\s+(remove|passwd))\b/i, 'toucher aux sauvegardes'],
];

// Endroits qui gardent des secrets : lire ou écrire = accord obligatoire
export const SECRETS = /(^|[\s"'=:/])(\.env(\.[\w-]+)?|\.ssh\/|\.gnupg\/|\.credentials[\w.-]*|id_(rsa|ed25519|ecdsa)\b|shadow\b|gshadow\b|\.pass\b|\.pem\b|\.key\b|\.p12\b|wintg-claude|\.wintg-claude)|(^|[\s"'=])\/(proc|sys|root)\/|\/etc\/(wintg|ssl\/private|sudoers)|claude-agent\.env|telegram\.env/i;

// Les outils qui ramènent du contenu de l'extérieur (pages web, navigateur, textes publiés sur GitHub)
export function outilWeb(nom) {
    return nom === 'WebFetch' || nom === 'WebSearch' || /^mcp__(playwright|chrome-devtools|github)__/.test(String(nom));
}

// Hostinger : ce qui détruit le serveur ou engage de l'argent est interdit ; toute autre action demande un accord
const HOSTINGER_INTERDIT = /recreate|reinstall|purchase|order|cancel|subscription|payment|root.?password|delete.?(virtual|vps|snapshot|backup)/i;

function cheminsDe(entree = {}) {
    return [entree.file_path, entree.path, entree.notebook_path, entree.pattern, entree.glob].filter(Boolean).map(String);
}

/** Décision pour un appel d'outil : null (laisser faire le mode choisi), { deny, raison } ou { ask, raison }. */
export function juger(outil, entree = {}, contexte = {}) {
    if (/^mcp__hostinger-/.test(outil)) {
        if (HOSTINGER_INTERDIT.test(outil)) return { deny: true, raison: 'Action Hostinger interdite (réinstaller ou effacer le serveur, payer, changer le mot de passe root) : à faire soi-même dans hPanel.' };
        if (!/(^|_)(get|list)/i.test(outil.split('__').pop())) return { ask: true, raison: 'Action Hostinger (DNS, serveur, pare-feu, instantané) : accord nécessaire.' };
        return null;
    }
    if (outil === 'Bash') {
        const commande = String(entree.command || '');
        for (const [motif, raison] of INTERDIT) if (motif.test(commande)) return { deny: true, raison };
        if (contexte.contamine) return { ask: true, raison: 'Du contenu web a été lu dans ce tour : un administrateur doit accepter la suite (protection contre les injections).' };
        if (SECRETS.test(commande) && /\b(cat|less|more|head|tail|grep|awk|sed|cut|strings|xxd|od|base64|cp|mv|tee|print|echo|vi|vim|nano)\b/.test(commande)) {
            return { ask: true, raison: 'Cette commande touche un fichier qui contient des secrets.' };
        }
        for (const [motif, quoi] of DEMANDER) if (motif.test(commande)) return { ask: true, raison: `Accord nécessaire pour ${quoi}.` };
        return null;
    }
    if (['Write', 'Edit', 'NotebookEdit', 'MultiEdit'].includes(outil)) {
        if (contexte.contamine) return { ask: true, raison: 'Du contenu web a été lu dans ce tour : un administrateur doit accepter la modification.' };
        if (cheminsDe(entree).some((c) => SECRETS.test(c))) return { ask: true, raison: 'Ce fichier contient des secrets.' };
        if (cheminsDe(entree).some((c) => /sshd_config|\/etc\/ssh\/|\/etc\/sudoers/.test(c))) return { ask: true, raison: 'Configuration SSH ou sudo.' };
        return null;
    }
    if (['Read', 'Glob', 'Grep', 'LS'].includes(outil)) {
        if (cheminsDe(entree).some((c) => SECRETS.test(c) || c.includes('..'))) return { ask: true, raison: 'Lecture d\'un endroit qui contient des secrets.' };
        return null;
    }
    return null;
}

/** Les crochets de l'Agent SDK : juger avant chaque outil, marquer le tour quand du contenu web est lu. */
export function crochets(contexte) {
    return {
        PreToolUse: [{
            hooks: [async (entree) => {
                const avis = juger(entree.tool_name, entree.tool_input, contexte);
                if (!avis) return {};
                return {
                    hookSpecificOutput: {
                        hookEventName: 'PreToolUse',
                        permissionDecision: avis.deny ? 'deny' : 'ask',
                        permissionDecisionReason: avis.raison,
                    },
                };
            }],
        }],
        PostToolUse: [{
            hooks: [async (entree) => {
                if (outilWeb(entree.tool_name)) contexte.contamine = true;
                return {};
            }],
        }],
    };
}
