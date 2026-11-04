{{--
    La mini app Telegram de Letou (4 nov. 2026) : ouverte par le bouton « Letou » de @tchin_ia_bot. Telegram signe
    l'identité (Telegram.WebApp.initData) ; reliée à un compte Tchin, la personne entre tout de suite dans Letou (/letou) ;
    sinon elle se connecte ici, une fois (e-mail + code). « Continuer sans compte » revient à la discussion (assistance
    publique). Sur Telegram Web (un cadre), Letou s'ouvre dans un onglet du navigateur.
--}}
<x-layouts.base title="Letou">
    <main class="tga" x-data="tgApp()" x-init="demarrer()">
        {{-- L'écran de chargement : les pièces Tchin du kit (images/chargement), jusqu'à l'ouverture de Letou --}}
        <div class="tga-charge" x-show="etat === 'chargement' || etat === 'ouverture'">
            <img class="tga-charge__pieces" src="{{ asset('images/chargement/tchin_orange_normal_x1.gif') }}" alt="" width="240" height="240">
            <p class="tga-charge__nom text-ink">Letou</p>
            <p class="tga-charge__texte text-ink/55" x-text="etat === 'ouverture' ? 'J’ouvre votre espace…' : 'Un instant…'">Un instant…</p>
        </div>

        <div class="tga-carte bg-white" x-show="etat !== 'chargement' && etat !== 'ouverture'" x-cloak>
            <img class="tga-letou" x-bind:src="image" src="{{ asset('images/letou/salut.webp') }}" alt="" width="320" height="320">
            <h1 class="tga-titre text-ink">Letou</h1>
            <p class="tga-sous text-ink/55">L’assistant de Tchin</p>

            {{-- La connexion : l'adresse e-mail --}}
            <form class="tga-bloc" x-show="etat === 'email'" x-cloak x-on:submit.prevent="envoyerEmail()">
                <p class="tga-texte text-ink/70"><span x-text="prenom ? 'Bonjour ' + prenom + ' !' : 'Bonjour !'"></span> Connectez votre compte Tchin, une seule fois : je vous envoie un code par e-mail.</p>
                <input type="email" x-model="email" x-ref="email" inputmode="email" autocomplete="email" placeholder="vous@exemple.com" required class="tga-champ text-ink">
                <p class="tga-erreur" x-show="message" x-text="message"></p>
                <button class="tga-bouton bg-ink text-brand-50" x-bind:disabled="envoi" x-text="envoi ? 'Envoi…' : 'Recevoir le code'">Recevoir le code</button>
                <button type="button" class="tga-lien text-ink/55" x-on:click="fermer()">Continuer sans compte</button>
            </form>

            {{-- La connexion : le code reçu --}}
            <form class="tga-bloc" x-show="etat === 'code'" x-cloak x-on:submit.prevent="verifier()">
                <p class="tga-texte text-ink/70">Si un compte Tchin existe avec <b class="text-ink" x-text="masque"></b>, un code à 6 chiffres vient d’y partir (regardez aussi les spams).</p>
                <input x-model="code" x-ref="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="123456" required class="tga-champ tga-code text-ink">
                <p class="tga-erreur" x-show="message" x-text="message"></p>
                <button class="tga-bouton bg-ink text-brand-50" x-bind:disabled="envoi" x-text="envoi ? 'Vérification…' : 'Me connecter'">Me connecter</button>
                <button type="button" class="tga-lien text-ink/55" x-on:click="etat = 'email'; message = ''; code = ''">Changer d’adresse</button>
            </form>

            {{-- Telegram Web : Letou s'est ouvert dans un onglet --}}
            <div class="tga-bloc" x-show="etat === 'web'" x-cloak>
                <p class="tga-texte text-ink/70">Letou s’est ouvert dans un nouvel onglet de votre navigateur.</p>
                <button type="button" class="tga-bouton bg-ink text-brand-50" x-on:click="fermer()">Fermer</button>
            </div>

            {{-- Hors de Telegram, ou une erreur --}}
            <div class="tga-bloc" x-show="etat === 'hors'" x-cloak>
                <p class="tga-texte text-ink/70">Cette page s’ouvre depuis Telegram, avec le bouton « Letou » de <a class="text-ink" href="https://t.me/tchin_ia_bot">@tchin_ia_bot</a>.</p>
                <a class="tga-bouton bg-ink text-brand-50" href="{{ route('letou') }}">Ouvrir Letou sur tchin.tech</a>
            </div>
            <div class="tga-bloc" x-show="etat === 'erreur'" x-cloak>
                <p class="tga-erreur" x-text="message"></p>
                <button type="button" class="tga-bouton bg-ink text-brand-50" x-on:click="demarrer()">Réessayer</button>
            </div>

            <p class="tga-pied text-ink/50" x-show="etat === 'email'" x-cloak>Pas encore de compte ? Créez-le sur <a class="text-ink" href="https://tchin.tech" target="_blank" rel="noopener">tchin.tech</a>.</p>
        </div>
    </main>

    <style>
        [x-cloak] { display: none !important; }
        .tga { min-height: 100dvh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .tga-charge { position: fixed; inset: 0; z-index: 10; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem; background: #FFF8EF; }
        .tga-charge__pieces { width: 7rem; height: 7rem; object-fit: contain; }
        .tga-charge__nom { margin: .5rem 0 0; font-size: 1.35rem; line-height: 1.1; }
        .tga-charge__texte { margin: 0; font-size: .9rem; }
        .tga-carte { width: 100%; max-width: 26rem; padding: 1.75rem 1.25rem 1.5rem; border-radius: 1.75rem; text-align: center; box-shadow: 0 .5rem 2rem rgba(27, 20, 16, .08); }
        .tga-letou { display: block; width: 8rem; height: 8rem; margin: 0 auto; object-fit: contain; }
        .tga-titre { margin: .5rem 0 0; font-size: 1.6rem; line-height: 1.1; }
        .tga-sous { margin: .25rem 0 0; font-size: .9rem; }
        .tga-bloc { display: flex; flex-direction: column; gap: .75rem; margin-top: 1.5rem; }
        .tga-texte { margin: 0; font-size: .95rem; line-height: 1.45; }
        .tga-champ { width: 100%; padding: .85rem 1.1rem; border: .0625rem solid rgba(27, 20, 16, .15); border-radius: 999rem; background: #fff; font-size: 1rem; text-align: center; outline: none; }
        .tga-champ:focus { border-color: rgba(27, 20, 16, .45); }
        .tga-code { letter-spacing: .5em; font-size: 1.25rem; }
        .tga-bouton { display: block; width: 100%; padding: .9rem 1rem; border: 0; border-radius: 999rem; font-size: 1rem; text-align: center; text-decoration: none; cursor: pointer; white-space: nowrap; }
        .tga-bouton:disabled { opacity: .6; }
        .tga-lien { padding: .25rem; border: 0; background: transparent; font-size: .9rem; cursor: pointer; }
        .tga-erreur { margin: 0; color: #B3261E; font-size: .9rem; }
        .tga-pied { margin: 1.25rem 0 0; font-size: .8rem; }
    </style>

    @push('scripts')
        <script src="https://telegram.org/js/telegram-web-app.js"></script>
        <script>
            function tgApp() {
                const tg = window.Telegram && window.Telegram.WebApp;
                const images = { salut: @json(asset('images/letou/salut.webp')), chargement: @json(asset('images/letou/chargement.webp')), erreur: @json(asset('images/letou/erreur.webp')), succes: @json(asset('images/letou/succes.webp')) };

                return {
                    etat: 'chargement', image: images.salut, prenom: '', email: '', code: '', masque: '', message: '', envoi: false, init: '',
                    demarrer() {
                        this.message = '';
                        if (!tg || !tg.initData) { this.etat = 'hors'; this.image = images.salut; return; }
                        tg.ready();
                        tg.expand();
                        try {
                            // Le haut de Telegram prend la couleur de la page.
                            const c = (getComputedStyle(document.body).backgroundColor.match(/[\d.]+/g) || []).map(Number);
                            const fond = c.length >= 3 && (c.length < 4 || c[3] > 0) ? '#' + c.slice(0, 3).map((x) => Math.round(x).toString(16).padStart(2, '0')).join('') : '#FFF8EF';
                            tg.setHeaderColor(fond);
                            tg.setBackgroundColor(fond);
                        } catch (e) {}
                        this.init = tg.initData;
                        this.etat = 'chargement';
                        this.appel('entrer', {}).then((r) => {
                            if (r.suite) { this.ouvrir(r.suite); return; }
                            if (r.connexion) { this.prenom = r.prenom || ''; this.etat = 'email'; this.image = images.salut; this.$nextTick(() => this.$refs.email && this.$refs.email.focus()); return; }
                            this.erreur(r.message);
                        });
                    },
                    async appel(quoi, corps) {
                        try {
                            const r = await fetch('/telegram/app/' + quoi, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                                body: JSON.stringify(Object.assign({ init: this.init }, corps)) });
                            let j = {};
                            try { j = await r.json(); } catch (e) {}
                            if (!r.ok && !j.message) { j.message = r.status === 401 ? 'Fermez puis rouvrez Letou depuis Telegram.' : 'Réessayez dans un instant.'; }
                            return Object.assign({ ok: r.ok }, j);
                        } catch (e) {
                            return { ok: false, message: 'Pas de connexion. Réessayez dans un instant.' };
                        }
                    },
                    ouvrir(adresse) {
                        this.etat = 'ouverture';
                        try { tg.HapticFeedback.notificationOccurred('success'); } catch (e) {}
                        // Telegram Web montre la mini app dans un cadre : Letou s'ouvre alors dans un onglet.
                        if (['web', 'weba', 'webk'].includes(tg.platform)) { tg.openLink(adresse); this.etat = 'web'; return; }
                        window.location.replace(adresse);
                    },
                    erreur(m) { this.etat = 'erreur'; this.image = images.erreur; this.message = m || 'Letou ne s’ouvre pas pour le moment.'; },
                    async envoyerEmail() {
                        if (this.envoi) { return; }
                        this.envoi = true;
                        this.message = '';
                        const r = await this.appel('code', { email: this.email });
                        this.envoi = false;
                        if (!r.ok) { this.message = r.message; return; }
                        this.masque = r.email || this.email;
                        this.etat = 'code';
                        this.$nextTick(() => this.$refs.code && this.$refs.code.focus());
                    },
                    async verifier() {
                        if (this.envoi) { return; }
                        this.envoi = true;
                        this.message = '';
                        const r = await this.appel('verifier', { code: (this.code || '').replace(/\D/g, '') });
                        this.envoi = false;
                        if (r.suite) { this.ouvrir(r.suite); return; }
                        this.message = r.message || 'Code incorrect.';
                        try { tg.HapticFeedback.notificationOccurred('error'); } catch (e) {}
                    },
                    fermer() { try { tg.close(); } catch (e) {} },
                };
            }
        </script>
    @endpush
</x-layouts.base>
