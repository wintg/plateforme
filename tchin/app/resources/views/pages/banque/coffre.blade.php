{{-- Le volet Coffre de la banque (20 oct. 2026) : les coffres du titulaire, la création pas à pas
     (quand, combien, qui paie, combien de temps, où recevoir, vérifier + Tchin PIN) et le détail d'un coffre.
     Serveur : CoffreController, App\Services\Coffres. Les montants SAISIS sont en FCFA ; les montants
     AFFICHÉS passent par tchinArgent() (la devise choisie). --}}
<script>
    window.coffreVue = function (cfg) {
        const envoyer = async (url, corps) => {
            const r = await fetch(url, { method: corps ? 'POST' : 'GET', credentials: 'same-origin', body: corps ? JSON.stringify(corps) : undefined,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            const j = await r.json().catch(() => ({}));
            if (!r.ok) { const e = new Error(j.message || 'Réessayez.'); e.pin = !!j.pin; throw e }
            return j;
        };
        const periodes = [
            ['jour', 1, '1 jour'], ['jour', 2, '2 jours'], ['jour', 3, '3 jours'], ['jour', 5, '5 jours'],
            ['semaine', 1, '1 semaine'], ['semaine', 2, '2 semaines'], ['semaine', 4, '4 semaines'],
            ['mois', 1, '1 mois'], ['mois', 2, '2 mois'], ['mois', 3, '3 mois'],
        ];
        return {
            cfg: cfg, coffres: cfg.coffres, feuille: null, etape: 1, envoi: false, erreur: '', apercu: null, choisi: null, arret: false,
            paysOuvert: false, reseauxOuverts: false,
            periodes: periodes,
            f: { unite: 'jour', n: 1, autre: false, montant: '', pays: '', methode: '', telephone: '', duree: 12, pin: '' },
            argent(x) { return window.tchinArgent ? window.tchinArgent(x) : x + ' F' },
            nb(x) { return new Intl.NumberFormat('fr-FR').format(x || 0) },
            total() { return this.coffres.filter((c) => ['actif', 'pause', 'arrete', 'versement'].includes(c.statut)).reduce((a, c) => a + c.solde, 0) },
            enCours() { return this.coffres.filter((c) => ['actif', 'pause', 'arrete'].includes(c.statut)).length },
            libelleStatut(s) { return { actif: 'En cours', pause: 'En pause', arrete: 'Dépôts arrêtés', versement: 'Versement en cours', verse: 'Versé', credite: 'Sur votre solde', vide: 'Fermé' }[s] || s },
            couleurStatut(s) { return { actif: 'text-green-700', pause: 'text-amber-600', arrete: 'text-ink/50', versement: 'text-amber-600', verse: 'text-green-700', credite: 'text-green-700', vide: 'text-ink/40' }[s] || 'text-ink/50' },
            dureeLibelle(m) { return m % 12 === 0 ? (m / 12) + (m > 12 ? ' ans' : ' an') : m + ' mois' },

            // ------------------------------------------------ la création
            ouvrir() {
                const p = this.cfg.pays.find((x) => x.code === this.cfg.paysDefaut) || this.cfg.pays[0] || {};
                this.f = { unite: 'jour', n: 1, autre: false, montant: '', pays: p.code || '', methode: (p.depot && p.depot[0] || {}).code || '', telephone: '',
                    duree: 12, pin: '' };
                this.etape = 1; this.erreur = ''; this.apercu = null; this.feuille = 'nouveau'; this.paysOuvert = false; this.reseauxOuverts = false;
            },
            pays() { return this.cfg.pays.find((x) => x.code === this.f.pays) || { depot: [], reception: [], dial: '' } },
            choisirPays(c) { if (this.f.pays !== c) { this.f.pays = c; const p = this.pays(); this.f.methode = (p.depot[0] || {}).code || ''; this.f.telephone = '' } this.paysOuvert = false; this.reseauxOuverts = false },
            reseau() { return this.pays().depot.find((m) => m.code === this.f.methode) || null },
            periode(u, n) { this.f.unite = u; this.f.n = n; this.f.autre = false },
            autreMois(d) { this.f.unite = 'mois'; this.f.autre = true; this.f.n = Math.min(12, Math.max(1, (this.f.unite === 'mois' ? this.f.n : 1) + d)) },
            montant() { const n = parseInt(String(this.f.montant).replace(/\D/g, ''), 10); return isNaN(n) ? 0 : n },
            peutContinuer() {
                if (this.etape === 1) { return this.montant() >= this.cfg.min && this.montant() <= this.cfg.max }
                if (this.etape === 2) { return this.f.pays && this.f.methode && String(this.f.telephone).replace(/\D/g, '').length >= 8 }
                if (this.etape === 3) { return !! this.f.duree }
                return this.f.pin.length === 6;
            },
            /* « Le même numéro » : possible si le réseau qui paie peut aussi recevoir. */
            donnees() {
                return { pays: this.f.pays, methode: this.f.methode, telephone: this.f.telephone, unite: this.f.unite, n: this.f.n, montant: this.montant(),
                    duree: this.f.duree };
            },
            async suivant() {
                if (!this.peutContinuer() || this.envoi) { return }
                this.erreur = '';
                if (this.etape < 3) { this.etape++; return }
                if (this.etape === 3) {
                    this.envoi = true;
                    try { this.apercu = (await envoyer(this.cfg.routes.devis, this.donnees())).apercu; this.etape = 4 } catch (e) { this.erreur = e.message }
                    this.envoi = false;
                    return;
                }
                this.envoi = true;
                try {
                    const j = await envoyer(this.cfg.routes.creer, Object.assign(this.donnees(), { pin: this.f.pin }));
                    this.coffres = j.coffres; this.feuille = null;
                    window.toast && window.toast('Coffre ouvert : validez le premier dépôt sur votre téléphone.', 'ok');
                } catch (e) { this.erreur = e.message; if (e.pin) { this.f.pin = '' } }
                this.envoi = false;
            },
            precedent() { if (this.etape === 1) { this.feuille = null; return } this.erreur = ''; this.etape-- },

            // ------------------------------------------------ un coffre
            voir(c) { this.choisi = c; this.arret = false; this.feuille = 'detail' },
            async arreter() {
                if (!this.arret) { this.arret = true; return }
                try { this.coffres = (await envoyer(this.cfg.routes.arreter.replace('00000000-0000-0000-0000-000000000000', this.choisi.jeton), {})).coffres; this.choisi = this.coffres.find((c) => c.jeton === this.choisi.jeton) || null; this.arret = false }
                catch (e) { window.toast && window.toast(e.message, 'erreur') }
            },
            async reprendre() {
                try { this.coffres = (await envoyer(this.cfg.routes.reprendre.replace('00000000-0000-0000-0000-000000000000', this.choisi.jeton), {})).coffres; this.choisi = this.coffres.find((c) => c.jeton === this.choisi.jeton) || null }
                catch (e) { window.toast && window.toast(e.message, 'erreur') }
            },
        };
    };
</script>

<div x-data="coffreVue(@js($coffreCfg))">
    {{-- Ce qu'il y a dans les coffres --}}
    <div class="rounded-[1.75rem] bg-ink p-5 text-brand-50">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-500 text-white"><x-fin name="safety-box-11435480" class="h-5 w-5" /></span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-[0.7273rem] text-brand-50/55">Dans vos coffres</p>
                <p class="truncate leading-tight tracking-tight" style="font-size: 1.8182rem" x-text="argent(total())"></p>
            </div>
        </div>
        <p class="mt-2 truncate text-[0.7273rem] text-brand-50/55" x-text="enCours() ? enCours() + ' coffre' + (enCours() > 1 ? 's' : '') + ' en cours · bloqué jusqu’à sa date' : 'De l’argent mis de côté, bloqué jusqu’à la date que vous choisissez.'"></p>
        <button type="button" x-on:click="ouvrir()" class="mt-4 w-full whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Nouveau coffre</button>
    </div>

    {{-- Les coffres --}}
    <div class="mt-3 space-y-2">
        <template x-for="c in coffres" :key="c.jeton">
            <button type="button" x-on:click="voir(c)" class="block w-full rounded-3xl bg-white px-4 py-3 text-left ring-1 ring-ink/10 transition hover:ring-ink/25">
                <span class="flex items-center gap-3">
                    <img x-bind:src="c.logo" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm" x-text="argent(c.montant) + ' ' + c.periode"></span>
                        <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50" x-text="'Ouverture le ' + c.fin"></span>
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="block whitespace-nowrap text-sm" x-text="argent(c.verseNet !== null ? c.verseNet : c.solde)"></span>
                        <span class="mt-0.5 block whitespace-nowrap text-[0.6667rem]" x-bind:class="couleurStatut(c.statut)" x-text="libelleStatut(c.statut)"></span>
                    </span>
                </span>
                <span class="mt-2.5 block h-1.5 overflow-hidden rounded-full bg-ink/5"><span class="block h-full rounded-full bg-brand-500" x-bind:style="{ width: c.progres + '%' }"></span></span>
            </button>
        </template>
        <p x-show="!coffres.length" class="px-2 py-6 text-center text-[0.7879rem] leading-relaxed text-ink/50">
            Choisissez un montant et tous les combien : à chaque échéance, une demande de paiement arrive sur votre Mobile Money. L’argent reste bloqué jusqu’à la date choisie.
        </p>
    </div>

    {{-- ===== Nouveau coffre, pas à pas ===== --}}
    <div x-show="feuille === 'nouveau'" x-cloak class="fixed inset-0 z-[110]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" style="max-height: 70vh" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="safety-box-11435480" class="h-5 w-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base leading-tight" x-text="['Tous les combien ?', 'Qui paie ?', 'Combien de temps ?', 'Vérifier'][etape - 1]"></p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="'Étape ' + etape + ' sur 4'"></p>
                    </div>
                </div>

                {{-- 1. Tous les combien, et combien --}}
                <div x-show="etape === 1">
                    <div class="mt-4 grid grid-cols-4 gap-1.5">
                        <template x-for="p in periodes" :key="p[0] + p[1]">
                            <button type="button" x-on:click="periode(p[0], p[1])"
                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': !f.autre && f.unite === p[0] && f.n === p[1], 'bg-white text-ink ring-ink/10': f.autre || f.unite !== p[0] || f.n !== p[1] }"
                                    class="min-w-0 truncate rounded-full px-1.5 py-1.5 text-[0.6667rem] ring-1 transition" x-text="p[2]"></button>
                        </template>
                        <button type="button" x-on:click="f.autre ? null : (f.unite = 'mois', f.n = 4, f.autre = true)"
                                x-bind:class="{ 'bg-ink text-brand-50 ring-ink': f.autre, 'bg-white text-ink ring-ink/10': !f.autre }"
                                class="min-w-0 truncate rounded-full px-1.5 py-1.5 text-[0.6667rem] ring-1 transition">Autre</button>
                    </div>
                    <div x-show="f.autre" class="mt-2 flex items-center justify-between gap-2 rounded-full bg-white px-2 py-1.5 ring-1 ring-ink/10">
                        <button type="button" x-on:click="f.n = Math.max(1, f.n - 1)" class="grid h-8 w-8 place-items-center rounded-full bg-ink/5 text-lg">−</button>
                        <span class="text-sm" x-text="'Tous les ' + f.n + ' mois'"></span>
                        <button type="button" x-on:click="f.n = Math.min(12, f.n + 1)" class="grid h-8 w-8 place-items-center rounded-full bg-ink/5 text-lg">+</button>
                    </div>
                    <p class="mt-4 text-[0.6667rem] text-ink/55">À chaque dépôt</p>
                    <div class="mt-1.5 flex items-center gap-2 rounded-full bg-white px-4 py-2 ring-1 ring-ink/15">
                        <input type="text" inputmode="numeric" x-model="f.montant" x-on:input="f.montant = montant() ? nb(montant()) : ''" placeholder="500" class="w-full min-w-0 bg-transparent text-lg outline-none">
                        <span class="shrink-0 text-sm text-ink/50">F</span>
                    </div>
                    <div class="mt-2 flex gap-1.5">
                        <template x-for="v in [500, 1000, 2000, 5000]" :key="v">
                            <button type="button" x-on:click="f.montant = nb(v)" class="min-w-0 flex-1 whitespace-nowrap rounded-full bg-white px-2 py-1.5 text-[0.6667rem] ring-1 ring-ink/10" x-text="nb(v)"></button>
                        </template>
                    </div>
                </div>

                {{-- 2. Le pays, le réseau et le numéro qui paient : comme sur la page de paiement des liens (20 oct. 2026) :
                     le pays en liste déroulante, puis le réseau (logo) et le numéro sur UNE ligne. --}}
                <div x-show="etape === 2">
                    <div class="mt-4" x-on:click.outside="paysOuvert = false">
                        <button type="button" x-on:click="paysOuvert = !paysOuvert; reseauxOuverts = false"
                                class="flex w-full items-center gap-3 rounded-full bg-white py-2 pl-4 pr-4 text-left ring-1 ring-ink/15 transition hover:ring-ink/30">
                            <img x-show="f.pays" x-bind:src="pays().drapeau || ''" alt="" class="h-6 w-6 shrink-0 object-contain">
                            <span class="min-w-0 flex-1 truncate text-sm" x-bind:class="{ 'text-ink/45': !f.pays }" x-text="f.pays ? pays().nom : 'Choisissez le pays'"></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: paysOuvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <div x-show="paysOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                            <template x-for="c in cfg.pays" :key="c.code">
                                <button type="button" x-on:click="choisirPays(c.code)" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': f.pays === c.code }">
                                    <img x-bind:src="c.drapeau" alt="" class="h-6 w-6 shrink-0 object-contain">
                                    <span class="min-w-0 flex-1 truncate text-sm" x-text="c.nom"></span>
                                    <span class="shrink-0 text-[0.7273rem] text-brand-50/50" x-text="c.dial"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Le réseau (logo, le toucher ouvre la liste) puis l'indicatif et le numéro --}}
                    <div x-show="f.pays && !paysOuvert" x-cloak class="mt-2 flex items-center gap-2 rounded-full bg-white py-1.5 pl-1.5 pr-4 ring-1 ring-ink/15">
                        <button type="button" x-on:click="reseauxOuverts = !reseauxOuverts" class="flex shrink-0 items-center gap-1 rounded-full bg-brand-50 py-1 pl-1 pr-2 transition hover:bg-ink/5" x-bind:aria-label="reseau() ? reseau().nom : 'Choisir le réseau'">
                            <img x-show="reseau()" x-bind:src="reseau() ? reseau().logo : ''" alt="" class="h-7 w-7 rounded-full bg-white object-contain">
                            <span x-show="!reseau()" class="px-1.5 text-[0.7273rem] text-ink/60">Réseau</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5 text-ink/50 transition" x-bind:style="{ transform: reseauxOuverts ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <span class="shrink-0 text-sm text-ink/50" x-text="pays().dial"></span>
                        <input type="tel" inputmode="tel" x-model="f.telephone" maxlength="20" placeholder="Le numéro qui paie" class="min-w-0 flex-1 bg-transparent py-1.5 text-sm outline-none">
                    </div>
                    <div x-show="reseauxOuverts && f.pays && !paysOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                        <template x-for="m in pays().depot" :key="m.code">
                            <button type="button" x-on:click="f.methode = m.code; reseauxOuverts = false" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': f.methode === m.code }">
                                <img x-bind:src="m.logo" alt="" class="h-7 w-7 shrink-0 rounded-full bg-white object-contain">
                                <span class="min-w-0 flex-1 truncate text-sm" x-text="m.nom"></span>
                            </button>
                        </template>
                    </div>
                    <p class="mt-2 text-[0.6667rem] leading-relaxed text-ink/45">À chaque échéance, une demande de paiement arrive sur ce numéro : validez-la pour déposer.</p>
                </div>

                {{-- 3. Combien de temps (l'argent revient sur le numéro qui paie) --}}
                <div x-show="etape === 3">
                    <p class="mt-4 text-[0.6667rem] text-ink/55">Bloqué pendant</p>
                    <div class="mt-1.5 grid grid-cols-4 gap-1.5">
                        <template x-for="m in cfg.durees" :key="m">
                            <button type="button" x-on:click="f.duree = m"
                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': f.duree === m, 'bg-white text-ink ring-ink/10': f.duree !== m }"
                                    class="min-w-0 truncate rounded-full px-1.5 py-1.5 text-[0.6667rem] ring-1 transition" x-text="dureeLibelle(m)"></button>
                        </template>
                    </div>
                    <p class="mt-3 text-[0.6667rem] leading-relaxed text-ink/45" x-text="'À la fin, l’argent revient sur le numéro qui paie (' + pays().dial + ' ' + f.telephone + ').'"></p>
                </div>

                {{-- 4. Vérifier, puis le Tchin PIN --}}
                <div x-show="etape === 4 && apercu">
                    <div class="mt-4 space-y-1.5 rounded-3xl bg-white px-4 py-3 text-[0.7879rem] ring-1 ring-ink/10">
                        <div class="flex justify-between gap-3"><span class="text-ink/55">Chaque dépôt</span><span class="truncate" x-text="apercu ? nb(montant()) + ' F ' + apercu.periode : ''"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="apercu ? 'Frais (' + String(apercu.taux).replace('.', ',') + ' %)' : ''"></span><span x-text="apercu ? '− ' + nb(apercu.frais) + ' F' : ''"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-ink/55">Au coffre à chaque fois</span><span x-text="apercu ? nb(apercu.net) + ' F' : ''"></span></div>
                        <div class="flex justify-between gap-3 border-t border-ink/10 pt-1.5"><span class="text-ink/55">Ouverture</span><span class="truncate" x-text="apercu ? apercu.fin : ''"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="apercu ? apercu.nombre + ' dépôts, tous faits' : ''"></span><span x-text="apercu ? argent(apercu.total) : ''"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="apercu && apercu.credite ? 'Sur votre solde Tchin' : 'Versés à la fin (− ' + (apercu ? String(apercu.tauxVersement).replace('.', ',') : '') + ' %)'"></span><span class="text-brand-500" x-text="apercu ? argent(apercu.recu) : ''"></span></div>
                    </div>
                    <template x-if="cfg.pin">
                        <div>
                            <p class="mt-3 text-[0.6667rem] text-ink/55">Votre Tchin PIN</p>
                            <input type="password" inputmode="numeric" maxlength="6" autocomplete="off" x-model="f.pin" x-on:input="f.pin = f.pin.replace(/\D/g, '').slice(0, 6)"
                                   class="mt-1.5 w-full rounded-full bg-white px-4 py-2 text-center text-lg tracking-[0.5em] ring-1 ring-ink/15 outline-none">
                        </div>
                    </template>
                    <p x-show="!cfg.pin" class="mt-3 rounded-2xl bg-ink/5 px-4 py-2.5 text-[0.7273rem] text-ink/65">Créez d’abord votre Tchin PIN dans Paramètres › Sécurité.</p>
                </div>

                <p x-show="erreur" class="mt-3 text-xs text-red-600" x-text="erreur"></p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" x-on:click="precedent()" class="whitespace-nowrap rounded-full bg-white py-2.5 text-[0.7879rem] ring-1 ring-ink/10" x-text="etape === 1 ? 'Fermer' : 'Retour'"></button>
                    <button type="button" x-on:click="suivant()" x-bind:disabled="!peutContinuer() || envoi || (etape === 4 && !cfg.pin)"
                            class="whitespace-nowrap rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal disabled:opacity-40"
                            x-text="envoi ? 'Un instant…' : (etape === 4 ? 'Ouvrir le coffre' : 'Continuer')"></button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Un coffre ===== --}}
    <div x-show="feuille === 'detail' && choisi" x-cloak class="fixed inset-0 z-[110]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" style="max-height: 70vh" x-on:click.stop>
                <template x-if="choisi">
                    <div>
                        <div class="flex items-center gap-3">
                            <img x-bind:src="choisi.logo" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-base leading-tight" x-text="argent(choisi.montant) + ' ' + choisi.periode"></p>
                                <p class="mt-0.5 truncate text-[0.7273rem]" x-bind:class="couleurStatut(choisi.statut)" x-text="libelleStatut(choisi.statut)"></p>
                            </div>
                        </div>
                        <div class="mt-4 rounded-3xl bg-white px-4 py-3 ring-1 ring-ink/10">
                            <p class="text-[0.6667rem] text-ink/50" x-text="choisi.verseNet !== null ? 'Restitué' : 'Dans ce coffre'"></p>
                            <p class="mt-0.5 truncate leading-tight tracking-tight" style="font-size: 1.6364rem" x-text="argent(choisi.verseNet !== null ? choisi.verseNet : choisi.solde)"></p>
                            <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-ink/5"><span class="block h-full rounded-full bg-brand-500" x-bind:style="{ width: choisi.progres + '%' }"></span></span>
                            <p class="mt-1.5 truncate text-[0.6667rem] text-ink/50" x-text="'Ouverture le ' + choisi.fin + ' · ' + choisi.deposes + ' dépôt' + (choisi.deposes > 1 ? 's' : '') + (choisi.manques ? ' · ' + choisi.manques + ' manqué' + (choisi.manques > 1 ? 's' : '') : '')"></p>
                        </div>
                        <p x-show="choisi.prochaine" class="mt-2 truncate px-1 text-[0.7273rem] text-ink/60" x-text="'Prochain dépôt : ' + choisi.prochaine + ' sur le ' + choisi.telephone"></p>
                        <p class="mt-1 truncate px-1 text-[0.7273rem] text-ink/60" x-text="'À la fin : ' + choisi.versReseau + ' · ' + choisi.versTel"></p>
                        <div class="mt-2 space-y-1 px-1">
                            <template x-for="(h, i) in choisi.historique.slice(0, 4)" :key="i">
                                <div class="flex items-center justify-between gap-3 text-[0.7273rem]">
                                    <span class="text-ink/50" x-text="h.quand"></span>
                                    <span x-bind:class="{ 'text-green-700': h.statut === 'paye', 'text-ink/40': h.statut === 'manque', 'text-amber-600': h.statut === 'demande' }"
                                          x-text="h.statut === 'paye' ? '+' + argent(h.net) : (h.statut === 'manque' ? 'Manqué' : 'En attente de validation')"></span>
                                </div>
                            </template>
                        </div>
                        <button type="button" x-show="['actif', 'pause'].includes(choisi.statut)" x-on:click="arreter()"
                                x-bind:class="{ 'bg-red-600 text-white ring-transparent': arret, 'bg-white text-red-600 ring-ink/10': !arret }"
                                class="mt-4 w-full whitespace-nowrap rounded-full py-2.5 text-[0.7879rem] ring-1 transition"
                                x-text="arret ? 'Confirmer : plus de dépôts' : 'Arrêter les dépôts'"></button>
                        <button type="button" x-show="choisi.statut === 'pause'" x-on:click="reprendre()" class="mt-2 w-full whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white">Reprendre les dépôts</button>
                        <button type="button" x-on:click="feuille = null" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
