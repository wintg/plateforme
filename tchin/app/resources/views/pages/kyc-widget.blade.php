@php
    /*
     * La fenêtre de vérification d'identité de l'API (17 oct. 2026), ouverte par
     * js/tchin-kyc.js sur le site d'un marchand (une iframe : le design est le nôtre).
     *   - formulaire : téléphone (bottom sheet, ou page ouverte depuis le code QR) ;
     *   - qr         : ordinateur, notre code QR qui ouvre cette page sur le téléphone.
     * Puis l'attente et le verdict ; la page prévient le site du marchand (postMessage).
     * En bas : « Propulsé par Wintg ».
     */
    $app = $v->apiApp;
    $marchand = $app?->name ?: 'ce service';
    $logoApp = $app?->logoUrl();
    $assets = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $cssVer = @filemtime(base_path('../public_html/css/app.css')) ?: '1';
    $cfg = [
        'id'      => $v->jeton,
        'mode'    => $mode,
        'integre' => $integre,
        'statut'  => $v->statutApi(),
        'motif'   => $v->statut === 'refuse' ? $v->motif : null,
        'etat'    => route('kyc.api.etat', $v->jeton),
        'lien'    => route('kyc.api.page', $v->jeton),
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>Vérification d’identité · Tchin</title>
    <link rel="icon" href="{{ $assets }}/images/marque/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="{{ $assets }}/fonts/slabo-27px.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $assets }}/css/app.css?v={{ $cssVer }}">
    <style>
        :root { color-scheme: light; }
        html { font-size: clamp(14px, 4.4vw, 19px); }
        @media (min-width: 768px) { html { font-size: 16px; } }
        [x-cloak] { display: none !important; }
        * { scrollbar-width: none; }
        *::-webkit-scrollbar { display: none; }
        body { -webkit-font-smoothing: antialiased; }
        /* Le code QR, comme dans le profil : coins orange, points ronds, logo dans un vrai rond. */
        .kq-cadre { position: relative; width: 15rem; aspect-ratio: 1; margin: 1.4rem auto 0; }
        .kq-coin { position: absolute; width: 2.5rem; height: 2.5rem; border: 0 solid #E17A21; }
        .kq-coin.kq-hg { left: 0; top: 0; border-left-width: .3rem; border-top-width: .3rem; border-top-left-radius: 1.45rem; }
        .kq-coin.kq-hd { right: 0; top: 0; border-right-width: .3rem; border-top-width: .3rem; border-top-right-radius: 1.45rem; }
        .kq-coin.kq-bg { left: 0; bottom: 0; border-left-width: .3rem; border-bottom-width: .3rem; border-bottom-left-radius: 1.45rem; }
        .kq-coin.kq-bd { right: 0; bottom: 0; border-right-width: .3rem; border-bottom-width: .3rem; border-bottom-right-radius: 1.45rem; }
        .kq-tuile { position: absolute; inset: .85rem; overflow: hidden; border-radius: 1.15rem; background: #fff; }
        .kq-code { position: absolute; inset: .8rem; }
        .kq-code svg { display: block; width: 100%; height: 100%; }
        .kq-logo { position: absolute; z-index: 2; left: 50%; top: 50%; display: grid; width: 21%; aspect-ratio: 1; place-items: center; border-radius: 50%; background: #E67A1E; box-shadow: 0 0 0 .3rem #fff; transform: translate(-50%, -50%); }
        .kq-logo img { width: 58%; height: 58%; object-fit: contain; }
        .kq-ligne { position: absolute; z-index: 1; left: .6rem; right: .6rem; top: 8%; height: .16rem; border-radius: 9999px; background: #E17A21; animation: kqBalaye 2.8s ease-in-out infinite; }
        @keyframes kqBalaye { 0%, 100% { top: 8% } 50% { top: 90% } }
        @media (prefers-reduced-motion: reduce) { .kq-ligne { display: none } }
        /* La fenêtre remplit exactement la feuille (téléphone) ou la carte (ordinateur) : jamais de
           défilement de la page ; seul le contenu d'une étape longue défile, les boutons restent en bas. */
        html, body { height: 100%; overflow: hidden; }
        .kw-page { display: flex; flex-direction: column; height: 100dvh; }
        .kw-main { display: flex; flex: 1; min-height: 0; flex-direction: column; }
        .kw-remplir, .kw-remplir > div[x-data] { display: flex; flex: 1; min-height: 0; flex-direction: column; }
        .kw-remplir form { display: flex; flex: 1; min-height: 0; flex-direction: column; overflow-y: auto;
            border: 0 !important; border-radius: 0 !important; background: transparent !important; padding: .25rem 0 0 !important; }
        .kw-remplir form > div:last-child { position: sticky; bottom: 0; margin-top: auto; padding: 1rem 0 .25rem; background: #FFF8EF; }
        /* Recto et verso côte à côte : l'étape de la pièce tient dans la feuille. */
        .kw-remplir [x-show="piece"] { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; }
        .kw-remplir [x-show="piece"] > * { margin-top: 0 !important; }
        .kw-remplir [x-show="piece"]:has(> [x-show="verso()"][style*="none"]) > :first-child { grid-column: span 2; justify-self: center; width: 76%; }
        .kw-remplir [x-show="piece"] button span { white-space: nowrap; font-size: .66rem; }
        .kw-centre { display: flex; flex: 1; min-height: 0; flex-direction: column; justify-content: center; }
        /* Ordinateur : le code se règle sur la hauteur de la carte, pour que tout y tienne. */
        .kw-qr { display: flex; flex: 1; min-height: 0; flex-direction: column; align-items: center; justify-content: center; }
        .kw-qr .kq-cadre { width: min(15rem, 46vh); margin-top: 3.5vh; }
        .kw-toast { position: fixed; left: 50%; top: max(1rem, env(safe-area-inset-top)); z-index: 200; transform: translateX(-50%); max-width: 90%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; border-radius: 9999px; background: #161616; color: #FFF8EF; padding: .55rem 1rem; font-size: .7879rem; }
    </style>
    <script>
        /* Les petits messages de la prise de vue (window.toast, comme dans l'espace Tchin). */
        window.toast = function (texte) {
            var t = document.createElement('div');
            t.className = 'kw-toast';
            t.textContent = texte;
            document.body.appendChild(t);
            setTimeout(function () { t.remove() }, 2200);
        };
    </script>
</head>
<body class="min-h-[100dvh] bg-brand-50 font-sans text-ink antialiased">
<div class="kw-page" x-data="kycWidget(@js($cfg))">

    {{-- Pour qui : le marchand, son logo. Fermer, dans la fenêtre du marchand. --}}
    <header class="flex items-center gap-3 px-5 pb-1" style="padding-top: max(1.25rem, env(safe-area-inset-top))">
        @if ($logoApp)
            <img src="{{ $logoApp }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover ring-1 ring-ink/10">
        @else
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-sm text-brand-50">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($marchand, 0, 1)) }}</span>
        @endif
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm leading-tight">Vérification d’identité</p>
            <p class="truncate text-xs text-ink/50">pour {{ $marchand }}</p>
        </div>
        @if ($integre)
            <button type="button" x-on:click="fermer()" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3.5 py-1.5 text-xs text-ink/70 transition-colors hover:bg-ink hover:text-brand-50">Fermer</button>
        @endif
    </header>

    <main class="kw-main px-5 pb-2 pt-3">
        @if ($mode === 'formulaire')
            {{-- Le même formulaire par étapes que le KYC Tchin. --}}
            <div x-show="vue === 'formulaire'" class="kw-remplir">
                <x-kyc-formulaire :action="route('kyc.api.envoyer', $v->jeton)" :config="$config" :api="true" />
            </div>
        @else
            {{-- Sur ordinateur : notre code, à scanner avec le téléphone. --}}
            <section x-show="vue === 'qr'" class="kw-qr rounded-[1.5rem] bg-ink px-6 py-5 text-center text-brand-50">
                <h1 class="whitespace-nowrap text-base leading-snug">Scannez avec votre téléphone</h1>
                <div class="kq-cadre">
                    <span class="kq-coin kq-hg"></span><span class="kq-coin kq-hd"></span><span class="kq-coin kq-bg"></span><span class="kq-coin kq-bd"></span>
                    <div class="kq-tuile">
                        <div class="kq-code">
                            <div x-ref="qr" class="h-full w-full"></div>
                            <span class="kq-logo"><img src="{{ $assets }}/images/marque/tchin_symbole_blanc.svg" alt=""></span>
                        </div>
                        <span class="kq-ligne" aria-hidden="true"></span>
                    </div>
                </div>
                <p class="mt-4 whitespace-nowrap text-xs text-brand-50/60" x-text="statut === 'opened' ? 'Téléphone connecté : suivez les étapes.' : 'La photo de la pièce et le selfie se font au téléphone.'"></p>
            </section>
        @endif

        {{-- L'attente du verdict (quelques secondes). --}}
        <section x-show="vue === 'attente'" x-cloak class="kw-centre items-center text-center">
            <span class="h-8 w-8 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
            <p class="mt-4 text-sm">Vérification en cours…</p>
            <p class="mt-1 text-xs text-ink/50">Quelques secondes, ne fermez pas cette fenêtre.</p>
        </section>

        {{-- Le verdict : l'image et le titre à gauche, le texte aligné à gauche. --}}
        <section x-show="vue === 'resultat'" x-cloak class="kw-centre">
            <div class="flex items-center gap-3" style="margin-top: auto">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-white"
                      x-bind:style="{ background: statut === 'approved' ? '#16A34A' : (statut === 'rejected' ? '#DC2626' : '#E67A1E') }">
                    <svg x-show="statut === 'approved'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <svg x-show="statut === 'rejected'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-5 w-5"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg>
                    <svg x-show="statut !== 'approved' && statut !== 'rejected'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><circle cx="12" cy="12" r="8"/><path d="M12 8v4.5l3 1.8" stroke-linecap="round"/></svg>
                </span>
                <h1 class="min-w-0 flex-1 truncate text-base" x-text="titre()"></h1>
            </div>
            <p class="mt-3 text-sm leading-relaxed text-ink/65" x-text="texte()"></p>
            <p x-show="motif" x-cloak class="mt-2 rounded-2xl bg-red-50 px-4 py-3 text-xs leading-relaxed text-red-700" x-text="'Motif : ' + motif"></p>
            @if ($integre)
                <button type="button" x-on:click="fermer()" style="margin-top: auto" class="mb-1 w-full whitespace-nowrap rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500">Terminer</button>
            @endif
        </section>
    </main>

    {{-- Propulsé par Wintg : toujours là, le marchand ne peut pas l'enlever. --}}
    <footer class="grid place-items-center px-5 pt-2" style="padding-bottom: max(1rem, env(safe-area-inset-bottom))">
        <a href="https://wintg.group" target="_blank" rel="noopener" aria-label="Propulsé par Wintg">
            <img src="{{ $assets }}/images/marque/wintg_propulse_par_logo_entier_clair.svg" alt="Propulsé par Wintg" class="w-auto opacity-80" style="height: 1.05rem">
        </a>
    </footer>
</div>

@if ($mode === 'qr')
    <script src="{{ $assets }}/js/qrcode.min.js"></script>
@endif
<script>
    window.kycWidget = function (cfg) {
        var FINS = ['approved', 'rejected', 'review', 'expired'];
        return {
            statut: cfg.statut, motif: cfg.motif, annonce: false, minuterie: null,
            get vue() {
                if (cfg.statut === 'expired' || this.statut === 'expired') { return 'resultat' }
                if (this.statut === 'created' || this.statut === 'opened') { return cfg.mode }
                return this.statut === 'processing' ? 'attente' : 'resultat';
            },
            init() {
                window.addEventListener('kyc-envoye', (e) => { this.maj(e.detail || {}); this.suivre() });
                if (cfg.mode === 'qr') { this.dessiner() }
                this.dire({ type: 'pret' });
                this.suivre();
                this.annoncer();
            },
            maj(d) {
                if (d.statut) { this.statut = d.statut }
                this.motif = d.motif || null;
                this.annoncer();
            },
            /* Le code QR de l'ordinateur suit le téléphone ; le téléphone, une fois le dossier parti, attend le verdict. */
            suivre() {
                clearTimeout(this.minuterie);
                if (FINS.includes(this.statut)) { return }
                if (cfg.mode !== 'qr' && this.statut !== 'processing') { return }
                this.minuterie = setTimeout(() => {
                    fetch(cfg.etat, { headers: { Accept: 'application/json' } })
                        .then((r) => r.ok ? r.json() : null).then((d) => { if (d) { this.maj(d) } })
                        .catch(() => {}).finally(() => this.suivre());
                }, document.hidden ? 6000 : 2500);
            },
            annoncer() {
                if (this.annonce || !FINS.includes(this.statut)) { return }
                this.annonce = true;
                this.dire({ type: 'termine', status: this.statut });
            },
            /* Le site du marchand (js/tchin-kyc.js) : seulement l'identifiant et le statut. */
            dire(m) {
                if (window.parent === window) { return }
                m.source = 'tchin-kyc'; m.id = cfg.id;
                window.parent.postMessage(m, '*');
            },
            fermer() { this.dire({ type: 'fermer' }) },
            titre() {
                return { approved: 'Identité vérifiée', rejected: 'Vérification non validée', review: 'Dossier reçu', expired: 'Lien expiré' }[this.statut] || '';
            },
            texte() {
                var m = @js($marchand);
                return {
                    approved: 'C’est fait : ' + m + ' en est informé.' + (cfg.integre ? '' : ' Vous pouvez revenir là où vous étiez.'),
                    rejected: 'Votre identité n’a pas pu être confirmée. Rapprochez-vous de ' + m + ' pour recommencer.',
                    review: 'Votre dossier est entre de bonnes mains : ' + m + ' vous tiendra informé.',
                    expired: 'Ce lien n’est plus valable. Demandez-en un nouveau à ' + m + '.',
                }[this.statut] || '';
            },
            /* Le code, en SVG : un point rond par module, les trois yeux arrondis, un rond vide au centre pour le logo. */
            dessiner() {
                var el = this.$refs.qr;
                if (!el || typeof QRCode === 'undefined') { return }
                var q = new QRCode(document.createElement('div'), { text: cfg.lien, width: 64, height: 64, correctLevel: QRCode.CorrectLevel.H });
                var m = q._oQRCode, n = m.getModuleCount();
                var L = Math.round(n * 0.22); if ((n - L) % 2) { L += 1 }
                var oeil = (r, c) => (r < 7 && c < 7) || (r < 7 && c >= n - 7) || (r >= n - 7 && c < 7);
                var points = '';
                for (var r = 0; r < n; r++) {
                    for (var c = 0; c < n; c++) {
                        if (!m.isDark(r, c) || oeil(r, c) || Math.hypot(r + 0.5 - n / 2, c + 0.5 - n / 2) < L / 2 + 0.6) { continue }
                        points += 'M' + (c + 0.07) + ' ' + (r + 0.5) + 'a.43 .43 0 1 0 .86 0a.43 .43 0 1 0 -.86 0';
                    }
                }
                var yeux = '';
                [[0, 0], [0, n - 7], [n - 7, 0]].forEach(function (p) {
                    yeux += '<rect x="' + (p[1] + 0.5) + '" y="' + (p[0] + 0.5) + '" width="6" height="6" rx="2" fill="none" stroke="#161616" stroke-width="1"/>'
                        + '<rect x="' + (p[1] + 2) + '" y="' + (p[0] + 2) + '" width="3" height="3" rx="1" fill="#161616"/>';
                });
                el.innerHTML = '<svg viewBox="0 0 ' + n + ' ' + n + '" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Code à scanner avec le téléphone">'
                    + '<path fill="#161616" d="' + points + '"/>' + yeux + '</svg>';
            },
        };
    };
</script>
<script defer src="{{ $assets }}/js/alpine.min.js?v={{ $cssVer }}"></script>
</body>
</html>
