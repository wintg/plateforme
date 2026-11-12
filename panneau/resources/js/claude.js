// Le volet Claude du panneau : une seule discussion partagée par tous les administrateurs, avec Claude sur le serveur.
// Le fil, les feuilles et les demandes d'accord sont construits ici, élément par élément (textContent seulement : rien
// de ce qui arrive n'est lu comme du HTML). Compatible avec la version CSP d'Alpine : les pages ne citent que des noms.

const MAX_FICHIERS = 10;
const POIDS_MAX = 20 * 1024 * 1024;
const COTE_MAX = 1568; // au-delà, Claude réduit l'image de toute façon

const MODES = {
    default: ['Manuel', 'Claude demande avant chaque commande ou modification.', 'main'],
    acceptEdits: ['Accepter les modifications', 'Les fichiers se modifient sans demander. Les commandes demandent toujours.', 'modifier'],
    plan: ['Plan', 'Claude lit, cherche et propose un plan. Il ne touche à rien avant votre accord.', 'plan'],
    auto: ['Auto', 'Claude décide seul et vous demande seulement en cas de doute.', 'eclair'],
};
const MODES_COURTS = { default: 'Manuel', acceptEdits: 'Modifications', plan: 'Plan', auto: 'Auto' };
const EFFORTS = {
    low: ['Faible', 'Réponses rapides, peu de réflexion. Pour les questions simples.'],
    medium: ['Moyen', 'Le bon équilibre entre vitesse, qualité et coût. Conseillé.'],
    high: ['Élevé', 'Réfléchit davantage. Pour les problèmes difficiles.'],
    xhigh: ['Très élevé', 'Pour les gros chantiers et les audits.'],
    max: ['Max', 'Réflexion maximale : le plus lent et le plus cher.'],
};
const FAMILLES = [
    [/fable/, 'Le plus capable, pour les tâches longues et difficiles.', 'etoile'],
    [/opus/, 'Projets complexes, agents, sécurité. Très bon partout.', 'fusee'],
    [/sonnet/, 'Rapide et solide pour le travail de tous les jours.', 'eclair'],
    [/haiku/, 'Le plus rapide et le moins cher, pour les choses simples.', 'feuille'],
];
const FREQUENCES = { semaine: 'Semaine', '2semaines': '2 semaines', mois: 'Mois', '3mois': '3 mois' };
const ETATS_TACHE = { lancee: 'En cours', finie: 'Terminée', budget: 'Budget atteint', echec: 'Échec', arretee: 'Arrêtée' };
const TITRES = {
    ajout: 'Joindre', mode: 'Autorisations', modele: 'Modèle', effort: 'Effort', utilisation: 'Utilisation',
    taches: 'Tâches planifiées', memoire: 'Mémoire', photo: 'Prendre une photo', connecteurs: 'Connecteurs',
};
// Les connecteurs de Claude : [id, nom, à quoi il sert, icône, où trouver le jeton (null = pas de jeton)]
const CONNECTEURS = [
    ['context7', 'Context7', 'Documentation à jour des logiciels (Laravel, Caddy, PHP…).', 'docs', null],
    ['playwright', 'Playwright', 'Un navigateur pour tester les sites comme un visiteur.', 'navigateur', null],
    ['chrome-devtools', 'Chrome DevTools', 'Vitesse réelle des pages : chargement, poids, erreurs.', 'navigateur2', null],
    ['github', 'GitHub', 'Le code de wintg/plateforme, en lecture seule.', 'github', 'github.com → Settings → Developer settings → Fine-grained tokens : accès en lecture au dépôt wintg/plateforme.'],
    ['hostinger', 'Hostinger', 'Tout Hostinger : domaines, DNS, serveurs VPS, sites, e-mails, facturation. Lire est libre ; chaque action demande un accord, avec un avertissement quand elle coûte de l’argent.', 'serveur', 'hPanel → Profil → API → nouveau jeton.'],
];

