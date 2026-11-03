/* Le playground de l'API Tchin (demo.tchin.tech, 3 nov. 2026). La page : resources/views/playground/index.blade.php ;
   le serveur : App\Http\Controllers\PlaygroundController (il signe les appels, force le mode test, garde la boîte). */
(function () {
    'use strict';

    var cfg = JSON.parse(document.getElementById('pg-cfg').textContent || '{}');
    var jeton = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : '' };
    var lire = function (k) { try { return localStorage.getItem(k) } catch (_) { return null } };
    var garder = function (k, v) { try { localStorage.setItem(k, v) } catch (_) {} };

    async function appel(url, corps, methode) {
        var r = await fetch(url, {
            method: methode || 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': jeton(), 'X-Requested-With': 'XMLHttpRequest' },
            body: corps ? JSON.stringify(corps) : undefined,
        });
        var j = {};
        try { j = await r.json() } catch (_) {}
        j._statut = r.status;
        if (!r.ok && j.ok === undefined) { j.ok = false }
        if (!r.ok && !j.message) {
            j.message = r.status === 419 ? 'La page a expiré : rechargez-la.' : (r.status === 429 ? 'Trop d’essais d’un coup : patientez une minute.' : 'Une erreur est survenue. Réessayez.');
        }
        if (j.errors && !j.ok) { var e = Object.values(j.errors)[0]; if (e && e[0]) { j.message = e[0] } }
        return j;
    }

    var dans = function (o, chemin) { return String(chemin || '').split('.').reduce(function (x, k) { return x && x[k] !== undefined ? x[k] : null }, o) };

    async function hmac(cle, texte) {
        var k = await crypto.subtle.importKey('raw', new TextEncoder().encode(cle), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']);
        var s = await crypto.subtle.sign('HMAC', k, new TextEncoder().encode(texte));
        return Array.from(new Uint8Array(s)).map(function (b) { return b.toString(16).padStart(2, '0') }).join('');
    }
    var chaineSignee = function (d) {
        return ['timestamp', 'reference', 'token', 'status', 'amount', 'net', 'mode'].map(function (k) { return d[k] === undefined || d[k] === null ? '' : String(d[k]) }).join('.');
    };

    document.addEventListener('alpine:init', function () {
        window.Alpine.data('playground', function () {
            return {
                cfg: cfg,
                cle: 'paiement.creer', valeurs: {}, requete: {}, corps: '', envoi: false, erreur: '', reponse: null, memo: {},
                webhooks: [], dernierId: 0, nouveaux: 0, ouvert: {}, lang: lire('doc_lang') || 'curl', choixApp: false, menuTel: false, toastTexte: '',
                langages: [['curl', 'cURL'], ['php', 'PHP'], ['node', 'Node.js'], ['python', 'Python']],
                outils: [{ cle: 'boite', titre: 'Boîte à webhooks' }, { cle: 'signature', titre: 'Vérifier une signature' }, { cle: 'serveur', titre: 'Tester mon serveur' }],
                sig: { data: '', cle: '', resultat: null },
                serveur: { url: lire('pg_serveur') || '', sorte: 'completed', envoi: false, resultat: null, erreur: '' },
                connexion: { ouvert: false, etape: 'email', email: '', code: '', envoi: false, depuisTchin: false, secoue: false, attente: 0 },
                // L'apparence de la feuille (4 nov. 2026) : passée à TchinPay.open / receive, comme dans le code du marchand.
                apparence: (function () { try { return Object.assign({ couleur: '', accent: '', panneau: '', logo: 'orange' }, JSON.parse(lire('pg_apparence') || '{}')) } catch (_) { return { couleur: '', accent: '', panneau: '', logo: 'orange' } } })(),
                nuancier: ['#161616', '#E17A21', '#0B6E4F', '#1F3F6E', '#5B2A86', '#B91C1C', '#F2B950', '#DB2777', '#0E7490'],
                logos: [['orange', 'Orange'], ['noir', 'Noir'], ['accent', 'Accent'], ['aucun', 'Masqué']],

                init() {
                    if (['curl', 'php', 'node', 'python'].indexOf(this.lang) < 0) { this.lang = 'curl' }
                    try { this.memo = JSON.parse(lire('pg_memo') || '{}') || {} } catch (_) { this.memo = {} }
                    var depart = (location.hash || '').slice(1);
                    this.choisir(depart && (this.trouver(depart) || this.outils.some(function (o) { return o.cle === depart })) ? depart : 'paiement.creer');
                    this.ecouter();
                    setInterval(() => { if (!document.hidden) { this.ecouter() } }, 3000);
                    // Le retour de tchin.tech (comme l'Académie) : connecté, ou le code par e-mail.
                    var q = new URLSearchParams(location.search);
                    if (q.get('connexion') === 'email') { this.ouvrirConnexion(true) }
                    if (q.has('connexion') || q.has('connecte')) { try { history.replaceState(null, '', location.pathname + location.hash) } catch (_) {} }
                },

                // ---------------------------------------------------------- navigation
                trouver(c) { return this.cfg.appels.find(function (a) { return a.cle === c }) || null },
                appel() { return this.trouver(this.cle) },
                groupes() {
                    var g = [];
                    this.cfg.appels.forEach(function (a) {
                        var x = g.find(function (y) { return y.nom === a.groupe });
                        if (!x) { x = { nom: a.groupe, appels: [] }; g.push(x) }
                        x.appels.push(a);
                    });
                    return g;
                },
                titreCourt() { var a = this.appel(); if (a) { return a.titre } var o = this.outils.find((x) => x.cle === this.cle); return o ? o.titre : 'Playground' },
                choisir(c) {
                    this.cle = c; this.erreur = ''; this.reponse = null;
                    try { history.replaceState(null, '', '#' + c) } catch (_) {}
                    if (c === 'boite') { this.nouveaux = 0 }
                    var a = this.trouver(c);
                    if (a) {
                        this.remettre();
                        this.valeurs = {};
                        this.params().forEach((p) => { this.valeurs[p] = this.memo[a.groupe + ':' + p] || '' });
                        this.requete = Object.assign({}, a.requete || {});
                    }
                    if (window.innerWidth > 1080) { var art = document.querySelector('.doc-page'); if (art && art.getBoundingClientRect().top < 0) { art.scrollIntoView({ behavior: 'smooth' }) } }
                },
                params() { var a = this.appel(); if (!a) { return [] } var m = a.chemin.match(/\{(\w+)\}/g) || []; return m.map(function (x) { return x.slice(1, -1) }) },
                requeteCles() { var a = this.appel(); return a && a.requete ? Object.keys(a.requete) : [] },
                remettre() {
                    var a = this.appel();
                    if (!a || !a.corps) { this.corps = a && a.methode === 'POST' ? '{}' : ''; return }
                    var c = JSON.parse(JSON.stringify(a.corps));
                    Object.keys(c).forEach((k) => { if (c[k] === '{boite}') { c[k] = this.cfg.boiteUrl } });
                    this.corps = JSON.stringify(c, null, 2);
                },
                lignesCorps() { return Math.min(16, Math.max(4, (this.corps.match(/\n/g) || []).length + 2)) },

                // ---------------------------------------------------------- envoyer
                async envoyer() {
                    var a = this.appel();
                    if (!a || this.envoi) { return }
                    this.erreur = '';
                    if (a.methode === 'POST' && this.corps.trim() !== '') {
                        try { var o = JSON.parse(this.corps); if (typeof o !== 'object' || Array.isArray(o) || o === null) { throw 0 } }
                        catch (_) { this.erreur = 'Le corps n’est pas un objet JSON valide : vérifiez les guillemets et les virgules.'; return }
                    }
                    this.envoi = true;
                    var r = await appel(this.cfg.routes.envoyer, { cle: a.cle, params: this.valeurs, requete: this.requete, corps: this.corps });
                    this.envoi = false;
                    if (!r.ok) { this.reponse = null; this.erreur = r.message; return }
                    this.reponse = r;
                    // Les identifiants rendus servent aux appels suivants (l'état, l'annulation…).
                    if (r.statut < 300 && a.memo) {
                        Object.keys(a.memo).forEach((p) => { var v = dans(r.reponse, a.memo[p]); if (v) { this.memo[a.groupe + ':' + p] = v } });
                        garder('pg_memo', JSON.stringify(this.memo));
                    }
                    this.$nextTick(() => { var x = document.querySelector('.pg-reponse'); if (x) { x.scrollIntoView({ behavior: 'smooth', block: 'nearest' }) } });
                },
                classeStatut(s) { return !s ? 'gris' : (s < 300 ? 'vert' : (s < 500 ? 'orange' : 'rouge')) },
                libelleStatut(s) {
                    return ({ 200: 'Réussi', 201: 'Créé', 400: 'Refusé', 401: 'Clés absentes ou fausses', 402: 'Solde insuffisant', 403: 'Interdit', 404: 'Introuvable', 409: 'Conflit', 410: 'Méthode retirée', 422: 'Champ manquant ou invalide', 423: 'Bloqué par un contrôle', 429: 'Trop d’appels' })[s] || (s >= 500 ? 'Erreur chez Tchin' : '');
                },
                jolie(x) { if (x === null || x === undefined) { return '' } if (typeof x === 'string') { return x } return JSON.stringify(x, null, 2) },

                // ---------------------------------------------------------- la feuille
                valeurFeuille() { var a = this.appel(); return a && a.feuille && this.reponse && this.reponse.statut < 300 ? dans(this.reponse.reponse, a.feuille[1]) : null },
                peutOuvrirFeuille() { return !!this.valeurFeuille() },
                texteFeuille() { var f = this.appel().feuille[0]; return f === 'receive' ? 'Ouvrir la feuille Recevoir' : (f === 'kyc' ? 'Ouvrir la vérification' : 'Ouvrir la feuille de paiement') },
                ouvrirFeuille() {
                    var a = this.appel(), v = this.valeurFeuille();
                    if (!v) { return }
                    var fin = () => { this.toast('Regardez votre boîte : le webhook arrive dans quelques secondes.'); this.ecouter() };
                    try {
                        if (a.feuille[0] === 'kyc') { window.TchinKYC.open({ id: v, onComplete: fin, onClose: function () {} }) }
                        else if (a.feuille[0] === 'receive') { window.TchinPay.receive({ token: v, onSuccess: fin, onFailed: fin, apparence: this.apparenceChoisie() }) }
                        else { window.TchinPay.open({ token: v, onSuccess: fin, onFailed: fin, apparence: this.apparenceChoisie() }) }
                    } catch (e) { this.erreur = 'La feuille ne s’ouvre pas : ' + e.message }
                },

                // ---------------------------------------------------------- l'apparence de la feuille
                hexValide(v) { return /^#[0-9A-F]{6}$/i.test(String(v || '')) },
                apparenceChoisie() {
                    var o = {};
                    ['couleur', 'accent', 'panneau'].forEach((k) => { if (this.hexValide(this.apparence[k])) { o[k] = this.apparence[k].toUpperCase() } });
                    if (this.apparence.logo && this.apparence.logo !== 'orange') { o.logo = this.apparence.logo }
                    return o;
                },
                poserCouleur(k, v) { this.apparence[k] = v; this.garderApparence() },
                saisirCouleur(k, v) {
                    v = String(v || '').trim().replace(/^#?/, '#').toUpperCase();
                    this.apparence[k] = v === '#' ? '' : v;
                    this.garderApparence();
                },
                poserLogo(l) { this.apparence.logo = l; this.garderApparence() },
                garderApparence() { garder('pg_apparence', JSON.stringify(this.apparence)) },
                remettreApparence() { this.apparence = { couleur: '', accent: '', panneau: '', logo: 'orange' }; this.garderApparence() },
                codeApparence() {
                    var a = this.appel(), o = this.apparenceChoisie(), f = a && a.feuille && a.feuille[0] === 'receive' ? 'receive' : 'open';
                    var lignes = Object.keys(o).map(function (k) { return '    ' + k + ": '" + o[k] + "'" });
                    return 'TchinPay.' + f + '({\n  token: token,\n  onSuccess: function (r) { /* … */ }' + (lignes.length ? ',\n  apparence: {\n' + lignes.join(',\n') + '\n  }' : '') + '\n});';
                },

                // ---------------------------------------------------------- le code
                choisirLangage(l) { this.lang = l; garder('doc_lang', l) },
                cheminRempli() { var a = this.appel(); return a.chemin.replace(/\{(\w+)\}/g, (m, p) => (this.valeurs[p] || m)) },
                qs() {
                    var r = Object.keys(this.requete || {}).filter((k) => String(this.requete[k] || '').trim() !== '');
                    return r.length ? '?' + r.map((k) => encodeURIComponent(k) + '=' + encodeURIComponent(this.requete[k])).join('&') : '';
                },
                corpsObjet() {
                    var a = this.appel(), o = {};
                    try { o = this.corps.trim() ? JSON.parse(this.corps) : {} } catch (_) { return null }
                    if (a.creation) { o.env = 'test' }
                    return o;
                },
                codeDe(lang) {
                    var a = this.appel();
                    if (!a) { return '' }
                    var url = 'https://tchin.tech/api/v1' + this.cheminRempli() + this.qs();
                    var post = a.methode === 'POST', o = post ? this.corpsObjet() : null, json = o ? JSON.stringify(o) : '{}', jolie = o ? JSON.stringify(o, null, 2) : '{}';
                    if (lang === 'php') {
                        return "$ch = curl_init('" + url + "');\ncurl_setopt_array($ch, [\n    CURLOPT_RETURNTRANSFER => true,\n    CURLOPT_TIMEOUT => 30,\n"
                            + (post ? "    CURLOPT_POST => true,\n    CURLOPT_POSTFIELDS => json_encode(" + this.versPhp(o) + "),\n" : '')
                            + "    CURLOPT_HTTPHEADER => [\n        'TCHIN-PUBLIC-KEY: '.getenv('TCHIN_PUBLIC_KEY'),\n        'TCHIN-PRIVATE-KEY: '.getenv('TCHIN_PRIVATE_KEY'),\n"
                            + (post ? "        'Content-Type: application/json',\n" : '') + "        'Accept: application/json',\n    ],\n]);\n$reponse = json_decode(curl_exec($ch), true);";
                    }
                    if (lang === 'node') {
                        return "const r = await fetch('" + url + "', {\n  method: '" + a.methode + "',\n  headers: {\n    'TCHIN-PUBLIC-KEY': process.env.TCHIN_PUBLIC_KEY,\n    'TCHIN-PRIVATE-KEY': process.env.TCHIN_PRIVATE_KEY,\n"
                            + (post ? "    'Content-Type': 'application/json',\n" : '') + "    'Accept': 'application/json',\n  },\n" + (post ? "  body: JSON.stringify(" + jolie.replace(/\n/g, '\n  ') + "),\n" : '') + "});\nconst reponse = await r.json();";
                    }
                    if (lang === 'python') {
                        return "import os, requests\n\nr = requests." + a.methode.toLowerCase() + "('" + url + "', timeout=30, headers={\n    'TCHIN-PUBLIC-KEY': os.environ['TCHIN_PUBLIC_KEY'],\n    'TCHIN-PRIVATE-KEY': os.environ['TCHIN_PRIVATE_KEY'],\n    'Accept': 'application/json',\n}"
                            + (post ? ", json=" + this.versPython(o) : '') + ")\nreponse = r.json()";
                    }
                    return 'curl' + (post ? ' -X POST' : '') + ' ' + url + ' \\\n  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" \\\n  -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \\\n  -H "Accept: application/json"'
                        + (post ? ' \\\n  -H "Content-Type: application/json" \\\n  -d \'' + json.replace(/'/g, "'\\''") + '\'' : '');
                },
                versPhp(o) {
                    if (!o) { return '[]' }
                    var v = function (x) { return typeof x === 'string' ? "'" + x.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'" : (x === null ? 'null' : (typeof x === 'object' ? JSON.stringify(x) : String(x))) };
                    var k = Object.keys(o);
                    return k.length ? "[\n        " + k.map(function (c) { return "'" + c + "' => " + v(o[c]) }).join(",\n        ") + ",\n    ]" : '[]';
                },
                versPython(o) {
                    if (!o) { return '{}' }
                    var v = function (x) { return x === true ? 'True' : (x === false ? 'False' : (x === null ? 'None' : JSON.stringify(x))) };
                    var k = Object.keys(o);
                    return k.length ? "{\n    " + k.map(function (c) { return JSON.stringify(c) + ': ' + v(o[c]) }).join(",\n    ") + ",\n}" : '{}';
                },

                // ---------------------------------------------------------- la boîte à webhooks
                async ecouter() {
                    var r = await appel(this.cfg.routes.boite + '?depuis=' + this.dernierId, null, 'GET');
                    if (!r.ok || !r.webhooks || !r.webhooks.length) { return }
                    var neufs = r.webhooks.filter((w) => !this.webhooks.some((x) => x.id === w.id));
                    if (!neufs.length) { return }
                    this.webhooks = neufs.concat(this.webhooks).slice(0, 200);
                    this.dernierId = Math.max.apply(null, this.webhooks.map(function (w) { return w.id }));
                    if (this.cle !== 'boite' && this.dernierId && neufs.length && this.webhooksVus) { this.nouveaux += neufs.length; this.toast('Un webhook vient d’arriver dans votre boîte.') }
                    this.webhooksVus = true;
                },
                async vider() { await appel(this.cfg.routes.vider, {}); this.webhooks = []; this.ouvert = {} },
                heure(iso) { try { return new Date(iso).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) } catch (_) { return '' } },
                resumeWebhook(w) {
                    var d = w.data || {};
                    var quoi = d.event || (d.kind === 'payout_link' ? 'Recevoir' : (d.kind === 'payout' ? 'Versement' : (d.kind === 'kyc' ? 'Identité' : (d.kind === 'terminal' ? 'Caisse' : 'Paiement'))));
                    return quoi + ' · ' + (d.status || '?') + (d.amount ? ' · ' + d.amount + ' ' + (d.currency || '') : '') + (d.mode ? ' · ' + d.mode : '');
                },
                classeSignature(s) { return s === true ? 'bon' : (s === false ? 'faux' : 'gris') },
                texteSignature(s) { return s === true ? 'Signature bonne' : (s === false ? 'Signature fausse' : 'Non vérifiable') },
                versSignature(w) { this.sig.data = JSON.stringify(w.data, null, 2); this.sig.resultat = null; this.choisir('signature') },

                // ---------------------------------------------------------- vérifier une signature
                async exempleSigne() {
                    var d = { response_code: '00', response_text: 'Transaction completed', reference: 'jtkkbphr7azsn3', token: 'tch_exemple', status: 'completed',
                        amount: '26042', fee: '1042', net: '25000', currency: 'XOF', country: 'TG', method: 't-money-togo', mode: 'test', timestamp: String(Math.floor(Date.now() / 1000)) };
                    d.signature = await hmac(this.cfg.secretDemo, chaineSignee(d));
                    this.sig.data = JSON.stringify(d, null, 2);
                    this.sig.cle = this.cfg.secretDemo;
                    this.sig.resultat = null;
                },
                async verifierSignature() {
                    var d;
                    try { d = JSON.parse(this.sig.data) } catch (_) { this.sig.resultat = { ok: false, chaine: 'Le champ data n’est pas un JSON valide.', attendue: '', recue: '', age: '' }; return }
                    if (!window.crypto || !crypto.subtle) { this.toast('Ce navigateur ne sait pas calculer un HMAC.'); return }
                    var chaine = chaineSignee(d), attendue = await hmac(this.sig.cle || '', chaine), recue = String(d.signature || '');
                    var age = Math.round(Date.now() / 1000 - Number(d.timestamp || 0));
                    this.sig.resultat = { ok: !!recue && attendue === recue, chaine: chaine, attendue: attendue, recue: recue,
                        age: d.timestamp ? (age <= 600 ? 'Envoyé il y a ' + Math.max(0, age) + ' s : récent, il passe.' : 'Envoyé il y a plus de 10 minutes : un vrai serveur le refuserait (rejeu).') : 'Pas de timestamp.' };
                },

                // ---------------------------------------------------------- tester son serveur
                async testerServeur() {
                    if (this.serveur.envoi) { return }
                    this.serveur.envoi = true; this.serveur.erreur = ''; this.serveur.resultat = null;
                    garder('pg_serveur', this.serveur.url.trim());
                    var r = await appel(this.cfg.routes.serveur, { url: this.serveur.url.trim(), sorte: this.serveur.sorte });
                    this.serveur.envoi = false;
                    if (!r.ok) { this.serveur.erreur = r.message; return }
                    this.serveur.resultat = r;
                },

                // ---------------------------------------------------------- l'application et le compte
                basculerApps() {
                    this.choixApp = !this.choixApp;
                    if (this.choixApp) { this.$nextTick(() => { var b = document.querySelector('.pg-menu__item[aria-selected="true"]') || document.querySelector('.pg-menu__item'); if (b) { b.focus() } }) }
                },
                deplacer(d) {
                    if (!this.choixApp) { if (d > 0) { this.basculerApps() } return }
                    var l = Array.from(document.querySelectorAll('.pg-menu__item')), i = l.indexOf(document.activeElement);
                    if (l.length) { l[(i + d + l.length) % l.length].focus() }
                },
                async choisirApp(id) {
                    this.choixApp = false;
                    if ((id === 'demo' && this.cfg.demo) || (!this.cfg.demo && this.cfg.app && this.cfg.app.id === id)) { return }
                    var r = await appel(this.cfg.routes.application, { app: String(id) });
                    if (r.ok) { location.reload() } else { this.toast(r.message) }
                },
                /* La connexion, au dessin de tchin.tech et de l'Académie : la bulle (ordinateur) ou la feuille (téléphone).
                   « Connecter mon compte » : l'animation Tchin, puis tchin.tech dit si la personne y est déjà connectée.
                   Aucun message : une erreur fait trembler le champ, bordé de rouge un instant. */
                petit() { return window.innerWidth < 768 },
                connecter() {
                    this.choixApp = false;
                    Object.assign(this.connexion, { ouvert: true, etape: 'chargement', code: '', envoi: false, depuisTchin: false });
                    document.documentElement.classList.toggle('pg-feuille-ouverte', this.petit());
                    this.$nextTick(() => {
                        try {
                            if (window.lottie && !this._anims) {
                                this._anims = Array.from(document.querySelectorAll('.pg-anim')).map(function (el) {
                                    return window.lottie.loadAnimation({ container: el, renderer: 'svg', loop: true, autoplay: true, path: '/assets/tchin_chargement.json' });
                                });
                            }
                        } catch (_) {}
                    });
                    setTimeout(() => { if (this.connexion.ouvert && this.connexion.etape === 'chargement') { location.href = this.cfg.routes.versTchin } }, 1400);
                },
                ouvrirConnexion(depuisTchin) {
                    Object.assign(this.connexion, { ouvert: true, etape: 'email', code: '', envoi: false, depuisTchin: !!depuisTchin });
                    document.documentElement.classList.toggle('pg-feuille-ouverte', this.petit());
                    this.focusChamp('email');
                },
                fermerConnexion() { this.connexion.ouvert = false; document.documentElement.classList.remove('pg-feuille-ouverte') },
                focusChamp(n) {
                    this.$nextTick(() => setTimeout(() => {
                        var zone = document.querySelector(this.petit() ? '.cx-feuille__corps' : '.bulle-connexion');
                        var c = zone && zone.querySelector('[data-cx-' + n + ']');
                        if (c) { c.focus() }
                    }, 80));
                },
                secouer() { this.connexion.secoue = false; this.$nextTick(() => { this.connexion.secoue = true; setTimeout(() => { this.connexion.secoue = false }, 1400) }) },
                masque(e) { var p = String(e || '').split('@'); return p.length === 2 ? p[0].slice(0, 3) + '****@' + p[1] : e },
                decompte() {
                    clearInterval(this._tic); this.connexion.attente = 30;
                    this._tic = setInterval(() => { if (--this.connexion.attente <= 0) { this.connexion.attente = 0; clearInterval(this._tic) } }, 1000);
                },
                async demanderCode() {
                    var e = this.connexion.email.trim();
                    if (!/^\S+@\S+\.\S+$/.test(e) || this.connexion.envoi) { this.secouer(); return }
                    this.connexion.envoi = true;
                    var r = await appel(this.cfg.routes.otp, { email: e });
                    this.connexion.envoi = false;
                    if (!r.ok) { this.secouer(); return }
                    this.connexion.email = e; this.connexion.code = ''; this.connexion.etape = 'code';
                    this.decompte(); this.focusChamp('code');
                },
                async renvoyer() {
                    if (this.connexion.attente > 0 || this.connexion.envoi) { return }
                    this.connexion.envoi = true;
                    var r = await appel(this.cfg.routes.otp, { email: this.connexion.email.trim() });
                    this.connexion.envoi = false;
                    if (r.ok) { this.decompte() } else { this.secouer() }
                },
                async verifierCode() {
                    if (this.connexion.envoi) { return }
                    if (!/^\d{6}$/.test(this.connexion.code)) { this.secouer(); return }
                    this.connexion.envoi = true;
                    var r = await appel(this.cfg.routes.otpVerifier, { email: this.connexion.email.trim(), code: this.connexion.code });
                    if (!r.ok) { this.connexion.envoi = false; this.connexion.code = ''; this.secouer(); return }
                    // Connecté ici : on pose aussi la session sur tchin.tech (passage éclair), puis retour au playground.
                    var p = await appel(this.cfg.routes.poser, {});
                    if (p.ok && p.redirect) { location.href = p.redirect } else { location.reload() }
                },

                // ---------------------------------------------------------- petits outils
                copier(t) {
                    var fini = () => this.toast('Copié.');
                    if (navigator.clipboard) { navigator.clipboard.writeText(String(t || '')).then(fini).catch(function () {}) }
                },
                toast(t) { this.toastTexte = t; clearTimeout(this._toast); this._toast = setTimeout(() => { this.toastTexte = '' }, 2600) },
                fermerTout() { this.menuTel = false; this.choixApp = false; this.fermerConnexion() },
            };
        });
    });
})();
