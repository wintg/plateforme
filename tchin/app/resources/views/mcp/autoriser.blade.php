{{-- Autoriser une IA à gérer son compte Tchin (MCP marchand, 20 oct. 2026). Page autonome : connexion par code e-mail si
     besoin, puis le marchand autorise avec son Tchin PIN. Jamais dans un cadre (X-Frame-Options DENY). --}}
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<title>Autoriser l’accès · Tchin</title>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<style>
@font-face { font-family: "Slabo 27px"; src: url("/fonts/slabo-27px.woff2") format("woff2"); font-display: swap; }
:root { --orange: #E67A1E; --blanc: #FFF8EF; --cacao: #3A1C0A; --nuit: #171310; --taupe: #6E5846; --argile: #B5A08C; --filet: #EADFD0; --rouge: #B91C1C; --vert: #15803D; }
* { box-sizing: border-box; }
html { font-size: min(4.4vw, 17px); }
body { margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 1rem; background: var(--blanc); color: var(--cacao); font: 400 1rem/1.45 "Slabo 27px", Georgia, serif; }
.boite { width: 100%; max-width: 26rem; overflow: hidden; border-radius: 1.6rem; background: #fff; border: 1px solid var(--filet); }
.tete { padding: 1.4rem 1.4rem 1.2rem; background: var(--nuit); color: var(--blanc); }
.tete img { height: 1.6rem; width: auto; display: block; }
.tete h1 { margin: 1rem 0 0; font-weight: 400; font-size: 1.45rem; line-height: 1.2; }
.tete p { margin: .4rem 0 0; color: var(--argile); font-size: .9rem; }
.corps { padding: 1.2rem 1.4rem 1.4rem; display: grid; gap: .9rem; }
.etiquette { font-size: .7rem; letter-spacing: .16em; text-transform: uppercase; color: var(--taupe); }
ul { margin: 0; padding: 0; list-style: none; display: grid; gap: .45rem; }
li { display: flex; gap: .6rem; align-items: baseline; font-size: .95rem; }
li::before { content: ""; flex: none; width: .45rem; height: .45rem; border-radius: 50%; background: var(--orange); transform: translateY(-.1rem); }
li.non::before { background: var(--rouge); }
.compte { display: flex; align-items: center; gap: .7rem; padding: .7rem .9rem; border-radius: 1rem; background: var(--blanc); }
.compte b { font-weight: 400; display: block; }
.compte small { color: var(--taupe); font-size: .8rem; }
.champ { width: 100%; padding: .8rem 1rem; border: 1px solid var(--filet); border-radius: 999px; background: #fff; font: inherit; font-size: 1rem; outline: 0; }
.champ:focus { border-color: var(--orange); }
.pin { text-align: center; letter-spacing: .8rem; font-size: 1.4rem; }
.actions { display: flex; gap: .6rem; }
.bouton { flex: 1; padding: .8rem 1rem; border: 0; border-radius: 999px; background: var(--orange); color: var(--cacao); font: inherit; font-size: 1rem; white-space: nowrap; cursor: pointer; }
.bouton.clair { flex: none; background: #fff; border: 1px solid var(--filet); }
.bouton:disabled { opacity: .5; cursor: default; }
.note { margin: 0; font-size: .82rem; color: var(--taupe); }
.erreur { margin: 0; padding: .6rem .8rem; border-radius: 1rem; background: #FDECEC; color: var(--rouge); font-size: .88rem; }
.hote { font-family: ui-monospace, Consolas, monospace; font-size: .82rem; color: var(--blanc); }
.lecture { display: flex; gap: .7rem; align-items: flex-start; padding: .7rem .9rem; border: 1px solid var(--filet); border-radius: 1rem; cursor: pointer; }
.lecture input { width: 1.15rem; height: 1.15rem; margin: .15rem 0 0; accent-color: var(--orange); flex: none; }
.lecture b { display: block; font-weight: 400; }
.lecture small { display: block; color: var(--taupe); font-size: .8rem; }
[hidden] { display: none !important; }
</style>
</head>
<body>
<div class="boite">
  <div class="tete">
    <img src="/images/marque/tchin_logo_blanc.svg" alt="Tchin">
    @if ($erreur)
      <h1>Demande non valable</h1>
      <p>{{ $erreur }}</p>
    @else
      <h1>{{ $client->nom }} veut accéder à votre compte Tchin</h1>
      <p>Pour gérer vos paiements depuis la conversation. Retour vers <span class="hote">{{ $hote }}</span>.</p>
    @endif
  </div>
  @unless ($erreur)
  <div class="corps">
    <div>
      <div class="etiquette">Ce qu'il pourra faire</div>
      <ul style="margin-top:.5rem">
        <li>Voir votre compte : soldes, liens et ventes</li>
        <li>Créer des liens de paiement et des formulaires</li>
        <li>Activer ou désactiver vos liens</li>
        <li class="non">Jamais : retirer, transférer ou envoyer votre argent</li>
      </ul>
    </div>

    @if (! $user)
      {{-- Connexion par code reçu par e-mail, comme sur tchin.tech --}}
      <div id="connexion" style="display:grid;gap:.6rem">
        <div class="etiquette">Connectez-vous à Tchin</div>
        <input class="champ" id="email" type="email" inputmode="email" autocomplete="email" placeholder="Votre e-mail">
        <input class="champ pin" id="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="Code" hidden>
        <p class="erreur" id="err-connexion" hidden></p>
        <button class="bouton" id="b-connexion" type="button">Recevoir le code</button>
      </div>
    @else
      <div class="compte">
        <div><b>{{ $user->business_name ?: $user->name }}</b><small>{{ $user->tchinId() ?: $user->email }}</small></div>
      </div>
      @if (! $kyc)
        <p class="erreur">Votre compte n'est pas encore vérifié : l'IA pourra le consulter, mais pas créer de liens tant que la vérification d'identité n'est pas faite.</p>
      @endif
      @if (! $pin)
        <p class="erreur">Créez d'abord votre Tchin PIN dans Paramètres › Sécurité, puis revenez sur cette page.</p>
        <div class="actions"><button class="bouton clair" type="button" data-decision="refuser" style="flex:1">Refuser</button></div>
      @else
        <label class="lecture"><input type="checkbox" id="lecture"><span><b>Lecture seule</b><small>L'IA pourra lire votre compte, mais ne créera ni ne modifiera rien.</small></span></label>
        <div style="display:grid;gap:.5rem">
          <div class="etiquette">Confirmez avec votre Tchin PIN</div>
          <input class="champ pin" id="pin" type="password" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="••••••">
          <p class="erreur" id="err-pin" hidden></p>
        </div>
        <div class="actions">
          <button class="bouton clair" type="button" data-decision="refuser">Refuser</button>
          <button class="bouton" type="button" data-decision="autoriser" id="b-autoriser" disabled>Autoriser</button>
        </div>
      @endif
      <p class="note">Vous pourrez retirer cet accès à tout moment : Tchin › API › Serveur MCP.</p>
    @endif
  </div>
  @endunless
</div>
@unless ($erreur)
<script>
(function () {
  'use strict';
  var jeton = document.querySelector('meta[name=csrf-token]').content;
  var q = @json($q);
  var $ = function (id) { return document.getElementById(id) };
  var poster = function (url, corps) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': jeton }, body: JSON.stringify(corps) })
      .then(function (r) { return r.json().catch(function () { return {} }).then(function (d) { return { ok: r.ok && d.ok !== false, d: d } }) });
  };
  var montrer = function (el, texte) { el.textContent = texte; el.hidden = !texte };

  // Connexion par code
  var bc = $('b-connexion');
  if (bc) {
    var etape = 'email';
    bc.addEventListener('click', function () {
      var email = $('email').value.trim();
      bc.disabled = true; montrer($('err-connexion'), '');
      if (etape === 'email') {
        poster('/auth/otp/request', { email: email }).then(function (r) {
          bc.disabled = false;
          if (!r.ok) { return montrer($('err-connexion'), r.d.message || (r.d.errors && r.d.errors.email && r.d.errors.email[0]) || 'Impossible d’envoyer le code.') }
          etape = 'code'; $('code').hidden = false; $('code').focus(); bc.textContent = 'Se connecter';
        });
      } else {
        poster('/auth/otp/verify', { email: email, code: $('code').value.trim() }).then(function (r) {
          if (!r.ok) { bc.disabled = false; return montrer($('err-connexion'), r.d.message || 'Code incorrect.') }
          location.reload();
        });
      }
    });
  }

  // Autoriser / refuser
  var pin = $('pin');
  if (pin) { pin.addEventListener('input', function () { pin.value = pin.value.replace(/\D/g, '').slice(0, 6); $('b-autoriser').disabled = pin.value.length !== 6 }) }
  document.querySelectorAll('[data-decision]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = b.dataset.decision;
      b.disabled = true; if ($('err-pin')) { montrer($('err-pin'), '') }
      poster('/oauth/autoriser', Object.assign({}, q, { decision: d, pin: pin ? pin.value : '', lecture: !!($('lecture') && $('lecture').checked) })).then(function (r) {
        if (r.ok && r.d.redirect) { location.href = r.d.redirect; return }
        b.disabled = false;
        if ($('err-pin')) { montrer($('err-pin'), r.d.message || 'Refusé.') }
      });
    });
  });
})();
</script>
@endunless
</body>
</html>
