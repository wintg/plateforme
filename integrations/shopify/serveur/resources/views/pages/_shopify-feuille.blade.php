{{-- Les feuilles Shopify de la page API (4 nov. 2026, demandé) : brancher (3 étapes), une boutique (réglages, ne plus
     relier), une demande (installer), relier (après l'installation), passer à la nouvelle app. Sur ordinateur large,
     elles s'ouvrent par-dessus l'écran de droite (/api?feuille=…), comme les autres feuilles de la page.
     L'état et les actions : shopifyMixin(), fusionné dans apiPage(). --}}
@php
    $fond = 'absolute inset-0 bg-ink/50 backdrop-blur-sm';
    $cadre = 'absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4';
    $boite = 'mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl bg-brand-50 p-5 shadow-warm';
    $pilule = 'block truncate rounded-full border py-2 text-center transition-colors';
@endphp

{{-- Brancher une boutique : 1. la boutique, 2. l'application Tchin, 3. le récapitulatif --}}
<div x-show="sheet === 'shopify-brancher'" x-cloak data-feuille class="fixed inset-0 z-[100]">
    <div class="{{ $fond }}" x-on:click="close()"></div>
    <div class="{{ $cadre }}" x-on:click="close()">
        <div class="{{ $boite }}" x-on:click.stop>
            <div class="flex items-center gap-2">
                <button type="button" x-show="shEtape > 1" x-on:click="shEtape--; shMessage = ''" aria-label="Retour" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <img x-show="shEtape === 1" src="{{ $shopify['logo'] }}" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover">
                <p class="min-w-0 flex-1 truncate text-base" x-text="['', 'Votre boutique Shopify', 'Où arrive l’argent ?', 'Récapitulatif'][shEtape]"></p>
                <span class="shrink-0 text-[0.6667rem] text-ink/45" x-text="shEtape + ' / 3'"></span>
            </div>
            <div class="mb-4 mt-3 flex gap-1">
                <template x-for="i in 3" :key="'sh' + i">
                    <span class="h-1 flex-1 rounded-full" x-bind:class="{ 'bg-ink': i <= shEtape, 'bg-ink/15': i > shEtape }"></span>
                </template>
            </div>

            <div x-show="shEtape === 1" class="space-y-2">
                <input x-model="shDomaine" x-on:keydown.enter.prevent="shSuivant()" maxlength="120" placeholder="ma-boutique.myshopify.com" autocomplete="off" spellcheck="false" inputmode="url"
                       class="w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                <p class="px-1 text-[0.6667rem]" x-bind:class="{ 'text-red-600': shDomaine && !shDomaineValide(), 'text-ink/50': !shDomaine || shDomaineValide() }"
                   x-text="shDomaine && !shDomaineValide() ? 'L’adresse finit par .myshopify.com (pas le nom de domaine de votre site).' : 'Dans Shopify : Réglages › Domaines, l’adresse qui finit par .myshopify.com.'"></p>
            </div>

            <div x-show="shEtape === 2" x-cloak class="space-y-2">
                <template x-for="a in sh.apps" :key="'sa' + a.id">
                    <button type="button" x-on:click="shApp = a.id" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 transition"
                            x-bind:class="{ 'ring-2 ring-ink': shApp === a.id, 'ring-ink/10 hover:ring-ink/30': shApp !== a.id }">
                        <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full ring-1 transition" x-bind:class="{ 'bg-ink text-brand-50 ring-ink': shApp === a.id, 'ring-ink/20': shApp !== a.id }">
                            <svg x-show="shApp === a.id" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="min-w-0 flex-1 truncate text-sm" x-text="a.nom"></span>
                    </button>
                </template>
                <p x-show="sh.apps.length" class="px-1 text-[0.6667rem] text-ink/50">L’argent des commandes arrive sur votre solde, avec les frais et les moyens de paiement de cette application.</p>
                <div x-show="!sh.apps.length" class="rounded-3xl bg-white p-4 text-[0.7273rem] text-ink/60 ring-1 ring-ink/10">
                    Créez d’abord une application : ses frais et ses moyens de paiement s’appliqueront à votre boutique.
                    <button type="button" x-on:click="create()" class="mt-3 w-full rounded-full bg-ink py-2 text-[0.7273rem] text-brand-50">Créer une application</button>
                </div>
            </div>

            <div x-show="shEtape === 3" x-cloak class="space-y-2">
                <div class="divide-y divide-ink/10 overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
                    <div class="flex items-center gap-3 px-4 py-2.5"><span class="text-[0.6667rem] text-ink/50">Boutique</span><span class="min-w-0 flex-1 truncate text-right text-sm" x-text="shNormaliser()"></span></div>
                    <div class="flex items-center gap-3 px-4 py-2.5"><span class="text-[0.6667rem] text-ink/50">Application</span><span class="min-w-0 flex-1 truncate text-right text-sm" x-text="shNomApp(shApp)"></span></div>
                </div>
                <div class="space-y-1 px-1 text-[0.6667rem] text-ink/60">
                    <p>1. Wintg prépare l’app Tchin de votre boutique (Shopify n’en autorise qu’une boutique à la fois).</p>
                    <p>2. Vous recevez son lien d’installation par e-mail ; il apparaît aussi dans l’onglet Shopify.</p>
                    <p>3. Vous l’installez, vous reliez la boutique, puis vous ajoutez le moyen de paiement « Tchin » dans Shopify.</p>
                </div>
            </div>
            <p x-show="shMessage" x-cloak class="mt-2 px-1 text-[0.6667rem] text-red-600" x-text="shMessage"></p>

            <button type="button" x-show="shEtape < 3" x-on:click="shSuivant()" x-bind:disabled="!shEtapeValide()"
                    x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': shEtapeValide(), 'cursor-not-allowed bg-ink/20 text-ink/40': !shEtapeValide() }"
                    class="mt-4 w-full rounded-full py-2.5 text-[0.7879rem] transition-colors">Suivant</button>
            <button type="button" x-show="shEtape === 3" x-on:click="shEnvoyerDemande()" x-bind:disabled="shAttente"
                    class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal disabled:opacity-60"
                    x-text="shAttente ? 'Envoi…' : 'Envoyer la demande'"></button>
        </div>
    </div>
</div>

{{-- Une boutique reliée : ses réglages, ce qu'il reste à faire dans Shopify, ne plus la relier --}}
<div x-show="sheet === 'shopify-boutique'" x-cloak data-feuille class="fixed inset-0 z-[100]">
    <div class="{{ $fond }}" x-on:click="close()"></div>
    <div class="{{ $cadre }}" x-on:click="close()">
        <div class="{{ $boite }}" x-on:click.stop>
            <template x-if="shB">
                <div>
                    <div class="flex items-center gap-3">
                        <img src="{{ $shopify['logo'] }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-base" x-text="shB.nom"></span>
                            <span class="block truncate text-[0.6667rem] text-ink/50" x-text="shB.domaine + (shB.developpement ? ' · développement' : '')"></span>
                        </span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[0.6667rem]" x-bind:class="{ 'bg-red-50 text-red-600': shB.alerte, 'bg-ink/5 text-ink/60': !shB.alerte }" x-text="shB.etat"></span>
                    </div>

                    <p x-show="shB.desinstallee" class="mt-3 rounded-3xl bg-red-50 p-3 text-[0.7273rem] text-red-700">L’app Tchin a été désinstallée de cette boutique. Pour la remettre, réinstallez-la (le lien de votre demande), puis reliez de nouveau la boutique.</p>

                    <div class="mt-4">
                        <p class="text-xs text-ink/60">Application Tchin</p>
                        <div class="mt-1 grid grid-cols-2 gap-2">
                            <template x-for="a in sh.apps" :key="'ba' + a.id">
                                <button type="button" x-on:click="shForm.app = a.id" class="{{ $pilule }} px-3 text-sm" x-bind:class="(shForm.app === a.id) ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70'" x-text="a.nom"></button>
                            </template>
                        </div>
                    </div>

                    <template x-if="shB.sorte === 'attente'">
                        <div class="mt-3 space-y-3">
                            <div>
                                <p class="text-xs text-ink/60">Mode</p>
                                <div class="mt-1 grid grid-cols-2 gap-2">
                                    <button type="button" x-on:click="shForm.mode = 'test'" class="{{ $pilule }} text-sm" x-bind:class="(shForm.mode === 'test') ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70'">Test</button>
                                    <button type="button" x-on:click="shForm.mode = 'live'" class="{{ $pilule }} text-sm" x-bind:class="(shForm.mode === 'live') ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70'">Réel</button>
                                </div>
                                <p class="mt-1 px-1 text-[0.6667rem] text-ink/50" x-text="shForm.mode === 'live' ? 'Vos clients paient pour de vrai.' : 'Aucun argent réel : une vraie commande n’est jamais marquée payée.'"></p>
                            </div>
                            <div>
                                <p class="text-xs text-ink/60">Nom du moyen de paiement dans Shopify</p>
                                <input x-model="shForm.nom_moyen" maxlength="80" class="mt-1 w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                            </div>
                            <div>
                                <p class="text-xs text-ink/60">Rappeler au client de payer, par e-mail</p>
                                <div class="mt-1 grid grid-cols-2 gap-2">
                                    <button type="button" x-on:click="shForm.relance = true" class="{{ $pilule }} text-sm" x-bind:class="(shForm.relance) ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70'">Oui</button>
                                    <button type="button" x-on:click="shForm.relance = false" class="{{ $pilule }} text-sm" x-bind:class="(!shForm.relance) ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70'">Non</button>
                                </div>
                                <p class="mt-1 px-1 text-[0.6667rem] text-ink/50">30 minutes après la commande, puis 24 heures après.</p>
                            </div>
                            <div>
                                <p class="text-xs text-ink/60">Annuler une commande jamais payée après</p>
                                <div class="mt-1 flex gap-1.5">
                                    <template x-for="x in sh.delais" :key="'dl' + x.h">
                                        <button type="button" x-on:click="shForm.annuler = x.h" class="{{ $pilule }} min-w-0 flex-1 text-[0.7273rem]" x-bind:class="(shForm.annuler === x.h) ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70'" x-text="x.nom"></button>
                                    </template>
                                </div>
                                <p class="mt-1 px-1 text-[0.6667rem] text-ink/50">Shopify annule la commande, remet les articles en stock et prévient le client.</p>
                            </div>
                            <div class="rounded-3xl bg-white p-3 ring-1 ring-ink/10">
                                <p class="text-xs">À faire dans Shopify</p>
                                <div class="mt-1.5 space-y-1.5 text-[0.6667rem] text-ink/60">
                                    <p class="flex gap-2"><span class="shrink-0" x-bind:class="{ 'text-green-700': shB.xof === true, 'text-red-600': shB.xof === false }" x-text="shB.xof === true ? '✓' : (shB.xof === false ? '✗' : '•')"></span><span x-text="shB.xof === false ? 'Devise : la boutique est en ' + shB.devise + ' ; passez-la en franc CFA (XOF) dans Réglages › Général.' : 'Devise de la boutique : franc CFA (XOF).'"></span></p>
                                    <p class="flex gap-2"><span class="shrink-0">•</span><span x-text="'Réglages › Paiements › Moyens de paiement manuels : un moyen nommé exactement « ' + (shForm.nom_moyen || 'Tchin') + ' ».'"></span></p>
                                    <p class="flex gap-2"><span class="shrink-0">•</span><span>Réglages › Checkout › Personnaliser : les blocs « Payer avec Tchin » sur les pages Remerciement et État de la commande.</span></p>
                                </div>
                            </div>
                            <p class="px-1 text-[0.6667rem] text-ink/50">Les paiements des commandes sont dans vos transactions, marqués Shopify.</p>
                        </div>
                    </template>
                    <p x-show="shB.sorte === 'paiements'" class="mt-3 px-1 text-[0.6667rem] text-ink/60">Dans Shopify : Réglages › Paiements › Tchin, activez Tchin (le mode test se règle là-bas). Les paiements sont dans vos transactions, marqués Shopify.</p>

                    <p x-show="shMessage" x-cloak class="mt-3 px-1 text-[0.6667rem] text-red-600" x-text="shMessage"></p>
                    <button type="button" x-on:click="shEnregistrer()" x-bind:disabled="shAttente || !shForm.app" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal disabled:opacity-60" x-text="shAttente ? 'Enregistrement…' : 'Enregistrer'"></button>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button type="button" x-on:click="close()" class="rounded-full bg-white py-2.5 text-[0.7879rem] ring-1 ring-ink/15">Fermer</button>
                        <button type="button" x-on:click="shDelier()" x-bind:disabled="shAttente" class="truncate rounded-full py-2.5 text-[0.7879rem] transition-colors"
                                x-bind:class="{ 'bg-red-600 text-white': shRetrait, 'bg-white text-red-600 ring-1 ring-ink/15': !shRetrait }" x-text="shRetrait ? 'Confirmer' : 'Ne plus relier'"></button>
                    </div>
                    <p x-show="shRetrait" x-cloak class="mt-2 px-1 text-[0.6667rem] text-ink/50">La boutique ne sera plus payée par Tchin. Désinstallez aussi l’app Tchin dans Shopify.</p>
                </div>
            </template>
        </div>
    </div>
</div>

{{-- Une demande d'app --}}
<div x-show="sheet === 'shopify-demande'" x-cloak data-feuille class="fixed inset-0 z-[100]">
    <div class="{{ $fond }}" x-on:click="close()"></div>
    <div class="{{ $cadre }}" x-on:click="close()">
        <div class="{{ $boite }}" x-on:click.stop>
            <template x-if="shD">
                <div>
                    <div class="flex items-center gap-3">
                        <img src="{{ $shopify['logo'] }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-base" x-text="shD.domaine"></span>
                            <span class="block truncate text-[0.6667rem] text-ink/50" x-text="'Demande du ' + shD.date + (shD.appNom ? ' · ' + shD.appNom : '')"></span>
                        </span>
                        <span class="shrink-0 rounded-full bg-ink/5 px-2.5 py-1 text-[0.6667rem] text-ink/60" x-text="shD.etat"></span>
                    </div>
                    <p class="mt-3 text-[0.7273rem] text-ink/70" x-bind:class="{ 'text-red-600': shD.statut === 'refusee' }" x-text="shD.texte"></p>
                    <a x-show="shD.lien" x-bind:href="shD.lien" target="_blank" rel="noopener" class="mt-4 block w-full rounded-full bg-brand-500 py-2.5 text-center text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Installer l’app Tchin</a>
                    <p x-show="shD.lien" class="mt-2 px-1 text-[0.6667rem] text-ink/50">Shopify vous demande d’accepter l’installation, puis vous ramène ici pour relier la boutique.</p>
                    <button type="button" x-on:click="close()" class="mt-3 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                </div>
            </template>
        </div>
    </div>
</div>

{{-- Relier une boutique qui arrive de Shopify (après l'installation) --}}
<div x-show="sheet === 'shopify-relier'" x-cloak data-feuille class="fixed inset-0 z-[100]">
    <div class="{{ $fond }}" x-on:click="close()"></div>
    <div class="{{ $cadre }}" x-on:click="close()">
        <div class="{{ $boite }}" x-on:click.stop>
            <template x-if="sh.relier">
                <div>
                    <div class="flex items-center gap-3">
                        <img src="{{ $shopify['logo'] }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-base" x-text="'Relier ' + sh.relier.nom"></span>
                            <span class="block truncate text-[0.6667rem] text-ink/50" x-text="sh.relier.domaine"></span>
                        </span>
                    </div>
                    <p class="mt-3 text-[0.7273rem] text-ink/60">L’argent des commandes de cette boutique arrivera sur votre solde, avec les frais et les moyens de paiement de l’application choisie.</p>
                    <div class="mt-3 space-y-2">
                        <template x-for="a in sh.apps" :key="'ra' + a.id">
                            <button type="button" x-on:click="shApp = a.id" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 transition"
                                    x-bind:class="{ 'ring-2 ring-ink': shApp === a.id, 'ring-ink/10 hover:ring-ink/30': shApp !== a.id }">
                                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full ring-1 transition" x-bind:class="{ 'bg-ink text-brand-50 ring-ink': shApp === a.id, 'ring-ink/20': shApp !== a.id }">
                                    <svg x-show="shApp === a.id" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                                <span class="min-w-0 flex-1 truncate text-sm" x-text="a.nom"></span>
                            </button>
                        </template>
                        <button type="button" x-show="!sh.apps.length" x-on:click="create()" class="w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50">Créer une application d’abord</button>
                    </div>
                    <p x-show="shMessage" x-cloak class="mt-2 px-1 text-[0.6667rem] text-red-600" x-text="shMessage"></p>
                    <button type="button" x-show="sh.apps.length" x-on:click="shRelier()" x-bind:disabled="shAttente || !shApp" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal disabled:opacity-60" x-text="shAttente ? 'Un instant…' : 'Relier la boutique'"></button>
                </div>
            </template>
        </div>
    </div>
</div>

{{-- La nouvelle app : Tchin dans la caisse Shopify (quand Shopify l'aura acceptée) --}}
<div x-show="sheet === 'shopify-nouvelle'" x-cloak data-feuille class="fixed inset-0 z-[100]">
    <div class="{{ $fond }}" x-on:click="close()"></div>
    <div class="{{ $cadre }}" x-on:click="close()">
        <div class="{{ $boite }}" x-on:click.stop>
            <div class="flex items-center gap-3">
                <img src="{{ $shopify['logo'] }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                <p class="min-w-0 flex-1 text-base">Passer à Tchin dans la caisse Shopify</p>
            </div>
            <div class="mt-3 space-y-2 text-[0.7273rem] text-ink/60">
                <p><span class="text-ink">1. Installez la nouvelle app Tchin.</span> Shopify vous ramène ici : reliez la boutique (votre application est déjà proposée).</p>
                <p><span class="text-ink">2. Dans Shopify › Réglages › Paiements</span>, activez Tchin (en test d’abord si vous voulez essayer).</p>
                <p><span class="text-ink">3. Au même endroit, retirez le moyen manuel « Tchin »</span> : vos clients ne voient plus que le nouveau.</p>
                <p><span class="text-ink">4. Quand les commandes en attente sont payées ou annulées</span>, désinstallez l’ancienne app Tchin (Réglages › Apps).</p>
            </div>
            <a x-show="sh.officielle" x-bind:href="sh.officielle ? sh.officielle.lien : '#'" target="_blank" rel="noopener" class="mt-4 block w-full rounded-full bg-brand-500 py-2.5 text-center text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Installer la nouvelle app</a>
            <button type="button" x-on:click="close()" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
        </div>
    </div>
</div>

<script>
    /* Shopify dans la page API : l'onglet, ses feuilles et leurs envois (fusionné dans apiPage). */
    function shopifyMixin(d) {
        return {
            sh: d, onglet: 'apps', shB: null, shD: null, shForm: {}, shEtape: 1, shDomaine: '', shApp: null, shAttente: false, shMessage: '', shRetrait: false,
            /* Rend vrai si une feuille Shopify a été ouverte (page dans l'écran de droite : /api?feuille=…). */
            shopifyInit(seul) {
                const q = new URLSearchParams(window.location.search);
                let o = q.get('onglet');
                if (!o) { try { o = sessionStorage.getItem('tchin_api_onglet') } catch (_) {} }
                this.onglet = (o === 'shopify' || q.get('relier') || q.get('shopify')) ? 'shopify' : 'apps';
                if (seul) {
                    const fe = q.get('feuille');
                    if (fe === 'shopify-boutique') { const b = this.sh.boutiques.find(x => String(x.id) === q.get('b')); if (b) { this.shOuvrirBoutique(b) } return true }
                    if (fe === 'shopify-demande') { const x = this.sh.demandes.find(y => String(y.id) === q.get('d')); if (x) { this.shOuvrirDemande(x) } return true }
                    if (fe === 'shopify-brancher') { this.shBrancher(); return true }
                    if (fe === 'shopify-relier') { if (this.sh.relier) { this.shRelierOuvrir() } return true }
                    if (fe === 'shopify-nouvelle') { this.sheet = fe; return true }
                    return false;
                }
                if (this.sh.relier) { this.$nextTick(() => this.shRelierOuvrir()) }
                else if (q.get('shopify')) { this.$nextTick(() => this.shBrancher()) }
                return false;
            },
            ongletChoisir(o) {
                this.onglet = o;
                try { sessionStorage.setItem('tchin_api_onglet', o) } catch (_) {}
                try { const u = new URL(window.location.href); u.searchParams.set('onglet', o); ['shopify', 'relier'].forEach(k => u.searchParams.delete(k)); history.replaceState(null, '', u.toString()) } catch (_) {}
            },
            shNomApp(id) { const a = this.sh.apps.find(x => x.id === id); return a ? a.nom : '-' },
            shOuvrirBoutique(b) {
                this.shB = b; this.shRetrait = false; this.shMessage = ''; this.shAttente = false;
                this.shForm = { app: b.app, mode: b.mode, nom_moyen: b.nom_moyen, relance: !!b.relance, annuler: b.annuler };
                this.sheet = 'shopify-boutique';
            },
            shOuvrirDemande(x) { this.shD = x; this.sheet = 'shopify-demande' },
            shBrancher() {
                if (this.kyc === 'pending') { this.sheet = 'pending'; return }
                if (this.kyc !== 'approved') { window.location.href = this.verifyUrl; return }
                this.shEtape = 1; this.shDomaine = ''; this.shMessage = ''; this.shAttente = false;
                this.shApp = this.sh.apps.length === 1 ? this.sh.apps[0].id : null;
                this.sheet = 'shopify-brancher';
            },
            shRelierOuvrir() {
                this.shMessage = ''; this.shAttente = false;
                this.shApp = this.sh.relier.app || (this.sh.apps.length === 1 ? this.sh.apps[0].id : null);
                this.sheet = 'shopify-relier';
            },
            shNormaliser() { return (this.shDomaine || '').trim().toLowerCase().replace(/^https?:\/\//, '').replace(/\/+$/, '') },
            shDomaineValide() { return /^[a-z0-9][a-z0-9-]{0,60}\.myshopify\.com$/.test(this.shNormaliser()) },
            shEtapeValide() { return this.shEtape === 1 ? this.shDomaineValide() : (this.shEtape === 2 ? !!this.shApp : true) },
            shSuivant() { if (this.shEtapeValide() && this.shEtape < 3) { this.shEtape++ } },
            async shEnvoyer(url, corps) {
                this.shAttente = true; this.shMessage = '';
                try {
                    const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.sh.csrf }, body: JSON.stringify(corps) });
                    const j = await r.json().catch(() => ({}));
                    this.shAttente = false;
                    if (!j.ok) { this.shMessage = j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Ça n’a pas marché. Réessayez.') }
                    return j;
                } catch (_) {
                    this.shAttente = false; this.shMessage = 'Pas de connexion. Réessayez.';
                    return {};
                }
            },
            /* Fini : la grande page se recharge sur l'onglet Shopify et montre le message. */
            shFini(message) {
                let w = window;
                try { if (window.top && window.top.location.host === window.location.host) { w = window.top } } catch (_) {}
                try {
                    w.sessionStorage.setItem('tchin_api_retour', message || '');
                    w.sessionStorage.setItem('tchin_api_onglet', 'shopify');
                    const u = new URL(w.location.href);
                    u.searchParams.set('onglet', 'shopify');
                    ['relier', 'shopify', 'feuille', 'b', 'd'].forEach(k => u.searchParams.delete(k));
                    w.location.replace(u.toString());
                } catch (_) { window.location.reload() }
            },
            async shEnvoyerDemande() {
                if (this.shAttente) { return }
                const j = await this.shEnvoyer(this.sh.urls.demande, { domaine: this.shNormaliser(), app: this.shApp });
                if (j.ok) { this.shFini(j.message) }
            },
            async shRelier() {
                if (this.shAttente || !this.shApp) { return }
                const j = await this.shEnvoyer(this.sh.urls.relier, { jeton: this.sh.relier.jeton, app: this.shApp });
                if (!j.ok) { return }
                if (j.aller) { try { window.top.location.href = j.aller } catch (_) { window.location.href = j.aller } return }
                this.shFini(j.message);
            },
            async shEnregistrer() {
                if (this.shAttente || !this.shB) { return }
                const j = await this.shEnvoyer(this.sh.urls.reglages.replace('__ID__', this.shB.id), {
                    app: this.shForm.app, mode: this.shForm.mode, nom_moyen: (this.shForm.nom_moyen || 'Tchin').trim(), relance: this.shForm.relance ? 1 : 0, annuler: this.shForm.annuler,
                });
                if (j.ok) { this.shFini(j.message) }
            },
            async shDelier() {
                if (!this.shRetrait) { this.shRetrait = true; return }
                const j = await this.shEnvoyer(this.sh.urls.retirer.replace('__ID__', this.shB.id), {});
                if (j.ok) { this.shFini(j.message) }
            },
        };
    }
</script>
