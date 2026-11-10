// Le volet Claude du panneau : une seule discussion partagée par tous les administrateurs, avec Claude sur le serveur.
// Le fil est construit ici, élément par élément (textContent seulement : rien de ce qui arrive n'est lu comme du HTML).
// Compatible avec la version CSP d'Alpine : les attributs des pages ne citent que des noms de propriétés ou de méthodes.

const MAX_IMAGES = 5;
const COTE_MAX = 1568; // au-delà, Claude réduit l'image de toute façon
const POIDS_MAX = 3.5 * 1024 * 1024;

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

function jeton() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function heure(iso) {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    const auj = new Date();
    const memeJour = d.toDateString() === auj.toDateString();
    const h = d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    return memeJour ? h : `${d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })} ${h}`;
}

function rem(px) {
    return px / (parseFloat(getComputedStyle(document.documentElement).fontSize) || 16);
}

// ---------- Un petit Markdown sûr (DOM seulement) ----------
function enLigne(parent, texte) {
    const motif = /(`[^`\n]+`)|(\*\*[^*\n]+\*\*)|(\[[^\]\n]+\]\((https?:\/\/[^)\s]+)\))|(\*[^*\s\n][^*\n]*\*)/g;
    let dernier = 0;
    let m;
    while ((m = motif.exec(texte))) {
        if (m.index > dernier) parent.appendChild(document.createTextNode(texte.slice(dernier, m.index)));
        if (m[1]) parent.appendChild(el('code', '', m[1].slice(1, -1)));
        else if (m[2]) parent.appendChild(el('strong', '', m[2].slice(2, -2)));
        else if (m[3]) {
            const a = el('a', '', m[3].slice(1, m[3].indexOf('](')));
            a.href = m[4];
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            parent.appendChild(a);
        } else if (m[5]) parent.appendChild(el('em', '', m[5].slice(1, -1)));
        dernier = motif.lastIndex;
    }
    if (dernier < texte.length) parent.appendChild(document.createTextNode(texte.slice(dernier)));
}

function blocCode(langue, code) {
    const boite = el('div', 'cl-code');
    const tete = el('div', 'cl-code-tete');
    tete.appendChild(el('span', '', langue || 'code'));
    const copier = el('button', 'cl-copier');
    copier.type = 'button';
    copier.appendChild(icone('copier'));
    const mot = el('span', '', 'Copier');
    copier.appendChild(mot);
    copier.addEventListener('click', () => {
        navigator.clipboard?.writeText(code).then(() => { mot.textContent = 'Copié'; setTimeout(() => { mot.textContent = 'Copier'; }, 1500); });
    });
    tete.appendChild(copier);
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
            const ordonnee = /^\s*\d+[.)]\s+/.test(ligne);
            const liste = el(ordonnee ? 'ol' : 'ul');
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
    TodoWrite: ['liste', 'Plan', 'noter son plan'],
};
const outil = (nom) => OUTILS[nom] || ['outil', nom, `utiliser ${nom}`];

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
    images: [],
    glisse: false,
    enBas: true,
    minuterie: null,
    noeuds: {},
    decisions: {},
    outils: {},
    blocBrouillon: null,
    premier: true,
    lecture: false,
    relire: false,

    init() {
        this.charger();
        document.addEventListener('visibilitychange', () => { if (!document.hidden) this.charger(); });
        // Ouvrir le volet : on recharge tout de suite et on descend en bas du fil
        this.$watch('claude', (ouvert) => { if (ouvert) { this.charger(); this.$nextTick(() => this.allerEnBas()); } });
    },
    destroy() { clearTimeout(this.minuterie); },

    // --- états affichés ---
    get vide() { return this.nombre === 0 && !this.brouillon && !this.occupe; },
    get reflechit() { return this.occupe && !this.brouillon && this.attente === 0; },
    get sansCle() { return !this.cle; },
    get horsService() { return this.cle && !this.service; },
    get pasOccupe() { return !this.occupe; },
    get pasErreur() { return !this.erreur; },
    get bloque() { return this.envoi || !this.cle; },
    get boutonBas() { return !this.enBas && this.nombre > 0; },
    get libelleEtat() {
        if (!this.service) return 'Hors service';
        if (this.attente) return 'Attend votre accord';
        return this.occupe ? 'Travaille' : 'Prêt';
    },
    get classePoint() {
        if (!this.service) return 'bg-rouge';
        if (this.attente) return 'bg-[#d97757]';
        return this.occupe ? 'bg-[#d97757] cl-pulse' : 'bg-vert';
    },
    get classeEtat() { return this.attente ? 'border-[#d97757]/40 text-[#e9a58c]' : ''; },
    get classeSaisie() { return this.glisse ? 'border-[#d97757]' : 'border-bord focus-within:border-white/25'; },

    // --- lecture du fil ---
    async charger() {
        clearTimeout(this.minuterie);
        // Une seule lecture à la fois : si on en redemande une pendant qu'elle tourne, elle repart juste après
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
        const ouvert = this.claude;
        const delai = ouvert ? (this.occupe || this.attente ? 1500 : 4000) : 12000;
        this.minuterie = setTimeout(() => this.charger(), delai);
    },

    recevoir(d) {
        this.cle = !!d.cle;
        this.service = !!d.service;
        this.occupe = !!d.occupe;
        this.attente = d.attente || 0;
        window.dispatchEvent(new CustomEvent('claude-attente', { detail: this.attente }));
        const enBas = this.premier || this.estEnBas();
        for (const e of d.evenements || []) {
            if (e.id <= this.dernier) continue;
            this.dernier = e.id;
            try { this.ajouter(e); } catch (err) { console.error('Volet Claude, événement', e.id, err); }
        }
        this.montrerBrouillon(this.occupe ? d.brouillon || '' : '');
        if (enBas) this.$nextTick(() => this.allerEnBas());
        this.premier = false;
    },

    // --- dessin du fil ---
    liste() { return this.$refs.liste; },

    ajouter(e) {
        const l = this.liste();
        switch (e.type) {
            case 'utilisateur': l.appendChild(this.messageAdmin(e)); this.nombre++; break;
            case 'texte': l.appendChild(this.messageClaude(e.texte)); this.nombre++; break;
            case 'outil': l.appendChild(this.ligneOutil(e)); break;
            case 'resultat': this.marquerOutil(e); break;
            case 'permission': l.appendChild(this.cartePermission(e)); this.nombre++; break;
            case 'question': l.appendChild(this.carteQuestion(e)); this.nombre++; break;
            case 'decision': this.decider(e); break;
            case 'fin': l.appendChild(this.ligneFin(e)); break;
            case 'erreur': l.appendChild(this.ligne('alerte', e.message, 'cl-ligne cl-erreur')); this.nombre++; break;
            case 'arret': l.appendChild(this.ligne('arret', `Arrêté par ${e.par}`, 'cl-ligne')); break;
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
        if (e.images?.length) {
            const g = el('div', 'cl-images');
            e.images.forEach((nom) => {
                const a = el('a');
                a.href = `/claude/image/${nom}`;
                a.target = '_blank';
                a.rel = 'noopener';
                const img = el('img');
                img.src = `/claude/image/${nom}`;
                img.alt = '';
                img.loading = 'lazy';
                a.appendChild(img);
                g.appendChild(a);
            });
            bulle.appendChild(g);
        }
        if (e.texte) bulle.appendChild(el('div', 'cl-bulle-texte', e.texte));
        bloc.appendChild(bulle);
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

    marquerOutil(e) {
        const n = this.outils[e.outil_id];
        if (n && e.erreur) n.classList.add('rate');
    },

    ligneFin(e) {
        const morceaux = [];
        if (e.etat && e.etat !== 'success') morceaux.push('Interrompu');
        else morceaux.push('Terminé');
        if (e.duree) morceaux.push(`${Math.max(1, Math.round(e.duree / 1000))} s`);
        if (typeof e.cout === 'number' && e.cout > 0) morceaux.push(`${e.cout.toLocaleString('fr-FR', { maximumFractionDigits: 3 })} $`);
        const n = el('div', 'cl-fin');
        n.appendChild(el('span', '', morceaux.join(' · ')));
        return n;
    },

    cartePermission(e) {
        const [, , action] = outil(e.outil);
        const carte = el('div', 'cl-carte');
        const tete = el('div', 'cl-carte-tete');
        tete.appendChild(icone('bouclier'));
        tete.appendChild(el('span', '', `Claude veut ${action}`));
        tete.appendChild(el('span', 'cl-carte-heure', heure(e.date)));
        carte.appendChild(tete);
        if (e.resume) carte.appendChild(el('pre', 'cl-carte-code', e.resume));
        if (e.detail) {
            const plus = el('details', 'cl-details');
            plus.appendChild(el('summary', '', e.outil === 'Bash' ? 'Pourquoi' : 'Voir le contenu'));
            plus.appendChild(el('pre', 'cl-carte-code', e.detail));
            carte.appendChild(plus);
        }
        const pied = el('div', 'cl-carte-pied');
        const oui = el('button', 'bouton bouton-blanc bouton-petit', 'Autoriser');
        const non = el('button', 'bouton bouton-petit', 'Refuser');
        oui.type = 'button';
        non.type = 'button';
        oui.addEventListener('click', () => this.repondre(e.demande, { decision: 'autoriser' }, pied));
        non.addEventListener('click', () => this.repondre(e.demande, { decision: 'refuser' }, pied));
        pied.appendChild(oui);
        pied.appendChild(non);
        carte.appendChild(pied);
        this.noeuds[e.demande] = pied;
        if (this.decisions[e.demande]) this.decider(this.decisions[e.demande]);
        return carte;
    },

    carteQuestion(e) {
        const carte = el('div', 'cl-carte');
        const tete = el('div', 'cl-carte-tete');
        tete.appendChild(icone('question'));
        tete.appendChild(el('span', '', 'Claude vous pose une question'));
        tete.appendChild(el('span', 'cl-carte-heure', heure(e.date)));
        carte.appendChild(tete);
        const choix = {};
        const valider = el('button', 'bouton bouton-blanc bouton-petit', 'Répondre');
        valider.type = 'button';
        valider.disabled = true;
        const questions = Array.isArray(e.questions) ? e.questions : [];
        const verifier = () => { valider.disabled = !questions.every((q) => (choix[q.question] || []).length || (choix[`autre:${q.question}`] || '').trim()); };
        questions.forEach((q) => {
            const bloc = el('div', 'cl-question');
            if (q.header) bloc.appendChild(el('span', 'cl-puce', q.header));
            bloc.appendChild(el('p', 'cl-question-texte', q.question));
            const options = el('div', 'cl-options');
            choix[q.question] = [];
            (q.options || []).forEach((o) => {
                const b = el('button', 'cl-option');
                b.type = 'button';
                b.appendChild(el('span', 'cl-option-nom', o.label));
                if (o.description) b.appendChild(el('span', 'cl-option-texte', o.description));
                b.addEventListener('click', () => {
                    const liste = choix[q.question];
                    const deja = liste.includes(o.label);
                    if (q.multiSelect) {
                        choix[q.question] = deja ? liste.filter((x) => x !== o.label) : [...liste, o.label];
                    } else {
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
            carte.appendChild(bloc);
        });
        const pied = el('div', 'cl-carte-pied');
        valider.addEventListener('click', () => {
            const reponses = {};
            questions.forEach((q) => {
                const libre = (choix[`autre:${q.question}`] || '').trim();
                reponses[q.question] = libre || (choix[q.question] || []).join(', ');
            });
            this.repondre(e.demande, { reponses }, pied);
        });
        pied.appendChild(valider);
        carte.appendChild(pied);
        this.noeuds[e.demande] = pied;
        if (this.decisions[e.demande]) this.decider(this.decisions[e.demande]);
        return carte;
    },

    decider(e) {
        this.decisions[e.demande] = e;
        const pied = this.noeuds[e.demande];
        if (!pied) return;
        const textes = { autorise: `Autorisé par ${e.par}`, refuse: `Refusé par ${e.par}`, repondu: `Répondu par ${e.par}`, annule: `Annulé (${e.par})` };
        const icones = { autorise: 'ok', repondu: 'ok', refuse: 'non', annule: 'arret' };
        pied.replaceChildren(this.ligne(icones[e.etat] || 'ok', textes[e.etat] || e.etat, `cl-decision ${e.etat}`));
        const carte = pied.closest('.cl-carte');
        carte?.querySelectorAll('button, input').forEach((b) => { b.disabled = true; });
        // Questions : on montre ce qui a été choisi
        if (carte && e.reponses) {
            carte.querySelectorAll('.cl-question').forEach((bloc) => {
                const q = bloc.querySelector('.cl-question-texte')?.textContent || '';
                const reponse = String(e.reponses[q] || '');
                const choisis = reponse.split(', ');
                let trouve = false;
                bloc.querySelectorAll('.cl-option').forEach((o) => {
                    const oui = choisis.includes(o.querySelector('.cl-option-nom')?.textContent);
                    o.classList.toggle('choisi', oui);
                    trouve = trouve || oui;
                });
                const autre = bloc.querySelector('.cl-autre');
                if (autre) { if (!trouve && reponse) autre.value = reponse; else autre.remove(); }
            });
        }
    },

    montrerBrouillon(texte) {
        if (!texte) {
            if (this.blocBrouillon) { this.blocBrouillon.remove(); this.blocBrouillon = null; }
            return;
        }
        const nouveau = this.messageClaude(texte);
        nouveau.classList.add('cl-brouillon');
        if (this.blocBrouillon) this.blocBrouillon.replaceWith(nouveau);
        else this.liste().appendChild(nouveau);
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

    // --- réponses aux demandes ---
    async repondre(demande, corps, pied) {
        pied.querySelectorAll('button').forEach((b) => { b.disabled = true; });
        const r = await this.poster('/claude/decision', { demande, ...corps });
        if (!r.ok) {
            pied.querySelectorAll('button').forEach((b) => { b.disabled = false; });
            this.erreur = r.erreur;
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
            if (r.ok) return { ok: true };
            const premiere = d.errors ? Object.values(d.errors)[0]?.[0] : '';
            return { ok: false, erreur: d.erreur || premiere || d.message || 'Une erreur est survenue.' };
        } catch (e) {
            return { ok: false, erreur: 'Connexion au panneau perdue.' };
        }
    },

    // --- saisie ---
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
    parcourir() { this.$refs.fichiers.click(); },
    choisir(e) { this.prendre([...e.target.files]); e.target.value = ''; },
    coller(e) {
        const fichiers = [...(e.clipboardData?.files || [])].filter((f) => f.type.startsWith('image/'));
        if (fichiers.length) { e.preventDefault(); this.prendre(fichiers); }
    },
    survol() { this.glisse = true; },
    quitter() { this.glisse = false; },
    deposer(e) { this.glisse = false; this.prendre([...(e.dataTransfer?.files || [])]); },

    async prendre(fichiers) {
        const bons = fichiers.filter((f) => /^image\/(png|jpeg|gif|webp)$/.test(f.type));
        if (bons.length < fichiers.length) this.erreur = 'Images PNG, JPEG, GIF ou WebP seulement.';
        for (const f of bons) {
            if (this.images.length >= MAX_IMAGES) { this.erreur = '5 images au plus.'; break; }
            const pret = await this.reduire(f);
            const apercu = await new Promise((ok) => { const r = new FileReader(); r.onload = () => ok(r.result); r.readAsDataURL(pret); });
            this.images.push({ fichier: pret, apercu });
        }
        this.dessinerApercus();
    },

    // Une grande image est réduite avant l'envoi (Claude la réduirait de toute façon)
    async reduire(f) {
        if (f.type === 'image/gif') return f;
        let img;
        try { img = await createImageBitmap(f); } catch (e) { return f; }
        const echelle = Math.min(1, COTE_MAX / Math.max(img.width, img.height));
        if (echelle === 1 && f.size <= POIDS_MAX) { img.close?.(); return f; }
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
        this.images.forEach((im, i) => {
            const boite = el('div', 'cl-apercu');
            const img = el('img');
            img.src = im.apercu;
            img.alt = '';
            boite.appendChild(img);
            const x = el('button', 'cl-apercu-x');
            x.type = 'button';
            x.setAttribute('aria-label', 'Retirer');
            x.appendChild(icone('retirer'));
            x.addEventListener('click', () => { this.images.splice(i, 1); this.dessinerApercus(); });
            boite.appendChild(x);
            zone.appendChild(boite);
        });
    },

    async envoyer() {
        const t = this.$refs.texte;
        const texte = t.value.trim();
        if (this.envoi || (!texte && !this.images.length)) return;
        if (!this.cle) { this.erreur = "Ajoutez d'abord la clé API Claude."; return; }
        this.envoi = true;
        this.erreur = '';
        const f = new FormData();
        f.append('texte', texte);
        this.images.forEach((im) => f.append('images[]', im.fichier, im.fichier.name || 'image'));
        const r = await this.poster('/claude/message', null, f);
        this.envoi = false;
        if (!r.ok) { this.erreur = r.erreur; return; }
        t.value = '';
        this.ajuster();
        this.images = [];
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
