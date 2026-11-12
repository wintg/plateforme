// Panneau Wintg - Alpine.js (version CSP : aucune évaluation de code, compatible avec notre politique de sécurité).
import Alpine from '@alpinejs/csp';
import focus from '@alpinejs/focus';
import claudeVolet from './claude';
// Pages à module (docs/MODULES.md) : chaque page peut avoir ses composants dans resources/js/pages/<page>.js
import.meta.glob('./pages/*.js', { eager: true });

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

// Bulle des Réglages du serveur (barre de gauche) : la roue dentée l'ouvre, un clic ailleurs ou Échap la ferme
Alpine.data('bulle', () => ({
    ouvert: false,
    get ferme() { return !this.ouvert; },
    basculer() { this.ouvert = !this.ouvert; },
    fermer() { this.ouvert = false; },
}));

// Éditeur de la configuration httpd : numéros de ligne, Tab = tabulation, Ctrl+S = enregistrer, « modifiée »
Alpine.data('editeur', () => ({
    modifie: false,
    enCours: '',
    original: '',
    get occupe() { return this.enCours !== ''; },
    get verif() { return this.enCours === 'verif'; },
    get pasVerif() { return this.enCours !== 'verif'; },
    get enreg() { return this.enCours === 'enreg'; },
    get pasEnreg() { return this.enCours !== 'enreg'; },
    init() {
        this.original = this.$refs.texte.defaultValue;
        this.numeroter();
        this.modifie = this.$refs.texte.value !== this.original;
    },
    numeroter() {
        const n = this.$refs.texte.value.split('\n').length;
        let t = '';
        for (let i = 1; i <= n; i++) t += i + '\n';
        this.$refs.numeros.textContent = t;
        this.defiler();
    },
    saisir() {
        this.numeroter();
        this.modifie = this.$refs.texte.value !== this.original;
    },
    defiler() { this.$refs.numeros.scrollTop = this.$refs.texte.scrollTop; },
    touche(e) {
        if (e.key === 'Tab' && !e.shiftKey && !e.ctrlKey && !e.metaKey && !e.altKey) {
            e.preventDefault();
            const t = this.$refs.texte;
            t.setRangeText('\t', t.selectionStart, t.selectionEnd, 'end');
            this.saisir();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            if (!this.occupe) this.$el.closest('form').requestSubmit(this.$refs.enregistrer);
        }
    },
    envoyer(e) {
        if (this.occupe) { e.preventDefault(); return; }
        // Sans bouton précis, c'est une simple vérification (jamais un enregistrement par erreur)
        const enregistrer = !!(e.submitter && e.submitter.dataset.essai === '0');
        this.$refs.essai.value = enregistrer ? '0' : '1';
        this.enCours = enregistrer ? 'enreg' : 'verif';
    },
}));

// Fenêtre « Jetons disponibles » (Configuration httpd) : un clic ajoute le jeton dans l'éditeur, à l'endroit du curseur
Alpine.data('jetons', () => ({
    init() {
        this.$el.addEventListener('click', (e) => { if (e.target === this.$el) this.$el.close(); });
    },
    fermer() { this.$el.closest('dialog').close(); },
    inserer(e) {
        const jeton = e.currentTarget.dataset.jeton;
        const t = document.getElementById('editeur-texte');
        this.$el.closest('dialog').close();
        if (!t || !jeton) return;
        t.focus();
        t.setRangeText(jeton, t.selectionStart, t.selectionEnd, 'end');
        t.dispatchEvent(new Event('input', { bubbles: true }));
    },
}));

