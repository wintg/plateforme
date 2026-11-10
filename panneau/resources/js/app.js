// Panneau Wintg - Alpine.js (version CSP : aucune évaluation de code, compatible avec notre politique de sécurité).
import Alpine from '@alpinejs/csp';
import focus from '@alpinejs/focus';
import claudeVolet from './claude';

// Un iPad récent se présente comme un Mac : on le repère au tactile, et on affiche « ordinateur seulement ».
if (navigator.maxTouchPoints > 1 && /Macintosh/.test(navigator.userAgent)) {
    document.documentElement.classList.add('tablette');
}

Alpine.plugin(focus);

// Formulaire de connexion : afficher le mot de passe, majuscules activées, envoi en cours
Alpine.data('connexion', () => ({
    voir: false,
    majuscules: false,
    envoi: false,
    get typeMdp() { return this.voir ? 'text' : 'password'; },
    get libelleOeil() { return this.voir ? 'Cacher le mot de passe' : 'Afficher le mot de passe'; },
    get pasEnvoi() { return !this.envoi; },
    get pasVoir() { return !this.voir; },
    basculer() { this.voir = !this.voir; this.$refs.mdp.focus(); },
    touche(e) { if (e && e.getModifierState) this.majuscules = e.getModifierState('CapsLock'); },
    envoyer() { this.envoi = true; },
}));

// La grille de cases (page de connexion) : des cases qui s'allument doucement, comme une carte d'activité.
// Quand il y a un message, elle dessine un symbole au milieu : croix (erreur), cadenas (blocage), coche (déconnexion).
const MOTIFS = {
    erreur: ['##.....##', '###...###', '.###.###.', '..#####..', '...###...', '..#####..', '.###.###.', '###...###', '##.....##'],
    bloque: ['...###...', '..#...#..', '.#.....#.', '.#.....#.', '#########', '#########', '####.####', '####.####', '####.####', '#########', '#########'],
    ok: ['........#', '.......##', '......##.', '#....##..', '##..##...', '.####....', '..##.....'],
};

Alpine.data('grille', () => ({
    colonnes: 17,
    cases: [],
    motif: '',
    dessin: new Set(),
    minuterie: null,
    init() {
        this.motif = this.$el.dataset.motif || '';
        this.remplir();
        let attente;
        window.addEventListener('resize', () => { clearTimeout(attente); attente = setTimeout(() => this.remplir(), 150); });
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.minuterie = setInterval(() => {
                for (let k = 0; k < 6 && this.cases.length; k++) {
                    const i = Math.floor(Math.random() * this.cases.length);
                    if (!this.dessin.has(i)) this.cases[i].className = 'case ' + this.tirer();
                }
            }, 900);
        }
    },
    destroy() { clearInterval(this.minuterie); },
    tirer() {
        // Avec un symbole au milieu, le reste de la grille reste sombre pour qu'il ressorte.
        const niveaux = this.motif ? ['', 'n1'] : ['', 'n1', 'n2', 'n3', 'n4', 'raye'];
        const poids = this.motif ? [0.7, 0.3] : [0.42, 0.2, 0.16, 0.1, 0.08, 0.04];
        let r = Math.random(), cumul = 0;
        for (let i = 0; i < poids.length; i++) { cumul += poids[i]; if (r < cumul) return niveaux[i]; }
        return '';
    },
    remplir() {
        const g = this.$el;
        const ecart = parseFloat(getComputedStyle(g).rowGap) || 0;
        const cote = (g.clientWidth - ecart * (this.colonnes - 1)) / this.colonnes;
        const lignes = cote > 0 ? Math.max(12, Math.floor((g.clientHeight + ecart) / (cote + ecart))) : 12;
        while (this.cases.length < this.colonnes * lignes) {
            const c = document.createElement('div');
            c.className = 'case ' + this.tirer();
            g.appendChild(c);
            this.cases.push(c);
        }
        while (this.cases.length > this.colonnes * lignes) g.removeChild(this.cases.pop());
        this.dessiner(lignes);
    },
    dessiner(lignes) {
        const m = MOTIFS[this.motif];
        if (!m) return;
        const h = m.length, l = m[0].length;
        // Au milieu de la partie visible (le bas de la carte est sous le logo)
        const haut = Math.max(1, Math.floor((lignes * 0.6 - h) / 2));
        const gauche = Math.floor((this.colonnes - l) / 2);
        const classe = this.motif === 'ok' ? 'case motif' : 'case motif rouge';
        const tour = (this.tour = (this.tour || 0) + 1);
        this.dessin.forEach((i) => { if (this.cases[i]) this.cases[i].className = 'case'; });
        this.dessin = new Set();
        const aAllumer = [];
        m.forEach((ligne, y) => [...ligne].forEach((p, x) => {
            const i = (haut + y) * this.colonnes + gauche + x;
            if (!this.cases[i]) return;
            this.dessin.add(i);
            this.cases[i].className = 'case';
            if (p === '#') aAllumer.push([i, Math.hypot(x - l / 2, y - h / 2)]);
        }));
        // Les cases du symbole s'allument du centre vers les bords
        aAllumer.sort((a, b) => a[1] - b[1]).forEach(([i], n) => {
            setTimeout(() => { if (tour === this.tour && this.cases[i]) this.cases[i].className = classe; }, 120 + n * 18);
        });
    },
}));

