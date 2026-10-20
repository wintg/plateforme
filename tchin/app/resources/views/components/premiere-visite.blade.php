{{-- La bienvenue, le Tchin PIN et la biométrie (28 sept. 2026, revu le 17 oct.), sur chaque page connectée,
     téléphone ET ordinateur :
     - la PREMIÈRE VISITE (un nouveau compte arrive tout de suite sur le tableau de bord) :
       1. rejoindre la chaîne WhatsApp de Tchin ; 2. créer son Tchin PIN ; 3. activer la biométrie de
       l'appareil (empreinte, visage, Windows Hello, Touch ID…) pour confirmer ses envois sans taper
       le code. Chaque étape peut être refusée (« Plus tard ») ; si le PIN ou la biométrie restent à
       faire, un dernier écran dit qu'ils se règlent dans Paramètres › Sécurité. Demandé UNE seule fois :
       c'est noté (users.securite_demandee_at) et on ne redemande plus ;
     - PARAMÈTRES (événement « tchin-securite ») : créer ou changer le PIN, activer
       la biométrie de cet appareil. La page apprend le résultat par
       « tchin-securite-fait ».
     Aussi, pour les autres : window.tchinBio (les appels WebAuthn, que le scanner
     et Paramètres réemploient) et window.tchinFile, qui fait attendre les autres
     fenêtres automatiques (« Suivez Tchin ») tant que celle-ci a quelque chose à dire.

     Ordinateur large (≥ 1280 px) : la fenêtre s'ouvre dans l'écran de droite
     (components/colonne-ecran), la première visite comme les réglages — c'est la
     page de l'écran qui la montre ; celle-ci ne fait que lui passer la demande.
     L'écran apprend qu'elle s'ouvre ou se ferme par « tchin-feuille ». --}}
@php
    $pvU = auth()->user();
    $pvCfg = [
        'uid'     => $pvU->id,
        'pin'     => \App\Support\TchinPin::defini($pvU),
        // Pas encore demandé : la première visite reste à faire.
        'demander' => \App\Models\User::whereKey($pvU->id)->value('securite_demandee_at') === null,
        // Les appareils enregistrés : la clé retenue par CET appareil existe-t-elle encore ?
        'bioIds'  => \App\Support\Biometrie::identifiants($pvU),
        // La chaîne WhatsApp (première étape de la bienvenue) et la page des réglages.
        'whatsapp' => (string) config('tchin.whatsapp_url'),
        'parametres' => route('parametres'),
        'routes'  => [
            'vue'      => route('securite.vue'),
            'pin'      => route('securite.pin'),
            'verifier' => route('securite.pin.verifier'),
            'changer'  => route('securite.pin.changer'),
            'options'  => route('securite.biometrie.options'),
            'bio'      => route('securite.biometrie'),
            'reconnaitreOptions' => route('securite.biometrie.reconnaitre.options'),
            'reconnaitre'        => route('securite.biometrie.reconnaitre'),
        ],
    ];
@endphp
<script>
    /* Avant Alpine : les autres fenêtres automatiques savent tout de suite qu'il faut attendre. */
    (function (cfg) {
        const lu = (k) => { try { return localStorage.getItem(k) } catch (_) { return '1' } };
        window.tchinBio = window.tchinBio || {
            b64(buf) { let s = ''; new Uint8Array(buf).forEach((o) => { s += String.fromCharCode(o) }); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '') },
            buf(s) { s = String(s).replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) { s += '=' } const b = atob(s); const u = new Uint8Array(b.length); for (let i = 0; i < b.length; i++) { u[i] = b.charCodeAt(i) } return u.buffer },
            /* Cet appareil sait-il vérifier son propriétaire (empreinte, visage, code de l'appareil) ? */
            async possible() {
                try { return !!(window.PublicKeyCredential && PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable && await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable()) } catch (_) { return false }
            },
            /* La clé enregistrée sur CET appareil pour ce compte (null sinon). */
            cle(uid) { try { return localStorage.getItem('tchin_bio_' + uid) } catch (_) { return null } },
            retenir(uid, id) { try { localStorage.setItem('tchin_bio_' + uid, id) } catch (_) {} },
            oublier(uid) { try { localStorage.removeItem('tchin_bio_' + uid) } catch (_) {} },
            async creer(o) {
                const pk = Object.assign({}, o, {
                    challenge: this.buf(o.challenge),
                    user: Object.assign({}, o.user, { id: this.buf(o.user.id) }),
                    excludeCredentials: (o.excludeCredentials || []).map((c) => ({ type: c.type, id: this.buf(c.id) })),
                });
                const c = await navigator.credentials.create({ publicKey: pk });
                return { id: c.id, clientDataJSON: this.b64(c.response.clientDataJSON), attestationObject: this.b64(c.response.attestationObject) };
            },
            async confirmer(o) {
                const pk = Object.assign({}, o, {
                    challenge: this.buf(o.challenge),
                    allowCredentials: (o.allowCredentials || []).map((c) => ({ type: c.type, id: this.buf(c.id) })),
                });
                const a = await navigator.credentials.get({ publicKey: pk });
                return { id: a.id, clientDataJSON: this.b64(a.response.clientDataJSON), authenticatorData: this.b64(a.response.authenticatorData), signature: this.b64(a.response.signature) };
            },
        };
        // Retirée ailleurs (Paramètres d'un autre appareil, administration) : cet appareil l'oublie.
        const locale = window.tchinBio.cle(cfg.uid);
        if (locale && (cfg.bioIds || []).indexOf(locale) < 0) { window.tchinBio.oublier(cfg.uid) }
        window.tchinFile = window.tchinFile || { occupe: false, liberer() { this.occupe = false; window.dispatchEvent(new Event('tchin-file-libre')) } };
        // La première visite a encore quelque chose à demander : les autres attendent.
        window.tchinFile.occupe = cfg.demander && (!!cfg.whatsapp || !cfg.pin || (!!window.PublicKeyCredential && !lu('tchin_bio_' + cfg.uid)));
    })(@js($pvCfg));
