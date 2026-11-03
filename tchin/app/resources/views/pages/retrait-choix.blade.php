@php
    /*
     * « Recevoir » au choix du client (19 oct. 2026) : comme la feuille de paiement, l'application en tête,
     * puis Mobile Money (pays, réseau, numéro) ou crypto (la crypto, l'adresse). Ouverte dans la feuille du
     * kit (TchinPay.receive, ?embed=1&vue=feuille) ou seule (lien reçu par e-mail).
     * Les frais : selon le réglage de l'application (VersementsChoix::fraisMarchand).
     */
    $feuille = request()->boolean('embed') && request('vue') === 'feuille';
    $qs = $feuille ? '?embed=1&vue=feuille' : '';
    $nom = $app?->name ?: ($lien->user?->business_name ?: 'Un marchand Tchin');
    // L'image de l'APPLICATION seulement (19 oct. 2026, demandé) ; sans image, la première lettre de son nom.
    $logo = $app?->logoUrl();
    $montant = number_format((int) $lien->montant, 0, ',', "\u{00A0}");
    $cfg = [
        'moyens' => $moyens, 'pays' => $pays, 'reseaux' => $reseaux, 'cryptos' => $cryptos, 'montant' => (int) $lien->montant,
        'fraisMarchand' => $fraisMarchand, 'urlEtat' => route('retrait.lien.etat', $lien->token),
        'old' => ['moyen' => old('moyen'), 'pays' => old('pays'), 'methode' => old('methode'), 'telephone' => old('telephone'), 'devise' => old('devise'), 'adresse' => old('adresse')],
    ];
