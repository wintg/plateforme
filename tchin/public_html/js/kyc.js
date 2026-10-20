/*
 * La vérification d'identité (onglet KYC du profil).
 *
 *  - roueDate      : la saisie d'une date à la roue, comme le cadenas du fuseau ;
 *  - kycFormulaire : le formulaire par étapes (TÉLÉPHONE seulement depuis le 28 sept.
 *                    2026 : l'ordinateur montre un code à scanner), la prise de vue de
 *                    la pièce (cadre en forme de carte, déclenchement automatique quand
 *                    la pièce est dans le cadre, éclairée et nette) et le selfie guidé : visage dans
 *                    l'ovale, puis tourner la tête à gauche et à droite (vivacité ;
 *                    la bouche ouverte a été retirée le 25 sept. 2026). Pour la
 *                    pièce comme pour le selfie, on garde la vue la plus NETTE
 *                    de l'instant : une photo d'identité floue fait échouer la
 *                    comparaison des visages.
 *
 * La vivacité s'appuie sur MediaPipe Face Landmarker, chargé depuis jsDelivr et
 * Google quand on arrive à l'étape du selfie ; s'il ne se charge pas (ou
 * échoue sans cesse), le selfie reste possible à la main, et le dossier le dit
 * (« vivacité non contrôlée »).
 */
