@php
    /*
     * Lien de paiement, crypto (19 oct. 2026) : la page ouverte dans le navigateur du portefeuille
     * (TronLink, OKX, Bitget, TokenPocket, imToken, Trust…). Elle ne montre QUE le paiement : le
     * virement se lance tout seul, le client n'a qu'à confirmer. Les réponses d'un formulaire sont
     * déjà gardées (elles suivent le paiement), et la page d'origine voit le paiement arriver.
     * Comme pages/payer-crypto.blade.php (dépôt du tableau de bord).
     */
    $e = \App\Services\PaiementsCrypto::etat($p);
    $de = $link->api_app_id ? ($link->apiApp?->name ?: 'Application') : ($link->user?->business_name ?: 'Marchand');
    $logo = \App\Services\DepotsCrypto::logo($p->devise);
    $evm = $p->devise === 'BNB';
    $cfgP = [
        'devise' => $p->devise, 'adresse' => $p->adresse, 'montant' => $e['amount'],
        'unites' => $evm ? (string) \App\Support\Bsc::enWei((float) $p->montant) : (string) (int) round((float) $p->montant * 1_000_000),
        'contrat' => $p->devise === 'USDT' ? \App\Support\Tron::USDT : null, 'evm' => $evm,
        'paye' => $e['status'] === 'completed', 'test' => $e['mode'] === 'test',
        'etat' => route('pay.crypto.etat', ['link' => $link->token, 'jeton' => $p->jeton]),
        'simuler' => route('pay.crypto.simuler', ['link' => $link->token, 'jeton' => $p->jeton]),
        'retour' => url('/pay/'.$link->token).'?cx='.$p->jeton, 'csrf' => csrf_token(),
    ];
    $nom = ['USDT' => 'USDT', 'TRX' => 'TRON', 'BNB' => 'BNB'][$p->devise] ?? $p->devise;
