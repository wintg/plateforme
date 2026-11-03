/* doc.wintg.group : l'en-tête de wintg.group (flotte, se cache, menu du téléphone), les onglets de code (le langage
   choisi est retenu), copier, le sommaire (ouvert sur ordinateur, replié sur téléphone) et la section en cours. */
(function () {
  'use strict';
  var html = document.documentElement;
  var lire = function (k) { try { return localStorage.getItem(k) } catch (_) { return null } };
  var garder = function (k, v) { try { localStorage.setItem(k, v) } catch (_) {} };

  // ---- En-tête (comme wintg.group) ----
  var entete = document.querySelector('[data-entete]');
  var boutonMenu = entete.querySelector('.entete__menu');
  var nav = entete.querySelector('.entete__nav');
  var menuOuvert = function () { return entete.classList.contains('entete--ouvert') };
  var ouvrirMenu = function (oui) {
    if (!boutonMenu) { return }
    entete.classList.toggle('entete--ouvert', oui);
    html.classList.toggle('menu-ouvert', oui);
    boutonMenu.setAttribute('aria-expanded', String(oui));
    boutonMenu.setAttribute('aria-label', oui ? 'Fermer le menu' : 'Ouvrir le menu');
    if (oui) { entete.classList.remove('entete--cache') }
  };
  // L'en-tête reste en haut de la page, sans flotter au défilement (comme tchin.tech, demandé le 20 oct. 2026).
  if (boutonMenu && nav) {
    boutonMenu.addEventListener('click', function () { ouvrirMenu(!menuOuvert()) });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) { ouvrirMenu(false) } });
  }

  // ---- Téléphone : la feuille du sommaire ----
  var feuille = document.querySelector('[data-feuille]');
  var ouvrirFeuille = document.querySelector('[data-feuille-ouvrir]');
  var basculer = function (oui) { if (!feuille) { return } feuille.hidden = !oui; html.classList.toggle('feuille-ouverte', oui) };
  if (feuille && ouvrirFeuille) {
    ouvrirFeuille.addEventListener('click', function () { basculer(true) });
    feuille.addEventListener('click', function (e) { if (e.target.closest('[data-feuille-fermer]') || e.target.closest('a')) { basculer(false) } });
  }
  addEventListener('keydown', function (e) { if (e.key === 'Escape') { basculer(false); if (boutonMenu && menuOuvert()) { ouvrirMenu(false) } } });

  // ---- Le sommaire : ouvert sur ordinateur, replié sur téléphone ----
  var sommaire = document.querySelector('[data-doc-menu]');
  if (sommaire) {
    var large = matchMedia('(min-width: 1081px)');
    var regler = function () { sommaire.open = large.matches };
    regler();
    large.addEventListener('change', function (e) { regler(); if (e.matches) { ouvrirMenu(false) } });
    sommaire.addEventListener('click', function (e) { if (!large.matches && e.target.closest('a')) { sommaire.open = false } });
    var actif = sommaire.querySelector('ol a[aria-current="page"]');
    if (actif && large.matches) { sommaire.scrollTop = Math.max(0, actif.offsetTop - 120) }
  }

  // ---- Les onglets : un clic change le langage de TOUS les blocs qui l'ont ----
  function choisir(lang) {
    document.querySelectorAll('.code').forEach(function (bloc) {
      if (!bloc.querySelector('.code-bloc[data-lang="' + lang + '"]')) { return }
      bloc.querySelectorAll('.code-onglet').forEach(function (b) { b.classList.toggle('actif', b.dataset.lang === lang) });
      bloc.querySelectorAll('.code-bloc').forEach(function (p) { p.classList.toggle('actif', p.dataset.lang === lang) });
    });
  }
  document.addEventListener('click', function (e) {
    var o = e.target.closest('.code-onglet');
    if (o) { choisir(o.dataset.lang); if (['curl', 'php', 'node', 'python', 'java', 'go'].indexOf(o.dataset.lang) >= 0) { garder('doc_lang', o.dataset.lang) } return }
    var c = e.target.closest('.code-copier');
    if (c) {
      var p = c.closest('.code').querySelector('.code-bloc.actif');
      var fini = function () { c.textContent = 'Copié'; setTimeout(function () { c.textContent = 'Copier' }, 1600) };
      if (navigator.clipboard) { navigator.clipboard.writeText(p.innerText).then(fini).catch(function () {}) }
    }
  });
  var prefere = lire('doc_lang');
  if (prefere) { choisir(prefere) }

  // ---- La section en cours, dans le sommaire ----
  var liens = Array.prototype.slice.call(document.querySelectorAll('.doc-menu__ancres a'));
  if (liens.length && 'IntersectionObserver' in window) {
    var titres = liens.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)) }).filter(Boolean);
    var obs = new IntersectionObserver(function (entrees) {
      entrees.forEach(function (en) {
        if (en.isIntersecting) { liens.forEach(function (a) { a.classList.toggle('actif', a.getAttribute('href') === '#' + en.target.id) }) }
      });
    }, { rootMargin: '-15% 0px -70% 0px' });
    titres.forEach(function (t) { obs.observe(t) });
  }
})();
