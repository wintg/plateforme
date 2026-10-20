@php
    /*
     * Prélèvements (19 oct. 2026) : les abonnements payés avec le compte Tchin (PrelevementController).
     * En haut, les demandes de paiement des 3 prochains jours : chacune s'annule jusqu'au jour J.
     * En bas, tous les abonnements : on peut les résilier. Page de téléphone ; sur ordinateur large,
     * elle s'ouvre dans l'écran de droite.
     */
    $cfg = [
        'demandes' => $demandes, 'abonnements' => $abonnements, 'csrf' => csrf_token(),
        'annuler' => url('/prelevements/_REF_/annuler'), 'resilier' => url('/prelevements/_REF_/resilier'),
        // L'onglet ouvert (19 oct. 2026) : « Gérer mes abonnements » ouvre « abonnements ».
        'onglet' => request('onglet') === 'abonnements' ? 'abonnements' : 'demandes',
    ];
    $tchin = asset('images/marque/tchin_qr_rond.svg');
@endphp

<x-layouts.app title="Prélèvements">
<div class="mx-auto w-full max-w-md pb-4" x-data="pagePrelevements(@js($cfg))">

    <div class="flex items-center justify-between gap-3">
        <h1 class="text-[1.0909rem] lg:text-xl">Prélèvements</h1>
        <button type="button" x-on:click="feuille = 'regles'" class="flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white px-3 py-1.5 text-[0.6667rem] ring-1 ring-ink/10 transition hover:ring-ink/30">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01" stroke-linecap="round"/></svg>
            Comment ça marche
        </button>
    </div>

    {{-- Les deux onglets (19 oct. 2026, demandé). --}}
    <div class="mt-4 grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="onglet = 'demandes'" class="whitespace-nowrap rounded-full py-2 text-[0.7879rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': onglet === 'demandes', 'text-ink/60': onglet !== 'demandes' }">
            Demandes <span x-show="demandes().length" x-text="'(' + demandes().length + ')'"></span>
        </button>
        <button type="button" x-on:click="onglet = 'abonnements'" class="whitespace-nowrap rounded-full py-2 text-[0.7879rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': onglet === 'abonnements', 'text-ink/60': onglet !== 'abonnements' }">
            Abonnements <span x-show="abos.length" x-text="'(' + abos.length + ')'"></span>
        </button>
    </div>

    {{-- Les demandes de paiement : chaque échéance, 3 jours avant ; à payer ou à annuler. --}}
    <div x-show="onglet === 'demandes'">
    <div x-show="!demandes().length" class="mt-3 rounded-3xl bg-white text-[0.7273rem] text-ink/55 ring-1 ring-ink/10" style="padding: 1.0909rem">
        Aucune demande de paiement en ce moment.
    </div>
    <div class="mt-3 flex flex-col" style="gap: .6061rem">
        <template x-for="a in demandes()" :key="a.ref">
            <div class="rounded-3xl bg-ink text-brand-50 shadow-card" style="padding: 1.0909rem">
                <div class="flex items-center gap-[0.7273rem]">
                    <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center overflow-hidden rounded-full bg-brand-500 text-ink">
                        <template x-if="a.logo"><img x-bind:src="a.logo" alt="" class="h-full w-full bg-white object-cover"></template>
                        <template x-if="!a.logo"><span class="text-[0.9091rem]" x-text="initiale(a)"></span></template>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[0.8485rem]" x-text="a.nom"></p>
                        <p class="truncate text-[0.6667rem] text-brand-50/55" x-text="a.plan + ' · ' + a.rythme"></p>
                    </div>
                    <p class="shrink-0 whitespace-nowrap text-[0.9697rem]" x-text="window.tchinArgent(a.montant)"></p>
                </div>
                <p class="truncate text-[0.6667rem]" style="margin-top: .7273rem" x-bind:class="{ 'text-red-300': a.retard, 'text-brand-300': !a.retard }" x-text="quand(a) + ' · ' + a.moyen"></p>
                <div class="flex items-center gap-2" style="margin-top: .6061rem">
                    <button type="button" x-on:click="ouvrir(a, 'annuler')" class="whitespace-nowrap rounded-full bg-white/10 text-[0.7273rem] text-brand-50 transition-colors hover:bg-white/20" style="padding: .4848rem .9091rem">Annuler</button>
                    <a x-bind:href="a.payer" target="_top" class="flex-1 whitespace-nowrap rounded-full bg-brand-500 text-center text-[0.7879rem] text-ink transition-colors hover:bg-brand-300" style="padding: .4848rem .9091rem">Payer</a>
                </div>
            </div>
        </template>
    </div>

    </div>

    {{-- Tous ses abonnements chez les marchands Tchin. --}}
    <div x-show="onglet === 'abonnements'" x-cloak>
    <div x-show="!abos.length" class="mt-3 rounded-3xl bg-white text-[0.7273rem] text-ink/55 ring-1 ring-ink/10" style="padding: 1.0909rem">
        Aucun abonnement chez un marchand Tchin.
    </div>
    <div x-show="abos.length" class="mt-3 divide-y divide-ink/10 overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
        <template x-for="a in abos" :key="a.ref">
            <div class="flex items-center gap-[0.7273rem]" style="padding: .9091rem">
                <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center overflow-hidden rounded-full bg-ink text-brand-50">
                    <template x-if="a.logo"><img x-bind:src="a.logo" alt="" class="h-full w-full bg-white object-cover"></template>
                    <template x-if="!a.logo"><span class="text-[0.8485rem]" x-text="initiale(a)"></span></template>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[0.7879rem]" x-text="a.nom + ' · ' + window.tchinArgent(a.montant)"></p>
                    <p class="truncate text-[0.6061rem]" x-bind:class="{ 'text-red-600': a.retard, 'text-ink/50': !a.retard }"
                       x-text="a.retard ? 'À payer avant le ' + a.limite : (a.moyen + ' · ' + a.rythme + (a.date ? ' · le ' + a.date : ''))"></p>
                </div>
                <button type="button" x-on:click="ouvrir(a, 'resilier')"
                        class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 text-[0.6667rem] text-ink/70 transition-colors hover:bg-ink/10" style="padding: .3636rem .7273rem">Résilier</button>
            </div>
        </template>
    </div>
    </div>

    {{-- ===== Confirmer : annuler l'échéance, la reprendre, ou résilier ===== --}}
    <div x-show="feuille === 'action'" x-cloak class="fixed inset-0 z-[110]" x-on:keydown.escape.window="fermer()">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-full bg-ink text-lg text-brand-50">
                        <template x-if="choix && choix.logo"><img x-bind:src="choix.logo" alt="" class="h-full w-full bg-white object-cover"></template>
                        <template x-if="!(choix && choix.logo)"><span x-text="initiale(choix)"></span></template>
                    </span>
                    <h2 class="min-w-0 truncate text-lg" x-text="titre()"></h2>
                </div>
                <p class="mt-4 text-sm leading-relaxed text-ink/65" x-text="texte()"></p>
                <p x-show="erreur" x-cloak class="mt-3 text-[0.7273rem] text-red-600" x-text="erreur"></p>
                <div class="mt-6 flex gap-2">
                    <button type="button" x-on:click="fermer()" class="flex-1 whitespace-nowrap rounded-full bg-white py-2.5 text-[0.7879rem] ring-1 ring-ink/10 transition hover:ring-ink/30">Fermer</button>
                    <button type="button" x-on:click="valider()" x-bind:disabled="envoi"
                            x-bind:class="{ 'bg-red-600 hover:bg-red-700': action === 'resilier', 'bg-ink hover:bg-coal': action !== 'resilier', 'opacity-60': envoi }"
                            class="flex-1 whitespace-nowrap rounded-full py-2.5 text-[0.7879rem] text-brand-50 transition-colors" x-text="bouton()"></button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Comment ça marche ===== --}}
    <div x-show="feuille === 'regles'" x-cloak class="fixed inset-0 z-[110]" x-on:keydown.escape.window="fermer()">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <img src="{{ $tchin }}" alt="" class="h-12 w-12 shrink-0 rounded-full">
                    <h2 class="min-w-0 truncate text-lg">Les prélèvements</h2>
                </div>
                <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink/65">
                    <li><span class="text-ink">3 jours avant</span> chaque échéance, la demande de paiement arrive ici : payez-la avec le moyen choisi chez le marchand.</li>
                    <li><span class="text-ink">Mobile Money :</span> le jour J, la demande arrive aussi sur votre téléphone ; validez-la avec votre code secret.</li>
                    <li><span class="text-ink">Annuler</span> saute cette échéance ; l'abonnement continue.</li>
                    <li><span class="text-ink">Pas payé 3 jours après</span> l'échéance : l'abonnement s'arrête. <span class="text-ink">Résilier</span> l'arrête tout de suite.</li>
                </ul>
                <button type="button" x-on:click="fermer()" class="mt-6 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.pagePrelevements = function (cfg) {
        return {
            abos: cfg.abonnements, refsDemandes: cfg.demandes.map(d => d.ref), onglet: cfg.onglet,
            feuille: null, choix: null, action: null, envoi: false, erreur: '',
            demandes() { return this.abos.filter(a => this.refsDemandes.includes(a.ref)) },
            fmt(n) { return new Intl.NumberFormat('fr-FR').format(n || 0) },
            initiale(a) { return ((a && a.nom) || '?').charAt(0).toUpperCase() },
            quand(a) {
                if (a.retard) { return 'À payer avant le ' + a.limite }
                return (a.jours === 0 ? 'Aujourd’hui' : a.jours === 1 ? 'Demain' : 'Dans ' + a.jours + ' jours') + ' · ' + a.date;
            },
            ouvrir(a, action) { this.choix = a; this.action = action; this.erreur = ''; this.feuille = 'action' },
            fermer() { if (!this.envoi) { this.feuille = null } },
            titre() { return ({ annuler: 'Annuler l’échéance', resilier: 'Résilier' })[this.action] || '' },
            bouton() { return this.envoi ? '…' : ({ annuler: 'Annuler l’échéance', resilier: 'Résilier' })[this.action] || '' },
            texte() {
                const a = this.choix;
                if (!a) { return '' }
                const m = window.tchinArgent(a.montant);
                if (this.action === 'annuler') { return 'Pas de paiement de ' + m + ' pour ' + a.nom + ' cette fois. L’abonnement continue à l’échéance suivante.' }
                return 'Plus aucune demande pour ' + a.nom + ' (' + a.plan + '). Le marchand en est averti.';
            },
            async valider() {
                const a = this.choix;
                if (!a || this.envoi) { return }
                this.envoi = true; this.erreur = '';
                const url = (this.action === 'resilier' ? cfg.resilier : cfg.annuler).replace('_REF_', encodeURIComponent(a.ref));
                try {
                    const r = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                        body: JSON.stringify({}) });
                    const j = await r.json().catch(() => ({}));
                    if (!r.ok || !j.ok) { this.erreur = j.message || 'Impossible pour le moment.'; this.envoi = false; return }
                    if (this.action === 'resilier') { this.abos = this.abos.filter(x => x.ref !== a.ref) } else { this.refsDemandes = this.refsDemandes.filter((r) => r !== a.ref) }
                    this.envoi = false; this.feuille = null;
                    if (window.toast) { window.toast(({ annuler: 'Échéance annulée', resilier: 'Abonnement résilié' })[this.action]) }
                } catch (_) { this.erreur = 'Connexion impossible.'; this.envoi = false }
            },
        };
    };
</script>
</x-layouts.app>
