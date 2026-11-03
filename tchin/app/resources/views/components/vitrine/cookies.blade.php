{{--
    Le consentement aux cookies (23 oct. 2026), sur toutes les pages publiques (gabarit vitrine).
    Trois familles : nécessaires (toujours), mesure d'audience, publicité. Le choix est gardé 6 mois dans le cookie
    « tchin_cookies » (ex. « 1.0.1.1729650000 » = version, mesure, publicité, date), puis redemandé.
    Les outils ne se chargent QU'APRÈS l'accord, et seulement si leur identifiant est réglé (Setting) :
      cookies_google_tag  (G-… pour la mesure d'audience Google Analytics, AW-… pour Google Ads)
      cookies_meta_pixel  (identifiant du pixel Meta : Facebook / Instagram)
    Le lien « Gérer les cookies » (href="#cookies", dans le pied) rouvre le choix. Pas de select, pas d'alerte.
--}}
@php
    $googleTag = (string) \App\Models\Setting::get('cookies_google_tag', '');
    $metaPixel = (string) \App\Models\Setting::get('cookies_meta_pixel', '');
@endphp
<div class="ck" data-ck hidden>
    <section class="ck__carte" role="dialog" aria-labelledby="ck-titre" aria-describedby="ck-texte" data-ck-carte>
        <div class="ck__tete">
            <img src="{{ asset('images/marque/tchin_symbole_orange.svg') }}" alt="" width="40" height="40">
            <h2 id="ck-titre">Vos cookies, votre choix</h2>
        </div>
        <p id="ck-texte">Nous utilisons des cookies nécessaires au site et, avec votre accord, des cookies de mesure d’audience et de publicité pour améliorer Tchin et vous montrer des offres utiles. <a href="{{ route('legal') }}#confidentialite-10">En savoir plus</a></p>
        <div class="ck__choix" data-ck-details hidden>
            <label class="ck__ligne"><span><strong>Nécessaires</strong><small>Connexion, sécurité, préférences. Toujours actifs.</small></span><input type="checkbox" checked disabled><i aria-hidden="true"></i></label>
            <label class="ck__ligne"><span><strong>Mesure d’audience</strong><small>Comprendre les pages visitées pour améliorer le site.</small></span><input type="checkbox" data-ck-famille="mesure"><i aria-hidden="true"></i></label>
            <label class="ck__ligne"><span><strong>Publicité</strong><small>Vous montrer nos offres sur Facebook, Instagram et Google, et mesurer nos campagnes.</small></span><input type="checkbox" data-ck-famille="pub"><i aria-hidden="true"></i></label>
        </div>
        <div class="ck__boutons">
            <button type="button" class="ck__bouton ck__bouton--plein" data-ck-action="tout">Tout accepter</button>
            <button type="button" class="ck__bouton" data-ck-action="refuser">Refuser</button>
            <button type="button" class="ck__bouton ck__bouton--lien" data-ck-action="details">Personnaliser</button>
            <button type="button" class="ck__bouton ck__bouton--plein" data-ck-action="enregistrer" hidden>Enregistrer mes choix</button>
        </div>
    </section>
</div>

<style>
    .ck { position: fixed; z-index: 70; left: 1rem; bottom: 1rem; width: min(calc(100% - 2rem), 27rem); }
    .ck[hidden] { display: none; }
    .ck__carte { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; padding: 1.375rem; border-radius: 1.5rem; background: var(--nuit, #171310); color: var(--blanc, #FFF8EF); box-shadow: 0 1rem 2.5rem rgba(23, 19, 16, .3); animation: ck-monte .5s cubic-bezier(.2, .8, .2, 1) both; }
    @keyframes ck-monte { from { opacity: 0; transform: translateY(1.5rem); } to { opacity: 1; transform: none; } }
    .ck__tete { display: flex; align-items: center; gap: .75rem; }
    .ck__tete img { width: 2.5rem; height: 2.5rem; }
    .ck__tete h2 { font-size: 1.25rem; font-weight: 400; line-height: 1.2; color: var(--blanc, #FFF8EF); }
    .ck p { font-size: .9375rem; line-height: 1.55; color: var(--argile, #B5A08C); }
    .ck p a { color: var(--orange, #E67A1E); }
    .ck__choix { display: grid; border-top: .0625rem solid var(--bordure-sombre, #3B2F26); }
    .ck__choix[hidden] { display: none; }
    .ck__ligne { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .875rem 0; border-bottom: .0625rem solid var(--bordure-sombre, #3B2F26); cursor: pointer; }
    .ck__ligne span { display: grid; gap: .25rem; }
    .ck__ligne strong { font-weight: 400; color: var(--blanc, #FFF8EF); }
    .ck__ligne small { font: 400 .8125rem/1.35 var(--petit, Georgia, serif); color: var(--argile, #B5A08C); }
    .ck__ligne input { position: absolute; opacity: 0; pointer-events: none; }
    .ck__ligne i { flex: none; position: relative; width: 2.75rem; height: 1.5rem; border-radius: 999rem; background: var(--bordure-sombre, #3B2F26); transition: background .25s; }
    .ck__ligne i::after { content: ""; position: absolute; top: .1875rem; left: .1875rem; width: 1.125rem; height: 1.125rem; border-radius: 50%; background: var(--blanc, #FFF8EF); transition: transform .25s cubic-bezier(.2, .8, .2, 1); }
    .ck__ligne input:checked + i { background: var(--orange, #E67A1E); }
    .ck__ligne input:checked + i::after { transform: translateX(1.25rem); }
    .ck__ligne input:disabled + i { opacity: .6; }
    .ck__ligne input:focus-visible + i { outline: .125rem solid var(--orange, #E67A1E); outline-offset: .125rem; }
    .ck__boutons { display: flex; align-items: center; gap: .5rem; white-space: nowrap; }
    .ck__bouton { padding: .75rem 1.125rem; border-radius: 999rem; border: .0625rem solid var(--bordure-sombre, #3B2F26); background: transparent; color: var(--blanc, #FFF8EF); font: 400 .9375rem/1 var(--petit, Georgia, serif); cursor: pointer; }
    .ck__bouton[hidden] { display: none; }
    .ck__bouton--plein { border-color: var(--orange, #E67A1E); background: var(--orange, #E67A1E); color: var(--cacao, #3A1C0A); }
    .ck__bouton[data-ck-action="enregistrer"] { margin-left: auto; }
    .ck__bouton--lien { margin-left: auto; padding-inline: .25rem; border: 0; color: var(--argile, #B5A08C); text-decoration: underline; text-underline-offset: .2em; }
    /* Téléphone (24 oct. 2026) : feuille claire en bas de l'écran, pleine largeur, boutons sur une ligne. */
    @media (max-width: 640px) {
        .ck { left: 0; right: 0; bottom: 0; width: 100%; }
        .ck__carte { gap: .875rem; padding: 1.25rem 1.25rem calc(1.125rem + env(safe-area-inset-bottom)); border-radius: 1.5rem 1.5rem 0 0; background: var(--blanc, #FFF8EF); color: var(--cacao, #3A1C0A); box-shadow: 0 -.75rem 2.5rem rgba(23, 19, 16, .35); max-height: 85vh; overflow-y: auto; animation-name: ck-monte-tel; }
        .ck__tete h2 { color: var(--cacao, #3A1C0A); font-size: 1.1875rem; }
        .ck p { color: var(--taupe, #6E5846); font-size: .875rem; }
        .ck p a { color: var(--orange-profond, #A84A08); }
        .ck__choix { border-top-color: var(--filet, #EADFD0); }
        .ck__ligne { padding: .75rem 0; border-bottom-color: var(--filet, #EADFD0); }
        .ck__ligne strong { color: var(--cacao, #3A1C0A); }
        .ck__ligne small { color: var(--taupe, #6E5846); }
        .ck__ligne i { background: var(--filet, #EADFD0); }
        .ck__ligne i::after { background: #FFFFFF; box-shadow: 0 .0625rem .1875rem rgba(58, 28, 10, .25); }
        .ck__boutons { gap: .5rem; }
        .ck__bouton { flex: 1 1 0; padding: .8125rem .5rem; font-size: .875rem; text-align: center; border-color: var(--filet, #EADFD0); color: var(--cacao, #3A1C0A); }
        .ck__bouton--plein { border-color: var(--orange, #E67A1E); color: var(--cacao, #3A1C0A); }
        .ck__bouton--lien { flex: 0 0 auto; padding-inline: .25rem; color: var(--taupe, #6E5846); }
    }
    @keyframes ck-monte-tel { from { transform: translateY(100%); } to { transform: none; } }
</style>

<script>
    (function () {
        var NOM = 'tchin_cookies', DUREE = 180 * 86400, GOOGLE = @json($googleTag), META = @json($metaPixel);
        var boite = document.querySelector('[data-ck]');
        if (!boite) return;
        var lireChoix = function () {
            var m = document.cookie.match(/(?:^|;\s*)tchin_cookies=([^;]+)/);
            if (!m) return null;
            var p = decodeURIComponent(m[1]).split('.');
            return p.length >= 3 ? { mesure: p[1] === '1', pub: p[2] === '1' } : null;
        };
        var charge = {};
        var charger = function (c) {
            if (GOOGLE && (c.mesure || c.pub) && !charge.google) {
                charge.google = true;
                var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(GOOGLE); document.head.appendChild(s);
                window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
                gtag('consent', 'default', { analytics_storage: c.mesure ? 'granted' : 'denied', ad_storage: c.pub ? 'granted' : 'denied', ad_user_data: c.pub ? 'granted' : 'denied', ad_personalization: c.pub ? 'granted' : 'denied' });
                gtag('js', new Date()); gtag('config', GOOGLE);
            }
            if (META && c.pub && !charge.meta) {
                charge.meta = true;
                !function (f, b, e, v, n, t, s) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments) }; if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s) }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
                fbq('init', META); fbq('track', 'PageView');
            }
        };
        var garder = function (c) {
            document.cookie = NOM + '=' + ['1', c.mesure ? '1' : '0', c.pub ? '1' : '0', Math.floor(Date.now() / 1000)].join('.') + '; Max-Age=' + DUREE + '; Path=/; SameSite=Lax; Secure';
            boite.hidden = true;
            if (c.mesure || c.pub) { charger(c); }
            // Un retrait d'accord s'applique pleinement au prochain chargement de page (les outils déjà chargés restent jusque-là).
        };
        var details = function (ouvert) {
            boite.querySelector('[data-ck-details]').hidden = !ouvert;
            boite.querySelector('[data-ck-action="details"]').hidden = ouvert;
            boite.querySelector('[data-ck-action="refuser"]').hidden = false;
            boite.querySelector('[data-ck-action="tout"]').hidden = ouvert;
            boite.querySelector('[data-ck-action="enregistrer"]').hidden = !ouvert;
        };
        var ouvrir = function (avecDetails) {
            var c = lireChoix() || { mesure: false, pub: false };
            boite.querySelectorAll('[data-ck-famille]').forEach(function (x) { x.checked = !!c[x.dataset.ckFamille]; });
            details(!!avecDetails);
            boite.hidden = false;
        };
        boite.addEventListener('click', function (e) {
            var b = e.target.closest('[data-ck-action]'); if (!b) return;
            var a = b.dataset.ckAction;
            if (a === 'tout') garder({ mesure: true, pub: true });
            if (a === 'refuser') garder({ mesure: false, pub: false });
            if (a === 'details') details(true);
            if (a === 'enregistrer') {
                var c = {}; boite.querySelectorAll('[data-ck-famille]').forEach(function (x) { c[x.dataset.ckFamille] = x.checked; });
                garder(c);
            }
        });
        document.addEventListener('click', function (e) {
            var l = e.target.closest('a[href$="#cookies"]'); if (!l) return;
            e.preventDefault(); ouvrir(true);
        });
        window.tchinCookies = { ouvrir: ouvrir, choix: lireChoix };
        var c = lireChoix();
        if (c) { charger(c); } else { setTimeout(function () { ouvrir(false); }, 900); }
    })();
</script>
