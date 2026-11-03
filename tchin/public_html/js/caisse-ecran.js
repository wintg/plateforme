/* L'écran client du paiement en caisse (20 oct. 2026) : tchin.tech/caisse, sur une tablette ou un
   téléphone face au client. Il attend un paiement envoyé par la caisse du marchand (API), montre le
   montant, ouvre la caméra ; le client montre son visage, cligne et fait un geste tiré au hasard (trois images), puis tape son
   Tchin PIN. Le serveur fait tout le reste (App\Services\Caisse, App\Services\PaiementsVisage).
   Les outils de caméra viennent de js/tpe.js (window.tchinVisageOutils). */
(function () {
    'use strict';

    var IMAGES = 3;
    function csrf() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : '' }
    function outils() { return window.tchinVisageOutils }

    async function appel(url, corps, fichiers) {
        var o = { method: corps || fichiers ? 'POST' : 'GET', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } };
        if (fichiers) { o.body = fichiers }
        else if (corps) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(corps) }
        var r = await fetch(url, o);
        var j = {}; try { j = await r.json() } catch (_) {}
        if (r.status === 401) { window.location.reload(); throw new Error('') }
        if (!r.ok) { var e = new Error(j.message || 'Réessayez.'); e.pin = !!j.pin; throw e }
        return j;
    }

    window.ecranCaisse = function (cfg) {
        // Hors de l'état d'Alpine : le détecteur et le flux ne supportent pas son Proxy.
        var prive = { flux: null, det: null, raf: null, images: [], tenue: 0, dernier: 0, minuteur: null, retour: null, erreurs: 0 };

        return {
            associe: !!cfg.depart, ecran: cfg.depart ? cfg.depart.ecran : null, p: cfg.depart ? cfg.depart.paiement : null,
            code: '', codeErreur: '', envoi: false,
            vue: 'repos', camera: false, devant: true, aide: '', bon: false, fin: null, pin: '', pinErreur: '',

            init() {
                if (this.associe) { this.suivre(this.p); this.boucleEtat() }
            },
            fmt(n) { return new Intl.NumberFormat('fr-FR').format(n || 0).replace(/ | /g, ' ') },

            // ------------------------------------------------ l'association
            toucheCode(c) {
                this.codeErreur = '';
                if (c === 'effacer') { this.code = this.code.slice(0, -1); return }
                if (this.code.length >= 6) { return }
                this.code += c;
                if (this.code.length === 6) { this.associer() }
            },
            async associer() {
                if (this.envoi) { return }
                this.envoi = true;
                try {
                    var j = await appel(cfg.associer, { code: this.code });
                    this.associe = true; this.ecran = j.ecran; this.code = '';
                    this.suivre(j.paiement); this.boucleEtat();
                } catch (e) { this.code = ''; this.codeErreur = e.message }
                this.envoi = false;
            },

            // ------------------------------------------------ le paiement envoyé par la caisse
            boucleEtat() {
                clearTimeout(prive.minuteur);
                var tour = async () => {
                    if (!['analyse', 'fin'].includes(this.vue) && !(this.vue === 'pin' && this.pin.length)) {
                        try { var j = await appel(cfg.etat); this.ecran = j.ecran; this.suivre(j.paiement) } catch (_) {}
                    }
                    var vite = this.p && ['attente', 'pin'].includes(this.vue);
                    prive.minuteur = setTimeout(tour, vite ? 1200 : 2000);
                };
                prive.minuteur = setTimeout(tour, 1500);
            },
            /* Ce que le serveur dit du paiement en cours : la vue qui va avec. */
            suivre(p) {
                if (this.vue === 'fin') { return }
                var avant = this.p;
                this.p = p;
                if (!p) {
                    // Il était en cours et n'y est plus : son issue (payé, refusé, expiré, annulé).
                    if (avant && avant.jeton) { this.issue(avant.jeton) } else { this.repos() }
                    return;
                }
                if (p.statut === 'attente') {
                    if (this.vue !== 'attente') {
                        this.vue = 'attente'; this.pin = ''; this.pinErreur = '';
                        if (!p.test) { this.ouvrirCamera() }
                    }
                    return;
                }
                if (['analyse', 'traitement', 'paiement'].includes(p.statut)) { this.vue = 'analyse'; this.couperCamera(); this.suivreVite(p.jeton); return }
                if (p.statut === 'pin') { this.couperCamera(); if (this.vue !== 'pin') { this.vue = 'pin'; this.pin = ''; this.pinErreur = '' } return }
                this.montrerFin(p);
            },
            /* Pendant l'analyse : plus souvent, pour passer vite au Tchin PIN. */
            suivreVite(jeton) {
                clearTimeout(prive.retour);
                var tour = async () => {
                    if (this.vue !== 'analyse') { return }
                    try {
                        var j = await appel(cfg.suivi + '?id=' + encodeURIComponent(jeton));
                        if (!['analyse', 'traitement', 'paiement'].includes(j.statut)) {
                            // Un nouvel essai (le visage n'est pas passé) ou le Tchin PIN ; sinon, c'est fini.
                            if (['attente', 'pin'].includes(j.statut)) { this.vue = 'suite'; this.suivre(j) } else { this.montrerFin(j) }
                            return;
                        }
                    } catch (_) {}
                    prive.retour = setTimeout(tour, 400);
                };
                prive.retour = setTimeout(tour, 400);
            },
            async issue(jeton) {
                try { this.montrerFin(await appel(cfg.suivi + '?id=' + encodeURIComponent(jeton))) } catch (_) { this.repos() }
            },
            montrerFin(p) {
                this.couperCamera();
                this.fin = p; this.vue = 'fin'; this.p = null;
                try { if (navigator.vibrate) { navigator.vibrate(p.statut === 'paye' ? [40, 60, 40] : 120) } } catch (_) {}
                clearTimeout(prive.retour);
                prive.retour = setTimeout(() => { this.fin = null; this.repos() }, p.statut === 'paye' ? 5000 : 4500);
            },
            repos() { this.couperCamera(); this.vue = 'repos'; this.fin = null },

            // ------------------------------------------------ la caméra
            ouvrirCamera() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !outils()) { this.aide = 'Caméra indisponible sur cet appareil.'; return }
                this.couperCamera();
                prive.images = []; prive.tenue = 0; prive.erreurs = 0;
                this.camera = true; this.bon = false; this.aide = 'Ouverture de la caméra…';
                navigator.mediaDevices.getUserMedia({ video: { facingMode: this.devant ? 'user' : { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false })
                    .then((flux) => {
                        if (!this.camera) { flux.getTracks().forEach(function (t) { t.stop() }); return }
                        prive.flux = flux;
                        this.$nextTick(() => { var v = this.$refs.video; v.srcObject = flux; var l = v.play(); if (l && l.catch) { l.catch(function () {}) } });
                        outils().chargerGuide().then((det) => { if (!this.camera) { return } prive.det = det; this.aide = 'Regardez la caméra'; this.boucle() })
                            .catch(() => { this.aide = 'Le détecteur n’a pas pu se charger. Vérifiez la connexion.' });
                    })
                    .catch(() => { this.camera = false; this.aide = 'Autorisez la caméra sur cet appareil.' });
            },
            retourner() { if (this.vue !== 'attente') { return } this.devant = !this.devant; this.ouvrirCamera() },
            couperCamera() {
                cancelAnimationFrame(prive.raf); prive.raf = null;
                if (prive.flux) { prive.flux.getTracks().forEach(function (t) { t.stop() }); prive.flux = null }
                this.camera = false;
            },
            boucle() {
                if (!this.camera || !prive.det || this.vue !== 'attente') { return }
                var v = this.$refs.video;
                if (v && v.readyState >= 2 && v.videoWidth) {
                    try { this.guider(prive.det.detectForVideo(v, performance.now())); prive.erreurs = 0 } catch (_) { if (++prive.erreurs > 60) { this.ouvrirCamera(); return } }
                }
                prive.raf = requestAnimationFrame(() => this.boucle());
            },
            guider(res) {
                var faces = res.faceLandmarks || [], v = this.$refs.video, o = outils();
                var rien = (t) => { prive.tenue = 0; prive.images = []; prive.cligne = false; prive.yeux = null; prive.defi = null; prive.geste = null; this.bon = false; this.aide = t };
                if (!faces.length) { return rien('Regardez la caméra') }
                if (faces.length > 1) { return rien('Une seule personne devant la caméra') }
                var lm = faces[0], nez = lm[1], jg = lm[234], jd = lm[454];
                var tour = (nez.x - jg.x) / ((jd.x - jg.x) || 1e-6);
                var z = o.surVideo(v, this.$refs.ovale);
                var nx = nez.x * v.videoWidth, ny = nez.y * v.videoHeight, largeur = Math.abs(jd.x - jg.x) * v.videoWidth;
                if (Math.abs(nx - (z.x + z.w / 2)) > z.w * 0.25 || Math.abs(ny - (z.y + z.h / 2)) > z.h * 0.25) { return rien('Votre visage dans l’ovale') }
                if (largeur < z.w * 0.45) { return rien('Approchez-vous') }
                if (largeur > z.w * 1.25) { return rien('Reculez un peu') }
                if (Math.abs(tour - 0.5) > 0.12) { return rien('Regardez bien en face') }
                this.bon = true;
                prive.tenue++;
                if (prive.tenue < 8) { this.aide = 'Ne bougez plus…'; return }
                // La preuve qu'il est bien là (3 nov. 2026) : un clignement des deux yeux, fermés puis rouverts, avant les images.
                if (!prive.cligne) {
                    var bs = ((res.faceBlendshapes || [])[0] || {}).categories || [];
                    var oeil = (n) => { var c = bs.find((x) => x.categoryName === n); return c ? c.score : 0 };
                    var ferme = Math.min(oeil('eyeBlinkLeft'), oeil('eyeBlinkRight'));
                    if (bs.length && prive.yeux !== 'fermes' && ferme > 0.5) { prive.yeux = 'fermes' }
                    else if (bs.length && prive.yeux === 'fermes' && ferme < 0.25) { prive.cligne = true; prive.tenue = 0 }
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
                var net = o.nettete(v, x0 * v.videoWidth, y0 * v.videoHeight, (x1 - x0) * v.videoWidth, (y1 - y0) * v.videoHeight);
                if (net < 15 && prive.tenue < 90) { this.aide = 'Un peu plus de lumière…'; return }
                prive.images.push(o.image(v));
                prive.dernier = performance.now();
                if (prive.images.length >= IMAGES) { this.envoyer() }
            },
            async envoyer() {
                var jeton = this.p && this.p.jeton;
                if (!jeton) { return }
                this.vue = 'analyse';
                cancelAnimationFrame(prive.raf); prive.raf = null;
                var images = prive.images; prive.images = [];
                this.couperCamera();
                try {
                    var fd = new FormData();
                    fd.append('id', jeton);
                    fd.append('geste', prive.geste || '');
                    for (var k = 0; k < images.length; k++) { fd.append('images[]', await outils().enBlob(images[k]), 'image' + k + '.jpg') }
                    await appel(cfg.visage, null, fd);
                    this.suivreVite(jeton);
                } catch (e) {
                    this.vue = 'attente'; this.aide = e.message || 'Réessayez.'; this.ouvrirCamera();
                }
            },

            // ------------------------------------------------ le Tchin PIN du client
            touchePin(c) {
                if (this.envoi) { return }
                this.pinErreur = '';
                if (c === 'effacer') { this.pin = this.pin.slice(0, -1); return }
                if (this.pin.length >= 6) { return }
                this.pin += c;
                if (this.pin.length === 6) { this.confirmer() }
            },
            async confirmer() {
                if (!this.p || this.envoi) { return }
                this.envoi = true;
                try {
                    var j = await appel(cfg.pin, { id: this.p.jeton, pin: this.pin });
                    this.pin = ''; this.envoi = false;
                    if (j.statut === 'pin') { return }
                    this.montrerFin(j);
                } catch (e) {
                    this.envoi = false; this.pin = '';
                    if (e.pin) { this.pinErreur = e.message; try { if (navigator.vibrate) { navigator.vibrate(120) } } catch (_) {} } else { this.pinErreur = e.message }
                }
            },

            // ------------------------------------------------ le mode test
            async simuler(reussi) {
                if (!this.p || this.envoi) { return }
                this.envoi = true;
                try { this.montrerFin(await appel(cfg.simuler, { id: this.p.jeton, reussi: reussi })) } catch (e) { this.aide = e.message }
                this.envoi = false;
            },
        };
    };
})();
