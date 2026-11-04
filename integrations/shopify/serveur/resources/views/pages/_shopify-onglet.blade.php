{{-- L'onglet Shopify de la page API (4 nov. 2026, demandé) : les boutiques reliées et les demandes d'app ; une ligne
     touchée ouvre sa feuille (réglages, ne plus relier, installer). Données : App\Support\ShopifyPage::donnees. --}}
<div x-show="onglet === 'shopify'" x-cloak class="mt-1">
    @if ($shopify['officielle'] && collect($shopify['boutiques'])->where('sorte', 'attente')->isNotEmpty())
        {{-- La nouvelle app de la caisse Shopify est disponible : le marchand passe à la nouvelle. --}}
        <button type="button" x-on:click="sheet = 'shopify-nouvelle'" class="mt-2 flex w-full items-center gap-3 rounded-3xl bg-ink p-3 text-left text-brand-50">
            <img src="{{ $shopify['logo'] }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
            <span class="min-w-0 flex-1">
                <span class="block text-sm">Tchin est dans la caisse Shopify</span>
                <span class="block text-[0.6667rem] text-brand-50/70">Vos clients choisissent Tchin et paient avant que la commande soit créée.</span>
            </span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-brand-50/60"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    @endif

    @foreach ($shopify['boutiques'] as $b)
        @unless ($loop->first)
            <div class="relative h-px"><span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 bg-ink/10"></span></div>
        @endunless
        <button type="button" x-on:click="shOuvrirBoutique(@js($b))" class="flex w-full items-center gap-3 py-[0.6061rem] text-left">
            <img src="{{ $shopify['logo'] }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover {{ $b['desinstallee'] ? 'opacity-40' : '' }}">
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm">{{ $b['nom'] }}</span>
                <span class="mt-0.5 block truncate text-[0.6667rem] text-ink/50">{{ $b['domaine'] }}{{ $b['appNom'] ? ' · '.$b['appNom'] : '' }}</span>
            </span>
            <span class="shrink-0 text-[0.6667rem] {{ $b['alerte'] ? 'text-red-600' : ($b['etat'] === 'Réel' || $b['etat'] === 'Caisse Shopify' ? 'text-green-700' : 'text-ink/50') }}">{{ $b['etat'] }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-ink/30"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    @endforeach

    @foreach ($shopify['demandes'] as $d)
        @if (! $loop->first || count($shopify['boutiques']))
            <div class="relative h-px"><span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 bg-ink/10"></span></div>
        @endif
        <button type="button" x-on:click="shOuvrirDemande(@js($d))" class="flex w-full items-center gap-3 py-[0.6061rem] text-left">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-dashed border-ink/25">
                <img src="{{ $shopify['logo'] }}" alt="" class="h-7 w-7 rounded-full object-cover {{ $d['statut'] === 'prete' ? '' : 'opacity-50' }}">
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm">{{ $d['domaine'] }}</span>
                <span class="mt-0.5 block truncate text-[0.6667rem] text-ink/50">Demande du {{ $d['date'] }}{{ $d['appNom'] ? ' · '.$d['appNom'] : '' }}</span>
            </span>
            <span class="shrink-0 text-[0.6667rem] {{ $d['statut'] === 'prete' ? 'text-brand-500' : ($d['statut'] === 'refusee' ? 'text-red-600' : 'text-ink/50') }}">{{ $d['etat'] }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-ink/30"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    @endforeach

    @if (count($shopify['boutiques']) || count($shopify['demandes']))
        <div class="relative h-px"><span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 bg-ink/10"></span></div>
    @endif
    <button type="button" x-on:click="shBrancher()" class="flex w-full items-center gap-3 py-3 text-left">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-dashed border-ink/25 text-ink/40">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4"><path d="M12 5v14M5 12h14"/></svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm">Brancher une boutique Shopify</span>
            <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">Vos clients paient leur commande en Mobile Money ou en crypto.</span>
        </span>
    </button>

    @if (! count($shopify['boutiques']) && ! count($shopify['demandes']))
        {{-- Pas encore de boutique : comment ça marche, en trois temps. --}}
        <div class="mt-3 rounded-3xl bg-white p-4 ring-1 ring-ink/10">
            <p class="text-sm">Comment ça marche</p>
            <div class="mt-2 space-y-2 text-[0.7273rem] text-ink/60">
                <p><span class="text-ink">1. Vous demandez l’app</span> : l’adresse en .myshopify.com de votre boutique et l’application Tchin qui recevra l’argent.</p>
                <p><span class="text-ink">2. Wintg la prépare</span> : vous recevez le lien d’installation par e-mail, il apparaît aussi ici.</p>
                <p><span class="text-ink">3. Vous l’installez</span> : Shopify vous ramène ici pour relier la boutique ; puis vous ajoutez le moyen de paiement « Tchin » dans Shopify. Vos clients paient après leur commande, la commande passe « Payée » toute seule.</p>
            </div>
            <a href="{{ config('tchin.docs_url') }}/tchin/shopify" target="_blank" rel="noopener" class="mt-3 inline-flex text-[0.7273rem] text-brand-500 underline underline-offset-2">Le guide complet</a>
        </div>
    @endif
</div>