</script>
<style>
    /* Les mêmes gestes que le clavier du scanner (qui n'est pas chargé avant la vérification d'identité). */
    @keyframes pvSecoue { 0%, 100% { transform: translateX(0) } 20%, 60% { transform: translateX(-0.4848rem) } 40%, 80% { transform: translateX(0.4848rem) } }
    @keyframes pvPop { 0% { transform: scale(.3) } 60% { transform: scale(1.3) } 100% { transform: scale(1) } }
    @keyframes pvVague { 0%, 55%, 100% { transform: translateY(0) } 25% { transform: translateY(-0.7273rem) } }
    @keyframes pvPoint { 0%, 15% { opacity: 0 } 45% { opacity: 1 } 100% { opacity: 0 } }
    .pv-secoue { animation: pvSecoue .4s ease-in-out }
    .pv-pop { animation: pvPop .24s ease-out }
    .pv-vague { animation: pvVague 1.05s ease-in-out infinite }
    .pv-points > span { opacity: 0; animation: pvPoint 1.2s infinite }
    .pv-points > span:nth-child(2) { animation-delay: .2s }
    .pv-points > span:nth-child(3) { animation-delay: .4s }
    @media (prefers-reduced-motion: reduce) { .pv-secoue, .pv-pop, .pv-vague, .pv-points > span { animation: none; opacity: 1 } }
