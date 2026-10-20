@php
    /*
     * Liens de paiement (refaite le 18 oct. 2026, étape 1 de la refonte) : le compteur avec
     * YouTube (vidéo réglée par l'admin, grisé sans vidéo) et Créer sur une ligne, les comptes
     * test (Mobile Money + crypto) dans l'écran de droite sur ordinateur, la liste reliée par la
     * chaîne comme l'accueil, un lien touché = ses actions, la création en étapes.
     */
    use Illuminate\Support\Str;
    $fmt = fn ($n) => number_format((int) $n, 0, ',', "\u{202F}");
    $youtube = \App\Models\Setting::get('liens_youtube');
    $chaine = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/><path d="M3 6.2V11" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/></svg>');
    $moyensNoms = ['momo' => 'Mobile Money', 'crypto' => 'Crypto', 'both' => 'Mobile Money + Crypto'];
    $icFiole = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M9 3h6M12 3v5.2a5 5 0 0 1-.8 2.7L6.6 18a2 2 0 0 0 1.7 3h7.4a2 2 0 0 0 1.7-3l-4.6-7.1a5 5 0 0 1-.8-2.7"/></svg>';
    $icLien = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>';
@endphp
<x-layouts.app title="Liens de paiement">
{{-- Ordinateur large : le compte test s'ouvre dans l'écran de droite (couche transparente,
     /liens?feuille=test) ; la page n'y montre que la feuille. --}}
<script>try { if (document.documentElement.classList.contains('ecran') && new URLSearchParams(window.location.search).get('feuille')) { document.documentElement.classList.add('feuille-seule') } } catch (_) {}</script>
<style>
    html.feuille-seule, html.feuille-seule body, html.feuille-seule body > .motif { background: transparent !important; }
    html.feuille-seule [data-liens] > :not([data-feuille]) { display: none !important; }
    html.feuille-seule main[data-principal] { padding: 0 !important; }
</style>
<div data-liens class="mx-auto w-full max-w-md pb-4 lg:max-w-3xl"
     x-data="linksPage({ ok: @js(session('ok')), createdUrl: @js(session('created_url')), createdTitle: @js(session('created_title')), kyc: @js($kyc), verifyUrl: @js(route('verification')), soldes: @js($soldesRetrait), erreurRetrait: {{ $errors->has('retrait') ? 'true' : 'false' }}, ancien: @js(old()) })"
     x-on:keydown.escape.window="close()">

    {{-- L'en-tête sur une ligne (v2 du 18 oct. 2026 : plus de carte noire) : le titre et le nombre,
         puis les comptes test, la vidéo YouTube (grisée sans vidéo) et Créer. --}}
    <div class="flex items-center gap-2">
        <h1 class="min-w-0 truncate text-[1.0909rem] lg:text-xl">Mes liens</h1>
        <span class="shrink-0 rounded-full bg-ink/5 px-2 py-0.5 text-[0.6667rem] text-ink/60">{{ $links->count() }}</span>
        <span class="flex-1"></span>
        <button type="button" x-on:click="openTest()" aria-label="Comptes test" title="Comptes test" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white p-2 text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-300">{!! $icFiole !!}</button>
        @if ($youtube)
            <a href="{{ $youtube }}" target="_blank" rel="noopener" aria-label="Vidéo : créer un lien" title="Vidéo : créer un lien" class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-white transition hover:brightness-110" style="background:#FF0000">
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><path d="M9.5 8.3v7.4L16 12z"/></svg>
            </a>
        @else
            <span aria-label="Vidéo pas encore disponible" title="La vidéo arrive" class="grid h-9 w-9 shrink-0 cursor-not-allowed place-items-center rounded-full bg-ink/5 text-ink/25">
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><path d="M9.5 8.3v7.4L16 12z"/></svg>
            </span>
        @endif
        <button type="button" x-on:click="create()" class="inline-flex h-9 shrink-0 items-center gap-1 rounded-full bg-ink pl-3 pr-3.5 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
            Créer
        </button>
    </div>

    {{-- Deux onglets (20 oct. 2026, demandé) : les liens pour encaisser, et les retraits envoyés.
         Le dernier onglet ouvert est retenu sur l'appareil. --}}
    <div x-data="{ onglet: (() => { let o = 'liens'; try { o = new URLSearchParams(window.location.search).get('onglet') || localStorage.getItem('tchin_liens_onglet') || 'liens' } catch (_) {} return o === 'retraits' ? 'retraits' : 'liens' })() }"
         x-init="$watch('onglet', (v) => { try { localStorage.setItem('tchin_liens_onglet', v) } catch (_) {} })">
    <div class="mt-3 grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="onglet = 'liens'" x-bind:class="{ 'bg-ink text-brand-50': onglet === 'liens', 'text-ink/60': onglet !== 'liens' }"
                class="flex min-w-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors">
            Encaisser <span class="opacity-60">{{ $links->count() }}</span>
        </button>
        <button type="button" x-on:click="onglet = 'retraits'" x-bind:class="{ 'bg-ink text-brand-50': onglet === 'retraits', 'text-ink/60': onglet !== 'retraits' }"
                class="flex min-w-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors">
            Retraits envoyés <span class="opacity-60">{{ $retraits->count() }}</span>
        </button>
    </div>

    {{-- Les liens en liste (v3 du 18 oct. 2026, demandé : plus de cartes), comme l'accueil :
         l'image, le titre et ses étiquettes, les ventes réelles, le prix et l'état, reliés par la chaîne. --}}
    <div class="mt-2" x-show="onglet === 'liens'">
        @forelse ($links as $l)
            @php
                $arr = ['token' => $l->token, 'title' => $l->title, 'description' => $l->description, 'amount' => $l->amount, 'is_fixed' => $l->is_fixed, 'payment_methods' => $l->payment_methods ?: 'momo', 'env' => $l->env, 'url' => $l->url(), 'logo' => $l->logoUrl(),
                        'kind' => $l->kind ?: 'encaissement', 'editer' => $l->kind === 'formulaire' ? route('liens.formulaires.editer', $l->token) : null, 'reponses' => $l->kind === 'formulaire' ? route('liens.formulaires.reponses', $l->token) : null];
                $ventes = (int) ($l->ventes_count ?? 0);
                $encaisse = (int) ($l->ventes_sum_amount ?? 0);
                $arr += ['ventes' => $ventes, 'encaisse' => $encaisse, 'active' => (bool) $l->active];
                $carteLiens[$l->token] = $arr;
            @endphp
            @unless ($loop->first)
                <div class="relative h-px">
                    <span class="pointer-events-none absolute -top-[0.6061rem] -bottom-[0.6061rem] left-[1.375rem] w-[0.3636rem] -translate-x-1/2"
                          style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center"></span>
                    <span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 bg-ink/10"></span>
                </div>
            @endunless
            <div class="flex items-center gap-3 py-[0.6061rem]">
                <button type="button" x-on:click="openActions(@js($arr))" class="flex min-w-0 flex-1 items-center gap-3 text-left">
                    <span class="relative h-11 w-11 shrink-0">
                        @if ($l->logoUrl())
                            <img src="{{ $l->logoUrl() }}" alt="" class="h-11 w-11 rounded-full bg-white object-cover ring-1 ring-ink/10">
                        @else
                            <span class="grid h-11 w-11 place-items-center rounded-full bg-ink text-sm text-brand-50">{{ Str::upper(Str::substr($l->title, 0, 1)) }}</span>
                        @endif
                        @if ($l->kind === 'formulaire')
                            <span class="absolute -bottom-[0.1212rem] -right-[0.1212rem] grid h-[1.2121rem] w-[1.2121rem] place-items-center rounded-full bg-brand-500 text-ink ring-2 ring-brand-50">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6667rem] w-[0.6667rem]"><path d="M6 3h9l4 4v14H6zM9 11h7M9 15h7"/></svg>
                            </span>
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-1.5">
                            <span class="truncate text-sm">{{ $l->title }}</span>
                            @if ($l->isSandbox())<span class="shrink-0 rounded-full bg-amber-100 px-1.5 py-px text-[0.6061rem] text-amber-700">Test</span>@endif
                        </span>
                        <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">{{ $l->kind === 'formulaire' ? 'Formulaire · ' : '' }}{{ $ventes ? $ventes.' vente'.($ventes > 1 ? 's' : '').' · '.\App\Support\Devises::argent($encaisse) : 'Pas encore de vente' }}</span>
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="block whitespace-nowrap text-sm">{{ $l->amount ? \App\Support\Devises::argent($l->amount) : 'Libre' }}</span>
                        <span class="mt-0.5 block text-[0.6667rem] {{ $l->active ? 'text-green-700' : 'text-ink/40' }}">{{ $l->active ? 'Actif' : 'Désactivé' }}</span>
                    </span>
                </button>
                <button type="button" x-on:click="openShare(@js($arr))" aria-label="Partager" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-50 transition-colors hover:bg-coal">{!! $icLien !!}</button>
            </div>
        @empty
            <button type="button" x-on:click="create()" class="flex w-full items-center gap-3 py-3 text-left">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-dashed border-ink/25 text-ink/40">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm">Créez votre premier lien</span>
                    <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">Partagez-le : vos clients paient en Mobile Money ou en crypto.</span>
                </span>
            </button>
        @endforelse
    </div>

    {{-- Les liens de retrait envoyés (18 oct. 2026), dans leur onglet --}}
    <div class="mt-2" x-show="onglet === 'retraits'" x-cloak>
            @forelse ($retraits as $lr)
                @php
                    [$lbl, $cls] = ['ouvert' => ['En attente', 'text-amber-600'], 'en_cours' => ['En cours', 'text-amber-600'], 'paye' => ['Retiré', 'text-green-700'], 'echoue' => ['Échoué', 'text-red-600'], 'annule' => ['Annulé', 'text-ink/40']][$lr->statut] ?? ['-', 'text-ink/40'];
                    // En Mobile Money, le montant s'affiche dans la devise choisie (20 oct. 2026) ; en crypto, dans sa crypto.
                    $momo = $lr->moyen === 'momo';
                    $texte = $momo ? \App\Support\Devises::argent((int) $lr->montant) : $lr->montantTexte();
                    $ra = ['token' => $lr->token, 'moyen' => $lr->moyen, 'pays' => $lr->pays, 'devise' => $lr->devise, 'montant' => $momo ? (int) $lr->montant : (float) $lr->montant,
                           'email' => $lr->email, 'message' => $lr->message, 'env' => $lr->env, 'statut' => $lr->statut, 'url' => $lr->url(), 'texte' => $texte,
                           'net' => $lr->net, 'netTexte' => $lr->net ? ($momo ? \App\Support\Devises::argent((int) $lr->net) : $lr->montantTexte((float) $lr->net)) : '', 'lbl' => $lbl, 'cls' => $cls,
                           'titre' => $lr->titre, 'description' => $lr->description, 'apercu' => $lr->imageUrl()];
                    $carteRetraits[$lr->token] = $ra;
                @endphp
                @unless ($loop->first)
                    <div class="relative h-px">
                        <span class="pointer-events-none absolute -top-[0.6061rem] -bottom-[0.6061rem] left-[1.375rem] w-[0.3636rem] -translate-x-1/2"
                              style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center"></span>
                        <span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 bg-ink/10"></span>
                    </div>
                @endunless
                <button type="button" x-on:click="voirRetrait(@js($ra))" class="flex w-full items-center gap-3 py-[0.6061rem] text-left">
                    <span class="relative h-11 w-11 shrink-0">
                        @if ($lr->imageUrl())
                            <img src="{{ $lr->imageUrl() }}" alt="" class="h-11 w-11 rounded-full object-cover">
                        @else
                            <span class="grid h-11 w-11 place-items-center rounded-full bg-ink text-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M12 19V5M6 11l6-6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        @endif
                        <span class="absolute -bottom-[0.1212rem] -right-[0.1212rem] grid h-[1.2121rem] w-[1.2121rem] place-items-center overflow-hidden rounded-full bg-white ring-2 ring-brand-50">
                            <img src="{{ $lr->moyen === 'momo' ? asset('images/country/'.(collect(config('operators.countries'))->firstWhere('code', $lr->pays)['flag'] ?? 'tg.svg')) : \App\Services\DepotsCrypto::logo($lr->devise) }}" alt="" class="h-full w-full object-cover">
                        </span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-1.5">
                            <span class="truncate text-sm">{{ $lr->titre ?: $lr->email }}</span>
                            @if ($lr->test())<span class="shrink-0 rounded-full bg-amber-100 px-1.5 py-px text-[0.6061rem] text-amber-700">Test</span>@endif
                        </span>
                        <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">{{ $lr->created_at->fuseau()->locale('fr')->translatedFormat('j M') }} · {{ $lr->moyen === 'momo' ? 'Mobile Money' : $lr->devise }}{{ $lr->titre ? ' · '.$lr->email : '' }}</span>
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="block whitespace-nowrap text-sm">−{{ $texte }}</span>
                        <span class="mt-0.5 block text-[0.6667rem] {{ $cls }}">{{ $lbl }}</span>
                    </span>
                </button>
            @empty
                <button type="button" x-on:click="openRetrait()" class="flex w-full items-center gap-3 py-3 text-left">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-dashed border-ink/25 text-ink/40">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm">Envoyez votre premier retrait</span>
                        <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">Un lien : la personne reçoit l’argent sur son Mobile Money ou en crypto.</span>
                    </span>
                </button>
            @endforelse
    </div>
    </div>

    {{-- ===================== FEUILLES ===================== --}}

    {{-- QUEL LIEN ? (18 oct. 2026) : encaisser, ou envoyer de l'argent (lien de retrait). --}}
    <div x-show="sheet === 'type'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <p class="text-base">Quel lien créer ?</p>
                <div class="mt-4 space-y-2">
                    <button type="button" x-on:click="openCreate()" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-500 text-ink"><x-fin name="money-in-11435454" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                        <span class="min-w-0 flex-1"><span class="block truncate text-sm">Encaisser</span><span class="block truncate text-[0.6667rem] text-ink/50">Vos clients vous paient par ce lien</span></span>
                    </button>
                    <a href="{{ route('liens.formulaires.creer') }}" target="_top" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-300"><x-fin name="invoice-11435427" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                        <span class="min-w-0 flex-1"><span class="block truncate text-sm">Formulaire de paiement</span><span class="block truncate text-[0.6667rem] text-ink/50">Des questions, puis le paiement (prix fixe)</span></span>
                    </a>
                    <button type="button" x-on:click="openRetrait()" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="ui-envoyer" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                        <span class="min-w-0 flex-1"><span class="block truncate text-sm">Envoyer de l’argent</span><span class="block truncate text-[0.6667rem] text-ink/50">Un lien de retrait, envoyé par e-mail</span></span>
                    </button>
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink/5 py-2.5 text-[0.7879rem] transition-colors hover:bg-ink/10">Fermer</button>
            </div>
        </div>
    </div>

    {{-- LIEN DE RETRAIT : 1. Mobile Money ou crypto, 2. le solde et le montant, 3. le bénéficiaire, 4. test ou réel. --}}
    <div x-show="sheet === 'retrait'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <form method="POST" enctype="multipart/form-data" x-bind:action="r.token ? @js(url('/liens/retraits')) + '/' + r.token : @js(route('liens.retraits.store'))">
                    @csrf
                    <input type="hidden" name="moyen" x-bind:value="r.moyen">
                    <input type="hidden" name="pays" x-bind:value="r.moyen === 'momo' ? r.pays : ''">
                    <input type="hidden" name="devise" x-bind:value="r.moyen === 'crypto' ? r.devise : ''">
                    <input type="hidden" name="env" x-bind:value="r.env">
                    <div class="flex items-center gap-2">
                        <button type="button" x-show="rStep > 1 || !r.token" x-on:click="rStep > 1 ? rStep-- : (sheet = 'type')" aria-label="Retour" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <p class="min-w-0 flex-1 truncate text-base" x-text="['', 'Envoyer comment ?', 'Le lien', 'Combien ?', 'À qui ?', 'Test ou réel ?'][rStep]"></p>
                        <span class="shrink-0 text-[0.6667rem] text-ink/45" x-text="rStep + ' / 5'"></span>
                    </div>
                    <div class="mb-4 mt-3 flex gap-1">
                        <template x-for="i in 5" :key="'rs' + i"><span class="h-1 flex-1 rounded-full" x-bind:class="{ 'bg-ink': i <= rStep, 'bg-ink/15': i > rStep }"></span></template>
                    </div>

                    @php
                        // Les logos des réseaux qui versent dans nos pays, et ceux des cryptos (18 oct. 2026).
                        $logosMomo = collect(\App\Support\Pays::codes())->flatMap(fn ($c) => collect(config('operators.methods.'.$c, []))->where('active', true)->pluck('img'))
                            ->unique()->take(5)->map(fn ($i) => asset('images/operators/'.$i))->values();
                    @endphp
                    <div x-show="rStep === 1" class="space-y-2">
                        <button type="button" x-on:click="r.moyen = 'momo'; rStep = 2" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                            <span class="min-w-0 flex-1"><span class="block truncate text-sm">Mobile Money</span><span class="block truncate text-[0.6667rem] text-ink/50">Depuis le solde d’un pays, en F</span></span>
                            <span class="flex shrink-0 -space-x-2">
                                @foreach ($logosMomo as $logo)
                                    <img src="{{ $logo }}" alt="" class="h-8 w-8 rounded-full bg-white object-cover ring-2 ring-white">
                                @endforeach
                            </span>
                        </button>
                        <button type="button" x-on:click="r.moyen = 'crypto'; rStep = 2" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                            <span class="min-w-0 flex-1"><span class="block truncate text-sm">Crypto</span><span class="block truncate text-[0.6667rem] text-ink/50">Depuis votre solde crypto</span></span>
                            <span class="flex shrink-0 -space-x-2">
                                <template x-for="c in soldesR.cryptos" :key="'lc' + c.code">
                                    <img x-bind:src="c.logo" alt="" class="h-8 w-8 rounded-full bg-white ring-2 ring-white">
                                </template>
                            </span>
                        </button>
                    </div>

                    <div x-show="rStep === 2" x-cloak class="space-y-2">
                        {{-- Le lien (19 oct. 2026, demandé) : une image, un titre, une description, comme un lien d'encaissement. --}}
                        <div class="flex items-center gap-3">
                            <label class="relative grid h-14 w-14 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-full bg-white ring-1 ring-ink/15 transition hover:ring-ink/40">
                                <input type="file" name="image" accept="image/*" class="hidden" x-on:change="choisirImageR($event)">
                                <img x-show="r.apercu" x-cloak x-bind:src="r.apercu" alt="" class="absolute inset-0 h-full w-full object-cover">
                                <svg x-show="!r.apercu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5 text-ink/35"><path d="M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-1.5-1.5 1-1a2 2 0 0 1 2.8 0L20 14M5 19h14a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </label>
                            <input name="titre" x-model="r.titre" maxlength="80" placeholder="Titre (ex. Remboursement #12)" class="min-w-0 flex-1 rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                        </div>
                        <textarea name="description" x-model="r.description" maxlength="255" rows="3" placeholder="Description (facultatif) : pourquoi vous envoyez cet argent" class="w-full rounded-3xl bg-white px-4 py-3 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40"></textarea>
                        <p class="px-1 text-[0.6667rem] text-ink/50">Le bénéficiaire les voit sur sa page et dans l’e-mail.</p>
                    </div>

                    <div x-show="rStep === 3" x-cloak class="space-y-2">
                        {{-- Le solde à utiliser : liste déroulante faite main (pays ou crypto), avec ce qu'il y a dessus. --}}
                        {{-- La liste s'ouvre À LA PLACE du montant (pas par-dessus) : la feuille ne défile pas. --}}
                        <div x-on:click.outside="rOuvert = false">
                            <button type="button" x-on:click="rOuvert = !rOuvert" class="flex w-full items-center gap-3 rounded-full bg-white py-1.5 pl-3 pr-4 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                                <img x-bind:src="r.moyen === 'momo' ? (paysR() || {}).drapeau : (cryptoR() || {}).logo" alt="" class="h-8 w-8 shrink-0 object-contain" x-bind:class="{ 'rounded-full': r.moyen !== 'momo' }">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm" x-text="r.moyen === 'momo' ? ('Solde ' + ((paysR() || {}).nom || '')) : ((cryptoR() || {}).nom || '')"></span>
                                    <span class="block truncate text-[0.6667rem] text-ink/50" x-text="'Disponible : ' + (r.moyen === 'momo' ? nb(soldeR()) + ' F' : nbc(soldeR()) + ' ' + r.devise)"></span>
                                </span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: rOuvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <div x-show="rOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                <template x-for="o in (r.moyen === 'momo' ? soldesR.pays : soldesR.cryptos)" :key="'so' + o.code">
                                    <button type="button" x-on:click="r.moyen === 'momo' ? (r.pays = o.code) : (r.devise = o.code); r.montant = ''; rOuvert = false"
                                            class="flex w-full items-center gap-3 rounded-2xl px-2.5 py-2 text-left transition hover:bg-brand-50/10"
                                            x-bind:class="{ 'bg-brand-50/15': (r.moyen === 'momo' ? r.pays : r.devise) === o.code }">
                                        <img x-bind:src="o.drapeau || o.logo" alt="" class="h-6 w-6 shrink-0 object-contain" x-bind:class="{ 'rounded-full': !o.drapeau }">
                                        <span class="min-w-0 flex-1 truncate text-sm" x-text="r.moyen === 'momo' ? o.nom : o.nom"></span>
                                        <span class="shrink-0 text-[0.7273rem] text-brand-50/60" x-text="r.moyen === 'momo' ? nb(o.solde) + ' F' : nbc(o.solde) + ' ' + o.code"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Le montant : jamais plus que ce que le solde contient. --}}
                        <div x-show="!rOuvert" class="rounded-3xl bg-white px-4 py-3 ring-1 ring-ink/10">
                            <div class="flex items-center justify-between">
                                <span class="text-[0.6667rem] text-ink/55">Montant à envoyer</span>
                                <button type="button" x-on:click="r.montant = soldeR()" class="text-[0.6667rem] text-brand-500" x-show="soldeR() > 0">Tout</button>
                            </div>
                            <div class="mt-1 flex items-baseline gap-2">
                                <input type="number" inputmode="decimal" step="any" min="0" x-bind:max="soldeR()" name="montant" x-model="r.montant" x-on:input="plafonner()" placeholder="0" class="w-full bg-transparent text-2xl tracking-tight outline-none">
                                <span class="shrink-0 text-sm text-ink/45" x-text="r.moyen === 'momo' ? 'F' : r.devise"></span>
                            </div>
                        </div>
                        <p x-show="!rOuvert" class="px-1 text-[0.6667rem]" x-bind:class="{ 'text-red-600': soldeR() <= 0, 'text-ink/50': soldeR() > 0 }"
                           x-text="soldeR() <= 0 ? 'Ce solde est vide : choisissez-en un autre.' : (r.moyen === 'momo' ? 'À partir de 500 F. Les frais sont pris dans ce montant, chez le bénéficiaire.' : 'Les frais (1 % + réseau) sont pris dans ce montant.')"></p>
                    </div>

                    <div x-show="rStep === 4" x-cloak class="space-y-2">
                        {{-- L'e-mail, avec le logo de son domaine (Gmail, Yahoo, l'entreprise…). --}}
                        <div class="flex items-center gap-2 rounded-full bg-white p-1.5 pr-4 ring-1 ring-ink/15 focus-within:ring-ink/40">
                            <span class="grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-50">
                                <img x-show="domaineR()" x-bind:src="domaineR() ? 'https://www.google.com/s2/favicons?sz=64&domain=' + domaineR() : ''" alt="" class="h-5 w-5 object-contain" x-on:error="$el.style.display = 'none'" x-on:load="$el.style.display = ''">
                                <svg x-show="!domaineR()" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-ink/40"><rect x="3.5" y="5.5" width="17" height="13" rx="2.5"/><path d="m4.5 7 7.5 6 7.5-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <input type="email" name="email" x-model="r.email" autocomplete="off" placeholder="E-mail du bénéficiaire" class="min-w-0 flex-1 bg-transparent py-1.5 text-sm outline-none">
                        </div>
                        <textarea name="message" x-model="r.message" maxlength="255" rows="2" placeholder="Un mot pour lui (facultatif)" class="w-full rounded-3xl bg-white px-4 py-3 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40"></textarea>
                        <p class="px-1 text-[0.6667rem] text-ink/50">Il reçoit le lien par e-mail et choisit où recevoir l’argent.</p>
                    </div>

                    <div x-show="rStep === 5" x-cloak class="space-y-2">
                        <div class="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
                            <button type="button" x-on:click="r.env = 'sandbox'" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-amber-100 text-amber-800': r.env === 'sandbox', 'text-ink/60': r.env !== 'sandbox' }">Test</button>
                            <button type="button" x-on:click="r.env = 'live'" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': r.env === 'live', 'text-ink/60': r.env !== 'live' }">Réel</button>
                        </div>
                        <p class="px-1 text-[0.6667rem] text-ink/50" x-text="r.env === 'sandbox' ? 'Tout se déroule, mais rien n’est débité ni envoyé.' : 'L’argent sortira de votre solde quand il retirera.'"></p>
                        <div class="space-y-1.5 rounded-3xl bg-white px-4 py-3 text-[0.7879rem]">
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Titre</span><span class="truncate" x-text="r.titre"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Montant</span><span x-text="r.moyen === 'momo' ? nb(r.montant) + ' F' : nbc(r.montant) + ' ' + r.devise"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Depuis</span><span x-text="r.moyen === 'momo' ? 'Solde ' + ((soldesR.pays.find((p) => p.code === r.pays) || {}).nom || '') : 'Solde ' + r.devise"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Pour</span><span class="truncate" x-text="r.email"></span></div>
                        </div>
                        <div x-show="r.env === 'live'" class="rounded-3xl bg-white px-4 py-3 ring-1 ring-ink/10">
                            <span class="text-[0.6667rem] text-ink/55">Votre Tchin PIN</span>
                            <input type="password" inputmode="numeric" name="pin" maxlength="6" autocomplete="off" x-model="r.pin" placeholder="••••••" class="mt-1 w-full bg-transparent text-xl tracking-[0.4em] outline-none">
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="button" x-show="rStep < 5" x-on:click="if (rValide()) { rStep++ }" x-bind:disabled="!rValide()"
                                x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': rValide(), 'cursor-not-allowed bg-ink/20 text-ink/40': !rValide() }"
                                class="w-full rounded-full py-2.5 text-[0.7879rem] transition-colors">Continuer</button>
                        <button type="submit" x-show="rStep === 5" x-bind:disabled="!rValide()" x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': rValide(), 'cursor-not-allowed bg-ink/20 text-ink/40': !rValide() }"
                                class="w-full rounded-full py-2.5 text-[0.7879rem] transition-colors" x-text="r.token ? 'Enregistrer' : 'Créer et envoyer'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- UN LIEN DE RETRAIT : son état, et ce qu'on peut en faire. --}}
    <div x-show="sheet === 'retraitActions'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M12 19V5M6 11l6-6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base leading-tight" x-text="r.texte"></p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="r.email"></p>
                    </div>
                    <span class="shrink-0 text-[0.6667rem]" x-bind:class="r.cls" x-text="r.lbl"></span>
                </div>
                <div class="mt-4 flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/10">
                    <span class="min-w-0 flex-1 truncate text-[0.7273rem] text-ink/60" x-text="r.url"></span>
                    <button type="button" x-on:click="navigator.clipboard && navigator.clipboard.writeText(r.url); copied = true; setTimeout(() => copied = false, 1500)" class="shrink-0 rounded-full bg-ink px-3.5 py-1.5 text-[0.7273rem] text-brand-50" x-text="copied ? 'Copié' : 'Copier'"></button>
                </div>
                <div class="mt-2 grid grid-cols-3 gap-2" x-show="r.statut === 'ouvert'">
                    <form method="POST" x-bind:action="@js(url('/liens/retraits')) + '/' + r.token + '/renvoyer'">@csrf<button class="w-full rounded-full bg-white py-2 text-[0.7273rem] ring-1 ring-ink/10 transition hover:ring-ink/30">Renvoyer</button></form>
                    <button type="button" x-on:click="modifierRetrait()" class="w-full rounded-full bg-white py-2 text-[0.7273rem] ring-1 ring-ink/10 transition hover:ring-ink/30">Modifier</button>
                    <form method="POST" x-bind:action="@js(url('/liens/retraits')) + '/' + r.token + '/annuler'">@csrf<button class="w-full rounded-full bg-white py-2 text-[0.7273rem] text-red-600 ring-1 ring-ink/10 transition hover:ring-red-300">Annuler</button></form>
                </div>
                <p class="mt-2 px-1 text-[0.6667rem] text-ink/50" x-show="r.statut !== 'ouvert' && r.net" x-text="'Reçu par le bénéficiaire : ' + r.netTexte"></p>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>


    {{-- CRÉER / MODIFIER --}}
    <div x-show="sheet === 'create' || sheet === 'edit'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <form method="POST" x-bind:action="sheet === 'edit' ? @js(route('links.update')) : @js(route('links.store'))" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="token" x-bind:value="f.token">
                    @include('pages._link-form')
                </form>
            </div>
        </div>
    </div>

    {{-- UN LIEN TOUCHÉ (v2 du 18 oct. 2026, demandé : « à corriger, améliorer ») : l'image et le titre
         à gauche, le prix et Test/Réel à droite ; ses chiffres ; son adresse à copier ; puis les
         actions en lignes (partager, modifier, réponses, ouvrir, activer/désactiver, supprimer) ;
         un seul bouton Fermer. --}}
    <div x-show="sheet === 'actions'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                {{-- En-tête --}}
                <div class="flex items-center gap-3">
                    <template x-if="f.logo"><img x-bind:src="f.logo" alt="" class="h-12 w-12 shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10"></template>
                    <template x-if="!f.logo"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-base text-brand-50" x-text="(f.title || '?').charAt(0).toUpperCase()"></span></template>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base leading-tight" x-text="f.title"></p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="(f.kind === 'formulaire' ? 'Formulaire · ' : '') + ({ momo: 'Mobile Money', crypto: 'Crypto', both: 'Mobile Money + Crypto' }[f.payment_methods] || 'Mobile Money')"></p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="whitespace-nowrap text-base" x-text="f.amount ? Number(f.amount).toLocaleString('fr-FR') + ' F' : 'Libre'"></p>
                        <p class="mt-0.5 text-[0.6667rem]" x-bind:class="{ 'text-amber-700': f.env === 'sandbox', 'text-green-700': f.env !== 'sandbox' }" x-text="f.env === 'sandbox' ? 'Test' : 'Réel'"></p>
                    </div>
                </div>

                {{-- L'adresse --}}
                <div class="mt-4 flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/10">
                    <span class="min-w-0 flex-1 truncate text-[0.7273rem] text-ink/60" x-text="(f.url || '').replace(/^https?:\/\//, '')"></span>
                    <button type="button" x-on:click="copy()" class="shrink-0 rounded-full bg-ink px-3.5 py-1.5 text-[0.7273rem] text-brand-50" x-text="copied ? 'Copié' : 'Copier'"></button>
                </div>

                {{-- Les actions, en lignes --}}
                <div class="mt-3 overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
                    <button type="button" x-on:click="openShare(f)" class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                        <span class="h-5 w-5 shrink-0 text-ink/70">{!! $icLien !!}</span><span class="min-w-0 flex-1 truncate text-sm">Partager</span>
                        <span class="shrink-0 text-[0.6667rem] text-ink/40">WhatsApp, Telegram…</span>
                    </button>
                    <button type="button" x-on:click="f.editer ? (window.top.location = f.editer) : openEdit(f)" class="flex w-full items-center gap-3 border-t border-ink/10 px-4 py-3 text-left transition hover:bg-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 text-ink/70"><path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/></svg>
                        <span class="min-w-0 flex-1 truncate text-sm" x-text="f.kind === 'formulaire' ? 'Modifier le formulaire' : 'Modifier'"></span>
                    </button>
                    <a x-show="f.reponses" x-bind:href="f.reponses" target="_top" class="flex w-full items-center gap-3 border-t border-ink/10 px-4 py-3 text-left transition hover:bg-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 text-ink/70"><path d="M6 3h9l4 4v14H6zM9 11h7M9 15h7"/></svg>
                        <span class="min-w-0 flex-1 truncate text-sm">Voir les réponses</span>
                        <span class="shrink-0 text-[0.6667rem] text-ink/40">CSV</span>
                    </a>
                    <a x-bind:href="f.url" target="_blank" rel="noopener" class="flex w-full items-center gap-3 border-t border-ink/10 px-4 py-3 text-left transition hover:bg-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 text-ink/70"><path d="M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/></svg>
                        <span class="min-w-0 flex-1 truncate text-sm">Voir la page de paiement</span>
                    </a>
                    <form method="POST" action="{{ route('links.basculer') }}" class="border-t border-ink/10">
                        @csrf
                        <input type="hidden" name="token" x-bind:value="f.token">
                        <button class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 text-ink/70"><path x-bind:d="f.active ? 'M9 5v14M15 5v14' : 'M7 5l12 7-12 7z'"/></svg>
                            <span class="min-w-0 flex-1 truncate text-sm" x-text="f.active ? 'Mettre en pause' : 'Réactiver'"></span>
                            <span class="shrink-0 text-[0.6667rem] text-ink/40" x-text="f.active ? 'plus payable' : 'de nouveau payable'"></span>
                        </button>
                    </form>
                    <button type="button" x-on:click="sheet = 'delete'" class="flex w-full items-center gap-3 border-t border-ink/10 px-4 py-3 text-left text-red-600 transition hover:bg-red-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0"><path d="M4.5 6.5h15M9.5 6.5V5a1.5 1.5 0 0 1 1.5-1.5h2A1.5 1.5 0 0 1 14.5 5v1.5M6.5 6.5l.8 12a2 2 0 0 0 2 1.9h5.4a2 2 0 0 0 2-1.9l.8-12"/></svg>
                        <span class="min-w-0 flex-1 truncate text-sm">Supprimer</span>
                    </button>
                </div>

                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- SUPPRIMER --}}
    <div x-show="sheet === 'delete'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-red-50 text-red-600">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M4.5 6.5h15M9.5 6.5V5a1.5 1.5 0 0 1 1.5-1.5h2A1.5 1.5 0 0 1 14.5 5v1.5M6.5 6.5l.8 12a2 2 0 0 0 2 1.9h5.4a2 2 0 0 0 2-1.9l.8-12"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Supprimer ce lien ?</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="'« ' + f.title + ' » ne pourra plus être payé.'"></p>
                    </div>
                </div>
                <form method="POST" action="{{ route('links.destroy') }}" class="mt-4 grid grid-cols-2 gap-2">
                    @csrf
                    <input type="hidden" name="token" x-bind:value="f.token">
                    <button type="button" x-on:click="close()" class="rounded-full bg-ink/5 py-2.5 text-[0.7879rem] transition-colors hover:bg-ink/10">Annuler</button>
                    <button class="rounded-full bg-red-600 py-2.5 text-[0.7879rem] text-white transition hover:brightness-110">Supprimer</button>
                </form>
            </div>
        </div>
    </div>

    {{-- PARTAGER --}}
    <div x-show="sheet === 'share'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-3 text-brand-50">{!! $icLien !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Votre lien de paiement</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="f.title"></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/10">
                    <span class="min-w-0 flex-1 truncate text-[0.7273rem] text-ink/60" x-text="f.url"></span>
                    <button type="button" x-on:click="copy()" class="shrink-0 rounded-full bg-ink px-3.5 py-1.5 text-[0.7273rem] text-brand-50" x-text="copied ? 'Copié' : 'Copier'"></button>
                </div>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    <a x-bind:href="waUrl()" target="_blank" rel="noopener" class="flex items-center justify-center gap-1.5 rounded-full py-2 text-[0.7273rem] text-white" style="background:#25D366">WhatsApp</a>
                    <a x-bind:href="tgUrl()" target="_blank" rel="noopener" class="flex items-center justify-center gap-1.5 rounded-full py-2 text-[0.7273rem] text-white" style="background:#2AABEE">Telegram</a>
                    <button type="button" x-on:click="partager()" class="flex items-center justify-center gap-1.5 rounded-full bg-ink/5 py-2 text-[0.7273rem] transition-colors hover:bg-ink hover:text-brand-50">Autre</button>
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- EN ATTENTE (compte en vérification) --}}
    <div x-show="sheet === 'pending'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-600">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Vérification en cours</p>
                        <p class="mt-0.5 text-[0.7273rem] text-ink/50">Vous pourrez créer des liens dès que votre identité sera approuvée.</p>
                    </div>
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- COMPTES TEST --}}
    <div x-show="sheet === 'test'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-300">{!! $icFiole !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Comptes test</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">Pour essayer vos liens en mode test</p>
                    </div>
                </div>
                <div class="mt-4">
                    @if (($kyc ?? 'none') === 'approved')
                        @include('pages._test-account')
                    @else
                        <p class="rounded-3xl bg-white px-4 py-3 text-[0.7879rem] text-ink/60">Les comptes test s'ouvrent dès que votre identité est vérifiée.</p>
                    @endif
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="liens-donnees">@json(['liens' => $carteLiens ?? (object) [], 'retraits' => $carteRetraits ?? (object) []])</script>
<script>
    function linksPage(opts) {
        const seul = document.documentElement.classList.contains('feuille-seule');
        const vide = () => ({ token: '', title: '', description: '', amount: '', is_fixed: true, payment_methods: 'momo', env: 'sandbox', url: '', logo: null });
        return {
            sheet: null, copied: false, seul: seul,
            // Le lien de retrait en cours de création / modification / consultation.
            soldesR: (opts && opts.soldes) || { pays: [], cryptos: [] },
            r: {}, rStep: 1, rOuvert: false,
            kyc: (opts && opts.kyc) || 'none',
            verifyUrl: (opts && opts.verifyUrl) || '/verification',
            step: 1, logoPreview: null,
            f: vide(),
            /* Les données d'un lien / d'un retrait (pour la feuille ouverte dans l'écran de droite). */
            donnees() { try { return JSON.parse(document.getElementById('liens-donnees').textContent) } catch (_) { return { liens: {}, retraits: {} } } },
            init() {
                // L'écran de droite a chargé la grande page (après un envoi) : la vraie page se recharge et montre le résultat.
                if (!seul && document.documentElement.classList.contains('ecran') && window.top !== window) {
                    try { window.top.sessionStorage.setItem('tchin_liens_retour', JSON.stringify({ ok: opts.ok || '', url: opts.createdUrl || '', titre: opts.createdTitle || '' })); window.top.location.reload() } catch (_) {}
                    return;
                }
                if (seul) {
                    const q = new URLSearchParams(window.location.search), fe = q.get('feuille'), d = this.donnees();
                    const l = d.liens[q.get('l') || ''] || null, x = d.retraits[q.get('r') || ''] || null;
                    if (opts && opts.erreurRetrait) { const o = opts.ancien || {}; this.r = { ...this.rVide(), ...o, pin: '', token: '' }; this.rStep = 5; this.sheet = 'retrait'; return }
                    if (fe === 'create') { return this.openCreate() }
                    if (fe === 'edit' && l) { return this.openEdit(l) }
                    if (fe === 'actions' && l) { return this.openActions(l) }
                    if (fe === 'delete' && l) { this.f = { ...vide(), ...l }; this.sheet = 'delete'; return }
                    if (fe === 'share') { if (l) { return this.openShare(l) } this.f = { ...vide(), url: q.get('u') || '', title: q.get('t') || '' }; this.sheet = 'share'; return }
                    if (fe === 'retrait') { return this.openRetrait() }
                    if (fe === 'retraitActions' && x) { return this.voirRetrait(x) }
                    if (['type', 'pending', 'test'].includes(fe)) { this.sheet = fe }
                    return;
                }
                // Sur ordinateur large, chaque feuille s'ouvre dans l'écran de droite (19 oct. 2026).
                this.$watch('sheet', (v) => {
                    if (!v) { return }
                    let ecran = false;
                    try { ecran = !!(window.tchinEcran && window.tchinEcran.actif() && window.tchinEcran.dessus) } catch (_) {}
                    if (!ecran) { return }
                    const q = new URLSearchParams({ feuille: v });
                    if (['actions', 'edit', 'delete'].includes(v) && this.f.token) { q.set('l', this.f.token) }
                    if (v === 'share') { if (this.f.token) { q.set('l', this.f.token) } else { q.set('u', this.f.url || ''); q.set('t', this.f.title || '') } }
                    if (v === 'retraitActions' && this.r.token) { q.set('r', this.r.token) }
                    if (window.tchinEcran.dessus('/liens?' + q.toString())) { this.sheet = null }
                });
                try {
                    const retour = JSON.parse(sessionStorage.getItem('tchin_liens_retour') || 'null');
                    if (retour) {
                        sessionStorage.removeItem('tchin_liens_retour');
                        if (retour.ok) { this.$nextTick(() => window.toast && window.toast(retour.ok, 'ok')) }
                        if (retour.url) { this.f = { ...vide(), url: retour.url, title: retour.titre }; this.$nextTick(() => { this.sheet = 'share' }) }
                    }
                } catch (_) {}
                if (opts && opts.erreurRetrait) {
                    const o = opts.ancien || {};
                    this.r = { ...this.rVide(), ...o, pin: '', token: '' }; this.rStep = 5; this.sheet = 'retrait';
                    return;
                }
                if (opts && opts.createdUrl) {
                    this.f = { ...this.f, url: opts.createdUrl, title: opts.createdTitle || '' };
                    this.sheet = 'share';
                }
            },
            /* Le compte test : dans l'écran de droite sur ordinateur large, sinon au-dessus de la page. */
            openTest() {
                if (this.kyc === 'pending') { this.sheet = 'pending'; return }
                if (this.kyc !== 'approved') { window.location.href = this.verifyUrl; return }
                try { if (window.tchinEcran && window.tchinEcran.actif() && window.tchinEcran.dessus && window.tchinEcran.dessus('/liens?feuille=test')) { return } } catch (_) {}
                this.sheet = 'test';
            },
            create() {
                if (this.kyc === 'approved') { this.sheet = 'type'; return }
                if (this.kyc === 'pending') { this.sheet = 'pending'; return }
                window.location.href = this.verifyUrl;
            },
            // Les moyens acceptés : on coche Mobile Money et/ou Crypto (au moins un).
            moyenA(m) { return this.f.payment_methods === m || this.f.payment_methods === 'both' },
            basculerMoyen(m) {
                const momo = m === 'momo' ? !this.moyenA('momo') : this.moyenA('momo');
                const crypto = m === 'crypto' ? !this.moyenA('crypto') : this.moyenA('crypto');
                if (!momo && !crypto) { return }
                this.f.payment_methods = momo && crypto ? 'both' : (momo ? 'momo' : 'crypto');
            },
            nextStep() { if (this.stepValid() && this.step < 4) { this.step++ } },
            prevStep() { if (this.step > 1) { this.step-- } },
            pickLogo(e) { const x = e.target.files && e.target.files[0]; if (x) { this.logoPreview = URL.createObjectURL(x) } },
            stepValid() {
                if (this.step === 2) { return (this.f.title || '').trim().length > 0 }
                if (this.step === 3) { return !this.f.is_fixed || (this.f.amount && Number(this.f.amount) >= 100) }
                return true;
            },
            openCreate() { this.f = vide(); this.step = 1; this.logoPreview = null; this.sheet = 'create' },
            openEdit(l) {
                this.f = { ...vide(), token: l.token, title: l.title || '', description: l.description || '', amount: l.amount || '', is_fixed: !!l.is_fixed, payment_methods: l.payment_methods || 'momo', env: l.env || 'sandbox', url: l.url, logo: l.logo || null };
                this.step = 1; this.logoPreview = l.logo || null; this.sheet = 'edit';
            },
            openActions(l) { this.f = { ...vide(), ...l }; this.sheet = 'actions' },
            openShare(l) { this.f = { ...this.f, ...l }; this.sheet = 'share' },
            rVide() {
                const p = this.soldesR.pays.find((x) => x.solde > 0) || this.soldesR.pays[0] || {};
                const c = this.soldesR.cryptos.find((x) => x.solde > 0) || this.soldesR.cryptos[0] || {};
                return { token: '', moyen: 'momo', pays: p.code || '', devise: c.code || '', montant: '', email: '', message: '', env: 'sandbox', pin: '', titre: '', description: '', apercu: null };
            },
            openRetrait() { this.r = this.rVide(); this.rStep = 1; this.sheet = 'retrait' },
            choisirImageR(e) { const x = e.target.files && e.target.files[0]; if (x) { this.r.apercu = URL.createObjectURL(x) } },
            voirRetrait(x) { this.r = { ...this.rVide(), ...x }; this.sheet = 'retraitActions' },
            modifierRetrait() { this.r = { ...this.r, pin: '' }; this.rStep = 2; this.sheet = 'retrait' },
            paysR() { return this.soldesR.pays.find((p) => p.code === this.r.pays) || null },
            cryptoR() { return this.soldesR.cryptos.find((c) => c.code === this.r.devise) || null },
            domaineR() { const m = /@([a-z0-9.-]+\.[a-z]{2,})$/i.exec((this.r.email || '').trim()); return m ? m[1].toLowerCase() : '' },
            /* Le montant ne dépasse jamais le solde choisi ; en F, des francs entiers. */
            plafonner() {
                const s = this.soldeR(); let m = Number(this.r.montant);
                if (!this.r.montant || isNaN(m)) { return }
                if (this.r.moyen === 'momo') { m = Math.floor(m) }
                if (m > s) { m = this.r.moyen === 'momo' ? Math.floor(s) : s }
                if (m < 0) { m = 0 }
                if (String(m) !== String(this.r.montant)) { this.r.montant = m }
            },
            soldeR() {
                const o = this.r.moyen === 'momo' ? this.soldesR.pays.find((p) => p.code === this.r.pays) : this.soldesR.cryptos.find((c) => c.code === this.r.devise);
                return o ? Number(o.solde) : 0;
            },
            rValide() {
                const m = Number(this.r.montant) || 0;
                if (this.rStep === 1) { return !!this.r.moyen }
                if (this.rStep === 2) { return (this.r.titre || '').trim().length >= 2 }
                if (this.rStep === 3) {
                    if (this.r.moyen === 'momo') { return !!this.r.pays && m >= 500 && m <= 1500000 && Number.isInteger(m) && m <= this.soldeR() }
                    return !!this.r.devise && m > 0 && m <= this.soldeR();
                }
                if (this.rStep === 4) { return /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(this.r.email || '') }
                return this.r.env === 'sandbox' || /^\d{6}$/.test(this.r.pin || '');
            },
            nb(n) { return new Intl.NumberFormat('fr-FR').format(Math.round(Number(n) || 0)) },
            nbc(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 6 }).format(Number(n) || 0) },
            close() {
                if (seul) { try { window.top.tchinEcran.fermerDessus() } catch (_) {} return }
                this.sheet = null;
            },
            copy() { navigator.clipboard && navigator.clipboard.writeText(this.f.url); this.copied = true; setTimeout(() => this.copied = false, 1500) },
            partager() { if (navigator.share) { navigator.share({ title: this.f.title, url: this.f.url }).catch(() => {}) } else { this.copy() } },
            waUrl() { return 'https://wa.me/?text=' + encodeURIComponent((this.f.title ? this.f.title + ' - ' : '') + this.f.url) },
            tgUrl() { return 'https://t.me/share/url?url=' + encodeURIComponent(this.f.url) + '&text=' + encodeURIComponent(this.f.title || '') },
        };
    }
</script>
</x-layouts.app>
