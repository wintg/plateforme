@props(['title' => null, 'hideMobileHeader' => false, 'deskName' => null, 'mainPb' => 'pb-36'])
{{-- $sidebarNav, $headerAction : la banque remplace la navigation latérale et
     le bloc solde par les siens ; $deskName remplace le nom de l'entreprise. --}}
@php
    $u = auth()->user();
    // À l'heure du marchand, et à l'usage d'Afrique de l'Ouest : « Bonsoir » dès
    // 13 h, et jusqu'à 4 h du matin (minuit n'est pas « Bonjour »).
    $heure = now()->fuseau()->hour;
    $greeting = ($heure >= 4 && $heure < 13) ? 'Bonjour' : 'Bonsoir';
    $kyc = $u->kyc_status ?? 'none';
    // La banque ne se touche qu'une fois l'identité vérifiée : avant, son bouton
    // est grisé et ne mène nulle part (la page elle-même renvoie au KYC).
    $banqueFermee = $kyc !== 'approved';
    // Ce qui est fermé (banque, scanner) mène à la vérification d'identité (28 sept. 2026,
    // demandé), avec un mot à l'arrivée (le toast mis de côté, lu par la page suivante).
    $kycLien = route('profil', ['onglet' => 'kyc']);
    // (Dans une fonction : Alpine refuse une instruction « try » posée telle quelle.)
    $kycClic = "(() => { try { sessionStorage.setItem('tchin_toast', ".\Illuminate\Support\Js::from(json_encode([
        'texte' => $kyc === 'pending'
            ? 'Votre vérification est en cours : tout s’ouvre dès qu’elle est validée.'
            : 'Vérifiez votre identité pour ouvrir cette fonction.',
        'genre' => 'info',
    ], JSON_UNESCAPED_UNICODE)).") } catch (_) {} })()";
    // La photo de profil, et les badges posés à côté du nom : le drapeau de la
    // fête de l'indépendance, le sceau bleu, doré ou rouge.
    $avatar = $u->avatarUrl();
    $badges = \App\Support\Badges::pour($u);
    // La bulle de la cloche : les notifications pas encore vues.
    $nonLues = $u->unreadNotifications()->count();
    // Le nom affiché à côté de « Bonjour » : le nom d'utilisateur (Tchin ID sans « @tchin »).
    $nomAffiche = $u->username;
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->business_name ?: $u->email, 0, 1));
    $sbLogo = \App\Models\Setting::get('logo', config('tchin.logo'));
    $sbFavicon = \App\Models\Setting::get('favicon', config('tchin.favicon'));

    $editPath = 'M8.22,26.78a3,3,0,0,1-2.94-3.59L6,19.65a2.94,2.94,0,0,1,.82-1.53L18.67,6.26a5.36,5.36,0,0,1,3.89-1.55,4.86,4.86,0,0,1,3.51,1.56,5.06,5.06,0,0,1,1.3,3.36,5,5,0,0,1-1.47,3.54l-12,12a2.94,2.94,0,0,1-1.54.82l-3.53.71A3,3,0,0,1,8.22,26.78ZM22.44,6.71a3.39,3.39,0,0,0-2.36,1L8.22,19.54a1,1,0,0,0-.27.51l-.71,3.53a1,1,0,0,0,.27.91,1,1,0,0,0,.91.27L12,24.05a1,1,0,0,0,.51-.27l12-12h0a3,3,0,0,0,.09-4.14,2.82,2.82,0,0,0-2.06-.91Z';
    $netPath = 'M25 16a4.93 4.93 0 0 0-3.23 1.22l-2.11-1.63A3.84 3.84 0 0 0 20 14a4 4 0 0 0-1-2.57l1.36-1.75A4 4 0 1 0 18 6a4 4 0 0 0 .84 2.43l-1.43 1.84a3.87 3.87 0 0 0-3.84.58l-2.1-1.63A4.88 4.88 0 0 0 12 7a5 5 0 1 0-5 5 4.93 4.93 0 0 0 3.23-1.22l2.1 1.64a4 4 0 0 0 .4 3.87l-1.89 2.43A5.9 5.9 0 0 0 8 18a6 6 0 1 0 4.42 2l1.84-2.36A4 4 0 0 0 16 18a3.9 3.9 0 0 0 2.43-.85l2.1 1.63A4.84 4.84 0 0 0 20 21a5 5 0 1 0 5-5ZM22 4a2 2 0 1 1-2 2 2 2 0 0 1 2-2ZM7 10a3 3 0 1 1 3-3 3 3 0 0 1-3 3Zm1 18a4 4 0 1 1 4-4 4 4 0 0 1-4 4Zm8-12a2 2 0 1 1 2-2 2 2 0 0 1-2 2Zm9 8a3 3 0 1 1 3-3 3 3 0 0 1-3 3Z';

    // Badge NEW sur le parrainage : deux semaines, du dimanche 16 au dimanche 30 août.

    $isNew = now()->between(
        \Illuminate\Support\Carbon::parse('2026-08-16 00:00'),
        \Illuminate\Support\Carbon::parse('2026-08-30 23:59:59'),
    );
    // Une seule question posée une seule fois, pour les deux barres de navigation.
    $banque = $u->accesBanque();

    $nav = [
        ['label' => 'Accueil',   'href' => route('dashboard'), 'icon' => 'home', 'active' => request()->routeIs('dashboard')],
        ['label' => 'Paiements', 'href' => route('links'),     'icon' => 'payments',  'active' => request()->routeIs('links')],
        // « Bientôt » pour tout le monde ; les invités, eux, y entrent vraiment.
        ['label' => 'Banque',    'href' => route('banque'),    'icon' => 'bank', 'active' => request()->routeIs('banque'), 'soon' => ! $banque, 'beta' => $banque],
        ['label' => 'API',       'href' => route('api'),       'icon' => 'api',  'active' => request()->routeIs('api')],
    ];

    // La barre du bas sur téléphone : l'essentiel dans la pilule de gauche, la
    // banque et Letou dans les deux ronds reliés de droite.
    // Chaque entrée a son dessin propre (images/icons/nav-*.svg).
    $parIcone = collect($nav)->keyBy('icon');
    $navMobile = [
        ['dessin' => 'nav-accueil'] + $parIcone['home'],
        // L'affiliation (la page Parrainage), juste après l'accueil.
        ['label' => 'Affiliation', 'href' => route('parrainage'), 'active' => request()->routeIs('parrainage'),
         'affiliation' => true, 'dessin' => 'nav-affiliation'],
        ['label' => 'Liens de paiement', 'dessin' => 'nav-liens'] + $parIcone['payments'],
        ['dessin' => 'nav-api'] + $parIcone['api'],
    ];
    $navBanque = collect($nav)->firstWhere('icon', 'bank');
    $letouActif = request()->routeIs('letou');
