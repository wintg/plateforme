/*
 * Tchin — le service worker des notifications push.
 *
 * Le serveur envoie { titre, texte, lien, tag, icone }, chiffré pour ce seul
 * navigateur ; le navigateur le déchiffre et le remet ici, même site fermé.
 * Toucher la notification ouvre (ou ramène) Tchin sur le bon écran.
 */
self.addEventListener('install', function () { self.skipWaiting() });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()) });

self.addEventListener('push', function (e) {
    var d = {};
    try { d = e.data ? e.data.json() : {} } catch (_) { d = { texte: e.data ? e.data.text() : '' } }

    e.waitUntil(self.registration.showNotification(d.titre || 'Tchin', {
        body: d.texte || '',
        icon: d.icone || '/images/notif-icone.png',
        tag: d.tag || undefined,
        lang: 'fr',
        data: { lien: d.lien || '/notifications' },
    }));
});

self.addEventListener('notificationclick', function (e) {
    e.notification.close();
    var lien = new URL((e.notification.data && e.notification.data.lien) || '/notifications', self.location.origin).href;

    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (fenetres) {
        for (var i = 0; i < fenetres.length; i++) {
            var f = fenetres[i];
            if (f.url.indexOf(self.location.origin) === 0 && 'focus' in f) {
                return f.focus().then(function (g) { return (g || f).navigate ? (g || f).navigate(lien) : null }).catch(function () { return null });
            }
        }
        return self.clients.openWindow(lien);
    }));
});