@endphp
<x-layouts.base :title="'Recevoir de '.$nom" :description="$nom.' vous envoie '.$montant.' F CFA : choisissez où le recevoir, en Mobile Money ou en crypto. Avec Tchin.'">
    <x-slot:head>
        @include('pay.apparence')
        <style>body{background:{{ $feuille ? '#FFFFFF' : '#FDF6EC' }};color:#161616;font-family:'Slabo 27px',Georgia,'Times New Roman',serif;margin:0}</style>
        <style>
            /* 19 oct. 2026 (demandé) : comme la page de paiement. Carte noire = l'application et le montant ; carte blanche = où recevoir. */
            .rc-entete { display: none; }
            @if ($feuille)
                @media (max-width: 1023.98px) {
                    .rc-side { display: none !important; }
                    .rc-wrap { display: block !important; min-height: 0 !important; padding: 0 !important; }
                    .rc-shell { max-width: none !important; }
                    .rc-main { margin: 0 !important; border: 0 !important; box-shadow: none !important; border-radius: 0 !important; padding: 0 !important; }
                    .rc-entete { display: flex; }
                    .rc-corps { padding: 1.0909rem; }
                }
                @media (min-width: 1024px) {
                    html, body { background: transparent !important; }
                    .rc-wrap { min-height: 0 !important; padding: 1.5rem 2rem !important; }
                    .rc-shell { max-width: none !important; }
                }
            @endif
        </style>
    </x-slot:head>
    @if ($feuille)
        <script>
            window.tchinEnvoyer = function (m) {
                m = Object.assign({ source: 'tchin', token: @js($lien->token), kind: 'payout' }, m);
                const texte = JSON.stringify(m);
                try { if (window.parent !== window) { window.parent.postMessage(m, '*') } } catch (_) {}
                try { if (window.ReactNativeWebView) { window.ReactNativeWebView.postMessage(texte) } } catch (_) {}
                try { if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.tchin) { window.webkit.messageHandlers.tchin.postMessage(texte) } } catch (_) {}
                try { if (window.TchinAndroid && window.TchinAndroid.postMessage) { window.TchinAndroid.postMessage(texte) } } catch (_) {}
                try { if (window.TchinFlutter && window.TchinFlutter.postMessage) { window.TchinFlutter.postMessage(texte) } } catch (_) {}
            };
            (function () {
                let avant = 0;
                const racine = () => document.querySelector('.rc-wrap') || document.body;
                const dire = () => {
                    const h = Math.ceil(racine().getBoundingClientRect().height);
                    if (h > 40 && Math.abs(h - avant) > 1) { avant = h; window.tchinEnvoyer({ type: 'hauteur', h: h }) }
                };
                document.addEventListener('alpine:initialized', () => {
                    setTimeout(() => {
                        dire();
                        if (window.ResizeObserver) { new ResizeObserver(dire).observe(racine()) }
                        if (window.MutationObserver) { new MutationObserver(() => setTimeout(dire, 30)).observe(racine(), { subtree: true, attributes: true, childList: true }) }
                    }, 30);
                    window.tchinEnvoyer({ type: 'pret' });
                    const statut = @js($lien->statut);
                    if (statut === 'paye') { window.tchinEnvoyer({ status: 'success' }) }
                    else if (statut === 'en_cours') { window.tchinEnvoyer({ status: 'pending' }) }
                    else if (statut === 'echoue' || statut === 'annule') { window.tchinEnvoyer({ status: 'failed' }) }
                });
                window.addEventListener('load', dire);
            })();
        </script>
    @endif

    <div class="rc-wrap flex min-h-[100dvh] items-start justify-center px-3 pb-4 pt-4 sm:px-6 lg:items-center">
    <div class="rc-shell mx-auto w-full max-w-md lg:flex lg:max-w-4xl lg:items-center" x-data="recevoirChoix(@js($cfg))">

        {{-- ---------- Carte noire : l'application qui envoie, et combien ---------- --}}
        <div class="rc-side relative mx-3 overflow-hidden rounded-[1.75rem] bg-ink px-5 pb-10 pt-5 text-brand-50 sm:mx-6 lg:mx-0 lg:my-9 lg:flex lg:w-[47%] lg:shrink-0 lg:flex-col lg:rounded-[2rem] lg:py-9 lg:pl-9 lg:pr-16">
            <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 40% auto repeat; opacity: .06"></span>
            <div class="relative flex items-center gap-3">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="h-11 w-11 shrink-0 rounded-full bg-white object-cover">
                @else
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-500 text-lg text-ink">{{ mb_strtoupper(mb_substr($nom, 0, 1)) }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate">{{ $nom }}</p>
                    <p class="truncate text-[0.7273rem] text-brand-50/55">vous envoie de l’argent</p>
                </div>
                <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="Tchin" data-tchin-symbole class="h-[1.2121rem] w-auto opacity-70">
            </div>
            @if ($lien->test())
                <p class="relative mt-4 rounded-2xl bg-amber-100 px-4 py-2 text-[0.7273rem] text-amber-800">Mode test : aucun argent réel ne sera envoyé.</p>
            @endif
            @if ($lien->description || $lien->message)
                <p class="relative mt-4 text-[0.8485rem] leading-relaxed text-brand-50/75 lg:mt-6" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden">{{ $lien->description ?: $lien->message }}</p>
            @endif
            <p class="relative mt-4 leading-none tabular-nums lg:mt-6"><span class="text-[2.25rem] tracking-tight">{{ $montant }}</span> <span class="text-base text-brand-300">FCFA</span></p>
            <p class="relative mt-5 text-[0.6667rem] leading-relaxed text-brand-50/50 lg:mt-auto lg:pt-6">{{ $fraisMarchand ? 'Les frais sont payés par '.$nom.' : vous recevez ce montant.' : 'Les frais du versement sont déduits de ce montant.' }} Le lien ne sert qu’une fois.</p>
        </div>

        {{-- ---------- Carte blanche : où recevoir ---------- --}}
        <div class="rc-main relative z-10 -mt-6 rounded-[1.75rem] border border-ink/10 bg-white p-5 shadow-warm sm:p-6 lg:-ml-12 lg:mt-0 lg:flex lg:flex-1 lg:flex-col lg:rounded-[2rem] lg:p-9">
        @if ($feuille)
            <div class="mb-4 hidden justify-end lg:flex">
                <button type="button" x-on:click="window.tchinEnvoyer({ type: 'fermer' })" class="whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10">Fermer</button>
            </div>
        @endif
        {{-- Téléphone, dans la feuille : l'en-tête compact (l'application, le montant, Fermer). --}}
        <div class="rc-entete items-center gap-3" style="padding: 1.0909rem 1.0909rem 0">
            @if ($logo)
                <img src="{{ $logo }}" alt="" class="h-10 w-10 shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">
            @else
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-brand-50">{{ mb_strtoupper(mb_substr($nom, 0, 1)) }}</span>
            @endif
            <div class="min-w-0 flex-1 leading-tight">
                <p class="truncate text-base">{{ $nom }}</p>
                <p class="truncate text-[0.6667rem] text-ink/50">vous envoie{{ $lien->test() ? ' · mode test' : '' }}</p>
            </div>
            <p class="shrink-0 text-right leading-none tabular-nums"><span class="text-xl">{{ $montant }}</span> <span class="text-[0.7273rem] text-brand-500">FCFA</span></p>
            @if ($feuille)
                <button type="button" x-on:click="window.tchinEnvoyer({ type: 'fermer' })" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10">Fermer</button>
            @endif
        </div>

        <div class="rc-corps">
            @if ($lien->statut === 'paye')
                <div class="py-4 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-green-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-7 w-7"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <p class="mt-4 text-xl">Argent envoyé</p>
                    <p class="mt-1 text-sm text-ink/55">{{ $lien->montantTexte((float) $lien->net) }} {{ ($lien->beneficiaire['moyen'] ?? '') === 'momo' ? 'sur le '.($lien->beneficiaire['telephone'] ?? 'numéro indiqué') : 'vers votre portefeuille' }}.</p>
                </div>
            @elseif ($lien->statut === 'en_cours')
                <div class="py-4 text-center" x-init="suivre()">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-brand-100"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-7 w-7 text-brand-500"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <p class="mt-4 text-xl">Envoi en cours</p>
                    <p class="mt-1 text-sm text-ink/55">{{ $lien->net ? $lien->montantTexte((float) $lien->net).' arrivent' : 'L’argent arrive' }} d’ici quelques minutes.</p>
                </div>
            @elseif ($lien->statut === 'echoue')
                <div class="py-4 text-center">
                    <p class="text-xl">L’envoi n’a pas abouti</p>
                    <p class="mt-1 text-sm text-ink/55">Rien n’a été perdu. Prévenez {{ $nom }} pour qu’il vous renvoie l’argent.</p>
                </div>
            @elseif ($lien->statut === 'annule')
                <div class="py-4 text-center">
                    <p class="text-xl">Versement annulé</p>
                    <p class="mt-1 text-sm text-ink/55">{{ $nom }} a annulé ce versement.</p>
                </div>
            @else
                <form method="POST" action="{{ route('retrait.lien.retirer', $lien->token).$qs }}" x-on:submit="envoi = true">
                    @csrf
                    <input type="hidden" name="moyen" x-bind:value="mode">
                    <div class="flex items-center justify-between gap-3">
                        <p class="min-w-0 truncate text-base">Où recevoir ?</p>
                        <span x-show="cfg.moyens.length > 1" class="flex shrink-0 rounded-full bg-ink/[0.06] p-0.5 text-[0.7273rem]">
                            <template x-for="m in cfg.moyens" :key="'m' + m">
                                <button type="button" x-on:click="mode = m" class="whitespace-nowrap rounded-full px-3 py-1.5 transition-colors" x-bind:class="{ 'bg-ink text-brand-50': mode === m, 'text-ink/60': mode !== m }" x-text="m === 'momo' ? 'Mobile Money' : 'Crypto'"></button>
                            </template>
                        </span>
                    </div>
                    @error('retrait')<p class="mt-3 rounded-2xl bg-red-50 px-4 py-2.5 text-sm text-red-600">{{ $message }}</p>@enderror

                    {{-- Mobile Money : le pays, puis le réseau et le numéro sur une ligne, puis le récapitulatif. --}}
                    <div x-show="mode === 'momo'">
                        <input type="hidden" name="pays" x-bind:value="mode === 'momo' ? pays : ''">
                        <input type="hidden" name="methode" x-bind:value="mode === 'momo' ? methode : ''">
                        <div class="mt-3" x-on:click.outside="paysOuvert = false">
                            <button type="button" x-on:click="paysOuvert = !paysOuvert; reseauxOuverts = false" class="flex w-full items-center gap-3 rounded-full bg-white py-2 pl-4 pr-4 text-left ring-1 ring-ink/15 transition hover:ring-ink/30">
                                <img x-show="paysObj()" x-bind:src="paysObj() ? paysObj().drapeau : ''" alt="" class="h-6 w-6 shrink-0 object-contain">
                                <span class="min-w-0 flex-1 truncate text-sm" x-bind:class="{ 'text-ink/45': !pays }" x-text="paysObj() ? paysObj().nom : 'Choisissez le pays'"></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: paysOuvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <div x-show="paysOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                <template x-for="p in cfg.pays" :key="p.code">
                                    <button type="button" x-on:click="if (pays !== p.code) { methode = ((cfg.reseaux[p.code] || [])[0] || {}).code || '' } pays = p.code; paysOuvert = false" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': pays === p.code }">
                                        <img x-bind:src="p.drapeau" alt="" class="h-6 w-6 shrink-0 object-contain">
                                        <span class="min-w-0 flex-1 truncate text-sm" x-text="p.nom"></span>
                                        <span class="shrink-0 text-[0.7273rem] text-brand-50/50" x-text="p.dial"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="mt-2 flex items-center gap-2 rounded-full bg-white py-1.5 pl-1.5 pr-4 ring-1 ring-ink/15" x-show="pays && !paysOuvert" x-cloak>
                            <button type="button" x-on:click="reseauxOuverts = !reseauxOuverts" class="flex shrink-0 items-center gap-1 rounded-full bg-brand-50 py-1 pl-1 pr-2 transition hover:bg-ink/5" x-bind:aria-label="reseau() ? reseau().nom : 'Choisir le réseau'">
                                <img x-show="reseau()" x-bind:src="reseau() ? reseau().logo : ''" alt="" class="h-7 w-7 rounded-full bg-white object-contain">
                                <span x-show="!reseau()" class="px-1.5 text-[0.7273rem] text-ink/60">Réseau</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5 text-ink/50 transition" x-bind:style="{ transform: reseauxOuverts ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <span class="shrink-0 text-sm text-ink/50" x-text="paysObj() ? paysObj().dial : ''"></span>
                            <input type="tel" inputmode="numeric" name="telephone" x-model="telephone" placeholder="Votre numéro" class="min-w-0 flex-1 bg-transparent py-1.5 text-sm outline-none">
                        </div>
                        <div x-show="reseauxOuverts && pays && !paysOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                            <template x-for="m in (cfg.reseaux[pays] || [])" :key="m.code">
                                <button type="button" x-on:click="methode = m.code; reseauxOuverts = false" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': methode === m.code }">
                                    <img x-bind:src="m.logo" alt="" class="h-7 w-7 shrink-0 rounded-full bg-white object-contain">
                                    <span class="min-w-0 flex-1 truncate text-sm" x-text="m.nom"></span>
                                    <span class="shrink-0 text-[0.7273rem] text-brand-50/50" x-text="'reçoit ' + nb(m.net) + ' F'"></span>
                                </button>
                            </template>
                        </div>
                        <div class="mt-2 space-y-1 rounded-3xl bg-brand-50 px-4 py-2.5 text-sm" x-show="reseau() && !paysOuvert && !reseauxOuverts" x-cloak>
                            <div class="flex justify-between"><span class="text-ink/55">Frais</span><span x-text="cfg.fraisMarchand ? 'payés par ' + @js($nom) : nb(reseau() ? reseau().frais : 0) + ' F'"></span></div>
                            <div class="flex justify-between"><span class="text-ink/55">Vous recevez</span><span x-text="nb(reseau() ? reseau().net : 0) + ' F'"></span></div>
                        </div>
                    </div>

                    {{-- Crypto : la crypto (liste faite main), puis l'adresse. --}}
                    <div x-show="mode === 'crypto'" x-cloak>
                        <input type="hidden" name="devise" x-bind:value="mode === 'crypto' ? devise : ''">
                        <div class="mt-3" x-on:click.outside="cxOuvert = false">
                            <button type="button" x-on:click="cxOuvert = !cxOuvert" class="flex w-full items-center gap-3 rounded-full bg-white py-1.5 pl-1.5 pr-4 text-left ring-1 ring-ink/15 transition hover:ring-ink/30">
                                <img x-show="cx()" x-bind:src="cx() ? cx().logo : ''" alt="" class="h-8 w-8 shrink-0 rounded-full">
                                <span class="min-w-0 flex-1 truncate text-sm" x-bind:class="{ 'pl-3 text-ink/45': !cx() }" x-text="cx() ? cx().nom : 'Choisissez la crypto'"></span>
                                <span x-show="cx()" class="shrink-0 text-sm tabular-nums" x-text="cx() ? '≈ ' + nc(cx().unites) + ' ' + cx().code : ''"></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: cxOuvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <div x-show="cxOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                <template x-for="c in cfg.cryptos" :key="'c' + c.code">
                                    <button type="button" x-on:click="if (c.unites >= c.minimum) { devise = c.code; cxOuvert = false }" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2 text-left transition hover:bg-brand-50/10"
                                            x-bind:class="{ 'bg-brand-50/15': devise === c.code, 'cursor-not-allowed opacity-40': c.unites < c.minimum }">
                                        <img x-bind:src="c.logo" alt="" class="h-7 w-7 shrink-0 rounded-full">
                                        <span class="min-w-0 flex-1 truncate text-sm" x-text="c.nom"></span>
                                        <span class="shrink-0 text-[0.7273rem] text-brand-50/60" x-text="c.unites >= c.minimum ? '≈ ' + nc(c.unites) + ' ' + c.code : 'montant trop petit'"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div x-show="cx() && !cxOuvert" x-cloak class="mt-2 flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/15 focus-within:ring-ink/40">
                            <input name="adresse" x-model="adresse" autocomplete="off" spellcheck="false" x-bind:placeholder="'Votre adresse ' + (cx() ? cx().code : '')" class="min-w-0 flex-1 bg-transparent py-1 text-sm outline-none">
                            <button type="button" x-on:click="coller()" class="flex shrink-0 items-center gap-1 whitespace-nowrap rounded-full bg-ink px-3 py-1.5 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><rect x="8" y="3.5" width="8" height="4" rx="1"/><path d="M8 5.5H6.5A1.5 1.5 0 0 0 5 7v12a1.5 1.5 0 0 0 1.5 1.5h11A1.5 1.5 0 0 0 19 19V7a1.5 1.5 0 0 0-1.5-1.5H16" stroke-linecap="round"/></svg>Coller
                                </button>
                        </div>
                        <input x-show="devise === 'GRAM' && !cxOuvert" x-cloak name="memo" maxlength="120" placeholder="Mémo (si votre plateforme le demande)" class="mt-2 w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                        <p x-show="cx() && !cxOuvert" x-cloak class="mt-2 px-1 text-[0.6667rem] leading-relaxed text-ink/55"
                           x-text="(cfg.fraisMarchand ? 'Frais payés par ' + @js($nom) + ' : vous recevez ≈ ' + nc(cx() ? cx().unites : 0) + ' ' + devise + '.' : 'Frais déduits : ' + pct(cx() ? cx().taux : 0) + ' % + le coût du réseau.') + ' Vérifiez l’adresse et le réseau : un envoi en crypto ne s’annule pas.'"></p>
                    </div>

                    <button type="submit" x-bind:disabled="!pret() || envoi" x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': pret() && !envoi, 'cursor-not-allowed bg-ink/20 text-ink/40': !pret() || envoi }"
                            class="mt-4 w-full whitespace-nowrap rounded-full py-3 text-sm transition-colors" x-text="envoi ? 'Envoi…' : 'Recevoir'">Recevoir</button>
                </form>
            @endif
            <p class="mt-4 px-2 text-center text-[0.6061rem] leading-relaxed text-ink/45">Vérifiez bien votre numéro ou votre adresse : un envoi vers un mauvais numéro ou une mauvaise adresse ne peut être ni annulé ni remboursé.</p>
            <a href="{{ config('tchin.url', 'https://tchin.tech') }}" data-tchin-marque target="_blank" rel="noopener" class="mt-2 flex items-center justify-center gap-2 opacity-80 transition-opacity hover:opacity-100">
                <span class="text-[0.6061rem] uppercase tracking-[0.16em] text-ink/45">Versement sécurisé par</span>
                <img src="{{ \App\Models\Setting::get('logo', config('tchin.logo')) }}" alt="Tchin" class="h-4 w-auto object-contain">
            </a>
        </div>
        </div>
    </div>
    </div>

    <script>
        function recevoirChoix(cfg) {
            return {
                cfg: cfg, envoi: false, paysOuvert: false, reseauxOuverts: false, cxOuvert: false,
                mode: cfg.old.moyen && cfg.moyens.includes(cfg.old.moyen) ? cfg.old.moyen : cfg.moyens[0],
                pays: cfg.old.pays || (cfg.pays.length === 1 ? cfg.pays[0].code : ''),
                methode: cfg.old.methode || '', telephone: cfg.old.telephone || '',
                devise: cfg.old.devise || '', adresse: cfg.old.adresse || '',
                nb(n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n || 0)) },
                nc(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 6 }).format(n || 0) },
                pct(t) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format((t || 0) * 100) },
                paysObj() { return this.cfg.pays.find((x) => x.code === this.pays) || null },
                reseau() { return (this.cfg.reseaux[this.pays] || []).find((m) => m.code === this.methode) || null },
                cx() { return this.cfg.cryptos.find((c) => c.code === this.devise) || null },
                pret() {
                    if (this.mode === 'momo') { return !!this.reseau() && this.telephone.replace(/\D/g, '').length >= 8 }
                    return !!this.cx() && this.adresse.trim().length >= 20;
                },
                coller() {
                    if (!navigator.clipboard || !navigator.clipboard.readText) { if (window.toast) { window.toast('Appuyez longuement dans le champ pour coller.') } return }
                    navigator.clipboard.readText().then((t) => { t = String(t || '').trim(); if (t) { this.adresse = t } }).catch(() => { if (window.toast) { window.toast('Appuyez longuement dans le champ pour coller.') } });
                },
                suivre() {
                    const t = setInterval(async () => {
                        try {
                            const r = await fetch(this.cfg.urlEtat, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                            const j = await r.json();
                            if (j.statut !== 'en_cours') { clearInterval(t); window.location.reload() }
                        } catch (_) {}
                    }, 5000);
                },
            };
        }
    </script>
</x-layouts.base>
