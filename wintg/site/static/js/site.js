/*
 * wintg.group - les comportements communs : l'en-tête (qui s'efface quand on
 * descend et revient quand on remonte), le menu sur téléphone, les apparitions
 * douces et, à l'accueil, la sculpture 3D du bandeau.
 */
const html = document.documentElement;
html.classList.add('js');
const reduit = matchMedia('(prefers-reduced-motion: reduce)').matches;

// L'ancienne adresse /a-propos menait à « /#qui-sommes-nous » ; certains navigateurs l'ont retenue.
if (location.pathname === '/' && location.hash === '#qui-sommes-nous') location.replace('/qui-sommes-nous');

/* --- En-tête --- */
const entete = document.querySelector('[data-entete]');
const boutonMenu = entete.querySelector('.entete__menu');
const nav = entete.querySelector('.entete__nav');
let dernier = scrollY;

const ouvrirMenu = (oui) => {
  entete.classList.toggle('entete--ouvert', oui);
  html.classList.toggle('menu-ouvert', oui);
  boutonMenu.setAttribute('aria-expanded', String(oui));
  boutonMenu.setAttribute('aria-label', oui ? 'Fermer le menu' : 'Ouvrir le menu');
  if (oui) entete.classList.remove('entete--cache');
};
const menuOuvert = () => entete.classList.contains('entete--ouvert');

// L'en-tête est posé dans le haut sombre de la page ; une fois dépassé, sa barre flotte
// en haut de l'écran, se cache quand on descend et revient quand on remonte.
const fixerHauteur = () => { if (!entete.classList.contains('entete--flottant')) entete.style.height = `${entete.offsetHeight}px`; };
fixerHauteur();
addEventListener('resize', () => { if (entete.classList.contains('entete--flottant')) return; entete.style.height = ''; fixerHauteur(); });
addEventListener('scroll', () => {
  const y = scrollY;
  const flottant = y > entete.offsetTop + entete.offsetHeight + 60;
  entete.classList.toggle('entete--flottant', flottant);
  if (!menuOuvert()) entete.classList.toggle('entete--cache', flottant && y > dernier);
  dernier = y;
}, { passive: true });
entete.addEventListener('focusin', () => entete.classList.remove('entete--cache'));

boutonMenu.addEventListener('click', () => ouvrirMenu(!menuOuvert()));
nav.addEventListener('click', (e) => { if (e.target.closest('a')) ouvrirMenu(false); });
addEventListener('keydown', (e) => { if (e.key === 'Escape' && menuOuvert()) { ouvrirMenu(false); boutonMenu.focus(); } });
matchMedia('(min-width: 1081px)').addEventListener('change', (e) => { if (e.matches) ouvrirMenu(false); });

