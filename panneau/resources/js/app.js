// Panneau Wintg - Alpine.js (version CSP : aucune évaluation de code, compatible avec notre politique de sécurité).
import Alpine from '@alpinejs/csp';
import focus from '@alpinejs/focus';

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

window.Alpine = Alpine;
Alpine.start();
