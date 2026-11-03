/* Wintg Académie (24 oct. 2026) : recherche flottante, filtres, menu du compte et connexion (bulle / feuille). */
(function () {
  var jeton = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var toast = document.querySelector('[data-toast]'), minuterie;
  var dire = function (t) { if (!toast) return; toast.textContent = t; toast.hidden = false; clearTimeout(minuterie); minuterie = setTimeout(function () { toast.hidden = true; }, 2200); };

  // La recherche devient flottante (en bas, au centre) quand l'en-tête sort de l'écran.
  var entete = document.querySelector('[data-entete]'), flottante = document.querySelector('[data-flottante]');
  if (entete && flottante && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (e) {
      var montrer = !e[0].isIntersecting || matchMedia('(max-width: 720px)').matches;
      flottante.classList.toggle('visible', montrer);
      flottante.setAttribute('aria-hidden', montrer ? 'false' : 'true');
      flottante.querySelectorAll('input, button').forEach(function (x) { x.tabIndex = montrer ? 0 : -1; });
    }).observe(entete);
  }

  // Téléphone : la recherche flottante est toujours là (l'en-tête n'a pas la place pour elle).
  var telephone = matchMedia('(max-width: 720px)');
  var regler = function () {
    if (!flottante) return;
    if (telephone.matches) {
      flottante.classList.add('visible'); flottante.setAttribute('aria-hidden', 'false');
      flottante.querySelectorAll('input, button').forEach(function (x) { x.tabIndex = 0; });
    }
  };
  regler(); telephone.addEventListener('change', regler);

  // Raccourci clavier : Ctrl K (⌘ K sur Mac) ou « / » place le curseur dans la recherche.
  var touche = document.querySelector('[data-touche]');
  if (touche && /Mac|iPhone|iPad/.test(navigator.platform || '')) touche.textContent = '⌘ K';
  document.addEventListener('keydown', function (e) {
    var dansChamp = /INPUT|TEXTAREA/.test((e.target || {}).tagName || '') || (e.target && e.target.isContentEditable);
    if (((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') || (e.key === '/' && !dansChamp)) {
      e.preventDefault();
      var haut = document.querySelector('[data-recherche]');
      var champ = (haut && haut.offsetParent && haut.getBoundingClientRect().bottom > 0) ? haut : document.querySelector('[data-recherche-flottante]');
      if (champ === document.querySelector('[data-recherche-flottante]') && flottante) { flottante.classList.add('visible'); flottante.setAttribute('aria-hidden', 'false'); champ.tabIndex = 0; }
      if (champ) { champ.focus(); champ.select(); }
    }
  });

  // Les filtres par produit.
  document.querySelectorAll('[data-filtre]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.parentNode.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      document.querySelectorAll('.ac-carte[data-produit]').forEach(function (c) { c.hidden = b.dataset.filtre !== 'tout' && c.dataset.produit !== b.dataset.filtre; });
    });
  });

  // Le menu du compte.
  var compte = document.querySelector('[data-compte]');
  if (compte) {
    var menu = compte.querySelector('[data-compte-menu]');
    compte.querySelector('[data-compte-ouvrir]').addEventListener('click', function (e) { e.stopPropagation(); menu.hidden = !menu.hidden; });
    document.addEventListener('click', function (e) { if (!compte.contains(e.target)) menu.hidden = true; });
  }

  var params = new URLSearchParams(location.search);
  if (params.get('connecte') === '1') {
    params.delete('connecte'); history.replaceState(null, '', location.pathname + (params.toString() ? '?' + params : ''));
  }

  // La connexion : bulle (ordinateur) ou feuille (téléphone), au dessin de tchin.tech. Le même contenu est
  // présent deux fois (bulle et feuille) : on agit sur les deux.
  var boite = document.querySelector('[data-connexion]');
  if (!boite) return;
  var animations = [], emailVu = '', attente = 0, tic = null;
  var tous = function (sel) { return boite.querySelectorAll(sel); };
  var petit = function () { return window.innerWidth < 768; };
  var visible = function () { return petit() ? boite.querySelector('.cx-feuille__corps') : boite.querySelector('.bulle-connexion'); };
  var etape = function (n) {
    boite.dataset.etape = n;
    tous('[data-erreur]').forEach(function (x) { x.hidden = true; x.textContent = ''; });
    var champ = visible() && visible().querySelector('[data-etape-bloc="' + n + '"] input');
    if (champ) setTimeout(function () { champ.focus(); }, 80);
  };
  var lancerAnimations = function () {
    if (animations.length || !window.lottie) return;
    tous('[data-lottie]').forEach(function (el) {
      animations.push(window.lottie.loadAnimation({ container: el, renderer: 'svg', loop: true, autoplay: true, path: el.dataset.lottie }));
    });
  };
  var ouvrir = function (n) {
    boite.hidden = false; etape(n);
    document.documentElement.classList.toggle('ac-feuille-ouverte', petit());
    if (n === 'chargement') lancerAnimations();
  };
  var fermer = function () { boite.hidden = true; document.documentElement.classList.remove('ac-feuille-ouverte'); };
  tous('[data-connexion-fermer]').forEach(function (b) { b.addEventListener('click', fermer); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !boite.hidden) fermer(); });
  // Ordinateur : un clic à côté de la bulle la ferme (comme sur tchin.tech).
  document.addEventListener('click', function (e) {
    if (boite.hidden || petit()) return;
    if (!e.target.closest('.bulle-connexion') && !e.target.closest('[data-connexion-ouvrir]')) fermer();
  });

  // « Se connecter » : les deux animations, puis tchin.tech dit si la personne y est déjà connectée.
  document.querySelectorAll('[data-connexion-ouvrir]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!boite.hidden) { fermer(); return; }
      ouvrir('chargement');
      setTimeout(function () { location.href = '/connexion/tchin'; }, 1600);
    });
  });
  if (params.get('connexion') === 'email') {
    params.delete('connexion'); history.replaceState(null, '', location.pathname + (params.toString() ? '?' + params : ''));
    ouvrir('email');
  }

  var occupe = function (oui) { tous('.cx-bouton').forEach(function (b) { b.disabled = oui; }); };
  var envoyer = function (url, corps) {
    occupe(true);
    return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': jeton }, credentials: 'same-origin', body: JSON.stringify(corps) })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Erreur, réessayez.' }; }); })
      .catch(function () { return { ok: false, message: 'Connexion impossible. Réessayez.' }; })
      .finally(function () { occupe(false); });
  };
  // Pas de message sur ce site : une erreur fait trembler le champ, bordé de rouge un instant.
  var erreur = function () {
    tous('[data-etape-bloc="' + boite.dataset.etape + '"] .cx-champ').forEach(function (c) {
      c.classList.remove('ac-secoue'); void c.offsetWidth; c.classList.add('ac-secoue');
      setTimeout(function () { c.classList.remove('ac-secoue'); }, 1400);
    });
  };
  var masque = function (e) { var p = e.split('@'); return p.length === 2 ? p[0].slice(0, 3) + '****@' + p[1] : e; };
  var decompte = function () {
    clearInterval(tic); attente = 30;
    var maj = function () {
      tous('[data-renvoyer]').forEach(function (b) { b.disabled = attente > 0; b.textContent = attente > 0 ? attente + ' s' : 'Renvoyer'; });
      if (attente-- <= 0) clearInterval(tic);
    };
    maj(); tic = setInterval(maj, 1000);
  };
  var demanderCode = function (email) {
    return envoyer('/connexion/code', { email: email }).then(function (r) {
      if (!r.ok) { erreur(r.message || 'Erreur, réessayez.'); return false; }
      emailVu = email; tous('[data-email-vu]').forEach(function (x) { x.textContent = masque(email); });
      etape('code'); decompte(); return true;
    });
  };

  tous('[data-form-email]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var email = f.email.value.trim();
      if (!/^\S+@\S+\.\S+$/.test(email)) { erreur('Entrez une adresse valide.'); return; }
      tous('[data-form-email] input[name="email"]').forEach(function (x) { x.value = email; });
      demanderCode(email);
    });
  });
  tous('[data-form-code]').forEach(function (f) {
    f.code.addEventListener('input', function () {
      f.code.value = f.code.value.replace(/\D/g, '').slice(0, 6);
      if (f.code.value.length === 6) f.requestSubmit();
    });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!/^\d{6}$/.test(f.code.value)) { erreur('Le code doit faire 6 chiffres.'); return; }
      envoyer('/connexion/verifier', { email: emailVu, code: f.code.value }).then(function (r) {
        if (!r.ok) { erreur(r.message || 'Code incorrect.'); return; }
        location.href = r.redirect || '/';
      });
    });
  });
  tous('[data-renvoyer]').forEach(function (b) { b.addEventListener('click', function () { if (attente <= 0 && emailVu) demanderCode(emailVu); }); });
  tous('[data-retour]').forEach(function (b) { b.addEventListener('click', function () { clearInterval(tic); etape('email'); }); });
})();

