{{-- Connexion : le magasin global, et la FEUILLE, sur téléphone seulement.

     Sur grand écran, le panneau est une bulle accrochée au bouton de
     l’en-tête (components/public/header.blade.php). Les deux partagent ce
     magasin et sont masqués sur la taille d’écran opposée — jamais les deux à
     la fois. --}}
<div x-data="{}">
    {{-- La feuille, au style du site (kit Tchin v1.0, 17 oct. 2026) : détachée des bords, un bandeau
         Nuit au motif avec le logo, le corps en Blanc Wintg. Ni trait ni croix : « Fermer » en mots,
         ou un toucher à côté. --}}
    <div class="md:hidden">
        <div x-show="$store.auth.show" x-cloak class="cx-feuille" role="dialog" aria-modal="true" aria-label="Connexion">
            <div class="cx-feuille__fond" x-on:click="$store.auth.close()"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"></div>

            <div class="cx-feuille__boite"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="translate-y-full"
                 x-transition:enter-end="translate-y-0">
                <div class="cx-feuille__bandeau">
                    <img src="{{ asset('images/marque/tchin_logo_blanc.svg') }}" alt="Tchin">
                    <button type="button" x-on:click="$store.auth.close()" class="cx-feuille__fermer">Fermer</button>
                </div>
                <div class="cx-feuille__corps">
                    @include('components.auth-steps')
                </div>
            </div>
        </div>
    </div>

    <style>
        /* La connexion (bulle et feuille), au style du kit Tchin v1.0 : tailles en rem. */
        .cx { color: #3A1C0A; font-family: "Slabo 27px", Georgia, serif; }
        .cx-etiquette { display: flex; align-items: center; gap: .5rem; margin: 0 0 .75rem; font: 400 .6875rem/1.2 "Slabo 13px", Georgia, serif; letter-spacing: .16em; text-transform: uppercase; color: #A84A08; }
        .cx-etiquette::before { content: ""; width: 1.25rem; height: .125rem; background: currentColor; }
        .cx-titre { margin: 0; font-size: 1.75rem; line-height: 1.1; font-weight: 400; color: #3A1C0A; }
        .cx-texte { margin: .375rem 0 0; font-size: .9375rem; line-height: 1.45; color: #6E5846; }
        .cx-texte--adresse { display: flex; flex-wrap: wrap; gap: .25rem; }
        .cx-adresse { color: #3A1C0A; overflow-wrap: anywhere; }
        .cx-ligne { display: grid; gap: .625rem; margin-top: 1.125rem; }
        .cx-champ-boite { position: relative; }
        .cx-champ { width: 100%; height: 3.125rem; padding: 0 1rem; border: .0625rem solid #EADFD0; border-radius: .875rem; background: #FFFFFF; color: #3A1C0A; font: 400 1rem/1 "Slabo 27px", Georgia, serif; outline: none; transition: border-color .2s, box-shadow .2s; box-sizing: border-box; }
        .cx-champ::placeholder { color: #B5A08C; }
        .cx-champ:focus { border-color: #E67A1E; box-shadow: 0 0 0 .25rem #FDE8D4; }
        .cx-champ--email { padding-right: 3rem; }
        .cx-champ--code { padding-right: 5.5rem; font-size: 1.375rem; letter-spacing: .3em; text-align: center; }
        .cx-domaine { position: absolute; right: .625rem; top: 50%; display: grid; place-items: center; width: 1.875rem; height: 1.875rem; overflow: hidden; border-radius: 50%; background: #FDE8D4; transform: translateY(-50%); font-size: .75rem; text-transform: uppercase; color: #A84A08; }
        .cx-domaine img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .cx-renvoyer { position: absolute; right: .375rem; top: 50%; transform: translateY(-50%); padding: .5rem .625rem; border: 0; border-radius: 999rem; background: none; color: #A84A08; font: 400 .8125rem/1 "Slabo 13px", Georgia, serif; cursor: pointer; }
        .cx-renvoyer:hover { background: #FDE8D4; }
        .cx-renvoyer:disabled { color: #B5A08C; background: none; cursor: default; }
        .cx-bouton { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; height: 3.125rem; border: 0; border-radius: 999rem; background: #E67A1E; color: #3A1C0A; font: 400 1.0625rem/1 "Slabo 27px", Georgia, serif; cursor: pointer; transition: background-color .2s, transform .15s; }
        .cx-bouton:hover { background: #D96F14; }
        .cx-bouton:active { transform: scale(.98); }
        .cx-bouton:disabled { opacity: .55; cursor: default; }
        .cx-erreur { margin: .625rem 0 0; padding: .5rem .75rem; border-radius: .625rem; background: #FBE2DC; color: #B32E1A; font-size: .875rem; }
        .cx-retour { padding: 0; border: 0; background: none; color: #6E5846; font: 400 .875rem/1 "Slabo 13px", Georgia, serif; cursor: pointer; margin-bottom: .75rem; }
        .cx-retour:hover { color: #A84A08; }
        .cx-legal { margin: 1.125rem 0 0; padding-top: .875rem; border-top: .0625rem solid #EADFD0; font: 400 .8125rem/1.4 "Slabo 13px", Georgia, serif; color: #6E5846; text-align: center; }
        .cx-legal a { color: #A84A08; text-decoration: underline; text-underline-offset: .125rem; }
        /* La feuille du téléphone */
        .cx-feuille { position: fixed; inset: 0; z-index: 100; }
        .cx-feuille__fond { position: absolute; inset: 0; background: rgba(23, 19, 16, .6); -webkit-backdrop-filter: blur(.25rem); backdrop-filter: blur(.25rem); }
        .cx-feuille__boite { position: absolute; left: .625rem; right: .625rem; bottom: .625rem; overflow: hidden; border-radius: 1.5rem; background: #FFF8EF; box-shadow: 0 -1rem 3rem -1.5rem rgba(0, 0, 0, .5); }
        .cx-feuille__bandeau { position: relative; display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; background: #171310; }
        .cx-feuille__bandeau::before { content: ""; position: absolute; inset: 0; background: url("/images/marque/tchin_motif_trait_blanc.svg") 0 0 / 22rem; opacity: .04; pointer-events: none; }
        .cx-feuille__bandeau img { position: relative; width: 5.5rem; height: auto; }
        .cx-feuille__fermer { position: relative; padding: .5rem .875rem; border: .0625rem solid #3B2F26; border-radius: 999rem; background: none; color: #FFF8EF; font: 400 .875rem/1 "Slabo 27px", Georgia, serif; cursor: pointer; }
        .cx-feuille__corps { padding: 1.375rem 1.25rem 1.25rem; }
    </style>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('auth', {
                show: false, step: 1, email: '', code: '', error: '', loading: false,
                attente: 0,            // secondes avant de pouvoir redemander un code
                faviconKo: false,      // l'icône du domaine n'est pas venue
                renvoiJusqua: 0,       // horodatage absolu, pour survivre à une fermeture
                _tic: null,
                _cle: 'tchin_connexion',

                /* ---------- La marque du domaine saisi ---------- */
                get domaine() {
                    const d = (this.email || '').split('@')[1] || '';
                    const p = d.trim().toLowerCase();
                    return p.includes('.') && ! p.endsWith('.') ? p : '';
                },

                /* Source changée : le service précédent ne connaissait qu'une
                   partie des domaines et laissait souvent le rond vide. Celui-ci
                   répond toujours quelque chose — l'icône du domaine quand il la
                   connaît, un globe sinon — donc le rond n'a plus l'air cassé. */
                get favicon() {
                    return this.domaine
                        ? 'https://www.google.com/s2/favicons?sz=64&domain=' + encodeURIComponent(this.domaine)
                        : '';
                },

                /* L'adresse, montrée sans être lisible : de quoi reconnaître sa
                   propre boîte, pas de quoi la lire par-dessus l'épaule. */
                get emailMasque() {
                    const [avant, apres] = (this.email || '').split('@');
                    if (! avant || ! apres) { return this.email || ''; }
                    return avant.slice(0, 3) + '****@' + apres;
                },

                /* ---------- Ce qui survit à une fermeture ----------
                   Quelqu'un saisit son adresse, part chercher le code dans sa
                   boîte, revient et referme la feuille par mégarde : il ne doit
                   pas tout recommencer. On garde donc l'étape, l'adresse et
                   l'échéance du renvoi — jamais le code lui-même.
                   Quinze minutes : au-delà, le code envoyé ne vaut plus rien et
                   repartir de l'adresse est la bonne réponse. */
                _sauver() {
                    try {
                        sessionStorage.setItem(this._cle, JSON.stringify({
                            step: this.step,
                            email: this.email,
                            renvoiJusqua: this.renvoiJusqua,
                            perime: Date.now() + 15 * 60 * 1000,
                        }));
                    } catch (e) {}
                },
                _oublier() {
                    try { sessionStorage.removeItem(this._cle); } catch (e) {}
                },
                _reprendre() {
                    let b = null;
                    try { b = JSON.parse(sessionStorage.getItem(this._cle) || 'null'); } catch (e) {}
                    if (! b || ! b.email) { return false; }

                    this.email = b.email;

                    // Le code a expiré : on garde l'adresse, on refait l'envoi.
                    if (b.step !== 2 || Date.now() > (b.perime || 0)) {
                        this.step = 1;
                        return true;
                    }

                    this.step = 2;
                    if (b.renvoiJusqua > Date.now()) { this.decompte(b.renvoiJusqua); }
                    return true;
                },

                open() {
                    this.code = ''; this.error = ''; this.loading = false; this.faviconKo = false;
                    this.arreter();
                    if (! this._reprendre()) { this.step = 1; this.email = ''; }
                    this.show = true;
                },
                toggle() { this.show ? this.close() : this.open(); },

                /* Fermer ne perd rien : c'est tout l'intérêt. */
                close() { this.show = false; this.arreter(); this._sauver(); },

                retour() {
                    this.step = 1; this.error = ''; this.code = '';
                    this.arreter();
                    this._sauver();
                },

                /* Trente secondes avant de pouvoir redemander un code : sans
                   attente, un clic répété épuise le quota d'envoi. L'échéance
                   est absolue, donc le décompte reprend juste après une
                   fermeture au lieu de repartir de zéro. */
                decompte(jusqua) {
                    this.arreter();
                    this.renvoiJusqua = jusqua || (Date.now() + 30000);
                    const maj = () => {
                        this.attente = Math.max(0, Math.ceil((this.renvoiJusqua - Date.now()) / 1000));
                        if (this.attente <= 0) { this.arreter(); }
                    };
                    maj();
                    this._tic = setInterval(maj, 1000);
                },
                arreter() {
                    if (this._tic) { clearInterval(this._tic); this._tic = null; }
                    this.attente = 0;
                },

                _csrf() { return document.querySelector('meta[name=csrf-token]')?.content || ''; },
                async _post(url, body) {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this._csrf() },
                        body: JSON.stringify(body),
                    });
                    let data = {}; try { data = await res.json(); } catch (e) {}
                    return { ok: res.ok, data };
                },

                async requestCode() {
                    if (this.loading) return;
                    if (!/^\S+@\S+\.\S+$/.test(this.email)) { this.error = 'Entrez une adresse valide.'; return; }
                    this.error = ''; this.loading = true;
                    try {
                        const r = await this._post('/auth/otp/request', { email: this.email });
                        if (!r.ok) { this.error = r.data.message || 'Erreur, réessayez.'; return; }
                        this.code = ''; this.step = 2; this.decompte(); this._sauver();
                    } catch (e) { this.error = 'Connexion impossible. Réessayez.'; }
                    finally { this.loading = false; }
                },

                async renvoyer() {
                    if (this.attente > 0 || this.loading) return;
                    await this.requestCode();
                    this.step = 2;
                },

                async verify() {
                    if (this.loading) return;
                    if (!/^\d{6}$/.test(this.code)) { this.error = 'Le code doit faire 6 chiffres.'; return; }
                    this.error = ''; this.loading = true;
                    try {
                        const r = await this._post('/auth/otp/verify', { email: this.email, code: this.code });
                        if (!r.ok) { this.error = r.data.message || 'Code incorrect.'; return; }
                        this.arreter(); this._oublier();
                        window.location = r.data.redirect || '/tableau-de-bord';
                    } catch (e) { this.error = 'Connexion impossible. Réessayez.'; }
                    finally { this.loading = false; }
                },
            })
            window.addEventListener('open-auth', () => Alpine.store('auth').open())
            window.addEventListener('keydown', (e) => { if (e.key === 'Escape') Alpine.store('auth').close() })
        })
    </script>
</div>
