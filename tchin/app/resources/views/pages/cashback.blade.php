@php
    /*
     * Cashback (refait le 17 oct. 2026, 2e version). La carte cadeau (les « Tchin » ; 1 000 Tchin
     * = 10 F) et sa conversion en argent ; les cartes à gratter en pile verticale, comme les applis de rencontre (on
     * glisse pour voir la suivante) ; on touche une carte, elle s'ouvre dans une feuille où on la
     * gratte. Les cartes portent le motif de Tchin (images/marque/tchin_carte_tuile.svg).
     * Page de téléphone ; sur ordinateur large, elle s'ouvre dans l'écran de droite.
     */
    $parF = \App\Services\Cashbacks::TCHIN_PAR_FCFA;
    $minF = \App\Services\Cashbacks::MINIMUM_FCFA;
    $fmt = fn ($n) => number_format((int) $n, 0, ',', "\u{202F}");
    $pct = rtrim(rtrim(number_format($taux * 100, 2, ',', ''), '0'), ',');
    $tuile = asset('images/marque/tchin_carte_tuile.svg');
    $cartes = $aGratter->map(fn ($c) => ['id' => $c->id, 'tchin' => (int) $c->tchin, 'libelle' => $c->libelle ?: 'Cashback'])->values();
    $cfg = [
        'solde' => (int) $solde, 'parF' => $parF, 'minF' => $minF, 'pays' => $pays, 'paysCompte' => $paysCompte,
        'route' => url('/cashback'), 'convertir' => route('cashback.convertir'), 'cartes' => $cartes, 'tuile' => $tuile,
    ];
    // Le fond des cartes : orange, et le motif de Tchin.
    $fondCarte = "background: url('".$tuile."') 0 0 / 34% auto repeat, linear-gradient(135deg, #E67A1E, #F2A949)";
@endphp

