@php
    /*
     * La page du bénéficiaire d'un lien de retrait (18 oct. 2026) : à gauche qui envoie et combien,
     * à droite où recevoir (Mobile Money : pays, réseau, numéro ; crypto : adresse), avec ce qui
     * arrive vraiment, frais déduits. Puis le suivi, la réussite ou l'échec.
     */
    $de = $lien->user?->business_name ?: 'Un marchand Tchin';
    $initiale = mb_strtoupper(mb_substr($de, 0, 1));
    $photo = $lien->user && method_exists($lien->user, 'avatarUrl') ? $lien->user->avatarUrl() : null;
    $cfg = [
        'pays' => $pays, 'reseaux' => $reseaux, 'devise' => $lien->devise, 'montant' => (float) $lien->montant,
        'taux' => $crypto['taux'] ?? 0, 'urlEtat' => route('retrait.lien.etat', $lien->token),
        'old' => ['pays' => old('pays'), 'methode' => old('methode'), 'telephone' => old('telephone'), 'adresse' => old('adresse')],
    ];
    // Dans la feuille du kit (TchinPay.receive, 19 oct. 2026) : sur le site ou l'appli du marchand,
    // compacte, à la hauteur de son contenu ; le pont dit au kit où en est le retrait.
    $feuille = request()->boolean('embed') && request('vue') === 'feuille';
    $qs = $feuille ? '?embed=1&vue=feuille' : '';
    $montantGros = $lien->moyen === 'momo' ? number_format((int) $lien->montant, 0, ',', "\u{00A0}") : rtrim(rtrim(number_format((float) $lien->montant, 6, ',', "\u{00A0}"), '0'), ',');