// Administration DNS : filtre par type, fenêtre pour ajouter ou modifier un enregistrement
Alpine.data('dns', () => ({
    type: 'A',
    exemples: {},
    get exemple() { return this.exemples[this.type] || ''; },
    get estA() { return this.type === 'A'; },
    get estAAAA() { return this.type === 'AAAA'; },
    fenetre() { return document.getElementById('dns-fenetre'); },
    // Les champs sont dans le formulaire de la fenêtre (un autre composant) : on les cherche par leur nom
    champ(nom) { return this.fenetre().querySelector(`[name=${nom}]`); },
    init() {
        try { this.exemples = JSON.parse(this.$el.dataset.exemples || '{}'); } catch { this.exemples = {}; }
        const d = this.fenetre();
        const coche = d.querySelector('input[name=type]:checked');
        if (coche) this.type = coche.value;
        d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
        if (d.dataset.ouvrirAuto) this.$nextTick(() => d.showModal());
    },
    cocher(nom, valeur) {
        const r = this.fenetre().querySelector(`input[name=${nom}][value="${valeur}"]`);
        if (r) r.checked = true;
        return !!r;
    },
    ouvrirAjout() {
        this.champ('ancien').value = '';
        this.champ('nom').value = '@';
        this.champ('valeur').value = '';
        this.cocher('type', 'A');
        this.cocher('ttl', '14400');
        this.type = 'A';
        this.fenetre().querySelector('[data-titre-fenetre]').textContent = 'Ajouter un enregistrement';
        this.fenetre().showModal();
        this.champ('nom').select();
    },
    ouvrirModif(e) {
        const b = e.currentTarget.dataset;
        this.champ('ancien').value = b.ancien;
        this.champ('nom').value = b.nom;
        this.champ('valeur').value = b.valeur;
        this.cocher('type', b.type);
        if (!this.cocher('ttl', b.ttl)) this.cocher('ttl', '14400');
        this.type = b.type;
        this.fenetre().querySelector('[data-titre-fenetre]').textContent = 'Modifier l’enregistrement';
        this.fenetre().showModal();
        this.champ('valeur').focus();
    },
    fermerFenetre() { this.fenetre().close(); },
    choisirType(e) { if (e.target.name === 'type') this.type = e.target.value; },
    remplirIp(e) { this.champ('valeur').value = e.currentTarget.dataset.ip; this.champ('valeur').focus(); },
    filtrer(e) {
        // Appelée par un bouton : this.$el serait le bouton, on part donc du composant
        const racine = e.currentTarget.closest('[x-data="dns"]');
        const t = e.currentTarget.dataset.type;
        racine.querySelectorAll('.filtre-dns').forEach((b) => b.classList.toggle('actif', b.dataset.type === t));
        racine.querySelectorAll('.liste-zone.ligne').forEach((l) => { l.style.display = !t || l.dataset.type === t ? '' : 'none'; });
    },
}));

// Un bouton qui remplit le champ à côté (ex. « Mon adresse » dans Adresses IP)
Alpine.data('remplir', () => ({
    remplir(e) {
        const champ = e.currentTarget.closest('.champ-boite').querySelector('input');
        champ.value = e.currentTarget.dataset.valeur || '';
        champ.focus();
    },
}));

// Serveurs de noms : une seule fenêtre, remplie par le bouton « Modifier » du domaine
// Page d'un domaine (Administration DNS) : fenêtre « Serveurs de noms ». Noms en « Ns » : le composant dns est imbriqué
// dedans et a déjà fenetre(), champ(), fermerFenetre().
Alpine.data('serveursNoms', () => ({
    nsFenetre() { return document.getElementById('ns-fenetre'); },
    init() {
        const d = this.nsFenetre();
        if (!d) return;
        d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
        if (d.dataset.ouvrirAuto) this.$nextTick(() => d.showModal());
    },
    ouvrirNs() {
        const d = this.nsFenetre();
        d.showModal();
        d.querySelector('[name=ns1]').focus();
    },
    // « Ceux de Hostinger » / « Les nôtres » : remplit les quatre champs
    nsRemplir(e) {
        const liste = JSON.parse(e.currentTarget.dataset.serveurs || '[]');
        ['ns1', 'ns2', 'ns3', 'ns4'].forEach((n, i) => { this.nsFenetre().querySelector(`[name=${n}]`).value = liste[i] || ''; });
    },
    fermerNs() { this.nsFenetre().close(); },
}));