// La coque du panneau : tiroir Claude (reste ouvert d'une page à l'autre) et Ctrl+K pour la recherche.
Alpine.data('coque', () => ({
    claude: false,
    attenteClaude: 0,
    init() {
        try { this.claude = localStorage.getItem('wintg_claude') === '1'; } catch (e) { /* stockage bloqué */ }
        // Claude attend l'accord d'un administrateur : un point sur le bouton quand le volet est fermé
        window.addEventListener('claude-attente', (e) => { this.attenteClaude = e.detail || 0; });
        // Une action de la page demande à Claude de travailler : on ouvre le volet pour suivre
        window.addEventListener('claude-ouvrir', () => { this.claude = true; this.retenir(); });
        window.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); this.$refs.recherche.focus(); }
        });
    },
    get pointClaude() { return this.attenteClaude > 0 && !this.claude; },
    get classeBoutonClaude() {
        return this.claude ? 'border-white bg-white text-black' : 'border-bord text-texte hover:bg-carte';
    },
    basculerClaude() { this.claude = !this.claude; this.retenir(); },
    fermerClaude() { this.claude = false; this.retenir(); },
    retenir() { try { localStorage.setItem('wintg_claude', this.claude ? '1' : '0'); } catch (e) { /* rien */ } },
}));

// La vue d'ensemble se met à jour seule : le contenu est redemandé toutes les 10 s et remplacé, sans recharger la page
Alpine.data('tableauDirect', () => ({
    minuterie: null,
    enCours: false,
    init() {
        this.planifier();
        document.addEventListener('visibilitychange', () => { if (!document.hidden) this.rafraichir(); });
    },
    destroy() { clearTimeout(this.minuterie); },
    planifier() {
        clearTimeout(this.minuterie);
        this.minuterie = setTimeout(() => this.rafraichir(), 10000);
    },
    async rafraichir() {
        if (document.hidden || this.enCours) { this.planifier(); return; }
        this.enCours = true;
        try {
            const r = await fetch(this.$el.dataset.url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
            if (r.status === 401 || r.redirected) { window.location.href = '/'; return; }
            if (r.ok) this.$el.innerHTML = await r.text();
        } catch (e) { /* réseau coupé : on réessaie au prochain tour */ } finally {
            this.enCours = false;
            this.planifier();
        }
    },
}));

// « Demander à Claude » : lance une tâche de Claude (ex. mises à jour de sécurité) et ouvre le volet pour la suivre
Alpine.data('demandeClaude', () => ({
    envoi: false,
    fait: false,
    erreur: '',
    get libelle() { return this.erreur || (this.fait ? 'Claude s’en occupe' : 'Demander à Claude'); },
    async demander() {
        this.envoi = true;
        this.erreur = '';
        try {
            const r = await fetch(`/claude/taches/${this.$el.dataset.tache}/lancer`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            });
            const d = await r.json().catch(() => ({}));
            if (r.ok) { this.fait = true; window.dispatchEvent(new CustomEvent('claude-ouvrir')); return; }
            this.erreur = d.erreur || 'Impossible pour le moment';
        } catch (e) {
            this.erreur = 'Connexion perdue';
        }
        this.envoi = false;
    },
}));

