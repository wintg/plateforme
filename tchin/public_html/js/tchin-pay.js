/*!
 * Tchin Pay - le paiement Tchin dans votre site, sans redirection.
 * https://doc.wintg.group/paiement
 *
 *   <script src="https://tchin.tech/js/tchin-pay.js"></script>
 *   TchinPay.open({
 *     token: '…',                               // rendu par POST /api/v1/payments (champ « token »)
 *     onSuccess: function (r) { … },           // r.token, r.status = 'success'
 *     onPending: function (r) { … },           // le client valide sur son téléphone
 *     onClose: function (r) { … },             // r.reason : closed | success | replaced
 *     apparence: {                              // facultatif : aux couleurs de votre site
 *       couleur: '#0B6E4F',                     // boutons, onglet actif, menus (noir de Tchin par défaut)
 *       accent: '#F2B950',                      // montants, pastilles, voyants (orange de Tchin par défaut)
 *       panneau: '#0B3D2E',                     // la carte de gauche sur ordinateur (par défaut : couleur)
 *       logo: 'orange'                          // orange | noir | accent | aucun (ni logo ni « sécurisé par »)
 *     }
 *   });
 *
 *   // Décaisser : le client choisit où recevoir (Mobile Money ou crypto), dans la même feuille.
 *   TchinPay.receive({
 *     token: '…',                               // rendu par POST /api/v1/payouts/links (champ « token »)
 *     onSuccess: function (r) { … },           // l'argent est parti (test : tout de suite)
 *     onPending: function (r) { … },           // l'envoi est en cours chez le réseau
 *     onFailed: function (r) { … },            // échec ou lien annulé
 *     onClose: function (r) { … },
 *     apparence: { … }                          // les mêmes choix que pour open
 *   });
 *
 * La feuille de paiement de Tchin monte du bas de l'écran (téléphone et ordinateur) : Mobile Money,
 * crypto ou compte Tchin. Elle est servie par Tchin : seules ses couleurs et le logo se choisissent
 * (apparence). Le paiement fait foi côté serveur seulement (votre callback_url signé, ou
 * GET /api/v1/payments/{token}/status).
 */