<x-layouts.app title="Cashback">
<div class="mx-auto w-full max-w-md pb-4" x-data="pageCashback(@js($cfg))">

    <div class="flex items-center justify-between gap-3">
        <h1 class="text-[1.0909rem] lg:text-xl">Cashback</h1>
        <button type="button" x-on:click="feuille = 'regles'" class="flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white px-3 py-1.5 text-[0.6667rem] ring-1 ring-ink/10 transition hover:ring-ink/30">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01" stroke-linecap="round"/></svg>
            Comment ça marche
        </button>
    </div>

    {{-- La carte cadeau : le solde, sa valeur, la jauge jusqu'aux 500 F, puis « Convertir ». --}}
    <div class="relative mt-4 overflow-hidden rounded-4xl bg-ink p-[1.2121rem] text-brand-50 shadow-card">
        <div class="flex items-center justify-between gap-3">
            <span class="text-[0.7273rem] text-brand-50/60">Carte cadeau</span>
            <img src="{{ asset('images/marque/tchin_qr_rond.svg') }}" alt="Tchin" class="h-[1.6970rem] w-[1.6970rem] rounded-full">
        </div>
        <p style="margin-top: 1.2121rem" class="flex items-baseline gap-[0.3636rem] leading-none">
            <span class="text-[2.4242rem] tracking-tight" x-text="fmt(solde)">{{ $fmt($solde) }}</span>
            <span class="text-[0.9697rem] text-brand-300">Tchin</span>
        </p>
        <p style="margin-top: .4848rem" class="text-[0.7273rem] text-brand-50/55" x-text="'≈ ' + window.tchinArgent(enF(solde)) + ' · 1 000 Tchin = 10 F'"></p>
        <div style="margin-top: 1.0909rem">
            <div class="overflow-hidden rounded-full bg-white/10" style="height: .3636rem">
                <div class="h-full rounded-full bg-brand-500 transition-all duration-500" x-bind:style="{ width: jauge() + '%' }"></div>
            </div>
            <div class="mt-[0.6061rem] flex items-center justify-between gap-3">
                <span class="min-w-0 truncate text-[0.6667rem] text-brand-50/60"
                      x-text="peutConvertir() ? 'Jusqu’à ' + window.tchinArgent(enF(solde)) : 'Encore ' + fmt(cfg.minF * cfg.parF - solde) + ' Tchin'"></span>
                <button type="button" x-on:click="ouvrirConversion()" x-bind:disabled="!peutConvertir()"
                        x-bind:class="{ 'bg-brand-500 text-white hover:bg-brand-300 hover:text-ink': peutConvertir(), 'bg-white/10 text-brand-50/40': !peutConvertir() }"
                        class="shrink-0 whitespace-nowrap rounded-full text-[0.7273rem] transition-colors" style="padding: .4242rem .8485rem">Convertir en argent</button>
            </div>
        </div>
    </div>

    {{-- Les cartes à gratter : une à la fois, on glisse pour la suivante ; on touche pour gratter. --}}
    <div class="mt-6 flex items-center justify-between gap-3">
        <h2 class="text-[0.9091rem]">Cartes à gratter <span class="text-ink/45" x-show="cartes.length" x-text="'(' + cartes.length + ')'"></span></h2>
        <span x-show="cartes.length > 1" class="whitespace-nowrap text-[0.6667rem] text-ink/45">Glissez · touchez pour gratter</span>
    </div>
    {{-- La pile : cartes verticales l'une sur l'autre. On fait glisser celle du dessus (à gauche
         ou à droite) pour passer à la suivante ; on la touche pour l'ouvrir et la gratter. --}}
    <div x-show="cartes.length" class="relative mx-auto mt-5" style="width: 78%; aspect-ratio: .68" x-ref="pile">
        <template x-for="(c, i) in cartes.slice(0, 4)" :key="c.id">
            <div class="absolute inset-0 select-none overflow-hidden rounded-4xl text-white shadow-card"
                 x-bind:style="Object.assign(styleCarte(i), { background: fondDe(c) })"
                 x-on:pointerdown="i === 0 && debut($event)" x-on:pointermove="i === 0 && bouge($event)"
                 x-on:pointerup="i === 0 && fin($event)" x-on:pointercancel="i === 0 && annuler()"
                 style="touch-action: pan-y">
                <span class="absolute flex items-center gap-2" style="left: 8%; top: 6%">
                    <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="" class="h-[1.4545rem] w-auto">
                    <span class="text-[0.6667rem] text-white/85">Cashback</span>
                </span>
                <span class="absolute rounded-full bg-white/20 px-2.5 py-1 text-[0.6061rem]" style="right: 8%; top: 6%" x-text="position(i) + ' / ' + cartes.length"></span>
                <span class="absolute inset-x-0 top-1/2 -translate-y-1/2 px-3 text-center">
                    <span class="block text-[1.4545rem] leading-tight">Grattez-moi</span>
                    <span class="mt-1 block text-[0.6667rem] text-white/80">Touchez pour gratter</span>
                </span>
                <span class="absolute truncate text-center text-[0.6667rem] text-white/80" style="left: 8%; right: 8%; bottom: 6%" x-text="c.libelle"></span>
            </div>
        </template>
    </div>
    <div x-show="!cartes.length" x-cloak class="mt-2 rounded-4xl bg-white px-5 py-6 text-center ring-1 ring-ink/10">
        <p class="text-[0.8485rem]">Aucune carte à gratter</p>
        <p class="mt-1 text-[0.6667rem] text-ink/50">Chaque dépôt vous en donne une : {{ $pct }} % de sa valeur en Tchin.</p>
    </div>

    {{-- ===== La carte ouverte : on la gratte ici ===== --}}
    <div x-show="feuille === 'gratter'" x-cloak class="fixed inset-0 z-[110]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermerCarte()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/marque/tchin_qr_rond.svg') }}" alt="" class="h-11 w-11 shrink-0 rounded-full">
                    <div class="min-w-0 flex-1 leading-tight">
                        <h2 class="truncate text-base" x-text="decouverte ? 'Bravo !' : 'Grattez la carte'"></h2>
                        <p class="truncate text-[0.6667rem] text-ink/50" x-text="carte ? carte.libelle : ''"></p>
                    </div>
                </div>
                <div class="relative mx-auto mt-4 overflow-hidden rounded-4xl bg-ink text-brand-50" style="width: 64%; aspect-ratio: .68">
                    <div class="absolute inset-0 flex flex-col items-center justify-center px-3 text-center">
                        <span class="text-[0.7273rem] text-brand-50/55">Vous gagnez</span>
                        <span class="mt-1 flex items-baseline gap-1.5 leading-none">
                            <span class="text-[2.4242rem] tracking-tight text-brand-300" x-text="carte ? fmt(carte.tchin) : ''"></span>
                            <span class="text-[0.8485rem]">Tchin</span>
                        </span>
                        <span class="mt-1.5 text-[0.7273rem] text-brand-50/60" x-text="carte ? '≈ ' + window.tchinArgent(enF(carte.tchin)) : ''"></span>
                    </div>
                    <canvas x-ref="toile" class="absolute inset-0 h-full w-full touch-none" aria-label="Carte à gratter"></canvas>
                </div>
                <p class="mt-3 text-center text-[0.6667rem] text-ink/45" x-text="decouverte ? 'Ajoutés à votre carte cadeau.' : 'Grattez du doigt pour découvrir vos Tchin.'"></p>
                <button type="button" x-on:click="fermerCarte()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- ===== La conversion en argent : le pays, le montant, sans frais ===== --}}
    <div x-show="feuille === 'convertir'" x-cloak class="fixed inset-0 z-[110]" x-on:keydown.escape.window="fermerFeuille()">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermerFeuille()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-brand-500 text-white">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path d="M7 7h11l-3-3M17 17H6l3 3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <h2 class="min-w-0 truncate text-lg">Convertir en argent</h2>
                </div>
                <p class="mt-4 text-[0.6667rem] text-ink/55">Sur quel solde ?</p>
                <div class="mt-1.5 grid gap-1.5" x-bind:class="{ 'grid-cols-3': cfg.pays.length >= 3, 'grid-cols-2': cfg.pays.length === 2, 'grid-cols-1': cfg.pays.length < 2 }">
                    <template x-for="p in cfg.pays" :key="p.code">
                        <button type="button" x-on:click="pays = p.code"
                                x-bind:class="{ 'bg-ink text-brand-50 ring-ink': pays === p.code, 'bg-white text-ink ring-ink/10 hover:ring-ink/30': pays !== p.code }"
                                class="flex min-w-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-full px-2 py-2 text-[0.7273rem] ring-1 transition">
                            <img x-bind:src="p.drapeau" alt="" class="h-[0.8485rem] w-[1.2121rem] shrink-0 rounded-[0.1212rem] object-cover">
                            <span class="truncate" x-text="p.court || p.nom"></span>
                        </button>
                    </template>
                </div>
                <p class="mt-4 text-[0.6667rem] text-ink/55">Combien ?</p>
                <div class="mt-1.5 flex items-center gap-2 rounded-full bg-white px-4 py-2 ring-1"
                     x-bind:class="{ 'ring-red-400': montantErreur(), 'ring-ink/15': !montantErreur() }">
                    <input type="text" inputmode="numeric" x-model="montant" class="w-full min-w-0 bg-transparent text-lg outline-none" placeholder="500">
                    <span class="shrink-0 text-sm text-ink/50">F</span>
                </div>
                <div class="mt-2 flex gap-1.5">
                    <template x-for="v in raccourcis()" :key="v">
                        <button type="button" x-on:click="montant = String(v)" x-text="v === enF(solde) ? 'Tout (' + fmt(v) + ' F)' : fmt(v) + ' F'"
                                class="whitespace-nowrap rounded-full bg-white px-3 py-1.5 text-[0.6667rem] ring-1 ring-ink/10 transition hover:ring-ink/30"></button>
                    </template>
                </div>
                <div class="mt-4 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                    <div class="flex justify-between gap-3"><span class="text-ink/55">Tchin utilisés</span><span x-text="fmt(nombre() * cfg.parF)"></span></div>
                    <div class="flex justify-between gap-3"><span class="text-ink/55">Frais</span><span class="text-green-700">0 F</span></div>
                    <div class="flex justify-between gap-3 border-t border-ink/10 pt-1.5"><span x-text="'Sur votre solde ' + nomPays()"></span><span class="text-brand-500" x-text="fmt(nombre()) + ' F'"></span></div>
                </div>
                <p x-show="montantErreur()" x-cloak class="mt-2 text-xs text-red-600" x-text="montantErreur()"></p>
                <button type="button" x-on:click="convertir()" x-bind:disabled="envoi || !!montantErreur() || !nombre()"
                        class="mt-5 w-full whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink disabled:opacity-50"
                        x-text="envoi ? 'Un instant…' : 'Convertir ' + (nombre() ? fmt(nombre()) + ' F' : '')"></button>
                <button type="button" x-on:click="fermerFeuille()" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- ===== Comment ça marche ===== --}}
    <div x-show="feuille === 'regles'" x-cloak class="fixed inset-0 z-[110]" x-on:keydown.escape.window="fermerFeuille()">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermerFeuille()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/marque/tchin_qr_rond.svg') }}" alt="" class="h-12 w-12 shrink-0 rounded-full">
                    <h2 class="min-w-0 truncate text-lg">Le cashback Tchin</h2>
                </div>
                <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink/65">
                    <li><span class="text-ink">Chaque dépôt</span> (Mobile Money ou crypto) vous donne une carte à gratter : {{ $pct }} % de sa valeur, en Tchin.</li>
                    <li><span class="text-ink">1 000 Tchin = 10 F.</span> Grattez la carte : les Tchin arrivent sur votre carte cadeau.</li>
                    <li><span class="text-ink">À partir de {{ $fmt($minF) }} F</span> ({{ $fmt($minF * $parF) }} Tchin), convertissez-les en argent, sur le solde du pays de votre choix.</li>
                    <li><span class="text-ink">Sans frais :</span> vous recevez exactement le montant converti.</li>
                </ul>
                <button type="button" x-on:click="fermerFeuille()" class="mt-6 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.pageCashback = function (cfg) {
        // Hors de l'état d'Alpine : l'image du motif (chargée une fois).
        const prive = { motif: null };
        const motif = new Image();
        motif.onload = () => { prive.motif = motif };
        motif.src = cfg.tuile;

        return {
            cfg: cfg, solde: cfg.solde, feuille: null, cartes: cfg.cartes, decalage: 0,
            // Le geste sur la carte du dessus : départ, déplacement (en % de la largeur), en cours, envol.
            tir: { x0: 0, y0: 0, dx: 0, dy: 0, actif: false, vol: false },
            carte: null, decouverte: false, gratte: false,
            pays: cfg.pays.length ? ((cfg.pays.find((p) => p.code === cfg.paysCompte) || cfg.pays[0]).code) : '',
            montant: '', envoi: false,
            fmt(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n || 0) },
            enF(t) { return Math.floor((t || 0) / cfg.parF) },
            peutConvertir() { return this.enF(this.solde) >= cfg.minF && cfg.pays.length > 0 },
            jauge() { return Math.min(100, Math.round(this.solde / (cfg.minF * cfg.parF) * 100)) },
            nombre() { const n = parseInt(String(this.montant).replace(/\D/g, ''), 10); return isFinite(n) ? n : 0 },
            nomPays() { const p = cfg.pays.find((x) => x.code === this.pays); return p ? p.nom : '' },
            montantErreur() {
                const n = this.nombre();
                if (!String(this.montant).trim()) { return '' }
                if (n < cfg.minF) { return 'Au moins ' + this.fmt(cfg.minF) + ' F.' }
                if (n > this.enF(this.solde)) { return 'Vous avez ' + this.fmt(this.enF(this.solde)) + ' F au plus.' }
                return '';
            },
            raccourcis() {
                const max = this.enF(this.solde);
                return [...new Set([cfg.minF, 1000, 5000, max].filter((v) => v >= cfg.minF && v <= max))].sort((a, b) => a - b).slice(-3);
            },
            /* Chaque carte sa couleur (17 oct. 2026), toujours la même pour une carte : orange Tchin,
               nuit, bleu, vert, violet, rouge ; le motif de Tchin par-dessus. */
            teintes: [['#E67A1E', '#F2A949'], ['#171310', '#3A1C0A'], ['#1D4ED8', '#3B82F6'], ['#047857', '#10B981'], ['#6D28D9', '#A78BFA'], ['#BE123C', '#F43F5E']],
            couleursDe(c) { return this.teintes[(c && c.id ? c.id : 0) % this.teintes.length] },
            fondDe(c) { const t = this.couleursDe(c); return "url('" + cfg.tuile + "') 0 0 / 46% auto repeat, linear-gradient(160deg, " + t[0] + ', ' + t[1] + ')' },
            /* La position affichée (« 2 / 6 ») : la pile tourne quand on glisse. */
            position(i) { return ((this.decalage + i) % this.cartes.length) + 1 },
            /* Chaque carte : celle du dessus suit le doigt (et penche) ; les suivantes, un peu plus
               bas et plus petites. Tout en pourcentages. */
            styleCarte(i) {
                if (i === 0) {
                    return {
                        zIndex: 30,
                        transform: 'translate(' + this.tir.dx + '%, ' + this.tir.dy + '%) rotate(' + (this.tir.dx / 8) + 'deg)',
                        transition: this.tir.actif ? 'none' : 'transform .28s ease',
                        cursor: 'grab',
                    };
                }
                // Les suivantes, en éventail : une penche à gauche, une à droite, une presque droite.
                const pose = [null, [-7, -5, 1.5], [6, 5, 3], [-2.5, 0, 4.5]][i] || [0, 0, 5];
                return { zIndex: 30 - i, transform: 'translate(' + pose[1] + '%, ' + pose[2] + '%) rotate(' + pose[0] + 'deg) scale(' + (1 - i * 0.025) + ')', transition: 'transform .28s ease', filter: 'brightness(' + (0.9 - i * 0.04) + ')' };
            },
            debut(e) {
                if (this.tir.vol) { return }
                this.tir = { x0: e.clientX, y0: e.clientY, dx: 0, dy: 0, actif: true, vol: false, bouge: false };
                try { e.currentTarget.setPointerCapture(e.pointerId) } catch (_) {}
            },
            bouge(e) {
                if (!this.tir.actif) { return }
                const l = this.$refs.pile.clientWidth || 1;
                this.tir.dx = (e.clientX - this.tir.x0) / l * 100;
                this.tir.dy = (e.clientY - this.tir.y0) / l * 30;
                if (Math.abs(this.tir.dx) > 3) { this.tir.bouge = true }
            },
            fin() {
                if (!this.tir.actif) { return }
                this.tir.actif = false;
                // Presque pas bougé : on l'ouvre pour la gratter.
                if (!this.tir.bouge) { this.tir.dx = 0; this.tir.dy = 0; this.ouvrirCarte(this.cartes[0]); return }
                // Assez loin : elle s'envole, et passe sous la pile.
                if (Math.abs(this.tir.dx) > 28 && this.cartes.length > 1) {
                    this.tir.vol = true;
                    this.tir.dx = this.tir.dx > 0 ? 160 : -160;
                    setTimeout(() => {
                        this.cartes.push(this.cartes.shift());
                        this.decalage = (this.decalage + 1) % this.cartes.length;
                        this.tir = { x0: 0, y0: 0, dx: 0, dy: 0, actif: true, vol: false };
                        requestAnimationFrame(() => { this.tir.actif = false });
                    }, 260);
                    return;
                }
                this.tir.dx = 0; this.tir.dy = 0;
            },
            annuler() { this.tir.actif = false; this.tir.dx = 0; this.tir.dy = 0 },
            ouvrirConversion() { if (!this.peutConvertir()) { return } this.montant = String(this.enF(this.solde)); this.feuille = 'convertir' },
            fermerFeuille() { if (!this.envoi) { this.feuille = null } },
            async convertir() {
                if (this.envoi || this.montantErreur() || !this.nombre()) { return }
                this.envoi = true;
                try {
                    const r = await fetch(cfg.convertir, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ pays: this.pays, fcfa: this.nombre() }),
                    });
                    let j = {};
                    try { j = await r.json() } catch (_) {}
                    if (!r.ok || !j.ok) { throw new Error(j.message || 'La conversion n’a pas abouti. Réessayez.') }
                    this.solde = j.solde; this.envoi = false; this.feuille = null;
                    window.toast && window.toast(window.tchinArgent(j.fcfa) + ' sur votre solde ' + j.nom, 'ok');
                } catch (e) {
                    this.envoi = false;
                    window.toast && window.toast(e.message, 'erreur');
                }
            },

            /* La carte touchée s'ouvre dans la feuille : la couche orange, au motif de Tchin, à
               gratter du doigt ; au-delà de 45 % effacés, elle se découvre et ses Tchin sont crédités. */
            ouvrirCarte(c) {
                this.carte = c; this.decouverte = false; this.gratte = false; this.feuille = 'gratter';
                this.$nextTick(() => requestAnimationFrame(() => this.preparer(this.$refs.toile)));
            },
            fermerCarte() {
                if (this.decouverte && this.carte) {
                    const id = this.carte.id;
                    this.cartes = this.cartes.filter((x) => x.id !== id);
                    this.decalage = this.cartes.length ? this.decalage % this.cartes.length : 0;
                }
                this.feuille = null; this.carte = null;
            },
            preparer(toile) {
                if (!toile) { return }
                toile.style.transition = 'none'; toile.style.opacity = '1';
                const ctx = toile.getContext('2d', { willReadFrequently: true });
                const r = toile.getBoundingClientRect(), d = window.devicePixelRatio || 1;
                toile.width = Math.max(1, Math.round(r.width * d)); toile.height = Math.max(1, Math.round(r.height * d));
                const W = toile.width, H = toile.height;
                ctx.globalCompositeOperation = 'source-over';
                const g = ctx.createLinearGradient(0, 0, W, H);
                const t = this.couleursDe(this.carte);
                g.addColorStop(0, t[0]); g.addColorStop(1, t[1]);
                ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
                // Le motif de Tchin, en tuiles (un tiers de la carte chacune).
                if (prive.motif) {
                    const t = Math.round(W / 3), c = document.createElement('canvas');
                    c.width = t; c.height = t; c.getContext('2d').drawImage(prive.motif, 0, 0, t, t);
                    ctx.fillStyle = ctx.createPattern(c, 'repeat'); ctx.fillRect(0, 0, W, H);
                }
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillStyle = 'rgba(255, 255, 255, .95)'; ctx.font = Math.round(W * 0.12) + 'px Slabo, serif';
                ctx.fillText('Grattez ici', W / 2, H / 2);
                let bas = false, dernier = null, compte = 0;
                const point = (e) => { const b = toile.getBoundingClientRect(); return [(e.clientX - b.left) * W / b.width, (e.clientY - b.top) * H / b.height] };
                const effacer = (p) => {
                    ctx.globalCompositeOperation = 'destination-out';
                    ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.lineWidth = W * 0.11;
                    ctx.beginPath(); ctx.moveTo(...(dernier || p)); ctx.lineTo(...p); ctx.stroke();
                    dernier = p;
                    if (++compte % 6 === 0) { verifier() }
                };
                const verifier = () => {
                    const px = ctx.getImageData(0, 0, W, H).data;
                    let vides = 0, n = 0;
                    for (let i = 3; i < px.length; i += 64) { n++; if (px[i] < 20) { vides++ } }
                    if (vides / n > 0.45) { this.decouvrir(toile) }
                };
                toile.onpointerdown = (e) => { if (this.gratte) { return } bas = true; dernier = null; toile.setPointerCapture(e.pointerId); effacer(point(e)) };
                toile.onpointermove = (e) => { if (bas && !this.gratte) { effacer(point(e)) } };
                toile.onpointerup = toile.onpointercancel = () => { bas = false; dernier = null; if (!this.gratte) { verifier() } };
            },
            async decouvrir(toile) {
                if (this.gratte || !this.carte) { return }
                this.gratte = true;
                toile.style.transition = 'opacity .4s ease'; toile.style.opacity = '0';
                try { if (navigator.vibrate) { navigator.vibrate(30) } } catch (_) {}
                try {
                    const r = await fetch(cfg.route + '/' + this.carte.id + '/gratter', { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                    let j = {};
                    try { j = await r.json() } catch (_) {}
                    if (j.ok) { this.solde = j.solde; this.decouverte = true }
                    else { window.toast && window.toast(j.message || 'Rechargez la page pour voir vos Tchin.', 'erreur') }
                } catch (_) { window.toast && window.toast('Connexion perdue : rechargez la page.', 'erreur') }
            },
        };
    };
</script>
</x-layouts.app>