// Des onglets (Mon compte) : l'onglet ouvert suit l'adresse (#profil, #sessions…) ; après une action, le serveur l'impose
Alpine.data('onglets', () => ({
    actif: '',
    init() {
        const noms = [...this.$el.querySelectorAll('[data-panneau]')].map((p) => p.dataset.panneau);
        const voulu = (window.location.hash || '').slice(1);
        this.actif = !this.$el.dataset.force && noms.includes(voulu) ? voulu : (this.$el.dataset.initial || noms[0]);
        this.montrer();
    },
    choisir(e) {
        this.actif = e.currentTarget.dataset.onglet;
        history.replaceState(null, '', `#${this.actif}`);
        this.montrer();
    },
    montrer() {
        this.$el.querySelectorAll('[data-onglet]').forEach((b) => {
            b.classList.toggle('actif', b.dataset.onglet === this.actif);
            b.setAttribute('aria-selected', b.dataset.onglet === this.actif ? 'true' : 'false');
        });
        this.$el.querySelectorAll('[data-panneau]').forEach((p) => { p.hidden = p.dataset.panneau !== this.actif; });
    },
}));

// Le volet Claude (resources/js/claude.js)
Alpine.data('claudeVolet', claudeVolet);

// Un message qui part tout seul
Alpine.data('toast', () => ({
    visible: true,
    init() { setTimeout(() => { this.visible = false; }, 4200); },
}));

// Une fenêtre : clic sur le fond pour fermer, ouverture automatique s'il y a des erreurs à corriger
Alpine.data('fenetre', () => ({
    init() {
        this.$el.addEventListener('click', (e) => { if (e.target === this.$el) this.$el.close(); });
        if (this.$el.dataset.ouvrirAuto) this.$nextTick(() => this.$el.showModal());
    },
    fermer(e) { e.currentTarget.closest('dialog').close(); },
}));

// Les boutons d'une page : ouvrir une fenêtre, demander une confirmation
Alpine.data('actions', () => ({
    ouvrir(e) {
        const d = document.getElementById(e.currentTarget.dataset.cible);
        if (!d) return;
        d.showModal();
        const champ = d.querySelector('input:not([type=hidden])');
        if (champ) champ.focus();
    },
    confirmer(e) {
        const b = e.currentTarget.dataset;
        const d = document.getElementById('confirmation');
        const f = d.querySelector('form');
        f.action = b.action;
        f.querySelector('input[name=_method]').value = b.methode || 'POST';
        d.querySelector('[data-c-titre]').textContent = b.titre;
        d.querySelector('[data-c-texte]').textContent = b.texte;
        const ok = d.querySelector('[data-c-bouton]');
        ok.textContent = b.bouton;
        ok.className = 'bouton ' + (b.danger ? 'bouton-danger' : 'bouton-blanc');
        d.showModal();
    },
}));

// Une jauge : sa largeur vient d'un attribut (pas de style écrit dans la page)
Alpine.data('jauge', () => ({
    init() {
        const p = Math.max(0, Math.min(100, parseFloat(this.$el.dataset.pourcent) || 0));
        requestAnimationFrame(() => { this.$el.style.width = p + '%'; });
    },
}));

// Formulaire en cours d'envoi : bouton grisé, texte d'attente
Alpine.data('envoi', () => ({
    envoi: false,
    envoyer() { this.envoi = true; },
}));

window.Alpine = Alpine;
Alpine.start();