(function () {
    'use strict';
    if (window.TchinPay) { return }

    var script = document.currentScript;
    var ORIGINE = 'https://tchin.tech';
    try { if (script && script.src) { ORIGINE = new URL(script.src).origin } } catch (_) {}

    var ouverte = null;

    // Tout en proportions de l'écran : la feuille a la même allure sur chaque site.
    var CSS = ''
        + ':host{all:initial}'
        + '.fond{position:fixed;inset:0;z-index:2147483000;background:rgba(23,19,16,.55);opacity:0;transition:opacity .25s ease}'
        + '.fond.vu{opacity:1}'
        + '.feuille{position:fixed;left:2.5%;right:2.5%;bottom:1.5%;z-index:2147483001;height:40vh;overflow:hidden;border-radius:6vw;background:#FFFFFF;'
        + 'transform:translateY(110%);transition:transform .34s cubic-bezier(.2,.8,.2,1),height .25s ease;box-shadow:0 -1vh 6vh rgba(23,19,16,.25)}'
        + '@media (min-width:768px){.feuille{left:50%;right:auto;width:min(34rem,94vw);margin-left:calc(min(34rem,94vw) / -2);border-radius:1.75rem;bottom:2vh}}'
        // Grand écran : la page de paiement d'ordinateur (carte noire à gauche), toujours en feuille qui monte du bas.
        + '@media (min-width:1100px){.feuille{width:min(94vw,1040px);margin-left:calc(min(94vw,1040px) / -2);background:transparent;box-shadow:none}.feuille iframe{background:transparent}}'
        + '.feuille.vu{transform:none}'
        + 'iframe{display:block;width:100%;height:100%;border:0;background:#FFFFFF}'
        + '.attente{position:absolute;inset:0;display:grid;place-items:center;background:#FFFFFF}'
        + '.attente i{width:2.5rem;aspect-ratio:1;border-radius:50%;border:.25rem solid rgba(22,22,22,.12);border-top-color:#E67A1E;animation:t .8s linear infinite}'
        + '@keyframes t{to{transform:rotate(360deg)}}'
        + '@media (prefers-reduced-motion:reduce){.fond,.feuille{transition:none}.attente i{animation:none}}';

    function rappeler(f, r) { if (typeof f === 'function') { try { f(r) } catch (_) {} } }

    function fermer(raison) {
        if (!ouverte) { return }
        var o = ouverte;
        ouverte = null;
        window.removeEventListener('message', o.ecoute);
        document.documentElement.style.overflow = o.debordement;
        o.fond.classList.remove('vu');
        o.boite.classList.remove('vu');
        setTimeout(function () { o.hote.remove() }, 360);
        rappeler(o.opts.onClose, { token: o.opts.token, reason: raison || 'closed' });
    }

    function jeton(opts) {
        var t = String(opts.token || opts.id || '');
        // On accepte aussi le payment_url rendu par l'API.
        var m = /\/(?:pay|retrait)\/([a-z0-9]{8,32})/i.exec(t);
        if (m) { t = m[1] }
        if (!/^[a-z0-9]{8,32}$/i.test(t)) { throw new Error('TchinPay.open : jeton de paiement invalide (champ « token » de POST /api/v1/payments).') }
        return t;
    }

    // L'apparence choisie (couleurs en #RRGGBB, logo parmi 4 choix), passée à la page dans son adresse.
    function apparence(opts) {
        var a = opts.apparence || opts.appearance || {};
        var q = '', accent = null;
        var hex = function (v) { v = String(v || '').replace(/^#/, ''); return /^[0-9a-f]{6}$/i.test(v) ? v.toUpperCase() : null };
        [['couleur', a.couleur || a.color], ['accent', a.accent], ['panneau', a.panneau || a.panel]].forEach(function (c) {
            var v = hex(c[1]);
            if (v) { q += '&' + c[0] + '=' + v; if (c[0] === 'accent') { accent = '#' + v } }
        });
        var logo = String(a.logo || '').toLowerCase();
        logo = ({ black: 'noir', none: 'aucun', hidden: 'aucun' })[logo] || logo;
        if (['orange', 'noir', 'accent', 'aucun'].indexOf(logo) !== -1) { q += '&logo=' + logo }
        return { q: q, accent: accent };
    }

    function ouvrir(opts, chemin) {
        opts = opts || {};
        chemin = chemin || 'pay';
        var token = jeton(opts);
        if (ouverte) { fermer('replaced') }
        opts.token = token;

        var hote = document.createElement('div');
        hote.setAttribute('data-tchin-pay', '');
        var racine = hote.attachShadow ? hote.attachShadow({ mode: 'open' }) : hote;
        var style = document.createElement('style');
        style.textContent = CSS;
        var fond = document.createElement('div');
        fond.className = 'fond';
        var boite = document.createElement('div');
        boite.className = 'feuille';
        boite.setAttribute('role', 'dialog');
        boite.setAttribute('aria-modal', 'true');
        boite.setAttribute('aria-label', chemin === 'pay' ? 'Paiement Tchin' : 'Recevoir avec Tchin');
        var cadre = document.createElement('iframe');
        cadre.title = chemin === 'pay' ? 'Paiement Tchin' : 'Recevoir avec Tchin';
        // La biométrie (Tchin ID), copier le montant et l'adresse crypto.
        cadre.allow = 'publickey-credentials-get *; clipboard-write; payment';
        var look = apparence(opts);
        cadre.src = ORIGINE + '/' + chemin + '/' + encodeURIComponent(token) + '?embed=1&vue=feuille' + look.q;
        var attente = document.createElement('div');
        attente.className = 'attente';
        var roue = document.createElement('i');
        if (look.accent) { roue.style.borderTopColor = look.accent }
        attente.appendChild(roue);
        boite.appendChild(cadre);
        boite.appendChild(attente);
        racine.appendChild(style);
        racine.appendChild(fond);
        racine.appendChild(boite);
        document.body.appendChild(hote);

        fond.addEventListener('click', function () { fermer('closed') });

        var paye = false, vue = false;
        // La feuille ne monte qu'une fois sa vraie hauteur connue (au plus tard après 2,5 s).
        var montrer = function () { if (vue) { return } vue = true; fond.classList.add('vu'); boite.classList.add('vu') };
        setTimeout(montrer, 2500);
        var ecoute = function (e) {
            if (e.origin !== ORIGINE || e.source !== cadre.contentWindow) { return }
            var d = e.data || {};
            if (d.source !== 'tchin' || (d.token && d.token !== token)) { return }
            if (d.type === 'pret') { attente.remove() }
            // La hauteur du contenu : la feuille s'y ajuste, sans dépasser l'écran.
            if (d.type === 'hauteur' && d.h > 0) {
                // La hauteur EXACTE du contenu (pas en vh : sur téléphone, 1vh compte la barre du navigateur
                // cachée, la feuille aurait de l'espace vide en bas), sans dépasser 92 % de la partie visible.
                boite.style.height = Math.min(Math.ceil(d.h), Math.floor(window.innerHeight * 0.92)) + 'px';
                montrer();
            }
            if (d.type === 'fermer') { fermer(paye ? 'success' : 'closed') }
            if (d.status === 'pending') { rappeler(opts.onPending, { token: token, status: 'pending' }) }
            if (d.status === 'failed') { rappeler(opts.onFailed, { token: token, status: 'failed' }) }
            if (d.status === 'success' && !paye) {
                paye = true;
                rappeler(opts.onSuccess, { token: token, status: 'success' });
                // La feuille montre « Paiement réussi » un instant, puis se ferme.
                setTimeout(function () { fermer('success') }, 2200);
            }
        };
        window.addEventListener('message', ecoute);
        cadre.addEventListener('load', function () { setTimeout(function () { attente.remove() }, 400) });

        ouverte = { opts: opts, hote: hote, fond: fond, boite: boite, ecoute: ecoute, debordement: document.documentElement.style.overflow };
        document.documentElement.style.overflow = 'hidden';
        setTimeout(function () { fond.classList.add('vu') }, 30);
    }

    var payer = function (o) { ouvrir(o, 'pay') };
    var recevoir = function (o) { ouvrir(o, 'retrait') };
    window.TchinPay = { open: payer, ouvrir: payer, receive: recevoir, recevoir: recevoir, close: function () { fermer('closed') }, fermer: function () { fermer('closed') } };
})();