(function () {
    'use strict';

    var MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    var MEDIAPIPE = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';
    var MODELE_VISAGE = 'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task';

    function toast(texte, genre) { if (window.toast) { window.toast(texte, genre) } }
    function deux(n) { return String(n).padStart(2, '0') }
    function pas(el) { var b = el && el.querySelector('[data-cran]'); return (b && b.offsetHeight) || 44 }

    /* Réduit une photo (côté le plus long, JPEG) : elle part vite et reste lisible. */
    function reduire(f, max) {
        return new Promise(function (ok) {
            var img = new Image();
            img.onload = function () {
                var r = Math.min(1, max / Math.max(img.width, img.height));
                var c = document.createElement('canvas');
                c.width = Math.round(img.width * r); c.height = Math.round(img.height * r);
                var ctx = c.getContext('2d');
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                ctx.drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(img.src);
                c.toBlob(function (b) { ok(b ? new File([b], 'photo.jpg', { type: 'image/jpeg' }) : null) }, 'image/jpeg', 0.9);
            };
            img.onerror = function () { ok(null) };
            img.src = URL.createObjectURL(f);
        });
    }

    /* La netteté d'une zone (variance du laplacien), ramenée à `largeur` px : la même
       mesure que le moteur du serveur (nettete_visage, 160 px pour un visage). */
    var toile = null;
    function netteteZone(src, sx, sy, sw, sh, largeur) {
        if (sw < 4 || sh < 4) { return 0 }
        var W = largeur, H = Math.max(8, Math.round(largeur * sh / sw));
        toile = toile || document.createElement('canvas');
        toile.width = W; toile.height = H;
        var ctx = toile.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(src, sx, sy, sw, sh, 0, 0, W, H);
        var d = ctx.getImageData(0, 0, W, H).data, g = new Float32Array(W * H);
        for (var i = 0, p = 0; i < g.length; i++, p += 4) { g[i] = 0.299 * d[p] + 0.587 * d[p + 1] + 0.114 * d[p + 2] }
        var s = 0, s2 = 0, n = 0;
        for (var y = 1; y < H - 1; y++) {
            for (var x = 1; x < W - 1; x++) {
                var k = y * W + x, lap = 4 * g[k] - g[k - 1] - g[k + 1] - g[k - W] - g[k + W];
                s += lap; s2 += lap * lap; n++;
            }
        }
        return n ? s2 / n - (s / n) * (s / n) : 0;
    }

    /* Le rectangle d'un élément posé sur une vidéo « object-cover », en pixels de la vidéo. */
    function surVideo(video, el) {
        var vb = video.getBoundingClientRect(), eb = el.getBoundingClientRect();
        var s = Math.max(vb.width / video.videoWidth, vb.height / video.videoHeight);
        var ox = (vb.width - video.videoWidth * s) / 2, oy = (vb.height - video.videoHeight * s) / 2;
        return { x: (eb.left - vb.left - ox) / s, y: (eb.top - vb.top - oy) / s, w: eb.width / s, h: eb.height / s };
    }

    /* La mise au point continue, quand la caméra la propose (Android) : l'image devient
       nette plus vite quand on approche la pièce. */
    function mettreAuPoint(flux) {
        try {
            var piste = flux.getVideoTracks()[0];
            var c = piste && piste.getCapabilities ? piste.getCapabilities() : {};
            if (c.focusMode && c.focusMode.indexOf('continuous') >= 0) {
                piste.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(function () {});
            }
        } catch (_) {}
    }

    /* MediaPipe Face Landmarker, chargé une seule fois (GPU, sinon processeur). */
    var promesseVisage = null;
    function chargerVisage() {
        if (!promesseVisage) {
            promesseVisage = import(MEDIAPIPE + '/vision_bundle.mjs').then(function (v) {
                return v.FilesetResolver.forVisionTasks(MEDIAPIPE + '/wasm').then(function (fs) {
                    var options = function (delegate) {
                        return { baseOptions: { modelAssetPath: MODELE_VISAGE, delegate: delegate }, runningMode: 'VIDEO', numFaces: 2 };
                    };
                    return v.FaceLandmarker.createFromOptions(fs, options('GPU')).catch(function () {
                        return v.FaceLandmarker.createFromOptions(fs, options('CPU'));
                    });
                });
            });
            promesseVisage.catch(function () { promesseVisage = null });
        }
        return promesseVisage;
    }

    // =====================================================================
    //  La roue des dates : jour, mois, année, trois roues côte à côte.
    // =====================================================================
    window.roueDate = function (cfg) {
        var annees = [];
        for (var y = +cfg.min.slice(0, 4); y <= +cfg.max.slice(0, 4); y++) { annees.push(y) }

        return {
            valeur: cfg.valeur || '',
            ouvert: false,
            jours: Array.from({ length: 31 }, function (_, i) { return i + 1 }),
            mois: MOIS,
            annees: annees,
            j: 0, m: 0, a: 0,

            lisible: function (v) {
                if (!v) { return '' }
                var p = v.split('-');
                return (+p[2] === 1 ? '1er' : +p[2]) + ' ' + MOIS[+p[1] - 1] + ' ' + p[0];
            },
            ouvrir: function () {
                var base = (this.valeur || cfg.defaut).split('-').map(Number);
                this.a = Math.max(0, this.annees.indexOf(base[0]));
                this.m = base[1] - 1;
                this.j = base[2] - 1;
                this.ouvert = true;
                this.$nextTick(() => {
                    ['j', 'm', 'a'].forEach((k) => { var el = this.$refs['roue_' + k]; el.scrollTop = this[k] * pas(el) });
                });
            },
            caler: function (k) {
                var el = this.$refs['roue_' + k];
                var n = { j: 31, m: 12, a: this.annees.length }[k];
                this[k] = Math.min(n - 1, Math.max(0, Math.round(el.scrollTop / pas(el))));
            },
            viser: function (k, i) { var el = this.$refs['roue_' + k]; el.scrollTo({ top: i * pas(el), behavior: 'smooth' }) },
            valider: function () {
                var y = this.annees[this.a], mo = this.m + 1;
                var d = Math.min(this.j + 1, new Date(y, mo, 0).getDate());
                var v = y + '-' + deux(mo) + '-' + deux(d);
                if (v < cfg.min) { v = cfg.min }
                if (v > cfg.max) { v = cfg.max }
                this.valeur = v;
                this.ouvert = false;
            },
        };
    };

    // =====================================================================
    //  Le formulaire par étapes, la pièce et le selfie.
    // =====================================================================
    window.kycFormulaire = function (cfg) {
        // Hors de l'état d'Alpine : Alpine enveloppe ce qu'on lui confie dans un
        // Proxy, et le détecteur de MediaPipe ne fonctionne plus à travers lui
        // (« Task is not initialized with video mode ») — le selfie restait figé
        // sur « Préparation de la caméra ». Les flux vidéo, le canevas d'analyse
        // et l'image d'avant (pour juger si ça bouge) vivent ici aussi.
        var prive = {
            detecteur: null, fluxPiece: null, fluxSelfie: null, cv: null, erreurs: 0, meilleurePiece: null, meilleurSelfie: null,
            // La prise de vue de la pièce : deux toiles qui se relaient pour la meilleure
            // vue (pas une nouvelle à chaque fois), et le suivi du cadrage.
            toiles: null, occupe: false, cadreDepuis: 0, cadreTemps: 0, perduDepuis: 0, vuA: 0,
            sansBordsDepuis: 0, flouDepuis: 0, pic: 0, picA: 0,
        };

        return {
            etape: 0,
            type: cfg.ancien.type_compte || (cfg.sansCompte ? 'individuel' : ''),
            piece: cfg.ancien.doc_type || '',
            err: '', envoi: false,
            apercu: { recto: '', verso: '', entreprise: '' },
            pdf: '',
            comptes: cfg.comptes,
            titres: { vous: 'Vous', compte: 'Type de compte', piece: 'Pièce d’identité', entreprise: 'Votre entreprise', selfie: 'Selfie', envoi: 'Vérifier et envoyer' },

            // La prise de vue de la pièce. (Ne jamais nommer une propriété `precedent` :
            // elle écrasait la méthode du bouton Retour.)
            capture: null, aideCapture: '', pret: false, manuel: false,
            boucle: null, debut: 0,

            // Le selfie
            selfie: '', vivacite: '', feuilleSelfie: false, aideSelfie: '', phase: '', sansVivacite: false,
            defis: [], defi: 0, reussis: [], tenue: 0, raf: null,

            get etapes() { return (cfg.sansCompte ? ['vous', 'piece'] : ['vous', 'compte', 'piece']).concat(this.type === 'business' ? ['entreprise'] : [], ['selfie', 'envoi']) },
            get nomEtape() { return this.etapes[this.etape] },
            get pieces() { return this.type ? cfg.pieces[this.type] : [] },
            verso: function () { return this.piece === 'cni' },
            ratio: function () { return this.piece === 'passeport' ? 1.42 : 1.586 },
            nomPiece: function () { var p = this.pieces.find((x) => x.cle === this.piece); return p ? p.nom : '' },
            valeur: function (n) { var el = this.$refs.form.elements[n]; return el ? String(el.value || '').trim() : '' },
            dateLongue: function (v) {
                if (!v) { return '' }
                var p = v.split('-');
                return (+p[2] === 1 ? '1er' : +p[2]) + ' ' + MOIS[+p[1] - 1] + ' ' + p[0];
            },

            /* Le récapitulatif. Les champs du formulaire ne sont pas suivis par
               Alpine : lus à l'affichage, ils restaient vides. On les relève donc
               en arrivant à cette étape. */
            recap: [],
            faireRecap: function () {
                var lignes = [
                    ['Titulaire', (this.valeur('prenom') + ' ' + this.valeur('nom')).trim()],
                    ['Né(e) le', this.dateLongue(this.valeur('date_naissance'))],
                    ['Entreprise', this.valeur('entreprise')],
                    ['Compte', cfg.sansCompte ? '' : (this.comptes[this.type] || '')],
                    ['Pièce', this.nomPiece()],
                    ['Numéro', this.valeur('doc_numero').toUpperCase()],
                    ['Expire le', this.dateLongue(this.valeur('doc_expiration'))],
                ];
                if (this.type === 'business') { lignes.push(['Justificatif', this.apercu.entreprise === 'pdf' ? this.pdf : 'Photo']) }
                // Une ligne sans objet (l'entreprise, le compte dans la fenêtre de l'API) ne s'affiche pas.
                this.recap = cfg.sansCompte ? lignes.filter((l) => l[1]) : lignes;
            },
            photosRecap: function () {
                var l = [{ nom: 'Recto', src: this.apercu.recto }];
                if (this.verso()) { l.push({ nom: 'Verso', src: this.apercu.verso }) }
                l.push({ nom: 'Selfie', src: this.selfie, rond: true });
                if (this.apercu.entreprise && this.apercu.entreprise !== 'pdf') { l.push({ nom: 'Entreprise', src: this.apercu.entreprise }) }
                return l.filter((p) => p.src);
            },

            choisirType: function (t) {
                this.type = t;
                if (!cfg.pieces[t].some((p) => p.cle === this.piece)) { this.choisirPiece('') }
            },
            /* Changer de pièce efface les photos de l'ancienne : un recto de carte
               d'identité ne vaut pas pour un passeport. */
            choisirPiece: function (cle) {
                if (cle === this.piece) { return }
                this.piece = cle;
                ['recto', 'verso'].forEach((face) => {
                    this.apercu[face] = '';
                    var champ = this.$refs['fichier_' + face];
                    if (champ) { champ.value = '' }
                });
            },
            valider: function () {
                this.err = '';
                var e = this.nomEtape;
                if (e === 'vous') {
                    if (['nom', 'prenom', 'date_naissance', 'entreprise'].some((n) => this.$refs.form.elements[n] && !this.valeur(n))) { return this.err = 'Remplissez chaque champ.' }
                    if (this.valeur('date_naissance') > cfg.naissanceMax) { return this.err = 'Il faut avoir au moins ' + cfg.ageMin + ' ans.' }
                }
                if (e === 'compte' && !this.type) { return this.err = 'Choisissez le type de compte.' }
                if (e === 'piece') {
                    if (!this.piece) { return this.err = 'Choisissez votre pièce.' }
                    if (this.valeur('doc_numero').length < 4) { return this.err = 'Indiquez le numéro de la pièce.' }
                    if (!this.valeur('doc_expiration')) { return this.err = 'Indiquez la date d’expiration de la pièce.' }
                    if (this.valeur('doc_expiration') < cfg.expirationMin) { return this.err = 'Votre pièce expire dans moins de 3 mois : utilisez une pièce valable plus longtemps.' }
                    if (!this.apercu.recto) { return this.err = 'Photographiez le recto.' }
                    if (this.verso() && !this.apercu.verso) { return this.err = 'Photographiez aussi le verso.' }
                }
                if (e === 'entreprise' && !this.apercu.entreprise) { return this.err = 'Joignez le document de l’entreprise.' }
                if (e === 'selfie' && !this.selfie) { return this.err = 'Prenez votre selfie.' }
                return true;
            },
            suivant: function () {
                if (this.valider() !== true) { return }
                this.etape++;
                // Le détecteur de visage se télécharge pendant qu'on lit l'étape du selfie.
                if (this.nomEtape === 'selfie') { chargerVisage().catch(function () {}) }
                if (this.nomEtape === 'envoi') { this.faireRecap() }
            },
            precedent: function () { this.err = ''; if (this.etape > 0) { this.etape-- } },

            /* Une photo venue d'un champ fichier (appareil photo natif, ou document d'entreprise). */
            photo: async function (ev, cle) {
                var f = ev.target.files[0];
                if (!f) { return }
                var cible = this.$refs['fichier_' + cle];
                if (f.type === 'application/pdf') {
                    this.apercu[cle] = 'pdf'; this.pdf = f.name;
                } else {
                    var petite = null;
                    try { petite = await reduire(f, 1600) } catch (_) {}
                    f = petite || f;
                    this.apercu[cle] = URL.createObjectURL(f);
                }
                if (cible !== ev.target) { var dt = new DataTransfer(); dt.items.add(f); cible.files = dt.files }
                else if (petite) { var dt2 = new DataTransfer(); dt2.items.add(f); ev.target.files = dt2.files }
            },

            // ------------------------------------------------ la pièce
            /* La prise de vue de la pièce (28 sept. 2026). D'abord « trop lent » (il fallait
               caler la carte au pixel, et le moindre tremblement remettait tout à zéro), puis
               « trop rapide » (la photo partait avant que la carte soit bien là). Désormais :
                - la pièce doit être RECONNUE : ses quatre bords francs, droits et continus
                  (cherchés dans une bande autour de chaque côté du cadre), un rectangle aux
                  proportions de la pièce, qui remplit le cadre (examinerPiece) ;
                - reconnue sans interruption pendant 1,2 s et la mise au point faite (plus rien
                  de plus net depuis 0,5 s) : la photo part, la vue la plus nette de ces instants ;
                - la mise au point continue est demandée à la caméra ; floue trop longtemps :
                  « éloignez un peu le téléphone » (trop près, elle ne se fait pas) ;
                - le déclencheur à la main paraît après 5 s. */
            ouvrirCapture: function (face) {
                if (!navigator.mediaDevices) { this.$refs['secours_' + face].click(); return }
                this.capture = face;
                this.pret = false; this.manuel = false;
                this.remettrePiece();
                prive.sansBordsDepuis = 0; prive.flouDepuis = 0;
                this.aideCapture = 'Placez le ' + face + ' de la pièce dans le cadre';
                // La plus grande définition que la caméra accepte : la photo d'identité
                // n'occupe qu'un coin de la carte, chaque pixel compte.
                navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 3840 }, height: { ideal: 2160 } }, audio: false })
                    .then((flux) => {
                        if (!this.capture) { flux.getTracks().forEach((t) => t.stop()); return }
                        prive.fluxPiece = flux;
                        mettreAuPoint(flux);
                        this.$nextTick(() => {
                            var v = this.$refs.videoPiece;
                            v.srcObject = flux;
                            var lecture = v.play();
                            if (lecture && lecture.catch) { lecture.catch(function () {}) }
                            this.debut = Date.now();
                            this.boucle = setInterval(() => this.analyserPiece(), 90);
                        });
                    })
                    .catch(() => { this.capture = null; this.$refs['secours_' + face].click() });
            },
            fermerCapture: function () {
                clearInterval(this.boucle); this.boucle = null;
                if (prive.fluxPiece) { prive.fluxPiece.getTracks().forEach((t) => t.stop()); prive.fluxPiece = null }
                this.capture = null;
            },
            /* La pièce a quitté le cadre : on recommence à zéro (meilleure vue comprise). */
            remettrePiece: function () {
                prive.meilleurePiece = null; prive.cadreDepuis = 0; prive.cadreTemps = 0; prive.perduDepuis = 0;
                prive.vuA = 0; prive.pic = 0; prive.picA = 0;
            },
            analyserPiece: function () {
                var v = this.$refs.videoPiece;
                if (!v || !v.videoWidth || !this.capture || prive.occupe) { return }
                prive.occupe = true;
                try { this.examinerPiece(v) } finally { prive.occupe = false }
            },
            examinerPiece: function (v) {
                var maintenant = Date.now();
                if (maintenant - this.debut > 5000) { this.manuel = true }

                // Le cadre et 8 % de marge autour (pour y chercher les bords), réduits à 200 px.
                var r = surVideo(v, this.$refs.cadrePiece);
                var W = 200, H = Math.max(40, Math.round(W * r.h / r.w));
                var MX = Math.round(W * 0.08), MY = Math.round(H * 0.08);
                var L = W + 2 * MX, T = H + 2 * MY;
                var cv = prive.cv || (prive.cv = document.createElement('canvas'));
                if (cv.width !== L || cv.height !== T) { cv.width = L; cv.height = T }
                var ctx = cv.getContext('2d', { willReadFrequently: true });
                var ex = MX * r.w / W, ey = MY * r.h / H;
                ctx.drawImage(v, r.x - ex, r.y - ey, r.w + 2 * ex, r.h + 2 * ey, 0, 0, L, T);
                var d = ctx.getImageData(0, 0, L, T).data, g = new Float32Array(L * T);
                for (var i = 0, p = 0; i < g.length; i++, p += 4) { g[i] = 0.299 * d[p] + 0.587 * d[p + 1] + 0.114 * d[p + 2] }

                // Lumière et netteté (variance du laplacien) à l'intérieur du cadre.
                var s = 0, s2 = 0, lum = 0, n = 0;
                for (var y = MY + 2; y < MY + H - 2; y++) {
                    for (var x = MX + 2; x < MX + W - 2; x++) {
                        var k = y * L + x, c = g[k];
                        var lap = 4 * c - g[k - 1] - g[k + 1] - g[k - L] - g[k + L];
                        lum += c; s += lap; s2 += lap * lap; n++;
                    }
                }
                lum /= n;
                var nettete = s2 / n - (s / n) * (s / n);

                // La pièce est-elle RECONNUE ? (28 sept. 2026, le soir : « trop rapide, il faut
                // que ce soit quand il reconnaît bien la carte ».) Ses QUATRE bords doivent être
                // francs, droits et continus, et former un rectangle aux proportions de la
                // pièce, qui remplit le cadre. Chaque côté est coupé en 4 morceaux ; dans chaque
                // morceau, on prend la ligne (ou la colonne) la plus contrastée de la bande de
                // ce côté (8 % dehors, 12 % dedans). Un bord n'est retenu que si les 4 morceaux
                // sont francs et alignés (la pièce peut pencher d'environ 5°) : une ligne
                // d'écriture, un motif de la table ou un reflet ne le sont pas.
                var xa = MX + Math.round(W * 0.1), xb = MX + W - Math.round(W * 0.1);
                var ya = MY + Math.round(H * 0.1), yb = MY + H - Math.round(H * 0.1);
                var bH = Math.round(H * 0.12), bW = Math.round(W * 0.12);
                var cote = function (horizontal, de, a) {
                    var d0 = horizontal ? xa : ya, d1 = horizontal ? xb : yb, ou = [], forces = [];
                    for (var m = 0; m < 4; m++) {
                        var s0 = d0 + Math.floor(m * (d1 - d0) / 4), s1 = d0 + Math.floor((m + 1) * (d1 - d0) / 4);
                        var fort = 0, place = -1;
                        for (var t = Math.max(1, de); t <= Math.min((horizontal ? T : L) - 2, a); t++) {
                            var somme = 0;
                            for (var q = s0; q < s1; q++) {
                                somme += horizontal ? Math.abs(g[(t + 1) * L + q] - g[(t - 1) * L + q]) : Math.abs(g[q * L + t + 1] - g[q * L + t - 1]);
                            }
                            somme /= (s1 - s0);
                            if (somme > fort) { fort = somme; place = t }
                        }
                        ou.push(place); forces.push(fort);
                    }
                    var droit = Math.abs(ou[0] - 2 * ou[1] + ou[2]) <= 2 && Math.abs(ou[1] - 2 * ou[2] + ou[3]) <= 2
                        && Math.abs(ou[3] - ou[0]) <= 0.1 * (d1 - d0);
                    return { ok: droit && Math.min.apply(null, forces) >= 14, ou: (ou[0] + ou[1] + ou[2] + ou[3]) / 4 };
                };
                var haut = cote(true, 1, MY + bH), bas = cote(true, MY + H - bH, T - 2);
                var gauche = cote(false, 1, MX + bW), droite = cote(false, MX + W - bW, L - 2);
                var trouves = [haut, bas, gauche, droite].filter(function (e) { return e.ok }).length;
                var reconnue = false, tropPetite = false, penchee = false;
                if (trouves === 4) {
                    var largeur = droite.ou - gauche.ou, hauteur = bas.ou - haut.ou;
                    var rapport = (largeur / Math.max(1, hauteur)) / (W / H);
                    tropPetite = largeur < W * 0.82;
                    penchee = rapport < 0.88 || rapport > 1.12;
                    reconnue = !tropPetite && !penchee;
                }

                var aide = '';
                if (lum < 55) { aide = 'Trop sombre : approchez-vous de la lumière' }
                else if (lum > 228) { aide = 'Trop de reflet : inclinez un peu la pièce' }
                else if (!reconnue) {
                    if (!prive.sansBordsDepuis) { prive.sansBordsDepuis = maintenant }
                    var attente = maintenant - prive.sansBordsDepuis;
                    aide = tropPetite ? 'Approchez la pièce : elle doit remplir le cadre'
                        : penchee ? 'Tenez la pièce bien à plat, face au téléphone'
                        : attente > 5000 ? 'Posez la pièce à plat, sur un fond plus sombre qu’elle'
                        : attente > 2000 ? 'Les quatre bords de la pièce doivent toucher le cadre'
                        : 'Placez toute la pièce dans le cadre';
                }
                if (reconnue) { prive.sansBordsDepuis = 0 }

                if (aide) {
                    this.pret = false;
                    this.aideCapture = aide;
                    // Une seule vue manquée ne compte pas ; au-delà (0,25 s), on recommence :
                    // la pièce doit être reconnue SANS interruption.
                    if (!prive.perduDepuis) { prive.perduDepuis = maintenant }
                    if (maintenant - prive.perduDepuis > 250) { this.remettrePiece() }
                    return;
                }
                prive.perduDepuis = 0;
                if (!prive.cadreDepuis) { prive.cadreDepuis = maintenant; prive.vuA = maintenant }
                prive.cadreTemps += Math.min(200, maintenant - prive.vuA);
                prive.vuA = maintenant;

                // Tant que la pièce est reconnue, on garde la vue la plus nette (mesurée à
                // 480 px, plus fin que les 200 px du cadrage).
                var fine = netteteZone(v, r.x, r.y, r.w, r.h, 480);
                if (!prive.meilleurePiece || fine > prive.meilleurePiece.score) {
                    prive.meilleurePiece = { score: fine, grossiere: nettete, toile: this.cadrerPiece(this.toileLibre()) };
                }
                if (fine > prive.pic * 1.03) { prive.pic = fine; prive.picA = maintenant }

                // Flou qui dure : la caméra est trop près pour faire la mise au point.
                var flou = prive.meilleurePiece.grossiere < 45;
                if (flou) { if (!prive.flouDepuis) { prive.flouDepuis = maintenant } } else { prive.flouDepuis = 0 }
                this.pret = !flou;
                this.aideCapture = !flou ? 'Pièce reconnue, ne bougez plus…'
                    : (maintenant - prive.flouDepuis > 1200 ? 'Éloignez un peu le téléphone : l’image doit être nette' : 'Ne bougez plus, la caméra fait la mise au point…');
                if (flou) { return }

                // La photo part quand la pièce est reconnue sans interruption depuis 1,2 s et
                // que plus rien n'est plus net depuis 0,5 s (la mise au point est faite) — au
                // plus tard après 3 s de reconnaissance.
                if (prive.cadreTemps >= 1200 && (maintenant - prive.picA >= 500 || prive.cadreTemps >= 3000)) { this.prendrePiece() }
            },
            /* La toile qui n'est pas celle de la meilleure vue : on y dessine la suivante. */
            toileLibre: function () {
                prive.toiles = prive.toiles || [document.createElement('canvas'), document.createElement('canvas')];
                var meilleure = prive.meilleurePiece && prive.meilleurePiece.toile;
                return prive.toiles[0] === meilleure ? prive.toiles[1] : prive.toiles[0];
            },
            /* La pièce telle qu'elle est dans le cadre, avec 12 % de marge : une pièce tenue
               trop près, qui dépasse du cadre, n'est pas coupée (au-delà, elle ne tiendrait
               plus sur l'écran). Jusqu'à 2 000 px. */
            cadrerPiece: function (c) {
                var v = this.$refs.videoPiece;
                var r = surVideo(v, this.$refs.cadrePiece), marge = 0.12;
                var x = Math.max(0, r.x - r.w * marge), y = Math.max(0, r.y - r.h * marge);
                var w = Math.min(v.videoWidth - x, r.w * (1 + 2 * marge)), h = Math.min(v.videoHeight - y, r.h * (1 + 2 * marge));
                var echelle = Math.min(1, 2000 / w);
                c = c || document.createElement('canvas');
                var cw = Math.round(w * echelle), ch = Math.round(h * echelle);
                if (c.width !== cw || c.height !== ch) { c.width = cw; c.height = ch }
                c.getContext('2d').drawImage(v, x, y, w, h, 0, 0, cw, ch);
                return c;
            },
            prendrePiece: function () {
                var v = this.$refs.videoPiece, face = this.capture;
                if (!v || !v.videoWidth || !face) { return }
                // La vue la plus nette retenue, sinon (déclencheur à la main) celle de l'instant.
                var c = prive.meilleurePiece ? prive.meilleurePiece.toile : this.cadrerPiece(null);
                this.remettrePiece();
                this.fermerCapture();
                if (navigator.vibrate) { navigator.vibrate(30) }
                c.toBlob((b) => {
                    if (!b) { return }
                    var f = new File([b], face + '.jpg', { type: 'image/jpeg' });
                    var dt = new DataTransfer(); dt.items.add(f);
                    this.$refs['fichier_' + face].files = dt.files;
                    this.apercu[face] = URL.createObjectURL(f);
                    toast((face === 'recto' ? 'Recto' : 'Verso') + ' photographié', 'ok');
                }, 'image/jpeg', 0.92);
            },

            // ------------------------------------------------ le selfie
            ouvrirSelfie: function () {
                if (!navigator.mediaDevices) { this.$refs.secours_selfie.click(); return }
                // Deux gestes, dans un ordre au hasard : tourner la tête à gauche, à droite.
                this.defis = Math.random() < 0.5 ? ['gauche', 'droite'] : ['droite', 'gauche'];
                this.defi = 0; this.reussis = []; this.tenue = 0; this.phase = 'chargement'; this.sansVivacite = false;
                prive.meilleurSelfie = null;
                this.aideSelfie = 'Ouverture de la caméra…';
                this.feuilleSelfie = true;
                prive.erreurs = 0;
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false })
                    .then((flux) => {
                        if (!this.feuilleSelfie) { flux.getTracks().forEach((t) => t.stop()); return }
                        prive.fluxSelfie = flux;
                        this.$nextTick(() => {
                            var v = this.$refs.videoSelfie;
                            v.srcObject = flux;
                            var lecture = v.play();
                            if (lecture && lecture.catch) { lecture.catch(function () {}) }
                        });
                        // La caméra est là : on guide déjà, le détecteur finit d'arriver.
                        this.aideSelfie = 'Placez votre visage dans l’ovale';
                        // Réseau trop lent pour le détecteur : photo à la main après 20 s.
                        var abandon = setTimeout(() => this.passerSansVivacite(), 20000);
                        chargerVisage().then((det) => {
                            clearTimeout(abandon);
                            if (!this.feuilleSelfie || this.sansVivacite) { return }
                            prive.detecteur = det; this.phase = 'placer';
                            this.analyserVisage();
                        }).catch(() => { clearTimeout(abandon); this.passerSansVivacite() });
                    })
                    .catch(() => { this.feuilleSelfie = false; this.$refs.secours_selfie.click() });
            },
            passerSansVivacite: function () {
                if (this.phase === 'manuel' || !this.feuilleSelfie) { return }
                cancelAnimationFrame(this.raf); this.raf = null;
                this.sansVivacite = true; this.phase = 'manuel';
                this.aideSelfie = 'Placez votre visage dans l’ovale, puis prenez la photo';
            },
            fermerSelfie: function () {
                cancelAnimationFrame(this.raf); this.raf = null;
                if (prive.fluxSelfie) { prive.fluxSelfie.getTracks().forEach((t) => t.stop()); prive.fluxSelfie = null }
                this.feuilleSelfie = false;
            },
            analyserVisage: function () {
                if (!this.feuilleSelfie || !prive.detecteur || this.sansVivacite) { return }
                var v = this.$refs.videoSelfie;
                if (v && v.readyState >= 2 && v.videoWidth) {
                    try {
                        this.vivaciteEtape(prive.detecteur.detectForVideo(v, performance.now()));
                        prive.erreurs = 0;
                    } catch (_) {
                        // Un détecteur qui échoue sans cesse ne doit pas figer l'écran.
                        if (++prive.erreurs > 45) { this.passerSansVivacite(); return }
                    }
                }
                this.raf = requestAnimationFrame(() => this.analyserVisage());
            },
            vivaciteEtape: function (res) {
                var visages = res.faceLandmarks || [];
                if (!visages.length) { this.tenue = 0; this.aideSelfie = 'Placez votre visage dans l’ovale'; return }
                if (visages.length > 1) { this.tenue = 0; this.aideSelfie = 'Une seule personne devant la caméra'; return }

                var lm = visages[0], v = this.$refs.videoSelfie;
                var o = surVideo(v, this.$refs.ovale);
                var ov = { cx: (o.x + o.w / 2) / v.videoWidth, cy: (o.y + o.h / 2) / v.videoHeight, w: o.w / v.videoWidth, h: o.h / v.videoHeight };
                var nez = lm[1], jg = lm[234], jd = lm[454];
                var largeur = Math.abs(jd.x - jg.x);
                var tour = (nez.x - jg.x) / ((jd.x - jg.x) || 1e-6);          // 0,5 de face
                var centre = Math.abs(nez.x - ov.cx) < ov.w * 0.2 && Math.abs(nez.y - ov.cy) < ov.h * 0.2;
                var taille = largeur / ov.w;

                if (this.phase === 'placer') {
                    var aide = !centre ? 'Centrez votre visage dans l’ovale'
                        : taille < 0.5 ? 'Rapprochez-vous'
                        : taille > 1.08 ? 'Reculez un peu'
                        : Math.abs(tour - 0.5) > 0.12 ? 'Regardez droit devant' : '';
                    this.tenue = aide ? 0 : this.tenue + 1;
                    this.aideSelfie = aide || 'Ne bougez plus…';
                    if (this.tenue > 12) { this.phase = 'defis'; this.tenue = 0 }
                    return;
                }
                if (this.phase === 'defis') {
                    var defi = this.defis[this.defi];
                    // Sur l'image de la caméra (non retournée), tourner la tête vers sa
                    // gauche pousse le nez vers la droite de l'image.
                    var reussi = defi === 'gauche' ? tour > 0.72 : tour < 0.28;
                    this.aideSelfie = defi === 'gauche' ? 'Tournez lentement la tête à gauche' : 'Tournez lentement la tête à droite';
                    this.tenue = reussi ? this.tenue + 1 : 0;
                    if (this.tenue > 4) {
                        this.reussis.push(defi); this.defi++; this.tenue = 0;
                        if (this.defi >= this.defis.length) { this.phase = 'face' }
                    }
                    return;
                }
                if (this.phase === 'face') {
                    var deFace = centre && Math.abs(tour - 0.5) < 0.1 && taille >= 0.5;
                    this.tenue = deFace ? this.tenue + 1 : 0;
                    if (!deFace) { this.aideSelfie = 'Revenez de face, dans l’ovale'; return }

                    // De face : on garde la vue où le visage est le plus net (même
                    // mesure que le serveur, visage ramené à 160 px).
                    var x0 = 1, y0 = 1, x1 = 0, y1 = 0;
                    for (var i = 0; i < lm.length; i++) {
                        if (lm[i].x < x0) { x0 = lm[i].x } if (lm[i].x > x1) { x1 = lm[i].x }
                        if (lm[i].y < y0) { y0 = lm[i].y } if (lm[i].y > y1) { y1 = lm[i].y }
                    }
                    var net = netteteZone(v, x0 * v.videoWidth, y0 * v.videoHeight, (x1 - x0) * v.videoWidth, (y1 - y0) * v.videoHeight, 160);
                    if (!prive.meilleurSelfie || net > prive.meilleurSelfie.score) {
                        prive.meilleurSelfie = { score: net, toile: this.imageSelfie() };
                    }
                    // Une demi-seconde de face, et un visage net (au-delà de 3 s, la meilleure vue).
                    var assezNet = prive.meilleurSelfie.score >= 20;
                    this.aideSelfie = assezNet ? 'Parfait, ne bougez plus…' : 'Restez immobile, face à la lumière…';
                    if (this.tenue > 14 && (assezNet || this.tenue > 90)) { this.prendreSelfie(true) }
                }
            },
            /* L'image entière de la caméra, jusqu'à 1 280 px. */
            imageSelfie: function () {
                var v = this.$refs.videoSelfie;
                var s = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight));
                var c = document.createElement('canvas');
                c.width = Math.round(v.videoWidth * s); c.height = Math.round(v.videoHeight * s);
                c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
                return c;
            },
            prendreSelfie: function (vivant) {
                var v = this.$refs.videoSelfie;
                if (!v || !v.videoWidth) { return }
                var c = (vivant && prive.meilleurSelfie) ? prive.meilleurSelfie.toile : this.imageSelfie();
                prive.meilleurSelfie = null;
                this.selfie = c.toDataURL('image/jpeg', 0.92);
                this.vivacite = vivant ? this.reussis.join(',') : 'non';
                this.fermerSelfie();
                toast('Selfie pris', 'ok');
            },
            selfieFichier: async function (ev) {
                var f = ev.target.files[0];
                if (!f) { return }
                var petite = null;
                try { petite = await reduire(f, 1280) } catch (_) {}
                var r = new FileReader();
                r.onload = () => { this.selfie = r.result; this.vivacite = 'non' };
                r.readAsDataURL(petite || f);
            },

            envoyer: function (ev) {
                if (this.valider() !== true) { ev.preventDefault(); return }
                this.envoi = true;
                if (!cfg.ajax) { return }
                // La fenêtre de l'API : envoyé sans quitter la page (elle vit dans une iframe),
                // puis la page suit le verdict (évènement kyc-envoye).
                ev.preventDefault();
                var form = this.$refs.form;
                fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
                    .then((r) => r.json().catch(() => ({})).then((j) => ({ ok: r.ok, j: j })))
                    .then((res) => {
                        if (res.ok) { window.dispatchEvent(new CustomEvent('kyc-envoye', { detail: res.j })); return }
                        var e = res.j.errors ? Object.values(res.j.errors)[0] : null;
                        this.err = (e && e[0]) || res.j.message || 'L’envoi n’a pas abouti. Réessayez.';
                        this.envoi = false;
                    })
                    .catch(() => { this.err = 'Connexion perdue. Réessayez.'; this.envoi = false });
            },
        };
    };
})();
