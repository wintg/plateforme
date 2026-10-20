{{-- Letou sur la page de paiement (18 oct. 2026) : il guide chaque geste en écrivant lettre à lettre
     et AGIT (19 oct. 2026) : il reconnaît le pays et le réseau au numéro tapé et les choisit, montre
     l'étape suivante, et la fait quand on le touche. Pas de questions : il assiste seulement. Son état (letouPaiement) est posé autour de toute la page (show.blade.php) :
     sur ordinateur il flotte en bas à droite ; sur téléphone il parle dans une ligne de la carte
     (rien ne masque la page) et ses réponses s'ouvrent dans une feuille. --}}
<style>
    .letou-coin { right: 2rem; bottom: 2rem; }
</style>
<div class="letou-coin fixed hidden items-end justify-end gap-2 lg:flex" style="max-width: 92%; z-index: 90">
    {{-- La bulle qui s'écrit --}}
    <div x-show="bulle" x-cloak x-transition.opacity class="mb-2 rounded-3xl rounded-br-md bg-white px-4 py-3 text-[0.8485rem] leading-snug text-ink shadow-warm ring-1 ring-ink/10" style="max-width: 17rem">
        <span x-text="ecrit"></span><span x-show="ecrit.length < bulle.length" class="animate-pulse">|</span>
        <button type="button" x-show="ecrit.length >= bulle.length" x-on:click="bulle = ''" class="mt-1 block text-[0.6667rem] text-ink/40">Masquer</button>
    </div>

    <button type="button" x-on:click="agir()" aria-label="Letou : étape suivante" class="shrink-0 overflow-hidden rounded-full bg-white shadow-warm ring-1 ring-ink/10 transition hover:scale-105" style="width: 3.4rem; height: 3.4rem">
        <img x-bind:src="image" alt="Letou" class="h-full w-full object-cover">
    </button>
</div>

<script>
    function letouPaiement(cfgL) {
        const img = (n) => @js(asset('images/letou')) + '/' + n + '.webp';
        return {
            cfgL: cfgL, _numeroDit: false, bulle: '', ecrit: '', derniere: '', image: img('salut'), _t: null,
            init() {
                let vu = false;
                try { vu = sessionStorage.getItem('letou_salut') === '1'; sessionStorage.setItem('letou_salut', '1') } catch (_) {}
                this.derniere = 'Je vous guide pas à pas. Touchez-moi : je fais l’étape suivante avec vous.';
                let cxDit = '';
                this.$watch('cx', (v) => { if (v && v.address && cxDit !== v.payment_id) { cxDit = v.payment_id; this.dire(this.mobile ? 'Touchez votre portefeuille : il s’ouvre avec le paiement prêt. Sinon, copiez le montant et l’adresse.' : 'Scannez le QR code avec votre portefeuille, ou copiez le montant exact et l’adresse.', 'sourire') } });
                // Le dernier moyen repris d'office : Letou le dit (19 oct. 2026).
                if (this._repris && this.mode === 'momo') { setTimeout(() => this.guider({ k: 'repris', nom: this._repris }), vu ? 700 : 7000) }
                if (!vu) { setTimeout(() => this.dire('Bonjour, je suis Letou. Tapez simplement votre numéro : je reconnais votre réseau et je vous guide jusqu’au paiement.', 'salut'), 1200) } else { this.image = img('repos') }
                this.$watch('method', () => { if (this.method && this.mode === 'momo' && this._opDit !== this.method) { this.dire(this.suiteHint(), 'sourire') } });
                this.$watch('mode', (m) => this.guider(m));
                this.$watch('country', (c) => { if (c && !this.method) { this.dire('Parfait. Choisissez maintenant votre réseau Mobile Money.', 'sourire') } });
                // Letou suit chaque geste du client (19 oct. 2026).
                this.$watch('paysOuvert', (v) => { if (v) { this.guider('pays') } });
                this.$watch('reseauxOuverts', (v) => { if (v) { this.guider('reseaux') } });
                this.$watch('phone', () => { const ok = this.numeroComplet(); if (ok && !this._numeroDit) { this._numeroDit = true; setTimeout(() => this.guider('numeroOk'), 2600) } if (!ok) { this._numeroDit = false } });
                this.$watch('otpDemande', (v) => { if (v) { this.guider('otp') } });
                this.$watch('cxOuvert', (v) => { if (v) { this.guider('cryptoListe') } });
                this.$watch('cxCode', () => { if (!this.cx) { this.guider('cryptoChoisie') } });
                this.$watch('cxEnvoi', (v) => { if (v && !this.cx) { this.guider('cryptoPrepare') } });
                this.$watch('cxQrVu', (v) => { if (v && this.cx) { this.guider('qr') } });
                this.$watch('cxCopie', (v) => { if (v) { this.guider('copie-' + v) } });
                this.$watch('cxAutres', (v) => { if (v) { this.guider('autres') } });
                this.$watch('wc.etat', (v) => { if (v) { this.guider('wc-' + v) } });
                this.$watch('wc.erreur', (v) => { if (v) { this.dire(v + ' Vous pouvez réessayer, ou copier le montant et l’adresse.', 'reflexion') } });
                this.$watch('cxErreur', (v) => { if (v) { this.dire(v, 'reflexion') } });
            },
            /* La phrase de Letou pour chaque geste du client sur la page. */
            guider(k) {
                let x = {};
                if (k && typeof k === 'object') { x = k; k = k.k }
                const nom = (c) => c ? (({ TRX: 'TRON', SOL: 'Solana', GRAM: 'Gram' })[c.code] || c.code) : '';
                const sel = this.cxSel ? this.cxSel() : null;
                const reseaux = (this.methodsForCountry || []).filter((m) => m.active).map((m) => m.name);
                const p = {
                    momo: ['Mobile Money : choisissez votre pays, puis votre réseau, et tapez votre numéro. Rien n’est débité sans votre validation.', 'sourire'],
                    tchin: ['Choisissez le solde Tchin qui paie (un pays ou une crypto), puis votre Tchin ID et votre Tchin PIN. Le reçu part à l’e-mail de votre compte.', 'sourire'],
                    crypto: ['Ici vous choisissez la crypto avec laquelle vous payez : la liste montre combien vous enverrez dans chacune. Puis touchez Payer.', 'reflexion'],
                    email: ['Votre e-mail est facultatif : il sert à vous envoyer le reçu. Votre navigateur peut le remplir pour vous.', 'sourire'],
                    montant: ['Tapez le montant à payer : 100 FCFA au minimum.', 'sourire'],
                    pays: ['Choisissez le pays de votre numéro Mobile Money.', 'sourire'],
                    reseaux: ['Choisissez votre réseau' + (reseaux.length ? ' : ' + reseaux.join(', ') : '') + '.', 'sourire'],
                    numero: ['Tapez votre numéro ' + (this.selected && this.selected() ? this.selected().name : 'Mobile Money') + ' sans l’indicatif ' + (this.dial || '') + ' : il est déjà mis.', 'sourire'],
                    numeroOk: [this.sandbox ? 'Parfait. Mode test : tapez le mot de passe du compte test, puis touchez Payer.' : (this.needsOtp && this.needsOtp() ? 'Parfait. Composez maintenant le code affiché pour recevoir votre code de paiement.' : 'Parfait. Touchez Payer : la demande arrivera sur votre téléphone.'), 'sourire'],
                    pass: ['Mode test : tapez le mot de passe du compte test que le marchand vous a donné.', 'reflexion'],
                    otp: ['Tapez ici le code reçu par SMS après avoir composé le code. Il ne sert qu’une fois.', 'reflexion'],
                    payer: ['C’est parti : la demande part chez votre opérateur. Gardez votre téléphone en main et validez avec votre code secret.', 'sourire'],
                    cryptoListe: ['Choisissez votre crypto. Pas de crypto ? Revenez sur Mobile Money en haut.', 'reflexion'],
                    cryptoChoisie: [sel ? nom(sel) + ' : vous enverrez ' + this.nb(this.cryptoMontant(sel)) + ' ' + sel.code + ' sur le réseau ' + sel.network + '. Touchez « Payer en ' + nom(sel) + ' ».' : '', 'sourire'],
                    cryptoPrepare: ['Je prépare votre adresse de paiement et le montant exact…', 'reflexion'],
                    qr: ['Scannez ce QR code avec l’appli de votre portefeuille : le paiement s’y remplit.', 'sourire'],
                    'copie-montant': ['Montant copié. Collez-le tel quel dans votre portefeuille, jusqu’au dernier chiffre.', 'sourire'],
                    'copie-adresse': ['Adresse copiée. Vérifiez le réseau avant d’envoyer : ' + (this.cx ? this.cx.network : '') + '.', 'sourire'],
                    'copie-memo': ['Commentaire copié : collez-le dans le champ commentaire de votre portefeuille, il est obligatoire.', 'reflexion'],
                    autres: ['Voici d’autres portefeuilles. « Autre appli » ouvre n’importe quel portefeuille installé.', 'sourire'],
                    'wc-connexion': ['Votre portefeuille demande l’accès : acceptez dans la fenêtre qui s’ouvre.', 'reflexion'],
                    'wc-signature': ['Vérifiez le montant et validez le virement dans votre portefeuille.', 'reflexion'],
                    'wc-envoye': ['Virement envoyé ! La page se met à jour toute seule dès qu’il arrive.', 'sourire'],
                    // Ce que Letou a fait lui-même (19 oct. 2026).
                    repris: ['J’ai repris votre dernier moyen : ' + (x.nom || '') + '. Tapez votre numéro, ou touchez le logo pour changer.', 'sourire'],
                    autoPays: ['Indicatif reconnu : j’ai mis ' + (x.pays || '') + ' pour vous.', 'sourire'],
                    autoReseau: ['Numéro ' + (x.nom || '') + ' reconnu : j’ai choisi ' + (x.nom || '') + ' pour vous.', 'sourire'],
                    indispo: ['Ce numéro est un numéro ' + (x.nom || '') + ', indisponible pour le moment. Essayez un autre numéro ou la crypto.', 'reflexion'],
                    different: ['Ce numéro ressemble à un numéro ' + (x.nom || '') + ', mais vous avez choisi ' + (x.choisi || '') + '. Vérifiez votre réseau.', 'reflexion'],
                    inconnu: ['Je ne reconnais pas ce numéro pour ' + (this.countryName ? this.countryName() : 'ce pays') + '. Vérifiez-le.', 'reflexion'],
                    pret: ['Tout est prêt. Vérifiez le montant et touchez « ' + (this.payLabel ? this.payLabel() : 'Payer') + ' ».', 'sourire'],
                    reseau: ['Choisissez votre réseau, ou tapez votre numéro : je le reconnaîtrai.', 'sourire'],
                }[k];
                if (p && p[0] && p[0] !== this.bulle) { this.dire(p[0], p[1]) }
            },
            /* Ce que dit la ligne du téléphone : la phrase en train de s'écrire, sinon la dernière. */
            ligne() { return this.ecrit && this.ecrit.length < this.bulle.length ? this.ecrit : (this.bulle || this.derniere) },
            /* Une phrase qui s'écrit lettre à lettre. */
            dire(texte, humeur) {
                if (!texte) { return }
                clearInterval(this._t);
                this.bulle = texte; this.ecrit = ''; this.derniere = texte; this.image = img(humeur || 'sourire');
                let i = 0;
                this._t = setInterval(() => { i += 2; this.ecrit = texte.slice(0, i); if (i >= texte.length) { clearInterval(this._t); setTimeout(() => { this.image = img('repos') }, 1500); const t = texte; setTimeout(() => { if (this.bulle === t) { this.bulle = '' } }, 9000) } }, 28);
            },
            /* Toucher Letou : il fait l'étape suivante avec le client (jamais le paiement à sa place). */
            agir() {
                const e = this.etape();
                const champ = (id) => { const el = document.getElementById(id); if (el) { el.focus() } };
                if (e === 'montant') { champ('pay-amount'); return this.guider('montant') }
                if (e === 'pays') { this.paysOuvert = true; return }
                if (e === 'reseau') { this.reseauxOuverts = true; return }
                if (e === 'numero') { champ('pay-phone'); return this.guider('numero') }
                if (e === 'pass') { champ('pay-pass'); return this.guider('pass') }
                if (e === 'otp') { if (this.otpDemande) { champ('pay-otp') } return this.guider(this.otpDemande ? 'otp' : 'numeroOk') }
                if (e === 'payer') { return this.guider('pret') }
                if (e === 'crypto') { this.cxOuvert = true; return }
                if (e === 'tchinId') { champ('pay-tchin'); return this.guider('tchin') }
                if (e === 'tchinPin') { if (this.tc.bioIci) { return this.tcBio() } return this.dire('Tapez votre Tchin PIN à 6 chiffres sur le clavier.', 'sourire') }
                if (e === 'tchinSource') { if (this.tc.src) { return this.tcContinuerSource() } return this.dire('Choisissez le solde Tchin qui paie : le marchand reçoit sur le même solde.', 'sourire') }
                if (e === 'payerCrypto') { return this.cxChoisir(this.cxSel()) }
                if (e === 'cx') {
                    if (this.cxFournisseur()) { return this.cxPayerIci() }
                    if (!this.mobile) { this.cxQrVu = true; this.cxDessinerQr(); return this.guider('qr') }
                    return this.dire('Touchez votre portefeuille ci-dessous : il s’ouvre avec le paiement prêt. Sinon, copiez le montant et l’adresse.', 'sourire');
                }
            },
        };
    }
</script>
