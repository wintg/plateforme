// Les garde-fous de Claude sur le serveur wintg : ce qui est interdit, ce qui demande toujours l'accord d'un administrateur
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

// Hostinger (noms du type « vps_virtual-machines_restart ») : lire est libre ; réinstaller le serveur, changer ses mots de passe
// ou sortir un domaine est interdit (hPanel) ; ce qui coûte de l'argent ou remet en arrière demande un accord avec avertissement.
const HOSTINGER_INTERDIT = [
    [/_virtual-machines_(recreate|setup|set-root-password|set-panel-password)$/, 'Réinstaller le serveur ou changer ses mots de passe : à faire soi-même dans hPanel.'],
    [/_portfolio_authorization-code$|_move_(start-)?outgoing$|_transfer_.*outgoing/, 'Code de transfert ou départ d’un domaine : à faire soi-même dans hPanel (risque de perdre le domaine).'],
];
const HOSTINGER_ARGENT = /purchase|_renew$|auto-renewal|payment-methods|orders_plan|_transfer_start$|_claim-free$/;
const HOSTINGER_LECTURE = /(^|-)(list|get|show|status|logs?|info|information|metrics|check|search|suggest|usage|performance|preview|count|detect|output|containers|result|validate)(-|$)/;

// Le connecteur Hostinger n'a que 3 outils : search (catalogue), execute (operation) et multi-execute (steps[].operation).
// On juge chaque opération réelle ; dans un lot, une opération interdite bloque tout, un achat donne l'avertissement.
export function jugerHostinger(outil, entree = {}) {
    const meta = String(outil).split('__').pop();
    if (meta === 'search') return null;
    const operations = meta === 'multi-execute' ? (Array.isArray(entree.steps) ? entree.steps.map((x) => x?.operation) : [])
        : meta === 'execute' ? [entree.operation] : [meta];
    if (!operations.length) return { ask: true, raison: 'Action Hostinger : accord nécessaire.' };
    let pire = null;
    for (const op of operations) {
        const avis = jugerOperation(String(op || ''));
        if (avis?.deny) return avis;
        if (avis && (!pire || avis.raison.startsWith('💸'))) pire = avis;
    }
    return pire;
}

function jugerOperation(nom) {
    if (!nom) return { ask: true, raison: 'Action Hostinger sans nom : accord nécessaire.' };
    const action = nom.split('_').pop();
    for (const [motif, raison] of HOSTINGER_INTERDIT) if (motif.test(nom)) return { deny: true, raison };
    if (HOSTINGER_ARGENT.test(nom)) return { ask: true, raison: '💸 Cette action peut COÛTER DE L’ARGENT (achat, renouvellement, paiement) : accord nécessaire.' };
    if (/restore|reset/.test(action)) return { ask: true, raison: 'Retour en arrière (instantané, sauvegarde ou DNS) : tout ce qui a changé depuis sera perdu. Accord nécessaire.' };
    if (HOSTINGER_LECTURE.test(action)) return null;
    return { ask: true, raison: 'Action Hostinger (domaines, DNS, serveur, sites, e-mails) : accord nécessaire.' };
}

function cheminsDe(entree = {}) {
    return [entree.file_path, entree.path, entree.notebook_path, entree.pattern, entree.glob].filter(Boolean).map(String);
}

/** Décision pour un appel d'outil : null (laisser faire le mode choisi), { deny, raison } ou { ask, raison }. */
export function juger(outil, entree = {}, contexte = {}) {
    if (/^mcp__hostinger__/.test(outil)) return jugerHostinger(outil, entree);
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

/**
 * Tâches planifiées (12 nov. 2026 : « pas besoin de notre permission, on peut être en train de dormir ») : tout ce qui
 * demandait un accord est fait seul. Restent bloqués : les INTERDITS (ci-dessus), dépenser de l'argent (Hostinger), et, après
 * avoir lu du contenu web dans le tour, envoyer des données hors du serveur ou toucher aux secrets (un texte piégé lu sur une
 * page ne doit pas pouvoir les faire sortir). null = permis.
 */
export function jugerTache(outil, entree = {}, contexte = {}) {
    const avis = juger(outil, entree, contexte);
    if (!avis || avis.deny) return avis;
    if (String(avis.raison).startsWith('💸')) return { deny: true, raison: 'Une tâche ne dépense pas d’argent : mets-le dans les points à décider du rapport.' };
    if (contexte.contamine) {
        const texte = outil === 'Bash' ? String(entree.command || '') : cheminsDe(entree).join(' ');
        const envoi = DEMANDER.find(([, quoi]) => quoi === 'envoyer des données hors du serveur')[0];
        if ((outil === 'Bash' && envoi.test(texte)) || SECRETS.test(texte) || /^mcp__hostinger__/.test(outil)) {
            return { deny: true, raison: 'Après lecture de contenu web, une tâche n’envoie rien hors du serveur et ne touche pas aux secrets (protection contre les pièges).' };
        }
    }
    return null;
}

/** Les crochets de l'Agent SDK : juger avant chaque outil, marquer le tour quand du contenu web est lu. */
export function crochets(contexte) {
    return {
        PreToolUse: [{
            hooks: [async (entree) => {
                // Tâche planifiée : personne pour répondre, elle fait seule (sauf interdits et pièges, jugerTache)
                const avis = contexte.tache ? jugerTache(entree.tool_name, entree.tool_input, contexte) : juger(entree.tool_name, entree.tool_input, contexte);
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