// Configuration PHP : pendant une action longue (installation…), la page demande toutes les 3 s si c'est fini
Alpine.data('tachePhp', () => ({
    init() { this.minuterie = setInterval(() => this.verifier(), 3000); },
    destroy() { clearInterval(this.minuterie); },
    async verifier() {
        try {
            const r = await fetch(this.$el.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (r.status === 401 || r.redirected) { window.location.href = '/'; return; }
            if (r.ok && !(await r.json()).en_cours) window.location.reload();
        } catch (e) { /* réseau coupé (PHP redémarre) : on réessaie */ }
    },
}));

// Pages à module : pendant une action longue, la page demande toutes les 3 s si c'est fini, puis se recharge
Alpine.data('suivreTache', () => ({
    init() { this.minuterie = setInterval(() => this.verifier(), 3000); },
    destroy() { clearInterval(this.minuterie); },
    async verifier() {
        try {
            const r = await fetch(this.$el.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (r.status === 401 || r.redirected) { window.location.href = '/'; return; }
            if (r.ok && !(await r.json()).en_cours) window.location.reload();
        } catch (e) { /* réseau coupé : on réessaie */ }
    },
}));

// Une liste qu'on filtre en tapant (éléments [data-nom] du composant)
Alpine.data('filtreListe', () => ({
    filtrer(e) {
        // Appelée depuis le champ : this.$el serait le champ, on part donc du composant
        const t = e.target.value.trim().toLowerCase();
        e.target.closest('[x-data="filtreListe"]').querySelectorAll('[data-nom]').forEach((x) => { x.style.display = !t || x.dataset.nom.includes(t) ? '' : 'none'; });
    },
}));

// Formulaire en cours d'envoi : bouton grisé, texte d'attente
Alpine.data('envoi', () => ({
    envoi: false,
    get pasEnvoi() { return !this.envoi; },
    envoyer() { this.envoi = true; },
}));

// Choix du fuseau horaire (Réglages du serveur) : liste faite main avec recherche, sans accents (« lomé » trouve Lome)
const sansAccent = (t) => t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
Alpine.data('listeFuseaux', () => ({
    ouvert: false,
    rempli: false,
    basculer() { if (this.ouvert) this.fermer(); else this.ouvrir(); },
    ouvrir() {
        if (!this.rempli) this.remplir();
        // Chaque ouverture repart de la liste entière
        this.$refs.recherche.value = '';
        this.filtrer();
        this.ouvert = true;
        this.$nextTick(() => {
            this.$refs.recherche.focus();
            // Le fuseau choisi au milieu de la liste (sans faire défiler la page)
            const liste = this.$refs.liste;
            const actif = liste.querySelector('.actif');
            if (actif) liste.scrollTop = actif.offsetTop - liste.offsetTop - (liste.clientHeight - actif.offsetHeight) / 2;
        });
    },
    fermer() { this.ouvert = false; },
    // [identifiant, décalage] -> un bouton par fuseau ; UTC, Lomé et Paris d'abord, puis un trait
    remplir() {
        let liste = [];
        try { liste = JSON.parse(this.$refs.liste.dataset.fuseaux || '[]'); } catch (e) { /* liste vide */ }
        const actuel = this.$refs.valeur.value;
        const morceaux = document.createDocumentFragment();
        liste.forEach(([id, decalage], i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'option-fuseau' + (id === actuel ? ' actif' : '');
            b.dataset.valeur = id;
            b.dataset.nom = id.replace(/_/g, ' ');
            b.dataset.decalage = decalage;
            b.dataset.cherche = sansAccent(id.replace(/[_/]/g, ' '));
            const nom = document.createElement('span');
            nom.className = 'truncate';
            nom.textContent = b.dataset.nom;
            const dec = document.createElement('span');
            dec.className = 'shrink-0 font-mono text-[0.7rem] text-gris-2';
            dec.textContent = decalage;
            b.append(nom, dec);
            morceaux.append(b);
            if (i === 2) {
                const trait = document.createElement('span');
                trait.className = 'trait-fuseaux';
                morceaux.append(trait);
            }
        });
        this.$refs.liste.append(morceaux);
        this.rempli = true;
    },
    options() { return [...this.$refs.liste.querySelectorAll('[data-valeur]')]; },
    filtrer() {
        const q = sansAccent(this.$refs.recherche.value);
        let n = 0;
        this.options().forEach((b) => {
            const ok = !q || b.dataset.cherche.includes(q);
            b.style.display = ok ? '' : 'none';
            if (ok) n++;
        });
        this.$refs.liste.querySelectorAll('.trait-fuseaux').forEach((s) => { s.style.display = q ? 'none' : ''; });
        this.$refs.vide.style.display = n ? 'none' : 'block';
    },
    premier() {
        const b = this.options().find((o) => o.style.display !== 'none');
        if (b) this.prendre(b);
    },
    choisir(e) {
        const b = e.target.closest('[data-valeur]');
        if (b) this.prendre(b);
    },
    prendre(b) {
        this.$refs.valeur.value = b.dataset.valeur;
        this.$refs.nom.textContent = b.dataset.nom;
        this.$refs.decalage.textContent = b.dataset.decalage;
        this.options().forEach((o) => o.classList.remove('actif'));
        b.classList.add('actif');
        this.fermer();
    },
}));

window.Alpine = Alpine;
Alpine.start();
