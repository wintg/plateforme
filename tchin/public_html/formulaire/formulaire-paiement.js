/*
 * Tchin - le formulaire d'un lien de paiement (19 oct. 2026), repris de form.wintg.group :
 * à la fin, « Payer » garde les réponses (POST /pay/{lien}/reponses, fichiers déjà envoyés)
 * puis ouvre la feuille de paiement (événement « formulaire-pret » vers la page Alpine).
 *
 * D'origine : Wintg - un formulaire sur form.wintg.group.
 * Une section à la fois, la logique « afficher si… » (la même qu'au serveur, App\Support\Questions),
 * la vérification avant de passer à la suite, et l'envoi sans recharger la page.
 */
(function () {
    'use strict';
    var form = document.querySelector('[data-formulaire]');
    if (!form) return;
    var structure = JSON.parse(form.querySelector('[data-structure]').textContent);
    var debut = Date.now();
    var parId = {};
    structure.sections.forEach(function (s) { s.questions.forEach(function (q) { parId[q.id] = q; }); });
    var NUMERIQUES = ['echelle', 'etoiles', 'satisfaction', 'nps', 'curseur', 'nombre'];
    var sectionsEl = [].slice.call(form.querySelectorAll('[data-section]'));
    var courante = 0;

    // ------------------------------------------------------------------ lire une réponse dans la page
    function bloc(id) { return form.querySelector('[data-question="' + id + '"]'); }
    function valeur(id) {
        var q = parId[id], b = bloc(id);
        if (!q || !b) return null;
        var coche = function () { var x = b.querySelector('input[name="r[' + id + ']"]:checked'); return x ? x.value : null; };
        switch (q.type) {
            case 'choix': var v = coche(); if (v === 'autre') { var a = b.querySelector('.option__autre').value.trim(); return a ? 'autre:' + a : null; } return v;
            case 'ouinon': case 'echelle': case 'nps': case 'etoiles': case 'satisfaction': var n = coche(); return n === null ? null : (q.type === 'ouinon' ? n : +n);
            case 'cases':
                var l = [].slice.call(b.querySelectorAll('input[type=checkbox]:checked')).map(function (x) { return x.value; });
                var i = l.indexOf('autre'); if (i >= 0) { var t = b.querySelector('.option__autre').value.trim(); l.splice(i, 1); if (t) l.push('autre:' + t); }
                return l;
            case 'liste': case 'date': case 'heure': var h = b.querySelector('input[type=hidden]').value; return h || null;
            case 'curseur': var c = b.querySelector('input[type=hidden]').value; return c === '' ? null : +c;
            case 'grille': case 'grille_cases':
                var r = {};
                b.querySelectorAll('[data-ligne]').forEach(function (li) {
                    var x = [].slice.call(li.querySelectorAll('input:checked')).map(function (y) { return y.value; });
                    if (x.length) r[li.dataset.ligne] = q.type === 'grille' ? x[0] : x;
                });
                return Object.keys(r).length ? r : null;
            case 'classement': return b.dataset.classe === '1' ? [].slice.call(b.querySelectorAll('[data-valeur]')).map(function (x) { return x.dataset.valeur; }) : null;
            case 'fichier': var f = b.querySelector('input[type=file]'); return f.files && f.files[0] ? f.files[0] : null;
            case 'texte': return null;
            default:
                var champ = b.querySelector('input[type=text], input[type=email], textarea');
                var s = champ ? champ.value.trim() : '';
                if (q.type === 'nombre') return s === '' ? null : s.replace(',', '.');
                return s || null;
        }
    }
    function vide(v) { return v === null || v === undefined || v === '' || (Array.isArray(v) && !v.length) || (typeof v === 'object' && !(v instanceof File) && !Array.isArray(v) && !Object.keys(v).length); }

    // ------------------------------------------------------------------ la logique
    function regle(q, op, attendu, v) {
        var estVide = vide(v);
        if (op === 'repondu') return !estVide;
        if (op === 'vide') return estVide;
        if (estVide || !q) return op === 'nest_pas' || op === 'ne_contient_pas';
        if (NUMERIQUES.indexOf(q.type) >= 0) {
            var n = parseFloat(v), a = parseFloat(String(attendu).replace(',', '.'));
            return { est: n === a, nest_pas: n !== a, sup: n > a, inf: n < a }[op] || false;
        }
        if (Array.isArray(v)) {
            var ids = v.map(function (x) { return String(x).indexOf('autre:') === 0 ? 'autre' : String(x); });
            var dedans = ids.indexOf(String(attendu)) >= 0;
            return (op === 'est' || op === 'contient') ? dedans : ((op === 'nest_pas' || op === 'ne_contient_pas') ? !dedans : false);
        }
        var s = String(v);
        if ((q.type === 'choix' || q.type === 'liste') && s.indexOf('autre:') === 0) s = 'autre';
        var egal = s.trim().toLowerCase() === String(attendu).trim().toLowerCase();
        var contient = attendu !== '' && s.toLowerCase().indexOf(String(attendu).toLowerCase()) >= 0;
        return { est: egal, nest_pas: !egal, contient: contient, ne_contient_pas: !contient, sup: parseFloat(s) > parseFloat(attendu), inf: parseFloat(s) < parseFloat(attendu) }[op] || false;
    }
    function condition(c, vis) {
        if (!c || !c.regles || !c.regles.length) return true;
        var res = c.regles.map(function (r) { var q = parId[r.question]; var v = q && vis[q.id] ? valeur(q.id) : null; return regle(q, r.op, r.valeur, v); });
        return c.mode === 'un' ? res.indexOf(true) >= 0 : res.indexOf(false) < 0;
    }
    function visibles() {
        var vis = {};
        structure.sections.forEach(function (s) {
            var sv = condition(s.condition, vis);
            if (sv) vis[s.id] = true;
            s.questions.forEach(function (q) { if (sv && condition(q.condition, vis)) vis[q.id] = true; });
        });
        return vis;
    }
    function appliquer() {
        var vis = visibles();
        structure.sections.forEach(function (s) { s.questions.forEach(function (q) { var b = bloc(q.id); if (b) b.classList.toggle('est-cache', !vis[q.id]); }); });
        // Les boutons : « Envoyer » sur la dernière section visible.
        var ordre = sectionsVisibles(vis);
        var derniere = ordre[ordre.length - 1] === courante;
        var el = sectionsEl[courante];
        el.querySelector('[data-suivant]').hidden = derniere;
        el.querySelector('[data-envoyer]').hidden = !derniere;
        el.querySelector('[data-precedent]').hidden = ordre.indexOf(courante) <= 0;
        // Les numéros suivent les questions visibles ; l'avancement compte les réponses données.
        var n = 0, faites = 0;
        structure.sections.forEach(function (s) {
            s.questions.forEach(function (q) {
                if (q.type === 'texte') return;
                var b = bloc(q.id); if (!b) return;
                var num = b.querySelector('[data-num]');
                if (vis[q.id]) { n++; if (num) num.textContent = (n < 10 ? '0' : '') + n; if (!vide(valeur(q.id))) faites++; }
            });
        });
        var r = document.querySelector('[data-repondu]');
        if (r) {
            r.textContent = faites;
            document.querySelector('[data-a-repondre]').textContent = n;
            document.querySelector('[data-avancement]').style.width = (n ? Math.round(faites / n * 100) : 0) + '%';
        }
        var partie = document.querySelector('[data-progression-texte]');
        if (partie) partie.textContent = 'Partie ' + (ordre.indexOf(courante) + 1) + ' sur ' + ordre.length;
        return vis;
    }
    function sectionsVisibles(vis) { var l = []; structure.sections.forEach(function (s, i) { if (vis[s.id]) l.push(i); }); return l; }

    // ------------------------------------------------------------------ vérifier une section
    function erreur(b, texte) {
        var e = b.querySelector('.question__erreur');
        b.classList.toggle('a-erreur', !!texte);
        if (e) { e.textContent = texte || ''; e.hidden = !texte; }
    }
    function verifierSection(i) {
        var vis = visibles(), premiere = null;
        sectionsEl[i].querySelectorAll('[data-question]').forEach(function (b) {
            var id = b.dataset.question, q = parId[id], texte = '';
            if (id === 'adresse') {
                var a = b.querySelector('input').value.trim();
                texte = !a ? 'Indiquez votre adresse e-mail.' : (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(a) ? '' : 'Cette adresse e-mail n’est pas valide.');
            } else if (q && vis[id] && q.type !== 'texte') {
                var v = valeur(id);
                if (vide(v)) { if (q.obligatoire) texte = 'Cette question est obligatoire.'; }
                else if (q.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) texte = 'Cette adresse e-mail n’est pas valide.';
                else if (q.type === 'telephone' && !/^\+?[0-9 ().-]{6,20}$/.test(v)) texte = 'Ce numéro de téléphone n’est pas valide.';
                else if (q.type === 'nombre' && isNaN(+v)) texte = 'Écrivez un nombre.';
                else if (q.type === 'nombre' && q.min != null && +v < q.min) texte = 'Le nombre doit être au moins ' + q.min + '.';
                else if (q.type === 'nombre' && q.max != null && +v > q.max) texte = 'Le nombre doit être au plus ' + q.max + '.';
                else if (q.type === 'cases' && q.min_choix && v.length < q.min_choix) texte = 'Cochez au moins ' + q.min_choix + ' réponses.';
                else if (q.type === 'cases' && q.max_choix && v.length > q.max_choix) texte = 'Cochez au plus ' + q.max_choix + ' réponses.';
                else if ((q.type === 'grille' || q.type === 'grille_cases') && q.obligatoire && Object.keys(v).length < q.lignes.length) texte = 'Répondez à chaque ligne.';
                else if (q.type === 'fichier' && v.size > 10 * 1024 * 1024) texte = 'Le fichier dépasse 10 Mo.';
            }
            erreur(b, texte);
            if (texte && !premiere) premiere = b;
        });
        if (premiere) { premiere.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
        return !premiere;
    }

    // ------------------------------------------------------------------ naviguer
    function aller(i) {
        sectionsEl[courante].hidden = true;
        courante = i;
        sectionsEl[i].hidden = false;
        appliquer();
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    form.addEventListener('click', function (e) {
        var vis = visibles(), ordre = sectionsVisibles(vis), pos = ordre.indexOf(courante);
        if (e.target.closest('[data-suivant]')) { if (verifierSection(courante) && ordre[pos + 1] !== undefined) aller(ordre[pos + 1]); }
        if (e.target.closest('[data-precedent]') && pos > 0) aller(ordre[pos - 1]);
    });

    // ------------------------------------------------------------------ envoyer
    var erreurGenerale = form.querySelector('[data-erreur-generale]');
    var jeton = form.dataset.jeton || '';
    function csrf() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ((document.querySelector('input[name=_token]') || {}).value || ''); }
    function envoyerFichier(id, fichier) {
        var fd = new FormData(); fd.append('question', id); fd.append('fichier', fichier);
        return fetch(form.dataset.urlFichier, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() } })
            .then(function (r) { return r.json().catch(function () { return { ok: false, message: r.status === 413 ? 'Le fichier est trop lourd.' : 'Envoi du fichier impossible.' }; }); })
            .then(function (d) { if (!d.ok) { var e = new Error(d.message || 'Envoi du fichier impossible.'); e.question = id; throw e; } return d.jeton; });
    }
    function montrerErreurs(erreurs) {
        var premier = null;
        Object.keys(erreurs).forEach(function (id) {
            var b = bloc(id); if (!b) return;
            var s = sectionsEl.indexOf(b.closest('[data-section]'));
            if (premier === null) premier = { s: s, b: b };
            erreur(b, erreurs[id]);
        });
        if (premier) { if (premier.s !== courante) aller(premier.s); premier.b.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!verifierSection(courante)) return;
        var bouton = sectionsEl[courante].querySelector('[data-envoyer]');
        bouton.disabled = true; bouton.classList.add('est-en-cours'); erreurGenerale.hidden = true;
        var vis = visibles(), reponses = {}, envois = [];
        Object.keys(parId).forEach(function (id) {
            var q = parId[id];
            if (!vis[id] || q.type === 'texte') return;
            var v = valeur(id);
            if (q.type === 'classement' && v === null) { v = [].slice.call(bloc(id).querySelectorAll('[data-valeur]')).map(function (x) { return x.dataset.valeur; }); }
            if (q.type === 'fichier' && v instanceof File) { envois.push(envoyerFichier(id, v).then(function (j) { reponses[id] = j; })); return; }
            if (vide(v)) return;
            reponses[id] = v;
        });
        Promise.all(envois)
            .then(function () {
                return fetch(form.dataset.urlReponses, { method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ reponses: reponses, jeton: jeton || null }) });
            })
            .then(function (r) { return r.json().catch(function () { return { ok: false, message: r.status === 429 ? 'Trop d’envois : réessayez dans une minute.' : 'Une erreur est survenue. Réessayez.' }; }); })
            .then(function (d) {
                bouton.disabled = false; bouton.classList.remove('est-en-cours');
                if (!d.ok) {
                    if (d.erreurs) montrerErreurs(d.erreurs);
                    erreurGenerale.textContent = d.message || 'Une erreur est survenue.'; erreurGenerale.hidden = false;
                    return;
                }
                jeton = d.jeton;
                window.dispatchEvent(new CustomEvent('formulaire-pret', { detail: d.jeton }));
            })
            .catch(function (x) {
                bouton.disabled = false; bouton.classList.remove('est-en-cours');
                if (x && x.question) { var o = {}; o[x.question] = x.message; montrerErreurs(o); return; }
                erreurGenerale.textContent = 'Pas de connexion. Vérifiez votre réseau et réessayez.'; erreurGenerale.hidden = false;
            });
    });

    // ------------------------------------------------------------------ les contrôles maison
    // Liste déroulante : un panneau clair sous le champ (ordinateur) ou qui monte du bas de l'écran (téléphone).
    var voile = document.createElement('div');
    voile.className = 'deroulant-voile'; voile.hidden = true;
    document.body.appendChild(voile);
    var ouverte = null;
    function fermerListe() {
        if (!ouverte) return;
        ouverte.classList.remove('est-ouvert');
        ouverte.querySelector('.deroulant__panneau').hidden = true;
        ouverte.querySelector('.deroulant__bouton').setAttribute('aria-expanded', 'false');
        voile.hidden = true; document.documentElement.classList.remove('liste-ouverte');
        ouverte = null;
    }
    function ouvrirListe(d) {
        fermerListe();
        ouverte = d;
        var p = d.querySelector('.deroulant__panneau');
        d.classList.add('est-ouvert'); p.hidden = false;
        d.querySelector('.deroulant__bouton').setAttribute('aria-expanded', 'true');
        var telephone = window.matchMedia('(max-width: 600px)').matches;
        if (telephone) { voile.hidden = false; document.documentElement.classList.add('liste-ouverte'); }
        // Au-dessus du champ s'il n'y a pas la place en dessous (ordinateur).
        d.classList.toggle('vers-le-haut', !telephone && d.getBoundingClientRect().bottom + p.offsetHeight + 24 > window.innerHeight && d.getBoundingClientRect().top > p.offsetHeight + 24);
        var r = p.querySelector('[data-deroulant-recherche]');
        var choisi = p.querySelector('[aria-selected=true]') || p.querySelector('[data-valeur]');
        if (r && !telephone) r.focus(); else if (choisi) choisi.focus();
    }
    form.querySelectorAll('[data-deroulant]').forEach(function (d) {
        var b = d.querySelector('.deroulant__bouton'), p = d.querySelector('.deroulant__panneau'), h = d.querySelector('input[type=hidden]');
        var options = [].slice.call(p.querySelectorAll('[data-valeur]')), rien = p.querySelector('.deroulant__rien');
        b.addEventListener('click', function (e) { e.stopPropagation(); if (ouverte === d) fermerListe(); else ouvrirListe(d); });
        p.addEventListener('click', function (e) {
            e.stopPropagation();
            if (e.target.closest('[data-deroulant-fermer]')) { fermerListe(); b.focus(); return; }
            var o = e.target.closest('[data-valeur]'); if (!o) return;
            h.value = o.dataset.valeur;
            d.querySelector('[data-deroulant-texte]').textContent = o.querySelector('span').textContent;
            options.forEach(function (x) { x.setAttribute('aria-selected', x === o ? 'true' : 'false'); x.classList.toggle('est-choisi', x === o); });
            b.classList.add('est-rempli');
            fermerListe(); b.focus();
            h.dispatchEvent(new Event('change', { bubbles: true }));
        });
        var r = p.querySelector('[data-deroulant-recherche]');
        if (r) r.addEventListener('input', function () {
            var t = r.value.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''), n = 0;
            options.forEach(function (o) {
                var ok = !t || o.textContent.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').indexOf(t) >= 0;
                o.hidden = !ok; if (ok) n++;
            });
            rien.hidden = n > 0;
        });
        // Clavier : flèches pour se déplacer, Entrée pour choisir, Échap pour fermer.
        p.addEventListener('keydown', function (e) {
            var visibles = options.filter(function (o) { return !o.hidden; }), i = visibles.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') { e.preventDefault(); (visibles[i + 1] || visibles[0]).focus(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); (visibles[i - 1] || visibles[visibles.length - 1]).focus(); }
            if (e.key === 'Escape') { fermerListe(); b.focus(); }
            if (e.key === 'Enter' && e.target === r && visibles[0]) { e.preventDefault(); visibles[0].click(); }
        });
    });
    voile.addEventListener('click', fermerListe);
    document.addEventListener('click', function (e) { if (ouverte && !ouverte.contains(e.target)) fermerListe(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermerListe(); });
    // « Autre » : écrire coche l'option
    form.querySelectorAll('.option__autre').forEach(function (t) {
        t.addEventListener('input', function () { var r = t.closest('.option').querySelector('input[type=radio], input[type=checkbox]'); if (t.value && !r.checked) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); } });
    });
    // Étoiles : une barre qui se remplit jusqu'à la note ; un mot dit ce qu'elle veut dire.
    var MOTS = { 3: ['Mauvais', 'Moyen', 'Très bien'], 4: ['Mauvais', 'Moyen', 'Bien', 'Excellent'], 5: ['Très mauvais', 'Mauvais', 'Moyen', 'Bien', 'Excellent'] };
    form.querySelectorAll('[data-etoiles]').forEach(function (z) {
        var labels = [].slice.call(z.querySelectorAll('label')), max = labels.length;
        var chiffre = z.querySelector('[data-etoiles-chiffre]'), mot = z.querySelector('[data-etoiles-mot]');
        function dire(n) {
            if (!n) { chiffre.textContent = '-'; mot.textContent = 'Touchez une étoile'; return; }
            chiffre.textContent = n;
            mot.textContent = MOTS[max] ? MOTS[max][n - 1] : (n / max >= 0.8 ? 'Excellent' : n / max >= 0.6 ? 'Bien' : n / max >= 0.4 ? 'Moyen' : 'Mauvais');
        }
        function marquer(n, survol) { labels.forEach(function (l, i) { l.classList.toggle('est-plein', i < n); l.classList.toggle('est-survol', !!survol && i < n); }); z.classList.toggle('a-note', n > 0); dire(n); }
        function actuel() { var c = z.querySelector('input:checked'); return c ? +c.value : 0; }
        labels.forEach(function (l, i) { l.addEventListener('mouseenter', function () { marquer(i + 1, true); }); });
        z.addEventListener('mouseleave', function () { marquer(actuel()); });
        z.addEventListener('change', function () {
            marquer(actuel());
            var l = labels[actuel() - 1]; if (l) { l.classList.remove('vient-de-noter'); void l.offsetWidth; l.classList.add('vient-de-noter'); }
        });
    });
    // Curseur
    form.querySelectorAll('[data-curseur]').forEach(function (c) {
        var min = +c.dataset.min, max = +c.dataset.max, pas = +c.dataset.pas || 1, unite = c.dataset.unite;
        var piste = c.querySelector('[data-curseur-piste]'), rempli = c.querySelector('[data-curseur-rempli]'), poignee = c.querySelector('[data-curseur-poignee]');
        var h = c.querySelector('input[type=hidden]'), texte = c.querySelector('[data-curseur-valeur]');
        function poser(v) {
            v = Math.max(min, Math.min(max, Math.round((v - min) / pas) * pas + min));
            var p = (v - min) / (max - min) * 100;
            rempli.style.width = p + '%'; poignee.style.left = p + '%';
            h.value = v; texte.textContent = v.toLocaleString('fr-FR') + (unite ? ' ' + unite : ''); c.classList.add('est-rempli');
            piste.setAttribute('aria-valuenow', v);
            h.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function depuis(x) { var r = piste.getBoundingClientRect(); poser(min + (Math.max(0, Math.min(r.width, x - r.left)) / r.width) * (max - min)); }
        piste.addEventListener('pointerdown', function (e) { piste.setPointerCapture(e.pointerId); depuis(e.clientX); piste.classList.add('est-tire'); });
        piste.addEventListener('pointermove', function (e) { if (piste.hasPointerCapture(e.pointerId)) depuis(e.clientX); });
        piste.addEventListener('pointerup', function () { piste.classList.remove('est-tire'); });
        piste.addEventListener('keydown', function (e) {
            var v = h.value === '' ? min : +h.value;
            if (e.key === 'ArrowRight' || e.key === 'ArrowUp') { e.preventDefault(); poser(v + pas); }
            if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') { e.preventDefault(); poser(v - pas); }
        });
    });
    // Classement : monter / descendre
    /** Le classement compte comme une réponse dès qu'on a bougé un élément ou gardé l'ordre proposé. */
    function classer(ol) {
        var b = ol.closest('[data-question]');
        b.dataset.classe = '1';
        b.classList.add('est-classe');
        ol.querySelectorAll('input[type=hidden]').forEach(function (i) { i.disabled = false; });
    }
    form.addEventListener('click', function (e) {
        var g = e.target.closest('[data-garder-ordre]'); if (!g) return;
        classer(g.closest('[data-question]').querySelector('[data-classement]')); g.textContent = 'Ordre retenu ✓'; appliquer();
    });
    form.querySelectorAll('[data-classement]').forEach(function (ol) {
        function numeroter() { ol.querySelectorAll('li').forEach(function (li, i) { li.querySelector('.classement__rang').textContent = i + 1; }); }
        numeroter();
        ol.addEventListener('click', function (e) {
            var b = e.target.closest('[data-classer]'); if (!b) return;
            var li = b.closest('li'), d = +b.dataset.classer;
            if (d < 0 && li.previousElementSibling) ol.insertBefore(li, li.previousElementSibling);
            if (d > 0 && li.nextElementSibling) ol.insertBefore(li.nextElementSibling, li);
            classer(ol);
            li.classList.remove('vient-de-bouger'); void li.offsetWidth; li.classList.add('vient-de-bouger');
            numeroter(); appliquer();
        });
    });
    // Fichier
    form.querySelectorAll('[data-depot-fichier]').forEach(function (z) {
        var i = z.querySelector('input'), t = z.querySelector('[data-depot-texte]');
        i.addEventListener('change', function () { var f = i.files[0]; t.textContent = f ? f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' Ko)' : 'Choisir un fichier'; z.classList.toggle('est-rempli', !!f); });
        ['dragenter', 'dragover'].forEach(function (n) { z.addEventListener(n, function (e) { e.preventDefault(); z.classList.add('est-survole'); }); });
        ['dragleave', 'drop'].forEach(function (n) { z.addEventListener(n, function () { z.classList.remove('est-survole'); }); });
        z.addEventListener('drop', function (e) { e.preventDefault(); if (e.dataTransfer.files[0]) { i.files = e.dataTransfer.files; i.dispatchEvent(new Event('change')); } });
    });
    // Paragraphe : hauteur qui suit le texte, compteur
    form.querySelectorAll('[data-auto]').forEach(function (t) {
        var c = t.parentNode.querySelector('[data-compteur]');
        t.addEventListener('input', function () { t.style.height = 'auto'; t.style.height = t.scrollHeight + 'px'; if (c) c.textContent = t.value.length; });
    });

    // Chaque réponse peut changer ce qui s'affiche ; une erreur s'efface dès qu'on répond.
    form.addEventListener('change', function (e) { var b = e.target.closest('[data-question]'); if (b) erreur(b, ''); appliquer(); });
    form.addEventListener('input', function (e) { var b = e.target.closest('[data-question]'); if (b && b.classList.contains('a-erreur')) erreur(b, ''); appliquer(); });
    appliquer();
})();
