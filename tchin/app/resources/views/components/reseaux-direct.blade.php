{{-- La santé des réseaux en direct (27 sept. 2026).
     Toutes les 30 s (et au retour sur l'onglet), l'état de chaque réseau — encaisse
     (payin) / verse (payout) — est relu (route « reseaux.etat ») et annoncé par
     l'événement `tchin-reseaux` sur window ({ at, payin: {code: bool}, payout: {code: bool} }).
     Chaque page qui propose des réseaux l'écoute pour griser ce qui ne marche pas
     (Alpine : x-on:tchin-reseaux.window="…"). window.tchinReseauxLire() force une relecture
     (à l'ouverture d'une fenêtre). À inclure une fois par page. --}}
<script>
    (() => {
        if (window.tchinReseauxLire) { return }
        let enCours = false;
        window.tchinReseauxLire = () => {
            if (enCours) { return }
            enCours = true;
            fetch(@js(route('reseaux.etat')), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then((r) => r.ok ? r.json() : null)
                .then((j) => { if (j && j.payin) { window.tchinReseaux = j; window.dispatchEvent(new CustomEvent('tchin-reseaux', { detail: j })) } })
                .catch(() => {})
                .finally(() => { enCours = false });
        };
        setInterval(() => { if (!document.hidden) { window.tchinReseauxLire() } }, 30000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) { window.tchinReseauxLire() } });
    })();
</script>