/* Une formation (v3, 24 oct. 2026) : une page par leçon. La feuille des leçons sur téléphone, « Reprendre » sur la
   présentation (dernière page ouverte, gardée dans ce navigateur), les quiz et le score du quiz final. */
(function () {
  var page = document.querySelector('[data-fo-page]');
  if (page) { try { localStorage.setItem('academie:' + page.dataset.foPage, page.dataset.foRang); } catch (e) {} }

  var reprendre = document.querySelector('[data-fo-reprendre]');
  if (reprendre) {
    var ou = null;
    try { ou = localStorage.getItem('academie:' + reprendre.dataset.foReprendre); } catch (e) {}
    if (ou && ou !== '1') {
      reprendre.href = reprendre.getAttribute('href').replace(/\/lecon\/1$/, ou === 'quiz' ? '/quiz' : '/lecon/' + ou);
      reprendre.firstChild.nodeValue = ou === 'quiz' ? 'Reprendre le quiz ' : 'Reprendre la leçon ' + ou + ' ';
    }
  }

  var bouton = document.querySelector('[data-fo-flottant]'), feuille = document.querySelector('[data-fo-feuille]');
  if (bouton && feuille) {
    var basculer = function (oui) { feuille.hidden = !oui; document.documentElement.classList.toggle('fo-feuille-ouverte', oui); };
    bouton.addEventListener('click', function () { basculer(true); });
    feuille.addEventListener('click', function (e) { if (e.target.closest('[data-fo-fermer]')) basculer(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') basculer(false); });
  }

  // Le score du quiz final, quand toutes les questions ont une réponse.
  var score = document.querySelector('[data-fo-score]');
  var compter = function () {
    if (!score) return;
    var tous = document.querySelectorAll('[data-quiz]'), faits = document.querySelectorAll('[data-quiz].repondu');
    if (faits.length < tous.length) return;
    var bonnes = 0;
    faits.forEach(function (q) { if (!q.querySelector('button.fausse')) bonnes++; });
    score.querySelector('[data-fo-score-bonnes]').textContent = bonnes;
    var r = bonnes / tous.length;
    score.querySelector('[data-fo-score-texte]').textContent = r === 1 ? 'Sans faute. Vous êtes prêt à encaisser.'
      : r >= .7 ? 'Très bien. Relisez les explications des questions manquées, et vous êtes prêt.'
      : 'Relisez les leçons des questions manquées, puis rechargez la page pour réessayer.';
    score.hidden = false;
  };

  // Les quiz : une seule réponse ; la bonne en vert, la mauvaise choisie en rouge, puis l'explication.
  document.querySelectorAll('[data-quiz]').forEach(function (q) {
    q.querySelectorAll('[data-choix]').forEach(function (b) {
      b.addEventListener('click', function () {
        if (q.classList.contains('repondu')) return;
        q.classList.add('repondu');
        var bonne = q.dataset.bonne;
        q.querySelectorAll('[data-choix]').forEach(function (x) { if (x.dataset.choix === bonne) x.classList.add('bonne'); });
        if (b.dataset.choix !== bonne) b.classList.add('fausse');
        var ex = q.querySelector('[data-explication]'); if (ex) ex.hidden = false;
        compter();
      });
    });
  });
})();
