/*
 * Letou, la page de discussion (21 oct. 2026) — resources/views/pages/letou.blade.php.
 * Les discussions (barre latérale), les messages, les pièces jointes (10 photos, 10 PDF, 10 documents par
 * message, sans vidéo), la dictée, les actions à confirmer (bouton ou Tchin PIN / biométrie), les questions
 * à choix, et le mode live (WebRTC, la voix de Letou). Les états de Letou : salut, repos, réflexion, attente, sourire.
 */
(function () {
    'use strict';

    var jeton = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : '' };

    async function appel(url, options) {
        options = options || {};
        var entetes = { 'Accept': 'application/json', 'X-CSRF-TOKEN': jeton(), 'X-Requested-With': 'XMLHttpRequest' };
        var corps = options.corps;
        if (corps && !(corps instanceof FormData)) { entetes['Content-Type'] = 'application/json'; corps = JSON.stringify(corps) }
        var r = await fetch(url, { method: options.methode || (corps ? 'POST' : 'GET'), headers: entetes, body: corps, credentials: 'same-origin' });
        var j = {};
        try { j = await r.json() } catch (_) {}
        j._statut = r.status;
        if (!r.ok && j.ok === undefined) { j.ok = false }
        if (!r.ok && !j.message) { j.message = r.status === 419 ? 'La page a expiré : rechargez-la.' : (r.status === 429 ? 'Trop de demandes : patientez un instant.' : 'Une erreur est survenue. Réessayez.') }
        return j;
    }

    function versOctets(s) { s = String(s).replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) { s += '=' } var b = atob(s); var a = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) { a[i] = b.charCodeAt(i) } return a.buffer }
    function versB64u(buf) { var a = new Uint8Array(buf); var s = ''; for (var i = 0; i < a.length; i++) { s += String.fromCharCode(a[i]) } return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '') }

    /* La biométrie de l'appareil sur le défi donné par le serveur ; null si l'appareil ne l'a pas. */
    async function biometrie(url) {
        var r = await appel(url, { corps: {} });
        if (!r.ok || !r.options) { return null }
        var o = r.options;
        var c = await navigator.credentials.get({ publicKey: {
            challenge: versOctets(o.challenge), rpId: o.rpId, userVerification: o.userVerification || 'required', timeout: o.timeout || 60000,
            allowCredentials: (o.allowCredentials || []).map(function (x) { return { type: 'public-key', id: versOctets(x.id) } }),
        } });
        return { id: c.id, clientDataJSON: versB64u(c.response.clientDataJSON), authenticatorData: versB64u(c.response.authenticatorData), signature: versB64u(c.response.signature) };
    }

    var echapper = function (t) { return String(t || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') };

    /* Un Markdown simple et sûr : le texte est échappé AVANT la mise en forme. */
    function markdown(t) {
        var blocs = [];
        t = echapper(t).replace(/```([\s\S]*?)```/g, function (_, c) { blocs.push('<pre class="lt-code">' + c.replace(/^\w*\n/, '') + '</pre>'); return '\u0000' + (blocs.length - 1) + '\u0000' });
        var lignes = t.split('\n'), html = '', liste = null;
        var fermer = function () { if (liste) { html += '</' + liste + '>'; liste = null } };
        lignes.forEach(function (l) {
            var m;
            if ((m = l.match(/^\s*[-*•]\s+(.*)$/))) { if (liste !== 'ul') { fermer(); html += '<ul>'; liste = 'ul' } html += '<li>' + m[1] + '</li>'; return }
            if ((m = l.match(/^\s*(\d+)[.)]\s+(.*)$/))) { if (liste !== 'ol') { fermer(); html += '<ol>'; liste = 'ol' } html += '<li>' + m[2] + '</li>'; return }
            fermer();
            if ((m = l.match(/^#{1,4}\s+(.*)$/))) { html += '<p class="lt-titre">' + m[1] + '</p>'; return }
            html += l.trim() === '' ? '<div class="lt-espace"></div>' : '<p>' + l + '</p>';
        });
        fermer();
        html = html
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>')
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>')
            .replace(/(^|[\s(>])(https?:\/\/[^\s<)]+)/g, '$1<a href="$2" target="_blank" rel="noopener">$2</a>');
        return html.replace(/\u0000(\d+)\u0000/g, function (_, i) { return blocs[+i] });
    }

    var IMAGES = '/images/letou/';

    window.letouPage = function (cfg) {
        return {
            cfg: cfg,
            discussions: cfg.discussions || [],
            d: null, messages: [], charge: false,
            texte: '', pieces: [], envoi: false, pensee: false, erreur: '',
            panneau: false, feuille: null, cible: null, nomTemp: '',
            pin: '', pinMsg: '', pinPour: null, pinEnvoi: false,
            choix: [], autreTexte: '', code: '', actionEnvoi: false,
            dictee: { actif: false, envoi: false, debut: 0, duree: 0, barres: [], rec: null, flux: null, morceaux: [], annule: false },
            live: { actif: false, etat: 'connexion', micro: true, niveau: 0, sousTitre: '', carte: null, pin: '', pinMsg: '', envoi: false, pc: null, dc: null, flux: null, audio: null, d: null, routes: null, ferme: false },

            init() {
                if (this.cfg.depart) {
                    var x = this.discussions.find((y) => y.id === this.cfg.depart);
                    if (x) { this.ouvrir(x) }
                }
                window.addEventListener('popstate', () => { this.panneau = false; this.feuille = null });
            },

            // ---------------------------------------------------------- l'état de Letou
            etat() {
                if (this.pensee || this.dictee.envoi) { return 'reflexion' }
                var c = this.enAttente();
                if (c) { return 'attente' }
                if (!this.messages.length) { return 'salut' }
                var der = this.messages[this.messages.length - 1];
                if (der && der.role === 'letou' && der.carte && der.carte.statut === 'fait') { return 'sourire' }
                return 'repos';
            },
            image(e) { return IMAGES + (e || this.etat()) + '.webp' },
            enAttente() {
                for (var i = this.messages.length - 1; i >= 0; i--) {
                    var m = this.messages[i];
                    if (m.role === 'letou') { return m.carte && m.carte.statut === 'attente' ? m.carte : null }
                }
                return null;
            },
            mode() { var c = this.enAttente(); return c ? c.type : 'texte' },
            titre() { return this.d ? (this.d.titre || 'Nouvelle discussion') : 'Nouvelle discussion' },
            bonjour() { var h = new Date().getHours(); return (h < 18 ? 'Bonjour' : 'Bonsoir') + (this.cfg.prenom ? ' ' + this.cfg.prenom : '') },
            md(t) { return markdown(t) },
            affiche(m) { return m.role === 'letou' && m.tape !== undefined ? m.texte.slice(0, m.tape) : m.texte },

            // ---------------------------------------------------------- les discussions
            nouvelle() {
                this.couperLive();
                this.d = null; this.messages = []; this.texte = ''; this.erreur = ''; this.panneau = false;
                try { history.replaceState(null, '', location.pathname) } catch (_) {}
                this.$nextTick(() => this.$refs.saisie && this.$refs.saisie.focus());
            },
            async ouvrir(x) {
                this.panneau = false;
                if (this.d && this.d.id === x.id) { return }
                this.charge = true;
                var r = await appel(this.cfg.routes.discussions + '/' + x.id);
                this.charge = false;
                if (r._statut === 423) { this.demanderPin({ genre: 'ouvrir', d: x }); return }
                if (!r.ok) { this.toast(r.message, 'erreur'); return }
                this.d = r.discussion; this.messages = r.messages;
                this.majListe(r.discussion);
                try { history.replaceState(null, '', location.pathname + '?d=' + x.id) } catch (_) {}
                this.bas(false);
            },
            majListe(x) {
                if (!x) { return }
                var i = this.discussions.findIndex((y) => y.id === x.id);
                if (i >= 0) { this.discussions.splice(i, 1, x) } else { this.discussions.unshift(x) }
                if (this.d && this.d.id === x.id) { this.d = x }
            },
            remonter(x) {
                if (!x) { return }
                this.discussions = [x].concat(this.discussions.filter((y) => y.id !== x.id));
                this.d = x;
            },
            groupes() {
                var auj = new Date(); auj.setHours(0, 0, 0, 0);
                var hier = new Date(auj.getTime() - 86400000), sem = new Date(auj.getTime() - 6 * 86400000);
                var g = [['Aujourd’hui', []], ['Hier', []], ['Cette semaine', []], ['Plus ancien', []]];
                this.discussions.forEach(function (x) {
                    var t = new Date(x.date || 0);
                    (t >= auj ? g[0] : t >= hier ? g[1] : t >= sem ? g[2] : g[3])[1].push(x);
                });
                return g.filter((y) => y[1].length);
            },
            menu(x) { this.cible = x; this.nomTemp = x.titre === 'Nouvelle discussion' ? '' : x.titre; this.feuille = 'menu' },
            async renommer() {
                var t = this.nomTemp.trim();
                if (!t) { return }
                var r = await appel(this.cfg.routes.discussions + '/' + this.cible.id + '/renommer', { corps: { titre: t } });
                if (!r.ok) { this.toast(r.message, 'erreur'); return }
                this.majListe(r.discussion); this.feuille = null; this.toast('Discussion renommée.', 'ok');
            },
            async supprimer() {
                var x = this.cible;
                var r = await appel(this.cfg.routes.discussions + '/' + x.id, { methode: 'DELETE' });
                if (r._statut === 423) { this.demanderPin({ genre: 'ouvrir', d: x, puis: 'supprimer' }); return }
                if (!r.ok) { this.toast(r.message, 'erreur'); return }
                this.discussions = this.discussions.filter((y) => y.id !== x.id);
                if (this.d && this.d.id === x.id) { this.nouvelle() }
                this.feuille = null; this.toast('Discussion supprimée.', 'ok');
            },
            verrouiller() { this.demanderPin({ genre: 'verrou', d: this.cible }) },

            // ---------------------------------------------------------- le Tchin PIN (feuille)
            demanderPin(pour) {
                this.pinPour = pour; this.pin = ''; this.pinMsg = ''; this.feuille = 'pin';
                this.$nextTick(() => this.$refs.pinFeuille && this.$refs.pinFeuille.focus());
            },
            async pinSaisi() {
                this.pin = this.pin.replace(/\D/g, '').slice(0, 6);
                if (this.pin.length === 6 && !this.pinEnvoi) { await this.pinValider(this.pin, null) }
            },
            async pinBio() {
                var p = this.pinPour;
                try {
                    var b = await biometrie(this.cfg.routes.discussions + '/' + p.d.id + '/defi');
                    if (!b) { this.pinMsg = 'La biométrie n’est pas activée sur cet appareil. Tapez votre Tchin PIN.'; return }
                    await this.pinValider('biometrie', b);
                } catch (_) { this.pinMsg = 'Biométrie annulée. Tapez votre Tchin PIN.' }
            },
            async pinValider(pin, bio) {
                var p = this.pinPour;
                this.pinEnvoi = true;
                var r = await appel(this.cfg.routes.discussions + '/' + p.d.id + '/' + (p.genre === 'verrou' ? 'verrou' : 'ouvrir'), { corps: { pin: pin, bio: bio } });
                this.pinEnvoi = false;
                if (!r.ok) { this.pinMsg = r.message; this.pin = ''; return }
                this.feuille = null;
                if (p.genre === 'verrou') {
                    this.majListe(r.discussion);
                    this.toast(r.discussion.verrouillee ? 'Discussion verrouillée.' : 'Discussion déverrouillée.', 'ok');
                    return;
                }
                if (p.puis === 'supprimer') { this.cible = p.d; await this.supprimer(); return }
                this.d = null; await this.ouvrir(p.d);
            },

            // ---------------------------------------------------------- les pièces jointes
            choisir() { this.$refs.fichiers.click() },
            genre(nom) {
                var e = (nom.split('.').pop() || '').toLowerCase();
                return this.cfg.images.indexOf(e) >= 0 ? 'image' : (e === 'pdf' ? 'pdf' : (this.cfg.documents.indexOf(e) >= 0 ? 'document' : null));
            },
            ajouter(liste) {
                Array.from(liste || []).forEach((f) => {
                    var g = this.genre(f.name);
                    if (!g || /^video\//.test(f.type)) { this.toast('« ' + f.name + ' » : photos, PDF et documents seulement, sans vidéo.', 'erreur'); return }
                    if (this.pieces.filter((p) => p.genre === g).length >= this.cfg.max) { this.toast(this.cfg.max + ' ' + ({ image: 'photos', pdf: 'PDF', document: 'documents' })[g] + ' au plus par message.', 'erreur'); return }
                    if (f.size > 20 * 1024 * 1024) { this.toast('« ' + f.name + ' » : 20 Mo au plus.', 'erreur'); return }
                    var p = { cle: Math.random().toString(36).slice(2), id: null, nom: f.name, genre: g, apercu: g === 'image' ? URL.createObjectURL(f) : '', progres: 0, erreur: false };
                    this.pieces.push(p);
                    this.deposer(p, f);
                });
                if (this.$refs.fichiers) { this.$refs.fichiers.value = '' }
            },
            deposer(p, f) {
                var fd = new FormData(); fd.append('fichier', f);
                var x = new XMLHttpRequest();
                x.open('POST', this.cfg.routes.pieces);
                x.setRequestHeader('X-CSRF-TOKEN', jeton()); x.setRequestHeader('Accept', 'application/json');
                x.upload.onprogress = (e) => { var q = this.pieces.find((y) => y.cle === p.cle); if (q && e.lengthComputable) { q.progres = Math.round(e.loaded / e.total * 100) } };
                x.onload = () => {
                    var q = this.pieces.find((y) => y.cle === p.cle); var j = {};
                    try { j = JSON.parse(x.responseText) } catch (_) {}
                    if (!q) { return }
                    if (x.status === 200 && j.ok) { q.id = j.piece.id; q.progres = 100 } else { this.toast(j.message || 'Envoi du fichier impossible.', 'erreur'); this.pieces = this.pieces.filter((y) => y.cle !== p.cle) }
                };
                x.onerror = () => { this.toast('Envoi du fichier impossible.', 'erreur'); this.pieces = this.pieces.filter((y) => y.cle !== p.cle) };
                x.send(fd);
            },
            retirer(p) {
                this.pieces = this.pieces.filter((y) => y.cle !== p.cle);
                if (p.id) { appel(this.cfg.routes.pieces + '/' + p.id, { methode: 'DELETE' }) }
            },
            enCours() { return this.pieces.some((p) => !p.id) },
            peutEnvoyer() { return !this.envoi && !this.enCours() && (this.texte.trim() !== '' || this.pieces.length > 0) },
            taille(o) { return o > 1048576 ? (o / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(o / 1024)) + ' Ko' },

            // ---------------------------------------------------------- écrire à Letou
            touche(e) { if (e.key === 'Enter' && !e.shiftKey && window.matchMedia('(min-width: 768px)').matches) { e.preventDefault(); this.envoyer() } },
            grandir() { var t = this.$refs.saisie; if (!t) { return } t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight, window.innerHeight * 0.3) + 'px' },
            suggestion(t) { this.texte = t; this.envoyer() },
            async envoyer() {
                if (!this.peutEnvoyer()) { return }
                var texte = this.texte.trim(), pieces = this.pieces.slice();
                this.texte = ''; this.pieces = []; this.erreur = '';
                this.$nextTick(() => this.grandir());
                var tmp = { id: 'tmp' + Date.now(), role: 'moi', texte: texte, pieces: pieces.map((p) => ({ id: p.id, nom: p.nom, genre: p.genre, url: p.apercu })), carte: null };
                this.messages.push(tmp);
                this.envoi = true; this.pensee = true; this.bas(true);
                var r = await appel(this.cfg.routes.envoyer, { corps: { discussion: this.d ? this.d.id : null, texte: texte, pieces: pieces.map((p) => p.id) } });
                this.envoi = false; this.pensee = false;
                if (r.discussion) { this.remonter(r.discussion); try { history.replaceState(null, '', location.pathname + '?d=' + r.discussion.id) } catch (_) {} }
                if (r.moi) { var i = this.messages.indexOf(tmp); if (i >= 0) { this.messages.splice(i, 1, r.moi) } }
                if (!r.ok) {
                    if (!r.moi) { this.messages = this.messages.filter((m) => m !== tmp); this.texte = texte }
                    this.erreur = r.message; return;
                }
                this.arrivee(r.letou);
            },
            /* La réponse de Letou s'écrit sous les yeux (vite : 1,6 s au plus). */
            arrivee(m) {
                if (!m) { return }
                m.tape = 0;
                this.messages.push(m);
                var obj = this.messages[this.messages.length - 1];
                var total = (m.texte || '').length, pas = Math.max(2, Math.ceil(total / 90));
                var tick = () => {
                    obj.tape = Math.min(total, obj.tape + pas);
                    this.bas(true);
                    if (obj.tape < total) { requestAnimationFrame(tick) } else { delete obj.tape; this.bas(true); this.focusAction() }
                };
                requestAnimationFrame(tick);
            },
            focusAction() {
                this.$nextTick(() => {
                    var c = this.enAttente();
                    if (!c) { return }
                    if (c.type === 'action' && c.pin && this.$refs.pinAction) { this.$refs.pinAction.focus() }
                    if (c.type === 'code' && this.$refs.code) { this.$refs.code.focus() }
                });
            },
            bas(doux) { this.$nextTick(() => { var z = this.$refs.fil; if (z) { z.scrollTo({ top: z.scrollHeight, behavior: doux ? 'smooth' : 'auto' }) } }) },
            copier(t) { try { navigator.clipboard.writeText(t); this.toast('Copié.', 'ok') } catch (_) {} },
            partager(t) { if (navigator.share) { navigator.share({ url: t }).catch(() => {}) } else { this.copier(t) } },

            // ---------------------------------------------------------- les actions et les questions
            routeAction(c, quoi) { return this.cfg.routes.envoyer.replace(/\/envoyer$/, '') + '/actions/' + c.action + '/' + quoi },
            async suite(r) {
                this.actionEnvoi = false; this.pensee = false;
                if (r.carte) { var i = this.messages.findIndex((m) => m.id === r.carte.id); if (i >= 0) { this.messages.splice(i, 1, r.carte) } }
                if (r.discussion) { this.remonter(r.discussion) }
                if (r.moi) { this.messages.push(r.moi) }
                this.arrivee(r.letou);
            },
            marquer(c, statut) {
                var m = this.messages.find((x) => x.carte && x.carte.action === c.action);
                if (m) { m.carte = Object.assign({}, m.carte, { statut: statut }) }
            },
            async confirmer(c, pin, bio) {
                if (this.actionEnvoi) { return }
                this.actionEnvoi = true; this.pinMsg = '';
                var r = await appel(this.routeAction(c, 'confirmer'), { corps: { pin: pin || '', bio: bio || null } });
                if (!r.ok) {
                    this.actionEnvoi = false; this.pin = '';
                    if (r.pin) { this.pinMsg = r.message; this.focusAction() } else { this.toast(r.message, 'erreur') }
                    return;
                }
                this.pin = ''; this.pensee = true; this.marquer(c, 'fait'); this.bas(true);
                await this.suite(r);
            },
            async pinActionSaisi(c) {
                this.pin = this.pin.replace(/\D/g, '').slice(0, 6);
                if (this.pin.length === 6) { await this.confirmer(c, this.pin, null) }
            },
            async bioAction(c) {
                try {
                    var b = await biometrie(this.routeAction(c, 'defi'));
                    if (!b) { this.pinMsg = 'La biométrie n’est pas activée sur cet appareil. Tapez votre Tchin PIN.'; return }
                    await this.confirmer(c, 'biometrie', b);
                } catch (_) { this.pinMsg = 'Biométrie annulée. Tapez votre Tchin PIN.' }
            },
            async annuler(c) {
                if (this.actionEnvoi) { return }
                this.actionEnvoi = true; this.pensee = true; this.marquer(c, 'annule');
                var r = await appel(this.routeAction(c, 'annuler'), { corps: {} });
                if (!r.ok) { this.actionEnvoi = false; this.pensee = false; this.toast(r.message, 'erreur'); return }
                await this.suite(r);
            },
            basculer(o) { var i = this.choix.indexOf(o); if (i >= 0) { this.choix.splice(i, 1) } else { this.choix.push(o) } },
            async repondre(c, valeur) {
                valeur = String(valeur || '').trim();
                if (!valeur || this.actionEnvoi) { return }
                this.actionEnvoi = true; this.pensee = true; this.marquer(c, 'fait');
                this.choix = []; this.autreTexte = ''; this.code = '';
                var r = await appel(this.routeAction(c, 'repondre'), { corps: { reponse: valeur } });
                if (!r.ok) { this.actionEnvoi = false; this.pensee = false; this.marquer(c, 'attente'); this.toast(r.message, 'erreur'); return }
                await this.suite(r);
            },

            // ---------------------------------------------------------- la dictée
            async dicter() {
                if (this.dictee.actif) { return }
                if (!navigator.mediaDevices || !window.MediaRecorder) { this.toast('La dictée n’est pas possible sur ce navigateur.', 'erreur'); return }
                try {
                    var flux = await navigator.mediaDevices.getUserMedia({ audio: true });
                    var type = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'].find((t) => MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(t)) || '';
                    var rec = new MediaRecorder(flux, type ? { mimeType: type } : undefined);
                    var dic = this.dictee;
                    dic.morceaux = []; dic.annule = false; dic.flux = flux; dic.rec = rec; dic.actif = true; dic.debut = Date.now(); dic.barres = new Array(28).fill(0.08);
                    rec.ondataavailable = (e) => { if (e.data && e.data.size) { dic.morceaux.push(e.data) } };
                    rec.onstop = () => this.dicteeFinie(rec.mimeType || type || 'audio/webm');
                    rec.start(250);
                    var ctx = new (window.AudioContext || window.webkitAudioContext)();
                    var an = ctx.createAnalyser(); an.fftSize = 256;
                    ctx.createMediaStreamSource(flux).connect(an);
                    var tab = new Uint8Array(an.frequencyBinCount);
                    var boucle = () => {
                        if (!dic.actif) { ctx.close(); return }
                        an.getByteTimeDomainData(tab);
                        var m = 0; for (var i = 0; i < tab.length; i++) { m = Math.max(m, Math.abs(tab[i] - 128)) }
                        dic.barres.push(Math.max(0.08, Math.min(1, m / 60))); dic.barres.shift();
                        dic.duree = Math.floor((Date.now() - dic.debut) / 1000);
                        if (dic.duree >= 180) { this.finirDictee(true) }
                        requestAnimationFrame(boucle);
                    };
                    requestAnimationFrame(boucle);
                } catch (_) { this.toast('Autorisez le micro pour dicter.', 'erreur') }
            },
            finirDictee(garder) {
                var dic = this.dictee;
                if (!dic.actif) { return }
                dic.annule = !garder; dic.actif = false;
                try { dic.rec.stop() } catch (_) {}
                try { dic.flux.getTracks().forEach((t) => t.stop()) } catch (_) {}
            },
            async dicteeFinie(type) {
                var dic = this.dictee;
                if (dic.annule || !dic.morceaux.length) { return }
                dic.envoi = true;
                var fd = new FormData();
                fd.append('audio', new Blob(dic.morceaux, { type: type }), 'note.' + (/mp4/.test(type) ? 'mp4' : (/ogg/.test(type) ? 'ogg' : 'webm')));
                var r = await appel(this.cfg.routes.transcrire, { corps: fd });
                dic.envoi = false;
                if (!r.ok) { this.toast(r.message, 'erreur'); return }
                this.texte = (this.texte.trim() ? this.texte.trim() + ' ' : '') + r.texte;
                this.$nextTick(() => { this.grandir(); this.$refs.saisie && this.$refs.saisie.focus() });
            },
            chrono(s) { return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0') },

            // ---------------------------------------------------------- le mode live
            async demarrerLive() {
                if (this.live.actif) { return }
                if (!window.RTCPeerConnection || !navigator.mediaDevices) { this.toast('Le mode live n’est pas possible sur ce navigateur.', 'erreur'); return }
                var L = this.live;
                Object.assign(L, { actif: true, etat: 'connexion', micro: true, niveau: 0, sousTitre: '', carte: null, pin: '', pinMsg: '', ferme: false });
                try {
                    var flux = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
                    L.flux = flux;
                    var s = await appel(this.cfg.routes.live, { corps: { discussion: this.d ? this.d.id : null } });
                    if (!s.ok) { throw new Error(s.message) }
                    L.d = s.discussion; L.routes = s.routes;
                    if (!this.d) { this.d = s.discussion; this.remonter(s.discussion); this.messages = [] }
                    var pc = new RTCPeerConnection(); L.pc = pc;
                    var audio = document.createElement('audio'); audio.autoplay = true; L.audio = audio;
                    pc.ontrack = (e) => { audio.srcObject = e.streams[0]; this.ecouterNiveau(e.streams[0]) };
                    pc.addTrack(flux.getTracks()[0], flux);
                    var dc = pc.createDataChannel('oai-events'); L.dc = dc;
                    dc.onopen = () => { L.etat = 'ecoute'; this.envoyerLive({ type: 'response.create' }) };
                    dc.onmessage = (e) => { try { this.evenementLive(JSON.parse(e.data)) } catch (_) {} };
                    pc.onconnectionstatechange = () => { if (['failed', 'disconnected'].indexOf(pc.connectionState) >= 0 && !L.ferme) { this.toast('Le live s’est coupé.', 'erreur'); this.couperLive() } };
                    var offre = await pc.createOffer(); await pc.setLocalDescription(offre);
                    var rep = await fetch('https://api.openai.com/v1/realtime/calls', { method: 'POST', body: offre.sdp, headers: { 'Authorization': 'Bearer ' + s.cle, 'Content-Type': 'application/sdp' } });
                    if (!rep.ok) { throw new Error('Le mode live n’est pas disponible pour le moment.') }
                    await pc.setRemoteDescription({ type: 'answer', sdp: await rep.text() });
                } catch (e) {
                    this.toast(e && e.message && !/getUserMedia|Permission|NotAllowed/i.test(e.name + e.message) ? e.message : 'Autorisez le micro pour parler à Letou.', 'erreur');
                    this.couperLive();
                }
            },
            envoyerLive(o) { try { if (this.live.dc && this.live.dc.readyState === 'open') { this.live.dc.send(JSON.stringify(o)) } } catch (_) {} },
            ecouterNiveau(flux) {
                try {
                    var ctx = new (window.AudioContext || window.webkitAudioContext)();
                    var an = ctx.createAnalyser(); an.fftSize = 512;
                    ctx.createMediaStreamSource(flux).connect(an);
                    var tab = new Uint8Array(an.frequencyBinCount), L = this.live;
                    var boucle = () => {
                        if (!L.actif) { ctx.close(); return }
                        an.getByteTimeDomainData(tab);
                        var m = 0; for (var i = 0; i < tab.length; i++) { m = Math.max(m, Math.abs(tab[i] - 128)) }
                        L.niveau = L.niveau * 0.7 + Math.min(1, m / 50) * 0.3;
                        requestAnimationFrame(boucle);
                    };
                    requestAnimationFrame(boucle);
                } catch (_) {}
            },
            async evenementLive(e) {
                var L = this.live;
                switch (e.type) {
                    case 'input_audio_buffer.speech_started': L.etat = 'ecoute'; L.sousTitre = ''; break;
                    case 'input_audio_buffer.speech_stopped': L.etat = 'reflexion'; break;
                    case 'output_audio_buffer.started': L.etat = 'parle'; break;
                    case 'output_audio_buffer.stopped': if (!L.carte) { L.etat = 'ecoute' } break;
                    case 'response.output_audio_transcript.delta': L.sousTitre += e.delta || ''; break;
                    case 'conversation.item.input_audio_transcription.completed':
                        if ((e.transcript || '').trim()) { this.dire('moi', e.transcript.trim()) }
                        break;
                    case 'response.output_audio_transcript.done':
                        if ((e.transcript || '').trim()) { this.dire('letou', e.transcript.trim()) }
                        break;
                    case 'response.done':
                        var sorties = ((e.response || {}).output || []).filter((o) => o.type === 'function_call');
                        for (var i = 0; i < sorties.length; i++) { await this.outilLive(sorties[i]) }
                        break;
                    case 'error': if (e.error && e.error.message) { console.warn('letou live', e.error.message) } break;
                }
            },
            dire(role, texte) {
                var L = this.live;
                this.messages.push({ id: 'l' + Date.now() + Math.random(), role: role, texte: texte, live: true, pieces: [], carte: null });
                appel(L.routes.dit, { corps: { role: role, texte: texte } }).then((r) => { if (r.discussion) { this.remonter(r.discussion) } });
            },
            async outilLive(o) {
                var L = this.live;
                L.etat = 'reflexion';
                var r = await appel(L.routes.outil, { corps: { nom: o.name, arguments: o.arguments || '{}', call_id: o.call_id } });
                if (r.ok && r.attente) { L.carte = r.carte; L.etat = 'attente'; L.pin = ''; L.pinMsg = ''; return }
                this.renvoyerLive(o.call_id, r.ok ? r.sortie : JSON.stringify({ erreur: r.message }));
            },
            renvoyerLive(callId, sortie) {
                this.envoyerLive({ type: 'conversation.item.create', item: { type: 'function_call_output', call_id: callId, output: String(sortie) } });
                this.envoyerLive({ type: 'response.create' });
            },
            async confirmerLive(pin, bio) {
                var L = this.live, c = L.carte;
                if (!c || L.envoi) { return }
                L.envoi = true; L.pinMsg = '';
                var r = await appel(this.routeAction(c, 'confirmer'), { corps: { pin: pin || '', bio: bio || null } });
                L.envoi = false;
                if (!r.ok) { L.pin = ''; if (r.pin) { L.pinMsg = r.message } else { this.toast(r.message, 'erreur') } return }
                L.carte = null; L.etat = 'reflexion';
                this.renvoyerLive(c.call_id, r.sortie);
            },
            async pinLiveSaisi() { var L = this.live; L.pin = L.pin.replace(/\D/g, '').slice(0, 6); if (L.pin.length === 6) { await this.confirmerLive(L.pin, null) } },
            async bioLive() {
                var c = this.live.carte;
                try { var b = await biometrie(this.routeAction(c, 'defi')); if (!b) { this.live.pinMsg = 'Tapez votre Tchin PIN.'; return } await this.confirmerLive('biometrie', b) } catch (_) { this.live.pinMsg = 'Biométrie annulée. Tapez votre Tchin PIN.' }
            },
            async annulerLive() {
                var L = this.live, c = L.carte;
                if (!c) { return }
                L.carte = null; L.etat = 'reflexion';
                var r = await appel(this.routeAction(c, 'annuler'), { corps: {} });
                this.renvoyerLive(c.call_id, r.sortie || 'Annulé par le marchand.');
            },
            micro() { var L = this.live; L.micro = !L.micro; try { L.flux.getAudioTracks().forEach((t) => { t.enabled = L.micro }) } catch (_) {} },
            couperLive() {
                var L = this.live;
                if (!L.actif) { return }
                L.ferme = true; L.actif = false; L.carte = null;
                try { L.dc && L.dc.close() } catch (_) {}
                try { L.pc && L.pc.close() } catch (_) {}
                try { L.flux && L.flux.getTracks().forEach((t) => t.stop()) } catch (_) {}
                try { if (L.audio) { L.audio.srcObject = null } } catch (_) {}
                L.pc = null; L.dc = null; L.flux = null;
                this.bas(false);
            },
            etatLive() { return { connexion: 'reflexion', ecoute: 'attente', reflexion: 'reflexion', parle: 'sourire', attente: 'attente' }[this.live.etat] || 'repos' },
            libelleLive() { return { connexion: 'Connexion…', ecoute: this.live.micro ? 'Je vous écoute' : 'Micro coupé', reflexion: 'Letou réfléchit…', parle: 'Letou parle', attente: 'À vous de confirmer' }[this.live.etat] || '' },

            toast(t, g) { if (window.toast) { window.toast(t, g) } },
        };
    };
})();
