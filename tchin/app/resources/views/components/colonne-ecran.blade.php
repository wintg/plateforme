{{-- L'ÉCRAN DE DROITE (28 sept. 2026, idée de l'utilisateur) : sur ordinateur
     large (≥ 1280 px), la colonne de droite est un écran de téléphone, toujours là,
     placé comme la barre de gauche. Elle affiche, dans un cadre (iframe), la VRAIE
     page téléphone de ce qu'on lui demande — toutes les tailles suivent la largeur
     (rem = 4,4 % de l'écran), la page s'y montre donc comme sur un téléphone, avec
     ses fenêtres qui montent du bas :
       - Notifications (par défaut) et Paramètres : les boutons de l'en-tête ;
       - le scanner et la fenêtre du Tchin PIN et de la biométrie (la première visite
         comme les réglages) : ils s'ouvrent PAR-DESSUS la page de l'écran ;
       - et ce qu'on codera ensuite : window.tchinEcran.ouvrir('/adresse'), ou
         l'événement « tchin-ecran » { vue } / { url } ;
       - le dépôt et le retrait (2 oct. 2026, demandé : « en bottom sheet en bas de l'écran
         de droite, comme le QR code ») : window.tchinEcran.dessus('/adresse') pose une
         COUCHE transparente sur l'écran (un 2e cadre, data-dessus) ; la page n'y montre que
         sa fenêtre, qui monte du bas par-dessus ce que l'écran affiche (assombri) ;
         fermée, la couche s'en va (fermerDessus) et l'écran est comme avant.
         Préparée d'avance (2 oct. 2026, « elles prennent du temps, l'écran se recharge ») :
         la page de la couche (/tableau-de-bord?feuille=1) est chargée CACHÉE peu après
         l'accueil (tchinEcran.precharger) ; au clic, la couche se montre et la page ouvre
         sa fenêtre tout de suite (événement « tchin-dessus-ouvrir » { quoi }), comme le QR
         code. Fermée, elle se recharge cachée pour la fois suivante (état neuf).
     En dessous de 1280 px, rien ne change : la cloche ouvre le panneau, le scanner
     et la fenêtre du PIN s'ouvrent au-dessus de la page, Paramètres est une page.

     La page du cadre parle à celle-ci par des événements (layouts/app, « le pont ») :
       tchin-ecran-pret     { chemin, nonLues }  la page est prête (Alpine lancé)
       tchin-ecran-quitte                        elle s'en va (une autre arrive)
       tchin-ecran-feuille  { nom, ouverte }     le scanner ou la fenêtre du PIN s'ouvre, se ferme
     et celle-ci annonce à l'en-tête ce que montre l'écran : tchin-ecran-etat { vue, feuille }.
     Les liens de l'écran vers d'autres pages ouvrent la grande page, pas l'écran. --}}
@php
    $ceCfg = [
        'vues' => [
            'notifications' => route('notifications', [], false),
            'parametres'    => route('parametres', [], false),
        ],
        'defaut' => 'notifications',
    ];
@endphp
<script>
    /* L'écran de droite : voir le commentaire en tête du composant « colonne-ecran ».
       Rien de ce script ne doit contenir de balise de composant Blade. */
    (function () {
        // Jamais dans un cadre : l'écran ne s'ouvre pas dans l'écran.
        if (window.self !== window.top) { return }
        window.tchinEcran = {
            hote: null, avant: [],
            /* L'écran est-il là (ordinateur large) ? Dès le début de la page : les
               autres composants le demandent avant que l'écran soit lancé. */
            actif() { return window.matchMedia('(min-width: 1280px)').matches },
            /* Faire suivre à la page de l'écran un événement (tchin-scanner, tchin-securite…) :
               vrai si l'écran s'en charge, faux s'il faut faire comme d'habitude. */
            relayer(nom, detail) {
                if (!this.actif()) { return false }
                if (this.hote) { this.hote.commande(nom, detail) } else { this.avant.push(() => this.hote.commande(nom, detail)) }
                return true;
            },
            /* Montrer une vue (« notifications », « parametres ») ou une adresse du site. */
            ouvrir(cible) {
                if (!this.actif()) { return false }
                const d = /^\/(?!\/)/.test(String(cible)) ? { url: cible } : { vue: cible };
                if (this.hote) { this.hote.demande(d) } else { this.avant.push(() => this.hote.demande(d)) }
                return true;
            },
            /* Une fenêtre (dépôt, retrait) par-dessus ce que montre l'écran, sans le changer. */
            dessus(cible) {
                if (!this.actif() || !/^\/(?!\/)/.test(String(cible))) { return false }
                if (this.hote) { this.hote.ouvrirDessus(cible) } else { this.avant.push(() => this.hote.ouvrirDessus(cible)) }
                return true;
            },
            fermerDessus() { if (this.hote) { this.hote.fermerDessus() } },
            /* Préparer la couche, cachée (vite : au survol du bouton, sans attendre). */
            precharger(cible, vite) {
                if (!this.actif() || !/^\/(?!\/)/.test(String(cible))) { return false }
                if (this.hote) { this.hote.prechargerDessus(cible, vite) } else { this.avant.push(() => this.hote.prechargerDessus(cible, vite)) }
                return true;
            },
            /* La page du cadre a pu se dire prête avant que l'écran soit lancé (le cadre charge
               désormais dès la lecture de la page, 17 oct. 2026) : on le note ici, l'écran le reprend. */
            dernierPret: null,
            /* L'écran est lancé : ce qu'on lui a demandé avant passe. */
            brancher(hote) {
                this.hote = hote;
                const avant = this.avant; this.avant = [];
                avant.forEach((f) => f());
            },
        };
        window.addEventListener('tchin-ecran-pret', (e) => { window.tchinEcran.dernierPret = e.detail || {} });
        window.addEventListener('tchin-ecran-quitte', () => { window.tchinEcran.dernierPret = null });
    })();

    window.colonneEcran = function (cfg) {
        return {
            // Ce que montre l'écran : la vue (notifications, parametres, autre), le chemin
            // de la page, la fenêtre ouverte par-dessus (scanner, securite).
            vue: null, chemin: null, feuille: null,
            // pret : la page du cadre écoute ; file : ce qu'on lui dira dès qu'elle écoute.
            pret: false, file: [], attente: false, tAttente: null,
            // La couche par-dessus l'écran (dépôt, retrait) est-elle là ?
            dessusOuvert: false,
            // La couche préparée d'avance : sa page (dessusBase), prête à ouvrir sa fenêtre
            // (dessusPret), ce qu'on lui demandera dès qu'elle le sera (dessusVoulu).
            dessusBase: null, dessusPret: false, dessusVoulu: null, dessusAttente: false, tDessus: null, tPrep: null,

            large() { return window.matchMedia('(min-width: 1280px)').matches },
            init() {
                if (window.self !== window.top) { return }
                const mq = window.matchMedia('(min-width: 1280px)');
                const suivre = () => { if (mq.matches && !this.chemin) { this.aller(this.memoire() || cfg.vues[cfg.defaut]) } this.annoncer() };
                if (mq.addEventListener) { mq.addEventListener('change', suivre) } else { mq.addListener(suivre) }
                suivre();
                window.tchinEcran.brancher(this);
                // Le cadre, lancé dès la lecture de la page, était peut-être déjà prêt.
                if (window.tchinEcran.dernierPret && !this.pret) { this.prete(window.tchinEcran.dernierPret) }
                // Le clavier de l'ordinateur tape dans la fenêtre ouverte sur l'écran (le PIN),
                // même quand le curseur est resté sur la grande page.
                window.addEventListener('keydown', (e) => this.clavier(e));
            },
            cadre() { return this.$refs.cadre },
            fenetre() { try { return this.cadre().contentWindow } catch (_) { return null } },
            fenetreDessus() { try { return this.$refs.dessus.contentWindow } catch (_) { return null } },

            /* ----- La couche par-dessus (dépôt, retrait) ----- */
            /* Sa fenêtre : « depot » pour …?depot=1, « retrait » pour …?retrait=1 ; depuis le 2 oct. 2026
               aussi « deplacer », « transfert », « multi » pour …?ouvrir=… (le menu « Toutes les actions »). */
            quoiDe(url) {
                const q = new URLSearchParams(String(url).split('?')[1] || '');
                if (['deplacer', 'transfert', 'multi', 'tpe'].includes(q.get('ouvrir'))) { return q.get('ouvrir') }
                return q.get('depot') === '1' ? 'depot' : (q.get('retrait') === '1' ? 'retrait' : null);
            },
            baseDe(url) { return String(url).split('?')[0] + '?feuille=1' },
            /* Charger la page de la couche, cachée (elle dira « prête » : dessusPrete). */
            chargerDessus(base) {
                const c = this.$refs.dessus;
                if (!c) { return }
                clearTimeout(this.tPrep);
                this.dessusBase = base; this.dessusPret = false;
                const f = this.fenetreDessus();
                try { if (f && c.getAttribute('src') && c.getAttribute('src') !== 'about:blank') { f.location.replace(base); return } } catch (_) {}
                c.setAttribute('src', base);
            },
            /* Préparer la couche d'avance : un peu après l'accueil (l'écran charge d'abord ses
               notifications), tout de suite au survol du bouton Dépôt ou Retrait. */
            prechargerDessus(url, vite) {
                if (!this.large() || !this.quoiDe(url)) { return }
                const base = this.baseDe(url);
                if (this.dessusBase === base) { return }
                clearTimeout(this.tPrep);
                this.tPrep = setTimeout(() => { if (this.dessusBase !== base && this.large()) { this.chargerDessus(base) } }, vite ? 0 : 1500);
            },
            ouvrirDessus(url) {
                if (!this.large()) { return }
                const c = this.$refs.dessus;
                if (!c) { return }
                // Une fenêtre déjà ouverte sur l'écran (QR code, scanner, PIN…) : elle se ferme d'abord.
                if (!this.dessusOuvert && this.feuille) { this.commande('tchin-feuille-fermer') }
                const quoi = this.quoiDe(url);
                if (!quoi) {
                    // Une autre adresse : chargée telle quelle (l'ancienne façon).
                    this.dessusBase = null; this.dessusPret = false; this.dessusVoulu = null;
                    this.dessusOuvert = true;
                    const f = this.fenetreDessus();
                    try { if (f && c.getAttribute('src') && c.getAttribute('src') !== 'about:blank') { f.location.replace(url); return } } catch (_) {}
                    c.setAttribute('src', url);
                    return;
                }
                const base = this.baseDe(url);
                if (this.dessusBase !== base) { this.chargerDessus(base) }
                this.dessusVoulu = quoi;
                this.dessusOuvert = true;
                if (this.dessusPret) { this.envoyerDessus() } else { this.attenteDessus(true) }
            },
            /* La page de la couche est prête : la fenêtre demandée s'ouvre. */
            dessusPrete() {
                if (!this.dessusBase) { return }
                this.dessusPret = true;
                this.envoyerDessus();
            },
            envoyerDessus() {
                const quoi = this.dessusVoulu;
                const f = this.fenetreDessus();
                if (!quoi || !this.dessusOuvert || !f) { return }
                this.dessusVoulu = null;
                this.attenteDessus(false);
                try { f.dispatchEvent(new f.CustomEvent('tchin-dessus-ouvrir', { detail: { quoi: quoi } })) } catch (_) {}
            },
            /* La roue, seulement si la couche n'était pas encore prête et tarde. */
            attenteDessus(oui) {
                clearTimeout(this.tDessus);
                if (!oui) { this.dessusAttente = false; return }
                this.tDessus = setTimeout(() => { if (this.dessusOuvert && !this.dessusPret) { this.dessusAttente = true } }, 300);
            },
            fermerDessus() {
                if (!this.dessusOuvert) { return }
                this.dessusOuvert = false; this.dessusVoulu = null;
                this.attenteDessus(false);
                if (['depot', 'retrait', 'deplacer', 'transfert', 'multi', 'tpe'].includes(this.feuille)) { this.feuille = null; this.annoncer() }
                // La page repart de zéro, cachée, pour la fois suivante (et ses suivis s'arrêtent).
                if (this.dessusBase) { this.chargerDessus(this.dessusBase); return }
                const c = this.$refs.dessus;
                try { this.fenetreDessus().location.replace('about:blank') } catch (_) { if (c) { c.setAttribute('src', 'about:blank') } }
            },
            /* La couche a chargé une page : déconnecté (renvoyé à l'accueil), c'est la grande page qui
               doit le montrer ; cachée, on la reprendra au prochain clic. */
            chargeDessus() {
                let chemin = null;
                try { chemin = this.fenetreDessus().location.pathname } catch (_) {}
                if (!chemin || chemin === 'blank' || !this.dessusBase || chemin === this.dessusBase.split('?')[0]) { return }
                if (this.dessusOuvert) { window.location.reload(); return }
                this.dessusBase = null; this.dessusPret = false;
            },

            /* ----- Ce que montre l'écran ----- */
            vueDe(chemin) {
                for (const nom in cfg.vues) { if (cfg.vues[nom] === chemin) { return nom } }
                return 'autre';
            },
            /* Charger une page dans l'écran. Sans nouvelle entrée dans l'historique : le
               bouton Précédent du navigateur reste celui de la grande page. */
            aller(url) {
                this.pret = false; this.feuille = null;
                this.chemin = url.split('?')[0];
                this.vue = this.vueDe(this.chemin);
                this.chargement(true);
                // Le cadre a déjà commencé à charger cette adresse dès la lecture de la page : on le laisse finir.
                if (this.cadre().dataset.depart === url) { delete this.cadre().dataset.depart; this.annoncer(); return }
                const f = this.fenetre();
                if (f && this.cadre().getAttribute('src')) { try { f.location.replace(url); this.annoncer(); return } catch (_) {} }
                this.cadre().setAttribute('src', url);
                this.annoncer();
            },
            /* Un bouton de l'en-tête (ou « tchin-ecran ») : la vue demandée. La même, encore :
               elle se recharge (les nouvelles notifications arrivent, la liste remonte). */
            demande(d) {
                if (!this.large() || !d) { return }
                // Une autre vue demandée : la couche (dépôt, retrait) s'en va d'abord.
                if (this.dessusOuvert) { this.fermerDessus() }
                // Une adresse du site seulement (« //ailleurs » n'en est pas une).
                const url = d.url ? (/^\/(?!\/)/.test(String(d.url)) ? String(d.url) : null) : cfg.vues[d.vue];
                if (!url) { return }
                // Une fenêtre est ouverte par-dessus : on lui demande de se fermer d'abord.
                // Occupée (un envoi part), elle reste : l'écran ne change pas.
                if (this.feuille) {
                    this.commande('tchin-feuille-fermer');
                    setTimeout(() => { if (!this.feuille) { this.aller(url) } }, 80);
                    return;
                }
                this.aller(url);
            },
            /* Les notifications : la cloche de l'en-tête (événement « tchin-notifs »). */
            cloche() { if (this.large()) { this.demande({ vue: 'notifications' }) } },

            /* ----- La page du cadre ----- */
            commande(nom, detail) {
                // Une autre fenêtre demandée (QR code, scanner, Tchin PIN, détail…) : la couche du
                // dépôt ou du retrait s'en va d'abord, comme quand on change de vue (2 oct. 2026).
                if (this.dessusOuvert && nom !== 'tchin-feuille-fermer') { this.fermerDessus() }
                this.file.push({ nom: nom, detail: detail || {} });
                if (this.pret) { this.vider() }
            },
            vider() {
                const f = this.fenetre();
                if (!f) { return }
                const file = this.file; this.file = [];
                file.forEach((c) => { try { f.dispatchEvent(new f.CustomEvent(c.nom, { detail: c.detail })) } catch (_) {} });
            },
            prete(d) {
                d = d || {};
                this.pret = true; this.chargement(false);
                this.chemin = d.chemin || this.chemin;
                this.vue = this.vueDe(this.chemin);
                this.memoriser();
                if (typeof d.nonLues === 'number') { window.dispatchEvent(new CustomEvent('tchin-notifs-compte', { detail: d.nonLues })) }
                this.vider();
                this.annoncer();
            },
            quitte() { this.pret = false; this.feuille = null; this.chargement(true); this.annoncer() },
            /* Le cadre a fini de charger. Une page sans le pont (déconnecté : le site renvoie
               à l'accueil) : c'est la grande page qui doit la montrer. */
            charge() {
                this.chargement(false);
                if (this.pret) { return }
                let chemin = null;
                try { chemin = this.fenetre().location.pathname } catch (_) {}
                if (chemin === '/') { window.location.reload() }
            },
            feuilleChange(d) {
                if (!d || !d.nom) { return }
                if (d.ouverte) { this.feuille = d.nom } else if (this.feuille === d.nom) { this.feuille = null }
                this.annoncer();
                if (d.ouverte) { this.focaliser() }
            },
            /* La fenêtre ouverte sur l'écran reçoit le clavier. */
            focaliser() {
                const a = document.activeElement;
                if (a && (a.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))) { return }
                try { (this.dessusOuvert ? this.fenetreDessus() : this.fenetre()).focus() } catch (_) {}
            },
            clavier(e) {
                if (!this.large() || e.defaultPrevented || (!this.dessusOuvert && (!this.feuille || !this.pret))) { return }
                if (!/^([0-9]|Backspace|Escape|Enter)$/.test(e.key) || e.ctrlKey || e.metaKey || e.altKey) { return }
                const a = document.activeElement;
                if (a && (a.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))) { return }
                const f = this.dessusOuvert ? this.fenetreDessus() : this.fenetre();
                if (!f) { return }
                e.preventDefault();
                try { f.dispatchEvent(new f.KeyboardEvent('keydown', { key: e.key, bubbles: true, cancelable: true })) } catch (_) {}
            },

            /* ----- Autour ----- */
            /* La roue de chargement ne paraît que si la page tarde (pas d'éclair à chaque changement). */
            chargement(oui) {
                clearTimeout(this.tAttente);
                if (!oui) { this.attente = false; return }
                this.tAttente = setTimeout(() => { if (!this.pret) { this.attente = true } }, 350);
            },
            /* L'en-tête sait ce que montre l'écran (le bouton de la vue passe au noir). */
            annoncer() {
                const l = this.large();
                window.dispatchEvent(new CustomEvent('tchin-ecran-etat', { detail: { vue: l ? this.vue : null, feuille: l ? this.feuille : null } }));
            },
            /* La vue reste d'une page à l'autre (le temps de l'onglet). */
            memoriser() {
                try { if (this.chemin && this.chemin !== '/' && this.vue !== 'autre') { sessionStorage.setItem('tchin_ecran', this.chemin) } } catch (_) {}
            },
            memoire() {
                let c = null;
                try { c = sessionStorage.getItem('tchin_ecran') } catch (_) {}
                return c && /^\/[a-z0-9\/_-]*$/i.test(c) && c !== '/' ? c : null;
            },
        };
    };