@endphp
<x-layouts.base title="Payer en {{ $nom }} · Tchin">
    <main class="motif grid min-h-[100dvh] place-items-center px-4 py-8" x-data="payerPortefeuille(@js($cfgP))">
        <div class="w-full max-w-sm overflow-hidden rounded-4xl bg-white shadow-warm ring-1 ring-ink/10">
            <div class="relative bg-ink px-5 pb-5 pt-5 text-brand-50">
                <div class="flex items-center gap-3">
                    <img src="{{ $logo }}" alt="" class="h-11 w-11 shrink-0 rounded-full bg-white">
                    <div class="min-w-0 flex-1 leading-tight">
                        <p class="truncate">{{ $de }}</p>
                        <p class="truncate text-[0.7273rem] text-brand-50/55">{{ $link->title ?: 'Paiement' }}</p>
                    </div>
                    <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="Tchin" class="h-[1.2121rem] w-auto opacity-70">
                </div>
                <p class="mt-5 text-[0.7273rem] text-brand-50/55">À envoyer</p>
                <p class="mt-1 leading-none"><span class="text-[2.25rem] tracking-tight tabular-nums">{{ $e['amount'] }}</span> <span class="text-base text-brand-300">{{ $p->devise }}</span></p>
                <p class="mt-2 text-[0.6667rem] text-brand-50/50">{{ $e['network'] }} · {{ number_format((int) $p->montant_xof, 0, ',', ' ') }} FCFA</p>
                @if ($e['mode'] === 'test')<p class="mt-3 rounded-2xl bg-amber-100 px-3 py-1.5 text-[0.7273rem] text-amber-800">Mode test : aucun argent réel.</p>@endif
            </div>

            <div class="p-5">
                <template x-if="etat !== 'envoye'">
                    <div>
                        <p class="text-center text-sm text-ink/70" x-text="({ pret: cfg.test ? 'Mode test : touchez Simuler.' : 'Confirmez le paiement dans votre portefeuille.', connexion: 'Acceptez la connexion dans votre portefeuille…', signature: 'Vérifiez le montant et confirmez dans votre portefeuille…' })[etat]"></p>
                        <button type="button" x-on:click="cfg.test ? simuler() : payer()" x-bind:disabled="etat !== 'pret'"
                                class="mt-4 flex w-full items-center justify-center gap-2 rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500 disabled:opacity-60">
                            <span x-show="etat !== 'pret'" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-brand-50/30 border-t-brand-50"></span>
                            <span x-text="cfg.test ? 'Simuler le paiement' : (etat === 'pret' ? 'Confirmer le paiement' : 'En attente de votre confirmation')"></span>
                        </button>
                        <p x-show="message" x-cloak class="mt-3 text-center text-[0.7879rem] text-red-600" x-text="message"></p>
                    </div>
                </template>
                <template x-if="etat === 'envoye'">
                    <div class="text-center">
                        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full" x-bind:class="{ 'bg-green-600 text-white': confirme, 'bg-brand-100 text-brand-500': !confirme }">
                            <svg x-show="confirme" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-7 w-7"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span x-show="!confirme" class="h-6 w-6 animate-spin rounded-full border-2 border-brand-500/25 border-t-brand-500"></span>
                        </span>
                        <p class="mt-3 text-lg" x-text="confirme ? 'Paiement reçu' : 'Paiement envoyé'"></p>
                        <p class="mt-1 text-[0.7879rem] text-ink/55" x-text="confirme ? 'Merci ! Le marchand est payé.' : 'Confirmation du réseau en cours, quelques secondes.'"></p>
                        <button type="button" x-show="android || ios" x-on:click="revenir()" class="mt-4 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Revenir sur mon navigateur</button>
                    </div>
                </template>
                <p class="mt-4 text-center text-[0.6667rem] leading-relaxed text-ink/45">Seulement des {{ $p->devise }}, sur le réseau {{ $e['network'] }}. Rien d’autre à remplir : vos réponses sont déjà enregistrées.</p>
                <a href="{{ config('tchin.url', 'https://tchin.tech') }}" target="_blank" rel="noopener" class="mt-4 flex items-center justify-center gap-2 opacity-80">
                    <span class="text-[0.6061rem] uppercase tracking-[0.16em] text-ink/45">Paiement sécurisé par</span>
                    <img src="{{ \App\Models\Setting::get('logo', config('tchin.logo')) }}" alt="Tchin" class="h-4 w-auto object-contain">
                </a>
            </div>
        </div>
    </main>
    <script>
        function payerPortefeuille(cfg) {
            const pause = (ms) => new Promise((ok) => setTimeout(ok, ms));
            const fournisseur = () => {
                const w = window;
                if (cfg.evm) {
                    const e = (w.okxwallet && w.okxwallet.request ? w.okxwallet : null) || (w.bitkeep && w.bitkeep.ethereum) || w.ethereum;
                    return e && e.request ? { p: e } : null;
                }
                if (w.tron && w.tron.isTronLink) { return { p: w.tron, nouveau: true } }
                if (w.okxwallet && w.okxwallet.tronLink) { return { p: w.okxwallet.tronLink } }
                if (w.bitkeep && w.bitkeep.tronLink) { return { p: w.bitkeep.tronLink } }
                if (w.tronLink) { return { p: w.tronLink } }
                if (w.tronWeb) { return { p: { tronWeb: w.tronWeb } } }
                return null;
            };
            const attendre = async (ms) => { for (let t = 0; t < ms; t += 200) { if (fournisseur()) { return fournisseur() } await pause(200) } return fournisseur() };
            const tronWeb = (f) => (f.p && f.p.tronWeb) || (window.bitkeep && window.bitkeep.tronWeb) || window.tronWeb || null;
            const adresseTron = (f) => { const t = tronWeb(f); return (t && t.defaultAddress && t.defaultAddress.base58) || '' };
            const nav = new URLSearchParams(window.location.search).get('nav') || '';
            return {
                cfg, etat: cfg.paye ? 'envoye' : 'pret', message: '', confirme: cfg.paye,
                android: /Android/i.test(navigator.userAgent), ios: /iPhone|iPad|iPod/i.test(navigator.userAgent),
                async init() {
                    if (this.etat === 'envoye') { return this.suivre() }
                    if (cfg.test) { return }
                    // Dans le portefeuille : le virement se lance tout de suite, il n'a qu'à confirmer.
                    if (await attendre(3000)) { this.payer() } else { this.message = 'Ouvrez cette page dans votre portefeuille crypto.' }
                },
                suivre() {
                    const lire = () => fetch(cfg.etat, { headers: { Accept: 'application/json' }, cache: 'no-store' }).then((r) => r.ok ? r.json() : null)
                        .then((j) => { if (j && j.status === 'completed') { this.confirme = true; clearInterval(this._s) } }).catch(() => {});
                    lire(); this._s = setInterval(lire, 4000);
                },
                envoye() {
                    this.etat = 'envoye'; this.suivre();
                    if (this.android || this.ios) { setTimeout(() => this.revenir(), 2000) }
                },
                /* Retour dans le navigateur d'origine (lien « intent » sur Android, lien du navigateur sur iPhone). */
                revenir() {
                    const url = cfg.retour.replace(/^https?:\/\//, '');
                    if (this.ios) {
                        window.location.href = ({ chrome: 'googlechromes://' + url, firefox: 'firefox://open-url?url=' + encodeURIComponent(cfg.retour), edge: 'microsoft-edge-https://' + url, brave: 'brave://open-url?url=' + encodeURIComponent(cfg.retour) })[nav] || 'x-safari-https://' + url;
                        return;
                    }
                    const paquet = ({ chrome: 'com.android.chrome', samsung: 'com.sec.android.app.sbrowser', edge: 'com.microsoft.emmx', firefox: 'org.mozilla.firefox', opera: 'com.opera.browser', brave: 'com.brave.browser' })[nav];
                    window.location.href = 'intent://' + url + '#Intent;scheme=https;' + (paquet ? 'package=' + paquet + ';' : '') + 'action=android.intent.action.VIEW;category=android.intent.category.BROWSABLE;S.browser_fallback_url=' + encodeURIComponent(cfg.retour) + ';end';
                },
                async simuler() {
                    this.etat = 'signature';
                    try {
                        const r = await fetch(cfg.simuler, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf } });
                        const j = await r.json().catch(() => ({}));
                        if (j && j.ok) { this.confirme = j.status === 'completed'; this.envoye() } else { this.etat = 'pret'; this.message = j.message || 'Simulation impossible.' }
                    } catch (_) { this.etat = 'pret'; this.message = 'Connexion difficile. Réessayez.' }
                },
                async payer() {
                    if (this.etat !== 'pret') { return }
                    this.message = ''; this.etat = 'connexion';
                    try {
                        const f = await attendre(1500);
                        if (!f) { throw new Error('Ouvrez cette page dans votre portefeuille crypto.') }
                        if (cfg.evm) {
                            const comptes = await f.p.request({ method: 'eth_requestAccounts' });
                            const de = (comptes && comptes[0]) || '';
                            if (!de) { throw new Error('Déverrouillez votre portefeuille, puis confirmez.') }
                            try { await f.p.request({ method: 'wallet_switchEthereumChain', params: [{ chainId: '0x38' }] }) } catch (x) {
                                if (!x || x.code !== 4902) { throw x }
                                await f.p.request({ method: 'wallet_addEthereumChain', params: [{ chainId: '0x38', chainName: 'BNB Smart Chain', nativeCurrency: { name: 'BNB', symbol: 'BNB', decimals: 18 }, rpcUrls: ['https://bsc-dataseed.binance.org'], blockExplorerUrls: ['https://bscscan.com'] }] });
                            }
                            this.etat = 'signature';
                            await f.p.request({ method: 'eth_sendTransaction', params: [{ from: de, to: cfg.adresse, value: '0x' + BigInt(cfg.unites).toString(16) }] });
                            return this.envoye();
                        }
                        if (!adresseTron(f)) {
                            if (f.nouveau) { await f.p.request({ method: 'eth_requestAccounts' }) } else if (f.p.request) {
                                const r = await f.p.request({ method: 'tron_requestAccounts' });
                                if (r && r.code === 4001) { throw Object.assign(new Error('refus'), { code: 4001 }) }
                            }
                        }
                        for (let t = 0; t < 5000 && !adresseTron(f); t += 250) { await pause(250) }
                        if (!adresseTron(f)) { throw new Error('Déverrouillez votre portefeuille, puis confirmez.') }
                        this.etat = 'signature';
                        const res = cfg.contrat
                            ? await (await tronWeb(f).contract().at(cfg.contrat)).transfer(cfg.adresse, cfg.unites).send({ feeLimit: 100000000 })
                            : await tronWeb(f).trx.sendTransaction(cfg.adresse, Number(cfg.unites));
                        if (res && (typeof res === 'string' || res.result || res.txid || (res.transaction && res.transaction.txID))) { return this.envoye() }
                        throw new Error((res && res.code) ? 'Le portefeuille a refusé : ' + res.code : 'Le virement n’est pas parti.');
                    } catch (e) {
                        const code = e && e.code, m = String((e && e.message) || e || '');
                        if (code === -32002 || code === 4000) { return }
                        this.etat = 'pret';
                        this.message = (code === 4001 || /cancel|reject|refus|denied|declined/i.test(m)) ? 'Annulé dans le portefeuille. Touchez « Confirmer » pour recommencer.' : m;
                    }
                },
            };
        }
    </script>
</x-layouts.base>
