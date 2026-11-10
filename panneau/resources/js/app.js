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

// La grille de cases qui s'allument doucement (comme une carte d'activité), sur toute la hauteur de la carte
Alpine.data('grille', () => ({
    colonnes: 16,
    cases: [],
    minuterie: null,
    init() {
        this.remplir();
        let attente;
        window.addEventListener('resize', () => { clearTimeout(attente); attente = setTimeout(() => this.remplir(), 150); });
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.minuterie = setInterval(() => {
                for (let k = 0; k < 6 && this.cases.length; k++) {
                    this.cases[Math.floor(Math.random() * this.cases.length)].className = 'case ' + this.tirer();
                }
            }, 900);
        }
    },
    destroy() { clearInterval(this.minuterie); },
    tirer() {
        const niveaux = ['', 'n1', 'n2', 'n3', 'n4', 'raye'];
        const poids = [0.42, 0.2, 0.16, 0.1, 0.08, 0.04];
        let r = Math.random(), cumul = 0;
        for (let i = 0; i < poids.length; i++) { cumul += poids[i]; if (r < cumul) return niveaux[i]; }
        return '';
    },
    remplir() {
        const g = this.$el;
        const ecart = parseFloat(getComputedStyle(g).rowGap) || 0;
        const cote = (g.clientWidth - ecart * (this.colonnes - 1)) / this.colonnes;
        const lignes = cote > 0 ? Math.max(4, Math.floor((g.clientHeight + ecart) / (cote + ecart))) : 4;
        while (this.cases.length < this.colonnes * lignes) {
            const c = document.createElement('div');
            c.className = 'case ' + this.tirer();
            g.appendChild(c);
            this.cases.push(c);
        }
        while (this.cases.length > this.colonnes * lignes) g.removeChild(this.cases.pop());
    },
}));

window.Alpine = Alpine;
Alpine.start();