@endphp

<x-layouts.base :title="$title ? $title.' · Tchin' : 'Tableau de bord · Tchin'">
{{-- La devise choisie (20 oct. 2026) : tout montant affiché passe par tchinArgent(), comme Devises::argent() côté serveur. --}}
<script>window.TCHIN_DEVISE = @js(\App\Support\Devises::pour(auth()->user())); window.tchinArgent = function (x) { var d = window.TCHIN_DEVISE || { cfa: true }; x = Number(x) || 0; if (d.cfa) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(x)) + '\u00A0F' } return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: d.code, currencyDisplay: 'narrowSymbol', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(x * d.taux) };</script>
<div x-data="{
        refSheet: false, banqueSheet: false,
        /* Le badge dont la feuille est ouverte. */
        badge: null,

     }"
     class="motif min-h-[100dvh] lg:flex">

    {{-- ===== LES TOASTS =====
         Le message d'une action (« Profil enregistré », une erreur…) tombe du
         haut comme une notification, puis s'en va seul. On le chasse aussi du
         doigt, vers la gauche, la droite, le haut ou le bas, ou on le touche
         pour le fermer. Les messages de session et la première erreur de
         validation passent ici ; `window.toast(texte, genre)` en fait paraître
         un depuis n'importe quelle page (ok, erreur, info). Un texte vide ne
         s'affiche pas. Plus de bandeaux dans les pages.
         Tout se prépare dans init() : une expression x-init qui RENVOIE une
         fonction est appelée par Alpine — `window.toast = …` en tête de x-init
         faisait ainsi paraître un toast vide à chaque page. --}}
    <div x-data="{
            liste: [], n: 0,
            init() {
                window.toast = (t, g, plus) => this.ajouter(t, g, plus);
                /* Un toast mis de côté avant un rechargement : un texte simple, ou
                   { texte, genre } en JSON (le verdict de la vérification). */
                try {
                    const t = sessionStorage.getItem('tchin_toast');
                    if (t) {
                        sessionStorage.removeItem('tchin_toast');
                        let m = { texte: t, genre: 'ok' };
                        if (t.charAt(0) === '{') { try { m = JSON.parse(t) } catch (_) {} }
                        this.ajouter(m.texte, m.genre);
                    }
                } catch (_) {}
                @if (session('ok')) this.ajouter(@js(session('ok')), 'ok'); @endif
                @if (session('info')) this.ajouter(@js(session('info')), 'info'); @endif
                @if ($errors->any()) this.ajouter(@js($errors->first()), 'erreur'); @endif
            },
            trouver(id) { return this.liste.find((x) => x.id === id) },
            /* plus : { titre, image } — l'avis « argent reçu » montre la photo de celui qui envoie. */
            ajouter(texte, genre, plus) {
                texte = String(texte ?? '').trim();
                if (!texte) { return }
                const id = ++this.n;
                plus = plus || {};
                this.liste.push({ id: id, texte: texte, genre: genre || 'ok', titre: plus.titre || '', image: plus.image || '', vu: false, tenu: false, parti: false, dx: 0, dy: 0, x0: 0, y0: 0 });
                setTimeout(() => { const t = this.trouver(id); if (t) { t.vu = true } }, 20);
                // Le temps de le lire : un message long reste plus longtemps ; l'argent reçu, 7 s au moins.
                this.minuter(id, Math.min(10000, Math.max(genre === 'recu' ? 7000 : 4200, 1500 + texte.length * 55)));
            },
            /* Il s'en va seul, sauf s'il est sous le doigt à ce moment-là. */
            minuter(id, ms) {
                setTimeout(() => { const t = this.trouver(id); if (t && !t.tenu) { this.retirer(id) } }, ms);
            },
            retirer(id) {
                const t = this.trouver(id);
                if (!t || t.parti) { return }
                t.parti = true; t.vu = false;
                setTimeout(() => { this.liste = this.liste.filter((x) => x.id !== id) }, 300);
            },
            /* Le glisser : le toast suit le doigt ; lâché assez loin, il part
               dans ce sens ; sinon il revient. Un simple toucher le ferme. */
            saisir(t, e) {
                if (t.parti) { return }
                t.tenu = true; t.x0 = e.clientX; t.y0 = e.clientY; t.dx = 0; t.dy = 0;
                try { e.currentTarget.setPointerCapture(e.pointerId) } catch (_) {}
            },
            glisser(t, e) { if (t.tenu) { t.dx = e.clientX - t.x0; t.dy = e.clientY - t.y0 } },
            lacher(t) {
                if (!t.tenu) { return }
                t.tenu = false;
                const ax = Math.abs(t.dx), ay = Math.abs(t.dy);
                if (ax < 6 && ay < 6) { t.dx = 0; t.dy = 0; this.retirer(t.id); return }
                if (ax > 64 || ay > 32) {
                    if (ax >= ay) { t.dx = Math.sign(t.dx) * (window.innerWidth + 40) } else { t.dy = Math.sign(t.dy) * 160 }
                    const id = t.id;
                    t.parti = true;
                    setTimeout(() => { this.liste = this.liste.filter((x) => x.id !== id) }, 260);
                    return;
                }
                t.dx = 0; t.dy = 0;
                this.minuter(t.id, 2500);
            },
            style(t) {
                if (!t.dx && !t.dy) { return '' }
                const o = t.parti ? 0 : Math.max(0.25, 1 - Math.max(Math.abs(t.dx) / 280, Math.abs(t.dy) / 120));
                return 'transform: translate(' + t.dx + 'px, ' + t.dy + 'px); opacity: ' + o + ';'
                    + (t.tenu ? ' transition: none;' : ' transition: transform .25s ease-out, opacity .25s ease-out;');
            },
         }"
         class="pointer-events-none fixed inset-x-0 top-0 z-[250] flex flex-col items-center gap-2 px-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
        <template x-for="t in liste" :key="t.id">
            <div role="status"
                 x-on:pointerdown="saisir(t, $event)" x-on:pointermove="glisser(t, $event)"
                 x-on:pointerup="lacher(t)" x-on:pointercancel="lacher(t)"
                 x-bind:class="t.vu ? 'translate-y-0 opacity-100' : '-translate-y-6 opacity-0'"
                 x-bind:style="style(t)"
                 class="pointer-events-auto flex w-full max-w-sm cursor-grab touch-none select-none items-center gap-3 rounded-2xl bg-ink px-4 py-3 text-sm text-brand-50 shadow-warm transition duration-300">
                {{-- L'argent reçu : la photo de celui qui envoie, une pastille verte « + » --}}
                <span x-show="t.image" class="relative shrink-0">
                    <img x-bind:src="t.image || ''" alt="" class="h-10 w-10 rounded-full bg-white object-cover ring-1 ring-white/20">
                    <span class="absolute -bottom-0.5 -right-0.5 grid h-4 w-4 place-items-center rounded-full bg-green-500 text-ink ring-2 ring-ink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" class="h-2.5 w-2.5"><path d="M12 6v12M6 12h12"/></svg></span>
                </span>
                <span x-show="!t.image" x-bind:class="{ 'bg-green-500': t.genre === 'ok' || t.genre === 'recu', 'bg-red-500': t.genre === 'erreur', 'bg-brand-300': t.genre === 'info' }"
                      class="grid h-6 w-6 shrink-0 place-items-center rounded-full text-ink">
                    <svg x-show="t.genre === 'ok' || t.genre === 'recu'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <svg x-show="t.genre === 'erreur'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg>
                    <svg x-show="t.genre === 'info'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M12 11v6M12 7.5v.5" stroke-linecap="round"/></svg>
                </span>
                <span class="min-w-0 flex-1 leading-snug">
                    <span x-show="t.titre" class="block text-[0.6667rem] text-brand-50/55" x-text="t.titre"></span>
                    <span class="block" x-text="t.texte"></span>
                </span>
            </div>
        </template>
    </div>

    {{-- Incarnation : un administrateur regarde ce compte. Le bandeau reste
         visible partout pour qu'on n'oublie jamais où l'on est. --}}
    @if (session('impersonated_by'))
        <div class="hors-ecran fixed inset-x-0 top-0 z-[120] flex items-center justify-center gap-3 bg-red-600 px-4 py-2 text-center text-xs text-white">
            <span>Vous voyez le compte de <b>{{ $u->business_name ?: $u->email }}</b> depuis l'administration.</span>
            <form method="POST" action="{{ route('impersonate.stop') }}" class="shrink-0">
                @csrf
                <button class="rounded-full bg-white/20 px-3 py-1 transition-colors hover:bg-white/30">Revenir à l'admin</button>
            </form>
        </div>
        <div class="hors-ecran h-9 w-full lg:hidden"></div>
    @endif

    {{-- ===== PREMIÈRE VISITE : créer son Tchin PIN, puis la biométrie (components/premiere-visite).
         Avant le reste de la page : ses scripts disent aux autres fenêtres automatiques
         d'attendre. Jamais pendant qu'un administrateur regarde le compte. ===== --}}
    @unless (session('impersonated_by'))
        <x-premiere-visite />
    @endunless

    {{-- ===== SIDEBAR (desktop) ===== --}}
    <aside class="hidden shrink-0 lg:sticky lg:top-0 lg:flex lg:h-[100dvh] lg:w-[5.5rem] lg:flex-col lg:items-center lg:py-6">
        {{-- Logo --}}
        <a href="{{ route('dashboard') }}" aria-label="Tchin" class="grid h-11 w-11 shrink-0 place-items-center">
            {{-- La pile orange du kit Tchin v1.0, sans fond (17 oct. 2026). --}}
            <img src="{{ asset('images/marque/tchin_symbole_orange.svg') }}" alt="Tchin" class="h-9 w-9 object-contain">
        </a>

        @isset($sidebarNav)
            {{ $sidebarNav }}
        @else
        {{-- BLOC 1 : accueil, affiliation, liens de paiement, API — les mêmes
             entrées et les mêmes icônes que la barre du bas sur téléphone. --}}
        <div class="mt-8 flex flex-col items-center gap-1.5 rounded-full border border-ink/10 bg-white p-2 shadow-soft">
            @foreach ($navMobile as $item)
                <a href="{{ $item['href'] }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" @if ($item['active']) aria-current="page" @endif
                   {{-- La présentation de l'affiliation s'ouvre la première fois. --}}
                   @if ($item['affiliation'] ?? false) x-on:click.prevent="localStorage.getItem('tchin_ref_v2') ? (window.location = '/parrainage') : (refSheet = true)" @endif
                   @class([
                       'grid h-11 w-11 place-items-center rounded-full transition-colors',
                       'bg-ink text-brand-50' => $item['active'],
                       'text-ink/45 hover:bg-ink/5 hover:text-ink' => ! $item['active'],
                   ])>
                    <x-fin :name="$item['dessin']" class="h-5 w-5" />
                </a>
            @endforeach
        </div>

        {{-- BLOC 2 : la banque, seule. Grisée et sans lien tant que l'identité n'est pas vérifiée. --}}
        <div class="mt-3 flex flex-col items-center rounded-full border border-ink/10 bg-white p-2 shadow-soft">
            @if ($banqueFermee)
            <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" title="Banque : vérifiez votre identité pour l’ouvrir" aria-label="Banque, vérifiez votre identité pour l’ouvrir"
               class="relative grid h-11 w-11 place-items-center rounded-full text-ink/20 transition-colors hover:bg-ink/5 hover:text-ink/40">
                <x-fin name="safety-box-11435480" class="h-5 w-5" />
                @if ($navBanque['soon'] ?? false)
                    <span class="absolute -right-2 -top-1 rounded-full bg-brand-300 px-1.5 text-[0.4848rem] font-medium leading-4 text-ink ring-2 ring-white">Bientôt</span>
                @endif
            </a>
            @else
            <a href="{{ $navBanque['href'] }}" title="{{ $navBanque['label'] }}" aria-label="{{ $navBanque['label'] }}" @if ($navBanque['active']) aria-current="page" @endif
               @if ($navBanque['soon'] ?? false) x-on:click.prevent="banqueSheet = true" @endif
               @class([
                   'relative grid h-11 w-11 place-items-center rounded-full transition-colors',
                   'bg-ink text-brand-50' => $navBanque['active'],
                   'text-ink/45 hover:bg-ink/5 hover:text-ink' => ! $navBanque['active'],
               ])>
                <x-fin name="safety-box-11435480" class="h-5 w-5" />
                @if ($navBanque['soon'] ?? false)
                    <span class="absolute -right-2 -top-1 rounded-full bg-brand-300 px-1.5 text-[0.4848rem] font-medium leading-4 text-ink ring-2 ring-white">Bientôt</span>
                @endif
            </a>
            @endif
        </div>
        @endisset

        {{-- En bas, à la place de la déconnexion (passée dans l'en-tête, à côté
             du profil) : Letou, dans l'anneau qui tourne. --}}
        <a href="{{ route('letou') }}" title="Letou, l'assistant" aria-label="Letou, l'assistant" @if ($letouActif) aria-current="page" @endif
           class="mt-auto grid h-[3.4rem] w-[3.4rem] shrink-0 place-items-center transition-transform hover:scale-105">
            {{-- Le « o » de Letou, animé (kit Letou v2.0, « Repos »), seul : ni anneau ni cadre. --}}
            <img src="{{ asset('images/letou/repos.webp') }}" alt="" width="320" height="320" class="h-full w-full object-contain">
        </a>
    </aside>

    {{-- ===== ZONE PRINCIPALE ===== --}}
    <div class="lg:flex lg:min-w-0 lg:flex-1 lg:flex-col">

        {{-- HEADER DESKTOP : à gauche le profil — photo, salutation, nom et
             badges, tout mène au profil — avec la déconnexion au bout de la
             pilule, après un trait fin ; à droite
             les notifications, le scanner et les paramètres. --}}
        <header class="motif sticky top-0 z-30 hidden lg:block">
            <div class="flex items-center justify-between gap-4 px-6 py-5">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex min-w-0 items-center gap-3 rounded-full border border-ink/10 bg-white py-2 pl-2 pr-2 shadow-soft">
                        <a href="{{ route('profil') }}" title="Mon profil" aria-label="Mon profil" class="relative grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-50 ring-1 ring-ink/10">
                            @if ($avatar)
                                <img src="{{ $avatar }}" alt="" class="absolute inset-0 h-full w-full rounded-full object-cover">
                            @else
                                {{-- Pas encore de photo : le rond orange du kit, la pile blanche au milieu (17 oct. 2026). --}}
                                <span class="absolute inset-0 grid place-items-center rounded-full" style="background: #E67A1E">
                                    <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="" style="width: 62%">
                                </span>
                            @endif
                        </a>
                        <div class="min-w-0">
                            <p class="text-[0.6667rem] leading-none text-ink/45">{{ $greeting }}</p>
                            <div class="mt-1 flex min-w-0 items-center gap-1">
                                <a href="{{ route('profil') }}" @class([
                                    'truncate text-base leading-tight',
                                    'text-ink' => $deskName || $nomAffiche,
                                    'text-brand-500' => ! ($deskName || $nomAffiche),
                                ])>{{ $deskName ?: ($nomAffiche ?: "Nom d'utilisateur") }}</a>
                                <x-badges :badges="$badges" taille="h-4 w-4" />
                                <a href="{{ route('profil') }}" aria-label="Modifier le profil" class="shrink-0 p-0.5 text-ink/35 transition-colors hover:text-ink">
                                    <svg viewBox="0 0 32 32" fill="currentColor" class="h-3.5 w-3.5"><path d="{{ $editPath }}"/></svg>
                                </a>
                            </div>
                        </div>

                        {{-- La déconnexion, au bout de la pilule, après un trait fin. --}}
                        <span class="h-7 w-px shrink-0 bg-ink/10" aria-hidden="true"></span>
                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button type="submit" title="Déconnexion" aria-label="Déconnexion"
                                    class="grid h-10 w-10 place-items-center rounded-full text-red-600 transition-colors hover:bg-red-50">
                                <x-fin name="logout" class="h-[1.0909rem] w-[1.0909rem]" />
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Dès 1280 px, la cloche, le scanner et Paramètres s'affichent dans l'écran de
                     droite (components/colonne-ecran) ; le bouton de ce que montre l'écran est
                     noir. En dessous, la page du moment décide (et la cloche ouvre le panneau). --}}
                <div class="flex shrink-0 items-center gap-2"
                     x-data="{
                         ecran: { vue: null, feuille: null },
                         actif(nom, page) {
                             if (!this.ecran.vue) { return page }
                             return this.ecran.feuille === 'scanner' ? nom === 'scanner' : this.ecran.vue === nom;
                         },
                     }"
                     x-on:tchin-ecran-etat.window="ecran = $event.detail">
                    {{-- Le bouton propre à la page, s'il y en a un (le contrat de la banque). --}}
                    @isset($headerAction)
                        {{ $headerAction }}
                    @endisset

                    {{-- La cloche : de 1024 à 1279 px, elle ouvre le panneau de droite
                         (components/panneau-notifications) ; dès 1280 px, les notifications
                         dans l'écran de droite. Le lien reste pour un clic du milieu. --}}
                    <a href="{{ route('notifications') }}" title="Notifications" aria-label="Notifications{{ $nonLues ? ', '.$nonLues.' non lue'.($nonLues > 1 ? 's' : '') : '' }}"
                       x-data="{ nonLues: {{ $nonLues }} }" x-on:tchin-notifs-lues.window="nonLues = 0"
                       x-on:tchin-notifs-compte.window="nonLues = $event.detail"
                       x-on:click.prevent="$dispatch('tchin-notifs')"
                       x-bind:class="{ 'border-ink bg-ink text-brand-50': actif('notifications', @js(request()->routeIs('notifications'))), 'border-ink/10 bg-white text-ink hover:bg-ink hover:text-brand-50': !actif('notifications', @js(request()->routeIs('notifications'))) }"
                       @class([
                           'relative grid h-[3.25rem] w-[3.25rem] place-items-center rounded-full border shadow-soft transition-colors',
                           'border-ink bg-ink text-brand-50' => request()->routeIs('notifications'),
                           'border-ink/10 bg-white text-ink hover:bg-ink hover:text-brand-50' => ! request()->routeIs('notifications'),
                       ])>
                        <x-fin name="notification" class="h-5 w-5" />
                        <span x-show="nonLues > 0" @unless ($nonLues) x-cloak @endunless x-text="nonLues > 9 ? '9+' : nonLues"
                              class="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-red-600 px-1 text-[0.6667rem] leading-none text-white ring-2 ring-brand-50">{{ $nonLues > 9 ? '9+' : $nonLues }}</span>
                    </a>

                    {{-- Le scanner : son icône et une pastille cadenas, sans lien, tant que l'identité n'est pas vérifiée. --}}
                    @if ($banqueFermee)
                    <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" title="Scanner : vérifiez votre identité pour l’ouvrir"
                          class="relative inline-flex h-[3.25rem] items-center gap-2 rounded-full border border-ink/10 bg-white px-5 text-sm text-ink shadow-soft transition-colors hover:border-ink/30">
                        <x-fin name="scanner" class="h-5 w-5" />
                        Scanner
                        <span aria-hidden="true" class="pointer-events-none absolute -bottom-[0.1212rem] -right-[0.1212rem] grid h-[1.0909rem] w-[1.0909rem] place-items-center rounded-full bg-brand-500 text-ink ring-2 ring-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6667rem] w-[0.6667rem]"><rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg></span>
                    </a>
                    @else
                    <button type="button" x-on:click="$dispatch('tchin-scanner')"
                            x-bind:class="{ 'border-ink bg-ink text-brand-50': actif('scanner', false), 'border-ink/10 bg-white text-ink hover:bg-ink hover:text-brand-50': !actif('scanner', false) }"
                            class="inline-flex h-[3.25rem] items-center gap-2 rounded-full border border-ink/10 bg-white px-5 text-sm text-ink shadow-soft transition-colors hover:bg-ink hover:text-brand-50">
                        <x-fin name="scanner" class="h-5 w-5" />
                        Scanner
                    </button>
                    @endif

                    <a href="{{ route('parametres') }}" title="Paramètres" aria-label="Paramètres"
                       x-on:click="if (ecran.vue && !$event.ctrlKey && !$event.metaKey && !$event.shiftKey) { $event.preventDefault(); $dispatch('tchin-ecran', { vue: 'parametres' }) }"
                       x-bind:class="{ 'border-ink bg-ink text-brand-50': actif('parametres', @js(request()->routeIs('parametres'))), 'border-ink/10 bg-white text-ink hover:bg-ink hover:text-brand-50': !actif('parametres', @js(request()->routeIs('parametres'))) }"
                       @class([
                           'grid h-[3.25rem] w-[3.25rem] place-items-center rounded-full border shadow-soft transition-colors',
                           'border-ink bg-ink text-brand-50' => request()->routeIs('parametres'),
                           'border-ink/10 bg-white text-ink hover:bg-ink hover:text-brand-50' => ! request()->routeIs('parametres'),
                       ])>
                        <x-fin name="parametres" class="h-5 w-5" />
                    </a>
                </div>
            </div>
        </header>

        {{-- HEADER MOBILE : la photo, la salutation, le nom et ses badges ; en face,
             les notifications, le scanner et les paramètres. Toucher la photo,
             le nom ou le crayon mène au profil. --}}
        <header class="hors-ecran motif sticky top-0 z-40 px-4 pt-3 lg:hidden {{ $hideMobileHeader ? 'hidden' : '' }}">
            <div class="flex items-center justify-between gap-2 pb-2.5">
                <div class="flex min-w-0 items-center gap-2.5">
                    <a href="{{ route('profil') }}" aria-label="Mon profil" class="shrink-0">
                        @if ($avatar)
                            <img src="{{ $avatar }}" alt="" class="h-9 w-9 rounded-full object-cover ring-1 ring-ink/10">
                        @else
                            {{-- Pas encore de photo : le rond orange du kit, la pile blanche au milieu (17 oct. 2026). --}}
                            <span class="grid h-9 w-9 place-items-center rounded-full" style="background: #E67A1E">
                                <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="" style="width: 62%">
                            </span>
                        @endif
                    </a>

                    <div class="min-w-0">
                        <p class="text-[0.6667rem] leading-4 text-ink/50">{{ $greeting }}</p>
                        <div class="flex min-w-0 items-center gap-0.5">
                            <a href="{{ route('profil') }}" @class([
                                'truncate text-[0.7879rem] leading-5',
                                'text-ink' => $nomAffiche,
                                'text-brand-500' => ! $nomAffiche,
                            ])>{{ $nomAffiche ?: "Nom d'utilisateur" }}</a>
                            <x-badges :badges="$badges" taille="h-3.5 w-3.5" />
                            <a href="{{ route('profil') }}" aria-label="Modifier le profil" class="shrink-0 p-0.5 text-ink/35">
                                <svg viewBox="0 0 32 32" fill="currentColor" class="h-3 w-3"><path d="{{ $editPath }}"/></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    <a href="{{ route('notifications') }}" aria-label="Notifications{{ $nonLues ? ', '.$nonLues.' non lue'.($nonLues > 1 ? 's' : '') : '' }}"
                       x-data="{ nonLues: {{ $nonLues }} }" x-on:tchin-notifs-lues.window="nonLues = 0"
                       @class([
                           'relative grid h-9 w-9 place-items-center rounded-full ring-1 transition-colors',
                           'bg-ink text-brand-50 ring-ink' => request()->routeIs('notifications'),
                           'bg-white text-ink ring-ink/10 hover:bg-ink hover:text-brand-50' => ! request()->routeIs('notifications'),
                       ])>
                        <x-fin name="notification" class="h-[1.0909rem] w-[1.0909rem]" />
                        @if ($nonLues)
                            <span x-show="nonLues > 0" class="absolute -right-1 -top-1 grid h-[1.0909rem] min-w-[1.0909rem] place-items-center rounded-full bg-red-600 px-1 text-[0.6061rem] leading-none text-white ring-2 ring-brand-50">{{ $nonLues > 9 ? '9+' : $nonLues }}</span>
                        @endif
                    </a>
                    {{-- Le scanner : son icône et une pastille cadenas, sans lien, tant que l'identité n'est pas vérifiée. --}}
                    @if ($banqueFermee)
                    <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" aria-label="Scanner : vérifiez votre identité pour l’ouvrir"
                          class="relative grid h-9 w-9 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10">
                        <x-fin name="scanner" class="h-[1.0909rem] w-[1.0909rem]" />
                        <span aria-hidden="true" class="pointer-events-none absolute -bottom-[0.1818rem] -right-[0.1818rem] grid h-[1.0909rem] w-[1.0909rem] place-items-center rounded-full bg-brand-500 text-ink ring-2 ring-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6667rem] w-[0.6667rem]"><rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg></span>
                    </a>
                    @else
                    <button type="button" x-on:click="$dispatch('tchin-scanner')" aria-label="Scanner"
                            class="grid h-9 w-9 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">
                        <x-fin name="scanner" class="h-[1.0909rem] w-[1.0909rem]" />
                    </button>
                    @endif
                    <a href="{{ route('parametres') }}" aria-label="Paramètres"
                       @class([
                           'grid h-9 w-9 place-items-center rounded-full ring-1 transition-colors',
                           'bg-ink text-brand-50 ring-ink' => request()->routeIs('parametres'),
                           'bg-white text-ink ring-ink/10 hover:bg-ink hover:text-brand-50' => ! request()->routeIs('parametres'),
                       ])>
                        <x-fin name="parametres" class="h-[1.0909rem] w-[1.0909rem]" />
                    </a>
                </div>
            </div>
        </header>

        <main data-principal class="px-4 pt-3 lg:px-8 lg:pt-6 lg:pb-10 {{ $mainPb }}">
            {{ $slot }}
        </main>
    </div>

    {{-- ===== L'ÉCRAN DE DROITE (ordinateur large, ≥ 1280 px) =====
         À droite, placé comme la barre de gauche : du haut en bas de l'écran,
         toujours là. Un écran de téléphone : il montre les notifications,
         Paramètres, le scanner, le Tchin PIN… (components/colonne-ecran). Jamais
         dans une page qu'il affiche lui-même. --}}
    @unless (\App\Support\Ecran::actif())
        <x-colonne-ecran />
    @endunless

    {{-- ===== NAVBAR (mobile) =====
         À gauche, une pilule blanche : accueil, affiliation, liens de
         paiement, API. À droite, deux ronds reliés, à l'encre : la banque et
         Letou, cerné de l'anneau de l'IA. La déconnexion est dans Paramètres.
         Sous 360 px de large, les ronds passent de 44 à 36 px pour que tout
         tienne sur une ligne. --}}
    @isset($mobileBar)
        <div class="hors-ecran">{{ $mobileBar }}</div>
    @else
    <nav class="hors-ecran fixed inset-x-0 bottom-0 z-40 px-4 pb-2 lg:hidden">
        <div class="mx-auto flex max-w-md items-center gap-2">
            <div class="flex flex-1 items-center justify-between gap-1 rounded-full border border-ink/10 bg-white/95 p-[0.4242rem] shadow-warm backdrop-blur">
                @foreach ($navMobile as $item)
                    <a href="{{ $item['href'] }}" aria-label="{{ $item['label'] }}" @if ($item['active']) aria-current="page" @endif
                       {{-- La présentation de l'affiliation s'ouvre la première fois. --}}
                       @if ($item['affiliation'] ?? false) x-on:click.prevent="localStorage.getItem('tchin_ref_v2') ? (window.location = '/parrainage') : (refSheet = true)" @endif
                       @class([
                           'grid h-11 w-11 shrink-0 place-items-center rounded-full transition-colors',
                           'bg-ink text-brand-50' => $item['active'],
                           'text-ink/50 hover:bg-ink/5 hover:text-ink' => ! $item['active'],
                       ])>
                        <x-fin :name="$item['dessin']" class="h-5 w-5" />
                    </a>
                @endforeach
            </div>

            {{-- Les deux ronds reliés : un seul dessin (deux cercles et leur col),
                 à l'encre, les boutons posés au centre de chaque cercle — en
                 pourcentages, pour suivre la taille du dessin. --}}
            <div class="relative aspect-[124/60] w-[7.75rem] shrink-0">
                <svg viewBox="0 0 124 60" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true"
                     style="filter: drop-shadow(0 12px 16px rgba(120,60,12,.22)) drop-shadow(0 3px 6px rgba(20,20,20,.12))">
                    <path d="M49.28 7.02Q62 16 74.72 7.02A30 30 0 1 1 74.72 52.98Q62 44 49.28 52.98A30 30 0 1 1 49.28 7.02Z" fill="#161616"/>
                </svg>

                {{-- Grisée et sans lien tant que l'identité n'est pas vérifiée. --}}
                @if ($banqueFermee)
                <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" aria-label="Banque : vérifiez votre identité pour l’ouvrir"
                      class="absolute left-[6.45%] top-[13.33%] grid h-[73.33%] w-[35.48%] place-items-center rounded-full text-brand-50/25">
                    <x-fin name="safety-box-11435480" class="h-5 w-5" />
                    @if ($navBanque['soon'] ?? false)
                        <span class="absolute -right-2 -top-1 rounded-full bg-brand-300 px-1.5 text-[0.5455rem] font-medium leading-4 text-ink ring-2 ring-ink">Bientôt</span>
                    @endif
                </a>
                @else
                <a href="{{ $navBanque['href'] }}" aria-label="{{ $navBanque['label'] }}" @if ($navBanque['active']) aria-current="page" @endif
                   @if ($navBanque['soon'] ?? false) x-on:click.prevent="banqueSheet = true" @endif
                   @class([
                       'absolute left-[6.45%] top-[13.33%] grid h-[73.33%] w-[35.48%] place-items-center rounded-full transition-colors',
                       'bg-brand-50 text-ink' => $navBanque['active'],
                       'text-brand-50/75 hover:bg-white/10 hover:text-brand-50' => ! $navBanque['active'],
                   ])>
                    <x-fin name="safety-box-11435480" class="h-5 w-5" />
                    @if ($navBanque['soon'] ?? false)
                        <span class="absolute -right-2 -top-1 rounded-full bg-brand-300 px-1.5 text-[0.5455rem] font-medium leading-4 text-ink ring-2 ring-ink">Bientôt</span>
                    @endif
                </a>
                @endif

                {{-- Letou : le « o » animé (kit Letou v2.0, « Repos »), seul sur le noir de la barre :
                     ni anneau ni disque clair (17 oct. 2026). --}}
                <a href="{{ route('letou') }}" aria-label="Letou, l'assistant" @if ($letouActif) aria-current="page" @endif
                   class="absolute right-[6.45%] top-[13.33%] grid h-[73.33%] w-[35.48%] place-items-center transition-transform active:scale-95">
                    <img src="{{ asset('images/letou/repos.webp') }}" alt="" width="320" height="320" class="h-full w-full object-contain">
                </a>
            </div>
        </div>
    </nav>
    @endisset

    {{-- ===== BADGES : pourquoi on voit chacun, quand on le touche =====
         L'image à gauche et le titre à sa suite, le texte dessous, aligné à
         gauche, et un seul bouton : Fermer. Les feuilles n'ont ni trait ni
         croix en haut. --}}
    <div x-show="badge" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="badge = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="badge = null">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                @foreach ($badges as $b)
                    <div x-show="badge === '{{ $b['cle'] }}'">
                        <div class="flex items-center gap-3.5">
                            @if ($b['type'] === 'drapeau')
                                <img src="{{ $b['img'] }}" alt="" class="h-12 w-12 shrink-0 rounded-full object-cover">
                            @else
                                <x-badge :type="$b['type']" class="h-12 w-12 shrink-0" />
                            @endif
                            <h2 class="min-w-0 text-lg leading-snug">{{ $b['titre'] }}</h2>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-ink/60">{{ $b['texte'] }}</p>
                    </div>
                @endforeach

                <button type="button" x-on:click="badge = null" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
            </div>
        </div>
    </div>

    {{-- ===== SCANNER : envoyer à un compte Tchin (components/scanner) ===== --}}
    @unless ($banqueFermee)
        <x-scanner />
        {{-- L'argent reçu d'un autre compte : un avis en haut de l'écran, tout de suite
             (une seule fois : pas dans l'écran de droite, la grande page l'a déjà). --}}
        @unless (\App\Support\Ecran::actif())
            <x-avis-direct />
        @endunless
    @endunless

    {{-- ===== UNE FEUILLE ENVOYÉE PAR LA GRANDE PAGE (components/feuille-ecran) =====
         Dans l'écran de droite : le détail d'une transaction de l'accueil, et la suite. --}}
    <x-feuille-ecran />

    {{-- ===== NOTIFICATIONS (ordinateur) : le panneau de droite que la cloche ouvre ;
         il porte aussi les fonctions des cartes de la page Notifications. ===== --}}
    <x-panneau-notifications />

    {{-- ===== BANQUE : ce qui arrive en 2027 ===== --}}
    <div x-show="banqueSheet" x-cloak class="fixed inset-0 z-[110]">
        <div class="absolute inset-0 bg-ink/60 backdrop-blur-sm" x-on:click="banqueSheet = false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="banqueSheet = false">
            <div class="mx-auto max-h-[88vh] w-full max-w-md overflow-hidden rounded-4xl border border-ink/10 bg-brand-50 shadow-warm" x-on:click.stop>
                {{-- La bannière ouvre la feuille, bord à bord : elle porte déjà le
                     titre et les quatre volets. --}}
                <img src="{{ asset('images/banque_tchin.png') }}" alt="La banque Tchin : le coffre"
                     width="600" height="200" class="block w-full">

                <div class="p-7 sm:p-8">
                    <span class="inline-flex items-center gap-2 rounded-full bg-brand-300 px-3 py-1 text-xs text-ink">
                        <span class="h-1.5 w-1.5 rounded-full bg-ink"></span>
                        Ouverture en 2027
                    </span>

                    <h2 class="mt-3 text-xl leading-snug">Tchin devient votre banque</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink/65">
                        Un coffre pour mettre votre argent de côté, rempli et vidé par Mobile Money : ce sera la grande mise à jour de 2027.
                    </p>

                    <p class="mt-4 rounded-2xl bg-ink/[0.04] px-4 py-3 text-xs leading-relaxed text-ink/60">
                        D'ici là, nous obtenons les autorisations nécessaires. Tenir l'argent d'autrui
                        ne s'improvise pas.
                    </p>

                    <button type="button" x-on:click="banqueSheet = false"
                            class="mt-5 inline-flex w-full items-center justify-center gap-2.5 rounded-full bg-ink py-4 text-sm text-brand-50 transition-colors hover:bg-brand-500">
                        J'ai compris
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== PARRAINAGE : la présentation, la première fois (refaite le 17 oct. 2026, sans
         l'ancienne illustration) : un bandeau Nuit au motif du kit avec la pile de pièces, les
         parts du parrainage v2 (App\Services\Referral), un seul bouton. ===== --}}
    @php $refPaliers = \App\Services\Referral::PALIERS; @endphp
    <div x-show="refSheet" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="refSheet = false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="refSheet = false">
            <div class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 shadow-warm" x-on:click.stop>
                <div class="relative overflow-hidden bg-ink px-5 pb-5 pt-5 text-brand-50">
                    <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 38% auto repeat; opacity: .07"></span>
                    <img src="{{ asset('images/marque/tchin_pile_orange.svg') }}" alt="" class="pointer-events-none absolute" style="right: -4%; top: 8%; width: 34%">
                    <div class="relative" style="max-width: 66%">
                        <img src="{{ asset('images/marque/tchin_logo_blanc.svg') }}" alt="Tchin" class="h-[1.2121rem] w-auto">
                        <p class="mt-4 text-[0.7273rem] text-brand-50/60">Parrainage</p>
                        <p class="mt-1 text-[1.4545rem] leading-tight">Invitez, gagnez à vie</p>
                    </div>
                    <div class="relative mt-4 flex items-end gap-1.5">
                        @foreach ($refPaliers as $k => [$seuil, $nomP, $partP])
                            <div class="min-w-0 flex-1 rounded-2xl px-2.5 py-2 {{ $k === 2 ? 'bg-brand-500 text-ink' : 'bg-brand-50/10' }}">
                                <p class="text-[1.0909rem] leading-none">{{ (int) round($partP * 100) }} %</p>
                                <p class="mt-1 truncate text-[0.6061rem] {{ $k === 2 ? 'text-ink/70' : 'text-brand-50/55' }}">{{ $nomP }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="p-5">
                    <div class="space-y-2.5">
                        @foreach ([
                            ['Partagez votre lien', 'Sur WhatsApp, ou donnez votre code.'],
                            ['Votre filleul est récompensé', 'Des cartes Cashback pendant 90 jours.'],
                            ['Vous gagnez à vie', 'Sur chacune de ses opérations.'],
                        ] as $n => [$t, $d])
                            <div class="flex items-center gap-3">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full {{ $n === 2 ? 'bg-brand-500 text-ink' : 'bg-ink text-brand-50' }} text-[0.7273rem]">{{ $n + 1 }}</span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm">{{ $t }}</p>
                                    <p class="truncate text-[0.6667rem] text-ink/50">{{ $d }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" x-on:click="localStorage.setItem('tchin_ref_v2','1'); window.location='/parrainage'" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">
                        Voir mon parrainage
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Les notifications push : la clé VAPID du site et les adresses, pour
         js/push.js (abonner cet appareil, le garder rattaché au compte). --}}
    @php
        $clePush = rescue(fn () => \App\Services\WebPush::clePublique(), null, false);
    @endphp
    {{-- ===== LE PONT de l'écran de droite (components/colonne-ecran) =====
         Quand cette page est affichée DANS l'écran, elle dit à la grande page quand
         elle est prête, quand une fenêtre s'ouvre par-dessus (scanner, Tchin PIN), et
         lui passe les nouvelles (PIN créé, type de notification coupé, première
         visite finie). Ses liens vers une autre page changent la grande page ; ceux
         qui restent dans l'écran (la même page, Notifications, Paramètres) ne
         laissent pas de trace dans l'historique. --}}
    <script>
        (function () {
            let haut = null;
            try { if (window.self !== window.top && window.top.location.origin === window.location.origin && window.top.tchinEcran) { haut = window.top } } catch (_) {}
            if (!haut) { return }
            const vers = (nom, detail) => { try { haut.dispatchEvent(new haut.CustomEvent(nom, { detail: detail })) } catch (_) {} };
            const chemins = @js([route('notifications', [], false), route('parametres', [], false)]);
            // La couche par-dessus l'écran (dépôt, retrait) : ce n'est pas la page de l'écran.
            let dessus = false;
            try { dessus = !!(window.frameElement && window.frameElement.hasAttribute('data-dessus')) } catch (_) {}
            if (!dessus) {
                document.addEventListener('alpine:initialized', () => vers('tchin-ecran-pret', { chemin: window.location.pathname, nonLues: {{ (int) $nonLues }} }));
                window.addEventListener('pagehide', () => vers('tchin-ecran-quitte'));
            }
            window.addEventListener('tchin-feuille', (e) => vers('tchin-ecran-feuille', e.detail));
            ['tchin-securite-fait', 'type-avis', 'tchin-feuille-action'].forEach((nom) => window.addEventListener(nom, (e) => vers(nom, e.detail)));
            window.addEventListener('tchin-file-libre', () => { try { if (haut.tchinFile) { haut.tchinFile.liberer() } } catch (_) {} });
            document.addEventListener('click', (e) => {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return }
                const a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
                if (!a || a.hasAttribute('download') || (a.target && a.target !== '_self')) { return }
                const href = a.getAttribute('href') || '';
                if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel|sms):/i.test(href)) { return }
                let url;
                try { url = new URL(a.href, window.location.href) } catch (_) { return }
                e.preventDefault();
                const ici = url.origin === window.location.origin
                    && (url.pathname === window.location.pathname || chemins.includes(url.pathname) || a.hasAttribute('data-ecran'));
                if (ici) { window.location.replace(url.href) } else { haut.location.href = url.href }
            });
        })();
    </script>

    @if ($clePush)
        <script>window.TCHIN_PUSH = @js(['cle' => $clePush, 'abonner' => route('notifications.push'), 'essai' => route('notifications.push.essai'), 'actives' => (bool) ($u->notif_actives ?? true)]);</script>
        <script src="{{ asset('js/push.js') }}?v={{ @filemtime(base_path('../public_html/js/push.js')) }}"></script>
    @endif
</div>
</x-layouts.base>
