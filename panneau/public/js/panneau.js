/* Panneau Wintg : petits comportements (aucun script dans les pages : la politique de sécurité l'interdit). */
(function () {
  'use strict';

  // Afficher / cacher un mot de passe
  document.querySelectorAll('[data-oeil]').forEach(function (b) {
    b.addEventListener('click', function () {
      var champ = b.parentElement.querySelector('input');
      var montre = champ.type === 'password';
      champ.type = montre ? 'text' : 'password';
      b.classList.toggle('montre', montre);
      b.setAttribute('aria-label', montre ? 'Cacher le mot de passe' : 'Afficher le mot de passe');
      champ.focus();
    });
  });

  // Bouton d'envoi : on évite le double clic et on montre que ça travaille
  document.querySelectorAll('form[data-attente]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type=submit]');
      if (!b) return;
      setTimeout(function () { b.disabled = true; b.textContent = f.getAttribute('data-attente'); }, 0);
    });
  });

  // La grille de la page de connexion (des cases qui s'allument doucement, comme une carte d'activité)
  var grille = document.querySelector('[data-grille]');
  if (grille) {
    var colonnes = parseInt(grille.getAttribute('data-colonnes'), 10) || 16;
    var lignes = parseInt(grille.getAttribute('data-lignes'), 10) || 10;
    var niveaux = ['', 'n1', 'n1', 'n2', 'n3', 'n4', 'raye'];
    var poids = [0.42, 0.2, 0.0, 0.16, 0.1, 0.08, 0.04];
    var tirer = function () {
      var r = Math.random(), cumul = 0;
      for (var i = 0; i < poids.length; i++) { cumul += poids[i]; if (r < cumul) return niveaux[i]; }
      return '';
    };
    var cases = [];
    // Autant de lignes qu'il en faut pour remplir toute la hauteur de la carte
    var remplir = function () {
      var ecart = parseFloat(getComputedStyle(grille).rowGap) || 0;
      var cote = (grille.clientWidth - ecart * (colonnes - 1)) / colonnes;
      var n = cote > 0 ? Math.max(lignes, Math.floor((grille.clientHeight + ecart) / (cote + ecart))) : lignes;
      while (cases.length < colonnes * n) {
        var c = document.createElement('div');
        c.className = 'case ' + tirer();
        grille.appendChild(c);
        cases.push(c);
      }
      while (cases.length > colonnes * n) { grille.removeChild(cases.pop()); }
    };
    remplir();
    var attente;
    window.addEventListener('resize', function () { clearTimeout(attente); attente = setTimeout(remplir, 150); });
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      setInterval(function () {
        for (var k = 0; k < 6; k++) {
          var x = cases[Math.floor(Math.random() * cases.length)];
          x.className = 'case ' + tirer();
        }
      }, 900);
    }
  }

  // Jauges : la largeur vient d'un attribut (pas de style écrit dans la page)
  requestAnimationFrame(function () {
    document.querySelectorAll('[data-pourcent]').forEach(function (j) {
      var p = Math.max(0, Math.min(100, parseFloat(j.getAttribute('data-pourcent')) || 0));
      j.style.width = p + '%';
    });
  });

  // Fenêtres : ouvrir, fermer, clic sur le fond, ouverture automatique (erreurs à corriger)
  var ouvrir = function (id) {
    var d = document.getElementById(id);
    if (d && !d.open) { d.showModal(); var champ = d.querySelector('input:not([type=hidden])'); if (champ) champ.focus(); }
  };
  document.querySelectorAll('[data-ouvrir]').forEach(function (b) {
    b.addEventListener('click', function () { ouvrir(b.getAttribute('data-ouvrir')); });
  });
  document.querySelectorAll('[data-fermer]').forEach(function (b) {
    b.addEventListener('click', function () { b.closest('dialog').close(); });
  });
  document.querySelectorAll('dialog.fenetre').forEach(function (d) {
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    if (d.hasAttribute('data-ouvrir-auto')) ouvrir(d.id);
  });

  // Confirmation (désactiver, supprimer…) : une seule fenêtre, remplie selon le bouton
  var conf = document.getElementById('confirmation');
  document.querySelectorAll('[data-confirmer]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!conf) return;
      var f = conf.querySelector('form');
      f.action = b.getAttribute('data-action');
      f.querySelector('input[name=_method]').value = b.getAttribute('data-methode') || 'POST';
      conf.querySelector('[data-c-titre]').textContent = b.getAttribute('data-titre');
      conf.querySelector('[data-c-texte]').textContent = b.getAttribute('data-texte');
      var ok = conf.querySelector('[data-c-bouton]');
      ok.textContent = b.getAttribute('data-bouton');
      ok.classList.toggle('bouton-danger', b.hasAttribute('data-danger'));
      ok.classList.toggle('bouton-blanc', !b.hasAttribute('data-danger'));
      conf.showModal();
    });
  });

  // Toasts : ils partent tout seuls
  document.querySelectorAll('[data-toast]').forEach(function (t) {
    setTimeout(function () { t.classList.add('part'); }, 4200);
    setTimeout(function () { t.remove(); }, 4600);
  });
})();
