@php
    /*
     * Shopify (4 nov. 2026) : les boutiques Shopify reliées au compte. Une boutique arrive ici depuis l'app « Tchin »
     * installée dans Shopify (?relier=…) ; on choisit l'application Tchin (ses frais, ses moyens), le mode, et le nom du
     * moyen de paiement manuel créé dans Shopify. Voir App\Services\Shopify.
     */
    $etats = ['pending' => ['À payer', 'text-amber-600'], 'marquee' => ['Payée', 'text-green-700'], 'test' => ['Payée en test', 'text-ink/50'], 'cancelled' => ['Annulée', 'text-red-600'], 'reglee' => ['Réglée autrement', 'text-ink/50']];
    $delais = [0 => 'Jamais', 24 => '24 h', 48 => '48 h', 72 => '3 jours', 168 => '7 jours'];
@endphp
<x-layouts.app title="Shopify">
<div class="mx-auto w-full max-w-md pb-6 lg:max-w-3xl">
    <div class="flex items-center gap-2">
        <a href="{{ route('api') }}" aria-label="API" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-[1.0909rem] leading-tight lg:text-xl">Shopify</h1>
            <p class="truncate text-[0.6667rem] text-ink/50">Vos boutiques Shopify payées avec Tchin · {{ $boutiques->count() }}</p>
        </div>
    </div>

    @if ($aRelier)
        {{-- Une boutique arrive depuis Shopify : on la relie au compte, avec l'application choisie. --}}
        <form method="POST" action="{{ route('shopify.relier') }}" class="mt-4 rounded-3xl bg-white p-4 ring-1 ring-ink/10">
            @csrf
            <input type="hidden" name="jeton" value="{{ $aRelier->liaison }}">
            <p class="text-sm">Relier <b class="font-normal">{{ $aRelier->nom ?: $aRelier->domaine }}</b> à votre compte</p>
            <p class="mt-1 text-[0.6667rem] text-ink/50">{{ $aRelier->domaine }} · les paiements de cette boutique arriveront sur le solde de l’application choisie, avec ses frais et ses moyens.</p>
            @if ($apps->isEmpty())
                <p class="mt-3 text-sm text-ink/60">Créez d’abord une application sur la page <a href="{{ route('api') }}" class="text-brand-500 underline underline-offset-2">API</a>, puis rouvrez l’app Tchin depuis Shopify.</p>
            @else
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach ($apps as $i => $a)
                        <label class="cursor-pointer">
                            <input type="radio" name="app" value="{{ $a->id }}" class="peer sr-only" @checked($i === 0)>
                            <span class="block truncate rounded-full border border-ink/15 bg-white px-3 py-3 text-center text-sm text-ink/70 transition-colors peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">{{ $a->name }}</span>
                        </label>
                    @endforeach
                </div>
                <button class="mt-4 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Relier la boutique</button>
            @endif
        </form>
    @endif

    <div class="mt-4 space-y-2">
        @forelse ($boutiques as $b)
            <div class="rounded-3xl bg-white ring-1 ring-ink/10">
                <div class="flex items-center gap-3 p-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-sm text-brand-50">{{ mb_strtoupper(mb_substr($b->nom ?: $b->domaine, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm">{{ $b->nom ?: $b->domaine }}</span>
                        <span class="block truncate text-[0.6667rem] text-ink/50">{{ $b->domaine }}{{ $b->apiApp ? ' · '.$b->apiApp->name : '' }}{{ $b->developpement ? ' · boutique de développement' : '' }}</span>
                    </span>
                    @if ($b->desinstallee_le)
                        <span class="shrink-0 text-[0.6667rem] text-red-600">App désinstallée</span>
                    @elseif ($b->sorte === 'paiements')
                        <span class="shrink-0 text-[0.6667rem] text-green-700">Caisse Shopify</span>
                    @elseif ($b->prete())
                        <span class="shrink-0 text-[0.6667rem] {{ $b->mode === 'live' ? 'text-green-700' : 'text-amber-600' }}">{{ $b->mode === 'live' ? 'Réel' : 'Test' }}</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('shopify.reglages', $b) }}" class="space-y-3 border-t border-ink/10 px-4 py-3">
                    @csrf
                    <div>
                        <label class="text-xs text-ink/60">Application Tchin</label>
                        <div class="mt-1 grid grid-cols-2 gap-2">
                            @foreach ($apps as $a)
                                <label class="cursor-pointer">
                                    <input type="radio" name="app" value="{{ $a->id }}" class="peer sr-only" @checked((int) $b->api_app_id === (int) $a->id)>
                                    <span class="block truncate rounded-full border border-ink/15 bg-white px-3 py-2 text-center text-sm text-ink/70 transition-colors peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">{{ $a->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @if ($b->sorte === 'paiements')
                        {{-- L'app officielle : le mode test, l'activation et les remboursements se règlent dans Shopify. --}}
                        <input type="hidden" name="mode" value="{{ $b->mode }}">
                        <input type="hidden" name="nom_moyen" value="{{ $b->nom_moyen }}">
                        <input type="hidden" name="relance" value="{{ (int) $b->relance }}">
                        <input type="hidden" name="annuler" value="{{ (int) $b->annuler_apres }}">
                    @else
                    <div>
                        <label class="text-xs text-ink/60">Mode</label>
                        <div class="mt-1 grid grid-cols-2 gap-2">
                            @foreach (['test' => 'Test', 'live' => 'Réel'] as $valeur => $nom)
                                <label class="cursor-pointer">
                                    <input type="radio" name="mode" value="{{ $valeur }}" class="peer sr-only" @checked($b->mode === $valeur)>
                                    <span class="block rounded-full border border-ink/15 bg-white py-2 text-center text-sm text-ink/70 transition-colors peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">{{ $nom }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-[0.6667rem] text-ink/50">En test, une vraie commande n’est jamais marquée payée : seulement les commandes d’essai et les boutiques de développement.</p>
                    </div>
                    <div>
                        <label class="text-xs text-ink/60">Nom du moyen de paiement dans Shopify</label>
                        <div class="mt-1 flex items-center rounded-2xl border border-ink/15 bg-white focus-within:border-brand-500">
                            <input name="nom_moyen" value="{{ $b->nom_moyen }}" maxlength="80" required class="min-w-0 flex-1 rounded-2xl bg-transparent px-4 py-3 text-sm outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="text-xs text-ink/60">Rappeler au client de payer, par e-mail</label>
                        <div class="mt-1 grid grid-cols-2 gap-2">
                            @foreach (['1' => 'Oui', '0' => 'Non'] as $valeur => $nom)
                                <label class="cursor-pointer">
                                    <input type="radio" name="relance" value="{{ $valeur }}" class="peer sr-only" @checked((string) (int) $b->relance === (string) $valeur)>
                                    <span class="block rounded-full border border-ink/15 bg-white py-2 text-center text-sm text-ink/70 transition-colors peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">{{ $nom }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-[0.6667rem] text-ink/50">Le lien « Payer avec Tchin » part 30 minutes après la commande, puis 24 heures après, si le client n’a pas payé.</p>
                    </div>
                    <div>
                        <label class="text-xs text-ink/60">Annuler une commande jamais payée après</label>
                        <div class="mt-1 flex gap-1.5">
                            @foreach ($delais as $valeur => $nom)
                                <label class="min-w-0 flex-1 cursor-pointer">
                                    <input type="radio" name="annuler" value="{{ $valeur }}" class="peer sr-only" @checked((int) $b->annuler_apres === (int) $valeur)>
                                    <span class="block truncate rounded-full border border-ink/15 bg-white py-2 text-center text-[0.7273rem] text-ink/70 transition-colors peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">{{ $nom }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-[0.6667rem] text-ink/50">Shopify annule la commande, remet les articles en stock et prévient le client. Le lien de paiement se ferme.</p>
                    </div>
                    @endif
                    <button class="w-full rounded-full bg-ink py-3 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                </form>

                <div class="space-y-1 border-t border-ink/10 px-4 py-3 text-[0.7273rem] text-ink/60">
                    <p class="text-xs text-ink">Dans Shopify</p>
                    @if ($b->sorte === 'paiements')
                        <p>1. Réglages › Paiements › Tchin : activez Tchin (mode test pour essayer).</p>
                        <p>2. Réglages › Général : la devise de la boutique est le franc CFA (XOF).</p>
                        <p>Rembourser dans Shopify : le client reçoit par e-mail un lien de retrait de ce que vous aviez reçu pour ce paiement, moins les frais de retrait ; les frais Tchin ne sont pas rendus.</p>
                    @else
                        <p>1. Réglages › Paiements › Moyens de paiement manuels › Créer un moyen de paiement personnalisé, nommé exactement « {{ $b->nom_moyen }} ».</p>
                        <p>2. Réglages › Checkout › Personnaliser : ajoutez le bloc « Payer avec Tchin » à la page de remerciement et à la page d’état de commande (à refaire après une réinstallation).</p>
                        <p>3. Réglages › Général : la devise de la boutique est le franc CFA (XOF).</p>
                        <p>Un paiement validé est définitif : le bouton « Rembourser » de Shopify ne renvoie pas d’argent par Tchin.</p>
                    @endif
                </div>

                @if ($b->commandes->isNotEmpty())
                    <div class="space-y-1 border-t border-ink/10 px-4 py-3">
                        @foreach ($b->commandes as $c)
                            @php [$lbl, $cls] = $etats[$c->statut] ?? [$c->statut, 'text-ink/50']; @endphp
                            <div class="flex items-center gap-2 text-sm">
                                <span class="min-w-0 flex-1 truncate">{{ $c->nom }} <span class="text-[0.6667rem] text-ink/50">· {{ number_format($c->montant, 0, ',', ' ') }} F{{ $c->mode === 'live' ? '' : ' · test' }}{{ $c->relances ? ' · '.$c->relances.' rappel'.($c->relances > 1 ? 's' : '') : '' }}</span></span>
                                <span class="shrink-0 text-[0.6667rem] {{ $cls }}">{{ $lbl }}</span>
                            </div>
                            @if ($c->erreur)
                                <p class="text-[0.6667rem] text-red-600">{{ $c->erreur }}</p>
                            @endif
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('shopify.retirer', $b) }}" class="border-t border-ink/10 px-4 py-3">
                    @csrf
                    <button class="w-full rounded-full bg-white py-2 text-[0.7273rem] text-red-600 ring-1 ring-ink/10 transition hover:ring-red-300">Ne plus relier cette boutique</button>
                </form>
            </div>
        @empty
            @unless ($aRelier)
                <div class="rounded-3xl bg-white p-4 text-sm text-ink/60 ring-1 ring-ink/10">
                    Aucune boutique Shopify pour l’instant. Demandez l’app Tchin de votre boutique ci-dessous : une fois installée, elle vous ramènera ici pour la relier à votre compte.
                </div>
            @endunless
        @endforelse
    </div>

    {{-- Shopify n'autorise l'app qu'une boutique à la fois : le marchand la demande, Wintg la prépare (shopify:demandes). --}}
    <div class="mt-4 rounded-3xl bg-white ring-1 ring-ink/10">
        @foreach ($demandes as $d)
            <div class="flex items-center gap-3 border-b border-ink/10 px-4 py-3">
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm">{{ $d->domaine }}</span>
                    <span class="block truncate text-[0.6667rem] {{ $d->statut === 'refusee' ? 'text-red-600' : 'text-ink/50' }}">
                        @if ($d->statut === 'prete') Votre app est prête : installez-la, puis reliez la boutique ici.
                        @elseif ($d->statut === 'refusee') {{ $d->note ?: 'Demande refusée : écrivez-nous sur WhatsApp.' }}
                        @else Demande envoyée le {{ $d->created_at->timezone('Africa/Lome')->format('d/m à H\hi') }} : Wintg prépare votre app.
                        @endif
                    </span>
                </span>
                @if ($d->statut === 'prete' && $d->lien)
                    <a href="{{ $d->lien }}" target="_blank" rel="noopener" class="shrink-0 rounded-full bg-ink px-4 py-2 text-[0.7273rem] text-brand-50 transition-colors hover:bg-brand-500">Installer</a>
                @endif
            </div>
        @endforeach
        <form method="POST" action="{{ route('shopify.demande') }}" class="p-4">
            @csrf
            <p class="text-sm">Brancher une boutique Shopify</p>
            <p class="mt-1 text-[0.6667rem] text-ink/50">L’adresse en .myshopify.com de la boutique (Shopify › Réglages › Domaines). Wintg prépare l’app de votre boutique et vous envoie son lien d’installation par e-mail.</p>
            <div class="mt-3 flex items-center rounded-2xl border border-ink/15 bg-white focus-within:border-brand-500">
                <input name="domaine" value="{{ old('domaine') }}" maxlength="120" required placeholder="ma-boutique.myshopify.com" autocomplete="off" spellcheck="false" class="min-w-0 flex-1 rounded-2xl bg-transparent px-4 py-3 text-sm outline-none">
            </div>
            <button class="mt-3 w-full rounded-full bg-ink py-3 text-sm text-brand-50 transition-colors hover:bg-brand-500">Demander l’app Tchin</button>
        </form>
    </div>
</div>
</x-layouts.app>