</script>
<aside class="hidden shrink-0 xl:sticky xl:top-0 xl:flex xl:h-[100dvh] xl:w-[22.5rem] xl:flex-col xl:py-6 xl:pr-6 2xl:w-[25.5rem]"
       x-data="colonneEcran(@js($ceCfg))" data-colonne-ecran
       x-on:tchin-ecran.window="demande($event.detail)" x-on:tchin-notifs.window="cloche()"
       x-on:tchin-ecran-pret.window="prete($event.detail)" x-on:tchin-ecran-quitte.window="quitte()"
       x-on:tchin-ecran-feuille.window="feuilleChange($event.detail)"
       x-on:tchin-dessus-pret.window="dessusPrete()"
       aria-label="Écran">
    <div class="motif relative flex min-h-0 flex-1 flex-col overflow-hidden rounded-[1.5rem] border border-ink/10 shadow-soft">
        {{-- Sans adresse au départ : c'est le script qui la donne, sur ordinateur large
             seulement (sinon chaque page chargerait l'écran pour rien). --}}
        <iframe x-ref="cadre" x-on:load="charge()" title="Écran"
                allow="camera; clipboard-write; web-share; publickey-credentials-get; publickey-credentials-create"
                class="block min-h-0 w-full flex-1 border-0 bg-transparent"></iframe>
        <script>
            /* Sans attendre Alpine ni le reste de la page : sur ordinateur large, le cadre charge tout de suite
               la vue gardée (ou les notifications). colonneEcran() le reconnaît (data-depart) et ne recharge pas. */
            (function (f, defaut) {
                if (window.self !== window.top || !window.matchMedia('(min-width: 1280px)').matches) { return }
                let c = null;
                try { c = sessionStorage.getItem('tchin_ecran') } catch (_) {}
                const url = c && /^\/[a-z0-9\/_-]*$/i.test(c) && c !== '/' ? c : defaut;
                f.dataset.depart = url;
                f.setAttribute('src', url);
            })(document.currentScript.previousElementSibling, @js($ceCfg['vues'][$ceCfg['defaut']]));
        </script>
        {{-- La couche par-dessus : le dépôt, le retrait (2 oct. 2026). Transparente : seule leur
             fenêtre, qui monte du bas, se voit, avec l'écran assombri derrière. Cachée (invisible,
             pas display:none) quand elle attend : sa page garde la taille de l'écran, prête. --}}
        <iframe x-ref="dessus" x-cloak data-dessus title="Fenêtre" x-on:load="chargeDessus()"
                x-bind:class="{ 'invisible pointer-events-none': !dessusOuvert }"
                x-bind:aria-hidden="dessusOuvert ? 'false' : 'true'" x-bind:tabindex="dessusOuvert ? 0 : -1"
                allow="camera; clipboard-write; web-share; publickey-credentials-get; publickey-credentials-create"
                class="absolute inset-0 z-10 block h-full w-full border-0 bg-transparent"></iframe>
        <div x-show="dessusAttente" x-cloak x-transition.opacity class="absolute inset-0 z-20 grid place-items-center bg-ink/30">
            <span class="h-6 w-6 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
        </div>
        {{-- Tant que la page de l'écran n'est pas prête : sa silhouette, tout de suite (pas de blanc, pas de roue). --}}
        <div x-show="!pret" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="ecran-squelette motif absolute inset-0 flex flex-col gap-3 p-4" aria-hidden="true">
            <div class="flex items-center gap-3"><i class="es-rond"></i><i class="es-barre" style="width: 45%"></i></div>
            @for ($k = 0; $k < 6; $k++)
                <div class="es-carte"><i class="es-rond"></i><span><i class="es-barre" style="width: {{ [70, 55, 80, 60, 75, 50][$k] }}%"></i><i class="es-barre es-barre--fine" style="width: {{ [45, 60, 35, 50, 40, 55][$k] }}%"></i></span></div>
            @endfor
        </div>
        <style>
            .ecran-squelette i { display: block; background: rgba(58, 28, 10, .08); }
            .ecran-squelette .es-rond { flex: none; width: 2.25rem; height: 2.25rem; border-radius: 50%; }
            .ecran-squelette .es-barre { height: .625rem; border-radius: 999rem; }
            .ecran-squelette .es-barre--fine { height: .5rem; margin-top: .5rem; }
            .ecran-squelette .es-carte { display: flex; align-items: center; gap: .75rem; padding: .875rem; border-radius: 1rem; background: rgba(255, 255, 255, .7); }
            .ecran-squelette .es-carte span { flex: 1; }
            .ecran-squelette i { animation: es-pulse 1.2s ease-in-out infinite; }
            @keyframes es-pulse { 50% { opacity: .45; } }
            @media (prefers-reduced-motion: reduce) { .ecran-squelette i { animation: none; } }
        </style>
    </div>
</aside>