// ---------- Petits outils ----------
function el(balise, classe, texte) {
    const n = document.createElement(balise);
    if (classe) n.className = classe;
    if (texte !== undefined && texte !== null) n.textContent = texte;
    return n;
}
function icone(nom) {
    const t = document.querySelector(`template[data-icone="${nom}"]`);
    return t ? t.content.firstElementChild.cloneNode(true) : el('span');
}
function bouton(classe, contenu, action) {
    const b = el('button', classe);
    b.type = 'button';
    for (const c of [].concat(contenu)) b.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
    if (action) b.addEventListener('click', action);
    return b;
}
const jeton = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const rem = (px) => px / (parseFloat(getComputedStyle(document.documentElement).fontSize) || 16);
function heure(iso) {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    const h = d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    return d.toDateString() === new Date().toDateString() ? h : `${d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })} ${h}`;
}
const dateLongue = (iso) => new Date(iso).toLocaleString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', timeZone: 'UTC' });
const argent = (n) => `${Number(n || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: n > 0 && n < 0.1 ? 3 : 2 })} $`;
function jetons(n) {
    if (n >= 1e6) return `${(n / 1e6).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} M`;
    if (n >= 1e3) return `${Math.round(n / 1e3).toLocaleString('fr-FR')} k`;
    return String(n || 0);
}
function taille(o) {
    if (o >= 1024 * 1024) return `${(o / 1024 / 1024).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} Mo`;
    return `${Math.max(1, Math.round(o / 1024))} Ko`;
}
const lienFichier = (id, telecharger) => `/claude/fichier/${String(id).split('/').map(encodeURIComponent).join('/')}${telecharger ? '?telecharger=1' : ''}`;
function iconeFichier(type, nom) {
    const ext = String(nom).split('.').pop().toLowerCase();
    if (/^image\//.test(type)) return 'image';
    if (/^video\//.test(type)) return 'video';
    if (/^audio\//.test(type)) return 'son';
    if (['csv', 'xlsx', 'xls', 'ods'].includes(ext)) return 'tableur';
    if (['zip', 'gz', 'tgz', 'tar', 'rar', '7z', 'zst'].includes(ext)) return 'archive';
    if (['js', 'mjs', 'ts', 'php', 'py', 'sh', 'json', 'html', 'css', 'sql', 'yml', 'yaml', 'conf', 'caddy', 'xml', 'env'].includes(ext)) return 'code';
    return 'fichier';
}
const extension = (nom) => (String(nom).includes('.') ? String(nom).split('.').pop().toUpperCase().slice(0, 5) : 'FICHIER');
const estImage = (type) => /^image\/(png|jpeg|gif|webp|svg\+xml)$/.test(type);
function nomModele(id, liste) {
    const trouve = (liste || []).find((m) => m.id === id);
    if (trouve) return trouve.nom.replace(/^Claude\s+/i, '');
    return String(id || '').replace(/^claude-/, '').replace(/-(\d+)-(\d+)$/, ' $1.$2').replace(/-/g, ' ').replace(/^\w/, (c) => c.toUpperCase());
}

// ---------- Un petit Markdown sûr (DOM seulement) ----------
function enLigne(parent, texte) {
    const motif = /(`[^`\n]+`)|(\*\*[^*\n]+\*\*)|(\[[^\]\n]+\]\(([^)\s]+)\))|(\*[^*\s\n][^*\n]*\*)/g;
    let dernier = 0;
    let m;
    while ((m = motif.exec(texte))) {
        if (m.index > dernier) parent.appendChild(document.createTextNode(texte.slice(dernier, m.index)));
        if (m[1]) parent.appendChild(el('code', '', m[1].slice(1, -1)));
        else if (m[2]) parent.appendChild(el('strong', '', m[2].slice(2, -2)));
        else if (m[3]) {
            // Lien web : cliquable ; lien vers un fichier du serveur (mémoire…) : le texte seul
            const texteLien = m[3].slice(1, m[3].indexOf(']('));
            if (/^https?:\/\//.test(m[4])) {
                const a = el('a', '', texteLien);
                a.href = m[4];
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                parent.appendChild(a);
            } else parent.appendChild(el('strong', '', texteLien));
        } else if (m[5]) parent.appendChild(el('em', '', m[5].slice(1, -1)));
        dernier = motif.lastIndex;
    }
    if (dernier < texte.length) parent.appendChild(document.createTextNode(texte.slice(dernier)));
}
function blocCode(langue, code) {
    const boite = el('div', 'cl-code');
    const tete = el('div', 'cl-code-tete');
    tete.appendChild(el('span', '', langue || 'code'));
    const mot = el('span', '', 'Copier');
    tete.appendChild(bouton('cl-copier', [icone('copier'), mot], () => {
        navigator.clipboard?.writeText(code).then(() => { mot.textContent = 'Copié'; setTimeout(() => { mot.textContent = 'Copier'; }, 1500); });
    }));
    boite.appendChild(tete);
    const pre = el('pre');
    pre.appendChild(el('code', '', code));
    boite.appendChild(pre);
    return boite;
}
function tableau(lignes) {
    const cellules = (l) => l.trim().replace(/^\||\|$/g, '').split('|').map((c) => c.trim());
    const t = el('table');
    const tete = el('thead');
    const tr = el('tr');
    cellules(lignes[0]).forEach((c) => { const th = el('th'); enLigne(th, c); tr.appendChild(th); });
    tete.appendChild(tr);
    t.appendChild(tete);
    const corps = el('tbody');
    lignes.slice(2).forEach((l) => {
        const r = el('tr');
        cellules(l).forEach((c) => { const td = el('td'); enLigne(td, c); r.appendChild(td); });
        corps.appendChild(r);
    });
    t.appendChild(corps);
    const boite = el('div', 'cl-table');
    boite.appendChild(t);
    return boite;
}
function markdown(texte) {
    const racine = el('div', 'cl-md');
    const lignes = String(texte || '').replace(/\r/g, '').split('\n');
    let i = 0;
    while (i < lignes.length) {
        const ligne = lignes[i];
        const ouverture = ligne.match(/^\s*```\s*([\w+-]*)/);
        if (ouverture) {
            const code = [];
            i++;
            while (i < lignes.length && !/^\s*```\s*$/.test(lignes[i])) code.push(lignes[i++]);
            i++;
            racine.appendChild(blocCode(ouverture[1], code.join('\n')));
            continue;
        }
        if (!ligne.trim()) { i++; continue; }
        const titre = ligne.match(/^(#{1,4})\s+(.*)$/);
        if (titre) {
            const h = el(titre[1].length <= 2 ? 'h3' : 'h4');
            enLigne(h, titre[2]);
            racine.appendChild(h);
            i++;
            continue;
        }
        if (/^\s*\|.*\|\s*$/.test(ligne) && /^\s*\|?[\s:|-]+\|?\s*$/.test(lignes[i + 1] || '') && (lignes[i + 1] || '').includes('-')) {
            const bloc = [];
            while (i < lignes.length && /^\s*\|.*\|\s*$/.test(lignes[i])) bloc.push(lignes[i++]);
            racine.appendChild(tableau(bloc));
            continue;
        }
        if (/^\s*([-*+]|\d+[.)])\s+/.test(ligne)) {
            const liste = el(/^\s*\d+[.)]\s+/.test(ligne) ? 'ol' : 'ul');
            while (i < lignes.length && /^\s*([-*+]|\d+[.)])\s+/.test(lignes[i])) {
                const li = el('li');
                enLigne(li, lignes[i].replace(/^\s*([-*+]|\d+[.)])\s+/, ''));
                liste.appendChild(li);
                i++;
            }
            racine.appendChild(liste);
            continue;
        }
        if (/^\s*>/.test(ligne)) {
            const q = el('blockquote');
            const morceaux = [];
            while (i < lignes.length && /^\s*>/.test(lignes[i])) morceaux.push(lignes[i++].replace(/^\s*>\s?/, ''));
            enLigne(q, morceaux.join('\n'));
            racine.appendChild(q);
            continue;
        }
        if (/^\s*(-{3,}|\*{3,})\s*$/.test(ligne)) { racine.appendChild(el('hr')); i++; continue; }
        const p = el('p');
        const morceaux = [];
        while (i < lignes.length && lignes[i].trim() && !/^\s*(```|#{1,4}\s|[-*+]\s|\d+[.)]\s|>|\|)/.test(lignes[i])) morceaux.push(lignes[i++]);
        if (!morceaux.length) morceaux.push(lignes[i++]);
        enLigne(p, morceaux.join('\n'));
        racine.appendChild(p);
    }
    return racine;
}

// ---------- Les outils de Claude, en mots simples ----------
const OUTILS = {
    Bash: ['commande', 'Commande', 'lancer une commande'],
    Read: ['lire', 'Lecture', 'lire un fichier'],
    Write: ['modifier', 'Écriture', 'écrire un fichier'],
    Edit: ['modifier', 'Modification', 'modifier un fichier'],
    NotebookEdit: ['modifier', 'Modification', 'modifier un carnet'],
    Glob: ['chercher', 'Recherche', 'chercher des fichiers'],
    Grep: ['chercher', 'Recherche', 'chercher dans les fichiers'],
    WebSearch: ['web', 'Recherche web', 'chercher sur internet'],
    WebFetch: ['web', 'Page web', 'ouvrir une page web'],
    TodoWrite: ['liste', 'Plan de travail', 'noter son plan'],
    Skill: ['competence', 'Compétence', 'utiliser une compétence'],
    ExitPlanMode: ['plan', 'Plan', 'proposer un plan'],
    Task: ['agent', 'Agent', 'lancer un agent'],
    Agent: ['agent', 'Agent', 'lancer un agent'],
};
function outil(nom) {
    if (OUTILS[nom]) return OUTILS[nom];
    if (String(nom).startsWith('mcp__playwright__')) return ['navigateur', 'Navigateur', 'utiliser le navigateur'];
    if (String(nom).startsWith('mcp__context7__')) return ['docs', 'Documentation', 'lire une documentation'];
    if (String(nom).startsWith('mcp__hostinger__')) return ['serveur', 'Hostinger', 'agir chez Hostinger'];
    if (String(nom).startsWith('mcp__github__')) return ['github', 'GitHub', 'lire GitHub'];
    if (String(nom).startsWith('mcp__chrome-devtools__')) return ['navigateur2', 'Chrome DevTools', 'mesurer une page'];
    return ['outil', String(nom).replace(/^mcp__\w+__/, ''), `utiliser ${nom}`];
}

// ---------- Le composant ----------
export default () => ({
    dernier: 0,
    occupe: false,
    brouillon: '',
    cle: true,
    service: true,
    attente: 0,
    nombre: 0,
    erreur: '',
    envoi: false,
    joints: [],
    glisse: false,
    enBas: true,
    minuterie: null,
    noeuds: {},
    decisions: {},
    outils: {},
    demandes: [],
    blocBrouillon: null,
    premier: true,
    lecture: false,
    relire: false,
    reglages: { modele: 'claude-opus-5-5', effort: 'medium', mode: 'default', memoire: true, sensibles: false },
    tache: null,
    modeles: null,
    feuilleOuverte: false,
    typeFeuille: '',
    titreFeuille: '',
    flux: null,
    rafraichirFeuille: null,
    accordAffiche: '',

    init() {
        this.charger();
        document.addEventListener('visibilitychange', () => { if (!document.hidden) this.charger(); });
        this.$watch('claude', (ouvert) => { if (ouvert) { this.charger(); this.$nextTick(() => this.allerEnBas()); } else this.fermerFeuille(); });
    },
    destroy() { clearTimeout(this.minuterie); this.couperCamera(); },

    // --- états affichés ---
    get vide() { return this.nombre === 0 && !this.brouillon && !this.occupe; },
    get reflechit() { return this.occupe && !this.brouillon && this.attente === 0; },
    get sansCle() { return !this.cle; },
    get horsService() { return this.cle && !this.service; },
    get pasOccupe() { return !this.occupe; },
    get bloque() { return this.envoi || !this.cle; },
    get boutonBas() { return !this.enBas && this.nombre > 0; },
    get tacheEnCours() { return !!this.tache; },
    get accordOuvert() { return this.demandes.length > 0; },
    get pasAccord() { return this.demandes.length === 0; },
    get libelleEtat() {
        if (!this.service) return 'Hors service';
        if (this.attente) return 'Attend votre accord';
        if (this.occupe) return 'Travaille';
        return this.tache ? 'Tâche en cours' : 'Prêt';
    },
    get classePoint() {
        if (!this.service) return 'bg-rouge';
        if (this.attente) return 'bg-[#d97757]';
        return this.occupe || this.tache ? 'bg-[#d97757] cl-pulse' : 'bg-vert';
    },
    get classeEtat() { return this.attente ? 'border-[#d97757]/40 text-[#e9a58c]' : ''; },
    get classeSaisie() { return this.glisse ? 'border-[#d97757]' : 'border-bord focus-within:border-white/25'; },
    get libelleMode() { return MODES_COURTS[this.reglages.mode] || 'Manuel'; },
    get libelleModele() { return nomModele(this.reglages.modele, this.modeles); },
    get libelleEffort() { return (EFFORTS[this.reglages.effort] || EFFORTS.medium)[0]; },

    // --- lecture du fil ---
    async charger() {
        clearTimeout(this.minuterie);
        if (this.lecture) { this.relire = true; return; }
        this.lecture = true;
        try {
            const r = await fetch(`/claude/fil?depuis=${this.dernier}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (r.status === 401) { window.location.href = '/'; return; }
            if (r.ok) this.recevoir(await r.json());
        } catch (e) {
            if (!(e instanceof TypeError)) console.error('Volet Claude :', e); // TypeError = réseau coupé, on réessaie
        } finally {
            this.lecture = false;
        }
        if (this.relire) { this.relire = false; this.charger(); return; }
        if (document.hidden) return;
        const delai = this.claude ? (this.occupe || this.attente || this.tache ? 1500 : 4000) : 12000;
        this.minuterie = setTimeout(() => this.charger(), delai);
    },

    recevoir(d) {
        this.cle = !!d.cle;
        this.service = !!d.service;
        this.occupe = !!d.occupe;
        this.attente = d.attente || 0;
        if (d.reglages) this.reglages = { ...this.reglages, ...d.reglages };
        this.tache = d.tache || null;
        window.dispatchEvent(new CustomEvent('claude-attente', { detail: this.attente }));
        const enBas = this.premier || this.estEnBas();
        for (const e of d.evenements || []) {
            if (e.id <= this.dernier) continue;
            this.dernier = e.id;
            try { this.ajouter(e); } catch (err) { console.error('Volet Claude, événement', e.id, err); }
        }
        // Une demande que le service n'attend plus (redémarrage) quitte la zone d'accord
        if (!this.attente && this.demandes.length && !this.premier) this.demandes = [];
        this.dessinerAccord();
        this.montrerBrouillon(this.occupe ? d.brouillon || '' : '');
        if (enBas) this.$nextTick(() => this.allerEnBas());
        this.premier = false;
    },

    // --- dessin du fil ---
    ajouter(e) {
        const l = this.$refs.liste;
        switch (e.type) {
            case 'utilisateur': l.appendChild(this.messageAdmin(e)); this.nombre++; break;
            case 'texte': l.appendChild(this.messageClaude(e.texte)); this.nombre++; break;
            case 'outil': l.appendChild(this.ligneOutil(e)); break;
            case 'resultat': if (e.erreur) this.outils[e.outil_id]?.classList.add('rate'); break;
            case 'permission': case 'question':
                l.appendChild(this.ligneDemande(e));
                if (!this.decisions[e.demande]) this.demandes = [...this.demandes, e];
                break;
            case 'decision': this.decider(e); break;
            case 'fichiers': l.appendChild(this.blocFichiers(e.fichiers || [])); this.nombre++; break;
            case 'tache': l.appendChild(this.carteTache(e)); this.nombre++; break;
            case 'fin': l.appendChild(this.ligneFin(e)); break;
            case 'erreur': l.appendChild(this.ligne('alerte', e.message, 'cl-ligne cl-erreur')); this.nombre++; break;
            case 'arret': l.appendChild(this.ligne('arret', `Arrêté par ${e.par}`, 'cl-ligne')); break;
            case 'reglage': l.appendChild(this.ligne('reglage', `${e.par} · ${e.libelle}`, 'cl-ligne cl-discret')); break;
            case 'signale': l.appendChild(this.ligne('drapeau', `Message signalé par ${nomModele(e.de, this.modeles)} : je réessaie avec ${nomModele(e.vers, this.modeles)}.`, 'cl-ligne')); break;
            case 'consigne': l.appendChild(this.ligne('ampoule', `${e.par} · ${e.texte}`, 'cl-ligne cl-discret')); break;
            default: break;
        }
    },

    messageAdmin(e) {
        const bloc = el('div', 'cl-admin');
        const tete = el('div', 'cl-tete');
        tete.appendChild(el('span', 'cl-auteur', e.auteur));
        tete.appendChild(el('span', '', heure(e.date)));
        bloc.appendChild(tete);
        const bulle = el('div', 'cl-bulle');
        const fichiers = e.fichiers || [];
        const images = fichiers.filter((f) => estImage(f.type));
        const autres = fichiers.filter((f) => !estImage(f.type));
        if (images.length || e.images?.length) {
            const g = el('div', 'cl-images');
            images.forEach((f) => g.appendChild(this.vignette(lienFichier(f.id), f.nom)));
            (e.images || []).forEach((nom) => g.appendChild(this.vignette(`/claude/image/${nom}`, '')));
            bulle.appendChild(g);
        }
        if (autres.length) {
            const g = el('div', 'cl-joints');
            autres.forEach((f) => g.appendChild(this.carteFichier(f)));
            bulle.appendChild(g);
        }
        if (e.texte) bulle.appendChild(el('div', 'cl-bulle-texte', e.texte));
        bloc.appendChild(bulle);
        return bloc;
    },

    vignette(src, nom) {
        const a = el('a');
        a.href = src;
        a.target = '_blank';
        a.rel = 'noopener';
        a.title = nom;
        const img = el('img');
        img.src = src;
        img.alt = nom;
        img.loading = 'lazy';
        a.appendChild(img);
        return a;
    },

    carteFichier(f) {
        const a = el('a', 'cl-fichier');
        a.href = lienFichier(f.id, true);
        a.title = `Télécharger ${f.nom}`;
        const ic = el('span', 'cl-fichier-icone');
        ic.appendChild(icone(iconeFichier(f.type, f.nom)));
        a.appendChild(ic);
        const textes = el('span', 'flex min-w-0 flex-1 flex-col');
        textes.appendChild(el('span', 'cl-fichier-nom', f.nom));
        textes.appendChild(el('span', 'cl-fichier-sous', `${extension(f.nom)} · ${taille(f.taille || 0)}`));
        a.appendChild(textes);
        a.appendChild(icone('telecharger'));
        return a;
    },

    // Fichiers créés par Claude : images et schémas affichés, pages HTML dans un bac à sable, le reste à télécharger
    blocFichiers(fichiers) {
        const bloc = el('div', 'cl-sorties');
        fichiers.forEach((f) => {
            if (estImage(f.type) || f.type === 'text/html') {
                const vue = el('figure', 'cl-vue');
                if (f.type === 'text/html') {
                    const cadre = el('iframe');
                    cadre.src = lienFichier(f.id);
                    cadre.setAttribute('sandbox', 'allow-scripts allow-downloads');
                    cadre.setAttribute('referrerpolicy', 'no-referrer');
                    cadre.loading = 'lazy';
                    cadre.title = f.nom;
                    vue.appendChild(cadre);
                } else {
                    vue.appendChild(this.vignette(lienFichier(f.id), f.nom));
                }
                const legende = el('figcaption', 'cl-vue-legende');
                legende.appendChild(el('span', 'min-w-0 flex-1 truncate', f.nom));
                const ouvrir = el('a', 'cl-lien', 'Ouvrir');
                ouvrir.href = lienFichier(f.id);
                ouvrir.target = '_blank';
                ouvrir.rel = 'noopener';
                const prendre = el('a', 'cl-lien', 'Télécharger');
                prendre.href = lienFichier(f.id, true);
                legende.appendChild(ouvrir);
                legende.appendChild(prendre);
                vue.appendChild(legende);
                bloc.appendChild(vue);
            } else {
                bloc.appendChild(this.carteFichier(f));
            }
        });
        return bloc;
    },

    messageClaude(texte) {
        const bloc = el('div', 'cl-claude');
        bloc.appendChild(markdown(texte));
        return bloc;
    },

    ligne(nomIcone, texte, classe) {
        const n = el('div', classe);
        n.appendChild(icone(nomIcone));
        n.appendChild(el('span', '', texte));
        return n;
    },

    ligneOutil(e) {
        const [ic, nom] = outil(e.outil);
        const n = el('div', 'cl-outil');
        n.appendChild(icone(ic));
        n.appendChild(el('span', 'cl-outil-nom', nom));
        if (e.resume) n.appendChild(el('span', 'cl-outil-detail', e.resume));
        if (e.outil_id) this.outils[e.outil_id] = n;
        return n;
    },

    ligneFin(e) {
        const morceaux = [e.etat && e.etat !== 'success' ? 'Interrompu' : 'Terminé'];
        if (e.duree) morceaux.push(`${Math.max(1, Math.round(e.duree / 1000))} s`);
        if (typeof e.cout === 'number' && e.cout > 0) morceaux.push(argent(e.cout));
        const n = el('div', 'cl-fin');
        n.appendChild(el('span', '', morceaux.join(' · ')));
        return n;
    },

    carteTache(e) {
        if (e.etat === 'lancee') return this.ligne('tache', `Tâche « ${e.nom} » lancée${e.par ? ` par ${e.par}` : ''}`, 'cl-ligne cl-discret');
        const carte = el('div', 'cl-carte cl-carte-tache');
        const tete = el('div', 'cl-carte-tete');
        tete.appendChild(icone('tache'));
        tete.appendChild(el('span', 'min-w-0 truncate', `Tâche · ${e.nom}`));
        tete.appendChild(el('span', `cl-etiquette ${e.etat}`, ETATS_TACHE[e.etat] || e.etat));
        carte.appendChild(tete);
        if (e.rapport) {
            const plus = el('details', 'cl-details');
            plus.open = e.etat !== 'finie';
            plus.appendChild(el('summary', '', String(e.rapport).split('\n').find((x) => x.trim())?.replace(/^[#*\s]+/, '').slice(0, 140) || 'Rapport'));
            plus.appendChild(markdown(e.rapport));
            carte.appendChild(plus);
        }
        if (e.fichiers?.length) carte.appendChild(this.blocFichiers(e.fichiers));
        const pied = [heure(e.date)];
        if (e.duree) pied.push(`${Math.max(1, Math.round(e.duree / 60000))} min`);
        if (typeof e.cout === 'number') pied.push(argent(e.cout));
        if (e.par) pied.push(`arrêtée par ${e.par}`);
        carte.appendChild(el('div', 'cl-carte-pied text-[0.7rem] text-gris-2', pied.join(' · ')));
        return carte;
    },

    // --- demandes d'accord : une ligne dans le fil, la réponse se donne dans la zone de saisie ---
    titreDemande(e) {
        if (e.type === 'question') return 'Claude vous pose une question';
        if (e.outil === 'ExitPlanMode') return 'Claude propose un plan';
        return `Claude veut ${outil(e.outil)[2]}`;
    },

    ligneDemande(e) {
        const n = el('div', 'cl-demande');
        n.appendChild(icone(e.type === 'question' ? 'question' : e.outil === 'ExitPlanMode' ? 'plan' : 'bouclier'));
        const textes = el('div', 'flex min-w-0 flex-1 flex-col gap-0.5');
        textes.appendChild(el('span', 'truncate', `${this.titreDemande(e)}${e.nomTache ? ` (tâche « ${e.nomTache} »)` : ''}`));
        const detail = e.type === 'question' ? (e.questions || []).map((q) => q.question).join(' · ') : e.resume;
        if (detail) textes.appendChild(el('span', 'cl-demande-detail', detail));
        n.appendChild(textes);
        const statut = el('span', 'cl-statut attente', 'En attente');
        n.appendChild(statut);
        if (e.outil === 'ExitPlanMode' && e.detail) {
            const plus = el('details', 'cl-details mt-1 w-full');
            plus.appendChild(el('summary', '', 'Voir le plan'));
            plus.appendChild(markdown(e.detail));
            n.appendChild(plus);
        }
        this.noeuds[e.demande] = statut;
        if (this.decisions[e.demande]) this.decider(this.decisions[e.demande]);
        return n;
    },

    decider(e) {
        this.decisions[e.demande] = e;
        this.demandes = this.demandes.filter((d) => d.demande !== e.demande);
        const statut = this.noeuds[e.demande];
        if (!statut) return;
        const textes = { autorise: `Autorisé · ${e.par}`, refuse: `Refusé · ${e.par}`, repondu: `Répondu · ${e.par}`, annule: 'Annulé' };
        statut.textContent = textes[e.etat] || e.etat;
        statut.className = `cl-statut ${e.etat}`;
        if (e.etat === 'repondu' && e.reponses) {
            const reponse = Object.values(e.reponses).filter(Boolean).join(' · ');
            if (reponse) statut.closest('.cl-demande')?.querySelector('.cl-demande-detail')?.replaceWith(el('span', 'cl-demande-detail', `Réponse : ${reponse}`));
        }
    },

    // La zone de saisie devient la demande d'accord (la plus ancienne en premier)
    dessinerAccord() {
        const zone = this.$refs.accord;
        const e = this.demandes[0];
        if (!e) { if (this.accordAffiche) { zone.replaceChildren(); this.accordAffiche = ''; } return; }
        const cle = `${e.demande}:${this.demandes.length}`;
        if (this.accordAffiche === cle) return;
        this.accordAffiche = cle;
        zone.replaceChildren();

        const tete = el('div', 'cl-accord-tete');
        tete.appendChild(icone(e.type === 'question' ? 'question' : e.outil === 'ExitPlanMode' ? 'plan' : 'bouclier'));
        tete.appendChild(el('span', 'min-w-0 flex-1 truncate', this.titreDemande(e)));
        const infos = [];
        if (e.nomTache) infos.push(`Tâche · ${e.nomTache}`);
        if (this.demandes.length > 1) infos.push(`1 sur ${this.demandes.length}`);
        if (infos.length) tete.appendChild(el('span', 'cl-accord-info', infos.join(' · ')));
        zone.appendChild(tete);

        if (e.type === 'question') { this.accordQuestion(zone, e); return; }
        if (e.raison) zone.appendChild(el('p', 'cl-raison', e.raison));
        if (e.outil === 'ExitPlanMode') {
            const plan = el('div', 'cl-accord-plan');
            plan.appendChild(markdown(e.detail || ''));
            zone.appendChild(plan);
        } else {
            if (e.resume) zone.appendChild(el('pre', 'cl-carte-code', e.resume));
            if (e.detail) {
                const plus = el('details', 'cl-details');
                plus.appendChild(el('summary', '', e.outil === 'Bash' ? 'Pourquoi' : 'Voir le contenu'));
                plus.appendChild(el('pre', 'cl-carte-code', e.detail));
                zone.appendChild(plus);
            }
        }
        const choix = el('div', 'cl-accord-boutons');
        const oui = bouton('bouton bouton-blanc flex-1', [icone('ok'), e.outil === 'ExitPlanMode' ? 'Approuver le plan' : 'Autoriser'], () => this.repondre(e.demande, { decision: 'autoriser' }));
        const non = bouton('bouton flex-1', [icone('non'), 'Refuser'], () => this.repondre(e.demande, { decision: 'refuser' }));
        choix.appendChild(oui);
        choix.appendChild(non);
        zone.appendChild(choix);

        // Refuser en disant à Claude quoi faire à la place
        const autre = el('div', 'cl-accord-autre');
        const champ = el('input');
        champ.type = 'text';
        champ.maxLength = 2000;
        champ.placeholder = 'Ou dites à Claude quoi faire à la place…';
        const envoyer = bouton('cl-accord-envoyer', icone('envoyer'), () => {
            if (champ.value.trim()) this.repondre(e.demande, { decision: 'refuser', message: champ.value.trim() });
        });
        envoyer.setAttribute('aria-label', 'Refuser et envoyer la consigne');
        champ.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); envoyer.click(); } });
        autre.appendChild(champ);
        autre.appendChild(envoyer);
        zone.appendChild(autre);
        this.$nextTick(() => oui.focus());
    },

    accordQuestion(zone, e) {
        const choix = {};
        const questions = Array.isArray(e.questions) ? e.questions : [];
        const valider = bouton('bouton bouton-blanc w-full', [icone('ok'), 'Répondre']);
        valider.disabled = true;
        const verifier = () => { valider.disabled = !questions.every((q) => (choix[q.question] || []).length || (choix[`autre:${q.question}`] || '').trim()); };
        const corps = el('div', 'cl-accord-plan');
        questions.forEach((q) => {
            const bloc = el('div', 'cl-question');
            if (q.header) bloc.appendChild(el('span', 'cl-puce', q.header));
            bloc.appendChild(el('p', 'cl-question-texte', q.question));
            const options = el('div', 'cl-options');
            choix[q.question] = [];
            (q.options || []).forEach((o) => {
                const b = bouton('cl-option', [el('span', 'cl-option-nom', o.label), ...(o.description ? [el('span', 'cl-option-texte', o.description)] : [])]);
                b.addEventListener('click', () => {
                    const liste = choix[q.question];
                    const deja = liste.includes(o.label);
                    if (q.multiSelect) choix[q.question] = deja ? liste.filter((x) => x !== o.label) : [...liste, o.label];
                    else {
                        choix[q.question] = deja ? [] : [o.label];
                        options.querySelectorAll('.cl-option').forEach((x) => x.classList.remove('choisi'));
                    }
                    b.classList.toggle('choisi', choix[q.question].includes(o.label));
                    verifier();
                });
                options.appendChild(b);
            });
            bloc.appendChild(options);
            const autre = el('input', 'cl-autre');
            autre.type = 'text';
            autre.placeholder = 'Autre réponse…';
            autre.maxLength = 2000;
            autre.addEventListener('input', () => { choix[`autre:${q.question}`] = autre.value; verifier(); });
            bloc.appendChild(autre);
            corps.appendChild(bloc);
        });
        zone.appendChild(corps);
        valider.addEventListener('click', () => {
            const reponses = {};
            questions.forEach((q) => { reponses[q.question] = (choix[`autre:${q.question}`] || '').trim() || (choix[q.question] || []).join(', '); });
            this.repondre(e.demande, { reponses });
        });
        zone.appendChild(valider);
    },

    montrerBrouillon(texte) {
        if (!texte) {
            if (this.blocBrouillon) { this.blocBrouillon.remove(); this.blocBrouillon = null; }
            return;
        }
        const nouveau = this.messageClaude(texte);
        nouveau.classList.add('cl-brouillon');
        if (this.blocBrouillon) this.blocBrouillon.replaceWith(nouveau);
        else this.$refs.liste.appendChild(nouveau);
        this.blocBrouillon = nouveau;
    },

    // --- défilement ---
    estEnBas() {
        const d = this.$refs.defile;
        return d.scrollHeight - d.scrollTop - d.clientHeight < d.clientHeight * 0.15 + 8;
    },
    defiler() { this.enBas = this.estEnBas(); },
    allerEnBas() {
        const d = this.$refs.defile;
        d.scrollTop = d.scrollHeight;
        this.enBas = true;
    },

    // --- échanges avec le panneau ---
    async repondre(demande, corps) {
        const zone = this.$refs.accord;
        zone.querySelectorAll('button, input').forEach((b) => { b.disabled = true; });
        const r = await this.poster('/claude/decision', { demande, ...corps });
        if (!r.ok) {
            zone.querySelectorAll('button, input').forEach((b) => { b.disabled = false; });
            this.erreur = r.erreur;
            // La demande n'existe plus côté service : on la retire
            if (/n'attend plus/.test(r.erreur || '')) { this.demandes = this.demandes.filter((d) => d.demande !== demande); this.dessinerAccord(); }
        } else {
            this.erreur = '';
            this.demandes = this.demandes.filter((d) => d.demande !== demande);
            this.dessinerAccord();
        }
        this.charger();
    },

    async poster(url, corps, formulaire) {
        try {
            const r = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: formulaire
                    ? { Accept: 'application/json', 'X-CSRF-TOKEN': jeton() }
                    : { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': jeton() },
                body: formulaire || JSON.stringify(corps),
            });
            if (r.status === 401 || r.status === 419) { window.location.href = '/'; return { ok: false, erreur: '' }; }
            const d = await r.json().catch(() => ({}));
            if (r.ok) return { ok: true, ...d };
            if (r.status === 413) return { ok: false, erreur: 'Fichiers trop lourds (64 Mo au total).' };
            const premiere = d.errors ? Object.values(d.errors)[0]?.[0] : '';
            return { ok: false, erreur: d.erreur || premiere || d.message || 'Une erreur est survenue.' };
        } catch (e) {
            return { ok: false, erreur: 'Connexion au panneau perdue.' };
        }
    },

    async lireJson(url) {
        try {
            const r = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (r.status === 401) { window.location.href = '/'; return null; }
            const d = await r.json().catch(() => ({}));
            return r.ok ? d : { erreur: d.erreur || 'Indisponible pour le moment.' };
        } catch (e) {
            return { erreur: 'Connexion au panneau perdue.' };
        }
    },

    async regler(changement) {
        const avant = { ...this.reglages };
        this.reglages = { ...this.reglages, ...changement };
        const r = await this.poster('/claude/reglages', changement);
        if (!r.ok) { this.reglages = avant; this.erreur = r.erreur; }
        this.charger();
        return r.ok;
    },

    // --- feuilles : Joindre, Autorisations, Modèle, Effort, Utilisation, Tâches, Mémoire, Photo ---
    ouvrirAjout() { this.ouvrirFeuille('ajout'); },
    ouvrirMode() { this.ouvrirFeuille('mode'); },
    ouvrirModele() { this.ouvrirFeuille('modele'); },
    ouvrirEffort() { this.ouvrirFeuille('effort'); },
    ouvrirUtilisation() { this.ouvrirFeuille('utilisation'); },
    ouvrirTaches() { this.ouvrirFeuille('taches'); },
    ouvrirMemoire() { this.ouvrirFeuille('memoire'); },
    ouvrirConnecteurs() { this.ouvrirFeuille('connecteurs'); },
    echap() { if (this.feuilleOuverte) this.fermerFeuille(); },
    ouvrirFeuille(type) {
        this.couperCamera();
        this.typeFeuille = type;
        this.titreFeuille = TITRES[type] || '';
        this.$refs.feuille.replaceChildren();
        this.feuilleOuverte = true;
        this.dessinerFeuille();
    },
    fermerFeuille() {
        this.couperCamera();
        clearTimeout(this.rafraichirFeuille);
        this.feuilleOuverte = false;
    },

    // Une carte de choix, comme celles des tâches planifiées
    choix(nomIcone, titre, texte, actif, action) {
        const contenu = [];
        if (nomIcone) { const i = el('span', 'cl-choix-icone'); i.appendChild(icone(nomIcone)); contenu.push(i); }
        const t = el('span', 'flex min-w-0 flex-1 flex-col gap-0.5');
        t.appendChild(el('span', 'text-[0.86rem] font-medium', titre));
        if (texte) t.appendChild(el('span', 'cl-menu-texte', texte));
        contenu.push(t);
        contenu.push(actif === null ? icone('fleche') : el('span', `cl-rond${actif ? ' actif' : ''}`)); // null : une action (Joindre), pas un choix
        return bouton(`cl-choix${actif ? ' actif' : ''}`, contenu, action);
    },

    async dessinerFeuille() {
        const f = this.$refs.feuille;
        clearTimeout(this.rafraichirFeuille);
        const type = this.typeFeuille;
        if (type === 'photo') { this.feuillePhoto(f); return; }
        if (type === 'ajout') { this.feuilleAjout(f); return; }
        if (type === 'mode') { this.feuilleMode(f); return; }
        if (type === 'effort') { this.feuilleEffort(f); return; }
        if (type === 'modele') { await this.feuilleModele(f); return; }
        if (!f.childElementCount) f.appendChild(el('p', 'cl-menu-note', 'Chargement…'));
        const url = { utilisation: '/claude/utilisation', taches: '/claude/taches', memoire: '/claude/memoire', connecteurs: '/claude/connecteurs' }[type];
        const d = await this.lireJson(url);
        if (!this.feuilleOuverte || this.typeFeuille !== type) return;
        f.replaceChildren();
        if (!d || d.erreur) { f.appendChild(this.ligne('alerte', d?.erreur || 'Indisponible.', 'cl-ligne cl-erreur')); return; }
        if (type === 'utilisation') this.feuilleUtilisation(f, d);
        if (type === 'taches') {
            this.feuilleTaches(f, d);
            if (d.enCours) this.rafraichirFeuille = setTimeout(() => this.dessinerFeuille(), 5000);
        }
        if (type === 'memoire') this.feuilleMemoire(f, d);
        if (type === 'connecteurs') this.feuilleConnecteurs(f, d);
    },

    feuilleConnecteurs(f, d) {
        f.appendChild(el('p', 'cl-menu-note', 'Les outils que Claude peut utiliser en plus. Les jetons sont chiffrés et ne se réaffichent jamais.'));
        CONNECTEURS.forEach(([id, nom, texte, ic, aide]) => {
            const presents = (d.derniers || []).filter((x) => x.nom === id || x.nom.startsWith(`${id}-`));
            let etat = ['Prêt', ''];
            if (aide && !d.jetons?.[id]) etat = ['Jeton à ajouter', 'attente'];
            else if (presents.some((x) => x.etat === 'failed')) etat = ['En panne', 'refuse'];
            else if (presents.length && presents.every((x) => x.etat === 'connected')) etat = ['Branché', 'autorise'];
            const carte = el('div', 'cl-tache');
            const haut = el('div', 'flex items-center gap-3');
            const i = el('span', 'cl-choix-icone');
            i.appendChild(icone(ic));
            haut.appendChild(i);
            const t = el('div', 'flex min-w-0 flex-1 flex-col gap-0.5');
            t.appendChild(el('span', 'text-[0.86rem] font-medium', nom));
            t.appendChild(el('span', 'cl-menu-texte', texte));
            haut.appendChild(t);
            haut.appendChild(el('span', `cl-statut ${etat[1]}`, etat[0]));
            carte.appendChild(haut);
            if (aide) {
                const ligne = el('div', 'cl-accord-autre');
                const champ = el('input');
                champ.type = 'password';
                champ.autocomplete = 'off';
                champ.spellcheck = false;
                champ.maxLength = 300;
                champ.placeholder = d.jetons?.[id] ? 'Remplacer le jeton…' : 'Coller le jeton…';
                champ.setAttribute('aria-label', `Jeton ${nom}`);
                const poser = async (valeur) => {
                    const r = await this.poster('/claude/jetons', { service: id, jeton: valeur });
                    if (!r.ok) { this.erreur = r.erreur; aideTexte.textContent = r.erreur; aideTexte.className = 'cl-menu-texte text-red-200'; return; }
                    this.erreur = '';
                    this.dessinerFeuille();
                };
                const enregistrer = bouton('bouton bouton-blanc bouton-petit', 'Enregistrer', () => { if (champ.value.trim()) poser(champ.value.trim()); });
                champ.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); enregistrer.click(); } });
                ligne.appendChild(champ);
                ligne.appendChild(enregistrer);
                if (d.jetons?.[id]) ligne.appendChild(bouton('bouton bouton-petit', 'Retirer', () => poser('')));
                carte.appendChild(ligne);
                const aideTexte = el('span', 'cl-menu-texte', aide);
                carte.appendChild(aideTexte);
            }
            f.appendChild(carte);
        });
        if (!d.service) f.appendChild(this.ligne('alerte', 'Le service Claude ne répond pas : état des connecteurs inconnu.', 'cl-ligne cl-erreur'));
        f.appendChild(el('p', 'cl-menu-note', 'Un nouveau connecteur ou jeton est pris en compte au prochain message.'));
    },

    feuilleAjout(f) {
        f.replaceChildren();
        f.appendChild(this.choix('camera', 'Prendre une photo', 'Avec la caméra de l\'ordinateur.', null, () => this.ouvrirFeuille('photo')));
        f.appendChild(this.choix('image', 'Ajouter des images', 'PNG, JPEG, GIF, WebP… Les grandes images sont réduites.', null, () => { this.fermerFeuille(); this.$refs.images.click(); }));
        f.appendChild(this.choix('trombone', 'Ajouter des fichiers', 'Tout type : PDF, tableurs, journaux, code, archives…', null, () => { this.fermerFeuille(); this.$refs.fichiers.click(); }));
        f.appendChild(el('p', 'cl-menu-note', `${MAX_FICHIERS} fichiers au plus par message, 20 Mo chacun. Vous pouvez aussi les glisser ou les coller dans la zone de saisie.`));
    },

    feuilleMode(f) {
        f.replaceChildren();
        Object.entries(MODES).forEach(([cle, [titre, texte, ic]]) => {
            f.appendChild(this.choix(ic, titre, texte, this.reglages.mode === cle, async () => { this.fermerFeuille(); await this.regler({ mode: cle }); }));
        });
        f.appendChild(el('p', 'cl-menu-note', 'Quel que soit le mode : redémarrage, SSH, pare-feu, comptes, secrets et envoi de données hors du serveur demandent toujours votre accord. Le choix vaut pour tous les administrateurs.'));
    },

    feuilleEffort(f) {
        f.replaceChildren();
        Object.entries(EFFORTS).forEach(([cle, [titre, texte]]) => {
            f.appendChild(this.choix(null, titre, texte, this.reglages.effort === cle, async () => { this.fermerFeuille(); await this.regler({ effort: cle }); }));
        });
        f.appendChild(el('p', 'cl-menu-note', 'Plus d\'effort = réponses plus réfléchies, mais plus lentes et plus chères.'));
    },

    async feuilleModele(f) {
        f.replaceChildren();
        if (!this.modeles) {
            f.appendChild(el('p', 'cl-menu-note', 'Lecture des modèles disponibles…'));
            await this.chargerModeles();
            if (!this.feuilleOuverte || this.typeFeuille !== 'modele') return;
            f.replaceChildren();
        }
        this.modeles.forEach((m) => {
            const famille = FAMILLES.find(([motif]) => motif.test(m.id));
            const nom = nomModele(m.id, this.modeles);
            f.appendChild(this.choix(famille?.[2] || 'puce', nom, famille ? famille[1] : m.id, this.reglages.modele === m.id, async () => {
                this.fermerFeuille();
                await this.regler({ modele: m.id, libelle: nom });
            }));
        });
        f.appendChild(el('p', 'cl-menu-note', 'Liste lue en direct auprès d\'Anthropic. Les agents et les tâches planifiées gardent leur propre modèle.'));
    },

    async chargerModeles() {
        const d = await this.lireJson('/claude/modeles');
        if (d?.modeles?.length) this.modeles = d.modeles.filter((m) => /^claude-/.test(m.id));
        else this.modeles = [{ id: this.reglages.modele, nom: nomModele(this.reglages.modele) }];
    },

    feuilleUtilisation(f, d) {
        const periodes = [['jour', 'Aujourd\'hui'], ['semaine', '7 jours'], ['mois', '30 jours'], ['total', 'Depuis le début']];
        const grille = el('div', 'cl-chiffres');
        periodes.forEach(([cle, nom]) => {
            const p = d.periodes?.[cle] || {};
            const c = el('div', 'cl-chiffre');
            c.appendChild(el('span', 'cl-chiffre-nom', nom));
            c.appendChild(el('span', 'cl-chiffre-valeur', argent(p.cout)));
            c.appendChild(el('span', 'cl-chiffre-sous', `${p.tours || 0} échange${(p.tours || 0) > 1 ? 's' : ''} · ${jetons((p.entree || 0) + (p.sortie || 0) + (p.cache || 0))} jetons`));
            grille.appendChild(c);
        });
        f.appendChild(grille);

        // 30 derniers jours : une barre par jour
        const max = Math.max(0.0001, ...(d.jours || []).map((j) => j.cout));
        const barres = el('div', 'cl-barres');
        (d.jours || []).forEach((j) => {
            const b = el('span', 'cl-barre');
            b.title = `${new Date(j.date).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })} : ${argent(j.cout)}`;
            const plein = el('span', 'cl-barre-plein');
            plein.style.height = `${Math.max(j.cout > 0 ? 6 : 0, (j.cout / max) * 100)}%`;
            b.appendChild(plein);
            barres.appendChild(b);
        });
        f.appendChild(el('p', 'cl-menu-section', '30 derniers jours'));
        f.appendChild(barres);

        const liste = (titre, lignes) => {
            if (!lignes.length) return;
            f.appendChild(el('p', 'cl-menu-section', titre));
            const boite = el('div', 'cl-lignes');
            lignes.forEach(([nom, sous, cout]) => {
                const l = el('div', 'cl-ligne-chiffre');
                const t = el('span', 'flex min-w-0 flex-col');
                t.appendChild(el('span', 'truncate', nom));
                if (sous) t.appendChild(el('span', 'cl-menu-texte', sous));
                l.appendChild(t);
                l.appendChild(el('span', 'shrink-0 font-mono text-[0.78rem]', argent(cout)));
                boite.appendChild(l);
            });
            f.appendChild(boite);
        };
        liste('Par modèle (30 jours)', (d.modeles || []).map((m) => [nomModele(m.id, this.modeles), `${jetons(m.entree)} entrée · ${jetons(m.sortie)} sortie · ${jetons(m.cache)} cache`, m.cout]));
        liste('Par origine (30 jours)', (d.origines || []).map((o) => [o.nom, '', o.cout]));
        liste('Par administrateur (30 jours)', (d.auteurs || []).map((a) => [a.nom, '', a.cout]));
        f.appendChild(el('p', 'cl-menu-note', 'Estimation faite par Claude à chaque échange, agents compris. La facture exacte est dans la Console d\'Anthropic.'));
    },

    feuilleTaches(f, d) {
        f.appendChild(el('p', 'cl-menu-note', 'Claude s\'occupe du serveur la nuit (heure de Lomé). Jamais chaque jour, pour ne pas consommer. Le rapport arrive ici et sur Telegram.'));
        if (d.enCours) {
            const t = (d.taches || []).find((x) => x.id === d.enCours.id);
            const bandeau = el('div', 'cl-bandeau');
            bandeau.appendChild(el('span', 'cl-pulse size-2 shrink-0 rounded-full bg-[#d97757]'));
            bandeau.appendChild(el('span', 'min-w-0 flex-1 truncate', `${t?.nom || 'Une tâche'} tourne depuis ${Math.max(1, Math.round((Date.now() - d.enCours.depuis) / 60000))} min`));
            bandeau.appendChild(bouton('bouton bouton-petit', 'Arrêter', async () => {
                const r = await this.poster('/claude/taches/arreter', {});
                if (!r.ok) this.erreur = r.erreur;
                this.dessinerFeuille();
            }));
            f.appendChild(bandeau);
        }
        (d.taches || []).forEach((t) => {
            const carte = el('div', 'cl-tache');
            const haut = el('div', 'flex items-center gap-3');
            const textes = el('div', 'flex min-w-0 flex-1 flex-col');
            textes.appendChild(el('span', 'truncate text-[0.86rem] font-medium', t.nom));
            textes.appendChild(el('span', 'cl-menu-texte', `${nomModele(t.modele, this.modeles)} · ${t.budget} $ au plus par passage`));
            haut.appendChild(textes);
            const inter = bouton(`cl-interrupteur${t.actif ? ' actif' : ''}`, el('span'), async () => {
                const r = await this.poster(`/claude/taches/${t.id}`, { actif: !t.actif });
                if (!r.ok) this.erreur = r.erreur;
                this.dessinerFeuille();
            });
            inter.setAttribute('aria-label', t.actif ? 'Mettre en pause' : 'Activer');
            haut.appendChild(inter);
            carte.appendChild(haut);

            const frequences = el('div', 'cl-segments');
            Object.entries(FREQUENCES).forEach(([cle, nom]) => {
                frequences.appendChild(bouton(`cl-segment${t.frequence === cle ? ' actif' : ''}`, nom, async () => {
                    if (t.frequence === cle) return;
                    const r = await this.poster(`/claude/taches/${t.id}`, { frequence: cle });
                    if (!r.ok) this.erreur = r.erreur;
                    this.dessinerFeuille();
                }));
            });
            carte.appendChild(frequences);

            const bas = el('div', 'flex items-center gap-2 text-[0.72rem] text-gris');
            const infos = el('div', 'flex min-w-0 flex-1 flex-col');
            infos.appendChild(el('span', 'truncate', t.actif ? `Prochaine : ${dateLongue(t.prochaine)}` : 'En pause'));
            if (t.derniere) infos.appendChild(el('span', 'truncate text-gris-2', `Dernière : ${ETATS_TACHE[t.derniere.etat] || t.derniere.etat}, ${dateLongue(t.derniere.date)}, ${argent(t.derniere.cout)}`));
            bas.appendChild(infos);
            const lancer = bouton('bouton bouton-petit', [icone('jouer'), 'Lancer'], async () => {
                lancer.disabled = true;
                const r = await this.poster(`/claude/taches/${t.id}/lancer`, {});
                if (!r.ok) this.erreur = r.erreur;
                this.charger();
                this.dessinerFeuille();
            });
            lancer.disabled = !!d.enCours;
            bas.appendChild(lancer);
            carte.appendChild(bas);
            f.appendChild(carte);
        });
    },

    feuilleMemoire(f, d) {
        const reglage = (titre, texte, actif, desactive, action) => {
            const l = el('div', 'cl-reglage');
            const t = el('div', 'flex min-w-0 flex-1 flex-col');
            t.appendChild(el('span', 'text-[0.86rem] font-medium', titre));
            t.appendChild(el('span', 'cl-menu-texte', texte));
            l.appendChild(t);
            const b = bouton(`cl-interrupteur${actif ? ' actif' : ''}`, el('span'), action);
            b.disabled = desactive;
            l.appendChild(b);
            return l;
        };
        f.appendChild(reglage('Mémoire', 'Claude garde ce qui sert d\'une fois à l\'autre : décisions, préférences, état du serveur.', d.memoire, false, async () => {
            await this.regler({ memoire: !d.memoire });
            this.dessinerFeuille();
        }));
        f.appendChild(reglage('Inclure les sujets sensibles', 'Failles trouvées, incidents, détails de sécurité. Jamais de mot de passe ni de clé.', d.sensibles, !d.memoire, async () => {
            await this.regler({ sensibles: !d.sensibles });
            this.dessinerFeuille();
        }));
        const generer = bouton('bouton bouton-blanc mt-1 w-full', [icone('ampoule'), 'Générer la mémoire maintenant'], async () => {
            generer.disabled = true;
            const r = await this.poster('/claude/memoire', {});
            if (!r.ok) { this.erreur = r.erreur; generer.disabled = false; return; }
            this.fermerFeuille();
            this.charger();
        });
        generer.disabled = !d.memoire || !this.cle;
        f.appendChild(generer);
        f.appendChild(el('p', 'cl-menu-section', 'Ce que Claude retient'));
        if (!d.fichiers?.length) f.appendChild(el('p', 'cl-menu-note', 'Pas encore de mémoire.'));
        (d.fichiers || []).forEach((m) => {
            const plus = el('details', 'cl-details cl-memoire');
            plus.open = m.nom === 'MEMORY.md';
            plus.appendChild(el('summary', '', m.nom === 'MEMORY.md' ? 'Sommaire' : m.nom.replace(/\.md$/, '')));
            plus.appendChild(markdown(String(m.contenu).replace(/^---[\s\S]*?---\s*/, '')));
            f.appendChild(plus);
        });
    },

    // Photo : caméra de l'ordinateur, une image ajoutée aux pièces jointes
    async feuillePhoto(f) {
        f.replaceChildren();
        const video = el('video', 'cl-camera');
        video.autoplay = true;
        video.muted = true;
        video.playsInline = true;
        f.appendChild(video);
        const prendre = bouton('bouton bouton-blanc mt-3 w-full', [icone('camera'), 'Prendre la photo']);
        prendre.disabled = true;
        f.appendChild(prendre);
        try {
            this.flux = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1600 }, height: { ideal: 1200 } }, audio: false });
            video.srcObject = this.flux;
            prendre.disabled = false;
        } catch (e) {
            f.replaceChildren(this.ligne('alerte', e?.name === 'NotAllowedError' ? 'La caméra est refusée par le navigateur.' : 'Aucune caméra trouvée sur cet ordinateur.', 'cl-ligne cl-erreur'));
            return;
        }
        prendre.addEventListener('click', () => {
            const c = document.createElement('canvas');
            c.width = video.videoWidth;
            c.height = video.videoHeight;
            c.getContext('2d').drawImage(video, 0, 0);
            c.toBlob((blob) => {
                if (blob) this.prendre([new File([blob], `photo-${new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-')}.jpg`, { type: 'image/jpeg' })]);
                this.fermerFeuille();
            }, 'image/jpeg', 0.9);
        });
    },
    couperCamera() {
        if (this.flux) { this.flux.getTracks().forEach((t) => t.stop()); this.flux = null; }
    },

    // --- saisie et pièces jointes ---
    ajuster() {
        const t = this.$refs.texte;
        t.style.height = 'auto';
        t.style.height = `${rem(t.scrollHeight)}rem`;
        if (this.erreur) this.erreur = '';
    },
    touche(e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            this.envoyer();
        }
    },
    choisir(e) { this.prendre([...e.target.files]); e.target.value = ''; },
    coller(e) {
        const fichiers = [...(e.clipboardData?.files || [])];
        if (fichiers.length) { e.preventDefault(); this.prendre(fichiers); }
    },
    survol() { this.glisse = true; },
    quitter() { this.glisse = false; },
    deposer(e) { this.glisse = false; this.prendre([...(e.dataTransfer?.files || [])]); },

    async prendre(fichiers) {
        for (const f of fichiers) {
            if (this.joints.length >= MAX_FICHIERS) { this.erreur = `${MAX_FICHIERS} fichiers au plus.`; break; }
            const pret = /^image\/(png|jpeg|webp)$/.test(f.type) ? await this.reduire(f) : f;
            if (pret.size > POIDS_MAX) { this.erreur = `« ${f.name} » dépasse 20 Mo.`; continue; }
            const image = /^image\//.test(pret.type);
            const apercu = image ? await new Promise((ok) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = () => ok(''); r.readAsDataURL(pret); }) : '';
            this.joints.push({ fichier: pret, apercu, image });
        }
        this.dessinerApercus();
    },

    // Une grande image est réduite avant l'envoi (Claude la réduirait de toute façon)
    async reduire(f) {
        let img;
        try { img = await createImageBitmap(f); } catch (e) { return f; }
        const echelle = Math.min(1, COTE_MAX / Math.max(img.width, img.height));
        if (echelle === 1 && f.size <= 3.5 * 1024 * 1024) { img.close?.(); return f; }
        const c = document.createElement('canvas');
        c.width = Math.round(img.width * echelle);
        c.height = Math.round(img.height * echelle);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        img.close?.();
        const type = f.type === 'image/png' ? 'image/png' : 'image/jpeg';
        const blob = await new Promise((ok) => c.toBlob(ok, type, 0.9));
        return blob ? new File([blob], f.name.replace(/\.\w+$/, type === 'image/png' ? '.png' : '.jpg'), { type }) : f;
    },

    dessinerApercus() {
        const zone = this.$refs.apercus;
        zone.replaceChildren();
        this.joints.forEach((j, i) => {
            const retirer = bouton('cl-apercu-x', icone('retirer'), () => { this.joints.splice(i, 1); this.dessinerApercus(); });
            retirer.setAttribute('aria-label', 'Retirer');
            if (j.image && j.apercu) {
                const boite = el('div', 'cl-apercu');
                const img = el('img');
                img.src = j.apercu;
                img.alt = j.fichier.name;
                boite.appendChild(img);
                boite.appendChild(retirer);
                zone.appendChild(boite);
            } else {
                const carte = el('div', 'cl-apercu-fichier');
                const ic = el('span', 'cl-fichier-icone');
                ic.appendChild(icone(iconeFichier(j.fichier.type, j.fichier.name)));
                carte.appendChild(ic);
                const t = el('span', 'flex min-w-0 flex-col');
                t.appendChild(el('span', 'cl-fichier-nom', j.fichier.name));
                t.appendChild(el('span', 'cl-fichier-sous', `${extension(j.fichier.name)} · ${taille(j.fichier.size)}`));
                carte.appendChild(t);
                carte.appendChild(retirer);
                zone.appendChild(carte);
            }
        });
    },

    async envoyer() {
        const t = this.$refs.texte;
        const texte = t.value.trim();
        if (this.envoi || (!texte && !this.joints.length)) return;
        if (!this.cle) { this.erreur = 'La clé API Claude manque sur le serveur.'; return; }
        this.envoi = true;
        this.erreur = '';
        const f = new FormData();
        f.append('texte', texte);
        this.joints.forEach((j) => f.append('fichiers[]', j.fichier, j.fichier.name || 'fichier'));
        const r = await this.poster('/claude/message', null, f);
        this.envoi = false;
        if (!r.ok) { this.erreur = r.erreur; return; }
        t.value = '';
        this.ajuster();
        this.joints = [];
        this.dessinerApercus();
        this.occupe = true;
        this.premier = true; // on descend pour voir sa question
        this.charger();
    },

    async arreter() {
        const r = await this.poster('/claude/arreter', {});
        if (!r.ok) this.erreur = r.erreur;
        this.charger();
    },
});