</style>
<div x-data="premiereVisite(@js($pvCfg))" x-on:keydown.window="clavierPhysique($event)" x-on:tchin-securite.window="reglage($event.detail || {})">
    <div x-show="open" x-cloak class="fixed inset-0 z-[130]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="!attente && !bioAttente && fond()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click.self="!attente && !bioAttente && fond()">
            <div class="relative mx-auto max-h-[90dvh] w-full max-w-sm overflow-y-auto overflow-x-hidden rounded-4xl border border-ink/10 bg-brand-50 shadow-warm">

                {{-- 0. Bienvenue : la chaîne WhatsApp de Tchin --}}
                <div x-show="vue === 'whatsapp'" x-cloak class="p-5">
                    <div class="flex items-center gap-3">
                        <span class="grid h-[2.9091rem] w-[2.9091rem] shrink-0 place-items-center rounded-full bg-[#25D366] text-white">
                            <svg viewBox="0 0 24 24" fill="currentColor" class="h-[1.4545rem] w-[1.4545rem]" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.57.93.95-3.48-.22-.36a9.43 9.43 0 0 1-1.45-5.03c0-5.2 4.24-9.44 9.45-9.44a9.4 9.4 0 0 1 6.68 2.77 9.38 9.38 0 0 1 2.76 6.68c0 5.21-4.24 9.44-9.45 9.44M20.08 3.9A11.26 11.26 0 0 0 12.05.58C5.8.58.7 5.68.7 11.94c0 2 .52 3.95 1.52 5.67L.6 23.5l6.03-1.58a11.3 11.3 0 0 0 5.42 1.38h.01c6.25 0 11.35-5.1 11.35-11.36 0-3.03-1.18-5.89-3.33-8.04"/></svg>
                        </span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <p class="text-[0.6061rem] uppercase tracking-[0.14em] text-ink/45">Bienvenue sur Tchin</p>
                            <h2 class="mt-0.5 text-[1.0909rem]">Rejoignez notre chaîne WhatsApp</h2>
                        </div>
                    </div>
                    <p class="mt-4 text-[0.8485rem] leading-relaxed text-ink/65">Les nouveautés, les astuces pour mieux encaisser et les annonces de Tchin, directement sur WhatsApp.</p>
                    <x-etapes-bienvenue />
                    <button type="button" x-on:click="rejoindre()"
                            class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#25D366] py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-[#1da851]">Rejoindre la chaîne</button>
                    <button type="button" x-on:click="passer()"
                            class="mt-2 w-full rounded-full bg-white py-2.5 text-[0.7879rem] ring-1 ring-ink/15 transition hover:ring-ink/30">Plus tard</button>
                </div>

                {{-- La fin de la bienvenue, quand quelque chose a été remis à plus tard --}}
                <div x-show="vue === 'fin'" x-cloak class="p-5">
                    <div class="flex items-center gap-3">
                        <span class="grid h-[2.9091rem] w-[2.9091rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="payment-security-11435468" class="h-[1.4545rem] w-[1.4545rem]" /></span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <h2 class="text-[1.0909rem]">C’est noté</h2>
                            <p class="mt-0.5 text-[0.6667rem] text-ink/50">Vous pourrez le faire plus tard</p>
                        </div>
                    </div>
                    <p class="mt-4 text-[0.8485rem] leading-relaxed text-ink/65" x-text="finTexte()"></p>
                    <p class="mt-3 rounded-2xl bg-white px-4 py-3 text-[0.7879rem] leading-relaxed text-ink/70 ring-1 ring-ink/10">Paramètres <span class="text-ink/35">›</span> Sécurité</p>
                    <a x-bind:href="cfg.parametres" x-on:click="fermer()"
                       class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500">Ouvrir les Paramètres</a>
                    <button type="button" x-on:click="fermer()"
                            class="mt-2 w-full rounded-full bg-white py-2.5 text-[0.7879rem] ring-1 ring-ink/15 transition hover:ring-ink/30">Continuer</button>
                </div>

                {{-- 1. Le Tchin PIN : l'actuel (pour le changer), puis 6 chiffres, deux fois --}}
                <div x-show="vue === 'pin'">
                    <div class="flex items-center gap-3 px-4 pb-2.5 pt-4">
                        <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="payment-security-11435468" class="h-[1.0909rem] w-[1.0909rem]" /></span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <h2 class="text-base" x-text="titre()"></h2>
                            <p class="truncate text-[0.6061rem] text-ink/50" x-text="pinEtape === 0 ? 'Pour en choisir un nouveau' : '6 chiffres qui confirmeront vos envois'"></p>
                        </div>
                    </div>
                    <div class="px-4">
                        <p class="text-[0.7273rem] leading-relaxed text-ink/60" x-text="consigne()"></p>

                        <div class="flex flex-col items-center pb-4 pt-6">
                            <div class="flex h-[1.9394rem] items-end justify-center gap-[0.9697rem] pb-[0.2424rem]" x-bind:class="secoue && 'pv-secoue'">
                                <template x-for="i in 6" :key="'pv' + i">
                                    <span class="h-[1rem] w-[1rem] rounded-full transition-colors duration-200"
                                          x-bind:class="pointClasse(i)" x-bind:style="{ animationDelay: attente ? ((i - 1) * 0.09) + 's' : '0s' }"></span>
                                </template>
                            </div>
                            <p class="mt-2 h-[1.1515rem] text-[0.7879rem] transition-colors" x-bind:class="pinEtat === 'ok' ? 'text-green-700' : 'text-ink/70'">
                                <span class="transition-opacity duration-200" x-bind:class="(attente || pinEtat === 'ok') ? 'opacity-100' : 'opacity-0'">
                                    <span x-text="pinEtat === 'ok' ? (pinEtape === 0 ? 'Vérifié' : 'Enregistré') : (pinEtape === 0 ? 'Vérification' : 'Enregistrement')"></span><span x-show="attente" class="pv-points"><span>.</span><span>.</span><span>.</span></span>
                                </span>
                            </p>
                        </div>

                        <div class="grid grid-cols-3 gap-2 transition-opacity duration-200" x-bind:class="(attente || pinEtat) && 'pointer-events-none opacity-25'">
                            <template x-for="k in ['1', '2', '3', '4', '5', '6', '7', '8', '9', '', '0', 'eff']" :key="'pvk' + k">
                                <div>
                                    <button type="button" x-show="k !== ''" x-on:click="clavier(k)" x-bind:aria-label="k === 'eff' ? 'Effacer' : k"
                                            class="grid h-[2.9091rem] w-full select-none place-items-center rounded-full text-[1.0909rem] transition active:scale-95"
                                            x-bind:class="k === 'eff' ? 'text-ink/60 hover:bg-white active:bg-white' : 'bg-white ring-1 ring-ink/10 hover:ring-ink/30 active:bg-ink active:text-brand-50'">
                                        <span x-show="k !== 'eff'" x-text="k"></span>
                                        <svg x-show="k === 'eff'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M9 5h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-6-7 6-7Z"/><path d="m12 9.5 5 5M17 9.5l-5 5"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div class="sticky bottom-0 bg-brand-50 px-4 pb-4 pt-3">
                        <button type="button" x-on:click="mode === 'visite' ? passer() : fermer()" x-bind:disabled="attente"
                                class="w-full rounded-full bg-white px-4 py-2.5 text-[0.7879rem] ring-1 ring-ink/15 transition hover:ring-ink/30 disabled:opacity-40"
                                x-text="mode === 'visite' ? 'Plus tard' : 'Annuler'"></button>
                    </div>
                </div>

                {{-- 2. La biométrie de cet appareil --}}
                <div x-show="vue === 'bio'" x-cloak class="p-5">
                    <div class="flex items-center gap-3">
                        <span class="grid h-[2.9091rem] w-[2.9091rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="secure-payment-11435466" class="h-[1.4545rem] w-[1.4545rem]" /></span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <h2 class="text-[1.0909rem]">Activer la biométrie ?</h2>
                            <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="telephone ? 'Empreinte ou visage de ce téléphone' : 'Empreinte, visage ou code de cet ordinateur'"></p>
                        </div>
                    </div>
                    <p class="mt-4 text-[0.8485rem] leading-relaxed text-ink/65"
                       x-text="'Confirmez vos envois d’un simple toucher, sans taper votre Tchin PIN. Votre empreinte ne quitte jamais ' + (telephone ? 'ce téléphone' : 'cet ordinateur') + ' : Tchin ne la voit pas.'"></p>
                    <p class="mt-2 text-[0.7273rem] leading-relaxed text-ink/45">
                        Votre Tchin PIN reste valable : vous pourrez toujours l’utiliser à la place. Tout se règle aussi dans Paramètres.
                    </p>
                    <button type="button" x-on:click="activer()" x-bind:disabled="bioAttente"
                            class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500 disabled:opacity-70">
                        <span x-show="bioAttente" class="h-4 w-4 animate-spin rounded-full border-2 border-brand-50/25 border-t-brand-50"></span>
                        <span x-text="bioAttente ? 'Activation…' : 'Activer la biométrie'"></span>
                    </button>
                    <button type="button" x-on:click="mode === 'visite' ? passer() : fermer()" x-bind:disabled="bioAttente"
                            class="mt-2 w-full rounded-full bg-white py-2.5 text-[0.7879rem] ring-1 ring-ink/15 transition hover:ring-ink/30 disabled:opacity-40"
                            x-text="mode === 'visite' ? 'Plus tard' : 'Annuler'"></button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    /* Le Tchin PIN et la biométrie : voir le commentaire en tête du composant « premiere-visite ».
       Rien de ce script ne doit contenir de balise de composant Blade. */
    function premiereVisite(cfg) {
        return {
            cfg: cfg, open: false, vue: 'pin', mode: 'visite',
            // Téléphone ou ordinateur : les mots de la biométrie changent.
            telephone: /Android|iPhone|iPad|iPod|Mobi/i.test(navigator.userAgent),
            // Le Tchin PIN — pinEtape : 0 l'actuel (pour le changer) · 1 le nouveau · 2 la confirmation
            pin: '', pinEtape: 1, pinPremier: '', ancien: '', attente: false, pinEtat: '', secoue: false,
            // La biométrie
            bioAttente: false,
            // La bienvenue : les étapes qui restent, et ce qui a été remis à plus tard.
            etapes: [], remis: [],

            /* La première visite : une seule fois, s'il y a quelque chose à régler. */
            async init() {
                // L'écran de droite suit la fenêtre (et peut lui demander de se fermer).
                this.$watch('open', (v) => window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'securite', ouverte: v } })));
                window.addEventListener('tchin-feuille-fermer', () => { if (this.open) { this.fermer() } });
                // Le PIN créé ailleurs (dans l'écran de droite) : on le sait ici aussi.
                window.addEventListener('tchin-securite-fait', (e) => { if (e.detail && e.detail.pin) { this.cfg.pin = true } });
                // Ordinateur large : la première visite se fait dans l'écran de droite.
                if (window.tchinEcran && window.tchinEcran.actif()) { return }
                if (!cfg.demander) { return }
                // Les étapes : la chaîne WhatsApp, le Tchin PIN s'il manque, la biométrie si l'appareil sait et ne l'a pas.
                const etapes = [];
                if (cfg.whatsapp) { etapes.push('whatsapp') }
                if (!cfg.pin) { etapes.push('pin') }
                if (!window.tchinBio.cle(cfg.uid) && await window.tchinBio.possible()) { etapes.push('bio') }
                if (!etapes.length) { this.cfg.demander = false; this.poster(this.cfg.routes.vue, {}).catch(() => {}); window.tchinFile.liberer(); return }
                this.mode = 'visite'; this.etapes = etapes;
                setTimeout(() => { if (!this.open) { this.allerA(this.etapes.shift()) } }, 500);
            },
            /* Ouvre une étape de la bienvenue. */
            allerA(e) {
                if (e === 'pin') { this.ouvrirPin(); return }
                this.vue = e; this.open = true;
            },
            /* L'étape suivante ; à la fin, l'écran « C'est noté » si le PIN ou la biométrie ont été remis. */
            suivant() {
                const e = this.etapes.shift();
                if (e) { this.allerA(e); return }
                if (this.remis.length) { this.vue = 'fin'; return }
                this.fermer();
            },
            /* « Plus tard » sur une étape. */
            passer() {
                if (this.attente || this.bioAttente) { return }
                if (this.vue === 'pin' || this.vue === 'bio') { this.remis.push(this.vue) }
                this.pin = ''; this.pinPremier = '';
                this.suivant();
            },
            /* Toucher à côté ou Échap : comme « Plus tard » pendant la bienvenue, sinon on ferme. */
            fond() {
                if (this.mode !== 'visite') { this.fermer(); return }
                if (this.vue === 'fin') { this.fermer(); return }
                this.passer();
            },
            /* Rejoindre la chaîne : elle s'ouvre à côté, la bienvenue continue. */
            rejoindre() {
                try { window.open(this.cfg.whatsapp, '_blank', 'noopener') } catch (_) {}
                setTimeout(() => this.suivant(), 300);
            },
            finTexte() {
                const pin = this.remis.indexOf('pin') >= 0, bio = this.remis.indexOf('bio') >= 0;
                const quoi = pin && bio ? 'créer votre Tchin PIN et activer la biométrie' : (pin ? 'créer votre Tchin PIN' : 'activer la biométrie');
                return 'Vous pourrez ' + quoi + ' quand vous voudrez, dans les Paramètres de votre compte. ' + (pin ? 'Le Tchin PIN vous sera demandé pour confirmer vos envois d’argent.' : '');
            },
            /* Depuis Paramètres : « pin » (créer ou changer) ou « bio » (activer sur cet appareil). */
            reglage(d) {
                // Ordinateur large : la fenêtre s'ouvre dans l'écran de droite.
                if (window.tchinEcran && window.tchinEcran.relayer('tchin-securite', d)) { return }
                if (this.attente || this.bioAttente) { return }
                this.mode = 'reglage';
                if (d.action === 'bio') { this.vue = 'bio'; this.open = true; return }
                this.ouvrirPin();
            },
            ouvrirPin() {
                this.pin = ''; this.pinPremier = ''; this.ancien = ''; this.pinEtat = '';
                // Il en a déjà un : on le change, en tapant d'abord l'actuel.
                this.pinEtape = this.cfg.pin ? 0 : 1;
                this.vue = 'pin'; this.open = true;
            },
            fermer() {
                if (this.attente || this.bioAttente) { return }
                this.open = false; this.pin = ''; this.pinPremier = ''; this.ancien = '';
                // La première visite a eu lieu : on ne la redemande plus (tout est dans Paramètres).
                if (this.mode === 'visite') { this.cfg.demander = false; this.poster(this.cfg.routes.vue, {}).catch(() => {}) }
                window.tchinFile.liberer();
            },
            titre() {
                if (this.pinEtape === 0) { return 'Votre Tchin PIN actuel' }
                if (this.pinEtape === 2) { return 'Confirmez votre Tchin PIN' }
                return this.cfg.pin ? 'Nouveau Tchin PIN' : 'Créez votre Tchin PIN';
            },
            consigne() {
                if (this.pinEtape === 0) { return 'Tapez votre code actuel.' }
                if (this.pinEtape === 2) { return 'Tapez-les une deuxième fois.' }
                const regle = '6 chiffres faciles à retenir pour vous, difficiles à deviner pour les autres : pas de suite ni de chiffre répété.';
                if (this.cfg.pin) { return 'Choisissez ' + regle }
                return (this.mode === 'visite' ? 'Bienvenue sur Tchin ! ' : '') + 'Choisissez ' + regle;
            },

            /* ----- Le clavier ----- */
            clavier(k) {
                if (this.attente || this.pinEtat) { return }
                if (k === 'eff') { this.pin = this.pin.slice(0, -1); return }
                if (this.pin.length >= 6) { return }
                this.pin += k;
                if (navigator.vibrate) { navigator.vibrate(8) }
                if (this.pin.length === 6) { setTimeout(() => this.pinComplet(), 180) }
            },
            clavierPhysique(ev) {
                if (!this.open || this.vue !== 'pin') { return }
                if (/^\d$/.test(ev.key)) { ev.preventDefault(); this.clavier(ev.key) } else if (ev.key === 'Backspace') { ev.preventDefault(); this.clavier('eff') } else if (ev.key === 'Escape') { this.fond() }
            },
            pointClasse(i) {
                if (this.pinEtat === 'erreur') { return 'bg-red-500' }
                if (this.pinEtat === 'ok') { return 'bg-green-500' }
                if (this.attente) { return 'bg-brand-500 pv-vague' }
                return this.pin.length >= i ? 'bg-brand-500 pv-pop' : 'bg-transparent ring-[0.1212rem] ring-inset ring-ink/25';
            },
            patienter(t0, ms) { return new Promise((ok) => setTimeout(ok, Math.max(0, ms - (Date.now() - t0)))) },
            refuser(message, ensuite) {
                this.pinEtat = 'erreur'; this.secouer();
                if (message) { window.toast(message, 'erreur') }
                setTimeout(() => { this.pinEtat = ''; this.pin = ''; if (ensuite) { ensuite() } }, 700);
            },
            secouer() { this.secoue = false; this.$nextTick(() => { this.secoue = true; setTimeout(() => { this.secoue = false }, 450) }); if (navigator.vibrate) { navigator.vibrate([40, 40, 40]) } },
            faible(p) {
                if (new Set(p.split('')).size === 1) { return true }
                let monte = true, descend = true;
                for (let i = 1; i < p.length; i++) {
                    monte = monte && +p[i] === (+p[i - 1] + 1) % 10;
                    descend = descend && +p[i] === (+p[i - 1] + 9) % 10;
                }
                return monte || descend;
            },
            async pinComplet() {
                // 0. L'actuel (pour le changer) : vérifié tout de suite, les erreurs comptent.
                if (this.pinEtape === 0) {
                    this.attente = true;
                    const t0 = Date.now();
                    let j = null;
                    try { j = await this.poster(this.cfg.routes.verifier, { pin: this.pin }) } catch (_) {}
                    await this.patienter(t0, 700);
                    this.attente = false;
                    if (!j || !j.ok) { this.refuser((j && j.message) || 'Connexion impossible. Réessayez.'); return }
                    this.ancien = this.pin; this.pinEtat = 'ok';
                    setTimeout(() => { this.pinEtat = ''; this.pin = ''; this.pinEtape = 1 }, 450);
                    return;
                }
                if (this.pinEtape === 1) {
                    if (this.faible(this.pin)) { this.refuser('Trop facile à deviner : évitez les suites et les chiffres répétés.'); return }
                    if (this.ancien && this.pin === this.ancien) { this.refuser('Choisissez un code différent de l’actuel.'); return }
                    this.pinPremier = this.pin; this.pin = ''; this.pinEtape = 2;
                    return;
                }
                if (this.pin !== this.pinPremier) {
                    this.refuser('Les deux Tchin PIN ne sont pas les mêmes. Recommencez.', () => { this.pinPremier = ''; this.pinEtape = 1 });
                    return;
                }
                const changer = !!this.ancien;
                this.attente = true;
                const t0 = Date.now();
                let j = null;
                try {
                    j = await this.poster(changer ? this.cfg.routes.changer : this.cfg.routes.pin,
                        changer ? { ancien: this.ancien, pin: this.pinPremier, confirmation: this.pin } : { pin: this.pinPremier, confirmation: this.pin });
                } catch (_) {}
                await this.patienter(t0, 900);
                this.attente = false;
                if (!j || !j.ok) {
                    this.refuser((j && j.message) || 'Connexion impossible. Réessayez.', () => {
                        this.pinPremier = '';
                        if (changer) { this.ancien = ''; this.pinEtape = 0 } else { this.pinEtape = 1 }
                    });
                    return;
                }
                this.pinEtat = 'ok'; this.cfg.pin = true; this.ancien = '';
                window.dispatchEvent(new CustomEvent('tchin-securite-fait', { detail: { pin: true } }));
                setTimeout(async () => {
                    this.pinEtat = ''; this.pin = ''; this.pinPremier = ''; this.pinEtape = 1;
                    window.toast(changer ? 'Tchin PIN changé.' : 'Tchin PIN créé. Ne le donnez à personne.', 'ok');
                    // La première visite continue (la biométrie, si cet appareil sait le faire).
                    if (this.mode === 'visite') { this.suivant() } else { this.fermer() }
                }, 600);
            },

            /* ----- La biométrie ----- */
            async activer() {
                if (this.bioAttente) { return }
                this.bioAttente = true;
                let fini = false;
                try {
                    const o = await this.poster(this.cfg.routes.options, {});
                    if (!o || !o.ok || !o.options) { throw new Error('options') }
                    const reponse = await window.tchinBio.creer(o.options);
                    const j = await this.poster(this.cfg.routes.bio, reponse);
                    if (!j || !j.ok) { window.toast((j && j.message) || 'La biométrie n’a pas pu être activée. Réessayez.', 'erreur'); return }
                    window.tchinBio.retenir(this.cfg.uid, j.id);
                    this.cfg.bioIds.push(j.id);
                    window.dispatchEvent(new CustomEvent('tchin-securite-fait', { detail: { bio: true } }));
                    window.toast('Biométrie activée sur ' + (this.telephone ? 'ce téléphone.' : 'cet ordinateur.'), 'ok');
                    fini = true;
                } catch (e) {
                    const nom = e && e.name;
                    if (nom === 'InvalidStateError') {
                        // Cet appareil a déjà une clé Tchin (synchronisée par Google ou Apple, ou gardée
                        // d'avant) : il la fait reconnaître, et la retient.
                        const id = await this.reconnaitre();
                        if (id) {
                            window.tchinBio.retenir(this.cfg.uid, id);
                            if (this.cfg.bioIds.indexOf(id) < 0) { this.cfg.bioIds.push(id) }
                            window.dispatchEvent(new CustomEvent('tchin-securite-fait', { detail: { bio: true } }));
                            window.toast('Biométrie activée sur ' + (this.telephone ? 'ce téléphone.' : 'cet ordinateur.'), 'ok');
                            fini = true;
                        } else {
                            window.toast('La biométrie n’a pas pu être activée. Réessayez.', 'erreur');
                        }
                    } else {
                        window.toast(nom === 'NotAllowedError' ? 'Biométrie non activée.' : 'La biométrie n’a pas pu être activée. Réessayez.', 'erreur');
                    }
                } finally {
                    this.bioAttente = false;
                }
                if (fini) { if (this.mode === 'visite') { this.suivant() } else { this.fermer() } }
            },

            /* Retrouver la clé que cet appareil a déjà : il signe un défi, le serveur dit laquelle. */
            async reconnaitre() {
                try {
                    const o = await this.poster(this.cfg.routes.reconnaitreOptions, {});
                    if (!o || !o.ok || !o.options) { return null }
                    const signe = await window.tchinBio.confirmer(o.options);
                    const j = await this.poster(this.cfg.routes.reconnaitre, signe);
                    return j && j.ok && j.id ? j.id : null;
                } catch (_) { return null }
            },

            async poster(url, corps) {
                const jeton = (document.querySelector('meta[name=csrf-token]') || {}).content || '';
                const r = await fetch(url, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': jeton },
                    body: JSON.stringify(corps),
                });
                const j = await r.json().catch(() => ({}));
                return { http: r.status, ...j };
            },
        };
    }
</script>
