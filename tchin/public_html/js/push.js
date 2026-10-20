/*
 * Tchin — abonner cet appareil aux notifications push.
 *
 * window.tchinPush :
 *   - etat()      → 'actif' | 'inactif' | 'bloque' | 'impossible' ;
 *   - activer()   → demande la permission, s'abonne (clé VAPID du site) et
 *                   confie l'abonnement au serveur ;
 *   - couper()    → se désabonne ici et chez le serveur ;
 *   - essai()     → une notification d'essai, tout de suite ;
 *   - rafraichir()→ une fois par visite : si la permission est donnée, redonne
 *                   l'abonnement au serveur (il suit le compte connecté).
 * La configuration vient du gabarit (window.TCHIN_PUSH : cle, abonner, essai, actives).
 */
(function () {
    'use strict';

    var cfg = window.TCHIN_PUSH || {};
    var possible = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    function octets(b64) {
        var s = atob((b64 + '='.repeat((4 - b64.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
        var o = new Uint8Array(s.length);
        for (var i = 0; i < s.length; i++) { o[i] = s.charCodeAt(i) }
        return o;
    }

    function appeler(methode, url, corps) {
        return fetch(url, {
            method: methode,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': (document.querySelector('meta[name=csrf-token]') || {}).content || '',
            },
            body: JSON.stringify(corps || {}),
        }).then(function (r) {
            return r.json().catch(function () { return {} }).then(function (j) {
                if (!r.ok || j.ok === false) { throw new Error(j.message || 'Une erreur est survenue. Réessayez.') }
                return j;
            });
        });
    }

    function enregistrement() {
        return navigator.serviceWorker.register('/push-sw.js', { scope: '/' }).then(function () { return navigator.serviceWorker.ready });
    }

    function abonnementActuel() {
        return navigator.serviceWorker.getRegistration('/').then(function (reg) { return reg ? reg.pushManager.getSubscription() : null });
    }

    window.tchinPush = {
        possible: possible,

        etat: function () {
            if (!possible) { return Promise.resolve('impossible') }
            if (Notification.permission === 'denied') { return Promise.resolve('bloque') }
            if (Notification.permission !== 'granted') { return Promise.resolve('inactif') }
            return abonnementActuel().then(function (s) { return s ? 'actif' : 'inactif' }).catch(function () { return 'inactif' });
        },

        activer: function () {
            if (!possible) { return Promise.reject(new Error('Ce navigateur ne reçoit pas les notifications push.')) }
            return Notification.requestPermission().then(function (permission) {
                if (permission !== 'granted') { throw new Error('Notifications refusées : autorisez-les pour Tchin dans les réglages du navigateur.') }
                return enregistrement();
            }).then(function (reg) {
                return reg.pushManager.getSubscription().then(function (s) {
                    return s || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: octets(cfg.cle) });
                });
            }).then(function (s) {
                return appeler('POST', cfg.abonner, s.toJSON());
            });
        },

        couper: function () {
            if (!possible) { return Promise.resolve() }
            return abonnementActuel().then(function (s) {
                if (!s) { return null }
                return appeler('DELETE', cfg.abonner, { endpoint: s.endpoint }).catch(function () {}).then(function () { return s.unsubscribe() });
            }).catch(function () {});
        },

        essai: function () { return appeler('POST', cfg.essai, {}) },

        rafraichir: function () {
            if (!possible || !cfg.actives || Notification.permission !== 'granted') { return }
            try {
                if (sessionStorage.getItem('tchin_push_vu')) { return }
                sessionStorage.setItem('tchin_push_vu', '1');
            } catch (_) {}
            abonnementActuel().then(function (s) {
                if (s) { appeler('POST', cfg.abonner, s.toJSON()).catch(function () {}) }
            }).catch(function () {});
        },
    };

    window.tchinPush.rafraichir();
})();