@endphp
<x-layouts.base :title="'Recevoir de '.$de" :description="$de.' vous envoie '.$montantGros.' '.($lien->moyen === 'momo' ? 'F CFA' : $lien->devise).' : choisissez où le recevoir, en Mobile Money ou en crypto. Avec Tchin.'">
    <x-slot:head>
        @include('pay.apparence')
        <style>body{background:{{ $feuille ? '#FFFFFF' : '#FDF6EC' }};color:#161616;font-family:'Slabo 27px',Georgia,'Times New Roman',serif;margin:0}</style>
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
                const racine = () => document.querySelector('[x-data^="retraitLien"]') || document.body;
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

    <div class="{{ $feuille ? 'bg-white' : 'min-h-[100dvh] bg-brand-50' }}" x-data="retraitLien(@js($cfg))">
        @if ($feuille)
            {{-- L'en-tête de la feuille : qui envoie, combien, et Fermer. --}}
            <div class="flex items-center gap-3" style="padding: 1.0909rem 1.0909rem 0">
                @if ($photo)
                    <img src="{{ $photo }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
                @else
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-500 text-lg text-ink">{{ $initiale }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[0.7879rem]">{{ $lien->titre ?: $de }} <span class="text-ink/50">{{ $lien->titre ? '· '.$de : 'vous envoie' }}</span></p>
                    <p class="truncate leading-none" style="margin-top: .2424rem"><span class="text-[1.4545rem] tracking-tight">{{ $montantGros }}</span> <span class="text-[0.7879rem] text-brand-500">{{ $lien->moyen === 'momo' ? 'FCFA' : $lien->devise }}</span></p>
                </div>
                <button type="button" x-on:click="window.tchinEnvoyer({ type: 'fermer' })" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 text-[0.7273rem] transition hover:bg-ink/10" style="padding: .4242rem .8485rem">Fermer</button>
            </div>
            @if ($lien->test())
                <p class="rounded-2xl bg-amber-100 text-[0.6667rem] text-amber-800" style="margin: .7273rem 1.0909rem 0; padding: .4848rem .9091rem">Mode test : aucun argent réel ne sera envoyé.</p>
            @endif
        @endif
        <div class="{{ $feuille ? '' : 'flex min-h-[100dvh] items-start justify-center px-3 pb-4 pt-4 sm:px-6 lg:items-center' }}">
            <div class="{{ $feuille ? 'w-full' : 'mx-auto w-full max-w-md lg:flex lg:max-w-4xl lg:items-center' }}">

                @unless ($feuille)
                {{-- Volet 1 : qui envoie, combien --}}
                <div class="relative mx-3 overflow-hidden rounded-[1.75rem] bg-ink px-5 pb-10 pt-5 text-brand-50 sm:mx-6 lg:mx-0 lg:my-9 lg:w-[47%] lg:shrink-0 lg:rounded-[2rem] lg:py-9 lg:pl-9 lg:pr-16">
                    <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 40% auto repeat; opacity: .06"></span>
                    {{-- 19 oct. 2026 (comme le lien de paiement) : en tête l'image et le titre du lien, l'expéditeur dessous. --}}
                    <div class="relative flex items-center gap-3">
                        @if ($lien->titre ? $lien->imageUrl() : $photo)
                            <img src="{{ $lien->titre ? $lien->imageUrl() : $photo }}" alt="" class="h-11 w-11 shrink-0 rounded-full bg-white object-cover">
                        @else
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-500 text-lg text-ink">{{ mb_strtoupper(mb_substr($lien->titre ?: $de, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate">{{ $lien->titre ?: $de }}</p>
                            <p class="truncate text-[0.7273rem] text-brand-50/55">{{ $lien->titre ? $de.' vous envoie de l’argent' : 'vous envoie de l’argent' }}</p>
                        </div>
                        <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="Tchin" data-tchin-symbole class="h-[1.2121rem] w-auto opacity-70">
                    </div>
                    @if ($lien->test())
                        <p class="relative mt-4 rounded-2xl bg-amber-100 px-4 py-2 text-[0.7273rem] text-amber-800">Mode test : aucun argent réel ne sera envoyé.</p>
                    @endif
                    @if ($lien->description)
                        <p class="relative mt-4 text-[0.8485rem] leading-relaxed text-brand-50/75" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden">{{ $lien->description }}</p>
                    @endif
                    <p class="relative mt-4 leading-none"><span class="text-[2.25rem] tracking-tight">{{ $lien->moyen === 'momo' ? number_format((int) $lien->montant, 0, ',', "\u{00A0}") : rtrim(rtrim(number_format((float) $lien->montant, 6, ',', "\u{00A0}"), '0'), ',') }}</span> <span class="text-base text-brand-300">{{ $lien->moyen === 'momo' ? 'FCFA' : $lien->devise }}</span></p>
                    @if ($lien->message)
                        <p class="relative mt-4 text-sm italic text-brand-50/70">« {{ $lien->message }} »</p>
                    @endif
                    <p class="relative mt-6 text-[0.6667rem] leading-relaxed text-brand-50/50">Les frais du retrait sont déduits de ce montant. Le lien ne sert qu’une fois.</p>
                </div>
                @endunless

                {{-- Volet 2 : où recevoir, ou l'état --}}
                <div @class(['relative z-10 -mt-6 rounded-[1.75rem] border border-ink/10 bg-white p-5 shadow-warm sm:p-6 lg:-ml-12 lg:mt-0 lg:flex-1 lg:rounded-[2rem] lg:p-9' => ! $feuille, 'bg-white' => $feuille])
                     @if ($feuille) style="padding: 1.0909rem" @endif>
                    @if ($lien->statut === 'paye')
                        <div class="py-4 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-green-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-7 w-7"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            <p class="mt-4 text-xl">Argent envoyé</p>
                            <p class="mt-1 text-sm text-ink/55">{{ $lien->montantTexte((float) $lien->net) }} {{ $lien->moyen === 'momo' ? 'sur le '.($lien->beneficiaire['telephone'] ?? 'numéro indiqué') : 'vers votre portefeuille' }}.</p>
                        </div>
                    @elseif ($lien->statut === 'en_cours')
                        <div class="py-4 text-center" x-init="suivre()">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-brand-100"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-7 w-7 text-brand-500"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            <p class="mt-4 text-xl">Envoi en cours</p>
                            <p class="mt-1 text-sm text-ink/55">{{ $lien->net ? $lien->montantTexte((float) $lien->net).' arrivent' : 'L’argent arrive' }} d’ici quelques minutes. Cette page se met à jour toute seule.</p>
                        </div>
                    @elseif ($lien->statut === 'echoue')
                        <div class="py-4 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-red-50 text-red-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-7 w-7"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg></span>
                            <p class="mt-4 text-xl">L’envoi n’a pas abouti</p>
                            <p class="mt-1 text-sm text-ink/55">Rien n’a été perdu : l’argent est revenu au marchand. Prévenez {{ $de }} pour qu’il vous renvoie un lien.</p>
                        </div>
                    @elseif ($lien->statut === 'annule')
                        <div class="py-4 text-center">
                            <p class="text-xl">Lien annulé</p>
                            <p class="mt-1 text-sm text-ink/55">{{ $de }} a annulé ce lien de retrait.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('retrait.lien.retirer', $lien->token).$qs }}" x-on:submit="envoi = true">
                            @csrf
                            <p class="text-[1.15rem] lg:text-[1.25rem]">Où recevez-vous l’argent ?</p>
                            @error('retrait')<p class="mt-3 rounded-2xl bg-red-50 px-4 py-2.5 text-sm text-red-600">{{ $message }}</p>@enderror

                            @if ($lien->moyen === 'momo')
                                <input type="hidden" name="pays" x-bind:value="pays">
                                <input type="hidden" name="methode" x-bind:value="methode">
                                {{-- Le pays : liste déroulante faite main (comme « Envoyer de l'argent ») ; elle s'ouvre
                                     à la place des réseaux et du numéro, la page ne défile pas. --}}
                                <div class="mt-4" x-on:click.outside="ouvert = false">
                                    <button type="button" x-on:click="ouvert = !ouvert" class="flex w-full items-center gap-3 rounded-full bg-white py-2 pl-4 pr-4 text-left ring-1 ring-ink/15 transition hover:ring-ink/30">
                                        <img x-show="paysObj()" x-bind:src="paysObj() ? paysObj().drapeau : ''" alt="" class="h-6 w-6 shrink-0 object-contain">
                                        <span class="min-w-0 flex-1 truncate text-sm" x-bind:class="{ 'text-ink/45': !pays }" x-text="paysObj() ? paysObj().nom : 'Choisissez le pays'"></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: ouvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </button>
                                    <div x-show="ouvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                        <template x-for="p in cfg.pays" :key="p.code">
                                            <button type="button" x-on:click="if (pays !== p.code) { methode = ((cfg.reseaux[p.code] || [])[0] || {}).code || '' } pays = p.code; ouvert = false; reseauxOuverts = false" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': pays === p.code }">
                                                <img x-bind:src="p.drapeau" alt="" class="h-6 w-6 shrink-0 object-contain">
                                                <span class="min-w-0 flex-1 truncate text-sm" x-text="p.nom"></span>
                                                <span class="shrink-0 text-[0.7273rem] text-brand-50/50" x-text="p.dial"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                {{-- Le réseau et le numéro sur UNE ligne (18 oct. 2026) : le logo du réseau à gauche
                                     (le toucher ouvre la liste des réseaux, à la place du récapitulatif), puis l'indicatif et le numéro. --}}
                                <div class="mt-2 flex items-center gap-2 rounded-full bg-white py-1.5 pl-1.5 pr-4 ring-1 ring-ink/15" x-show="pays && !ouvert" x-cloak>
                                    <button type="button" x-on:click="reseauxOuverts = !reseauxOuverts" class="flex shrink-0 items-center gap-1 rounded-full bg-brand-50 py-1 pl-1 pr-2 transition hover:bg-ink/5" x-bind:aria-label="reseau() ? reseau().nom : 'Choisir le réseau'">
                                        <img x-show="reseau()" x-bind:src="reseau() ? reseau().logo : ''" alt="" class="h-7 w-7 rounded-full bg-white object-contain">
                                        <span x-show="!reseau()" class="px-1.5 text-[0.7273rem] text-ink/60">Réseau</span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5 text-ink/50 transition" x-bind:style="{ transform: reseauxOuverts ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </button>
                                    <span class="shrink-0 text-sm text-ink/50" x-text="dial()"></span>
                                    <input type="tel" inputmode="numeric" name="telephone" x-model="telephone" placeholder="Votre numéro" class="min-w-0 flex-1 bg-transparent py-1.5 text-sm outline-none">
                                </div>
                                <div x-show="reseauxOuverts && pays && !ouvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                    <template x-for="m in (cfg.reseaux[pays] || [])" :key="m.code">
                                        <button type="button" x-on:click="methode = m.code; reseauxOuverts = false" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': methode === m.code }">
                                            <img x-bind:src="m.logo" alt="" class="h-7 w-7 shrink-0 rounded-full bg-white object-contain">
                                            <span class="min-w-0 flex-1 truncate text-sm" x-text="m.nom"></span>
                                            <span class="shrink-0 text-[0.7273rem] text-brand-50/50" x-text="'reçoit ' + nb(m.net) + ' F'"></span>
                                        </button>
                                    </template>
                                </div>
                                <div class="mt-2 space-y-1 rounded-3xl bg-brand-50 px-4 py-2.5 text-sm" x-show="reseau() && !ouvert && !reseauxOuverts" x-cloak>
                                    <div class="flex justify-between"><span class="text-ink/55">Montant</span><span x-text="nb(cfg.montant) + ' F'"></span></div>
                                    <div class="flex justify-between"><span class="text-ink/55">Frais</span><span x-text="'− ' + nb(reseau() ? reseau().frais : 0) + ' F'"></span></div>
                                    <div class="flex justify-between border-t border-ink/10 pt-1.5"><span>Vous recevez</span><span class="text-brand-500" x-text="nb(reseau() ? reseau().net : 0) + ' F'"></span></div>
                                </div>
                                <button type="submit" x-bind:disabled="!pret() || envoi" x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': pret() && !envoi, 'cursor-not-allowed bg-ink/20 text-ink/40': !pret() || envoi }"
                                        class="mt-4 w-full rounded-full py-3 text-sm transition-colors" x-text="envoi ? 'Envoi…' : 'Recevoir mon argent'"></button>
                            @else
                                <div class="mt-4 flex items-center gap-3 rounded-full bg-brand-50 p-1.5 pr-4">
                                    <img src="{{ $crypto['logo'] }}" alt="" class="h-7 w-7 shrink-0 rounded-full">
                                    <span class="min-w-0 flex-1 truncate text-sm">{{ $crypto['nom'] }}</span>
                                </div>
                                {{-- L'adresse, et « Coller » (19 oct. 2026) : son adresse copiée dans son portefeuille, un toucher. --}}
                                <div class="mt-3 flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/15 focus-within:ring-ink/40">
                                    <input name="adresse" x-model="adresse" autocomplete="off" spellcheck="false" placeholder="Votre adresse {{ $lien->devise }}" class="min-w-0 flex-1 bg-transparent py-1 text-sm outline-none">
                                    <button type="button" x-on:click="coller()" class="flex shrink-0 items-center gap-1 whitespace-nowrap rounded-full bg-ink px-3 py-1.5 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><rect x="8" y="3.5" width="8" height="4" rx="1"/><path d="M8 5.5H6.5A1.5 1.5 0 0 0 5 7v12a1.5 1.5 0 0 0 1.5 1.5h11A1.5 1.5 0 0 0 19 19V7a1.5 1.5 0 0 0-1.5-1.5H16" stroke-linecap="round"/></svg>Coller
                                </button>
                                </div>
                                @if ($lien->devise === 'GRAM')
                                    <input name="memo" maxlength="120" placeholder="Mémo (si votre plateforme le demande)" class="mt-2 w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                                @endif
                                <p class="mt-2 px-1 text-[0.7273rem] leading-relaxed text-ink/55">Vérifiez bien l’adresse et le réseau ({{ $crypto['nom'] }}) : un envoi en crypto ne peut pas être annulé. Frais déduits : {{ rtrim(rtrim(number_format($crypto['taux'] * 100, 2, ',', ''), '0'), ',') }} % + le coût du réseau.</p>
                                <button type="submit" x-bind:disabled="adresse.trim().length < 20 || envoi" x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': adresse.trim().length >= 20 && !envoi, 'cursor-not-allowed bg-ink/20 text-ink/40': adresse.trim().length < 20 || envoi }"
                                        class="mt-4 w-full rounded-full py-3 text-sm transition-colors" x-text="envoi ? 'Envoi…' : 'Recevoir mes {{ $lien->devise }}'"></button>
                            @endif
                        </form>
                    @endif
                    {{-- « Paiement sécurisé par » et le logo sur une seule ligne (18 oct. 2026). --}}
                    <p class="mt-4 px-2 text-center text-[0.6061rem] leading-relaxed text-ink/45">Vérifiez bien votre numéro ou votre adresse : un envoi vers un mauvais numéro ou une mauvaise adresse ne peut être ni annulé ni remboursé.</p>
                    <a href="{{ config('tchin.url', 'https://tchin.tech') }}" data-tchin-marque target="_blank" rel="noopener" class="mt-2 flex items-center justify-center gap-2 opacity-80 transition-opacity hover:opacity-100">
                        <span class="text-[0.6061rem] uppercase tracking-[0.16em] text-ink/45">Paiement sécurisé par</span>
                        <img src="{{ \App\Models\Setting::get('logo', config('tchin.logo')) }}" alt="Tchin" class="h-4 w-auto object-contain">
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Pas de défilement sur cette page (18 oct. 2026) : tant que tout tient à l'écran, la page est bloquée.
        (function () {
            if (@js($feuille)) { return }
            const bloquer = () => {
                const tient = document.documentElement.scrollHeight <= window.innerHeight + 1;
                document.documentElement.style.overflow = tient ? 'hidden' : '';
                document.body.style.overflow = tient ? 'hidden' : '';
                document.documentElement.style.overscrollBehavior = 'none';
            };
            window.addEventListener('load', bloquer);
            window.addEventListener('resize', bloquer);
            document.addEventListener('alpine:initialized', () => setTimeout(bloquer, 50));
        })();
        function retraitLien(cfg) {
            return {
                cfg: cfg, envoi: false, ouvert: false, reseauxOuverts: false,
                paysObj() { return this.cfg.pays.find((x) => x.code === this.pays) || null },
                pays: cfg.old.pays || (cfg.pays.length === 1 ? cfg.pays[0].code : ''),
                methode: cfg.old.methode || '', telephone: cfg.old.telephone || '', adresse: cfg.old.adresse || '',
                nb(n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n || 0)) },
                dial() { const p = this.cfg.pays.find((x) => x.code === this.pays); return p ? p.dial : '' },
                reseau() { return (this.cfg.reseaux[this.pays] || []).find((m) => m.code === this.methode) || null },
                pret() { return !!this.reseau() && this.telephone.replace(/\D/g, '').length >= 8 },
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
