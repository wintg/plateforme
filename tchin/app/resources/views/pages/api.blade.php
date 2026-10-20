@php
    /*
     * API (refaite le 19 oct. 2026, même dessin que « Mes liens ») : l'en-tête sur une ligne (le titre,
     * le nombre, puis les comptes test, la vidéo, la documentation, le serveur MCP, les kits d'intégration
     * et Créer), les applications en liste reliée par la chaîne ; une application touchée = ses actions.
     * Sur ordinateur large, toutes les feuilles s'ouvrent dans l'écran de droite (/api?feuille=…).
     */
    use Illuminate\Support\Str;
    $youtube = \App\Models\Setting::get('api_youtube');
    $chaine = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/><path d="M3 6.2V11" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/></svg>');
    $icFiole = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M9 3h6M12 3v5.2a5 5 0 0 1-.8 2.7L6.6 18a2 2 0 0 0 1.7 3h7.4a2 2 0 0 0 1.7-3l-4.6-7.1a5 5 0 0 1-.8-2.7"/></svg>';
    $icDoc = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>';
    $icMcp = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><rect x="4" y="4" width="16" height="6" rx="2"/><rect x="4" y="14" width="16" height="6" rx="2"/><path d="M8 7h.01M8 17h.01M12 10v4"/></svg>';
    $icSdk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M8 8l-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/></svg>';
    // Les écrans clients du paiement en caisse (20 oct. 2026), pour les comptes Business.
    $icEcran = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><rect x="5" y="2.5" width="14" height="19" rx="2.5"/><circle cx="12" cy="9" r="2.5"/><path d="M8.5 15.5c1.8-1.6 5.2-1.6 7 0M11 18.5h2"/></svg>';
    $caisseOk = \App\Services\PaiementsVisage::autorise(auth()->user());
    $icCles = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M14 9l2 2"/></svg>';
    // Les kits à télécharger (19 oct. 2026) : public_html/sdk/*.zip ; les outils no-code viendront ensuite.
    $sdks = [
        ['Sites web', 'Tout langage : une ligne de script', 'tchin-web', 'Web'],
        ['Android', 'Kotlin', 'tchin-android', 'Kotlin'],
        ['iOS', 'Swift', 'tchin-ios', 'Swift'],
        ['Flutter', 'Android et iOS', 'tchin-flutter', 'Appli'],
        ['React Native', 'Android et iOS', 'tchin-react-native', 'Appli'],
        ['Cordova', 'Cordova, Capacitor, Ionic', 'tchin-cordova', 'Appli'],
        ['Identité', 'Vérification KYC', 'tchin-kyc', 'Web'],
        ['PHP', 'Serveur : paiement, statut, webhook', 'tchin-php', 'Serveur'],
        ['Node.js', 'Serveur : paiement, statut, webhook', 'tchin-node', 'Serveur'],
        ['Python', 'Serveur : paiement, statut, webhook', 'tchin-python', 'Serveur'],
        ['Java', 'Serveur : Java 11+', 'tchin-java', 'Serveur'],
        ['Go', 'Serveur : Go 1.21+', 'tchin-go', 'Serveur'],
    ];
    $sdkBientot = [['WordPress / WooCommerce', 'Extension'], ['Shopify', 'Application'], ['Bubble', 'Plugin no-code']];
    $carteApps = [];
@endphp
<x-layouts.app title="API">
<script>try { if (document.documentElement.classList.contains('ecran') && new URLSearchParams(window.location.search).get('feuille')) { document.documentElement.classList.add('feuille-seule') } } catch (_) {}</script>
<style>
    html.feuille-seule, html.feuille-seule body, html.feuille-seule body > .motif { background: transparent !important; }
    html.feuille-seule [data-api] > :not([data-feuille]) { display: none !important; }
    html.feuille-seule main[data-principal] { padding: 0 !important; }
    /* Le texte d'un bouton reste sur une seule ligne (19 oct. 2026). */
    [data-api] button, [data-api] a { white-space: nowrap; }
