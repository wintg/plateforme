{{-- Shopify dans la page API (4 nov. 2026, demandé) : les boutiques et les demandes du marchand, puis la demande d'app
     en 3 étapes (la boutique, l'application Tchin qui reçoit les paiements, le récapitulatif). Sur ordinateur large, la
     feuille s'ouvre par-dessus l'écran de droite (/api?feuille=shopify), comme les autres feuilles de la page.
     Shopify n'autorise l'app d'attente qu'une boutique à la fois : Wintg la prépare (shopify:demandes). --}}
@php
    $shopifyBoutiques = \App\Models\ShopifyBoutique::where('user_id', auth()->id())->orderByDesc('id')->get();
    $shopifyReliees = $shopifyBoutiques->pluck('domaine')->all();
    $shopifyDonnees = [
        'url'       => route('shopify.demande'),
        'csrf'      => csrf_token(),
        'gerer'     => route('shopify'),
        'apps'      => $apps->map(fn ($a) => ['id' => $a->id, 'nom' => $a->name])->values(),
        'boutiques' => $shopifyBoutiques->map(fn ($b) => [
            'nom'    => $b->nom ?: $b->domaine,
            'domaine' => $b->domaine,
            'etat'   => $b->desinstallee_le ? 'App désinstallée' : ($b->sorte === 'paiements' ? 'Caisse Shopify' : ($b->prete() ? ($b->mode === 'live' ? 'Réel' : 'Test') : 'À relier')),
            'alerte' => (bool) $b->desinstallee_le,
        ])->values(),
        'demandes'  => \App\Models\ShopifyDemande::where('user_id', auth()->id())->whereIn('statut', ['nouvelle', 'prete', 'refusee'])
            ->whereNotIn('domaine', $shopifyReliees)->latest('id')->limit(5)->get()->map(fn ($d) => [
                'domaine' => $d->domaine,
                'statut'  => $d->statut,
                'lien'    => $d->statut === 'prete' ? $d->lien : null,
                'texte'   => match ($d->statut) {
                    'prete'   => 'Votre app est prête : installez-la, puis reliez la boutique.',
                    'refusee' => $d->note ?: 'Demande refusée : écrivez-nous sur WhatsApp.',
                    default   => 'Demande envoyée le '.$d->created_at->timezone('Africa/Lome')->format('d/m').' : Wintg prépare votre app.',
                },
            ])->values(),
    ];
@endphp
<div x-show="sheet === 'shopify'" x-cloak data-feuille class="fixed inset-0 z-[100]">
    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
    <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
        <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop
             x-data="shopifyFeuille(@js($shopifyDonnees))" x-init="if (sheet === 'shopify') { depart() }; $watch('sheet', v => { if (v === 'shopify') { depart() } })">

            {{-- Les boutiques et les demandes --}}
            <div x-show="vue === 'liste'">
                <p class="text-base">Shopify</p>
                <p class="mt-0.5 text-[0.6667rem] text-ink/50">Vos clients Shopify paient leur commande avec Tchin.</p>
                <div class="mt-3 divide-y divide-ink/10 overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
                    <template x-for="b in d.boutiques" :key="'b' + b.domaine">
                        <a x-bind:href="d.gerer" target="_top" class="flex items-center gap-3 px-4 py-3">
                            <span class="min-w-0 flex-1"><span class="block truncate text-sm" x-text="b.nom"></span><span class="block truncate text-[0.6667rem] text-ink/50" x-text="b.domaine"></span></span>
                            <span class="shrink-0 text-[0.6667rem]" x-bind:class="{ 'text-red-600': b.alerte, 'text-ink/50': !b.alerte }" x-text="b.etat"></span>
                        </a>
                    </template>
                    <template x-for="x in d.demandes" :key="'d' + x.domaine">
                        <div class="flex items-center gap-3 px-4 py-3">
                            <span class="min-w-0 flex-1"><span class="block truncate text-sm" x-text="x.domaine"></span><span class="block text-[0.6667rem]" x-bind:class="{ 'text-red-600': x.statut === 'refusee', 'text-ink/50': x.statut !== 'refusee' }" x-text="x.texte"></span></span>
                            <a x-show="x.lien" x-bind:href="x.lien" target="_blank" rel="noopener" class="shrink-0 rounded-full bg-ink px-3.5 py-1.5 text-[0.6667rem] text-brand-50">Installer</a>
                        </div>
                    </template>
                </div>
                <button type="button" x-on:click="commencer()" class="mt-4 w-full rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Brancher une boutique</button>
                <button type="button" x-on:click="close()" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>

            {{-- La demande, en étapes --}}
            <div x-show="vue === 'etapes'" x-cloak>
                <div class="flex items-center gap-2">
                    <button type="button" x-show="etape > 1 || d.boutiques.length || d.demandes.length" x-on:click="retour()" aria-label="Retour" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <p class="min-w-0 flex-1 truncate text-base" x-text="['', 'Votre boutique Shopify', 'Où arrivent les paiements ?', 'Récapitulatif'][etape]"></p>
                    <span class="shrink-0 text-[0.6667rem] text-ink/45" x-text="etape + ' / 3'"></span>
                </div>
                <div class="mb-4 mt-3 flex gap-1">
                    <template x-for="i in 3" :key="'sh' + i">
                        <span class="h-1 flex-1 rounded-full" x-bind:class="{ 'bg-ink': i <= etape, 'bg-ink/15': i > etape }"></span>
                    </template>
                </div>

                {{-- 1. La boutique --}}
                <div x-show="etape === 1" class="space-y-2">
                    <input x-model="domaine" x-on:keydown.enter.prevent="suivant()" maxlength="120" placeholder="ma-boutique.myshopify.com" autocomplete="off" spellcheck="false" inputmode="url"
                           class="w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                    <p class="px-1 text-[0.6667rem]" x-bind:class="{ 'text-red-600': domaine && !domaineValide(), 'text-ink/50': !domaine || domaineValide() }"
                       x-text="domaine && !domaineValide() ? 'L’adresse finit par .myshopify.com (pas le nom de domaine de votre site).' : 'Dans Shopify : Réglages › Domaines, l’adresse qui finit par .myshopify.com.'"></p>
                </div>

                {{-- 2. L'application Tchin --}}
                <div x-show="etape === 2" x-cloak class="space-y-2">
                    <template x-for="a in d.apps" :key="'sa' + a.id">
                        <button type="button" x-on:click="app = a.id" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 transition"
                                x-bind:class="{ 'ring-2 ring-ink': app === a.id, 'ring-ink/10 hover:ring-ink/30': app !== a.id }">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full ring-1 transition" x-bind:class="{ 'bg-ink text-brand-50 ring-ink': app === a.id, 'ring-ink/20': app !== a.id }">
                                <svg x-show="app === a.id" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <span class="min-w-0 flex-1 truncate text-sm" x-text="a.nom"></span>
                        </button>
                    </template>
                    <p x-show="d.apps.length" class="px-1 text-[0.6667rem] text-ink/50">Les paiements de la boutique arrivent sur votre solde, avec les frais et les moyens de paiement de cette application.</p>
                    <div x-show="!d.apps.length" class="rounded-3xl bg-white p-4 text-[0.7273rem] text-ink/60 ring-1 ring-ink/10">
                        Créez d’abord une application : ses frais et ses moyens de paiement s’appliqueront à votre boutique.
                        <button type="button" x-on:click="create()" class="mt-3 w-full rounded-full bg-ink py-2 text-[0.7273rem] text-brand-50">Créer une application</button>
                    </div>
                </div>

                {{-- 3. Le récapitulatif --}}
                <div x-show="etape === 3" x-cloak class="space-y-2">
                    <div class="overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
                        <div class="flex items-center gap-3 border-b border-ink/10 px-4 py-2.5"><span class="text-[0.6667rem] text-ink/50">Boutique</span><span class="min-w-0 flex-1 truncate text-right text-sm" x-text="normaliser()"></span></div>
                        <div class="flex items-center gap-3 px-4 py-2.5"><span class="text-[0.6667rem] text-ink/50">Application</span><span class="min-w-0 flex-1 truncate text-right text-sm" x-text="nomApp()"></span></div>
                    </div>
                    <div class="space-y-1 px-1 text-[0.6667rem] text-ink/60">
                        <p>1. Wintg prépare l’app Tchin de votre boutique (Shopify n’en autorise qu’une boutique à la fois).</p>
                        <p>2. Vous recevez son lien d’installation par e-mail ; il apparaît aussi ici.</p>
                        <p>3. Vous l’installez, vous reliez la boutique, puis vous ajoutez le moyen de paiement « Tchin » dans Shopify.</p>
                    </div>
                    <p x-show="message" x-cloak class="px-1 text-[0.6667rem] text-red-600" x-text="message"></p>
                </div>

                <button type="button" x-show="etape < 3" x-on:click="suivant()" x-bind:disabled="!etapeValide()"
                        x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': etapeValide(), 'cursor-not-allowed bg-ink/20 text-ink/40': !etapeValide() }"
                        class="mt-4 w-full rounded-full py-2.5 text-[0.7879rem] transition-colors">Suivant</button>
                <button type="button" x-show="etape === 3" x-on:click="envoyer()" x-bind:disabled="attente"
                        class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal disabled:opacity-60"
                        x-text="attente ? 'Envoi…' : 'Envoyer la demande'"></button>
            </div>

            {{-- Envoyée --}}
            <div x-show="vue === 'envoyee'" x-cloak>
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <p class="text-base">Demande envoyée</p>
                </div>
                <p class="mt-3 text-[0.7273rem] text-ink/60" x-text="message"></p>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<script>
    function shopifyFeuille(d) {
        return {
            d: d, vue: 'liste', etape: 1, domaine: '', app: null, attente: false, message: '',
            depart() {
                this.vue = (this.d.boutiques.length || this.d.demandes.length) ? 'liste' : 'etapes';
                this.etape = 1; this.domaine = ''; this.message = ''; this.attente = false;
                this.app = this.d.apps.length === 1 ? this.d.apps[0].id : null;
            },
            commencer() { this.vue = 'etapes'; this.etape = 1 },
            retour() {
                if (this.etape > 1) { this.etape--; this.message = ''; return }
                this.vue = 'liste';
            },
            normaliser() { return (this.domaine || '').trim().toLowerCase().replace(/^https?:\/\//, '').replace(/\/+$/, '') },
            domaineValide() { return /^[a-z0-9][a-z0-9-]{0,60}\.myshopify\.com$/.test(this.normaliser()) },
            nomApp() { const a = this.d.apps.find(x => x.id === this.app); return a ? a.nom : '-' },
            etapeValide() { return this.etape === 1 ? this.domaineValide() : (this.etape === 2 ? !!this.app : true) },
            suivant() { if (this.etapeValide() && this.etape < 3) { this.etape++ } },
            async envoyer() {
                if (this.attente) { return }
                this.attente = true; this.message = '';
                try {
                    const r = await fetch(this.d.url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.d.csrf }, body: JSON.stringify({ domaine: this.normaliser(), app: this.app }) });
                    const j = await r.json().catch(() => ({}));
                    this.attente = false;
                    if (j.ok) {
                        this.message = j.message;
                        this.d.demandes = [{ domaine: this.normaliser(), statut: 'nouvelle', lien: null, texte: 'Demande envoyée aujourd’hui : Wintg prépare votre app.' }].concat(this.d.demandes.filter(x => x.domaine !== this.normaliser()));
                        this.vue = 'envoyee';
                        return;
                    }
                    this.message = j.message || 'La demande n’est pas partie. Réessayez.';
                } catch (_) {
                    this.attente = false; this.message = 'Pas de connexion. Réessayez.';
                }
            },
        };
    }
</script>
