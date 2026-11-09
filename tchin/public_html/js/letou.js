/*
 * Letou, la page de discussion (21 oct. 2026) — resources/views/pages/letou.blade.php.
 * Les discussions (barre latérale), les messages, les pièces jointes (10 photos, 10 PDF, 10 documents par
 * message, sans vidéo), la dictée, les actions à confirmer (bouton ou Tchin PIN / biométrie), les questions
 * à choix, et le mode live (WebRTC, la voix de Letou). Les états de Letou : salut, repos, réflexion, attente, sourire.
 */
(function () {
    'use strict';

    var jeton = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : '' };

    function sansBalises(t) { return String(t || '').replace(/\[[^\]\n]{1,40}\]/g, '').replace(/\s{2,}/g, ' ').trim() }
    /* Le live par Gemini (9 nov. 2026) : un morceau de son en base64, et la réponse d'un outil en JSON si c'en est. */
    function base64(ab) { var u = new Uint8Array(ab), s = ''; for (var i = 0; i < u.length; i += 0x8000) { s += String.fromCharCode.apply(null, u.subarray(i, i + 0x8000)) } return btoa(s) }
    function lireJson(t) { try { var j = JSON.parse(t); return j && typeof j === 'object' ? j : String(t) } catch (_) { return String(t) } }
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
    var ICONES = {
        compte: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
        qr: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 14h2M14 18h2M18 18h2v2"/></svg>',
        rapport: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>',
        lien: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>',
        argent: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 12h14M13 6l6 6-6 6"/></svg>',
        conseil: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.4 1 1.1 1 1.8V16h5v-.3c0-.7.4-1.4 1-1.8A6 6 0 0 0 12 3z"/></svg>',
        code: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m8 7-5 5 5 5M16 7l5 5-5 5"/></svg>',
        loi: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v18M5 7h14M7 7l-3 7a3 3 0 0 0 6 0L7 7M17 7l-3 7a3 3 0 0 0 6 0l-3-7"/></svg>',
    };
    /* Les propositions d'une discussion neuve : 3 au hasard à chaque fois. */
    // Les idées de l'accueil, par thème (3 nov. 2026 : elles suivent tout ce que Letou sait faire).
    var IDEES = [
        { th: 'Liens', g: 'Lien', i: 'lien', t: 'Créer un lien de paiement', q: 'Crée-moi un lien de paiement.' },
        { th: 'Liens', g: 'Envoyer', i: 'lien', t: 'Envoyer un lien à un client par e-mail', q: 'Je veux envoyer un de mes liens de paiement à un client par e-mail.' },
        { th: 'Liens', g: 'Tester', i: 'lien', t: 'Vérifier qu’un lien marche bien', q: 'Teste un de mes liens de paiement pour voir s’il marche.' },
        { th: 'Liens', g: 'Formulaire', i: 'lien', t: 'Créer un formulaire d’inscription payant', q: 'Crée-moi un formulaire d’inscription payant.' },
        { th: 'Liens', g: 'Pause', i: 'lien', t: 'Mettre un lien en pause', q: 'Je veux mettre un de mes liens en pause.' },
        { th: 'Argent', g: 'Rapport', i: 'rapport', t: 'Le point sur mon compte ce mois-ci', q: 'Fais-moi le rapport de mon compte ce mois-ci.' },
        { th: 'Argent', g: 'Code QR', i: 'qr', t: 'Payer quelqu’un avec la photo de son code QR', q: 'Je veux envoyer de l’argent à quelqu’un : je te joins la photo de son code QR.' },
        { th: 'Argent', g: 'Retrait', i: 'argent', t: 'Retirer vers mon Mobile Money', q: 'Je veux retirer de l’argent vers Mobile Money.' },
        { th: 'Argent', g: 'Soldes', i: 'argent', t: 'Déplacer de l’argent entre mes pays', q: 'Je veux déplacer de l’argent entre mes soldes.' },
        { th: 'Argent', g: 'Cashback', i: 'argent', t: 'Mes cartes cashback et mes prélèvements', q: 'Montre-moi mon cashback et mes prélèvements.' },
        { th: 'Compte', g: 'Réglages', i: 'compte', t: 'Voir et changer mes réglages', q: 'Montre-moi mes réglages.' },
        { th: 'Compte', g: 'Notifications', i: 'compte', t: 'Choisir les notifications que je reçois', q: 'Je veux choisir les notifications que je reçois.' },
        { th: 'Compte', g: 'E-mail', i: 'compte', t: 'Changer l’adresse e-mail de mon compte', q: 'Je veux changer l’adresse e-mail de mon compte.' },
        { th: 'Compte', g: 'Entreprise', i: 'compte', t: 'Changer le nom de mon entreprise', q: 'Mon entreprise a changé de nom : je veux mettre à jour mon compte.' },
        { th: 'Compte', g: 'Devise', i: 'compte', t: 'Afficher mes montants en euro ou en dollar', q: 'Je veux changer la devise de mon compte.' },
        { th: 'Développeurs', g: 'Code', i: 'code', t: 'Intégrer Tchin sur mon site', q: 'Comment intégrer le paiement Tchin sur mon site ? Donne-moi un exemple de code.' },
        { th: 'Développeurs', g: 'Clés', i: 'code', t: 'Voir les clés de mon application', q: 'Montre-moi les clés de mon application.' },
        { th: 'Développeurs', g: 'Tests', i: 'code', t: 'Les comptes test pour essayer sans argent', q: 'Donne-moi les comptes test.' },
        { th: 'Développeurs', g: 'MCP', i: 'code', t: 'Brancher Tchin à ChatGPT ou à Claude', q: 'Comment brancher Tchin à ChatGPT ou à Claude avec le serveur MCP ?' },
        { th: 'Développeurs', g: 'Caisse', i: 'code', t: 'Ajouter un écran de paiement par visage', q: 'Je veux ajouter un écran client pour le paiement par visage.' },
        { th: 'Conseils', g: 'Trésorerie', i: 'conseil', t: 'Mieux gérer la trésorerie de ma boutique', q: 'Comment mieux gérer la trésorerie de ma boutique ?' },
        { th: 'Conseils', g: 'Prix', i: 'conseil', t: 'Fixer mes prix pour garder une marge', q: 'Aide-moi à fixer mes prix pour garder une bonne marge.' },
        { th: 'Conseils', g: 'Loi', i: 'loi', t: 'Les règles du Mobile Money dans l’UEMOA', q: 'Quelles sont les règles du Mobile Money et de la monnaie électronique dans l’UEMOA ?' },
        { th: 'Conseils', g: 'Crypto', i: 'loi', t: 'La crypto est-elle légale chez nous ?', q: 'La crypto est-elle légale au Togo, au Bénin et au Burkina Faso ?' },
    ];
    var THEMES = ['Pour vous', 'Liens', 'Argent', 'Compte', 'Développeurs', 'Conseils'];
    // Un compte suspendu : seulement ce que Letou peut encore faire pour lui.
    var IDEES_SUSPENDU = [
        { g: 'Raison', i: 'compte', t: 'Pourquoi mon compte est suspendu ?', q: 'Pourquoi mon compte est suspendu ?' },
        { g: 'Déblocage', i: 'compte', t: 'Demander le déblocage de mon compte', q: 'Je veux demander le déblocage de mon compte. Que dois-je fournir ?' },
        { g: 'Suivi', i: 'compte', t: 'Où en est ma demande ?', q: 'Où en est ma demande de déblocage ?' },
    ];

    /* Les commandes rapides : « / » dans la barre. */
    var COMMANDES = [
        { c: 'rapport', t: 'Rapport de mon compte', q: 'Fais-moi le rapport de mon compte ce mois-ci, avec un graphique.' },
        { c: 'solde', t: 'Mes soldes', q: 'Quels sont mes soldes en ce moment ?' },
        { c: 'lien', t: 'Créer un lien de paiement', q: 'Crée-moi un lien de paiement.' },
        { c: 'formulaire', t: 'Créer un formulaire', q: 'Crée-moi un formulaire de paiement.' },
        { c: 'retrait', t: 'Retirer vers Mobile Money', q: 'Je veux retirer de l’argent vers Mobile Money.' },
        { c: 'envoi', t: 'Envoyer à un Tchin ID', q: 'Je veux envoyer de l’argent à un Tchin ID.' },
        { c: 'deplacer', t: 'Déplacer entre mes soldes', q: 'Je veux déplacer de l’argent entre mes soldes.' },
        { c: 'ventes', t: 'Mes dernières ventes', q: 'Montre-moi mes dernières ventes.' },
        { c: 'excel', t: 'Rapport en Excel', q: 'Prépare-moi le rapport de mes ventes du mois en fichier Excel.' },
        { c: 'pdf', t: 'Rapport en PDF', q: 'Prépare-moi le rapport de mes ventes du mois en PDF.' },
        { c: 'app', t: 'Créer une application API', q: 'Crée-moi une application API.' },
        { c: 'envoyer-lien', t: 'Envoyer un lien à un client', q: 'Je veux envoyer un de mes liens de paiement à un client.' },
        { c: 'tester', t: 'Tester un lien de paiement', q: 'Teste un de mes liens de paiement.' },
        { c: 'qr', t: 'Payer avec un code QR', q: 'Je veux envoyer de l’argent avec la photo d’un code QR Tchin.' },
        { c: 'reglages', t: 'Mes réglages', q: 'Montre-moi mes réglages.' },
        { c: 'cles', t: 'Voir les clés d’une application', q: 'Montre-moi les clés de mon application.' },
        { c: 'test', t: 'Les comptes test', q: 'Donne-moi les comptes test.' },
        { c: 'mcp', t: 'Brancher Tchin à une IA (MCP)', q: 'Comment brancher Tchin à ChatGPT ou à Claude ?' },
        { c: 'ecran', t: 'Ajouter un écran de caisse', q: 'Je veux ajouter un écran client pour le paiement par visage.' },
        { c: 'demande', t: 'Mes demandes à l’équipe', q: 'Où en sont mes demandes à l’équipe ?' },
        { c: 'code', t: 'Code d’intégration', q: 'Donne-moi le code pour intégrer le paiement Tchin sur mon site.' },
        { c: 'tache', t: 'Programmer une tâche', q: 'Je veux programmer une tâche.' },
        { c: 'taches', t: 'Mes tâches programmées', q: '' },
        { c: 'memoire', t: 'Ce que Letou retient', q: '' },
        { c: 'nouvelle', t: 'Nouvelle discussion', q: '' },
    ];

    /* Un graphique en SVG (barres, courbe, camembert), aux couleurs de Tchin. */
    var TEINTES = ['#E67A1E', '#161616', '#A84A08', '#F2A949', '#6E5846'];
    function nombre(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(n) }
    function court(n) { var a = Math.abs(n); return a >= 1e6 ? nombre(n / 1e6) + ' M' : (a >= 1e4 ? nombre(n / 1e3) + ' k' : nombre(n)) }
    function graphiqueSvg(v) {
        var L = 320, H = 180, g = 34, b = 26, h = 10;
        var et = v.etiquettes || [], se = v.series || [];
        var esc = echapper;
        var legende = se.length > 1 || v.forme === 'camembert';
        var svg = '';
        if (v.forme === 'camembert') {
            var vals = (se[0] || { valeurs: [] }).valeurs, tot = vals.reduce((a, x) => a + Math.max(0, x), 0) || 1, ang = -Math.PI / 2, cx = 90, cy = 90, r = 78;
            vals.forEach(function (x, i) {
                var a2 = ang + Math.max(0, x) / tot * Math.PI * 2, gr = a2 - ang > Math.PI ? 1 : 0;
                var p = 'M' + cx + ',' + cy + ' L' + (cx + r * Math.cos(ang)).toFixed(1) + ',' + (cy + r * Math.sin(ang)).toFixed(1) + ' A' + r + ',' + r + ' 0 ' + gr + ' 1 ' + (cx + r * Math.cos(a2)).toFixed(1) + ',' + (cy + r * Math.sin(a2)).toFixed(1) + ' Z';
                svg += vals.length === 1 ? '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="' + TEINTES[0] + '"/>' : '<path d="' + p + '" fill="' + TEINTES[i % TEINTES.length] + '" stroke="#fff" stroke-width="2"/>';
                ang = a2;
            });
            var leg = '';
            et.forEach(function (e, i) { leg += '<div class="lt-leg"><i style="background:' + TEINTES[i % TEINTES.length] + '"></i><span>' + esc(e) + '</span><b>' + court(vals[i] || 0) + (v.unite ? ' ' + esc(v.unite) : '') + ' · ' + Math.round((vals[i] || 0) / tot * 100) + ' %</b></div>' });
            return '<div class="lt-graphe"><p class="lt-graphe-titre">' + esc(v.titre) + '</p><div class="lt-graphe-rond"><svg viewBox="0 0 180 180">' + svg + '</svg><div>' + leg + '</div></div></div>';
        }
        var tout = [].concat.apply([], se.map((s) => s.valeurs)), max = Math.max.apply(null, tout.concat([0])), min = Math.min.apply(null, tout.concat([0]));
        if (max === min) { max = min + 1 }
        var y = (x) => h + (H - h - b) * (1 - (x - min) / (max - min)), n = et.length || 1, pas = (L - g) / n;
        for (var k = 0; k <= 3; k++) {
            var val = min + (max - min) * k / 3, yy = y(val);
            svg += '<line x1="' + g + '" x2="' + L + '" y1="' + yy.toFixed(1) + '" y2="' + yy.toFixed(1) + '" stroke="rgba(22,22,22,.08)"/><text x="' + (g - 4) + '" y="' + (yy + 3).toFixed(1) + '" text-anchor="end" font-size="8" fill="rgba(22,22,22,.45)">' + court(val) + '</text>';
        }
        var saut = Math.ceil(n / 8);
        et.forEach(function (e, i) { if (i % saut === 0) { svg += '<text x="' + (g + pas * i + pas / 2).toFixed(1) + '" y="' + (H - 9) + '" text-anchor="middle" font-size="8" fill="rgba(22,22,22,.55)">' + esc(String(e).slice(0, 10)) + '</text>' } });
        se.forEach(function (s, si) {
            var c = TEINTES[si % TEINTES.length];
            if (v.forme === 'courbe') {
                var pts = s.valeurs.map((x, i) => (g + pas * i + pas / 2).toFixed(1) + ',' + y(x).toFixed(1)).join(' ');
                svg += '<polyline points="' + pts + '" fill="none" stroke="' + c + '" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/>';
                s.valeurs.forEach((x, i) => { svg += '<circle cx="' + (g + pas * i + pas / 2).toFixed(1) + '" cy="' + y(x).toFixed(1) + '" r="2.6" fill="' + c + '"><title>' + esc(et[i] || '') + ' : ' + nombre(x) + '</title></circle>' });
            } else {
                var lb = pas * 0.7 / se.length;
                s.valeurs.forEach(function (x, i) {
                    var x0 = g + pas * i + pas * 0.15 + lb * si, y0 = y(Math.max(0, x)), y1 = y(Math.min(0, x));
                    svg += '<rect x="' + x0.toFixed(1) + '" y="' + y0.toFixed(1) + '" width="' + Math.max(1, lb - 1).toFixed(1) + '" height="' + Math.max(1, y1 - y0).toFixed(1) + '" rx="2" fill="' + c + '"><title>' + esc(et[i] || '') + ' : ' + nombre(x) + '</title></rect>';
                });
            }
        });
        var legs = legende ? '<div class="lt-legendes">' + se.map((s, i) => '<span><i style="background:' + TEINTES[i % TEINTES.length] + '"></i>' + esc(s.nom) + '</span>').join('') + '</div>' : '';
        return '<div class="lt-graphe"><p class="lt-graphe-titre">' + esc(v.titre) + (v.unite ? ' <small>(' + esc(v.unite) + ')</small>' : '') + '</p><svg viewBox="0 0 ' + L + ' ' + H + '">' + svg + '</svg>' + legs + '</div>';
    }
    window.letouGraphique = graphiqueSvg;
    window.letouMarkdown = function (t) { return markdown(t) };

    window.letouPage = function (cfg) {
        return {
            cfg: cfg,
            discussions: cfg.discussions || [],
            d: null, messages: [], charge: false, idees: [], themes: THEMES, theme: 'Pour vous', recherche: '', enLigne: navigator.onLine !== false,
            texte: '', pieces: [], envoi: false, pensee: false, erreur: '',
            panneau: false, feuille: null, cible: null, nomTemp: '',
            pin: '', pinMsg: '', pinPour: null, pinEnvoi: false, pinSecoue: null,
            choix: [], autreTexte: '', code: '', actionEnvoi: false,
            arret: null, outilEnCours: '', lecture: null, memoires: null, taches: null, slashIndex: 0, grand: false, mentions: [], mentionListe: [], mentionIndex: 0, mentionMinuteur: null, refus: null,
            pinChg: { pour: null, etape: 'actuel', actuel: '', nouveau: '', saisie: '', msg: '', envoi: false },
            dictee: { actif: false, envoi: false, debut: 0, duree: 0, barres: [], rec: null, flux: null, morceaux: [], annule: false },
            live: { actif: false, etat: 'connexion', micro: true, niveau: 0, sousTitre: '', carte: null, pin: '', pinMsg: '', envoi: false, pc: null, dc: null, flux: null, audio: null, d: null, routes: null, ferme: false },

            init() {
                this.tirer();
                if (this.cfg.depart) {
                    var x = this.discussions.find((y) => y.id === this.cfg.depart);
                    if (x) { this.ouvrir(x) }
                }
                window.addEventListener('popstate', () => { this.panneau = false; this.feuille = null });
                window.addEventListener('online', () => { this.enLigne = true });
                window.addEventListener('offline', () => { this.enLigne = false });
            },
            tirer() {
                if (this.cfg.suspendu) { this.idees = IDEES_SUSPENDU.map((x) => Object.assign({}, x, { i: ICONES[x.i] })); return }
                var l = this.theme === 'Pour vous' ? IDEES.slice() : IDEES.filter((x) => x.th === this.theme);
                for (var i = l.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = l[i]; l[i] = l[j]; l[j] = t }
                this.idees = l.slice(0, 4).map((x) => Object.assign({}, x, { i: ICONES[x.i] }));
            },
            choisirTheme(g) { this.theme = g; this.tirer() },

            // ---------------------------------------------------------- l'état de Letou (kit Letou v2.0)
            etat() {
                if (!this.cfg.pret || !this.enLigne) { return 'hors-ligne' }
                if (this.dictee.actif) { return 'ecoute' }
                if (this.dictee.envoi || this.enCours()) { return 'chargement' }
                if (this.outilEnCours) { return /graphique|fichier/.test(this.outilEnCours) ? 'code' : (/deleguer/.test(this.outilEnCours) ? 'reflexion' : 'recherche') }
                if (this.pensee) { return this.lit() ? 'recherche' : 'reflexion' }
                if (this.erreur) { return 'erreur' }
                var der = this.messages[this.messages.length - 1];
                if (!der) { return 'salut' }
                if (der.role === 'letou' && (der.tape !== undefined || der.direct)) { return /```/.test(der.texte) ? 'code' : 'ecrit' }
                var c = this.enAttente();
                if (c) { return c.type === 'code' ? 'code' : (c.pin ? 'argent' : 'attente') }
                if (der.role === 'letou' && der.carte && der.carte.type === 'action') {
                    if (der.carte.statut === 'fait') { return /envoyer|retirer|deplacer|retrait/.test(der.carte.outil) ? 'argent' : 'succes' }
                    if (der.carte.statut === 'echoue') { return 'erreur' }
                    if (der.carte.statut === 'annule') { return 'motus' }
                }
                if (der.role === 'letou' && der.humeur) { return der.humeur }
                return der.role === 'moi' ? 'attente' : 'repos';
            },
            /* Letou lit-il des pièces jointes (le dernier message du marchand en a) ? */
            lit() { var m = this.messages[this.messages.length - 1]; return !!(m && m.role === 'moi' && m.pieces && m.pieces.length) },
            iconeEtape(g) {
                return ({
                    pensee: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.4 1 1.1 1 1.8V16h5v-.3c0-.7.4-1.4 1-1.8A6 6 0 0 0 12 3z"/></svg>',
                    outil: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-7"/></svg>',
                    ressource: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2V5zM8 7h6"/></svg>',
                    lecture: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M14 3H6v18h12V7l-4-4zM14 3v4h4"/></svg>',
                    action: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
                })[g] || '';
            },
            libellePensee() {
                var o = this.outilEnCours;
                if (o) { return ({ graphique: 'Letou dessine un graphique…', fichier_rapport: 'Letou prépare le fichier…', memoriser: 'Letou retient…' })[o] || 'Letou consulte votre compte…' }
                return this.lit() ? 'Letou lit vos documents…' : 'Letou réfléchit…';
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
                this.d = null; this.messages = []; this.texte = ''; this.erreur = ''; this.panneau = false; this.tirer();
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
                try { history.replaceState(null, '', location.pathname + '?d=' + (r.discussion.cle || x.cle || '')) } catch (_) {}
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
                var q = this.recherche.trim().toLowerCase();
                this.discussions.filter((x) => !q || String(x.titre).toLowerCase().indexOf(q) >= 0).forEach(function (x) {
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
                if (!r.ok) { this.pinMsg = r.message; this.pin = ''; this.secouer('feuille'); return }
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
            touche_(e) { if (this.toucheMention(e) || this.toucheSlash(e)) { return } if (e.key === 'Enter' && !e.shiftKey && window.matchMedia('(min-width: 768px)').matches) { e.preventDefault(); this.envoyer() } },
            grandir() { var t = this.$refs.saisie; if (!t) { return } t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight, window.innerHeight * 0.3) + 'px' },
            suggestion(t) { this.texte = t; this.envoyer() },
            /* La réponse en direct (21 oct. 2026) : le texte arrive morceau par morceau, les étapes s'ajoutent pendant
               qu'il travaille ; Stop coupe la connexion. Les événements : debut, texte, etape, outil, visuel, fin, erreur. */
            async flux(url, corps, quand) {
                var ctrl = new AbortController();
                this.arret = ctrl;
                var r;
                try {
                    r = await fetch(url + (url.indexOf('?') >= 0 ? '&' : '?') + 'flux=1', { method: 'POST', credentials: 'same-origin', signal: ctrl.signal,
                        headers: { 'Accept': 'text/event-stream', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': jeton(), 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify(corps || {}) });
                } catch (e) { this.arret = null; throw e }
                var type = r.headers.get('content-type') || '';
                if (!r.ok || type.indexOf('event-stream') < 0) {
                    var j = {}; try { j = await r.json() } catch (_) {}
                    this.arret = null;
                    // Le compte vient d'être supprimé : la page part sur l'au revoir.
                    if (r.ok && j.suite) { location.href = j.suite; return new Promise(() => {}) }
                    var err = new Error(j.message || (r.status === 419 ? 'La page a expiré : rechargez-la.' : (r.status === 429 ? 'Trop de demandes : patientez un instant.' : 'Une erreur est survenue. Réessayez.')));
                    err.reponse = j; err.statut = r.status; throw err;
                }
                var lecteur = r.body.getReader(), dec = new TextDecoder(), tampon = '', fin = null;
                try {
                    for (;;) {
                        var x = await lecteur.read();
                        if (x.done) { break }
                        tampon += dec.decode(x.value, { stream: true });
                        var pos;
                        while ((pos = tampon.indexOf('\n\n')) >= 0) {
                            var bloc = tampon.slice(0, pos); tampon = tampon.slice(pos + 2);
                            bloc.split('\n').forEach((l) => {
                                if (l.indexOf('data: ') !== 0) { return }
                                var e; try { e = JSON.parse(l.slice(6)) } catch (_) { return }
                                if (e.t === 'fin') { fin = e }
                                if (e.t === 'erreur') { var er = new Error(e.message); er.serveur = true; throw er }
                                quand(e);
                            });
                        }
                    }
                } finally { this.arret = null }
                if (!fin) { throw new Error('La réponse s’est coupée. Réessayez.') }
                return fin;
            },
            /* Le message de Letou qui s'écrit en direct. */
            nouveauDirect() {
                this.messages.push({ id: 'direct' + Date.now(), role: 'letou', texte: '', etapes: [], visuels: [], pieces: [], carte: null, direct: true, ouvert: true });
                return this.messages[this.messages.length - 1];
            },
            recevoir(m, e) {
                if (e.t === 'texte') {
                    if (e.separateur) { if (m.texte && !/\n\n$/.test(m.texte)) { m.texte += '\n\n' } return }
                    m.texte += e.d; this.pensee = false; this.outilEnCours = ''; this.bas(false);
                } else if (e.t === 'etape') { m.etapes.push({ genre: e.genre, texte: e.texte }); this.bas(false) }
                else if (e.t === 'outil') { this.outilEnCours = e.nom }
                else if (e.t === 'visuel') { m.visuels.push(e.v); this.bas(false) }
            },
            /* La réponse finie remplace celle qui s'écrivait (ses étapes restent dépliées si on les regardait). */
            remplacer(m, final) {
                var i = this.messages.indexOf(m);
                if (!final) { if (i >= 0 && !m.texte) { this.messages.splice(i, 1) } return }
                final.ouvert = false;
                if (i >= 0) { this.messages.splice(i, 1, final) } else { this.messages.push(final) }
                this.bas(true); this.focusAction();
            },
            arreter() {
                if (this.arret) { try { this.arret.abort() } catch (_) {} }
                var m = this.messages[this.messages.length - 1];
                if (m && m.direct) {
                    m.direct = false;
                    if (m.texte.trim()) { m.texte = m.texte.trim() + '\n\n*(Réponse arrêtée)*' } else { this.messages.pop() }
                }
                this.envoi = false; this.pensee = false; this.actionEnvoi = false; this.outilEnCours = '';
            },
            async envoyer() {
                if (!this.peutEnvoyer()) { return }
                var texte = this.texte.trim(), pieces = this.pieces.slice();
                var mentions = this.mentions.filter((m) => texte.indexOf('@' + m.court) >= 0).map((m) => ({ type: m.type, id: m.id }));
                // Le code QR Tchin d'une photo jointe (3 nov. 2026) : lu ici, seul un « nom@tchin » part au serveur.
                try { (await this.lireQr(pieces)).forEach((id) => mentions.push({ type: 'qr', id: id })) } catch (_) {}
                this.texte = ''; this.pieces = []; this.erreur = ''; this.slashIndex = 0; this.mentions = []; this.mentionListe = [];
                this.$nextTick(() => this.grandir());
                var tmp = { id: 'tmp' + Date.now(), role: 'moi', texte: texte, pieces: pieces.map((p) => ({ id: p.id, nom: p.nom, genre: p.genre, url: p.apercu })), carte: null };
                this.messages.push(tmp);
                this.envoi = true; this.pensee = true; this.bas(true);
                await this.lancer(this.cfg.routes.envoyer, { discussion: this.d ? this.d.id : null, texte: texte, pieces: pieces.map((p) => p.id), mentions: mentions }, tmp, texte);
            },
            /* Une réponse en direct : après un message, une régénération ou une modification. */
            async lancer(url, corps, tmp, texteRendu) {
                var direct = null;
                try {
                    var fin = await this.flux(url, corps, (e) => {
                        if (e.t === 'debut') {
                            if (e.discussion) { this.remonter(e.discussion); if (e.discussion.cle) { try { history.replaceState(null, '', location.pathname + '?d=' + e.discussion.cle) } catch (_) {} } }
                            if (e.moi && tmp) { var i = this.messages.indexOf(tmp); if (i >= 0) { this.messages.splice(i, 1, e.moi) } }
                            direct = this.nouveauDirect();
                            return;
                        }
                        if (direct) { this.recevoir(direct, e) }
                    });
                    if (fin.discussion) { this.remonter(fin.discussion) }
                    this.remplacer(direct, fin.letou);
                } catch (e) {
                    if (e.name === 'AbortError') { return }
                    if (direct) { this.remplacer(direct, null) }
                    if (e.reponse && e.reponse.moi && tmp) { var j = this.messages.indexOf(tmp); if (j >= 0) { this.messages.splice(j, 1, e.reponse.moi) } }
                    else if (tmp && !direct) { this.messages = this.messages.filter((m) => m !== tmp); if (texteRendu) { this.texte = texteRendu } }
                    this.erreur = e.message;
                } finally {
                    this.envoi = false; this.pensee = false; this.outilEnCours = '';
                }
            },
            /* Après une action ou une question : Letou reprend, en direct aussi. */
            async reprendre(url, corps, c, avant) {
                var direct = null;
                try {
                    var fin = await this.flux(url, corps, (e) => {
                        if (e.t === 'debut') {
                            if (e.carte) { var i = this.messages.findIndex((m) => m.id === e.carte.id); if (i >= 0) { this.messages.splice(i, 1, e.carte) } }
                            if (e.moi) { this.messages.push(e.moi) }
                            direct = this.nouveauDirect();
                            return;
                        }
                        if (direct) { this.recevoir(direct, e) }
                    });
                    if (fin.discussion) { this.remonter(fin.discussion) }
                    if (fin.carte) { var k = this.messages.findIndex((m) => m.id === fin.carte.id); if (k >= 0) { this.messages.splice(k, 1, fin.carte) } }
                    this.remplacer(direct, fin.letou);
                    return true;
                } catch (e) {
                    if (e.name === 'AbortError') { return true }
                    if (direct) { this.remplacer(direct, null) }
                    this.refus = e.reponse || null;
                    if (e.reponse && e.reponse.pin) { this.pinMsg = e.reponse.message; this.pin = ''; this.secouer('action'); if (avant) { avant() } return false }
                    if (e.statut && avant) { avant() }
                    this.toast(e.message, 'erreur');
                    return false;
                } finally {
                    this.actionEnvoi = false; this.pensee = false; this.outilEnCours = '';
                }
            },

            // ---------------------------------------------------------- régénérer, modifier, avis, écouter
            routeMessage(m, quoi) { return this.cfg.routes.base + '/messages/' + m.id + '/' + quoi },
            dernierLetou() { var m = this.messages[this.messages.length - 1]; return m && m.role === 'letou' && !m.direct && !m.live && typeof m.id === 'number' ? m : null },
            dernierMoi() { for (var i = this.messages.length - 1; i >= 0; i--) { if (this.messages[i].role === 'moi') { return typeof this.messages[i].id === 'number' && !this.messages[i].live ? this.messages[i] : null } } return null },
            async regenerer(m) {
                if (this.envoi || this.mode() !== 'texte' && !(m.carte && m.carte.statut === 'attente')) { return }
                var i = this.messages.indexOf(m);
                if (i >= 0) { this.messages.splice(i, 1) }
                this.envoi = true; this.pensee = true; this.erreur = '';
                await this.lancer(this.routeMessage(m, 'regenerer'), {}, null, '');
            },
            editer(m) { m.brouillon = m.texte; m.edition = true; this.$nextTick(() => { var t = document.querySelector('[data-edition]'); if (t) { t.focus() } }) },
            async validerEdition(m) {
                var t = (m.brouillon || '').trim();
                if (!t || this.envoi) { return }
                m.edition = false;
                var i = this.messages.indexOf(m);
                this.messages.splice(i + 1);
                m.texte = t;
                this.envoi = true; this.pensee = true; this.erreur = '';
                await this.lancer(this.routeMessage(m, 'modifier'), { texte: t }, m, '');
            },
            async noter(m, note) {
                var n = m.avis === note ? 0 : note;
                m.avis = n || null;
                var r = await appel(this.routeMessage(m, 'avis'), { corps: { note: n } });
                if (r.ok && n === 1) { this.toast('Merci : Letou s’en souviendra.', 'ok') }
            },
            ecouter(m) {
                if (this.lecture && this.lecture.id === m.id) { try { this.lecture.audio.pause() } catch (_) {} this.lecture = null; return }
                if (this.lecture) { try { this.lecture.audio.pause() } catch (_) {} }
                var a = new Audio(this.routeMessage(m, 'voix'));
                this.lecture = { id: m.id, audio: a, charge: true };
                a.addEventListener('playing', () => { if (this.lecture && this.lecture.id === m.id) { this.lecture.charge = false } });
                a.addEventListener('ended', () => { this.lecture = null });
                // Aucune voix sur le serveur (9 nov. 2026) : la voix du navigateur prend le relais.
                a.addEventListener('error', () => { this.voixNavigateur(m) });
                a.play().catch((e) => { if (e && e.name === 'NotAllowedError') { this.lecture = null } });
            },
            voixNavigateur(m) {
                var s = window.speechSynthesis;
                if (!s || !window.SpeechSynthesisUtterance) { this.lecture = null; this.toast('La lecture n’est pas disponible pour le moment.', 'erreur'); return }
                var t = String(m.texte || '').replace(/```[\s\S]*?```/g, ' ').replace(/\[(.*?)\]\((.*?)\)/g, '$1').replace(/https?:\/\/\S+/g, 'le lien').replace(/[*_#`>|]/g, '').trim();
                if (!t) { this.lecture = null; return }
                var u = new SpeechSynthesisUtterance(t.slice(0, 4000));
                u.lang = 'fr-FR';
                var v = (s.getVoices() || []).find((x) => /^fr/i.test(x.lang));
                if (v) { u.voice = v }
                this.lecture = { id: m.id, audio: { pause() { s.cancel() } }, charge: false };
                u.onend = () => { if (this.lecture && this.lecture.id === m.id) { this.lecture = null } };
                u.onerror = () => { if (this.lecture && this.lecture.id === m.id) { this.lecture = null } };
                s.cancel();
                s.speak(u);
            },

            // ---------------------------------------------------------- exporter, mémoire, tâches
            lienPdf(x) { return x ? this.cfg.routes.discussions + '/' + x.id + '/pdf' : '#' },
            async ouvrirMemoire() {
                this.panneau = false; this.feuille = 'memoire'; this.memoires = null;
                var r = await appel(this.cfg.routes.memoires);
                this.memoires = r.memoires || [];
            },
            async oublier(x) {
                this.memoires = this.memoires.filter((y) => y.id !== x.id);
                await appel(this.cfg.routes.memoires + '/' + x.id, { methode: 'DELETE' });
            },
            async ouvrirTaches() {
                this.panneau = false; this.feuille = 'taches'; this.taches = null;
                var r = await appel(this.cfg.routes.taches);
                this.taches = r.taches || [];
            },
            async arreterTache(x) {
                this.taches = this.taches.filter((y) => y.numero !== x.numero);
                await appel(this.cfg.routes.taches + '/' + x.numero, { methode: 'DELETE' });
                this.toast('Tâche arrêtée.', 'ok');
            },

            qui() { return 'Letou' },

            // ---------------------------------------------------------- « @ » : un lien, une app, un contact (3 nov. 2026)
            async lireQr(pieces) {
                var images = pieces.filter((p) => p.genre === 'image' && p.apercu).slice(0, 4);
                if (!images.length) { return [] }
                if (!window.jsQR) {
                    await new Promise((ok) => { var s = document.createElement('script'); s.src = '/js/jsQR.js'; s.onload = ok; s.onerror = ok; document.head.appendChild(s) });
                }
                var ids = [];
                for (var p of images) {
                    var img = await new Promise((ok) => { var i = new Image(); i.onload = () => ok(i); i.onerror = () => ok(null); i.src = p.apercu });
                    if (!img || !img.naturalWidth) { continue }
                    var k = Math.min(1, 1400 / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas');
                    c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
                    var g = c.getContext('2d'); g.drawImage(img, 0, 0, c.width, c.height);
                    var t = null;
                    if ('BarcodeDetector' in window) { try { var b = await new BarcodeDetector({ formats: ['qr_code'] }).detect(c); t = b[0] ? b[0].rawValue : null } catch (_) {} }
                    if (!t && window.jsQR) { var d = g.getImageData(0, 0, c.width, c.height), q = window.jsQR(d.data, c.width, c.height, { inversionAttempts: 'attemptBoth' }); t = q ? q.data : null }
                    var m = String(t || '').trim().match(/^@?([a-z0-9._]{3,30})@tchin$/i);
                    if (m && ids.indexOf(m[1].toLowerCase() + '@tchin') < 0) { ids.push(m[1].toLowerCase() + '@tchin') }
                }
                return ids;
            },
            chercherMention() {
                var m = /(?:^|\s)@([^\s@]{0,30})$/.exec(this.texte);
                clearTimeout(this.mentionMinuteur);
                if (!m || !this.cfg.routes.mentions) { this.mentionListe = []; return }
                var q = m[1];
                this.mentionMinuteur = setTimeout(async () => {
                    var r = await appel(this.cfg.routes.mentions + '?q=' + encodeURIComponent(q), { methode: 'GET' });
                    var encore = /(?:^|\s)@([^\s@]{0,30})$/.exec(this.texte);
                    if (!encore || encore[1] !== q) { return }
                    this.mentionListe = (r && r.ok && r.liste) || []; this.mentionIndex = 0;
                }, 140);
            },
            choisirMention(o) {
                this.texte = this.texte.replace(/@([^\s@]{0,30})$/, '@' + o.court + ' ');
                if (!this.mentions.some((m) => m.type === o.type && m.id === o.id)) { this.mentions.push(o) }
                this.mentionListe = [];
                this.$nextTick(() => { this.grandir(); this.$refs.saisie && this.$refs.saisie.focus() });
            },
            toucheMention(e) {
                var l = this.mentionListe;
                if (!l.length) { return false }
                if (e.key === 'ArrowDown') { e.preventDefault(); this.mentionIndex = (this.mentionIndex + 1) % l.length; return true }
                if (e.key === 'ArrowUp') { e.preventDefault(); this.mentionIndex = (this.mentionIndex + l.length - 1) % l.length; return true }
                if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); this.choisirMention(l[Math.min(this.mentionIndex, l.length - 1)]); return true }
                if (e.key === 'Escape') { this.mentionListe = []; return true }
                return false;
            },

            // ---------------------------------------------------------- les commandes rapides (« / »)
            slash() {
                var t = this.texte;
                if (t.charAt(0) !== '/' || /\s/.test(t)) { return [] }
                var q = t.slice(1).toLowerCase();
                return COMMANDES.filter((c) => c.c.indexOf(q) === 0 || (q.length >= 3 && c.t.toLowerCase().indexOf(q) >= 0)).slice(0, 6);
            },
            choisirCommande(c) {
                this.slashIndex = 0;
                if (c.c === 'nouvelle') { this.texte = ''; this.nouvelle(); return }
                if (c.c === 'memoire') { this.texte = ''; this.ouvrirMemoire(); return }
                if (c.c === 'taches') { this.texte = ''; this.ouvrirTaches(); return }
                this.texte = c.q; this.envoyer();
            },
            toucheSlash(e) {
                var l = this.slash();
                if (!l.length) { return false }
                if (e.key === 'ArrowDown') { e.preventDefault(); this.slashIndex = (this.slashIndex + 1) % l.length; return true }
                if (e.key === 'ArrowUp') { e.preventDefault(); this.slashIndex = (this.slashIndex + l.length - 1) % l.length; return true }
                if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); this.choisirCommande(l[Math.min(this.slashIndex, l.length - 1)]); return true }
                if (e.key === 'Escape') { this.texte = ''; return true }
                return false;
            },

            // ---------------------------------------------------------- les graphiques (SVG dessiné ici)
            graphique(v) { return graphiqueSvg(v) },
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
                    if (c.type === 'code' && this.$refs.code) { this.$refs.code.focus() }
                });
            },
            bas(doux) { this.$nextTick(() => { var z = this.$refs.fil; if (z) { z.scrollTo({ top: z.scrollHeight, behavior: doux ? 'smooth' : 'auto' }) } }) },
            copier(t) { try { navigator.clipboard.writeText(t); this.toast('Copié.', 'ok') } catch (_) {} },
            partager(t) { if (navigator.share) { navigator.share({ url: t }).catch(() => {}) } else { this.copier(t) } },

            // ---------------------------------------------------------- les actions et les questions
            /* La clé secrète après le Tchin PIN : demandée une fois au serveur, jamais passée par Letou. */
            async voirCle(c) {
                var r = await appel(this.routeAction(c, 'cle'), { methode: 'GET' });
                if (!r.ok) { this.toast(r.message, 'erreur'); return }
                var m = this.messages.find((x) => x.carte && x.carte.action === c.action);
                (m ? m.carte : c).secret = r.cle;
            },
            /* Changer son Tchin PIN (3 nov. 2026) : le code actuel, puis le nouveau deux fois ; tout part au serveur à la fin. */
            preparerChangement(c) {
                var P = this.pinChg;
                if (P.pour !== c.action) { Object.assign(P, { pour: c.action, etape: c.pinActuel ? 'actuel' : 'nouveau', actuel: '', nouveau: '', saisie: '', msg: '', envoi: false }) }
                return P;
            },
            etapeChangement() {
                var c = this.enAttente(); if (!c) { return '' }
                return ({ actuel: 'Tapez votre Tchin PIN actuel', nouveau: 'Choisissez votre nouveau Tchin PIN', confirmer: 'Tapez le nouveau encore une fois' })[this.preparerChangement(c).etape];
            },
            toucheChangement(k) {
                var c = this.enAttente(); if (!c) { return }
                var P = this.preparerChangement(c);
                if (P.envoi) { return }
                P.saisie = k === 'eff' ? P.saisie.slice(0, -1) : (P.saisie.length < 6 ? P.saisie + k : P.saisie);
                if (P.saisie.length) { P.msg = '' }
                if (P.saisie.length === 6) { this.avancerChangement(c, P.saisie) }
            },
            async avancerChangement(c, v) {
                var P = this.pinChg;
                if (P.etape === 'actuel') { P.actuel = v; P.etape = 'nouveau'; P.saisie = ''; return }
                if (P.etape === 'nouveau') { P.nouveau = v; P.etape = 'confirmer'; P.saisie = ''; return }
                P.envoi = true; this.actionEnvoi = true; this.pensee = true; this.refus = null; this.marquer(c, 'fait'); this.bas(true);
                var ok = await this.reprendre(this.routeAction(c, 'confirmer'), { pin: P.actuel, nouveau: P.nouveau, confirmation: v }, c, () => this.marquer(c, 'attente'));
                P.envoi = false;
                if (!ok) {
                    // Refusé : le code actuel faux → tout recommence ; le nouveau trop facile ou différent → seulement le nouveau.
                    var garder = this.refus && this.refus.etape === 'nouveau' && c.pinActuel;
                    Object.assign(P, { etape: garder || !c.pinActuel ? 'nouveau' : 'actuel', actuel: garder ? P.actuel : '', nouveau: '', saisie: '', msg: this.pinMsg || 'Recommencez.' });
                    this.pinMsg = ''; this.secouer('changement');
                } else { Object.assign(P, { pour: null, actuel: '', nouveau: '', saisie: '' }); this.cfg.pin = true }
            },
            /* Activer la biométrie sur cet appareil : les mêmes routes que Paramètres › Sécurité, puis Letou le vérifie. */
            async creerBiometrie() {
                if (!window.PublicKeyCredential || !navigator.credentials) { throw new Error('Cet appareil ne sait pas vérifier une empreinte ou un visage.') }
                var r = await appel(this.cfg.routes.bioOptions, { corps: {} });
                if (!r.ok || !r.options) { throw new Error(r.message || 'La biométrie n’est pas possible ici.') }
                var o = r.options;
                var c = await navigator.credentials.create({ publicKey: Object.assign({}, o, {
                    challenge: versOctets(o.challenge), user: Object.assign({}, o.user, { id: versOctets(o.user.id) }),
                    excludeCredentials: (o.excludeCredentials || []).map(function (x) { return { type: 'public-key', id: versOctets(x.id) } }),
                }) });
                var e = await appel(this.cfg.routes.bio, { corps: { id: c.id, clientDataJSON: versB64u(c.response.clientDataJSON), attestationObject: versB64u(c.response.attestationObject) } });
                if (!e.ok) { throw new Error(e.message) }
                try { localStorage.setItem('tchin_bio_' + this.cfg.uid, e.id) } catch (_) {}
                this.cfg.biometrie = true;
            },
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
                if (c.outil === 'activer_biometrie') {
                    try { await this.creerBiometrie() } catch (e) {
                        this.actionEnvoi = false;
                        this.toast(e && e.name === 'NotAllowedError' ? 'Empreinte ou visage annulé. Réessayez quand vous voulez.' : ((e && e.message) || 'La biométrie n’a pas marché.'), 'erreur');
                        return;
                    }
                }
                var r = await appel(this.routeAction(c, 'confirmer'), { corps: { pin: pin || '', bio: bio || null } });
                if (!r.ok) {
                    this.actionEnvoi = false; this.pin = '';
                    if (r.pin) { this.pinMsg = r.message; this.secouer('action') } else { this.toast(r.message, 'erreur') }
                    return;
                }
                if (r.suite) { location.href = r.suite; return }
                this.pin = ''; this.pensee = true; this.marquer(c, 'fait'); this.bas(true);
                await this.suite(r);
            },
            /* Confirmer en direct : le Tchin PIN refusé garde le clavier (la carte revient « à confirmer »). */
            async confirmerDirect(c, pin, bio) {
                if (this.actionEnvoi) { return }
                this.actionEnvoi = true; this.pinMsg = ''; this.pensee = true; this.marquer(c, 'fait'); this.bas(true);
                var ok = await this.reprendre(this.routeAction(c, 'confirmer'), { pin: pin || '', bio: bio || null }, c, () => this.marquer(c, 'attente'));
                if (ok) { this.pin = '' }
            },
            // ---------------------------------------------------------- le clavier du Tchin PIN (pages/letou-clavier)
            /* cible : « action » (une action de Letou), « feuille » (ouvrir/verrouiller), « live ». */
            pinDe(c) { return c === 'changement' ? this.pinChg.saisie : (c === 'live' ? this.live.pin : this.pin) },
            msgDe(c) { return c === 'changement' ? this.pinChg.msg : (c === 'live' ? this.live.pinMsg : this.pinMsg) },
            occupeDe(c) { return c === 'changement' ? this.pinChg.envoi : (c === 'live' ? this.live.envoi : (c === 'feuille' ? this.pinEnvoi : this.actionEnvoi)) },
            touche(c, k) {
                if (c === 'changement') { this.toucheChangement(k); return }
                if (this.occupeDe(c)) { return }
                var v = this.pinDe(c);
                v = k === 'eff' ? v.slice(0, -1) : (v.length < 6 ? v + k : v);
                if (c === 'live') { this.live.pin = v; this.live.pinMsg = '' } else { this.pin = v; if (v.length) { this.pinMsg = '' } }
                if (v.length === 6) {
                    if (c === 'action') { this.confirmerDirect(this.enAttente(), v, null) }
                    else if (c === 'feuille') { this.pinValider(v, null) }
                    else { this.confirmerLive(v, null) }
                }
            },
            bioDe(c) { if (c === 'changement') { this.pinChg.msg = 'Tapez vos codes : la biométrie ne change pas le Tchin PIN.'; return } if (c === 'action') { this.bioAction(this.enAttente()) } else if (c === 'feuille') { this.pinBio() } else { this.bioLive() } },
            secouer(c) { this.pinSecoue = c; setTimeout(() => { this.pinSecoue = null }, 450) },
            /* Le clavier de l'ordinateur tape aussi le PIN quand le clavier est à l'écran. */
            clavierPhysique(e) {
                var c = this.feuille === 'pin' ? 'feuille'
                    : (this.live.actif && this.live.carte && this.live.carte.pin ? 'live'
                    : (!this.live.actif && this.mode() === 'action' && this.enAttente() && this.enAttente().pin ? 'action' : null));
                // Le changement de Tchin PIN : les chiffres du clavier physique vont à son clavier, Échap annule.
                if (!this.live.actif && !this.feuille && this.mode() === 'action' && this.enAttente() && this.enAttente().outil === 'changer_tchin_pin' && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    if (/^[0-9]$/.test(e.key)) { e.preventDefault(); this.toucheChangement(e.key) }
                    else if (e.key === 'Backspace') { e.preventDefault(); this.toucheChangement('eff') }
                    else if (e.key === 'Escape' && !this.pinChg.envoi) { e.preventDefault(); this.annuler(this.enAttente()) }
                    return;
                }
                // Une action sans PIN : 1 ou Entrée = oui, 2 ou Échap = non (comme Claude Code).
                if (!c && !this.live.actif && !this.feuille && this.mode() === 'action' && this.enAttente() && !this.enAttente().pin && !this.actionEnvoi && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    if (e.key === '1' || e.key === 'Enter') { e.preventDefault(); this.confirmer(this.enAttente()); return }
                    if (e.key === '2' || e.key === 'Escape') { e.preventDefault(); this.annuler(this.enAttente()); return }
                }
                if (!c || e.ctrlKey || e.metaKey || e.altKey) { return }
                if (/^[0-9]$/.test(e.key)) { e.preventDefault(); this.touche(c, e.key) }
                else if (e.key === 'Backspace') { e.preventDefault(); this.touche(c, 'eff') }
            },
            async pinActionSaisi(c) {
                this.pin = this.pin.replace(/\D/g, '').slice(0, 6);
                if (this.pin.length === 6) { await this.confirmer(c, this.pin, null) }
            },
            async bioAction(c) {
                try {
                    var b = await biometrie(this.routeAction(c, 'defi'));
                    if (!b) { this.pinMsg = 'La biométrie n’est pas activée sur cet appareil. Tapez votre Tchin PIN.'; return }
                    await this.confirmerDirect(c, 'biometrie', b);
                } catch (_) { this.pinMsg = 'Biométrie annulée. Tapez votre Tchin PIN.' }
            },
            async annuler(c) {
                if (this.actionEnvoi) { return }
                this.actionEnvoi = true; this.pensee = true; this.marquer(c, 'annule');
                await this.reprendre(this.routeAction(c, 'annuler'), {}, c, () => this.marquer(c, 'attente'));
            },
            basculer(o) { var i = this.choix.indexOf(o); if (i >= 0) { this.choix.splice(i, 1) } else { this.choix.push(o) } },
            async repondre(c, valeur) {
                valeur = String(valeur || '').trim();
                if (!valeur || this.actionEnvoi) { return }
                this.actionEnvoi = true; this.pensee = true; this.marquer(c, 'fait');
                this.choix = []; this.autreTexte = ''; this.code = '';
                await this.reprendre(this.routeAction(c, 'repondre'), { reponse: valeur }, c, () => this.marquer(c, 'attente'));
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
                    L.d = s.discussion; L.routes = s.routes; L.fournisseur = s.fournisseur || 'openai';
                    // OpenAI ne répond pas : le live passe par Gemini (WebSocket) - 9 nov. 2026.
                    if (L.fournisseur === 'gemini') {
                        if (!this.d) { this.d = s.discussion; this.remonter(s.discussion); this.messages = [] }
                        await this.demarrerGemini(s, flux);
                        return;
                    }
                    // La voix clonée (ElevenLabs) : Letou répond en texte, chaque phrase est lue par notre serveur.
                    Object.assign(L, { eleven: !!s.eleven, brut: '', tampon: '', paquet: '', avant: '', file: [], joue: null, son: null });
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
                    case 'input_audio_buffer.speech_started': L.etat = 'ecoute'; L.sousTitre = ''; if (L.eleven) { this.taireEleven() } break;
                    case 'response.created': L.sousTitre = ''; L.brut = ''; L.tampon = ''; break;
                    case 'response.output_text.delta':
                        if (!L.eleven) { break }
                        L.brut += e.delta || ''; L.sousTitre = sansBalises(L.brut); L.tampon += e.delta || '';
                        this.decouperEleven(false);
                        break;
                    case 'response.output_text.done':
                        if (!L.eleven) { break }
                        this.decouperEleven(true);
                        if (sansBalises(e.text || L.brut)) { this.dire('letou', sansBalises(e.text || L.brut)) }
                        break;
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
            /* La voix clonée : des phrases entières (ou un bout de 220 signes) partent au serveur, jouées l'une après l'autre. */
            decouperEleven(fin) {
                var L = this.live, m;
                var pousser = () => { if (L.paquet.trim()) { this.parlerEleven(L.paquet); L.paquet = '' } };
                while ((m = /^([\s\S]*?[.!?…;:])(\s+|$)/.exec(L.tampon)) && m[1].trim().length > 1) {
                    L.paquet = (L.paquet ? L.paquet + ' ' : '') + m[1].trim(); L.tampon = L.tampon.slice(m[0].length);
                    // La première phrase part seule (il parle vite) ; ensuite des morceaux d'au moins 90 signes.
                    if (L.paquet.length >= 90 || (!L.joue && !L.file.length)) { pousser() }
                }
                if (L.tampon.length > 220) { var k = L.tampon.lastIndexOf(' ', 200); if (k > 40) { L.paquet = (L.paquet ? L.paquet + ' ' : '') + L.tampon.slice(0, k); L.tampon = L.tampon.slice(k + 1); pousser() } }
                if (fin) { L.paquet = ((L.paquet || '') + ' ' + L.tampon).trim(); L.tampon = ''; pousser() }
            },
            parlerEleven(phrase) {
                var L = this.live;
                phrase = phrase.trim();
                if (!sansBalises(phrase) || !L.routes || !L.routes.voix) { return }
                L.file.push({ texte: phrase, p: null, ctrl: null, fini: false });
                this.pomperEleven(); this.jouerEleven();
            },
            /* Au plus deux phrases en route vers ElevenLabs (celle qui joue comprise) ; la suivante part dès qu'une revient. */
            pomperEleven() {
                var L = this.live;
                var enRoute = (L.joue && !L.joue.fini ? 1 : 0) + L.file.filter((x) => x.p && !x.fini).length;
                for (var k = 0; k < L.file.length && enRoute < 2; k++) {
                    var x = L.file[k];
                    if (x.p) { continue }
                    x.ctrl = new AbortController(); enRoute++;
                    x.p = fetch(L.routes.voix, { method: 'POST', credentials: 'same-origin', signal: x.ctrl.signal,
                        headers: { 'Content-Type': 'application/json', 'Accept': 'audio/mpeg', 'X-CSRF-TOKEN': jeton(), 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ texte: x.texte, avant: L.avant }) })
                        .then((r) => r.ok ? r.blob() : null).catch(() => null)
                        .then(((y) => (b) => { y.fini = true; this.pomperEleven(); return b })(x));
                    L.avant = sansBalises(x.texte).slice(-600);
                }
            },
            jouerEleven() {
                var L = this.live;
                if (L.joue || !L.file.length) { return }
                this.pomperEleven();
                var x = L.file.shift(); L.joue = x;
                x.p.then((b) => {
                    if (L.joue !== x || !L.actif) { return }
                    var fini = () => {
                        if (L.son && L.son.src) { try { URL.revokeObjectURL(L.son.src) } catch (_) {} }
                        L.son = null; L.joue = null;
                        if (!L.file.length) { this.microEleven(true); if (!L.carte && L.etat === 'parle') { L.etat = 'ecoute' } }
                        this.jouerEleven();
                    };
                    if (!b || !b.size) { fini(); return }
                    var a = new Audio(URL.createObjectURL(b)); L.son = a; L.etat = 'parle';
                    this.microEleven(false);
                    a.onended = fini; a.onerror = fini;
                    var j = a.play(); if (j && j.catch) { j.catch(fini) }
                });
            },
            /* Pendant que Letou parle, le micro se coupe (sinon il s'entend et s'interrompt) ; il revient à la fin. */
            microEleven(on) { var L = this.live; try { L.flux && L.flux.getAudioTracks().forEach((t) => { t.enabled = on && L.micro }) } catch (_) {} },
            taireEleven() {
                var L = this.live;
                (L.file || []).forEach((x) => { try { x.ctrl && x.ctrl.abort() } catch (_) {} });
                L.file = []; L.tampon = ''; L.paquet = '';
                if (L.son) { try { L.son.pause(); URL.revokeObjectURL(L.son.src) } catch (_) {} L.son = null }
                L.joue = null; this.microEleven(true);
            },
            dire(role, texte) {
                var L = this.live;
                this.messages.push({ id: 'l' + Date.now() + Math.random(), role: role, texte: texte, live: true, pieces: [], carte: null });
                this.bas(true);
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
                var L = this.live;
                if (L.fournisseur === 'gemini') { this.renvoyerGemini(callId, sortie); return }
                this.envoyerLive({ type: 'conversation.item.create', item: { type: 'function_call_output', call_id: callId, output: String(sortie) } });
                this.envoyerLive({ type: 'response.create' });
            },

            // ---------------------------------------------------------- le live par Gemini (9 nov. 2026)
            /*
             * Gemini Live : un WebSocket ouvert avec le jeton éphémère du serveur (consignes et outils sont scellés dedans).
             * Le micro part en PCM 16 bits à 16 kHz (rééchantillonné dans un AudioWorklet), la voix revient en PCM 24 kHz,
             * jouée morceau après morceau. Pendant que Letou parle, le micro n'envoie rien (sinon il s'entend).
             */
            async demarrerGemini(s, flux) {
                var L = this.live;
                if (!window.AudioWorkletNode || !window.WebSocket) { throw new Error('Le mode live n’est pas possible sur ce navigateur.') }
                Object.assign(L, { eleven: false, gem: { pret: false, sources: [], fin: 0, entendu: '', dit: '', lot: null, noms: {} } });
                var AC = window.AudioContext || window.webkitAudioContext;
                var entree = new AC(), sortie = new AC(); L.ctxIn = entree; L.ctxOut = sortie;
                try { await entree.resume(); await sortie.resume() } catch (_) {}
                var an = sortie.createAnalyser(); an.fftSize = 512; an.connect(sortie.destination); L.gem.sortie = an;
                this.niveauGemini();
                var code = "class P extends AudioWorkletProcessor{constructor(){super();this.r=sampleRate/16000;this.t=0;this.o=[]}"
                    + "process(i){var x=i[0]&&i[0][0];if(!x){return true}while(this.t<x.length){var k=Math.floor(this.t),f=this.t-k,b=k+1<x.length?x[k+1]:x[k];this.o.push(x[k]+(b-x[k])*f);this.t+=this.r}"
                    + "this.t-=x.length;if(this.o.length>=1600){var p=new Int16Array(this.o.length);for(var j=0;j<this.o.length;j++){var v=Math.max(-1,Math.min(1,this.o[j]));p[j]=v<0?v*32768:v*32767}"
                    + "this.port.postMessage(p.buffer,[p.buffer]);this.o=[]}return true}}registerProcessor('letou-micro',P)";
                var url = URL.createObjectURL(new Blob([code], { type: 'application/javascript' }));
                await entree.audioWorklet.addModule(url); URL.revokeObjectURL(url);
                var noeud = new AudioWorkletNode(entree, 'letou-micro'), muet = entree.createGain(); muet.gain.value = 0;
                entree.createMediaStreamSource(flux).connect(noeud); noeud.connect(muet); muet.connect(entree.destination);
                L.gem.noeud = noeud;
                noeud.port.onmessage = (e) => {
                    var G = L.gem;
                    if (!G || !G.pret || !L.micro || G.sources.length || L.carte) { return }
                    this.envoyerGemini({ realtimeInput: { audio: { data: base64(e.data), mimeType: 'audio/pcm;rate=16000' } } });
                };
                var ws = new WebSocket(s.ws); L.ws = ws;
                ws.onopen = () => { ws.send(JSON.stringify({ setup: s.setup })) };
                ws.onmessage = async (e) => {
                    try { var t = typeof e.data === 'string' ? e.data : await e.data.text(); await this.evenementGemini(JSON.parse(t)) } catch (_) {}
                };
                ws.onclose = (e) => {
                    if (L.ferme) { return }
                    this.toast(/credit|quota|billing/i.test((e && e.reason) || '') ? 'Le mode live n’est pas disponible pour le moment.' : 'Le live s’est coupé.', 'erreur');
                    this.couperLive();
                };
            },
            envoyerGemini(o) { try { if (this.live.ws && this.live.ws.readyState === 1) { this.live.ws.send(JSON.stringify(o)) } } catch (_) {} },
            async evenementGemini(m) {
                var L = this.live, G = L.gem;
                if (!G) { return }
                if (m.setupComplete) {
                    G.pret = true; L.etat = 'ecoute';
                    this.envoyerGemini({ clientContent: { turns: [{ role: 'user', parts: [{ text: '(Le marchand vient d’ouvrir le live : salue-le en une phrase.)' }] }], turnComplete: true } });
                    return;
                }
                var c = m.serverContent;
                if (c) {
                    if (c.inputTranscription && c.inputTranscription.text) { G.entendu += c.inputTranscription.text; L.etat = 'reflexion' }
                    if (c.interrupted) { this.taireGemini() }
                    if (c.modelTurn && c.modelTurn.parts) {
                        this.ecritMoi();
                        c.modelTurn.parts.forEach((p) => { if (p.inlineData && p.inlineData.data) { this.jouerGemini(p.inlineData.data, p.inlineData.mimeType) } });
                    }
                    if (c.outputTranscription && c.outputTranscription.text) { G.dit += c.outputTranscription.text; L.sousTitre = G.dit }
                    if (c.turnComplete) {
                        this.ecritMoi();
                        if (G.dit.trim()) { this.dire('letou', G.dit.trim()) }
                        G.dit = '';
                    }
                }
                if (m.toolCall && m.toolCall.functionCalls) {
                    this.ecritMoi();
                    G.lot = { appels: m.toolCall.functionCalls, i: 0, reponses: [] };
                    await this.appelsGemini();
                }
                if (m.toolCallCancellation && L.carte && (m.toolCallCancellation.ids || []).indexOf(L.carte.call_id) >= 0) { L.carte = null; L.etat = 'ecoute'; G.lot = null }
            },
            /* Ce que le marchand a dit, écrit dans la discussion une fois sa phrase finie. */
            ecritMoi() { var G = this.live.gem; if (G && G.entendu.trim()) { this.dire('moi', G.entendu.trim()); G.entendu = '' } },
            /* Les outils demandés : lus l'un après l'autre ; une action attend la confirmation à l'écran, puis la suite reprend. */
            async appelsGemini() {
                var L = this.live, lot = L.gem && L.gem.lot;
                if (!lot) { return }
                while (lot.i < lot.appels.length) {
                    var fc = lot.appels[lot.i];
                    L.gem.noms[fc.id] = fc.name; L.etat = 'reflexion';
                    var r = await appel(L.routes.outil, { corps: { nom: fc.name, arguments: JSON.stringify(fc.args || {}), call_id: fc.id } });
                    if (r.ok && r.attente) { L.carte = r.carte; L.etat = 'attente'; L.pin = ''; L.pinMsg = ''; return }
                    lot.reponses.push({ id: fc.id, name: fc.name, response: { resultat: lireJson(r.ok ? r.sortie : JSON.stringify({ erreur: r.message })) } });
                    lot.i++;
                }
                this.envoyerGemini({ toolResponse: { functionResponses: lot.reponses } });
                L.gem.lot = null;
            },
            renvoyerGemini(callId, sortie) {
                var L = this.live, G = L.gem, lot = G && G.lot;
                if (!G) { return }
                if (lot && lot.appels[lot.i] && lot.appels[lot.i].id === callId) {
                    lot.reponses.push({ id: callId, name: lot.appels[lot.i].name, response: { resultat: lireJson(sortie) } });
                    lot.i++;
                    this.appelsGemini();
                    return;
                }
                this.envoyerGemini({ toolResponse: { functionResponses: [{ id: callId, name: G.noms[callId] || 'outil', response: { resultat: lireJson(sortie) } }] } });
            },
            jouerGemini(b64, mime) {
                var L = this.live, G = L.gem, ctx = L.ctxOut;
                if (!ctx || !G) { return }
                var bin = atob(b64), n = bin.length >> 1, taux = /rate=(\d+)/.exec(mime || '');
                var tampon = ctx.createBuffer(1, Math.max(1, n), taux ? +taux[1] : 24000), d = tampon.getChannelData(0);
                for (var i = 0; i < n; i++) { var v = bin.charCodeAt(2 * i) | (bin.charCodeAt(2 * i + 1) << 8); d[i] = (v >= 32768 ? v - 65536 : v) / 32768 }
                var src = ctx.createBufferSource(); src.buffer = tampon; src.connect(G.sortie);
                var t = Math.max(ctx.currentTime + 0.04, G.fin); src.start(t); G.fin = t + tampon.duration;
                G.sources.push(src); L.etat = 'parle';
                src.onended = () => {
                    G.sources = G.sources.filter((x) => x !== src);
                    if (!G.sources.length && L.etat === 'parle' && !L.carte) { L.etat = 'ecoute' }
                };
            },
            taireGemini() { var G = this.live.gem; if (!G) { return } G.sources.forEach((x) => { try { x.stop() } catch (_) {} }); G.sources = []; G.fin = 0 },
            niveauGemini() {
                var L = this.live, an = L.gem.sortie, tab = new Uint8Array(an.frequencyBinCount);
                var boucle = () => {
                    if (!L.actif || !L.gem) { return }
                    an.getByteTimeDomainData(tab);
                    var m = 0; for (var i = 0; i < tab.length; i++) { m = Math.max(m, Math.abs(tab[i] - 128)) }
                    L.niveau = L.niveau * 0.7 + Math.min(1, m / 50) * 0.3;
                    requestAnimationFrame(boucle);
                };
                requestAnimationFrame(boucle);
            },
            async confirmerLive(pin, bio) {
                var L = this.live, c = L.carte;
                if (!c || L.envoi) { return }
                L.envoi = true; L.pinMsg = '';
                var r = await appel(this.routeAction(c, 'confirmer'), { corps: { pin: pin || '', bio: bio || null } });
                L.envoi = false;
                if (!r.ok) { L.pin = ''; if (r.pin) { L.pinMsg = r.message; this.secouer('live') } else { this.toast(r.message, 'erreur') } return }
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
                try { this.taireEleven() } catch (_) {}
                try { this.taireGemini() } catch (_) {}
                try { L.ws && L.ws.close() } catch (_) {}
                try { L.ctxIn && L.ctxIn.close() } catch (_) {}
                try { L.ctxOut && L.ctxOut.close() } catch (_) {}
                L.ws = null; L.ctxIn = null; L.ctxOut = null; L.gem = null;
                try { L.dc && L.dc.close() } catch (_) {}
                try { L.pc && L.pc.close() } catch (_) {}
                try { L.flux && L.flux.getTracks().forEach((t) => t.stop()) } catch (_) {}
                try { if (L.audio) { L.audio.srcObject = null } } catch (_) {}
                L.pc = null; L.dc = null; L.flux = null;
                this.bas(false);
            },
            etatLive() { return { connexion: 'chargement', ecoute: this.live.micro ? 'ecoute' : 'motus', reflexion: 'reflexion', parle: 'parle', attente: this.live.carte && this.live.carte.pin ? 'argent' : 'attente' }[this.live.etat] || 'repos' },
            libelleLive() { return { connexion: 'Connexion…', ecoute: this.live.micro ? 'Je vous écoute' : 'Micro coupé', reflexion: 'Letou réfléchit…', parle: 'Letou parle', attente: 'À vous de confirmer' }[this.live.etat] || '' },

            toast(t, g) { if (window.toast) { window.toast(t, g) } },
        };
    };
})();
