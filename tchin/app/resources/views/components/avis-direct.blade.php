{{-- L'avis en direct (27 sept. 2026) : quand un autre compte vous envoie de
     l'argent (scanner) pendant que vous êtes sur le site, un avis tombe en haut
     de l'écran tout de suite — la photo de celui qui envoie, « 5 000 FCFA reçus
     de … sur votre solde Togo ». La page relit toutes les 5 s (et au retour sur
     l'onglet) ce qui est arrivé depuis sa dernière lecture (route
     « notifications.direct ») ; l'événement window `tchin-avis` le signale aussi
     aux pages qui voudraient s'en servir. La cloche garde la notification. --}}
<script>
    (() => {
        // Une seule fois, et pas dans l'écran de droite (la grande page l'a déjà).
        if (window.tchinAvisDirect || window.self !== window.top) { return }
        window.tchinAvisDirect = true;
        let depuis = @js(now()->toIso8601String());
        let enCours = false;
        const vus = new Set();
        const lire = () => {
            if (enCours || document.hidden) { return }
            enCours = true;
            // Une requête qui ne répond pas (réseau mobile) ne bloque pas les suivantes : 8 s au plus.
            const arret = window.AbortController ? new AbortController() : null;
            const minuteur = setTimeout(() => { if (arret) { arret.abort() } }, 8000);
            fetch(@js(route('notifications.direct')) + '?depuis=' + encodeURIComponent(depuis), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', signal: arret ? arret.signal : undefined })
                .then((r) => r.ok ? r.json() : null)
                .then((j) => {
                    if (!j || !Array.isArray(j.avis)) { return }
                    if (j.at) { depuis = j.at }
                    const nouveaux = j.avis.filter((a) => !vus.has(a.id)).reverse();
                    nouveaux.forEach((a) => {
                        vus.add(a.id);
                        if (window.toast) { window.toast(a.texte, 'recu', { titre: a.titre, image: a.image }) }
                    });
                    if (nouveaux.length) {
                        if (navigator.vibrate) { navigator.vibrate([30, 60, 30]) }
                        window.dispatchEvent(new CustomEvent('tchin-avis', { detail: nouveaux }));
                    }
                })
                .catch(() => {})
                .finally(() => { clearTimeout(minuteur); enCours = false });
        };
        setInterval(lire, 5000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) { lire() } });
    })();
</script>
