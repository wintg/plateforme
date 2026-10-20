@php
    // La page ouverte dans le navigateur du portefeuille du client (TronLink,
    // OKX, Bitget, TokenPocket, imToken…), sans session Tchin : le montant et
    // l'adresse du dépôt ; le virement se lance tout seul, il n'a qu'à valider.
    $total = rtrim(rtrim(number_format((float) $depot->total, 6, ',', ' '), '0'), ',');
    $paye = $depot->statut === 'recu';
    // L'USDT (TRC-20, 29 sept. 2026) se paie par l'appel « transfer » de son contrat.
    $usdt = ($devise ?? 'TRX') === 'USDT';
    $nomCrypto = $usdt ? 'USDT' : 'TRON';
@endphp
<x-layouts.base title="Payer en {{ $nomCrypto }} · Tchin">
    <main class="motif grid min-h-[100dvh] place-items-center px-4 py-10">
        <div class="w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm"
             x-data="payerTron({ adresse: @js($depot->adresse), sun: {{ $sun }}, total: @js($total), code: @js($usdt ? 'USDT' : 'TRX'), contrat: @js($contrat ?? null), paye: @js($paye), journal: @js(route('crypto.journal', $depot)), etat: @js(route('crypto.payer.etat', $depot)), retour: @js(route('dashboard')), csrf: @js(csrf_token()) })">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset($usdt ? 'images/cryptos/usdt.svg' : 'images/cryptos/trx.svg') }}" alt="" class="h-12 w-12 shrink-0 rounded-full">
                <h1 class="min-w-0 text-lg leading-snug">Dépôt Tchin en {{ $nomCrypto }}</h1>
            </div>

            <div class="mt-5 rounded-3xl bg-white px-4 py-4 text-center ring-1 ring-ink/10">
                <p class="text-xs text-ink/50">À envoyer</p>
                <p class="mt-1 text-3xl tracking-tight">{{ $total }} <span class="text-base text-brand-500">{{ $usdt ? 'USDT' : 'TRX' }}</span></p>
                <p class="mt-3 break-all rounded-2xl bg-brand-50 px-3 py-2 font-mono text-[0.7273rem] text-ink/70">{{ $depot->adresse }}</p>
            </div>

            <template x-if="etat !== 'envoye'">
                <div>
                    <button type="button" x-on:click="payer()" x-bind:disabled="etat === 'signature'"
                            class="mt-5 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500 disabled:opacity-60"
                            x-text="({ pret: 'Payer ' + cfg.total + ' ' + cfg.code, connexion: 'Acceptez la connexion…', signature: 'Validez dans votre portefeuille…' })[etat]"></button>
                    <p x-show="message" x-cloak class="mt-3 text-center text-sm text-red-600" x-text="message"></p>
                </div>
            </template>
            <template x-if="etat === 'envoye'">
                <div class="mt-5">
                    <div class="rounded-3xl px-4 py-4 text-center text-sm" x-bind:class="confirme ? 'bg-green-50 text-green-700' : 'bg-white text-ink/70 ring-1 ring-ink/10'">
                        <p class="flex items-center justify-center gap-2">
                            <span x-show="!confirme" class="h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                            <svg x-show="confirme" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4 shrink-0"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span x-text="confirme ? 'Transaction réussie' : 'Virement envoyé · confirmation du réseau…'"></span>
                        </p>
                        <p class="mt-1 text-xs opacity-80" x-text="confirme ? 'Votre dépôt est crédité sur Tchin.' : 'Quelques secondes. Vous pouvez déjà revenir sur Tchin.'"></p>
                    </div>
                    <button type="button" x-show="android || ios" x-on:click="revenir('bouton')"
                            class="mt-4 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Revenir sur Tchin</button>
                    <p x-show="!android && !ios" class="mt-3 text-center text-xs text-ink/50">Revenez sur Tchin dans votre navigateur.</p>
                </div>
            </template>
            <p class="mt-4 text-center text-xs leading-relaxed text-ink/45">{{ $usdt ? 'Seulement des USDT, sur le réseau TRON (TRC-20).' : 'Seulement des TRX, sur le réseau TRON.' }}</p>
        </div>
    </main>

    <script>
        /* Chaque portefeuille met son fournisseur TRON dans la page, parfois une
           seconde après le chargement (on l'attend) :
             - TronLink récent : window.tron (norme TIP-1193, eth_requestAccounts) ;
             - TronLink ancien : window.tronLink (tron_requestAccounts) ;
             - OKX : okxwallet.tronLink ; Bitget : bitkeep.tronLink ;
             - TokenPocket, imToken : tronWeb directement.
           Chaque étape part au journal du dépôt (storage/logs/depots-crypto.log). */
        function payerTron(cfg) {
            const pause = (ms) => new Promise((ok) => setTimeout(ok, ms));
            const delai = (p, ms) => Promise.race([p, pause(ms).then(() => { throw new Error('delai') })]);
            const fournisseur = () => {
                const w = window;
                if (w.tron && w.tron.isTronLink) { return { p: w.tron, nouveau: true, nom: 'tron' } }
                if (w.okxwallet && w.okxwallet.tronLink) { return { p: w.okxwallet.tronLink, nom: 'okx' } }
                if (w.bitkeep && w.bitkeep.tronLink) { return { p: w.bitkeep.tronLink, nom: 'bitget' } }
                if (w.tronLink) { return { p: w.tronLink, nom: 'tronLink' } }
                if (w.tronWeb) { return { p: { tronWeb: w.tronWeb }, nom: 'tronWeb' } }
                return null;
            };
            // Le navigateur d'où il vient (ajouté par l'accueil), pour l'y ramener.
            const nav = new URLSearchParams(window.location.search).get('nav') || '';
            const tronWeb = (f) => (f.p && f.p.tronWeb) || (window.bitkeep && window.bitkeep.tronWeb) || window.tronWeb || null;
            const adresse = (f) => { const t = tronWeb(f); return (t && t.defaultAddress && t.defaultAddress.base58) || '' };
            const apercu = () => {
                const w = window;
                return ['tron:' + !!w.tron, 'isTronLink:' + !!(w.tron && w.tron.isTronLink), 'tronLink:' + !!w.tronLink, 'tronWeb:' + !!w.tronWeb,
                    'okx:' + !!w.okxwallet, 'bitkeep:' + !!w.bitkeep, 'pret:' + !!(w.tronLink && w.tronLink.ready),
                    'adresse:' + !!(w.tronWeb && w.tronWeb.defaultAddress && w.tronWeb.defaultAddress.base58)].join(' ');
            };
            const journal = (etape, detail) => {
                try {
                    const d = new FormData();
                    d.append('_token', cfg.csrf); d.append('source', 'page'); d.append('etape', etape); d.append('detail', String(detail || '').slice(0, 400));
                    fetch(cfg.journal, { method: 'POST', body: d, credentials: 'same-origin', keepalive: true }).catch(() => {});
                } catch (_) {}
            };
            const texte = (v) => { try { return JSON.stringify(v) } catch (_) { return String(v) } };
            const attendre = async (ms) => {
                for (let t = 0; t < ms; t += 200) { if (fournisseur()) { return fournisseur() } await pause(200) }
                return fournisseur();
            };
            return {
                cfg, etat: cfg.paye ? 'envoye' : 'pret', message: '', confirme: false,
                android: /Android/i.test(navigator.userAgent),
                ios: /iPhone|iPad|iPod/i.test(navigator.userAgent),
                /* Après l'envoi : on suit la confirmation (le serveur vérifie le réseau). */
                suivre() {
                    const lire = () => fetch(cfg.etat, { headers: { 'Accept': 'application/json' } })
                        .then((r) => r.ok ? r.json() : null)
                        .then((j) => { if (j && j.statut === 'recu') { this.confirme = true; clearInterval(this._suivi) } })
                        .catch(() => {});
                    lire();
                    this._suivi = setInterval(lire, 4000);
                },
                /* Retour sur Tchin, dans le navigateur d'où il est parti (29 sept. 2026) :
                   l'accueil ajoute « nav » au lien de cette page (Chrome, Samsung Internet,
                   Edge, Firefox, Opera, Brave) ; inconnu : le navigateur par défaut du
                   téléphone. Android : lien « intent » (le portefeuille ouvre le navigateur) ;
                   iPhone : le lien propre au navigateur (Safari : x-safari-https). Là-bas,
                   l'accueil reprend le dépôt en cours et montre « Dépôt réussi ». Tenté tout
                   seul une fois le virement parti ; le bouton reste si le portefeuille bloque. */
                revenir(comment) {
                    journal('retour', (comment || 'bouton') + ' · ' + (nav || 'défaut'));
                    const url = cfg.retour.replace(/^https?:\/\//, '');
                    if (this.ios) {
                        window.location.href = ({ chrome: 'googlechromes://' + url, firefox: 'firefox://open-url?url=' + encodeURIComponent(cfg.retour), edge: 'microsoft-edge-https://' + url, brave: 'brave://open-url?url=' + encodeURIComponent(cfg.retour) })[nav] || 'x-safari-https://' + url;
                        return;
                    }
                    const paquet = ({ chrome: 'com.android.chrome', samsung: 'com.sec.android.app.sbrowser', edge: 'com.microsoft.emmx', firefox: 'org.mozilla.firefox', opera: 'com.opera.browser', brave: 'com.brave.browser' })[nav];
                    window.location.href = 'intent://' + url + '#Intent;scheme=https;' + (paquet ? 'package=' + paquet + ';' : '') + 'action=android.intent.action.VIEW;category=android.intent.category.BROWSABLE;S.browser_fallback_url=' + encodeURIComponent(cfg.retour) + ';end';
                },
                async init() {
                    if (this.etat === 'envoye') { this.suivre(); return }
                    if (this.etat !== 'pret') { return }
                    journal('page', apercu());
                    const f = await attendre(3000);
                    journal('fournisseur', (f ? f.nom : 'aucun') + ' · ' + apercu());
                    // Dans le portefeuille : on lance tout de suite, il n'a qu'à valider.
                    if (f) { this.payer() }
                    else { this.message = 'Ouvrez cette page dans votre portefeuille (TronLink, OKX, Bitget, TokenPocket, imToken…).' }
                },
                async payer() {
                    if (this.etat === 'signature' || this.etat === 'envoye') { return }
                    this.message = '';
                    this.etat = 'connexion';
                    try {
                        const f = await attendre(1500);
                        if (!f) { throw new Error('Ouvrez cette page dans votre portefeuille (TronLink, OKX, Bitget, TokenPocket, imToken…).') }
                        if (!adresse(f)) {
                            if (f.nouveau) {
                                journal('connexion', texte(await delai(f.p.request({ method: 'eth_requestAccounts' }), 60000)));
                            } else if (f.p.request) {
                                const r = await delai(f.p.request({ method: 'tron_requestAccounts' }), 60000);
                                journal('connexion', texte(r));
                                if (r && r.code === 4001) { throw Object.assign(new Error('refus'), { code: 4001 }) }
                            }
                        }
                        for (let t = 0; t < 5000 && !adresse(f); t += 250) { await pause(250) }
                        if (!adresse(f)) { throw new Error('Déverrouillez votre portefeuille, puis touchez « Payer ».') }
                        this.etat = 'signature';
                        journal('signature', adresse(f));
                        // L'USDT : l'appel « transfer » du contrat officiel (les frais du réseau,
                        // en énergie, sont payés par son portefeuille ; plafond 100 TRX).
                        const res = cfg.contrat
                            ? await (await tronWeb(f).contract().at(cfg.contrat)).transfer(cfg.adresse, String(cfg.sun)).send({ feeLimit: 100000000 })
                            : await tronWeb(f).trx.sendTransaction(cfg.adresse, cfg.sun);
                        journal('envoi', texte(res).slice(0, 300));
                        if (res && (typeof res === 'string' || res.result || res.txid || (res.transaction && res.transaction.txID))) {
                            this.etat = 'envoye';
                            this.suivre();
                            // Le virement est parti : retour sur Tchin, tout seul.
                            if (this.android || this.ios) { setTimeout(() => this.revenir('auto'), 1500) }
                        } else {
                            throw new Error((res && res.code) ? 'Le portefeuille a refusé : ' + res.code : 'Le virement n’est pas parti.');
                        }
                    } catch (e) {
                        const code = e && e.code;
                        const m = String((e && e.message) || e || '');
                        journal('erreur', (code ? code + ' ' : '') + m);
                        // Une demande est déjà ouverte dans le portefeuille : on la laisse aboutir.
                        if (code === -32002 || code === 4000) { return }
                        this.etat = 'pret';
                        this.message = m === 'delai' ? 'Le portefeuille n’a pas répondu. Touchez « Payer ».'
                            : (code === 4001 || /cancel|reject|refus|denied|declined/i.test(m)) ? 'Annulé dans le portefeuille. Touchez « Payer » pour recommencer.'
                            : m;
                    }
                },
            };
        }
    </script>
</x-layouts.base>
