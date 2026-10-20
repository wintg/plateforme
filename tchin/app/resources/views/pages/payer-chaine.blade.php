@php
    // BNB (BNB Chain) et SOL (Solana), 29 sept. 2026 : la page ouverte dans le
    // navigateur du portefeuille du client (MetaMask, OKX, Bitget, TokenPocket,
    // Phantom…), sans session Tchin. Le montant et l'adresse du dépôt ; le virement
    // se lance tout seul, il n'a qu'à valider ; puis retour dans son navigateur.
    $total = rtrim(rtrim(number_format((float) $depot->total, 6, ',', ' '), '0'), ',');
    $paye = $depot->statut === 'recu';
    $bnb = $devise === 'BNB';
    // Trust Wallet (BNB) : si son navigateur n'a pas de portefeuille, son écran d'envoi, rempli.
    $trust = 'https://link.trustwallet.com/send?asset='.($bnb ? 'c20000714' : 'c501').'&address='.urlencode($depot->adresse).'&amount='.rtrim(rtrim(number_format((float) $depot->total, 6, '.', ''), '0'), '.');
@endphp
<x-layouts.base title="Payer en {{ $devise }} · Tchin">
    <main class="motif grid min-h-[100dvh] place-items-center px-4 py-10">
        <div class="w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm"
             x-data="payerChaine({ famille: @js($bnb ? 'evm' : 'sol'), adresse: @js($depot->adresse), wei: @js($wei), total: @js($total), code: @js($devise), paye: @js($paye), message: @js($bnb ? null : route('crypto.payer.sol', $depot)), journal: @js(route('crypto.journal', $depot)), etat: @js(route('crypto.payer.etat', $depot)), retour: @js(route('dashboard')), csrf: @js(csrf_token()) })">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset($bnb ? 'images/cryptos/bnb.svg' : 'images/cryptos/sol.svg') }}" alt="" class="h-12 w-12 shrink-0 rounded-full">
                <h1 class="min-w-0 text-lg leading-snug">Dépôt Tchin en {{ $bnb ? 'BNB' : 'SOL' }}</h1>
            </div>

            <div class="mt-5 rounded-3xl bg-white px-4 py-4 text-center ring-1 ring-ink/10">
                <p class="text-xs text-ink/50">À envoyer</p>
                <p class="mt-1 text-3xl tracking-tight">{{ $total }} <span class="text-base text-brand-500">{{ $devise }}</span></p>
                <p class="mt-3 break-all rounded-2xl bg-brand-50 px-3 py-2 font-mono text-[0.7273rem] text-ink/70">{{ $depot->adresse }}</p>
            </div>

            <template x-if="etat !== 'envoye'">
                <div>
                    <button type="button" x-on:click="payer()" x-bind:disabled="etat === 'signature'"
                            class="mt-5 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500 disabled:opacity-60"
                            x-text="({ pret: 'Payer ' + cfg.total + ' ' + cfg.code, connexion: 'Acceptez la connexion…', signature: 'Validez dans votre portefeuille…' })[etat]"></button>
                    <p x-show="message" x-cloak class="mt-3 text-center text-sm text-red-600" x-text="message"></p>
                    <a x-show="trust && message" x-cloak href="{{ $trust }}"
                       class="mt-3 block w-full rounded-full bg-white py-3.5 text-center text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Ouvrir l’écran d’envoi de Trust Wallet</a>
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
            <p class="mt-4 text-center text-xs leading-relaxed text-ink/45">{{ $bnb ? 'Seulement des BNB, sur le réseau BNB Smart Chain (BEP20).' : 'Seulement des SOL, sur le réseau Solana.' }}</p>
        </div>
    </main>

    <script>
        /* BNB : le fournisseur EVM de la page (MetaMask, OKX, Bitget, TokenPocket, Trust)
           — réseau BNB Smart Chain (0x38) demandé, puis eth_sendTransaction.
           SOL : Phantom (window.phantom.solana) — le serveur prépare le message du
           virement, le portefeuille le signe et l'envoie (signAndSendTransaction).
           Chaque étape part au journal du dépôt (storage/logs/depots-crypto.log). */
        function payerChaine(cfg) {
            const pause = (ms) => new Promise((ok) => setTimeout(ok, ms));
            const fournisseur = () => {
                const w = window;
                if (cfg.famille === 'evm') {
                    const e = (w.okxwallet && w.okxwallet.request ? w.okxwallet : null) || (w.bitkeep && w.bitkeep.ethereum) || w.ethereum;
                    return e && e.request ? e : null;
                }
                const s = (w.phantom && w.phantom.solana) || (w.solana && w.solana.isPhantom ? w.solana : null);
                return s && s.request ? s : null;
            };
            const journal = (etape, detail) => {
                try {
                    const d = new FormData();
                    d.append('_token', cfg.csrf); d.append('source', 'page'); d.append('etape', etape); d.append('detail', String(detail || '').slice(0, 400));
                    fetch(cfg.journal, { method: 'POST', body: d, credentials: 'same-origin', keepalive: true }).catch(() => {});
                } catch (_) {}
            };
            const texte = (v) => { try { return JSON.stringify(v) } catch (_) { return String(v) } };
            // Le navigateur d'où il vient (ajouté par l'accueil), pour l'y ramener ; « w=trust » : ouvert par Trust Wallet.
            const params = new URLSearchParams(window.location.search);
            const nav = params.get('nav') || '';
            const attendre = async (ms) => {
                for (let t = 0; t < ms; t += 200) { if (fournisseur()) { return fournisseur() } await pause(200) }
                return fournisseur();
            };
            return {
                cfg, etat: cfg.paye ? 'envoye' : 'pret', message: '', confirme: false, trust: params.get('w') === 'trust',
                android: /Android/i.test(navigator.userAgent),
                ios: /iPhone|iPad|iPod/i.test(navigator.userAgent),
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
                    const f = await attendre(3000);
                    journal('fournisseur', (f ? (f.isMetaMask ? 'metamask' : (f.isPhantom ? 'phantom' : 'autre')) : 'aucun') + ' · ' + cfg.famille);
                    if (f) { this.payer() }
                    else { this.message = cfg.famille === 'evm' ? 'Ouvrez cette page dans votre portefeuille (MetaMask, OKX, Bitget, TokenPocket…).' : 'Ouvrez cette page dans Phantom.' }
                },
                async payer() {
                    if (this.etat === 'signature' || this.etat === 'envoye') { return }
                    this.message = '';
                    this.etat = 'connexion';
                    try {
                        const f = await attendre(1500);
                        if (!f) { throw new Error(cfg.famille === 'evm' ? 'Ouvrez cette page dans votre portefeuille (MetaMask, OKX, Bitget, TokenPocket…).' : 'Ouvrez cette page dans Phantom.') }
                        let res;
                        if (cfg.famille === 'evm') {
                            const comptes = await f.request({ method: 'eth_requestAccounts' });
                            const de = (comptes && comptes[0]) || '';
                            if (!de) { throw new Error('Déverrouillez votre portefeuille, puis touchez « Payer ».') }
                            try {
                                await f.request({ method: 'wallet_switchEthereumChain', params: [{ chainId: '0x38' }] });
                            } catch (x) {
                                if (!x || x.code !== 4902) { throw x }
                                await f.request({ method: 'wallet_addEthereumChain', params: [{ chainId: '0x38', chainName: 'BNB Smart Chain', nativeCurrency: { name: 'BNB', symbol: 'BNB', decimals: 18 }, rpcUrls: ['https://bsc-dataseed.binance.org'], blockExplorerUrls: ['https://bscscan.com'] }] });
                            }
                            // Vérifié AVANT d'envoyer (29 sept. 2026) : le réseau du portefeuille, et son
                            // solde (montant + 21 000 gaz au prix qu'il annonce) ; sinon un message clair
                            // au lieu de l'« erreur de transaction » du portefeuille.
                            const reseau = String(await f.request({ method: 'eth_chainId' }).catch(() => '') || '');
                            const bnb = (w) => (Number(w) / 1e18).toLocaleString('fr-FR', { maximumFractionDigits: 6 });
                            let solde = null, prix = null;
                            try { solde = BigInt(await f.request({ method: 'eth_getBalance', params: [de, 'latest'] })) } catch (_) {}
                            try { prix = BigInt(await f.request({ method: 'eth_gasPrice' })) } catch (_) {}
                            journal('controle', 'réseau ' + reseau + ' · solde ' + (solde === null ? '?' : String(solde)) + ' · gaz ' + (prix === null ? '?' : String(prix)));
                            if (reseau && parseInt(reseau, 16) !== 56) { throw new Error('Votre portefeuille est sur un autre réseau : choisissez « BNB Smart Chain », puis touchez « Payer ».') }
                            const valeur = BigInt(cfg.wei);
                            if (solde !== null && prix !== null && solde < valeur + prix * 21000n) {
                                throw new Error('Votre portefeuille a ' + bnb(solde) + ' BNB : il faut ' + bnb(valeur + prix * 21000n) + ' BNB (montant et frais du réseau).');
                            }
                            this.etat = 'signature';
                            journal('signature', de);
                            // Un virement simple vers une adresse ordinaire : 21 000 gaz, fixé (certains portefeuilles l'estiment mal).
                            res = await f.request({ method: 'eth_sendTransaction', params: [{ from: de, to: cfg.adresse, value: '0x' + valeur.toString(16), gas: '0x5208' }] });
                        } else {
                            const c = await f.connect();
                            const de = (c && c.publicKey ? c.publicKey.toString() : (f.publicKey ? f.publicKey.toString() : ''));
                            if (!de) { throw new Error('Déverrouillez Phantom, puis touchez « Payer ».') }
                            const r = await fetch(cfg.message, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf }, body: JSON.stringify({ de }) });
                            const j = await r.json().catch(() => ({}));
                            if (!r.ok || !j.ok) { throw new Error(j.message || 'Le virement n’a pas pu être préparé. Réessayez.') }
                            this.etat = 'signature';
                            journal('signature', de);
                            res = await f.request({ method: 'signAndSendTransaction', params: { message: j.message } });
                        }
                        journal('envoi', texte(res).slice(0, 300));
                        if (!res) { throw new Error('Le virement n’est pas parti.') }
                        this.etat = 'envoye';
                        this.suivre();
                        // Le virement est parti : retour sur Tchin, tout seul.
                        if (this.android || this.ios) { setTimeout(() => this.revenir('auto'), 1500) }
                    } catch (e) {
                        const code = e && e.code;
                        const m = String((e && e.message) || e || '');
                        journal('erreur', (code ? code + ' ' : '') + m + ' · ' + texte(e && (e.data || e.cause || e)).slice(0, 250));
                        if (code === -32002) { return } // une demande est déjà ouverte dans le portefeuille
                        this.etat = 'pret';
                        this.message = (code === 4001 || /cancel|reject|refus|denied|declined/i.test(m)) ? 'Annulé dans le portefeuille. Touchez « Payer » pour recommencer.'
                            : (/insufficient|fonds|funds/i.test(m) ? 'Votre portefeuille n’a pas assez de ' + cfg.code + ' (montant et frais du réseau).' : m);
                    }
                },
            };
        }
    </script>
</x-layouts.base>
