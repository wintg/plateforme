{{-- Le cadre des pages des IA (1er nov. 2026) : autoriser une IA (OAuth), confirmer une demande avec le Tchin PIN,
     ouvrir un relevé. Comme la connexion de tchin.tech : sur ordinateur, une BULLE accrochée au bouton de l'en-tête,
     posée sur le panneau Nuit au motif ; sur téléphone, une FEUILLE décollée des bords (bandeau Nuit et logo, corps
     Blanc Wintg). Page autonome (pas de Vite), jamais dans un cadre (X-Frame-Options DENY), sans référent (le jeton
     de l'adresse ne part nulle part). Tailles en rem, qui suit la largeur sur téléphone. --}}
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#171310">
<title>@yield('titre') · Tchin</title>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<style>
@font-face { font-family: "Slabo 27px"; src: url("/fonts/slabo-27px.woff2") format("woff2"); font-display: swap; }
@font-face { font-family: "Slabo 13px"; src: url("/fonts/slabo-13px.woff2") format("woff2"); font-display: swap; }
:root {
  --orange: #E67A1E; --orange-ton: #D96F14; --orange-profond: #A84A08; --orange-pale: #FDE8D4;
  --blanc: #FFF8EF; --blanc-pur: #FFFFFF; --cacao: #3A1C0A; --taupe: #6E5846; --argile: #B5A08C; --filet: #EADFD0;
  --nuit: #171310; --surface: #221A14; --bordure-sombre: #3B2F26; --rouge: #B32E1A; --rouge-pale: #FBE2DC;
  --titre: "Slabo 27px", Georgia, serif; --petit: "Slabo 13px", Georgia, serif; --mouvement: cubic-bezier(.2, .8, .2, 1);
  --bord: clamp(.625rem, 1.2vw, 1.125rem); --rayon: clamp(1.25rem, 2vw, 2rem); --dedans: clamp(1.25rem, 4vw, 4.5rem); --trait: .0625rem;
}
* { box-sizing: border-box; }
html { font-size: 100%; }
body { margin: 0; min-height: 100dvh; background: var(--blanc); color: var(--cacao); font: 400 1rem/1.45 var(--titre); -webkit-font-smoothing: antialiased; }
[hidden] { display: none !important; }
img, svg { display: block; max-width: 100%; }
h1, h2, p, ul, dl, dd { margin: 0; }
ul { padding: 0; list-style: none; }
a { color: inherit; }
:focus-visible { outline: .125rem solid var(--orange); outline-offset: .1875rem; border-radius: .375rem; }

/* Le panneau Nuit, en retrait du bord comme la vitrine */
.ia { position: relative; isolation: isolate; display: flex; flex-direction: column; min-height: calc(100dvh - 2 * var(--bord)); margin: var(--bord); overflow: hidden; border-radius: var(--rayon); background: var(--nuit); color: var(--blanc); }
.ia::before { content: ""; position: absolute; inset: 0; z-index: -1; background: url("/images/marque/tchin_motif_trait_blanc.svg") 0 0 / 22rem; opacity: .04; pointer-events: none; }
.ia-entete { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 4.5rem; margin: 0 var(--dedans); padding: 1.125rem 0; border-bottom: var(--trait) solid var(--bordure-sombre); }
.ia-entete__logo { width: auto; height: 1.75rem; }
.ia-entete__bouton { display: inline-flex; align-items: center; gap: .625rem; height: 2.625rem; padding: 0 1.125rem; border-radius: 999rem; background: var(--orange); color: var(--cacao); font-size: 1.0625rem; white-space: nowrap; }
.ia-scene { flex: 1; display: grid; grid-template-columns: minmax(0, 1fr) 25rem; align-items: start; gap: clamp(2rem, 6vw, 6rem); padding: 0 var(--dedans) var(--dedans); }
.ia-tete { align-self: center; display: grid; justify-items: start; gap: 1.25rem; max-width: 36rem; padding: 3rem 0; }
.ia-paire { display: flex; align-items: center; gap: .75rem; }
.ia-tuile { display: grid; place-items: center; width: 3.5rem; height: 3.5rem; border-radius: 1rem; background: var(--surface); border: var(--trait) solid var(--bordure-sombre); color: var(--blanc); font-size: 1.625rem; line-height: 1; }
.ia-tuile img { width: 64%; height: 64%; }
.ia-tuile svg { width: 56%; height: 56%; }
.ia-tuile--tchin, .ia-tuile--logo { background: var(--blanc); border-color: var(--blanc); }
.ia-paire__fil { width: 2.5rem; border-top: .125rem dashed var(--bordure-sombre); }
.ia-etiquette { display: flex; align-items: center; gap: .625rem; font: 400 .75rem/1.3 var(--petit); letter-spacing: .16em; text-transform: uppercase; color: var(--orange); }
.ia-etiquette::before { content: ""; flex: none; width: 1.375rem; height: .125rem; background: currentColor; }
.ia-titre { font-size: clamp(2.25rem, 3.6vw, 3.5rem); font-weight: 400; line-height: 1.06; text-wrap: balance; }
.ia-chapeau { max-width: 32rem; font-size: 1.125rem; line-height: 1.5; color: var(--argile); }

/* La bulle (ordinateur) : accrochée sous le bouton de l'en-tête, comme la connexion du site */
.ia-bulle { position: relative; justify-self: end; width: 100%; margin-top: .875rem; padding: 1.625rem; border: var(--trait) solid var(--filet); border-radius: var(--rayon); background: var(--blanc); color: var(--cacao); box-shadow: 0 1.5rem 3rem -1.5rem rgba(0, 0, 0, .6); transform-origin: top right; animation: ia-bulle .3s var(--mouvement); }
.ia-bulle::before { content: ""; position: absolute; top: -.5rem; right: 2.75rem; width: 1rem; height: 1rem; transform: rotate(45deg); background: var(--blanc); border-left: var(--trait) solid var(--filet); border-top: var(--trait) solid var(--filet); }
.ia-bulle__bandeau { display: none; }
@keyframes ia-bulle { from { opacity: 0; transform: translateY(-.25rem) scale(.96); } }

/* Le contenu : les étapes de connexion du site (classes « cx- » de components/auth) et ce qui est propre aux IA */
.cx { color: var(--cacao); }
.cx-etiquette { display: flex; align-items: center; gap: .5rem; margin: 0 0 .75rem; font: 400 .6875rem/1.2 var(--petit); letter-spacing: .16em; text-transform: uppercase; color: var(--orange-profond); }
.cx-etiquette::before { content: ""; width: 1.25rem; height: .125rem; background: currentColor; }
.cx-titre { margin: 0; font-size: 1.75rem; font-weight: 400; line-height: 1.1; color: var(--cacao); overflow-wrap: anywhere; }
.cx-texte { margin: .375rem 0 0; font-size: .9375rem; line-height: 1.45; color: var(--taupe); }
.cx-texte--adresse { display: flex; flex-wrap: wrap; gap: .25rem; }
.cx-adresse { color: var(--cacao); overflow-wrap: anywhere; }
.cx-ligne { display: grid; gap: .625rem; margin-top: 1.125rem; }
.cx-champ-boite { position: relative; }
.cx-champ { width: 100%; height: 3.125rem; padding: 0 1rem; border: var(--trait) solid var(--filet); border-radius: .875rem; background: var(--blanc-pur); color: var(--cacao); font: 400 1rem/1 var(--titre); outline: none; transition: border-color .2s, box-shadow .2s; }
.cx-champ::placeholder { color: var(--argile); }
.cx-champ:focus { border-color: var(--orange); box-shadow: 0 0 0 .25rem var(--orange-pale); }
.cx-champ--email { padding-right: 3rem; }
.cx-champ--code { padding-right: 5.5rem; font-size: 1.375rem; letter-spacing: .3em; text-align: center; }
.cx-champ--pin { font-size: 1.375rem; letter-spacing: .5em; text-align: center; }
.cx-domaine { position: absolute; right: .625rem; top: 50%; display: grid; place-items: center; width: 1.875rem; height: 1.875rem; overflow: hidden; border-radius: 50%; background: var(--orange-pale); transform: translateY(-50%); font-size: .75rem; text-transform: uppercase; color: var(--orange-profond); }
.cx-domaine img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.cx-renvoyer { position: absolute; right: .375rem; top: 50%; padding: .5rem .625rem; border: 0; border-radius: 999rem; background: none; color: var(--orange-profond); font: 400 .8125rem/1 var(--petit); transform: translateY(-50%); cursor: pointer; }
.cx-renvoyer:hover { background: var(--orange-pale); }
.cx-renvoyer:disabled { color: var(--argile); background: none; cursor: default; }
.cx-bouton { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; height: 3.125rem; padding: 0 1rem; border: 0; border-radius: 999rem; background: var(--orange); color: var(--cacao); font: 400 1.0625rem/1 var(--titre); text-decoration: none; white-space: nowrap; cursor: pointer; transition: background-color .2s, transform .15s; }
.cx-bouton:hover { background: var(--orange-ton); }
.cx-bouton:active { transform: scale(.98); }
.cx-bouton:disabled { opacity: .55; cursor: default; }
.cx-erreur { margin: .625rem 0 0; padding: .5rem .75rem; border-radius: .625rem; background: var(--rouge-pale); color: var(--rouge); font-size: .875rem; line-height: 1.4; }
.cx-retour { margin-bottom: .75rem; padding: 0; border: 0; background: none; color: var(--taupe); font: 400 .875rem/1 var(--petit); cursor: pointer; }
.cx-retour:hover { color: var(--orange-profond); }
.cx-legal { margin: 1.125rem 0 0; padding-top: .875rem; border-top: var(--trait) solid var(--filet); font: 400 .8125rem/1.4 var(--petit); color: var(--taupe); text-align: center; }
.cx-legal a { color: var(--orange-profond); text-decoration: underline; text-underline-offset: .125rem; }
.ia-relecture { margin-top: 1rem; font: 400 .8125rem/1.4 var(--petit); color: var(--taupe); }
.ia-relecture summary { cursor: pointer; text-align: center; list-style: none; }
.ia-relecture summary::-webkit-details-marker { display: none; }
.ia-relecture summary:hover { color: var(--orange-profond); }
.ia-sous { display: block; margin-top: 1.125rem; font: 400 .6875rem/1.2 var(--petit); letter-spacing: .16em; text-transform: uppercase; color: var(--taupe); }
.ia-compte { display: flex; align-items: center; gap: .75rem; margin-top: 1rem; padding: .75rem .875rem; border: var(--trait) solid var(--filet); border-radius: 1rem; background: var(--blanc-pur); }
.ia-compte__photo { display: grid; flex: none; place-items: center; width: 2.5rem; height: 2.5rem; overflow: hidden; border-radius: 50%; background: var(--orange-pale); color: var(--orange-profond); font-size: 1.125rem; }
.ia-compte__photo img { width: 100%; height: 100%; object-fit: cover; }
.ia-compte b { display: block; font-weight: 400; overflow-wrap: anywhere; }
.ia-compte small { display: block; color: var(--taupe); font: 400 .8125rem/1.3 var(--petit); overflow-wrap: anywhere; }
.ia-droits { display: grid; gap: .5rem; margin-top: .75rem; }
.ia-droits li { display: flex; align-items: baseline; gap: .625rem; font-size: .9375rem; line-height: 1.4; }
.ia-droits li::before { content: ""; flex: none; width: .4375rem; height: .4375rem; border-radius: 50%; background: var(--orange); transform: translateY(-.125rem); }
.ia-droits li.non::before { background: var(--rouge); }
.ia-interrupteur { position: relative; display: flex; align-items: flex-start; gap: .75rem; margin-top: 1rem; padding: .75rem .875rem; border: var(--trait) solid var(--filet); border-radius: 1rem; cursor: pointer; }
.ia-interrupteur input { position: absolute; width: .0625rem; height: .0625rem; opacity: 0; }
.ia-interrupteur__piste { position: relative; flex: none; width: 2.5rem; height: 1.5rem; margin-top: .0625rem; border-radius: 999rem; background: var(--filet); transition: background-color .2s; }
.ia-interrupteur__piste::after { content: ""; position: absolute; top: .1875rem; left: .1875rem; width: 1.125rem; height: 1.125rem; border-radius: 50%; background: var(--blanc-pur); box-shadow: 0 .0625rem .1875rem rgba(0, 0, 0, .25); transition: transform .2s var(--mouvement); }
.ia-interrupteur input:checked + .ia-interrupteur__piste { background: var(--orange); }
.ia-interrupteur input:checked + .ia-interrupteur__piste::after { transform: translateX(1rem); }
.ia-interrupteur input:focus-visible + .ia-interrupteur__piste { outline: .125rem solid var(--orange); outline-offset: .1875rem; }
.ia-interrupteur b { display: block; font-size: .9375rem; font-weight: 400; }
.ia-interrupteur small { display: block; color: var(--taupe); font: 400 .8125rem/1.35 var(--petit); }
.ia-lignes { display: grid; margin-top: 1rem; border-top: var(--trait) solid var(--filet); }
.ia-lignes div { display: flex; justify-content: space-between; gap: 1rem; padding: .625rem 0; border-bottom: var(--trait) solid var(--filet); font-size: .9375rem; line-height: 1.35; }
.ia-lignes dt { flex: none; color: var(--taupe); }
.ia-lignes dd { text-align: right; overflow-wrap: anywhere; }
.ia-actions { display: flex; gap: .625rem; margin-top: 1.125rem; }
.ia-actions .cx-bouton { flex: 1; width: auto; }
.ia-bouton-clair { display: inline-flex; flex: none; align-items: center; justify-content: center; height: 3.125rem; padding: 0 1.25rem; border: var(--trait) solid var(--filet); border-radius: 999rem; background: var(--blanc-pur); color: var(--cacao); font: 400 1.0625rem/1 var(--titre); cursor: pointer; transition: background-color .2s; }
.ia-bouton-clair:hover { background: var(--blanc); }
.ia-bouton-clair:disabled { opacity: .55; cursor: default; }
.ia-sceau { display: grid; place-items: center; width: 3.25rem; height: 3.25rem; margin-bottom: 1rem; border-radius: 50%; background: var(--orange); color: var(--cacao); }
.ia-sceau--non { background: var(--filet); color: var(--taupe); }
.ia-sceau svg { width: 1.5rem; height: 1.5rem; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

/* Le téléphone : la feuille décollée des bords, comme celle de la connexion du site */
@media (max-width: 47.99em) {
  html { font-size: 4.4vw; }
  .ia { min-height: 100dvh; margin: 0; border-radius: 0; }
  .ia-entete { min-height: 0; margin: 0 1.25rem; padding: 1.25rem 0 0; border-bottom: 0; }
  .ia-entete__bouton { display: none; }
  .ia-scene { display: block; padding: 0 1.25rem; }
  .ia-tete { display: none; } /* la feuille porte tout, comme celle de la connexion du site */
  .ia-bulle { position: fixed; left: .625rem; right: .625rem; bottom: max(.625rem, env(safe-area-inset-bottom)); z-index: 10; display: flex; flex-direction: column; width: auto; max-height: calc(100dvh - 1.25rem); margin: 0; padding: 0; overflow: hidden; border: 0; border-radius: 1.5rem; box-shadow: 0 -1rem 3rem -1.5rem rgba(0, 0, 0, .5); animation: ia-feuille .4s var(--mouvement); }
  .ia-bulle::before { display: none; }
  .ia-bulle__bandeau { position: relative; display: flex; flex: none; align-items: center; padding: 1rem 1.25rem; background: var(--nuit); }
  .ia-bulle__bandeau::before { content: ""; position: absolute; inset: 0; background: url("/images/marque/tchin_motif_trait_blanc.svg") 0 0 / 22rem; opacity: .04; pointer-events: none; }
  .ia-bulle__bandeau img { position: relative; width: 5.5rem; height: auto; }
  .ia-bulle__corps { padding: 1.375rem 1.25rem 1.25rem; overflow-y: auto; overscroll-behavior: contain; }
  @keyframes ia-feuille { from { transform: translateY(110%); } }
}
@media (prefers-reduced-motion: reduce) { .ia-bulle { animation: none; } }
</style>
</head>
<body>
<div class="ia">
  <header class="ia-entete">
    <a href="{{ route('home') }}" target="_blank" rel="noopener"><img class="ia-entete__logo" src="/images/marque/tchin_logo_blanc.svg" alt="Tchin"></a>
    <span class="ia-entete__bouton">@yield('bouton', 'Connexion') <span aria-hidden="true">→</span></span>
  </header>
  <main class="ia-scene">
    <section class="ia-tete">@yield('tete')</section>
    <div class="ia-bulle" role="dialog" aria-labelledby="ia-titre">
      <div class="ia-bulle__bandeau"><img src="/images/marque/tchin_logo_blanc.svg" alt="Tchin"></div>
      <div class="ia-bulle__corps">@yield('corps')</div>
    </div>
  </main>
</div>
<script>
(function () {
  'use strict';
  var jeton = document.querySelector('meta[name=csrf-token]').content;
  window.iaPoster = function (url, corps) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': jeton }, body: JSON.stringify(corps) })
      .then(function (r) { return r.json().catch(function () { return {} }).then(function (d) { return { ok: r.ok && d.ok !== false, code: r.status, d: d } }) });
  };
  window.iaMontrer = function (el, texte) { if (el) { el.textContent = texte || ''; el.hidden = !texte } };

  // Le Tchin PIN : six chiffres, le bouton s'allume quand il est complet
  document.querySelectorAll('[data-pin]').forEach(function (p) {
    var b = document.querySelector('[data-valider]');
    p.addEventListener('input', function () { p.value = p.value.replace(/\D/g, '').slice(0, 6); if (b) { b.disabled = p.value.length !== 6 } });
  });

  // La connexion : l'adresse, puis le code reçu par e-mail (comme la bulle et la feuille du site)
  var c = document.querySelector('[data-connexion]');
  if (!c) { return }

  // Le compte de relecture des annuaires : e-mail + mot de passe
  var fr = c.querySelector('[data-form-relecture]');
  if (fr) {
    fr.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var b = fr.querySelector('[data-bouton]'), err0 = c.querySelector('[data-erreur]');
      b.disabled = true; iaMontrer(err0, '');
      iaPoster('/oauth/relecture', { email: fr.querySelector('[data-relecture-email]').value.trim(), mdp: fr.querySelector('[data-relecture-mdp]').value }).then(function (r) {
        if (r.ok) { location.reload(); return }
        b.disabled = false; iaMontrer(err0, r.code === 429 ? 'Trop d’essais. Réessayez dans une minute.' : (r.d.message || 'E-mail ou mot de passe incorrect.'));
      }).catch(function () { b.disabled = false; iaMontrer(err0, 'Connexion impossible. Réessayez.') });
    });
  }
  var q = function (s) { return c.querySelector(s) };
  var email = q('[data-email]'), code = q('[data-code]'), err = q('[data-erreur]'), renvoyer = q('[data-renvoyer]');
  var domaine = q('[data-domaine]'), initiale = q('[data-initiale]'), favicon = q('[data-favicon]');
  var tic = null;
  var etape = function (n) {
    c.querySelectorAll('[data-etape]').forEach(function (e) { e.hidden = e.dataset.etape !== String(n) });
    iaMontrer(err, '');
    (n === 1 ? email : code).focus();
  };
  var occupe = function (form, oui) { form.querySelector('[data-bouton]').disabled = oui };
  var masque = function (e) { var p = e.split('@'); return p[0] && p[1] ? p[0].slice(0, 3) + '****@' + p[1] : e };
  email.addEventListener('input', function () {
    var d = (email.value.split('@')[1] || '').trim().toLowerCase();
    var ok = d.indexOf('.') > 0 && d.slice(-1) !== '.';
    domaine.hidden = !ok;
    if (ok) { initiale.textContent = d.charAt(0); favicon.hidden = false; favicon.src = 'https://www.google.com/s2/favicons?sz=64&domain=' + encodeURIComponent(d) }
  });
  favicon.addEventListener('error', function () { favicon.hidden = true });
  var decompte = function () {
    var jusqua = Date.now() + 30000;
    clearInterval(tic);
    var maj = function () {
      var s = Math.max(0, Math.ceil((jusqua - Date.now()) / 1000));
      renvoyer.disabled = s > 0; renvoyer.textContent = s > 0 ? s + ' s' : 'Renvoyer';
      if (!s) { clearInterval(tic) }
    };
    maj(); tic = setInterval(maj, 1000);
  };
  var demander = function (form) {
    var e = email.value.trim();
    if (!/^\S+@\S+\.\S+$/.test(e)) { return iaMontrer(err, 'Entrez une adresse valide.') }
    occupe(form, true); iaMontrer(err, '');
    iaPoster('/auth/otp/request', { email: e }).then(function (r) {
      occupe(form, false);
      if (!r.ok) { return iaMontrer(err, r.d.message || (r.d.errors && r.d.errors.email && r.d.errors.email[0]) || 'Erreur, réessayez.') }
      q('[data-masque]').textContent = masque(e); code.value = ''; etape(2); decompte();
    }).catch(function () { occupe(form, false); iaMontrer(err, 'Connexion impossible. Réessayez.') });
  };
  q('[data-form="1"]').addEventListener('submit', function (ev) { ev.preventDefault(); demander(this) });
  renvoyer.addEventListener('click', function () { if (!renvoyer.disabled) { demander(q('[data-form="2"]')) } });
  q('[data-retour]').addEventListener('click', function () { clearInterval(tic); etape(1) });
  code.addEventListener('input', function () { code.value = code.value.replace(/\D/g, '').slice(0, 6) });
  q('[data-form="2"]').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var form = this;
    if (!/^\d{6}$/.test(code.value)) { return iaMontrer(err, 'Le code doit faire 6 chiffres.') }
    occupe(form, true); iaMontrer(err, '');
    iaPoster('/auth/otp/verify', { email: email.value.trim(), code: code.value }).then(function (r) {
      if (!r.ok) { occupe(form, false); return iaMontrer(err, r.d.message || 'Code incorrect.') }
      location.reload();
    }).catch(function () { occupe(form, false); iaMontrer(err, 'Connexion impossible. Réessayez.') });
  });
})();
</script>
@yield('script')
</body>
</html>
