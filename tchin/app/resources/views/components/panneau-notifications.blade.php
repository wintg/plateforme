{{-- Le panneau des notifications (28 sept. 2026) : sur ORDINATEUR (de 1024 à 1279 px ;
     au-delà, la colonne de droite est toujours là), la cloche de
     l'en-tête ouvre ce panneau à droite, par-dessus la page où l'on se trouve
     (événement « tchin-notifs ») ; sur téléphone, la cloche mène toujours à la
     page Notifications. Même liste que la page (pages/_avis-liste), chargée à
     l'ouverture (NotificationController@index, ?panneau=1) ; mêmes boutons ronds
     à droite de chaque notification. Se ferme au clic à côté, avec Échap, ou par sa flèche.

     Ce composant porte aussi, pour la page ET pour le panneau, les fonctions des
     cartes (appelAvis, carteAvis) : le layout le charge sur chaque page. --}}
@php
    $pnCfg = ['url' => route('notifications', ['panneau' => 1])];
@endphp
<script>
    /* Les appels de la page (supprimer, couper, rallumer), en JSON. */
    window.appelAvis = function (methode, url, corps) {
        return fetch(url, {
            method: methode, credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            },
            body: JSON.stringify(corps || {}),
        }).then(function (r) {
            return r.json().catch(function () { return {} }).then(function (j) {
                if (!r.ok || j.ok === false) { throw new Error(j.message || 'Une erreur est survenue. Réessayez.') }
                return j;
            });
        });
    };

    /* Une carte de notification (pages/_avis-liste) : ses deux boutons ronds, à
       droite. Supprimer l'efface puis referme sa place ; couper un type prévient
       toutes les cartes du même type (et la colonne de l'ordinateur). */
    window.carteAvis = function (cfg) {
        return {
            cfg: cfg, coupe: cfg.coupe, occupe: false,
            // depart : la carte s'efface ; partie : elle a disparu.
            depart: false, partie: false,

            styleCarte: function () {
                return this.depart ? { opacity: '0', transform: 'scale(0.96)', transition: 'opacity .2s ease-in, transform .2s ease-in' } : {};
            },

            basculer: function () {
                if (!this.cfg.type) {
                    window.toast('Cette notification concerne la sécurité de votre compte : elle ne peut pas être coupée.', 'info');
                    return;
                }
                var rallumer = this.coupe;
                this.occupe = true;
                window.appelAvis('POST', rallumer ? this.cfg.rallumer : this.cfg.couper, { type: this.cfg.type })
                    .then((j) => {
                        // Toutes les cartes du même type prennent (ou perdent) l'étiquette.
                        window.dispatchEvent(new CustomEvent('type-avis', { detail: { type: this.cfg.type, coupe: !rallumer } }));
                        window.toast(rallumer ? 'Vous recevez de nouveau « ' + j.nom + ' ».' : 'Vous ne recevrez plus « ' + j.nom + ' ».', 'ok');
                    })
                    .catch((e) => window.toast(e.message, 'erreur'))
                    .finally(() => { this.occupe = false });
            },
            supprimer: function () {
                if (this.occupe) { return }
                this.occupe = true;
                var boite = this.$el;
                window.appelAvis('DELETE', this.cfg.supprimer).then(() => {
                    // Elle s'efface, puis sa place se referme.
                    this.depart = true;
                    setTimeout(() => {
                        boite.style.height = boite.offsetHeight + 'px';
                        boite.style.overflow = 'hidden';
                        requestAnimationFrame(() => {
                            boite.style.transition = 'height .25s ease';
                            boite.style.height = '0px';
                        });
                        setTimeout(() => { this.partie = true; this.$dispatch('avis-retire') }, 260);
                    }, 330);
                }).catch((e) => { this.occupe = false; window.toast(e.message, 'erreur') });
            },
        };
    };

    /* Le panneau de droite (ordinateur) : la cloche l'ouvre sur n'importe quelle
       page ; son contenu (la même liste que la page) est chargé à l'ouverture,
       ce qui marque les notifications comme vues (la bulle de la cloche s'éteint). */
    window.panneauAvis = function (cfg) {
        return {
            open: false, etat: 'charge', contenu: '', url: cfg.url,
            ouvrir: function () {
                // Écran large : la colonne de droite est déjà là (components/colonne-notifications).
                if (window.matchMedia('(min-width: 1280px)').matches) { return }
                this.open = true;
                this.charger(cfg.url);
            },
            fermer: function () { this.open = false },
            charger: function (url) {
                this.etat = 'charge'; this.url = url;
                fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { if (!r.ok) { throw new Error('http') } return r.text() })
                    .then((html) => {
                        // x-html allume les cartes (Alpine) dans ce qui arrive.
                        this.contenu = html;
                        this.etat = 'pret';
                        this.$nextTick(() => { if (this.$refs.defile) { this.$refs.defile.scrollTop = 0 } });
                        window.dispatchEvent(new Event('tchin-notifs-lues'));
                    })
                    .catch(() => { this.etat = 'erreur' });
            },
            /* « Plus anciennes » / « Plus récentes » : dans le panneau, sans quitter la page. */
            lien: function (e) {
                var a = e.target.closest('a[data-panneau-lien]');
                if (!a) { return }
                e.preventDefault();
                this.charger(a.href + (a.href.indexOf('?') >= 0 ? '&' : '?') + 'panneau=1');
            },
        };
    };
</script>
<div x-data="panneauAvis(@js($pnCfg))" x-on:tchin-notifs.window="ouvrir()" x-on:keydown.escape.window="open && fermer()">
    {{-- Le reste de la page, voilé : un clic referme. --}}
    <div x-show="open" x-cloak x-transition.opacity.duration.200ms x-on:click="fermer()"
         class="fixed inset-0 z-[115] hidden bg-ink/30 lg:block"></div>

    <aside x-show="open" x-cloak x-on:click="lien($event)" aria-label="Notifications"
           x-transition:enter="transition-transform duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition-transform duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
           class="fixed inset-y-0 right-0 z-[116] hidden w-[27rem] flex-col border-l border-ink/10 bg-brand-50 shadow-warm lg:flex">
        <div class="flex shrink-0 items-center justify-between gap-3 px-6 pb-2 pt-6">
            <h2 class="text-xl">Notifications</h2>
            {{-- Pas de croix : une flèche qui renvoie le panneau d'où il vient. --}}
            <button type="button" x-on:click="fermer()" aria-label="Fermer les notifications" title="Fermer"
                    class="grid h-10 w-10 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>

        <div x-ref="defile" class="min-h-0 flex-1 overflow-y-auto overflow-x-hidden px-6 pb-6">
            <div x-show="etat === 'charge'" class="grid place-items-center py-20">
                <span class="h-6 w-6 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
            </div>
            <div x-show="etat === 'erreur'" x-cloak class="py-16 text-center text-sm text-ink/60">
                Impossible de charger vos notifications.
                <button type="button" x-on:click="charger(url)" class="mt-3 block w-full rounded-full bg-ink py-3 text-brand-50 transition-colors hover:bg-brand-500">Réessayer</button>
            </div>
            <div x-show="etat === 'pret'" x-cloak x-html="contenu"></div>
        </div>
    </aside>
</div>