</style>
<div data-api class="mx-auto w-full max-w-md pb-4 lg:max-w-3xl"
     x-data="apiPage({ ok: @js(session('ok')), kyc: @js($kyc), verifyUrl: @js(route('verification')), unlocked: @js($unlocked), csrf: @js(csrf_token()), cryptoPret: @js(\App\Models\ApiApp::CRYPTO_PRET), tauxEncaissement: @js($tauxEncaissement), tauxVersement: @js($tauxVersement) })"
     x-on:keydown.escape.window="close()">

    {{-- L'en-tête sur une ligne --}}
    <div class="flex items-center gap-1.5">
        <h1 class="min-w-0 truncate text-[1.0909rem] lg:text-xl">API</h1>
        <span class="shrink-0 rounded-full bg-ink/5 px-2 py-0.5 text-[0.6667rem] text-ink/60">{{ $apps->count() }}</span>
        <span class="flex-1"></span>
        <button type="button" x-on:click="openTest()" aria-label="Comptes test" title="Comptes test" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white p-2 text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-300">{!! $icFiole !!}</button>
        @if ($youtube)
            <a href="{{ $youtube }}" target="_blank" rel="noopener" aria-label="Vidéo : intégrer l'API" title="Vidéo : intégrer l'API" class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-white transition hover:brightness-110" style="background:#FF0000">
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5"><path d="M9.5 8.3v7.4L16 12z"/></svg>
            </a>
        @else
            <span aria-label="Vidéo pas encore disponible" title="La vidéo arrive" class="grid h-8 w-8 shrink-0 cursor-not-allowed place-items-center rounded-full bg-ink/5 text-ink/25">
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5"><path d="M9.5 8.3v7.4L16 12z"/></svg>
            </span>
        @endif
        <a href="{{ config('tchin.docs_url') }}" target="_blank" rel="noopener" aria-label="Documentation" title="Documentation" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white p-2 text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-300">{!! $icDoc !!}</a>
        <button type="button" x-on:click="sheet = 'mcp'" aria-label="Serveur MCP" title="Serveur MCP" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white p-2 text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-300">{!! $icMcp !!}</button>
        @if ($caisseOk)
            <button type="button" x-on:click="sheet = 'ecrans'" aria-label="Écrans clients (paiement en caisse)" title="Écrans clients" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white p-2 text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-300">{!! $icEcran !!}</button>
        @endif
        <button type="button" x-on:click="sheet = 'sdk'" aria-label="Kits d'intégration (SDK)" title="Kits d'intégration (SDK)" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white p-2 text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-300">{!! $icSdk !!}</button>
        <button type="button" x-on:click="create()" class="inline-flex h-8 shrink-0 items-center gap-1 rounded-full bg-ink pl-2.5 pr-3 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
            Créer
        </button>
    </div>

    {{-- Les applications en liste, reliées par la chaîne comme l'accueil --}}
    <div class="mt-3">
        @forelse ($apps as $a)
            @php
                $arr = ['id' => $a->id, 'name' => $a->name, 'description' => $a->description, 'webhook_url' => $a->webhook_url, 'logo' => $a->logoUrl(),
                    'moyen_momo' => (bool) ($a->moyen_momo ?? true), 'moyen_crypto' => (bool) $a->moyen_crypto, 'moyen_tchin' => (bool) $a->moyen_tchin,
                    'frais_paiement' => $a->fees_on_customer ? 'client' : 'marchand', 'frais_retrait' => $a->retrait_frais_destinataire ? 'destinataire' : 'marchand'];
                $carteApps[$a->id] = $arr;
                $moyens = collect([($a->moyen_momo ?? true) ? 'Mobile Money' : null, $a->moyen_crypto ? 'Crypto' : null, $a->moyen_tchin ? 'Tchin' : null])->filter()->implode(' + ') ?: 'Aucun moyen';
                $hote = $a->webhook_url ? (parse_url($a->webhook_url, PHP_URL_HOST) ?: $a->webhook_url) : null;
            @endphp
            @unless ($loop->first)
                <div class="relative h-px">
                    <span class="pointer-events-none absolute -top-[0.6061rem] -bottom-[0.6061rem] left-[1.375rem] w-[0.3636rem] -translate-x-1/2"
                          style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center"></span>
                    <span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 bg-ink/10"></span>
                </div>
            @endunless
            <button type="button" x-on:click="openActions(@js($arr))" class="flex w-full items-center gap-3 py-[0.6061rem] text-left">
                @if ($a->logoUrl())
                    <img src="{{ $a->logoUrl() }}" alt="" class="h-11 w-11 shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">
                @else
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50">{{ Str::upper(Str::substr($a->name, 0, 1)) }}</span>
                @endif
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm">{{ $a->name }}</span>
                    <span class="mt-0.5 block truncate text-[0.6667rem] text-ink/50">{{ $moyens }}{{ $hote ? ' · webhook '.$hote : '' }}</span>
                </span>
                <span class="shrink-0 text-right leading-tight">
                    <span class="block text-[0.6667rem] {{ $a->fees_on_customer ? 'text-brand-500' : 'text-ink/50' }}">{{ $a->fees_on_customer ? 'Frais client' : 'Frais marchand' }}</span>
                </span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-ink/30"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        @empty
            <button type="button" x-on:click="create()" class="flex w-full items-center gap-3 py-3 text-left">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-dashed border-ink/25 text-ink/40">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm">Créez votre première application</span>
                    <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">Vos clés pour encaisser depuis votre site ou votre application.</span>
                </span>
            </button>
        @endforelse
    </div>

    {{-- ================= FEUILLES (dans l'écran de droite sur ordinateur large) ================= --}}

    {{-- Actions d'une application --}}
    <div x-show="sheet === 'actions'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <template x-if="f.logo"><img x-bind:src="f.logo" alt="" class="h-11 w-11 shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10"></template>
                    <template x-if="!f.logo"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50" x-text="(f.name || '?').charAt(0).toUpperCase()"></span></template>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base leading-tight" x-text="f.name"></p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="moyensTexte() + ' · frais ' + (f.frais_paiement === 'client' ? 'client' : 'marchand')"></p>
                    </div>
                </div>
                <div class="mt-4 overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
                    <button type="button" x-on:click="openView(f)" class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink p-2 text-brand-300">{!! $icCles !!}</span>
                        <span class="min-w-0 flex-1 text-sm">Voir les clés</span>
                    </button>
                    <button type="button" x-on:click="openEdit(f)" class="flex w-full items-center gap-3 border-t border-ink/10 px-4 py-3 text-left transition hover:bg-brand-50">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5 text-ink/70"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M4 20h4L19 9l-4-4L4 16v4z" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span class="min-w-0 flex-1 text-sm">Modifier</span>
                    </button>
                    <a href="{{ config('tchin.docs_url') }}" target="_blank" rel="noopener" class="flex w-full items-center gap-3 border-t border-ink/10 px-4 py-3 text-left transition hover:bg-brand-50">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5 p-2 text-ink/70">{!! $icDoc !!}</span>
                        <span class="min-w-0 flex-1 text-sm">Documentation</span>
                    </a>
                    <button type="button" x-on:click="sheet = 'delete'" class="flex w-full items-center gap-3 border-t border-ink/10 px-4 py-3 text-left text-red-600 transition hover:bg-red-50">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-red-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span class="min-w-0 flex-1 text-sm">Supprimer</span>
                    </button>
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Créer / Modifier --}}
    <div x-show="sheet === 'create' || sheet === 'edit'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <template x-if="sheet === 'create'">
                    <form method="POST" action="{{ route('api.store') }}" enctype="multipart/form-data">
                        @csrf
                        @include('pages._app-form', ['submit' => 'Créer l\'application'])
                    </form>
                </template>
                <template x-if="sheet === 'edit'">
                    <form method="POST" action="{{ route('api.update') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="id" x-bind:value="f.id">
                        @include('pages._app-form', ['submit' => 'Enregistrer', 'edition' => true])
                    </form>
                </template>
            </div>
        </div>
    </div>

    {{-- Supprimer --}}
    <div x-show="sheet === 'delete'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-red-50 text-red-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <p class="min-w-0 flex-1 text-base leading-snug">Supprimer « <span x-text="f.name"></span> » ?</p>
                </div>
                <p class="mt-3 text-[0.7879rem] leading-relaxed text-ink/60">Ses clés ne fonctionneront plus : les paiements de votre site ou application s’arrêteront.</p>
                <form method="POST" action="{{ route('api.destroy') }}" class="mt-4 grid grid-cols-2 gap-2">
                    @csrf
                    <input type="hidden" name="id" x-bind:value="f.id">
                    <button type="button" x-on:click="close()" class="rounded-full bg-white py-2.5 text-sm ring-1 ring-ink/15">Fermer</button>
                    <button class="rounded-full bg-red-600 py-2.5 text-sm text-white">Supprimer</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Voir les clés (code par e-mail, puis les clés) --}}
    <div x-show="sheet === 'view'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-300">{!! $icCles !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Clés API</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="f.name"></p>
                    </div>
                </div>
                {{-- Le Tchin PIN ou la biométrie, à chaque fois (19 oct. 2026) --}}
                <div x-show="!keys" class="mt-4">
                    <template x-if="!cle.pinDefini && cle.pret">
                        <p class="rounded-3xl bg-white px-4 py-3 text-[0.7879rem] leading-relaxed text-ink/65 ring-1 ring-ink/10">Créez d’abord votre Tchin PIN dans Paramètres › Sécurité : il protège vos clés.</p>
                    </template>
                    <div x-show="cle.pinDefini || !cle.pret">
                        <p class="text-center text-[0.7879rem] text-ink/60" x-text="cle.message || 'Tapez votre Tchin PIN pour voir les clés'" x-bind:class="{ 'text-red-600': cle.erreur }"></p>
                        <div class="mt-3 flex justify-center gap-[0.7273rem]">
                            <template x-for="i in [1, 2, 3, 4, 5, 6]" :key="'cp' + i">
                                <span class="h-[0.8485rem] w-[0.8485rem] rounded-full transition-colors"
                                      x-bind:class="{ 'bg-red-500': cle.erreur, 'bg-brand-500': !cle.erreur && cle.code.length >= i, 'ring-[0.1212rem] ring-inset ring-ink/25': !cle.erreur && cle.code.length < i }"></span>
                            </template>
                        </div>
                        <div class="mt-4 grid grid-cols-3 gap-2 transition-opacity" x-bind:class="{ 'pointer-events-none opacity-30': cle.attente }">
                            <template x-for="k in ['1', '2', '3', '4', '5', '6', '7', '8', '9']" :key="'ck' + k">
                                <button type="button" x-on:click="cleTouche(k)" class="h-[2.7273rem] rounded-full bg-white text-lg ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95" x-text="k"></button>
                            </template>
                            <button type="button" x-show="cle.options" x-on:click="cleBio()" aria-label="Biométrie" class="grid h-[2.7273rem] place-items-center rounded-full bg-ink text-brand-50 transition hover:bg-coal active:scale-95">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M12 11v3m-4.5-5.5a5.5 5.5 0 0 1 9 0M5 12c0-3.9 3.1-7 7-7s7 3.1 7 7m-11 3.5c.3 1.3.8 2.5 1.5 3.5m5.5-6.5c0 2.6-.6 4.8-1.6 6.5M9 12a3 3 0 0 1 6 0" stroke-linecap="round"/></svg>
                            </button>
                            <span x-show="!cle.options"></span>
                            <button type="button" x-on:click="cleTouche('0')" class="h-[2.7273rem] rounded-full bg-white text-lg ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95">0</button>
                            <button type="button" x-on:click="cleTouche('eff')" aria-label="Effacer" class="grid h-[2.7273rem] place-items-center rounded-full text-ink/60 transition hover:bg-white active:scale-95">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path d="M9 6h11v12H9l-6-6 6-6zm3 3l5 6m0-6l-5 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                <div x-show="keys" x-cloak class="mt-4 space-y-2">
                    <template x-for="k in [['Clé publique', 'public_key'], ['Clé secrète', 'secret_key']]" :key="k[1]">
                        <div class="rounded-3xl bg-white px-4 py-2.5 ring-1 ring-ink/10">
                            <p class="text-[0.6667rem] text-ink/45" x-text="k[0]"></p>
                            <div class="mt-0.5 flex items-center gap-2">
                                <code class="min-w-0 flex-1 truncate text-[0.7273rem]" x-text="keys ? keys[k[1]] : ''"></code>
                                <button type="button" x-on:click="copy(keys[k[1]], k[1])" class="shrink-0 rounded-full bg-ink/5 px-3 py-1 text-[0.6667rem]" x-text="copie === k[1] ? 'Copiée ✓' : 'Copier'"></button>
                            </div>
                        </div>
                    </template>
                    <p class="px-1 text-[0.6667rem] text-ink/45">Ne partagez jamais votre clé secrète. Elle vous sera redemandée avec votre Tchin PIN à chaque fois.</p>
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Comptes test --}}
    <div x-show="sheet === 'test'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-300">{!! $icFiole !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Comptes test</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">Pour essayer votre intégration en mode test</p>
                    </div>
                </div>
                <div class="mt-4">
                    @if (($kyc ?? 'none') === 'approved')
                        @include('pages._test-account')
                    @else
                        <p class="rounded-3xl bg-white px-4 py-3 text-[0.7879rem] text-ink/60">Les comptes test s’ouvrent dès que votre identité est vérifiée.</p>
                    @endif
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Serveur MCP : payer dans une conversation avec une IA (20 oct. 2026) --}}
    <div x-show="sheet === 'mcp'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-300">{!! $icMcp !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Serveur MCP</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">Tchin dans vos assistants IA</p>
                    </div>
                </div>
                <p class="mt-4 text-[0.7879rem] leading-relaxed text-ink/65">Vos clients paient vos liens et votre Tchin ID directement dans ChatGPT, Claude ou toute IA compatible MCP : la feuille de paiement Tchin s'ouvre dans la conversation. Rien à intégrer de votre côté.</p>
                <div class="mt-3 rounded-3xl bg-white px-4 py-2.5 ring-1 ring-ink/10">
                    <p class="text-[0.6667rem] text-ink/45">Adresse du serveur MCP</p>
                    <div class="mt-0.5 flex items-center gap-2">
                        <code class="min-w-0 flex-1 truncate text-[0.7273rem]">{{ url('/mcp') }}</code>
                        <button type="button" x-on:click="copy(@js(url('/mcp')), 'mcp')" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1 text-[0.6667rem]" x-text="copie === 'mcp' ? 'Copiée ✓' : 'Copier'"></button>
                    </div>
                </div>
                {{-- Une seule adresse (20 oct. 2026) : clients et marchands ; le marchand se connecte quand il agit. --}}
                @php $iaBranchees = \App\Services\McpOAuth::connexions(auth()->user()); @endphp
                @if ($iaBranchees)
                    <p class="mt-3 text-[0.6667rem] text-ink/45">IA branchées à votre compte</p>
                    @foreach ($iaBranchees as $ia)
                        <form method="POST" action="{{ route('mcp.couper') }}" class="mt-1.5 flex items-center gap-2 rounded-3xl bg-white px-4 py-2 ring-1 ring-ink/10">
                            @csrf
                            <input type="hidden" name="client_id" value="{{ $ia['client_id'] }}">
                            <span class="min-w-0 flex-1 truncate text-[0.7273rem]">{{ $ia['nom'] }}</span>
                            <button type="submit" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1 text-[0.6667rem]">Couper</button>
                        </form>
                    @endforeach
                @endif
                @php $plateformes = \App\Services\AccesPartenaires::connexions(auth()->user()); @endphp
                @if ($plateformes)
                    <p class="mt-3 text-[0.6667rem] text-ink/45">Plateformes Wintg qui gèrent vos liens</p>
                    @foreach ($plateformes as $pf)
                        <form method="POST" action="{{ route('partenaire.couper', $pf['partenaire']) }}" class="mt-1.5 flex items-center gap-2 rounded-3xl bg-white px-4 py-2 ring-1 ring-ink/10">
                            @csrf
                            <span class="min-w-0 flex-1 truncate text-[0.7273rem]">{{ $pf['nom'] }}</span>
                            <button type="submit" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1 text-[0.6667rem]">Couper</button>
                        </form>
                    @endforeach
                @endif
                <ul class="mt-3 space-y-1.5 text-[0.7273rem] leading-snug text-ink/65">
                    <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span><span>Le client valide lui-même : l'IA ne voit ni son numéro, ni son code, ni son PIN.</span></li>
                    <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span><span>Pour vous : votre IA crée vos liens et formulaires, lit ventes, soldes et abonnements, après connexion avec votre Tchin PIN. Jamais de retrait ni d'envoi d'argent.</span></li>
                    <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span><span>Sans clé : l'argent arrive sur votre solde, comme pour vos liens.</span></li>
                </ul>
                <a href="https://doc.wintg.group/tchin/ia/" target="_blank" rel="noopener" class="mt-3 inline-block text-[0.7273rem] text-brand-500 underline underline-offset-2">Lire la documentation</a>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Écrans clients : le paiement en caisse (20 oct. 2026). Une tablette ou un téléphone face au client,
         associé par un code tapé sur tchin.tech/caisse ; la caisse y envoie le montant par l'API. --}}
    @if ($caisseOk)
    <script>
        window.ecransCaisse = function (cfg) {
            const envoyer = async (url, corps) => {
                const r = await fetch(url, { method: corps ? 'POST' : 'GET', credentials: 'same-origin', body: corps ? JSON.stringify(corps) : undefined,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf } });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) { throw new Error(j.message || 'Réessayez.') }
                return j;
            };
            return {
                ecrans: [], code: null, nom: '', ajout: false, attente: false, retrait: null, copie: '',
                async charger() { try { this.ecrans = (await envoyer(cfg.liste)).ecrans } catch (_) {} },
                async creer() {
                    if (this.attente || !this.nom.trim()) { return }
                    this.attente = true;
                    try { const j = await envoyer(cfg.creer, { nom: this.nom.trim() }); this.ecrans = j.ecrans; this.code = j.code; this.nom = ''; this.ajout = false }
                    catch (e) { window.toast && window.toast(e.message, 'erreur') }
                    this.attente = false;
                },
                async nouveauCode(e) {
                    try { const j = await envoyer(cfg.code.replace('__UID__', e.id), {}); this.ecrans = j.ecrans; this.code = j.code } catch (er) { window.toast && window.toast(er.message, 'erreur') }
                },
                async retirer(e) {
                    if (this.retrait !== e.id) { this.retrait = e.id; return }
                    try { this.ecrans = (await envoyer(cfg.retirer.replace('__UID__', e.id), {})).ecrans; this.retrait = null; if (this.code && this.code.uid === e.id) { this.code = null } } catch (er) { window.toast && window.toast(er.message, 'erreur') }
                },
                copier(t, quoi) { navigator.clipboard && navigator.clipboard.writeText(t).then(() => { this.copie = quoi; setTimeout(() => { if (this.copie === quoi) { this.copie = '' } }, 1600) }) },
                etatDe(e) { return !e.paired ? 'Code à taper sur l’écran' : (e.online ? 'En ligne' : 'Hors ligne') },
            };
        };
    </script>
    <div x-show="sheet === 'ecrans'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl bg-brand-50 p-5 shadow-warm" style="max-height: 70vh" x-on:click.stop
                 x-data="ecransCaisse(@js(['csrf' => csrf_token(), 'liste' => route('caisse.ecrans'), 'creer' => route('caisse.ecrans.creer'), 'code' => route('caisse.ecrans.code', ['uid' => '__UID__']), 'retirer' => route('caisse.ecrans.retirer', ['uid' => '__UID__'])]))"
                 x-init="charger(); $watch('sheet', (v) => { if (v === 'ecrans') { charger() } })">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-300">{!! $icEcran !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Écrans clients</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">Paiement en caisse par visage</p>
                    </div>
                </div>

                {{-- Le code d'association, juste créé ou renouvelé --}}
                <div x-show="code" class="mt-4 rounded-3xl bg-ink px-4 py-3 text-brand-50">
                    <p class="text-[0.6667rem] text-brand-50/60">Sur l’écran, ouvrez <span class="text-brand-300">tchin.tech/caisse</span> et tapez :</p>
                    <p class="mt-1 text-center text-3xl tracking-[0.3em]" x-text="code ? code.code : ''"></p>
                    <p class="mt-1 text-center text-[0.6667rem] text-brand-50/50">Valable 10 minutes</p>
                </div>

                <template x-for="e in ecrans.slice(0, 4)" :key="e.id">
                    <div class="mt-2 rounded-3xl bg-white px-4 py-2.5 ring-1 ring-ink/10">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 shrink-0 rounded-full" x-bind:class="{ 'bg-green-600': e.online, 'bg-ink/20': !e.online }"></span>
                            <span class="min-w-0 flex-1 truncate text-[0.7879rem]" x-text="e.name"></span>
                            <span class="shrink-0 whitespace-nowrap text-[0.6667rem] text-ink/45" x-text="etatDe(e)"></span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-1.5">
                            <button type="button" x-on:click="copier(e.id, e.id)" class="min-w-0 flex-1 truncate rounded-full bg-ink/5 px-3 py-1 text-left text-[0.6667rem]" x-text="copie === e.id ? 'Identifiant copié ✓' : e.id"></button>
                            <button type="button" x-on:click="nouveauCode(e)" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1 text-[0.6667rem]">Code</button>
                            <button type="button" x-on:click="retirer(e)" class="shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-[0.6667rem]" x-bind:class="{ 'bg-red-600 text-white': retrait === e.id, 'bg-ink/5 text-red-600': retrait !== e.id }" x-text="retrait === e.id ? 'Confirmer' : 'Retirer'"></button>
                        </div>
                    </div>
                </template>
                <p x-show="ecrans.length > 4" class="mt-2 text-center text-[0.6667rem] text-ink/45" x-text="'Et ' + (ecrans.length - 4) + ' autre(s) : voir GET /api/v1/terminals'"></p>
                <p x-show="!ecrans.length && !code" class="mt-4 text-[0.7879rem] leading-relaxed text-ink/65">Une tablette ou un téléphone face au client : votre caisse y envoie le montant par l’API, le client montre son visage puis tape son Tchin PIN.</p>

                <div x-show="ajout" class="mt-3 flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/10">
                    <input type="text" x-model="nom" maxlength="60" placeholder="Nom (ex. Caisse 1)" x-on:keydown.enter="creer()" class="min-w-0 flex-1 bg-transparent text-[0.7879rem] outline-none">
                    <button type="button" x-on:click="creer()" x-bind:disabled="attente || !nom.trim()" class="shrink-0 whitespace-nowrap rounded-full bg-ink px-3.5 py-1.5 text-[0.6667rem] text-brand-50 disabled:opacity-50">Ajouter</button>
                </div>
                <button type="button" x-show="!ajout" x-on:click="ajout = true; $nextTick(() => $el.parentElement.querySelector('input').focus())" class="mt-3 w-full whitespace-nowrap rounded-full bg-brand-500 py-2.5 text-[0.7879rem] text-white transition-colors hover:bg-brand-300 hover:text-ink">Ajouter un écran</button>
                <a href="https://doc.wintg.group/tchin/caisse/" target="_blank" rel="noopener" class="mt-3 inline-block text-[0.7273rem] text-brand-500 underline underline-offset-2">Lire la documentation</a>
                <button type="button" x-on:click="close()" class="mt-3 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Kits d'intégration (SDK, à venir) --}}
    <div x-show="sheet === 'sdk'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm overflow-y-auto rounded-4xl bg-brand-50 p-5 shadow-warm"  x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-300">{!! $icSdk !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Kits d’intégration</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">La feuille de paiement Tchin dans votre site ou votre appli</p>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-4 gap-1.5">
                    {{-- Des tuiles (19 oct. 2026) : tout tient dans la feuille, sans défiler (4 colonnes depuis Java, Go, Cordova, KYC). --}}
                    @foreach ($sdks as $s)
                        <a href="{{ asset('sdk/'.$s[2].'.zip') }}" download class="flex min-w-0 flex-col items-center gap-1 rounded-3xl bg-white px-1 py-2.5 text-center ring-1 ring-ink/10 transition hover:ring-ink/30">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-ink p-2 text-brand-300">{!! $icSdk !!}</span>
                            <span class="w-full truncate text-[0.7273rem] leading-tight">{{ $s[0] }}</span>
                            <span class="flex items-center gap-0.5 text-[0.6061rem] text-ink/45"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3 w-3"><path d="M12 4v11M7 10l5 5 5-5M5 20h14" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ $s[3] }}</span>
                        </a>
                    @endforeach
                    <a href="{{ asset('sdk/tchin-kits.zip') }}" download class="flex min-w-0 flex-col items-center justify-center gap-1 rounded-3xl bg-ink px-1 py-2.5 text-center text-brand-50 transition hover:bg-coal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path d="M12 4v11M7 10l5 5 5-5M5 20h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="w-full truncate text-[0.7273rem] leading-tight">Tout</span>
                    </a>
                </div>
                <p class="mt-3 truncate px-1 text-[0.6667rem] text-ink/50">Bientôt : {{ collect($sdkBientot)->pluck(0)->implode(' · ') }}</p>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Compte en vérification --}}
    <div x-show="sheet === 'pending'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto w-full max-w-sm rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <p class="min-w-0 flex-1 text-base leading-snug">Compte en cours de vérification</p>
                </div>
                <p class="mt-3 text-[0.7879rem] text-ink/60">Vous pourrez créer des applications dès que votre compte sera approuvé.</p>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="api-donnees">@json(['apps' => $carteApps ?: (object) []])</script>
<script>
    function apiPage(opts) {
        const seul = document.documentElement.classList.contains('feuille-seule');
        const vide = () => ({ id: '', name: '', description: '', webhook_url: '', logo: null, moyen_momo: true, moyen_crypto: false, moyen_tchin: false, frais_paiement: 'client', frais_retrait: 'marchand' });
        return {
            sheet: null, step: 1, logoPreview: null, seul: seul, copie: '',
            kyc: opts.kyc, verifyUrl: opts.verifyUrl, unlocked: opts.unlocked, csrf: opts.csrf,
            cryptoPret: !!opts.cryptoPret, tauxEncaissement: opts.tauxEncaissement || 4, tauxVersement: opts.tauxVersement || 3.4,
            f: vide(),
            otpSent: false, otpCode: '', keys: null, msg: '', busy: false,
            init() {
                // L'écran de droite a chargé la grande page (après un envoi) : la vraie page se recharge et montre le message.
                if (!seul && document.documentElement.classList.contains('ecran') && window.top !== window) {
                    try { window.top.sessionStorage.setItem('tchin_api_retour', opts.ok || ''); window.top.location.reload() } catch (_) {}
                    return;
                }
                if (seul) {
                    const q = new URLSearchParams(window.location.search), fe = q.get('feuille');
                    let apps = {};
                    try { apps = JSON.parse(document.getElementById('api-donnees').textContent).apps || {} } catch (_) {}
                    const a = apps[q.get('a') || ''] || null;
                    if (fe === 'create') { return this.openCreate() }
                    if (fe === 'edit' && a) { return this.openEdit(a) }
                    if (fe === 'actions' && a) { return this.openActions(a) }
                    if (fe === 'view' && a) { return this.openView(a) }
                    if (fe === 'delete' && a) { this.f = { ...vide(), ...a }; this.sheet = 'delete'; return }
                    if (['test', 'mcp', 'sdk', 'pending', 'ecrans'].includes(fe)) { this.sheet = fe }
                    return;
                }
                // Sur ordinateur large, chaque feuille s'ouvre dans l'écran de droite.
                this.$watch('sheet', (v) => {
                    if (!v) { return }
                    let ecran = false;
                    try { ecran = !!(window.tchinEcran && window.tchinEcran.actif() && window.tchinEcran.dessus) } catch (_) {}
                    if (!ecran) { return }
                    const q = new URLSearchParams({ feuille: v });
                    if (['actions', 'edit', 'delete', 'view'].includes(v) && this.f.id) { q.set('a', this.f.id) }
                    if (window.tchinEcran.dessus('/api?' + q.toString())) { this.sheet = null }
                });
                try {
                    const ok = sessionStorage.getItem('tchin_api_retour');
                    if (ok !== null) { sessionStorage.removeItem('tchin_api_retour'); if (ok) { this.$nextTick(() => window.toast && window.toast(ok, 'ok')) } }
                } catch (_) {}
            },
            openTest() {
                if (this.kyc === 'pending') { this.sheet = 'pending'; return }
                if (this.kyc !== 'approved') { window.location.href = this.verifyUrl; return }
                this.sheet = 'test';
            },
            create() {
                if (this.kyc === 'approved') { return this.openCreate() }
                if (this.kyc === 'pending') { this.sheet = 'pending'; return }
                window.location.href = this.verifyUrl;
            },
            nextStep() { if (this.stepValid() && this.step < 3) this.step++ },
            prevStep() { if (this.step > 1) this.step-- },
            stepValid() {
                if (this.step === 1) return (this.f.name || '').trim().length > 0;
                if (this.step === 2) return this.f.moyen_momo || (this.cryptoPret && this.f.moyen_crypto);
                return true;
            },
            /* Les exemples de frais (tarifs Mobile Money en base). */
            exPaiement(prix, client) { const f = Math.ceil(prix * this.tauxEncaissement / 100 - 1e-9); return new Intl.NumberFormat('fr-FR').format(client ? prix + f : prix - f) },
            exRetrait(montant, destinataire) { const f = Math.round(montant * this.tauxVersement / 100); return new Intl.NumberFormat('fr-FR').format(destinataire ? montant - f : montant + f) },
            moyensTexte() { const l = []; if (this.f.moyen_momo) l.push('Mobile Money'); if (this.cryptoPret && this.f.moyen_crypto) l.push('Crypto'); if (this.f.moyen_tchin) l.push('Tchin'); return l.join(' · ') || '-' },
            openCreate() { this.f = vide(); this.logoPreview = null; this.step = 1; this.sheet = 'create' },
            openEdit(a) { this.f = { ...vide(), id: a.id, name: a.name || '', description: a.description || '', webhook_url: a.webhook_url || '', webhook_avant: !!a.webhook_url, logo: a.logo || null, moyen_momo: a.moyen_momo !== false, moyen_crypto: !!a.moyen_crypto, moyen_tchin: !!a.moyen_tchin, frais_paiement: a.frais_paiement || 'marchand', frais_retrait: a.frais_retrait || 'marchand' }; this.logoPreview = a.logo || null; this.step = 1; this.sheet = 'edit' },
            openActions(a) { this.f = { ...vide(), ...a }; this.sheet = 'actions' },
            cle: { code: '', attente: false, erreur: false, message: '', options: null, pinDefini: true, pret: false },
            async openView(a) {
                this.f = { ...vide(), ...a };
                this.keys = null;
                this.cle = { code: '', attente: false, erreur: false, message: '', options: null, pinDefini: true, pret: false };
                this.sheet = 'view';
                // Dans l'écran de droite, c'est la feuille qui demande (la grande page n'a plus la feuille).
                let ecran = false;
                try { ecran = !this.seul && !!(window.tchinEcran && window.tchinEcran.actif()) } catch (_) {}
                if (ecran) { return }
                const { data } = await this.post('/api/' + a.id + '/cles/defi', {});
                this.cle.pret = true; this.cle.pinDefini = !!data.pin; this.cle.options = data.options || null;
                // La biométrie s'ouvre toute seule si cet appareil est enregistré.
                if (this.cle.options && window.tchinBio) { setTimeout(() => this.cleBio(), 300) }
            },
            cleTouche(k) {
                if (this.cle.attente) { return }
                if (this.cle.erreur) { this.cle.erreur = false; this.cle.message = ''; this.cle.code = '' }
                if (k === 'eff') { this.cle.code = this.cle.code.slice(0, -1); return }
                if (this.cle.code.length >= 6) { return }
                this.cle.code += k;
                if (this.cle.code.length === 6) { this.cleEnvoyer({ pin: this.cle.code }) }
            },
            async cleBio() {
                if (!this.cle.options || !window.tchinBio || this.cle.attente) { return }
                let signe = null;
                try { signe = await window.tchinBio.confirmer(this.cle.options) } catch (_) { return }
                this.cleEnvoyer({ bio: signe });
            },
            async cleEnvoyer(corps) {
                this.cle.attente = true; this.cle.message = 'Vérification…';
                const { data } = await this.post('/api/' + this.f.id + '/cles/voir', corps);
                this.cle.attente = false;
                if (data.ok) { this.keys = data; this.cle.message = ''; return }
                this.cle.erreur = true; this.cle.message = data.message || 'Tchin PIN incorrect.';
                // Une nouvelle biométrie demande un nouveau défi.
                if (corps.bio) { const d = await this.post('/api/' + this.f.id + '/cles/defi', {}); this.cle.options = d.data.options || null }
            },
            close() {
                if (seul) { try { window.top.tchinEcran.fermerDessus() } catch (_) {} return }
                this.sheet = null;
            },
            pickLogo(e) { const file = e.target.files && e.target.files[0]; if (file) this.logoPreview = URL.createObjectURL(file) },
            clearLogo(e) { const box = e.target.closest('.logo-picker'); if (box) { const i = box.querySelector('input[type=file]'); if (i) i.value = '' } this.logoPreview = null },
            copy(t, k) { navigator.clipboard && navigator.clipboard.writeText(t); this.copie = k || ''; setTimeout(() => { this.copie = '' }, 1500) },
            async post(url, body) {
                const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' }, body: JSON.stringify(body || {}) });
                return { ok: r.ok, data: await r.json().catch(() => ({})) };
            },
            async sendOtp() {
                this.busy = true; this.msg = '';
                const { data } = await this.post(@js(route('api.otp')), {});
                this.busy = false;
                if (data.ok) { this.otpSent = true; this.msg = 'Code envoyé à votre e-mail.' } else { this.msg = data.message || 'Erreur.' }
            },
            async verifyOtp() {
                this.busy = true; this.msg = '';
                const { data } = await this.post(@js(route('api.otp.verify')), { code: this.otpCode });
                this.busy = false;
                if (data.ok) { this.unlocked = true; await this.fetchKeys() } else { this.msg = data.message || 'Code incorrect.' }
            },
            async fetchKeys() {
                this.busy = true;
                const r = await fetch('/api/' + this.f.id + '/cles', { headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' } });
                const data = await r.json().catch(() => ({}));
                this.busy = false;
                if (data.ok) { this.keys = data } else { this.unlocked = false; this.msg = data.message || 'Vérification requise.' }
            },
        };
    }
</script>
</x-layouts.app>
