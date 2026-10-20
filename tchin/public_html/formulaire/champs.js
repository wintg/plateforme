/*
 * Wintg - les champs maison de l'espace (pas les contrôles du navigateur) :
 *   [data-choix-date]   calendrier (lundi en premier, en français)
 *   [data-choix-heure]  heures et minutes en deux colonnes
 *   [data-nombre]       nombre avec séparateur des milliers et boutons − / +
 *   [data-choix-liste]  liste déroulante (à la place d'un <select>, jamais utilisé chez Wintg)
 * Chaque champ garde sa valeur dans un <input type="hidden"> envoyé avec le formulaire.
 * window.wintgChamps.init(racine) prépare les champs ajoutés plus tard (lignes du déroulement…).
 */
(function () {
    'use strict';
    var MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    var JOURS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
    var ouvert = null;

    function deux(n) { return (n < 10 ? '0' : '') + n; }
    function iso(d) { return d.getFullYear() + '-' + deux(d.getMonth() + 1) + '-' + deux(d.getDate()); }
    function lire(v) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || ''); return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null; }
    function majuscule(t) { return t.charAt(0).toUpperCase() + t.slice(1); }
    function texteDate(d) { return majuscule(JOURS[(d.getDay() + 6) % 7]) + ' ' + d.getDate() + ' ' + MOIS[d.getMonth()] + ' ' + d.getFullYear(); }

    function fermer() {
        if (!ouvert) return;
        ouvert.classList.remove('est-ouvert');
        var p = ouvert.querySelector('.choix__panneau'); if (p) p.hidden = true;
        ouvert = null;
    }
    function ouvrir(champ) {
        if (ouvert === champ) { fermer(); return; }
        fermer();
        ouvert = champ;
        champ.classList.add('est-ouvert');
        var p = champ.querySelector('.choix__panneau');
        p.hidden = false;
        // Au-dessus si la place manque en dessous.
        champ.classList.toggle('vers-le-haut', champ.getBoundingClientRect().bottom + p.offsetHeight + 16 > window.innerHeight && champ.getBoundingClientRect().top > p.offsetHeight + 16);
    }
    document.addEventListener('click', function (e) { if (ouvert && !ouvert.contains(e.target)) fermer(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermer(); });

    function bouton(champ, vide) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'choix__affiche';
        b.innerHTML = '<span></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>';
        b.dataset.vide = vide;
        b.addEventListener('click', function () { ouvrir(champ); });
        champ.appendChild(b);
        return b;
    }
    function afficher(b, texte) {
        b.querySelector('span').textContent = texte || b.dataset.vide;
        b.classList.toggle('est-vide', !texte);
    }
    function changer(input, valeur) {
        input.value = valeur;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // ---------- Le calendrier ----------
    function preparerDate(champ) {
        var input = champ.querySelector('input[type=hidden]');
        var min = lire(champ.dataset.min);
        var b = bouton(champ, champ.dataset.vide || 'Choisir une date');
        var p = document.createElement('div'); p.className = 'choix__panneau calendrier'; p.hidden = true; champ.appendChild(p);
        var vue = lire(input.value) || min || lire(champ.dataset.depart) || new Date(); vue = new Date(vue.getFullYear(), vue.getMonth(), 1);
        // « jours » ; en cliquant sur le mois : « annees » (12 par page) puis « mois ».
        var mode = 'jours', pageAnnees = vue.getFullYear() - 6;
        var fleche = function (sens, attr, nom) { return '<button type="button" ' + attr + '="' + sens + '" aria-label="' + nom + '"><svg viewBox="0 0 24 24"><path d="' + (sens < 0 ? 'm15 6-6 6 6 6' : 'm9 6 6 6-6 6') + '"/></svg></button>'; };
        var effacer = function () { return champ.hasAttribute('data-effacable') && input.value ? '<button type="button" class="calendrier__effacer" data-effacer>Effacer la date</button>' : ''; };

        function dessiner() {
            var choisi = lire(input.value), auj = iso(new Date()), h;
            if (mode === 'annees') {
                h = '<div class="calendrier__tete">' + fleche(-12, 'data-annees-page', 'Années précédentes') + '<b>' + pageAnnees + ' - ' + (pageAnnees + 11) + '</b>' + fleche(12, 'data-annees-page', 'Années suivantes') + '</div><div class="calendrier__grille calendrier__grille--trois">';
                for (var a = pageAnnees; a < pageAnnees + 12; a++) h += '<button type="button" class="calendrier__date' + (a === vue.getFullYear() ? ' est-choisi' : '') + (a === new Date().getFullYear() ? ' est-aujourdhui' : '') + '" data-annee="' + a + '">' + a + '</button>';
                p.innerHTML = h + '</div>' + effacer(); return;
            }
            if (mode === 'mois') {
                h = '<div class="calendrier__tete">' + fleche(-1, 'data-an', 'Année précédente') + '<button type="button" class="calendrier__titre" data-vers-annees>' + vue.getFullYear() + '</button>' + fleche(1, 'data-an', 'Année suivante') + '</div><div class="calendrier__grille calendrier__grille--trois">';
                MOIS.forEach(function (m, i) { h += '<button type="button" class="calendrier__date' + (i === vue.getMonth() ? ' est-choisi' : '') + '" data-choix-mois="' + i + '">' + majuscule(m.slice(0, 4)) + (m.length > 4 ? '.' : '') + '</button>'; });
                p.innerHTML = h + '</div>' + effacer(); return;
            }
            var debut = new Date(vue.getFullYear(), vue.getMonth(), 1), decalage = (debut.getDay() + 6) % 7;
            h = '<div class="calendrier__tete">' + fleche(-1, 'data-mois', 'Mois précédent')
                + '<button type="button" class="calendrier__titre" data-vers-mois>' + majuscule(MOIS[vue.getMonth()]) + ' ' + vue.getFullYear() + '</button>'
                + fleche(1, 'data-mois', 'Mois suivant') + '</div><div class="calendrier__grille">';
            JOURS.forEach(function (j) { h += '<span class="calendrier__jour">' + j.slice(0, 2) + '</span>'; });
            for (var i = 0; i < decalage; i++) h += '<span></span>';
            var n = new Date(vue.getFullYear(), vue.getMonth() + 1, 0).getDate();
            for (var d = 1; d <= n; d++) {
                var jour = new Date(vue.getFullYear(), vue.getMonth(), d), v = iso(jour);
                var classes = ['calendrier__date'];
                if (v === auj) classes.push('est-aujourdhui');
                if (choisi && v === iso(choisi)) classes.push('est-choisi');
                h += '<button type="button" class="' + classes.join(' ') + '" data-date="' + v + '"' + (min && jour < min ? ' disabled' : '') + '>' + d + '</button>';
            }
            p.innerHTML = h + '</div>' + effacer();
        }
        p.addEventListener('click', function (e) {
            var t = e.target.closest('button'); if (!t) return;
            e.stopPropagation();
            if (t.dataset.mois) { vue = new Date(vue.getFullYear(), vue.getMonth() + (+t.dataset.mois), 1); }
            else if (t.hasAttribute('data-vers-mois')) { mode = 'mois'; }
            else if (t.hasAttribute('data-vers-annees')) { mode = 'annees'; pageAnnees = vue.getFullYear() - 6; }
            else if (t.dataset.an) { vue = new Date(vue.getFullYear() + (+t.dataset.an), vue.getMonth(), 1); }
            else if (t.dataset.anneesPage) { pageAnnees += +t.dataset.anneesPage; }
            else if (t.dataset.annee) { vue = new Date(+t.dataset.annee, vue.getMonth(), 1); mode = 'mois'; }
            else if (t.dataset.choixMois) { vue = new Date(vue.getFullYear(), +t.dataset.choixMois, 1); mode = 'jours'; }
            else if (t.hasAttribute('data-effacer')) { changer(input, ''); afficher(b, ''); fermer(); return; }
            else if (t.dataset.date && !t.disabled) { changer(input, t.dataset.date); afficher(b, texteDate(lire(t.dataset.date))); fermer(); return; }
            dessiner();
        });
        b.addEventListener('click', function () { mode = 'jours'; dessiner(); });
        // Une valeur posée par un autre script (ex. : « au » recopie « du ») s'affiche aussi.
        input.addEventListener('change', function () {
            var d = lire(input.value);
            afficher(b, d ? texteDate(d) : '');
            if (d) vue = new Date(d.getFullYear(), d.getMonth(), 1);
        });
        afficher(b, lire(input.value) ? texteDate(lire(input.value)) : '');
    }

    // ---------- Heures et minutes ----------
    function preparerHeure(champ) {
        var input = champ.querySelector('input[type=hidden]');
        var pas = +(champ.dataset.pas || 5);
        var b = bouton(champ, champ.dataset.vide || '--:--');
        b.classList.add('choix__affiche--heure');
        var p = document.createElement('div'); p.className = 'choix__panneau horloge'; p.hidden = true; champ.appendChild(p);
        var h = '<div class="horloge__col" data-col="h"><small>Heure</small>';
        for (var i = 0; i < 24; i++) h += '<button type="button" data-h="' + deux(i) + '">' + deux(i) + '</button>';
        h += '</div><div class="horloge__col" data-col="m"><small>Minutes</small>';
        for (var m = 0; m < 60; m += pas) h += '<button type="button" data-m="' + deux(m) + '">' + deux(m) + '</button>';
        p.innerHTML = h + '</div>';

        function valeur() { var v = /^(\d{2}):(\d{2})$/.exec(input.value || ''); return v ? { h: v[1], m: v[2] } : null; }
        function marquer() {
            var v = valeur();
            p.querySelectorAll('[data-h]').forEach(function (x) { x.classList.toggle('est-choisi', !!v && x.dataset.h === v.h); });
            p.querySelectorAll('[data-m]').forEach(function (x) { x.classList.toggle('est-choisi', !!v && x.dataset.m === v.m); });
        }
        b.addEventListener('click', function () {
            marquer();
            var v = valeur() || { h: champ.dataset.defaut ? champ.dataset.defaut.slice(0, 2) : '09' };
            var hb = p.querySelector('[data-h="' + v.h + '"]');
            if (hb) p.querySelector('[data-col=h]').scrollTop = hb.offsetTop - 70;
        });
        p.addEventListener('click', function (e) {
            var x = e.target.closest('[data-h],[data-m]'); if (!x) return;
            var v = valeur() || { h: '09', m: '00' };
            if (x.dataset.h) { v.h = x.dataset.h; } else { v.m = x.dataset.m; }
            changer(input, v.h + ':' + v.m); afficher(b, v.h + ':' + v.m); marquer();
            if (x.dataset.m) fermer();
        });
        afficher(b, valeur() ? input.value : '');
    }

    // ---------- Les nombres ----------
    function preparerNombre(champ) {
        var cache = champ.querySelector('input[type=hidden]'), saisie = champ.querySelector('[data-nombre-saisie]');
        var pas = +(champ.dataset.pas || 1), min = +(champ.dataset.min || 0), max = +(champ.dataset.max || 1e9);
        function format(n) { return n === '' ? '' : String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); }
        function poser(n) {
            if (n !== '') n = Math.max(min, Math.min(max, n));
            cache.value = n; saisie.value = format(n);
            cache.dispatchEvent(new Event('change', { bubbles: true }));
        }
        saisie.addEventListener('input', function () {
            var brut = saisie.value.replace(/\D/g, '').slice(0, 10);
            cache.value = brut === '' ? '' : Math.min(max, +brut);
            saisie.value = format(cache.value);
        });
        saisie.addEventListener('blur', function () { if (cache.value !== '') poser(+cache.value); });
        champ.querySelectorAll('[data-pas-signe]').forEach(function (x) {
            x.addEventListener('click', function () {
                var v = cache.value === '' ? 0 : +cache.value, s = +x.dataset.pasSigne;
                poser(Math.round((v + s * pas) / pas) * pas);
            });
        });
        saisie.value = format(cache.value);
    }

    // ---------- La liste déroulante ----------
    // <div class="choix" data-choix-liste data-vide="…" [data-soumettre]><input type="hidden"><button data-option="v">Libellé</button>…</div>
    function preparerListe(champ) {
        var input = champ.querySelector('input[type=hidden]');
        var elements = [].slice.call(champ.children).filter(function (x) { return x.hasAttribute('data-option') || x.classList.contains('choix__groupe'); });
        var b = bouton(champ, champ.dataset.vide || 'Choisir…');
        var p = document.createElement('div');
        p.className = 'choix__panneau choix__panneau--liste'; p.hidden = true; p.setAttribute('role', 'listbox');
        elements.forEach(function (x) { if (x.hasAttribute('data-option')) { x.classList.add('choix__option'); x.setAttribute('role', 'option'); } p.appendChild(x); });
        champ.appendChild(p);
        function marquer() {
            var texte = '';
            p.querySelectorAll('[data-option]').forEach(function (o) {
                var oui = o.dataset.option === input.value;
                o.classList.toggle('est-choisi', oui); o.setAttribute('aria-selected', oui ? 'true' : 'false');
                if (oui) texte = o.textContent.trim();
            });
            afficher(b, texte);
        }
        p.addEventListener('click', function (e) {
            var o = e.target.closest('[data-option]'); if (!o) return;
            e.preventDefault();
            changer(input, o.dataset.option); marquer(); fermer();
            if (champ.hasAttribute('data-soumettre') && input.form) input.form.submit();
        });
        input.addEventListener('change', marquer);
        marquer();
    }

    function init(racine) {
        (racine || document).querySelectorAll('[data-choix-date]:not([data-pret])').forEach(function (c) { c.dataset.pret = '1'; preparerDate(c); });
        (racine || document).querySelectorAll('[data-choix-heure]:not([data-pret])').forEach(function (c) { c.dataset.pret = '1'; preparerHeure(c); });
        (racine || document).querySelectorAll('[data-nombre]:not([data-pret])').forEach(function (c) { c.dataset.pret = '1'; preparerNombre(c); });
        (racine || document).querySelectorAll('[data-choix-liste]:not([data-pret])').forEach(function (c) { c.dataset.pret = '1'; preparerListe(c); });
    }
    window.wintgChamps = { init: init, fermer: fermer };
    init(document);
})();