/* --- Apparitions douces --- */
const elements = document.querySelectorAll('.apparait, .appel, .citation-bande');
if (!reduit && 'IntersectionObserver' in window) {
  const io = new IntersectionObserver((entrees) => entrees.forEach((e) => {
    if (e.isIntersecting) { e.target.classList.add('vu'); io.unobserve(e.target); }
  }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  elements.forEach((el) => io.observe(el));
} else {
  elements.forEach((el) => el.classList.add('vu'));
}

/* --- Le manifeste : chaque mot s'allume quand on fait défiler --- */
document.querySelectorAll('[data-allumer]').forEach((bloc) => {
  const mots = [];
  const marcher = (noeud) => {
    for (const n of [...noeud.childNodes]) {
      if (n.nodeType === 3) {
        const morceaux = n.textContent.split(/(\s+)/);
        const frag = document.createDocumentFragment();
        for (const m of morceaux) {
          if (!m) continue;
          if (/^\s+$/.test(m)) { frag.appendChild(document.createTextNode(m)); continue; }
          const s = document.createElement('span');
          s.className = 'm'; s.textContent = m; mots.push(s); frag.appendChild(s);
        }
        n.replaceWith(frag);
      } else if (n.nodeType === 1) marcher(n);
    }
  };
  marcher(bloc);
  if (reduit) { mots.forEach((m) => m.classList.add('allume')); return; }
  const maj = () => {
    const r = bloc.getBoundingClientRect();
    // De 85 % à 35 % de la hauteur de l'écran, tous les mots s'allument.
    const p = Math.min(1, Math.max(0, (innerHeight * 0.85 - r.top) / (innerHeight * 0.5 + r.height * 0.6)));
    const n = Math.round(p * mots.length);
    mots.forEach((m, i) => m.classList.toggle('allume', i < n));
  };
  addEventListener('scroll', maj, { passive: true });
  addEventListener('resize', maj);
  maj();
});

/* --- Les chiffres qui défilent jusqu'à leur valeur --- */
document.querySelectorAll('[data-compter]').forEach((el) => {
  if (reduit) return;
  const fin = Number(el.dataset.compter), debut = Number(el.dataset.depuis || 0);
  el.textContent = String(debut);
  new IntersectionObserver(([e], io) => {
    if (!e.isIntersecting) return;
    io.disconnect();
    const t0 = performance.now(), duree = 1400;
    const pas = (t) => {
      const p = Math.min(1, (t - t0) / duree), v = 1 - Math.pow(1 - p, 3);
      el.textContent = String(Math.round(debut + (fin - debut) * v));
      if (p < 1) requestAnimationFrame(pas);
    };
    requestAnimationFrame(pas);
  }, { threshold: 0.6 }).observe(el);
});

/* --- Ce qui nous distingue : le point au centre de l'écran s'éclaire --- */
const distinctions = [...document.querySelectorAll('[data-distinction]')];
if (distinctions.length) {
  const compteur = document.querySelector('[data-distinction-active]');
  const activer = (el) => {
    distinctions.forEach((d) => d.classList.toggle('actif', d === el));
    if (compteur) compteur.textContent = el.dataset.distinction;
  };
  // Le point actif : le dernier dont le haut a dépassé le milieu de l'écran (le premier, sinon).
  let attente = 0;
  const choisir = () => {
    attente = 0;
    const milieu = innerHeight * 0.55;
    let actif = distinctions[0];
    for (const d of distinctions) if (d.getBoundingClientRect().top < milieu) actif = d;
    if (!actif.classList.contains('actif')) activer(actif);
  };
  addEventListener('scroll', () => { if (!attente) attente = requestAnimationFrame(choisir); }, { passive: true });
  addEventListener('resize', choisir);
  choisir();
}

/* --- Notre caractère : la bande de mots glisse avec le défilement --- */
document.querySelectorAll('[data-glisser]').forEach((piste) => {
  if (reduit) return;
  const bande = piste.parentElement;
  let attente = 0;
  const maj = () => {
    attente = 0;
    const r = bande.getBoundingClientRect();
    if (r.bottom < 0 || r.top > innerHeight) return;
    const p = Math.min(1, Math.max(0, (innerHeight - r.top) / (innerHeight + r.height)));
    const course = Math.max(0, piste.scrollWidth - bande.clientWidth) * 0.55;
    piste.style.setProperty('--decalage', `${(-p * course).toFixed(1)}px`);
  };
  addEventListener('scroll', () => { if (!attente) attente = requestAnimationFrame(maj); }, { passive: true });
  addEventListener('resize', maj);
  maj();
});

/* --- Le pied de page : la grande phrase ---
   Les lettres montent une à une quand le pied apparaît ; ensuite, près de la souris,
   elles se soulèvent et passent à l'orange. Sans souris, une lueur les traverse de temps en temps. */
const slogan = document.querySelector('[data-slogan]');
if (slogan) {
  const texte = slogan.textContent.trim();
  slogan.textContent = '';
  const lettres = [];
  let k = 0;
  texte.split(' ').forEach((mot, i, tous) => {
    const m = document.createElement('span');
    m.className = 'mot-slogan';
    for (const c of mot) {
      const l = document.createElement('span');
      l.className = 'lettre'; l.textContent = c; l.style.setProperty('--k', k++);
      m.appendChild(l); lettres.push(l);
    }
    slogan.appendChild(m);
    if (i < tous.length - 1) slogan.appendChild(document.createTextNode(' '));
  });

  if (!reduit) {
    // Couleurs : Bordure sombre (#3B2F26) vers Orange (#E67A1E).
    const melange = (t) => `rgb(${Math.round(59 + (230 - 59) * t)}, ${Math.round(47 + (122 - 47) * t)}, ${Math.round(38 + (30 - 38) * t)})`;
    let centres = [], raf = 0, balayage = -1, actif = false, vu = false;
    const souris = { x: -1e4, y: -1e4, t: -1e4 };
    const mesurer = () => { centres = lettres.map((l) => { const r = l.getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height / 2]; }); };
    const dessiner = (ms) => {
      raf = 0;
      if (!actif) return;
      const rs = slogan.getBoundingClientRect();
      const rayon = Math.max(90, rs.height * 1.4);
      let point = ms - souris.t < 2500 ? [souris.x, souris.y] : null;
      if (!point) {
        // Sans souris depuis un moment : une lueur traverse la phrase de gauche à droite.
        if (balayage < 0) balayage = ms;
        const t = ((ms - balayage) % 7000) / 4200;
        point = t <= 1 ? [rs.left - rayon + t * (rs.width + rayon * 2), rs.top + rs.height / 2] : null;
      } else balayage = -1;
      lettres.forEach((l, i) => {
        let f = 0;
        if (point && centres[i]) { const d = Math.hypot(centres[i][0] - point[0], centres[i][1] - point[1]); f = Math.max(0, 1 - d / rayon); }
        f = f * f * (3 - 2 * f);
        l.style.setProperty('--y', `${(-0.14 * f).toFixed(3)}em`);
        l.style.setProperty('--c', melange(f));
      });
      raf = requestAnimationFrame(dessiner);
    };
    const attente = 900 + lettres.length * 22;
    new IntersectionObserver(([e]) => {
      actif = e.isIntersecting;
      if (actif && !vu) {
        vu = true;
        slogan.classList.add('vu');
        // Une fois les lettres arrivées, on passe aux réactions rapides.
        setTimeout(() => { slogan.classList.add('pret'); mesurer(); if (actif && !raf) raf = requestAnimationFrame(dessiner); }, attente);
      } else if (actif && slogan.classList.contains('pret') && !raf) {
        mesurer();
        raf = requestAnimationFrame(dessiner);
      }
    }, { threshold: 0 }).observe(slogan);
    addEventListener('pointermove', (e) => { souris.x = e.clientX; souris.y = e.clientY; souris.t = performance.now(); }, { passive: true });
    addEventListener('scroll', () => { if (slogan.classList.contains('pret')) mesurer(); }, { passive: true });
    addEventListener('resize', () => { if (slogan.classList.contains('pret')) mesurer(); });
  }
}

/* --- Nos valeurs : la liste choisit la valeur affichée --- */
document.querySelectorAll('[data-valeurs]').forEach((zone) => {
  const onglets = [...zone.querySelectorAll('[role="tab"]')];
  const montrer = (i, focus) => {
    onglets.forEach((o, k) => {
      o.setAttribute('aria-selected', String(k === i));
      o.tabIndex = k === i ? 0 : -1;
      document.getElementById(o.getAttribute('aria-controls')).hidden = k !== i;
    });
    if (focus) onglets[i].focus();
  };
  onglets.forEach((o, i) => {
    o.addEventListener('click', () => montrer(i));
    o.addEventListener('mouseenter', () => { if (matchMedia('(hover: hover)').matches) montrer(i); });
    o.addEventListener('keydown', (e) => {
      const n = onglets.length;
      if (e.key === 'ArrowDown' || e.key === 'ArrowRight') { e.preventDefault(); montrer((i + 1) % n, true); }
      if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') { e.preventDefault(); montrer((i - 1 + n) % n, true); }
    });
  });
});

/* --- Le nœud 3D (Nos valeurs) --- */
const sculpture = document.querySelector('[data-sculpture]');
if (sculpture) {
  const webgl = (() => { try { const c = document.createElement('canvas'); return !!(c.getContext('webgl2') || c.getContext('webgl')); } catch (e) { return false; } })();
  if (webgl) {
    import('/static/js/sculpture.js')
      .then(({ demarrerSculpture }) => demarrerSculpture(sculpture))
      .catch(() => { /* sans la 3D, le bandeau reste lisible */ });
  }
}

/* --- Le cadenas (Confidentialité) et la balance (Mentions légales) --- */
[['cadenas', 'demarrerCadenas'], ['balance', 'demarrerBalance']].forEach(([nom, fonction]) => {
  const toile = document.querySelector(`[data-${nom}]`);
  if (!toile) return;
  import(`/static/js/${nom}.js`)
    .then((m) => m[fonction](toile))
    .catch(() => { /* sans l'illustration, le bandeau reste lisible */ });
});

/* --- L'ordinateur et la toque (Programme Étudiants) --- */
const campus = document.querySelector('[data-campus]');
if (campus) {
  import('/static/js/campus.js')
    .then(({ demarrerCampus }) => demarrerCampus(campus))
    .catch(() => { /* sans l'illustration, le bandeau reste lisible */ });
}

/* --- La pousse sur les pièces (Subventions) --- */
const pousse = document.querySelector('[data-pousse]');
if (pousse) {
  import('/static/js/pousse.js')
    .then(({ demarrerPousse }) => demarrerPousse(pousse))
    .catch(() => { /* sans la pousse, le bandeau reste lisible */ });
}

/* --- Les colonnes qui montent (Investisseurs) --- */
const croissance = document.querySelector('[data-croissance]');
if (croissance) {
  import('/static/js/croissance.js')
    .then(({ demarrerCroissance }) => demarrerCroissance(croissance))
    .catch(() => { /* sans les colonnes, le bandeau reste lisible */ });
}

/* --- Le disque en parts (Actionnaires) --- */
const disqueParts = document.querySelector('[data-parts]');
if (disqueParts) {
  import('/static/js/parts.js')
    .then(({ demarrerParts }) => demarrerParts(disqueParts))
    .catch(() => { /* sans le disque, le bandeau reste lisible */ });
}

/* --- La carte de profil qui se crée (Compte) --- */
const profil = document.querySelector('[data-profil]');
if (profil) {
  import('/static/js/profil.js')
    .then(({ demarrerProfil }) => demarrerProfil(profil))
    .catch(() => { /* sans la carte, le bandeau reste lisible */ });
}

/* --- La chaîne de maillons (Partenaires) --- */
const chaine = document.querySelector('[data-chaine]');
if (chaine) {
  import('/static/js/chaine.js')
    .then(({ demarrerChaine }) => demarrerChaine(chaine))
    .catch(() => { /* sans la chaîne, le bandeau reste lisible */ });
}

/* --- Le réseau de points (Qui sommes-nous) --- */
const reseau = document.querySelector('[data-reseau]');
if (reseau) {
  import('/static/js/reseau.js')
    .then(({ demarrerReseau }) => demarrerReseau(reseau))
    .catch(() => { /* sans le réseau, le bandeau reste lisible */ });
}

/* --- La carte de l'Afrique (accueil) --- */
const toile = document.querySelector('[data-carte]');
if (toile) {
  import('/static/js/carte.js')
    .then(({ demarrerCarte }) => demarrerCarte(toile))
    .catch(() => { /* sans la carte, le panneau reste lisible */ });
}

/* --- Pied de page : la lettre d'information WhatsApp (sans recharger la page) --- */
const lettre = document.querySelector('[data-lettre]');
if (lettre) {
  const retour = lettre.querySelector('[data-lettre-retour]');
  const bouton = lettre.querySelector('button[type="submit"]');
  lettre.addEventListener('submit', async (e) => {
    e.preventDefault();
    const numero = lettre.numero.value.replace(/\D/g, '');
    retour.classList.remove('est-ok');
    if (!/\d/.test(lettre.indicatif.value) && !lettre.numero.value.trim().startsWith('+')) { retour.textContent = 'Écrivez l’indicatif de votre pays (par exemple 228).'; lettre.indicatif.focus(); return; }
    if (numero.length < 6) { retour.textContent = 'Écrivez votre numéro WhatsApp.'; lettre.numero.focus(); return; }
    bouton.disabled = true;
    try {
      const r = await fetch(lettre.action, { method: 'POST', body: new FormData(lettre), headers: { Accept: 'application/json' } });
      const d = await r.json();
      retour.textContent = d.message;
      retour.classList.toggle('est-ok', !!d.ok);
      if (d.ok) lettre.numero.value = '';
    } catch {
      retour.textContent = 'L’inscription n’a pas abouti. Réessayez dans un instant.';
    }
    bouton.disabled = false;
  });
}

/* --- Carrières : trier les postes par pays et par solution (pastilles, sans recharger la page) --- */
const postes = document.querySelector('[data-postes]');
if (postes) {
  const vide = postes.querySelector('[data-postes-vide]');
  const choix = { pays: '', solution: '' };
  postes.querySelectorAll('.tri__choix[aria-pressed="true"]').forEach((b) => { choix[b.dataset.filtre] = b.dataset.valeur; });
  const trier = () => {
    let visibles = 0;
    postes.querySelectorAll('.postes__liste li').forEach((li) => {
      // Un poste sans pays (ou sans solution) vaut pour tous.
      const ok = Object.entries(choix).every(([k, v]) => !v || !li.dataset[k] || li.dataset[k] === v);
      li.hidden = !ok;
      if (ok) visibles++;
    });
    if (vide) vide.hidden = visibles > 0;
  };
  postes.querySelectorAll('.tri__choix').forEach((b) => b.addEventListener('click', (e) => {
    e.preventDefault();
    choix[b.dataset.filtre] = b.dataset.valeur;
    postes.querySelectorAll(`.tri__choix[data-filtre="${b.dataset.filtre}"]`).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    trier();
    history.replaceState(null, '', b.getAttribute('href').replace(/#.*$/, '').replace(/[?&](pays|solution)=(?=&|$)/g, '') + '#postes');
  }));
}

/* --- Un poste : les onglets « Le poste » / « Postuler » --- */
const onglets = document.querySelector('[data-onglets]');
if (onglets) {
  const choisir = (nom, defiler) => {
    onglets.querySelectorAll('[data-onglet]').forEach((b) => b.setAttribute('aria-selected', String(b.dataset.onglet === nom)));
    onglets.querySelectorAll('[data-panneau]').forEach((p) => { p.hidden = p.dataset.panneau !== nom; });
    history.replaceState(null, '', nom === 'postuler' ? '#postuler' : location.pathname + location.search);
    if (defiler) onglets.scrollIntoView({ behavior: reduit ? 'auto' : 'smooth', block: 'start' });
  };
  onglets.querySelectorAll('[data-onglet]').forEach((b) => b.addEventListener('click', () => choisir(b.dataset.onglet, false)));
  onglets.querySelectorAll('[data-aller]').forEach((b) => b.addEventListener('click', () => choisir(b.dataset.aller, true)));
  if (location.hash === '#postuler') choisir('postuler', false);
}

/* --- Un poste : le formulaire de candidature (avancement, fichiers, vérifications) --- */
const candidature = document.querySelector('[data-candidature]');
if (candidature) {
  const ecran = candidature.closest('.f-ecran');
  const obligatoires = [...candidature.querySelectorAll('.question[data-obligatoire]')];
  const repondu = (q) => {
    if (q.dataset.type === 'telephone') {
      return /\d/.test(q.querySelector('[name="indicatif"]').value) && q.querySelector('[name="whatsapp"]').value.replace(/\D/g, '').length >= 6;
    }
    const champs = [...q.querySelectorAll('input:not([type=hidden]), textarea, select')];
    if (q.dataset.type === 'fichier') return champs.some((c) => c.files && c.files.length);
    if (q.dataset.type === 'choix' || q.dataset.type === 'case') return champs.some((c) => c.checked);
    if (q.dataset.type === 'email') return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(champs[0].value.trim());
    const min = parseInt(q.dataset.min || '1', 10);
    return champs.some((c) => c.value.trim().length >= min);
  };
  const compteRepondu = ecran.querySelector('[data-repondu]');
  const barre = ecran.querySelector('[data-avancement]');
  const avancer = () => {
    const n = obligatoires.filter(repondu).length;
    if (compteRepondu) compteRepondu.textContent = n;
    if (barre) barre.style.width = `${(n / obligatoires.length) * 100}%`;
  };
  const effacer = (q) => { q.classList.remove('a-erreur'); const e = q.querySelector('.question__erreur'); if (e) e.hidden = true; };
  const suivre = (e) => { const q = e.target.closest('.question'); if (q && repondu(q)) effacer(q); avancer(); };
  candidature.addEventListener('input', suivre);
  candidature.addEventListener('change', suivre);

  // Les zones de texte grandissent avec la réponse ; les compteurs suivent.
  candidature.querySelectorAll('textarea[data-auto]').forEach((t) => {
    const ajuster = () => {
      t.style.height = 'auto';
      t.style.height = `${t.scrollHeight}px`;
      const c = t.parentElement.querySelector('[data-compteur]');
      if (c) c.textContent = t.value.length;
    };
    t.addEventListener('input', ajuster);
    ajuster();
  });
  // Les fichiers : le nom choisi s'affiche ; on peut aussi les glisser-déposer.
  candidature.querySelectorAll('[data-depot]').forEach((d) => {
    const champ = d.querySelector('input[type=file]');
    const texte = d.querySelector('[data-depot-texte]');
    const vide = texte.textContent;
    champ.addEventListener('change', () => {
      const f = champ.files[0];
      d.classList.toggle('est-rempli', !!f);
      texte.textContent = f ? `${f.name} · ${(f.size / 1048576).toFixed(1).replace('.', ',')} Mo` : vide;
    });
    ['dragenter', 'dragover'].forEach((t) => d.addEventListener(t, () => d.classList.add('est-survole')));
    ['dragleave', 'drop'].forEach((t) => d.addEventListener(t, () => d.classList.remove('est-survole')));
  });

  // La liste déroulante maison (« Comment avez-vous connu ce poste ? ») : un bouton qui ouvre un panneau de choix.
  candidature.querySelectorAll('[data-deroulant]').forEach((d) => {
    const bouton = d.querySelector('.deroulant__bouton');
    const texte = d.querySelector('[data-deroulant-texte]');
    d.classList.add('est-pret');
    const ouvrir = (oui) => { d.classList.toggle('est-ouvert', oui); bouton.setAttribute('aria-expanded', String(oui)); };
    bouton.addEventListener('click', () => ouvrir(!d.classList.contains('est-ouvert')));
    // « Autre » : un champ apparaît pour préciser.
    const autre = d.parentElement.querySelector('[data-autre]');
    d.querySelectorAll('input[type=radio]').forEach((r) => r.addEventListener('change', () => {
      texte.textContent = r.value;
      bouton.classList.add('est-rempli');
      ouvrir(false);
      if (autre) {
        autre.hidden = r.value !== 'Autre';
        if (!autre.hidden) { autre.focus(); return; }
        autre.value = '';
      }
      bouton.focus();
    }));
    document.addEventListener('click', (e) => { if (!d.contains(e.target)) ouvrir(false); });
    d.addEventListener('keydown', (e) => { if (e.key === 'Escape') { ouvrir(false); bouton.focus(); } });
  });

  const messages = { telephone: 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro.', fichier: 'Ajoutez votre CV.', case: 'Cochez la case pour envoyer votre candidature.', choix: 'Choisissez une réponse.', email: 'Cette adresse e-mail ne semble pas valide.' };
  candidature.addEventListener('submit', (e) => {
    let premiere = null;
    const signaler = (q, texte) => {
      q.classList.add('a-erreur');
      const err = q.querySelector('.question__erreur');
      if (err) { err.hidden = false; err.textContent = texte; }
      premiere = premiere || q;
    };
    obligatoires.forEach((q) => {
      if (repondu(q)) { effacer(q); return; }
      signaler(q, messages[q.dataset.type] || (q.dataset.min ? 'Quelques phrases, s’il vous plaît (30 caractères au moins).' : 'Cette question est obligatoire.'));
    });
    // Les fichiers trop lourds : refusés avant l'envoi.
    candidature.querySelectorAll('input[type=file]').forEach((c) => {
      if (c.files[0] && c.files[0].size > 8 * 1048576) signaler(c.closest('.question'), 'Ce fichier dépasse 8 Mo.');
    });
    if (premiere) {
      e.preventDefault();
      premiere.scrollIntoView({ behavior: reduit ? 'auto' : 'smooth', block: 'center' });
      return;
    }
    candidature.querySelector('[data-envoyer]').classList.add('est-en-cours');
  });
  avancer();
}
