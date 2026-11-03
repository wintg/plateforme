{{--
    L'apparence choisie par le marchand (4 nov. 2026), pour la feuille de paiement et les pages « Recevoir » :
    TchinPay.open({ token, apparence: { couleur, accent, panneau, logo } }) ou TchinPay.receive(…), qui la passent
    dans l'adresse (?couleur=…&accent=…&panneau=…&logo=…). Elle est gardée pour la durée de la visite (sessionStorage,
    par page) : les écrans suivants (attente, réussite) la retrouvent sans la redemander.
      couleur : les boutons, les onglets actifs et les menus (noir de Tchin par défaut) ;
      accent  : l'orange de Tchin (montants, pastilles, voyants) ;
      panneau : la carte de gauche sur ordinateur (par défaut la couleur des boutons) ;
      logo    : orange (défaut), noir, accent (le logo à la couleur d'accent) ou aucun (ni logo ni « sécurisé par »).
    Le texte posé sur une couleur est choisi clair ou foncé selon ce qui se lit le mieux.
--}}
<style>
    html.tchin-c .bg-ink { background-color: rgb(var(--t-c) / var(--tw-bg-opacity, 1)) !important; }
    html.tchin-c .hover\:bg-coal:hover { background-color: rgb(var(--t-c2)) !important; }
    html.tchin-c .ring-ink { --tw-ring-color: rgb(var(--t-c)) !important; }
    html.tchin-c .bg-ink.text-brand-50, html.tchin-c .bg-ink .text-brand-50, html.tchin-c .bg-ink.text-white { color: rgb(var(--t-c-sur)) !important; }
    html.tchin-c .bg-ink [class*="text-brand-50/"] { color: rgb(var(--t-c-sur) / .6) !important; }
    html.tchin-c .bg-ink [class*="bg-brand-50/"] { background-color: rgb(var(--t-c-sur) / .12) !important; }

    html.tchin-p .pc-side.bg-ink { background-color: rgb(var(--t-p)) !important; color: rgb(var(--t-p-sur)) !important; }
    html.tchin-p .pc-side .text-brand-50, html.tchin-p .pc-side.text-brand-50 { color: rgb(var(--t-p-sur)) !important; }
    html.tchin-p .pc-side [class*="text-brand-50/"] { color: rgb(var(--t-p-sur) / .62) !important; }
    html.tchin-p .pc-side [class*="bg-brand-50/"] { background-color: rgb(var(--t-p-sur) / .1) !important; }
    html.tchin-p-clair .pc-side [data-tchin-symbole] { filter: invert(1); }

    html.tchin-a .bg-brand-500 { background-color: rgb(var(--t-a)) !important; color: rgb(var(--t-a-sur)) !important; }
    html.tchin-a .text-brand-500 { color: rgb(var(--t-a)) !important; }
    html.tchin-a .bg-brand-500\/10 { background-color: rgb(var(--t-a) / .1) !important; }
    html.tchin-a [class*="ring-brand-500"] { --tw-ring-color: rgb(var(--t-a) / .35) !important; }
    html.tchin-a .hover\:bg-brand-500:hover { background-color: rgb(var(--t-a)) !important; color: rgb(var(--t-a-sur)) !important; }

    html.tchin-logo-aucun [data-tchin-marque], html.tchin-logo-aucun [data-tchin-symbole] { display: none !important; }
    html.tchin-logo-accent [data-tchin-marque] img { display: none !important; }
    html.tchin-logo-accent [data-tchin-marque]::after {
        content: ''; display: inline-block; height: 1rem; aspect-ratio: 3321 / 887; background-color: rgb(var(--t-a, 225 122 33));
        -webkit-mask: url('{{ asset('images/marque/tchin_logo_noir.svg') }}') center / contain no-repeat;
        mask: url('{{ asset('images/marque/tchin_logo_noir.svg') }}') center / contain no-repeat;
    }
</style>
<script>
    (function () {
        var cle = 'tchin_apparence:' + location.pathname.split('/').slice(0, 3).join('/');
        var q = new URLSearchParams(location.search);
        var a = {};
        ['couleur', 'accent', 'panneau', 'logo'].forEach(function (k) { if (q.get(k)) { a[k] = q.get(k) } });
        try {
            if (Object.keys(a).length) { sessionStorage.setItem(cle, JSON.stringify(a)) } else { a = JSON.parse(sessionStorage.getItem(cle) || '{}') || {} }
        } catch (_) {}

        var hex = function (v) { v = String(v || '').replace(/^#/, ''); return /^[0-9a-f]{6}$/i.test(v) ? v : null };
        var rvb = function (h) { return [0, 2, 4].map(function (i) { return parseInt(h.slice(i, i + 2), 16) }) };
        var lum = function (c) {
            var f = function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4) };
            return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2]);
        };
        // Le texte posé dessus : celui des deux (encre ou crème) qui contraste le plus.
        var clair = function (c) { var l = lum(c); return (l + 0.05) / 0.058 > 0.98 / (l + 0.05) };
        var sur = function (c) { return clair(c) ? '22 22 22' : '253 246 236' };
        var ecrire = function (nom, c) { document.documentElement.style.setProperty(nom, c.join(' ')) };
        var html = document.documentElement;

        var c = hex(a.couleur), ac = hex(a.accent), p = hex(a.panneau) || c;
        if (c) {
            var v = rvb(c);
            ecrire('--t-c', v); ecrire('--t-c2', v.map(function (x) { return Math.round(x * 0.82) }));
            html.style.setProperty('--t-c-sur', sur(v)); html.classList.add('tchin-c');
        }
        if (p) {
            var w = rvb(p);
            ecrire('--t-p', w); html.style.setProperty('--t-p-sur', sur(w)); html.classList.add('tchin-p');
            if (clair(w)) { html.classList.add('tchin-p-clair') }
        }
        if (ac) {
            var x = rvb(ac);
            ecrire('--t-a', x); html.style.setProperty('--t-a-sur', sur(x)); html.classList.add('tchin-a');
        }
        if (['noir', 'accent', 'aucun'].indexOf(a.logo) !== -1) {
            html.classList.add('tchin-logo-' + a.logo);
            if (a.logo === 'noir') {
                document.addEventListener('DOMContentLoaded', function () {
                    document.querySelectorAll('[data-tchin-marque] img').forEach(function (i) { i.src = @js(asset('images/marque/tchin_logo_noir.svg')) });
                });
            }
        }
    })();
</script>
