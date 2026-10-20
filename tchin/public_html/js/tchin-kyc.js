/*!
 * Tchin KYC - la vérification d'identité de Tchin, dans votre site.
 * https://doc.wintg.group/kyc
 *
 *   <script src="https://tchin.tech/js/tchin-kyc.js"></script>
 *   TchinKYC.open({
 *     id: 'kyc_…',                          // rendu par POST /api/v1/kyc/verifications
 *     onComplete: function (r) { … },       // r.id, r.status : approved | rejected | review | expired
 *     onClose: function () { … }
 *   });
 *
 * Sur téléphone : une feuille qui monte du bas, avec le formulaire par étapes.
 * Sur ordinateur : notre code QR, à scanner avec le téléphone.
 * La fenêtre est servie par Tchin : son contenu ne se modifie pas. Le verdict fait
 * foi côté serveur seulement (callback signé, ou GET /api/v1/kyc/verifications/{id}).
 */
(function () {
    'use strict';
    if (window.TchinKYC) { return }

    var script = document.currentScript;
    var ORIGINE = 'https://tchin.tech';
    try { if (script && script.src) { ORIGINE = new URL(script.src).origin } } catch (_) {}

    var ouverte = null;

    function telephone() {
        return /Mobi|Android|iPhone|iPod/i.test(navigator.userAgent) || window.matchMedia('(max-width: 767px)').matches;
    }

    // Tout en proportions de l'écran : la fenêtre a la même allure sur chaque site, quelle que soit sa taille de texte.
    var CSS = ''
        + ':host{all:initial}'
        + '.fond{position:fixed;inset:0;z-index:2147483000;background:rgba(23,19,16,.55);opacity:0;transition:opacity .25s ease}'
        + '.fond.vu{opacity:1}'
        + '.feuille{position:fixed;left:0;right:0;bottom:0;z-index:2147483001;height:94%;overflow:hidden;border-radius:5vw 5vw 0 0;background:#FFF8EF;'
        + 'transform:translateY(100%);transition:transform .32s cubic-bezier(.2,.8,.2,1);box-shadow:0 -1vh 6vh rgba(23,19,16,.25)}'
        + '.feuille.vu{transform:none}'
        + '.carte{position:fixed;left:50%;top:50%;z-index:2147483001;width:min(92vw,58vh);height:min(92vh,82vh);overflow:hidden;border-radius:2.6vh;background:#FFF8EF;'
        + 'transform:translate(-50%,-46%);opacity:0;transition:transform .28s ease,opacity .28s ease;box-shadow:0 2vh 8vh rgba(23,19,16,.35)}'
        + '.carte.vu{transform:translate(-50%,-50%);opacity:1}'
        + 'iframe{display:block;width:100%;height:100%;border:0;background:#FFF8EF}'
        + '.attente{position:absolute;inset:0;display:grid;place-items:center;background:#FFF8EF}'
        + '.attente i{width:7%;aspect-ratio:1;border-radius:50%;border:.5vh solid rgba(22,22,22,.12);border-top-color:#E67A1E;animation:t .8s linear infinite}'
        + '@keyframes t{to{transform:rotate(360deg)}}'
        + '@media (prefers-reduced-motion:reduce){.fond,.feuille,.carte{transition:none}.attente i{animation:none}}';

    function fermer(raison) {
        if (!ouverte) { return }
        var o = ouverte;
        ouverte = null;
        window.removeEventListener('message', o.ecoute);
        document.documentElement.style.overflow = o.debordement;
        o.fond.classList.remove('vu');
        o.boite.classList.remove('vu');
        setTimeout(function () { o.hote.remove() }, 340);
        if (typeof o.opts.onClose === 'function') { try { o.opts.onClose({ id: o.opts.id, reason: raison || 'closed' }) } catch (_) {} }
    }

    function ouvrir(opts) {
        opts = opts || {};
        var id = String(opts.id || opts.token || '');
        if (!/^kyc_[A-Za-z0-9]{20,40}$/.test(id)) { throw new Error('TchinKYC.open : identifiant de vérification invalide (kyc_…).') }
        if (ouverte) { fermer('replaced') }
        opts.id = id;

        var mobile = telephone();
        var hote = document.createElement('div');
        hote.setAttribute('data-tchin-kyc', '');
        var racine = hote.attachShadow ? hote.attachShadow({ mode: 'closed' }) : hote;
        var style = document.createElement('style');
        style.textContent = CSS;
        var fond = document.createElement('div');
        fond.className = 'fond';
        var boite = document.createElement('div');
        boite.className = mobile ? 'feuille' : 'carte';
        boite.setAttribute('role', 'dialog');
        boite.setAttribute('aria-modal', 'true');
        boite.setAttribute('aria-label', 'Vérification d’identité');
        var cadre = document.createElement('iframe');
        cadre.title = 'Vérification d’identité';
        cadre.allow = 'camera; fullscreen';
        cadre.src = ORIGINE + '/verifier/' + encodeURIComponent(id) + '?vue=' + (mobile ? 'feuille' : 'qr');
        var attente = document.createElement('div');
        attente.className = 'attente';
        attente.appendChild(document.createElement('i'));
        boite.appendChild(cadre);
        boite.appendChild(attente);
        racine.appendChild(style);
        racine.appendChild(fond);
        racine.appendChild(boite);
        document.body.appendChild(hote);

        // Sur ordinateur, un clic à côté ferme ; sur téléphone, seul le bouton Fermer (on ne perd pas ses photos d'un doigt).
        if (!mobile) { fond.addEventListener('click', function () { fermer('closed') }) }

        var ecoute = function (e) {
            if (e.origin !== ORIGINE || e.source !== cadre.contentWindow) { return }
            var d = e.data || {};
            if (d.source !== 'tchin-kyc' || d.id !== id) { return }
            if (d.type === 'pret') { attente.remove() }
            if (d.type === 'termine' && typeof opts.onComplete === 'function') {
                try { opts.onComplete({ id: id, status: d.status }) } catch (_) {}
            }
            if (d.type === 'fermer') { fermer('closed') }
        };
        window.addEventListener('message', ecoute);
        cadre.addEventListener('load', function () { setTimeout(function () { attente.remove() }, 400) });

        ouverte = { opts: opts, hote: hote, fond: fond, boite: boite, ecoute: ecoute, debordement: document.documentElement.style.overflow };
        document.documentElement.style.overflow = 'hidden';
        requestAnimationFrame(function () { requestAnimationFrame(function () { fond.classList.add('vu'); boite.classList.add('vu') }) });
    }

    window.TchinKYC = { open: ouvrir, ouvrir: ouvrir, close: function () { fermer('closed') }, fermer: function () { fermer('closed') } };
})();
