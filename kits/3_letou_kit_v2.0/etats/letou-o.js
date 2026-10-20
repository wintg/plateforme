/*! letou-o — le « o » de letou, animé. Tout se passe dans le cercle. Aucune dépendance.
 *  <script src="letou-o.js"></script>
 *  <letou-o etat="reflexion" size="64"></letou-o>
 *  document.querySelector('letou-o').etat = 'parle';
 *  document.querySelector('letou-o').niveau = 0.7;   // facultatif : volume de la voix (0 à 1), pour « parle » et « ecoute »
 */
(function () {
  'use strict';
  var TAU = Math.PI * 2, PI = Math.PI;
  var CREAM = '#FFF4E3';
  var BODY = [[255, 199, 100], [242, 144, 47], [213, 92, 11]], GREY = [[222, 214, 204], [184, 174, 163], [140, 130, 120]], RED = [[255, 150, 104], [236, 86, 44], [190, 44, 18]];
  var DOLLAR = typeof Path2D !== 'undefined' ? new Path2D('M264 -140V-8Q164 0 105.5 56.0Q47 112 47 200H197Q197 172 215.0 152.0Q233 132 264 124V299L253 302Q160 324 108.5 383.5Q57 443 57 529Q57 618 112.5 674.0Q168 730 264 738V870H329V739Q427 731 484.0 676.5Q541 622 541 535H391Q391 563 375.0 581.5Q359 600 329 607V438L356 432Q453 410 503.0 352.5Q553 295 553 206Q553 115 492.5 57.0Q432 -1 329 -9V-140ZM329 122Q364 127 383.5 147.0Q403 167 403 199Q403 242 368 268Q351 280 329 286ZM264 454V607Q236 600 221.5 582.0Q207 564 207 535Q207 495 237 470Q249 459 264 454Z') : null;
  function cl(x, a, b) { a = a === undefined ? 0 : a; b = b === undefined ? 1 : b; return Math.min(b, Math.max(a, x)); }
  function seg(t, a, b) { return cl((t - a) / (b - a)); }
  function mix(a, b, p) { return a + (b - a) * p; }
  function ss(p) { return p * p * (3 - 2 * p); }
  function win(t, a, b, ea, eb) { return ss(seg(t, a, a + (ea || 0.12))) * (1 - ss(seg(t, b - (eb || 0.12), b))); }
  function fr(x) { return x - Math.floor(x); }
  function blinkAt(t, times) { var o = 1; for (var i = 0; i < times.length; i++) { var u = t - times[i]; if (u > 0 && u < 0.16) o = Math.min(o, u < 0.06 ? 1 - u / 0.06 : (u - 0.06) / 0.10); } return o; }
  function eye(s, o) { var e = { s: s || 'bar', open: 1, k: 1, dx: 0, dy: 0, r: 0 }; if (o) for (var k in o) e[k] = o[k]; return e; }
  // une pose = ce qu'on dessine DANS le cercle. Le cercle, lui, ne bouge jamais.
  function pose() { return { yaw: 0, pitch: 0, up: 0, rot: 0, dx: 0, gray: 0, red: 0, glow: 0, L: eye(), R: eye(), mouth: null, mid: null, line: null }; }
  function eyes(p, s, o) { p.L = eye(s, o); p.R = eye(s, o); }
  function open(p, v) { p.L.open *= v; p.R.open *= v; }
  // enveloppe de parole synthétique, bouclée sur P secondes (quand on ne fournit pas le niveau réel)
  function voice(t, P, words, syl) {
    var u = t / P, w = fr(words * u), gate = ss(seg(w, 0.0, 0.07)) * (1 - ss(seg(w, 0.74, 0.86)));
    var s = Math.pow(Math.max(0, Math.sin(TAU * syl * u)), 0.7), a = 0.62 + 0.38 * Math.sin(TAU * 2 * u + 1.1);
    return cl(gate * s * a);
  }
  // ======================================================================= les états (le produit)
  var X = {}, ORDER = [];
  function def(name, o) { X[name] = o; ORDER.push(name); }
  def('repos', { groupe: 'etat', label: 'Repos', role: 'letou est là, disponible. L’état par défaut.', P: 5.0, still: 0.6, f: function (t) {
    var p = pose(); open(p, blinkAt(t, [1.35, 3.95])); p.yaw = -0.24 * win(t, 2.05, 2.95, 0.22, 0.22) + 0.16 * win(t, 4.25, 4.75, 0.15, 0.2); p.pitch = -0.04 * win(t, 2.05, 2.95, 0.22, 0.22); return p; } });
  def('salut', { groupe: 'etat', label: 'Salut', role: 'Accueil : la première ouverture, un nouveau message de bienvenue.', P: 3.0, still: 1.0, f: function (t) {
    var p = pose(), on = t > 0.27 && t < 2.57, r = win(t, 0.25, 2.6, 0.2, 0.25); eyes(p, on ? 'caret' : 'bar'); open(p, blinkAt(t, [0.21, 2.51]));
    if (on && t > 1.15 && t < 1.55) { p.R = eye('ncurve'); } p.mouth = { s: 'smile', w: 0.25, k: r }; p.up = 0.08 * r; p.rot = -0.06 * r * Math.sin(TAU * (t - 0.25) / 1.1);
    p.pitch = -0.05 * Math.abs(Math.sin(TAU * (t - 0.25) / 1.1)) * r; return p; } });
  def('ecoute', { groupe: 'etat', label: 'Écoute', role: 'L’utilisateur parle (micro ouvert) : les yeux s’allongent avec sa voix.', P: 3.2, still: 0.9, voix: true, f: function (t, lv) {
    var p = pose(), v = lv === undefined ? voice(t + 0.4, 3.2, 3, 10) : lv; p.L.k = p.R.k = 1.05; p.L.open = p.R.open = 1 + 0.32 * v; open(p, blinkAt(t, [2.55]));
    p.pitch = 0.05 + 0.04 * Math.sin(TAU * t / 1.6); p.rot = 0.06; p.yaw = 0.05; p.inner = { s: 'ripple', ph: t / 1.6, a: v }; return p; } });
  def('reflexion', { groupe: 'etat', label: 'Réflexion', role: 'letou réfléchit : ses yeux se chargent, comme deux barres de progression.', P: 2.4, still: 0.75, f: function (t) {
    var p = pose(); p.pitch = -0.10; p.yaw = 0.12 + 0.03 * Math.sin(TAU * t / 2.4); p.up = 0.02;
    function bar(ph) { var u = fr(t / 1.2 + ph); return { a: ss(seg(u, 0.45, 1.0)), b: ss(seg(u, 0.0, 0.62)) }; }   // a = bas du remplissage, b = haut
    p.L = eye('load', bar(0)); p.R = eye('load', bar(0.5)); return p; } });
  def('recherche', { groupe: 'etat', label: 'Recherche', role: 'letou cherche (sur le web, dans un document) : le regard balaie.', P: 2.4, still: 0.3, f: function (t) {
    var p = pose(), u = t / 2.4; eyes(p, 'round', { k: 0.86 }); var s = Math.sin(TAU * 2 * u); p.yaw = 0.34 * (s > 0 ? Math.pow(s, 0.6) : -Math.pow(-s, 0.6)); p.pitch = 0.02 * Math.cos(TAU * 4 * u); open(p, blinkAt(t, [1.82])); return p; } });
  def('ecrit', { groupe: 'etat', label: 'Écrit', role: 'letou rédige sa réponse : une ligne s’écrit, les yeux suivent le curseur.', P: 3.4, still: 1.7, f: function (t) {
    var p = pose(), w = [0.17, 0.10, 0.22, 0.13], gap = 0.06, x0 = -0.44, tot = 0; for (var i = 0; i < w.length; i++) tot += w[i] + (i ? gap : 0);
    var prog = ss(seg(t, 0.15, 2.45)) * tot, out = ss(seg(t, 2.85, 3.3)), cx = x0 + prog;
    p.pitch = 0.17; p.L.open = p.R.open = 0.78; p.yaw = Math.asin(cl((cx + 0.06) / 0.9, -0.9, 0.9)) * 0.55 * (1 - out) + (-0.2) * out; open(p, blinkAt(t, [2.9]));
    p.line = { x0: x0, w: w, gap: gap, prog: prog, y: 0.50 - 0.16 * out, a: 1 - out, cur: (t > 2.45 && t < 2.85) ? (fr((t - 2.45) / 0.4) < 0.5 ? 1 : 0) : 1 }; return p; } });
  def('parle', { groupe: 'etat', label: 'Parle', role: 'letou répond à voix haute : une bouche apparaît et suit sa voix.', P: 2.8, still: 0.52, voix: true, f: function (t, lv) {
    var p = pose(), v = lv === undefined ? voice(t, 2.8, 3, 9) : lv; open(p, blinkAt(t, [1.9])); p.up = 0.07; p.pitch = -0.02 - 0.03 * v;
    p.mouth = { s: 'talk', o: v }; return p; } });
  def('code', { groupe: 'etat', label: 'Code', role: 'letou écrit du code (sites, intégrations).', P: 3.0, still: 0.4, f: function (t) {
    var p = pose(); p.L = eye('chev', { dx: 0.115, sg: -1 }); p.R = eye('chev', { dx: 0.115, sg: 1 }); p.mid = { s: 'slash', a: 0.55 + 0.45 * (fr(t / 1.0) < 0.6 ? 1 : 0.3) }; p.glow = 0.5 + 0.5 * Math.sin(TAU * t / 1.5); return p; } });
  def('chargement', { groupe: 'etat', label: 'Chargement', role: 'Connexion, envoi, page qui se construit : une attente courte.', P: 1.5, still: 0.25, f: function (t) {
    var p = pose(); p.L.k = 0; p.R.k = 0; p.mid = { s: 'dots', ph: t / 1.5 }; return p; } });
  def('succes', { groupe: 'etat', label: 'Succès', role: 'C’est fait : site publié, paiement reçu, tâche terminée.', P: 2.8, still: 1.1, f: function (t) {
    var p = pose(), on = t > 0.21 && t < 2.51, r = win(t, 0.2, 2.55, 0.15, 0.25); eyes(p, on ? 'caret' : 'bar'); open(p, blinkAt(t, [0.15, 2.45])); p.mouth = { s: 'smile', w: 0.27, k: r }; p.up = 0.09 * r;
    p.pitch = -0.07 * Math.abs(Math.sin(TAU * seg(t, 0.3, 1.5))) * r; return p; } });
  def('erreur', { groupe: 'etat', label: 'Erreur', role: 'Quelque chose a échoué : letou le montre, sans dramatiser.', P: 2.8, still: 1.2, f: function (t) {
    var p = pose(), a = win(t, 0.2, 2.5, 0.1, 0.3); p.red = 0.55 * a; if (t > 0.21 && t < 2.45) { p.L = eye('chev', { sg: 1, k: 0.82 }); p.R = eye('chev', { sg: -1, k: 0.82 }); } open(p, blinkAt(t, [0.15, 2.4]));
    p.mouth = { s: 'wavy', w: 0.20, k: a }; p.up = 0.07 * a; p.dx = 0.06 * Math.sin(TAU * 8 * (t - 0.2)) * win(t, 0.2, 0.8, 0.04, 0.3); return p; } });
  def('incompris', { groupe: 'etat', label: 'Incompris', role: 'letou n’a pas compris : il demande de reformuler.', P: 3.0, still: 1.2, f: function (t) {
    var p = pose(), a = win(t, 0.3, 2.6, 0.25, 0.3); p.rot = 0.16 * a; p.L.open = 1 - 0.42 * a; p.L.dy = 0.05 * a; p.R.k = 1 + 0.06 * a; open(p, blinkAt(t, [1.9])); p.mouth = { s: 'o', w: 0.06, k: a, dx: 0.06 }; p.up = 0.06 * a; return p; } });
  def('attente', { groupe: 'etat', label: 'Attente', role: 'letou attend un message : il regarde vers la zone de saisie.', P: 4.0, still: 0.8, f: function (t) {
    var p = pose(), d = win(t, 0.3, 2.6, 0.35, 0.35); p.pitch = 0.20 * d; p.yaw = -0.10 * d + 0.06 * win(t, 3.0, 3.6, 0.2, 0.2); p.L.open = p.R.open = 1 - 0.15 * d; open(p, blinkAt(t, [1.6, 3.3])); return p; } });
  def('hors-ligne', { groupe: 'etat', label: 'Hors ligne', role: 'letou n’est pas disponible.', P: 4.0, still: 1.0, f: function (t) {
    var p = pose(); p.gray = 1; eyes(p, 'ucurve'); p.pitch = 0.08 + 0.03 * Math.sin(TAU * t / 4); return p; } });
  // ======================================================================= les humeurs (réactions dans les conversations)
  def('content', { groupe: 'humeur', label: 'Content', P: 2.4, still: 0.6, f: function (t) { var p = pose(); eyes(p, 'caret'); p.mouth = { s: 'smile', w: 0.26 }; p.up = 0.08 + 0.03 * Math.abs(Math.sin(TAU * t / 1.2)); p.rot = 0.05 * Math.sin(TAU * t / 2.4); return p; } });
  def('sourire', { groupe: 'humeur', label: 'Sourire', P: 3.0, still: 0.5, f: function (t) { var p = pose(); open(p, blinkAt(t, [1.8])); p.mouth = { s: 'grin', w: 0.27 }; p.up = 0.10; p.rot = 0.03 * Math.sin(TAU * t / 3); return p; } });
  def('clin-doeil', { groupe: 'humeur', label: 'Clin d’œil', P: 2.6, still: 0.85, f: function (t) {
    var p = pose(), w = t > 0.52 && t < 1.27; p.R = eye(w ? 'ncurve' : 'bar'); p.R.open = blinkAt(t, [0.46, 1.21]); p.L.open = blinkAt(t, [2.0]); p.mouth = { s: 'smile', w: 0.23, dx: 0.04 }; p.up = 0.08; p.rot = 0.10 * win(t, 0.45, 1.3, 0.12, 0.2); return p; } });
  def('surpris', { groupe: 'humeur', label: 'Surpris', P: 2.6, still: 0.8, f: function (t) {
    var p = pose(), on = t > 0.21 && t < 2.06, a = win(t, 0.2, 2.05, 0.08, 0.2); eyes(p, on ? 'round' : 'bar', on ? { k: 1.05 } : null); open(p, blinkAt(t, [0.15, 2.0])); p.mouth = { s: 'o', w: 0.10, k: a }; p.up = 0.10 * a; p.pitch = -0.06 * a; return p; } });
  def('triste', { groupe: 'humeur', label: 'Triste', P: 3.4, still: 1.0, f: function (t) {
    var p = pose(); p.L.r = 0.36; p.R.r = -0.36; open(p, 0.86 * blinkAt(t, [2.6])); p.pitch = 0.16; p.mouth = { s: 'frown', w: 0.17 }; p.up = 0.05; p.rot = 0.03 * Math.sin(TAU * t / 3.4); return p; } });
  def('amoureux', { groupe: 'humeur', label: 'Amoureux', P: 2.8, still: 0.2, f: function (t) { var p = pose(), beat = Math.pow(Math.max(0, Math.sin(TAU * t / 0.7)), 2); eyes(p, 'heart', { k: 1 + 0.16 * beat }); p.mouth = { s: 'smile', w: 0.22 }; p.up = 0.09; p.rot = 0.05 * Math.sin(TAU * t / 1.4); return p; } });
  def('argent', { groupe: 'humeur', label: 'Argent', P: 2.8, still: 0.9, f: function (t) { var p = pose(); eyes(p, 'dollar', { k: 1 + 0.12 * Math.max(0, Math.sin(TAU * t / 1.4)) }); p.mouth = { s: 'grin', w: 0.28 }; p.up = 0.10; return p; } });
  def('cool', { groupe: 'humeur', label: 'Cool', P: 3.0, still: 1.2, f: function (t) {
    var p = pose(), d = ss(seg(t, 0.20, 0.55)), u = ss(seg(t, 2.55, 2.85)); p.mid = { s: 'shades', dy: -1.0 * (1 - d) - 1.0 * u, a: cl(d * 3) * (1 - u) }; var h = cl(d) * (1 - u); p.L.k = p.R.k = h > 0.9 ? 0 : 1; open(p, blinkAt(t, [2.92]));
    p.mouth = { s: 'smile', w: 0.20, dx: 0.06, k: h }; p.up = 0.06 * h; p.rot = 0.06 * h; return p; } });
  def('colere', { groupe: 'humeur', label: 'Colère', P: 2.8, still: 1.2, f: function (t) {
    var p = pose(), a = win(t, 0.15, 2.5, 0.3, 0.25); p.red = a; p.L.r = -0.42 * a; p.R.r = 0.42 * a; open(p, 1 - 0.2 * a); p.L.dy = p.R.dy = 0.03 * a; p.mouth = { s: 'frown', w: 0.19, k: a }; p.up = 0.09 * a; p.dx = 0.03 * Math.sin(TAU * 14 * t) * a; return p; } });
  def('gene', { groupe: 'humeur', label: 'Gêné', P: 3.0, still: 0.75, f: function (t) { var p = pose(); eyes(p, 'ncurve'); p.mouth = { s: 'grin', w: 0.28 }; p.up = 0.10; p.dx = 0.012 * Math.sin(TAU * 7 * t); p.rot = 0.05; return p; } });
  def('mdr', { groupe: 'humeur', label: 'Mort de rire', P: 2.4, still: 0.5, f: function (t) {
    var p = pose(); p.L = eye('chev', { sg: 1, k: 0.9 }); p.R = eye('chev', { sg: -1, k: 0.9 }); p.mouth = { s: 'grin', w: 0.34, open: 1.2 }; p.up = 0.12; p.rot = -0.22 + 0.07 * Math.sin(TAU * t / 1.2); p.pitch = -0.04 * Math.abs(Math.sin(TAU * 2.5 * t)); return p; } });
  def('motus', { groupe: 'humeur', label: 'Motus', P: 3.0, still: 1.3, f: function (t) {
    var p = pose(), z = ss(seg(t, 0.25, 0.80)) * (1 - ss(seg(t, 2.65, 2.90))); open(p, blinkAt(t, [1.0])); p.yaw = -0.30 * win(t, 1.25, 1.8, 0.15, 0.15) + 0.30 * win(t, 1.85, 2.45, 0.15, 0.15); p.mouth = { s: 'zip', w: 0.30, open: z }; p.up = 0.10 * seg(z, 0, 0.3); return p; } });
  var ALIAS = { 'neutre': 'repos', 'réflexion': 'reflexion', 'écoute': 'ecoute', 'écrit': 'ecrit', 'succès': 'succes', 'hors ligne': 'hors-ligne' };
  // ======================================================================= dessin (unité = rayon du cercle, centre en 0,0)
  function rgb(c) { return 'rgb(' + Math.round(c[0]) + ',' + Math.round(c[1]) + ',' + Math.round(c[2]) + ')'; }
  function stops(p) { var out = []; for (var i = 0; i < 3; i++) { var c = []; for (var j = 0; j < 3; j++) c.push(mix(mix(BODY[i][j], GREY[i][j], p.gray), RED[i][j], p.red)); out.push(c); } return out; }
  function line(ctx, pts, lw) { ctx.lineWidth = lw; ctx.beginPath(); ctx.moveTo(pts[0], pts[1]); for (var i = 2; i < pts.length; i += 2) ctx.lineTo(pts[i], pts[i + 1]); ctx.stroke(); }
  function cap(ctx, x, y, w, h) { var r = Math.min(w, h) / 2; ctx.beginPath(); ctx.moveTo(x + r, y); ctx.lineTo(x + w - r, y); ctx.arc(x + w - r, y + r, r, -PI / 2, PI / 2); ctx.lineTo(x + r, y + h); ctx.arc(x + r, y + r, r, PI / 2, 3 * PI / 2); ctx.closePath(); }
  function capV(ctx, cx, y0, y1, w) { var r = w / 2; ctx.beginPath(); ctx.arc(cx, y0 + r, r, PI, 0); ctx.arc(cx, y1 - r, r, 0, PI); ctx.closePath(); }
  function heartPath(ctx, s) { ctx.beginPath(); ctx.moveTo(0, s * 0.95); ctx.bezierCurveTo(-s * 1.35, s * 0.05, -s * 0.80, -s * 1.05, 0, -s * 0.38); ctx.bezierCurveTo(s * 0.80, -s * 1.05, s * 1.35, s * 0.05, 0, s * 0.95); ctx.closePath(); }
  function drawEye(ctx, e) {
    var s = e.s;
    if (s === 'bar') line(ctx, [0, -0.2, 0, 0.2], 0.24);
    else if (s === 'load') {                                         // une barre de progression dans l'œil
      ctx.save(); ctx.globalAlpha *= 0.34; capV(ctx, 0, -0.32, 0.32, 0.24); ctx.fill(); ctx.restore();
      ctx.save(); capV(ctx, 0, -0.32, 0.32, 0.24); ctx.clip(); var y1 = 0.32 - 0.64 * e.b, y0 = 0.32 - 0.64 * e.a; if (y0 - y1 > 0.004) ctx.fillRect(-0.2, y1, 0.4, y0 - y1); ctx.restore();
    }
    else if (s === 'caret') { ctx.lineJoin = 'round'; line(ctx, [-0.148, 0.115, 0, -0.115, 0.148, 0.115], 0.195); }
    else if (s === 'chev') { var g = e.sg, w = 0.27, h = 0.25; line(ctx, [-g * w / 2, -h, g * w / 2, 0, -g * w / 2, h], 0.20); }
    else if (s === 'ncurve' || s === 'ucurve') { var d = s === 'ncurve' ? -1 : 1; ctx.lineWidth = 0.18; ctx.beginPath(); ctx.moveTo(-0.17, -0.06 * d); ctx.quadraticCurveTo(0, 0.20 * d, 0.17, -0.06 * d); ctx.stroke(); }
    else if (s === 'round') { ctx.beginPath(); ctx.arc(0, 0, 0.17, 0, TAU); ctx.fill(); }
    else if (s === 'heart') { heartPath(ctx, 0.25); ctx.fill(); }
    else if (s === 'dollar' && DOLLAR) { ctx.save(); ctx.scale(0.00078, -0.00078); ctx.translate(-300, -365); ctx.fill(DOLLAR); ctx.restore(); }
  }
  function drawMouth(ctx, m) {
    var w = m.w, o = m.open === undefined ? 1 : m.open, s = m.s;
    if (s === 'smile' || s === 'frown') { var d = s === 'smile' ? 1 : -1; ctx.lineWidth = 0.115; ctx.beginPath(); ctx.moveTo(-w, -0.05 * d); ctx.quadraticCurveTo(0, 0.20 * d * o, w, -0.05 * d); ctx.stroke(); }
    else if (s === 'talk') {                                            // la bouche qui parle : une capsule qui s'ouvre avec la voix
      var v = cl(m.o), ww = 0.19 + 0.08 * v, hh = 0.08 + 0.30 * v; ctx.beginPath(); ctx.ellipse(0, hh * 0.18, ww, hh / 2, 0, 0, TAU); ctx.fill();
      if (v > 0.25) { ctx.save(); ctx.globalAlpha *= 0.22 * seg(v, 0.25, 0.7); ctx.fillStyle = '#7A2E05'; ctx.beginPath(); ctx.ellipse(0, hh * 0.18 + hh * 0.12, ww * 0.62, hh * 0.24, 0, 0, TAU); ctx.fill(); ctx.restore(); }
    }
    else if (s === 'grin') { ctx.beginPath(); ctx.moveTo(-w, -0.04); ctx.lineTo(w, -0.04); ctx.bezierCurveTo(w, w * 1.25 * o, -w, w * 1.25 * o, -w, -0.04); ctx.closePath(); ctx.lineJoin = 'round'; ctx.lineWidth = 0.07; ctx.fill(); ctx.stroke(); }
    else if (s === 'o') { ctx.beginPath(); ctx.ellipse(0, 0.03, w, w * 1.3 * o, 0, 0, TAU); ctx.fill(); }
    else if (s === 'wavy') { ctx.lineWidth = 0.105; ctx.beginPath(); for (var i = 0; i <= 24; i++) { var x = -w + 2 * w * i / 24; ctx[i ? 'lineTo' : 'moveTo'](x, 0.045 * Math.sin(i / 24 * TAU * 1.5)); } ctx.stroke(); }
    else if (s === 'zip') {
      var x1 = -w + 2 * w * o; if (o > 0.02) { line(ctx, [-w, 0, x1, 0], 0.075); for (var x = -w + 0.05; x < x1 - 0.02; x += 0.085) line(ctx, [x, -0.065, x, 0.065], 0.045); }
      ctx.save(); ctx.translate(x1, 0); ctx.beginPath(); ctx.arc(0, 0, 0.07, 0, TAU); ctx.fill(); line(ctx, [0, 0.04, 0.02, 0.20], 0.085); ctx.restore();
    }
  }
  // dessine une pose ; cx, cy = centre du cercle en px, R = rayon en px
  function drawPose(ctx, p, cx, cy, R, opt) {
    opt = opt || {}; var st = stops(p);
    ctx.save(); ctx.translate(cx, cy); ctx.scale(R, R);
    var g = ctx.createRadialGradient(-0.42, -0.50, 0, -0.42, -0.50, 1.72); g.addColorStop(0, rgb(st[0])); g.addColorStop(0.5, rgb(st[1])); g.addColorStop(1, rgb(st[2]));
    ctx.beginPath(); ctx.arc(0, 0, 1, 0, TAU); ctx.fillStyle = g; ctx.fill();
    ctx.save(); ctx.beginPath(); ctx.arc(0, 0, 1, 0, TAU); ctx.clip();                      // rien ne sort du cercle
    if (p.glow > 0.01) { var gg = ctx.createRadialGradient(0, -0.05, 0, 0, -0.05, 0.95); gg.addColorStop(0, 'rgba(255,215,140,' + (0.42 * p.glow).toFixed(3) + ')'); gg.addColorStop(1, 'rgba(255,215,140,0)'); ctx.fillStyle = gg; ctx.fillRect(-1, -1, 2, 2); }
    if (p.inner && p.inner.s === 'ripple') for (var k = 0; k < 2; k++) {      // la voix entre : deux ondes qui vont du bord vers le centre
      var u = fr(p.inner.ph + k * 0.5), al = (0.08 + 0.30 * p.inner.a) * (1 - u) * cl(u * 6); if (al < 0.005) continue;
      ctx.strokeStyle = 'rgba(255,244,227,' + al.toFixed(3) + ')'; ctx.lineWidth = 0.045; ctx.beginPath(); ctx.arc(0, 0, 0.97 - 0.32 * u, 0, TAU); ctx.stroke(); }
    ctx.rotate(p.rot); ctx.translate(p.dx, 0);
    var RR = 0.9, ey = -0.08 - p.up + RR * Math.sin(p.pitch), cp = Math.cos(p.pitch), base = opt.open === undefined ? 1 : opt.open;
    ctx.strokeStyle = CREAM; ctx.fillStyle = CREAM; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
    [[p.L, -1], [p.R, 1]].forEach(function (q) {
      var e = q[0], sg = q[1]; if (e.k <= 0.01) return; var th0 = Math.asin(Math.min(0.98, (0.34 + e.dx) / RR)), ang = sg * th0 + p.yaw, ws = Math.max(0.4, Math.cos(ang) / Math.cos(th0));
      var op = e.open * base; ctx.save(); ctx.translate(RR * Math.sin(ang), ey + e.dy); ctx.rotate(e.r);
      ctx.scale(ws * e.k, e.k * Math.max(0.10, op) * ((e.s === 'bar' || e.s === 'load') ? cp : 1)); drawEye(ctx, e); ctx.restore();
    });
    var mx = RR * Math.sin(p.yaw);
    if (p.mid && p.mid.s === 'slash') { ctx.save(); ctx.globalAlpha = p.mid.a === undefined ? 1 : p.mid.a; line(ctx, [mx + 0.085, ey - 0.30, mx - 0.085, ey + 0.30], 0.185); ctx.restore(); }
    if (p.mid && p.mid.s === 'dots') for (var i = 0; i < 3; i++) { var b = Math.max(0, Math.sin(TAU * (p.mid.ph - i * 0.16))); ctx.beginPath(); ctx.arc((i - 1) * 0.36, -0.04 - 0.22 * b * b, 0.125, 0, TAU); ctx.fill(); }
    if (p.mid && p.mid.s === 'shades' && p.mid.a > 0.02) {
      ctx.save(); ctx.globalAlpha = p.mid.a; ctx.translate(mx, ey + p.mid.dy + 0.01); ctx.scale(Math.cos(p.yaw), 1); ctx.fillStyle = '#2A1407'; ctx.strokeStyle = '#2A1407';
      [-0.36, 0.36].forEach(function (x) { ctx.beginPath(); ctx.moveTo(x - 0.27, -0.16); ctx.lineTo(x + 0.27, -0.16); ctx.bezierCurveTo(x + 0.29, 0.20, x + 0.10, 0.25, x, 0.25); ctx.bezierCurveTo(x - 0.10, 0.25, x - 0.29, 0.20, x - 0.27, -0.16); ctx.closePath(); ctx.fill(); });
      line(ctx, [-0.62, -0.12, 0.62, -0.12], 0.085); ctx.strokeStyle = 'rgba(255,244,227,.55)'; line(ctx, [-0.50, -0.06, -0.40, 0.08], 0.05); line(ctx, [0.22, -0.06, 0.32, 0.08], 0.05); ctx.restore();
    }
    if (p.mouth && (p.mouth.k === undefined || p.mouth.k > 0.03)) { var mk = p.mouth.k === undefined ? 1 : p.mouth.k; ctx.save(); ctx.translate(mx + (p.mouth.dx || 0), ey + 0.50 + (p.mouth.dy || 0)); ctx.scale(Math.cos(p.yaw) * mk, mk); drawMouth(ctx, p.mouth); ctx.restore(); }
    if (p.line && p.line.a > 0.01) {                                   // la ligne qui s'écrit, et le curseur de la marque
      var L = p.line, x = L.x0, h = 0.085; ctx.save(); ctx.globalAlpha = L.a;
      for (var j = 0; j < L.w.length; j++) { var vis = cl(L.prog - (x - L.x0), 0, L.w[j]); if (vis > 0.01) { cap(ctx, x, L.y - h / 2, Math.max(vis, h), h); ctx.fill(); } x += L.w[j] + L.gap; }
      if (L.cur) { ctx.fillStyle = '#FFE2B0'; cap(ctx, L.x0 + L.prog + 0.035, L.y - h / 2, 0.12, h); ctx.fill(); }
      ctx.restore();
    }
    ctx.restore(); ctx.restore();
  }
  function resolve(n) { n = ALIAS[n] || n; return X[n] ? n : 'repos'; }
  function draw(ctx, name, t, size, opt) { var x = X[resolve(name)], tt = ((t % x.P) + x.P) % x.P, p = x.f(tt, opt && opt.niveau); var R = size / 2 * (opt && opt.marge !== undefined ? 1 - opt.marge : 0.985); drawPose(ctx, p, size / 2, size / 2, R, opt); }
  var api = { draw: draw, etats: ORDER.map(function (n) { var x = X[n]; return { name: n, groupe: x.groupe, label: x.label, role: x.role || '', loop: x.P, still: x.still, voix: !!x.voix }; }) };
  // ======================================================================= <letou-o etat="…" size="64">
  if (typeof window !== 'undefined' && window.customElements && !customElements.get('letou-o')) {
    var Base = HTMLElement;
    var El = function () { return Reflect.construct(Base, [], El); };
    El.prototype = Object.create(Base.prototype); El.prototype.constructor = El; Object.setPrototypeOf(El, Base);
    El.observedAttributes = ['etat', 'size', 'paused', 'niveau'];
    El.prototype.connectedCallback = function () {
      var self = this; if (!this._c) { this._c = document.createElement('canvas'); this._c.style.display = 'block'; this.style.display = this.style.display || 'inline-block'; this.style.lineHeight = '0'; this.appendChild(this._c); this._name = resolve(this.getAttribute('etat')); this._t0 = performance.now(); this._sw = null; }
      this.setAttribute('role', 'img'); this.setAttribute('aria-label', 'letou — ' + X[this._name].label); this._fit(); this._vis = true;
      if ('IntersectionObserver' in window) { this._io = new IntersectionObserver(function (es) { self._vis = es[0].isIntersecting; if (self._vis) self._loop(); }); this._io.observe(this); }
      this._reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches; this._loop();
    };
    El.prototype.disconnectedCallback = function () { cancelAnimationFrame(this._raf); this._raf = 0; if (this._io) this._io.disconnect(); };
    El.prototype.attributeChangedCallback = function (k, a, b) { if (!this._c) return; if (k === 'etat') this._set(resolve(b)); else if (k === 'niveau') this._lv = b === null ? undefined : cl(+b); else { this._fit(); this._frame(performance.now()); } };
    El.prototype._fit = function () { var s = +this.getAttribute('size') || 64, d = Math.min(3, window.devicePixelRatio || 1); this._c.width = this._c.height = Math.round(s * d); this._c.style.width = this._c.style.height = s + 'px'; };
    El.prototype._set = function (n) { if (n === this._name && !this._sw) return; this.setAttribute('aria-label', 'letou — ' + X[n].label); this._sw = { to: n, at: performance.now() }; this._loop(); };
    El.prototype._frame = function (now) {
      var ctx = this._c.getContext('2d'), s = this._c.width, o = 1;
      if (this._sw) { var u = (now - this._sw.at) / 1000; if (u < 0.10) o = 1 - u / 0.10; else { if (this._name !== this._sw.to) { this._name = this._sw.to; this._t0 = this._sw.at + 100; } o = cl((u - 0.10) / 0.14); if (u > 0.24) this._sw = null; } }   // un clignement porte le changement
      var t = this._reduce || this.hasAttribute('paused') ? X[this._name].still : (now - this._t0) / 1000;
      ctx.clearRect(0, 0, s, s); draw(ctx, this._name, Math.max(0, t), s, { open: o, niveau: this._lv });
    };
    El.prototype._loop = function () { var self = this; if (this._raf) return; var step = function (now) { self._raf = 0; if (!self.isConnected) return; self._frame(now); if (self._vis && ((!self._reduce && !self.hasAttribute('paused')) || self._sw)) self._raf = requestAnimationFrame(step); }; this._raf = requestAnimationFrame(step); };
    Object.defineProperty(El.prototype, 'etat', { get: function () { return this._sw ? this._sw.to : this._name; }, set: function (v) { this.setAttribute('etat', v); } });
    Object.defineProperty(El.prototype, 'niveau', { get: function () { return this._lv; }, set: function (v) { this._lv = (v === null || v === undefined) ? undefined : cl(+v); } });
    customElements.define('letou-o', El);
  }
  if (typeof window !== 'undefined') window.LetouO = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})();
