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

// La carte d'état des sites Wintg : rafraîchie chaque minute (mêmes données que la page)
Alpine.data('etatServices', () => ({
    minuterie: null,
    init() {
        this.minuterie = setInterval(() => this.rafraichir(), 60000);
    },
    destroy() { clearInterval(this.minuterie); },
    async rafraichir() {
        try {
            const r = await fetch(this.$el.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) return;
            const d = await r.json();
            const points = { ok: 'bg-vert', lent: 'bg-amber-300', panne: 'bg-rouge' };
            d.services.forEach((s) => {
                const ligne = this.$el.querySelector('[data-service="' + s.cle + '"]');
                if (!ligne) return;
                ligne.querySelectorAll('[data-cases] > span').forEach((c, i) => { c.className = 'etat ' + (s.cases[i] || 'vide'); });
                const p = ligne.querySelector('[data-point]');
                p.className = 'size-[0.4rem] shrink-0 rounded-full ' + (points[s.etat] || 'bg-gris-2');
                const ms = ligne.querySelector('[data-ms]');
                ms.textContent = s.etat === 'panne' ? 'panne' : (s.ms !== null ? s.ms + ' ms' : '-');
                ms.className = 'text-right font-mono text-[0.7rem] ' + (s.etat === 'panne' ? 'text-rouge' : 'text-gris');
            });
            const g = this.$el.querySelector('[data-global]');
            const n = d.en_panne;
            g.className = 'inline-flex shrink-0 items-center gap-2 rounded-full border px-3 py-1 text-[0.74rem] ' + (n ? 'border-rouge/30 bg-rouge/[0.07] text-red-200' : 'border-bord text-gris');
            this.$el.querySelector('[data-global-point]').className = 'size-[0.45rem] rounded-full ' + (n ? 'bg-rouge' : 'bg-vert');
            this.$el.querySelector('[data-global-texte]').textContent = n ? (n === 1 ? '1 site en panne' : n + ' sites en panne') : 'Tout fonctionne';
        } catch (e) { /* réseau coupé : on garde l'affichage */ }
    },
}));

window.Alpine = Alpine;
Alpine.start();
