/* Le TPE des comptes Business (20 oct. 2026) : encaisser par visage.

   Le marchand saisit le montant, lance : la caméra s'ouvre (devant, ou derrière d'un toucher).
   Le client montre son visage, cligne des yeux puis fait un geste tiré au hasard (ouvrir la bouche ou
   sourire, 3 nov. 2026 : une photo ou une vidéo ne passe plus) ; ensuite trois images partent au serveur, qui reconnaît le compte et fait le paiement
   (App\Services\PaiementsVisage). Le détecteur (MediaPipe, le même que l'enregistrement du
   visage) ne sert qu'à choisir le bon moment ; tout est revérifié par le serveur. */
(function () {
    'use strict';

    var MEDIAPIPE = 'https://tchin.tech/vendor/mediapipe/tasks-vision@0.10.14';
    var MODELE = 'https://tchin.tech/vendor/mediapipe/tasks-vision@0.10.14/face_landmarker.task';
    var IMAGES = 3;

    function toast(t, g) { if (window.toast) { window.toast(t, g) } }
    function csrf() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : '' }

    var promesse = null;
    function chargerGuide() {
        if (!promesse) {
            promesse = import(MEDIAPIPE + '/vision_bundle.mjs').then(function (v) {
                return v.FilesetResolver.forVisionTasks(MEDIAPIPE + '/wasm').then(function (fs) {
                    var o = function (d) { return { baseOptions: { modelAssetPath: MODELE, delegate: d }, runningMode: 'VIDEO', numFaces: 2, outputFaceBlendshapes: true } };
                    return v.FaceLandmarker.createFromOptions(fs, o('GPU')).catch(function () { return v.FaceLandmarker.createFromOptions(fs, o('CPU')) });
                });
            });
            promesse.catch(function () { promesse = null });
        }
        return promesse;
    }

    /* La netteté d'une zone de la vidéo (variance du laplacien, ramenée à 160 px). */
    var toileN = null;
    function nettete(src, x, y, w, h) {
        if (w < 4 || h < 4) { return 0 }
        var W = 160, H = Math.max(8, Math.round(160 * h / w));
        toileN = toileN || document.createElement('canvas');
        toileN.width = W; toileN.height = H;
        var c = toileN.getContext('2d', { willReadFrequently: true });
        c.drawImage(src, x, y, w, h, 0, 0, W, H);
        var d = c.getImageData(0, 0, W, H).data, g = new Float32Array(W * H);
        for (var i = 0, p = 0; i < g.length; i++, p += 4) { g[i] = 0.299 * d[p] + 0.587 * d[p + 1] + 0.114 * d[p + 2] }
        var s = 0, s2 = 0, n = 0;
        for (var yy = 1; yy < H - 1; yy++) {
            for (var xx = 1; xx < W - 1; xx++) {
                var k = yy * W + xx, l = 4 * g[k] - g[k - 1] - g[k + 1] - g[k - W] - g[k + W];
                s += l; s2 += l * l; n++;
            }
        }
        return n ? s2 / n - (s / n) * (s / n) : 0;
    }

    /* Le rectangle d'un élément posé sur la vidéo (object-cover), en pixels de la vidéo. */
    function surVideo(video, el) {
        var vb = video.getBoundingClientRect(), eb = el.getBoundingClientRect();
        var s = Math.max(vb.width / video.videoWidth, vb.height / video.videoHeight);
        var ox = (vb.width - video.videoWidth * s) / 2, oy = (vb.height - video.videoHeight * s) / 2;
        return { x: (eb.left - vb.left - ox) / s, y: (eb.top - vb.top - oy) / s, w: eb.width / s, h: eb.height / s };
    }

    /* L'image envoyée : seulement ce que l'écran montre (sur ordinateur, la webcam filme large et
       l'écran de droite n'en montre qu'une bande : le visage y redevient grand). */
    function image(video) {
        var z = surVideo(video, video);   // la partie de la vidéo que l'écran montre
        var x = Math.max(0, z.x), y = Math.max(0, z.y);
        var w = Math.min(video.videoWidth - x, z.w), h = Math.min(video.videoHeight - y, z.h);
        if (!(w > 50 && h > 50)) { x = 0; y = 0; w = video.videoWidth; h = video.videoHeight }
        var s = Math.min(1, 1280 / Math.max(w, h));
        var c = document.createElement('canvas');
        c.width = Math.round(w * s); c.height = Math.round(h * s);
        c.getContext('2d').drawImage(video, x, y, w, h, 0, 0, c.width, c.height);
        return c;
    }

    function enBlob(toile) {
        return new Promise(function (ok) { toile.toBlob(function (b) { ok(b) }, 'image/jpeg', 0.9) });
    }

    function cle() {
        var a = new Uint8Array(12);
        (window.crypto || window.msCrypto).getRandomValues(a);
        return 'tpe_' + Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2) }).join('');
    }

    // Les mêmes outils pour l'écran client du paiement en caisse (js/caisse-ecran.js, 20 oct. 2026).
    window.tchinVisageOutils = { chargerGuide: chargerGuide, nettete: nettete, surVideo: surVideo, image: image, enBlob: enBlob };

    window.pageTpe = function (cfg) {
        // Hors de l'état d'Alpine : le détecteur et le flux ne supportent pas son Proxy.
        var prive = { flux: null, det: null, raf: null, images: [], tenue: 0, erreurs: 0, attente: null, dernier: 0 };

        return {
            cfg: cfg, feuille: null, montant: '', camera: false, devant: true, phase: 'cherche', aide: '', bon: false,
            resultat: null, pin: '', pinErreur: '', pinEnvoi: false, cible: 'ici', suiviEcran: null,

            init() {
                // Tout refermé (feuille et caméra) : on le dit, l'écran de droite retire sa couche.
                var dire = () => { if (!this.feuille && !this.camera && !this.suiviEcran) { window.dispatchEvent(new CustomEvent('tpe-ferme')) } };
                this.$watch('feuille', dire);
                this.$watch('camera', dire);
                this.$watch('suiviEcran', dire);
                window.addEventListener('tpe-fermer', () => { if (this.phase !== 'analyse' && !this.pinEnvoi) { this.terminer() } });
            },
            /* Le bouton TPE du tableau de bord : la feuille du montant ; le détecteur se charge déjà. */
            ouvrir() {
                if (this.camera) { return }
                this.montant = ''; this.resultat = null; this.feuille = 'montant';
                chargerGuide().catch(function () {});
            },
            fmt(n) { return new Intl.NumberFormat('fr-FR').format(n || 0).replace(/ | /g, ' ') },
            nombre() { var n = parseInt(String(this.montant).replace(/\D/g, ''), 10); return isNaN(n) ? 0 : n },
            erreur() {
                var n = this.nombre();
                if (!n) { return '' }
                if (n < cfg.min) { return 'Au moins ' + this.fmt(cfg.min) + ' F.' }
                if (n > cfg.max) { return 'Au plus ' + this.fmt(cfg.max) + ' F.' }
                return '';
            },
            saisir(e) { var n = this.nombre(); this.montant = n ? this.fmt(n) : '' },

            // ------------------------------------------------ la caméra
            lancer() {
                if (!this.nombre() || this.erreur()) { return }
                if (this.cible !== 'ici') { this.envoyerEcran(); return }
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { toast('Cet appareil ne donne pas accès à la caméra.', 'erreur'); return }
                this.feuille = null; this.resultat = null; this.phase = 'cherche';
                this.camera = true;
                this.ouvrirFlux();
            },
            ouvrirFlux() {
                this.couperFlux();
                prive.images = []; prive.tenue = 0; prive.erreurs = 0;
                this.aide = 'Ouverture de la caméra…'; this.bon = false;
                navigator.mediaDevices.getUserMedia({ video: { facingMode: this.devant ? 'user' : { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false })
                    .then((flux) => {
                        if (!this.camera) { flux.getTracks().forEach(function (t) { t.stop() }); return }
                        prive.flux = flux;
                        this.$nextTick(() => {
                            var v = this.$refs.video;
                            v.srcObject = flux;
                            var l = v.play(); if (l && l.catch) { l.catch(function () {}) }
                        });
                        var abandon = setTimeout(() => this.echec('Le détecteur n’a pas pu se charger. Vérifiez la connexion et relancez.'), 25000);
                        chargerGuide().then((det) => {
                            clearTimeout(abandon);
                            if (!this.camera) { return }
                            prive.det = det;
                            this.aide = 'Le client montre son visage';
                            this.boucle();
                        }).catch(() => { clearTimeout(abandon); this.echec('Le détecteur n’a pas pu se charger. Vérifiez la connexion et relancez.') });
                    })
                    .catch(() => this.echec('Autorisez la caméra pour encaisser par visage.'));
            },
            retourner() {
                if (this.phase !== 'cherche') { return }
                this.devant = !this.devant;
                this.ouvrirFlux();
            },
            couperFlux() {
                cancelAnimationFrame(prive.raf); prive.raf = null;
                if (prive.flux) { prive.flux.getTracks().forEach(function (t) { t.stop() }); prive.flux = null }
            },
            fermerCamera() {
                clearTimeout(prive.attente);
                this.couperFlux();
                this.camera = false;
            },
            echec(texte) {
                if (!this.camera) { return }
                this.fermerCamera();
                toast(texte, 'erreur');
                this.feuille = 'montant';
            },
            boucle() {
                if (!this.camera || !prive.det || this.phase !== 'cherche') { return }
                var v = this.$refs.video;
                if (v && v.readyState >= 2 && v.videoWidth) {
                    try { this.guider(prive.det.detectForVideo(v, performance.now())); prive.erreurs = 0 } catch (_) {
                        if (++prive.erreurs > 60) { this.echec('Le détecteur s’est arrêté. Relancez.'); return }
                    }
                }
                prive.raf = requestAnimationFrame(() => this.boucle());
            },
            guider(res) {
                var faces = res.faceLandmarks || [], v = this.$refs.video;
                var rien = (t) => { prive.tenue = 0; prive.images = []; prive.cligne = false; prive.yeux = null; prive.defi = null; prive.geste = null; this.bon = false; this.aide = t };
                if (!faces.length) { return rien('Le client montre son visage') }
                if (faces.length > 1) { return rien('Un seul visage devant la caméra') }
                var lm = faces[0], nez = lm[1], jg = lm[234], jd = lm[454];
                var tour = (nez.x - jg.x) / ((jd.x - jg.x) || 1e-6);
                // Mesuré par rapport à l'ovale VISIBLE (sur ordinateur, la webcam filme bien plus large que l'écran).
                var o = surVideo(v, this.$refs.ovale);
                var nx = nez.x * v.videoWidth, ny = nez.y * v.videoHeight, largeur = Math.abs(jd.x - jg.x) * v.videoWidth;
                if (Math.abs(nx - (o.x + o.w / 2)) > o.w * 0.25 || Math.abs(ny - (o.y + o.h / 2)) > o.h * 0.25) { return rien('Visage dans l’ovale') }
                if (largeur < o.w * 0.45) { return rien('Approchez le visage de la caméra') }
                if (largeur > o.w * 1.25) { return rien('Reculez un peu') }
                if (Math.abs(tour - 0.5) > 0.12) { return rien('Visage bien de face') }
                this.bon = true;
                prive.tenue++;
                // Un instant immobile, puis trois images espacées, chacune assez nette.
                if (prive.tenue < 8) { this.aide = 'Ne bougez plus…'; return }
                // La preuve qu'il est bien là (3 nov. 2026) : un clignement des deux yeux, fermés puis rouverts, avant les images.
                if (!prive.cligne) {
                    var bs = ((res.faceBlendshapes || [])[0] || {}).categories || [];
                    var oeil = (n) => { var c = bs.find((x) => x.categoryName === n); return c ? c.score : 0 };
                    var ferme = Math.min(oeil('eyeBlinkLeft'), oeil('eyeBlinkRight'));
                    if (!bs.length) { this.aide = 'Clignez des yeux'; return }
                    if (prive.yeux !== 'fermes' && ferme > 0.5) { prive.yeux = 'fermes' }
                    else if (prive.yeux === 'fermes' && ferme < 0.25) { prive.cligne = true; prive.tenue = 0; try { if (navigator.vibrate) { navigator.vibrate(15) } } catch (_) {} }
                    this.aide = 'Clignez des yeux';
                    return;
                }
                if (!prive.geste) {
                    var bs2 = ((res.faceBlendshapes || [])[0] || {}).categories || [];
                    var part = (n) => { var c = bs2.find((x) => x.categoryName === n); return c ? c.score : 0 };
                    if (!prive.defi) { prive.defi = Math.random() < 0.5 ? 'bouche' : 'sourire' }
                    var fait = prive.defi === 'bouche' ? part('jawOpen') > 0.45 : Math.min(part('mouthSmileLeft'), part('mouthSmileRight')) > 0.55;
                    if (fait) { prive.geste = 'cligne+' + prive.defi; prive.tenue = 0; try { if (navigator.vibrate) { navigator.vibrate(15) } } catch (_) {} }
                    this.aide = prive.defi === 'bouche' ? 'Ouvrez la bouche' : 'Souriez';
                    return;
                }
                if (prive.tenue < 6 || performance.now() - prive.dernier < 220) { this.aide = 'Ne bougez plus…'; return }
                var x0 = 1, y0 = 1, x1 = 0, y1 = 0;
                for (var i = 0; i < lm.length; i++) {
                    if (lm[i].x < x0) { x0 = lm[i].x } if (lm[i].x > x1) { x1 = lm[i].x }
                    if (lm[i].y < y0) { y0 = lm[i].y } if (lm[i].y > y1) { y1 = lm[i].y }
                }
                var net = nettete(v, x0 * v.videoWidth, y0 * v.videoHeight, (x1 - x0) * v.videoWidth, (y1 - y0) * v.videoHeight);
                if (net < 15 && prive.tenue < 90) { this.aide = 'Un peu plus de lumière…'; return }
                prive.images.push(image(v));
                prive.dernier = performance.now();
                this.aide = 'Ne bougez plus…';
                if (prive.images.length >= IMAGES) { this.envoyer() }
            },

            // ------------------------------------------------ l'envoi et le verdict
            async envoyer() {
                this.phase = 'analyse';
                this.aide = 'Reconnaissance…';
                cancelAnimationFrame(prive.raf); prive.raf = null;
                try { if (navigator.vibrate) { navigator.vibrate(30) } } catch (_) {}
                try {
                    var fd = new FormData();
                    fd.append('montant', String(this.nombre()));
                    fd.append('pays', cfg.pays);
                    fd.append('cle', cle());
                    fd.append('geste', prive.geste || '');
                    for (var k = 0; k < prive.images.length; k++) { fd.append('images[]', await enBlob(prive.images[k]), 'image' + k + '.jpg') }
                    prive.images = [];
                    var r = await fetch(cfg.lancer, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
                    var j = {}; try { j = await r.json() } catch (_) {}
                    if (!r.ok) { throw new Error(j.message || 'L’envoi n’a pas abouti. Relancez.') }
                    this.suivre(j.id);
                } catch (e) {
                    this.verdict({ statut: 'refuse', motif: e.message });
                }
            },
            suivre(id) {
                var debut = Date.now();
                var tour = () => {
                    fetch(cfg.etat.replace('__ID__', id), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.ok ? r.json() : null })
                        .then((d) => {
                            if (d && d.statut !== 'analyse' && d.statut !== 'traitement') { this.verdict(d); return }
                            if (Date.now() - debut > 70000) { this.verdict({ statut: 'refuse', motif: 'La reconnaissance n’a pas répondu. Relancez.' }); return }
                            prive.attente = setTimeout(tour, 400);
                        })
                        .catch(() => { prive.attente = setTimeout(tour, 1200) });
                };
                prive.attente = setTimeout(tour, 500);
            },
            verdict(d) {
                this.couperFlux();
                this.resultat = d;
                // Reconnu : le client confirme avec son Tchin PIN (20 oct. 2026).
                if (d.statut === 'pin') {
                    this.phase = 'pin'; this.pin = ''; this.pinErreur = '';
                    try { if (navigator.vibrate) { navigator.vibrate(30) } } catch (_) {}
                    return;
                }
                this.phase = d.statut === 'paye' ? 'paye' : 'refuse';
                try { if (navigator.vibrate) { navigator.vibrate(d.statut === 'paye' ? [40, 60, 40] : 120) } } catch (_) {}
                if (d.statut === 'paye') { prive.encaisse = true }
            },
            touche(c) {
                if (this.pinEnvoi) { return }
                this.pinErreur = '';
                if (c === 'effacer') { this.pin = this.pin.slice(0, -1); return }
                if (this.pin.length >= 6) { return }
                this.pin += c;
                if (this.pin.length === 6) { this.confirmer() }
            },
            async confirmer() {
                if (this.pinEnvoi || !this.resultat) { return }
                this.pinEnvoi = true;
                try {
                    var r = await fetch(cfg.confirmer.replace('__ID__', this.resultat.id), {
                        method: 'POST', credentials: 'same-origin', body: JSON.stringify({ pin: this.pin }),
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    });
                    var j = {}; try { j = await r.json() } catch (_) {}
                    this.pinEnvoi = false;
                    if (r.ok) { this.pin = ''; this.verdict(j); return }
                    if (j.pin) { this.pin = ''; this.pinErreur = j.message || 'Tchin PIN incorrect.'; try { if (navigator.vibrate) { navigator.vibrate(120) } } catch (_) {} return }
                    this.verdict({ statut: 'refuse', motif: j.message || 'Le paiement n’a pas pu se faire. Relancez.' });
                } catch (e) {
                    this.pinEnvoi = false; this.pin = ''; this.pinErreur = 'Connexion perdue. Réessayez.';
                }
            },
            /* Le montant envoyé à un écran client : le client paie là-bas, on suit ici (20 oct. 2026). */
            async envoyerEcran() {
                var e = cfg.ecrans.find((x) => x.uid === this.cible);
                try {
                    var r = await fetch(cfg.versEcran, { method: 'POST', credentials: 'same-origin', body: JSON.stringify({ montant: this.nombre(), ecran: this.cible }),
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
                    var j = {}; try { j = await r.json() } catch (_) {}
                    if (!r.ok) { throw new Error(j.message || 'L’envoi n’a pas abouti.') }
                    this.feuille = null;
                    this.suiviEcran = Object.assign(j, { ecran: e ? e.nom : '' });
                    this.suivreEcran(j.id);
                } catch (er) { if (window.toast) { window.toast(er.message, 'erreur') } }
            },
            suivreEcran(id) {
                clearTimeout(prive.attente);
                var tour = () => {
                    if (!this.suiviEcran) { return }
                    fetch(cfg.etat.replace('__ID__', id), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.ok ? r.json() : null })
                        .then((d) => {
                            if (!this.suiviEcran) { return }
                            if (d) { this.suiviEcran = Object.assign(d, { ecran: this.suiviEcran.ecran }) }
                            if (d && ['paye', 'refuse', 'expire', 'annule'].includes(d.statut)) {
                                if (d.statut === 'paye') { prive.encaisse = true }
                                try { if (navigator.vibrate) { navigator.vibrate(d.statut === 'paye' ? [40, 60, 40] : 120) } } catch (_) {}
                                return;
                            }
                            prive.attente = setTimeout(tour, 1000);
                        })
                        .catch(() => { prive.attente = setTimeout(tour, 2000) });
                };
                prive.attente = setTimeout(tour, 800);
            },
            suiviTitre() {
                var s = this.suiviEcran;
                if (!s) { return '' }
                return { paye: window.tchinArgent(s.montant) + ' reçus', refuse: 'Paiement non fait', expire: 'Paiement expiré', annule: 'Paiement annulé', pin: 'Le client tape son PIN' }[s.statut] || 'Envoyé à « ' + s.ecran + ' »';
            },
            suiviTexte() {
                var s = this.suiviEcran;
                if (!s) { return '' }
                if (s.statut === 'paye') { return s.client ? 'Payé par ' + s.client.nom : 'Paiement réussi' }
                if (['refuse', 'expire', 'annule'].includes(s.statut)) { return this.fmt(s.montant) + ' F' }
                return this.fmt(s.montant) + ' F · le client montre son visage sur l’écran';
            },
            async annulerEcran() {
                if (!this.suiviEcran) { return }
                try {
                    var r = await fetch(cfg.annuler.replace('__ID__', this.suiviEcran.id), { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
                    var j = await r.json();
                    this.suiviEcran = Object.assign(j, { ecran: this.suiviEcran.ecran });
                } catch (_) {}
            },
            finEcran(nouveau) {
                clearTimeout(prive.attente);
                var s = this.suiviEcran;
                // Fermé pendant l'attente : le paiement reste sur l'écran client (la caisse peut l'annuler ensuite).
                this.suiviEcran = null;
                if (nouveau) { this.montant = ''; this.feuille = 'montant'; return }
                if (prive.encaisse) { prive.encaisse = false; (window.top || window).location.reload() }
            },
            reessayer() { this.resultat = null; this.phase = 'cherche'; this.ouvrirFlux() },
            nouveau() { this.fermerCamera(); this.resultat = null; this.montant = ''; this.feuille = 'montant' },
            // En fermant après un encaissement, le tableau de bord se recharge : le nouveau solde s'affiche.
            terminer() { this.fermerCamera(); this.resultat = null; this.feuille = null; if (prive.encaisse) { prive.encaisse = false; (window.top || window).location.reload() } },
        };
    };
})();
