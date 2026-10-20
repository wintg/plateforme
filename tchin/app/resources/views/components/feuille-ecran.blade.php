{{-- Une feuille envoyée par la grande page (28 sept. 2026). Sur ordinateur large, ce qui
     s'ouvrait en feuille au-dessus de l'accueil — le détail d'une transaction, le choix de la
     devise, le QR code — s'ouvre dans l'écran de droite (components/colonne-ecran) : la grande
     page y envoie la carte déjà remplie, en HTML sans Alpine, par « tchin-feuille-html » { html }.
     Elle monte du bas, comme sur un téléphone. Dans la carte :
       [data-fermer]            ferme (comme le fond et Échap) ;
       [data-copier="texte"]    copie ici (le message : data-copier-message) ;
       [data-action][data-valeur] renvoie le choix à la grande page (« tchin-feuille-action »,
                                relayé par le pont de layouts/app).
     L'écran l'apprend par « tchin-feuille » (nom « detail »). --}}
<div x-data="{
        html: '', ouverte: false,
        ouvrir(d) { this.html = (d && d.html) || ''; this.ouverte = !!this.html },
        fermer() { this.ouverte = false },
        clic(e) {
            const t = e.target;
            const copier = t.closest('[data-copier]');
            if (copier) {
                navigator.clipboard.writeText(copier.dataset.copier)
                    .then(() => window.toast && window.toast(copier.dataset.copierMessage || 'Copié', 'ok'))
                    .catch(() => window.toast && window.toast('Copie impossible : ' + copier.dataset.copier, 'info'));
                return;
            }
            const action = t.closest('[data-action]');
            if (action) { window.dispatchEvent(new CustomEvent('tchin-feuille-action', { detail: { action: action.dataset.action, valeur: action.dataset.valeur || null } })) }
            if (t === this.$refs.fond || t.closest('[data-fermer]')) { this.fermer() }
        },
        init() { this.$watch('ouverte', (v) => window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'detail', ouverte: v } }))) },
     }"
     x-on:tchin-feuille-html.window="ouvrir($event.detail)"
     x-on:tchin-feuille-fermer.window="fermer()"
     x-on:keydown.escape.window="fermer()">
    <div x-show="ouverte" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div x-ref="fond" class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4"
             x-on:click="clic($event)" x-html="html"></div>
    </div>
</div>
