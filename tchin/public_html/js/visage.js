/* L'enregistrement du visage pour le paiement par visage (17 oct. 2026) :
   Paramètres › Sécurité › « Enregistrer mes informations faciales ».

   La caméra de face, guidée par MediaPipe Face Landmarker (comme le selfie du KYC) : une seule
   photo claire, de face, prise toute seule (20 oct. 2026 : plus d'étapes). Le serveur revérifie tout lui-même (angles de la
   tête, même personne, titulaire du compte, aucun autre compte avec ce visage). Sans le
   guide, pas d'enregistrement : c'est lui qui prouve qu'une personne est là. */
(function () {
    'use strict';

    var MEDIAPIPE = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';
    var MODELE = 'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task';

    function toast(t, g) { if (window.toast) { window.toast(t, g) } }

    var promesse = null;
    function chargerGuide() {
        if (!promesse) {
            promesse = import(MEDIAPIPE + '/vision_bundle.mjs').then(function (v) {
                return v.FilesetResolver.forVisionTasks(MEDIAPIPE + '/wasm').then(function (fs) {
                    var o = function (d) { return { baseOptions: { modelAssetPath: MODELE, delegate: d }, runningMode: 'VIDEO', numFaces: 2 } };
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

    function image(video) {
        var s = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight));
        var c = document.createElement('canvas');
        c.width = Math.round(video.videoWidth * s); c.height = Math.round(video.videoHeight * s);
        c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);
        return c;
    }

    function enBlob(toile) {
        return new Promise(function (ok) { toile.toBlob(function (b) { ok(b) }, 'image/jpeg', 0.92) });
    }

    window.visagePaiement = function (cfg) {
        // Hors de l'état d'Alpine : le détecteur et le flux ne supportent pas son Proxy.
        var prive = { flux: null, det: null, raf: null, vues: {}, meilleure: null, erreurs: 0, attente: null };
        var CONSIGNES = {
            face1: 'Regardez droit devant',
            gauche: 'Tournez lentement la tête à gauche',
            droite: 'Tournez lentement la tête à droite',
            face2: 'Revenez de face',
        };

        return {
            kyc: cfg.kyc, paiement: cfg.paiement !== false,
            statut: cfg.depart.statut, depuis: cfg.depart.depuis || null, motif: cfg.depart.motif || null,
            camera: false, analyse: false, feuille: false, attente: false,
            ordre: ['face1'], etape: 0, tenue: 0, bon: false, aide: '',

            init() {
                if (this.statut === 'analyse') { this.suivre() }
            },
            sousTitre() {
                if (!this.kyc) { return 'Vérifiez d’abord votre identité' }
                return {
                    actif: 'Pour payer avec votre visage',
                    analyse: 'Analyse en cours…',
                    refuse: 'Dernier essai refusé : recommencez',
                }[this.statut] || 'Pour payer avec votre visage';
            },
            clic() {
                if (!this.kyc) {
                    toast('Vérifiez d’abord votre identité pour enregistrer votre visage.', 'info');
                    try { sessionStorage.setItem('tchin_toast', JSON.stringify({ texte: 'Vérifiez votre identité, puis enregistrez votre visage.', genre: 'info' })) } catch (_) {}
                    (window.top || window).location.href = cfg.kycLien;
                    return;
                }
                if (this.statut === 'analyse') { toast('Analyse en cours, un instant…', 'info'); return }
                if (this.statut === 'actif') { this.feuille = true; return }
                this.commencer();
            },

            // ------------------------------------------------ la caméra
            commencer() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    toast('Cet appareil ne donne pas accès à la caméra.', 'erreur'); return;
                }
                // 20 oct. 2026 : une seule photo claire, de face (plus de tête à tourner).
                this.ordre = ['face1'];
                this.etape = 0; this.tenue = 0; this.bon = false; this.analyse = false;
                prive.vues = {}; prive.meilleure = null; prive.erreurs = 0;
                this.aide = 'Ouverture de la caméra…';
                this.camera = true;
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false })
                    .then((flux) => {
                        if (!this.camera) { flux.getTracks().forEach(function (t) { t.stop() }); return }
                        prive.flux = flux;
                        this.$nextTick(() => {
                            var v = this.$refs.video;
                            v.srcObject = flux;
                            var l = v.play(); if (l && l.catch) { l.catch(function () {}) }
                        });
                        this.aide = 'Préparation du guide…';
                        var abandon = setTimeout(() => this.echec('Le guide n’a pas pu se charger. Vérifiez votre connexion et réessayez.'), 25000);
                        chargerGuide().then((det) => {
                            clearTimeout(abandon);
                            if (!this.camera) { return }
                            prive.det = det;
                            this.aide = 'Placez votre visage dans l’ovale';
                            this.boucle();
                        }).catch(() => { clearTimeout(abandon); this.echec('Le guide n’a pas pu se charger. Vérifiez votre connexion et réessayez.') });
                    })
                    .catch(() => this.echec('Autorisez la caméra pour enregistrer votre visage.'));
            },
            echec(texte) {
                if (!this.camera) { return }
                this.fermerCamera();
                toast(texte, 'erreur');
            },
            fermerCamera() {
                cancelAnimationFrame(prive.raf); prive.raf = null;
                if (prive.flux) { prive.flux.getTracks().forEach(function (t) { t.stop() }); prive.flux = null }
                this.camera = false; this.analyse = false;
            },
            boucle() {
                if (!this.camera || !prive.det || this.analyse) { return }
                var v = this.$refs.video;
                if (v && v.readyState >= 2 && v.videoWidth) {
                    try { this.etapeGuide(prive.det.detectForVideo(v, performance.now())); prive.erreurs = 0 } catch (_) {
                        if (++prive.erreurs > 60) { this.echec('Le guide s’est arrêté. Réessayez.'); return }
                    }
                }
                prive.raf = requestAnimationFrame(() => this.boucle());
            },
            etapeGuide(res) {
                var faces = res.faceLandmarks || [];
                var vue = this.ordre[this.etape];
                if (!faces.length) { this.tenue = 0; this.bon = false; this.aide = 'Placez votre visage dans l’ovale'; return }
                if (faces.length > 1) { this.tenue = 0; this.bon = false; this.aide = 'Une seule personne devant la caméra'; return }
                var lm = faces[0], v = this.$refs.video;
                var o = surVideo(v, this.$refs.ovale);
                var ov = { cx: (o.x + o.w / 2) / v.videoWidth, cy: (o.y + o.h / 2) / v.videoHeight, w: o.w / v.videoWidth, h: o.h / v.videoHeight };
                var nez = lm[1], jg = lm[234], jd = lm[454];
                var tour = (nez.x - jg.x) / ((jd.x - jg.x) || 1e-6);       // 0,5 de face
                var taille = Math.abs(jd.x - jg.x) / ov.w;
                var centre = Math.abs(nez.x - ov.cx) < ov.w * 0.22 && Math.abs(nez.y - ov.cy) < ov.h * 0.22;
                var place = !centre ? 'Centrez votre visage dans l’ovale' : taille < 0.5 ? 'Rapprochez-vous' : taille > 1.1 ? 'Reculez un peu' : '';
                if (place) { this.tenue = 0; this.bon = false; this.aide = place; return }

                if (vue === 'face1' || vue === 'face2') {
                    var deFace = Math.abs(tour - 0.5) < 0.07;
                    this.tenue = deFace ? this.tenue + 1 : 0;
                    this.bon = deFace;
                    if (!deFace) { prive.meilleure = null; this.aide = CONSIGNES[vue]; return }
                    // De face et immobile : la vue la plus nette d'un court instant.
                    var x0 = 1, y0 = 1, x1 = 0, y1 = 0;
                    for (var i = 0; i < lm.length; i++) {
                        if (lm[i].x < x0) { x0 = lm[i].x } if (lm[i].x > x1) { x1 = lm[i].x }
                        if (lm[i].y < y0) { y0 = lm[i].y } if (lm[i].y > y1) { y1 = lm[i].y }
                    }
                    var net = nettete(v, x0 * v.videoWidth, y0 * v.videoHeight, (x1 - x0) * v.videoWidth, (y1 - y0) * v.videoHeight);
                    if (this.tenue > 8 && (!prive.meilleure || net > prive.meilleure.net)) { prive.meilleure = { net: net, toile: image(v) } }
                    var assez = prive.meilleure && prive.meilleure.net >= 20;
                    this.aide = assez ? 'Parfait, ne bougez plus…' : 'Restez immobile, face à la lumière…';
                    if (this.tenue > 22 && (assez || this.tenue > 100) && prive.meilleure) { this.prendre(vue, prive.meilleure.toile) }
                    return;
                }
                // Sur l'image de la caméra (non retournée), tourner la tête vers sa gauche pousse le nez à droite.
                var tourne = vue === 'gauche' ? tour > 0.76 : tour < 0.24;
                this.aide = CONSIGNES[vue];
                this.bon = tourne;
                this.tenue = tourne ? this.tenue + 1 : 0;
                if (this.tenue > 5) { this.prendre(vue, image(v)) }
            },
            prendre(vue, toile) {
                prive.vues[vue] = toile;
                prive.meilleure = null;
                this.etape++; this.tenue = 0; this.bon = false;
                try { if (navigator.vibrate) { navigator.vibrate(30) } } catch (_) {}
                if (this.etape >= this.ordre.length) { this.envoyer(); return }
                this.aide = CONSIGNES[this.ordre[this.etape]];
            },

            // ------------------------------------------------ l'envoi et le verdict
            async envoyer() {
                this.analyse = true;
                cancelAnimationFrame(prive.raf); prive.raf = null;
                if (prive.flux) { prive.flux.getTracks().forEach(function (t) { t.stop() }); prive.flux = null }
                try {
                    var fd = new FormData();
                    for (var k of this.ordre) { fd.append(k, await enBlob(prive.vues[k]), k + '.jpg') }
                    prive.vues = {};
                    var r = await fetch(cfg.envoi, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                    var j = {}; try { j = await r.json() } catch (_) {}
                    if (!r.ok || j.ok === false) { throw new Error(j.message || 'L’envoi n’a pas abouti. Réessayez.') }
                    this.statut = 'analyse';
                    this.suivre(true);
                } catch (e) {
                    this.fermerCamera();
                    toast(e.message, 'erreur');
                }
            },
            /* Le verdict arrive en quelques secondes (le moteur guette les nouveaux essais). */
            suivre(ecran) {
                clearTimeout(prive.attente);
                var debut = Date.now();
                var tour = () => {
                    fetch(cfg.etat, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.ok ? r.json() : null })
                        .then((d) => {
                            if (d && d.statut !== 'analyse') { this.verdict(d, ecran); return }
                            if (Date.now() - debut > 120000) {
                                if (ecran) { this.fermerCamera(); toast('L’analyse prend plus de temps que prévu. Revenez dans un instant.', 'info') }
                                return;
                            }
                            prive.attente = setTimeout(tour, 2000);
                        })
                        .catch(() => { prive.attente = setTimeout(tour, 3000) });
                };
                prive.attente = setTimeout(tour, 1500);
            },
            verdict(d, ecran) {
                this.statut = d.statut; this.depuis = d.depuis || null; this.motif = d.motif || null;
                if (ecran) { this.fermerCamera() }
                if (d.statut === 'actif' && d.essai !== 'refuse') { toast('Visage enregistré', 'ok') }
                else if (d.motif) { toast(d.motif, 'erreur') }
            },
            /* Paiement par visage activé ou non (20 oct. 2026) : le visage reste enregistré. */
            async basculer() {
                if (this.attente) { return }
                this.attente = true;
                var voulu = !this.paiement;
                try {
                    var r = await fetch(cfg.activer, { method: 'POST', body: JSON.stringify({ actif: voulu }), headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                    if (!r.ok) { throw new Error() }
                    this.paiement = voulu;
                    toast(voulu ? 'Paiement par visage activé' : 'Paiement par visage désactivé', 'ok');
                } catch (e) { toast('Réessayez.', 'erreur') }
                this.attente = false;
            },
            async supprimer() {
                if (this.attente) { return }
                this.attente = true;
                try {
                    var r = await fetch(cfg.supprimer, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                    var j = await r.json();
                    if (!r.ok) { throw new Error(j.message || 'Réessayez.') }
                    this.statut = j.statut; this.depuis = null; this.feuille = false;
                    toast('Visage supprimé', 'ok');
                } catch (e) { toast(e.message || 'Réessayez.', 'erreur') }
                this.attente = false;
            },
        };
    };
})();
