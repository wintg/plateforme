{{-- Le playground de l'API Tchin (demo.tchin.tech, 3 nov. 2026) : le gabarit de doc.wintg.group (en-tête aux trois logos,
     bandeau sombre, sommaire à gauche, pastille et feuille sur téléphone). Tout le comportement : /assets/playground.js. --}}
@php
    /* La connexion (3 nov. 2026), au dessin de tchin.tech et de l'Académie : ordinateur = bulle blanche à l'aplomb du
       bouton, sans voile ; téléphone = feuille détachée des bords, bandeau Nuit au motif, logo et « Fermer ». Les mêmes
       étapes cx- (le contenu est là deux fois : bulle et feuille). Aucun message : une erreur fait trembler le champ. */
    $etapes = <<<'HTML'
    <div class="cx" x-show="connexion.etape === 'chargement'">
        <p class="cx-etiquette">Connexion · Inscription</p>
        <h2 class="cx-titre">Bienvenue.</h2>
        <p class="cx-texte">Nous cherchons votre compte Tchin…</p>
        <div class="ac-animations"><span class="ac-anim pg-anim" aria-hidden="true"></span></div>
    </div>
    <div class="cx" x-show="connexion.etape === 'email'">
        <p class="cx-etiquette">Connexion · Inscription</p>
        <h2 class="cx-titre">Bienvenue.</h2>
        <p class="cx-texte">Votre adresse suffit : votre compte Tchin se crée seul et vous connecte partout.</p>
        <form class="cx-ligne" novalidate x-on:submit.prevent="demanderCode()">
            <div class="cx-champ-boite">
                <input type="email" required autocomplete="email" inputmode="email" placeholder="vous@exemple.com" class="cx-champ" data-cx-email x-model="connexion.email" x-bind:class="{ 'ac-secoue': connexion.secoue }">
            </div>
            <button type="submit" class="cx-bouton" x-bind:disabled="connexion.envoi"><span>Recevoir le code <span aria-hidden="true">→</span></span></button>
        </form>
    </div>
    <div class="cx" x-show="connexion.etape === 'code'">
        <button type="button" class="cx-retour" x-on:click="connexion.etape = 'email'; connexion.code = ''">← Changer d’adresse</button>
        <h2 class="cx-titre">Votre code.</h2>
        <p class="cx-texte cx-texte--adresse"><span>Six chiffres envoyés à</span> <span class="cx-adresse" x-text="masque(connexion.email)"></span></p>
        <form class="cx-ligne" novalidate x-on:submit.prevent="verifierCode()">
            <div class="cx-champ-boite">
                <input type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="••••••" class="cx-champ cx-champ--code" data-cx-code x-model="connexion.code" x-bind:class="{ 'ac-secoue': connexion.secoue }"
                       x-on:input="connexion.code = connexion.code.replace(/\D/g, '').slice(0, 6); if (connexion.code.length === 6) { verifierCode() }">
                <button type="button" class="cx-renvoyer" x-on:click="renvoyer()" x-bind:disabled="connexion.attente > 0" x-text="connexion.attente > 0 ? connexion.attente + ' s' : 'Renvoyer'"></button>
            </div>
            <button type="submit" class="cx-bouton" x-bind:disabled="connexion.envoi"><span>Se connecter <span aria-hidden="true">→</span></span></button>
        </form>
    </div>
    <p class="cx-legal" x-show="connexion.etape !== 'chargement'">Vous acceptez les <a href="https://tchin.tech/legal" target="_blank" rel="noopener">conditions et politiques</a> de Tchin.</p>
    HTML;
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Playground - API Tchin</title>
<meta name="description" content="Essayez l’API de Tchin en direct, en mode test : de vrais appels, la vraie feuille de paiement, vos webhooks qui arrivent, et aucun argent réel.">
<meta name="theme-color" content="#171310">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Tchin">
<meta property="og:title" content="Playground - API Tchin">
<meta property="og:description" content="Essayez l’API de Tchin en direct, en mode test, sans argent réel.">
<meta property="og:url" content="https://demo.tchin.tech/">
<meta name="twitter:card" content="summary_large_image">
<link rel="canonical" href="https://demo.tchin.tech/">
<link rel="icon" href="https://tchin.tech/favicon.ico">
<link rel="preload" href="/static/fonts/Slabo27px-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/static/css/polices.css?v=1">
<link rel="stylesheet" href="/static/css/site.css?v=1">
<link rel="stylesheet" href="/assets/doc.css?v=10">
<link rel="stylesheet" href="/assets/playground.css?v=9">
<script type="application/json" id="pg-cfg">@json($cfg)</script>
<script defer src="/assets/playground.js?v=4"></script>
<script defer src="https://tchin.tech/js/alpine.min.js"></script>
<script src="https://tchin.tech/js/tchin-pay.js?v=2026110401"></script>
<script src="https://tchin.tech/js/tchin-kyc.js"></script>
<script defer src="https://tchin.tech/js/lottie_light.min.js"></script>
</head>
<body x-data="playground" x-on:keydown.escape.window="fermerTout()">
<a class="evitement" href="#contenu">Aller au contenu</a>

<header class="entete doc-entete pg-entete" data-entete>
  <div class="entete__barre">
    {{-- Le playground est celui de Tchin : son logo seul --}}
    <a class="pg-marque" href="/" aria-label="Playground de l’API Tchin, accueil"><img src="/assets/logos/tchin_logo_blanc.svg" alt="Tchin"><span>Playground</span></a>
    <div class="pg-entete__droite">
      <a class="pg-entete__doc" href="https://doc.wintg.group/tchin/" target="_blank" rel="noopener">Documentation</a>
      @if ($cfg['compte'])
        <span class="pg-entete__compte"><i aria-hidden="true">@if (! empty($cfg['compte']['photo']))<img src="{{ $cfg['compte']['photo'] }}" alt="">@else{{ mb_strtoupper(mb_substr((string) ($cfg['compte']['tchinId'] ?: $cfg['compte']['nom']), 0, 1)) }}@endif</i><b>{{ $cfg['compte']['tchinId'] ?: $cfg['compte']['nom'] }}</b></span>
        <form method="post" action="{{ $cfg['routes']['sortir'] }}" class="pg-sortir">
          @csrf
          <button type="submit" class="pg-entete__bouton pg-entete__bouton--clair">Se déconnecter</button>
        </form>
      @else
        <div class="pg-connexion-ancre" x-on:click.outside="if (!petit()) { fermerConnexion() }">
          <button type="button" class="pg-entete__bouton" x-on:click="connexion.ouvert ? fermerConnexion() : connecter()" x-bind:aria-expanded="connexion.ouvert"><span class="pg-long">Connecter mon compte</span><span class="pg-court">Connexion</span> <span class="fleche" aria-hidden="true">→</span></button>
          <div class="pg-cx" x-show="connexion.ouvert" x-cloak>
            {{-- Ordinateur : la bulle --}}
            <div class="bulle-connexion" role="dialog" aria-label="Connexion">{!! $etapes !!}</div>
            {{-- Téléphone : la feuille --}}
            <div class="cx-feuille" role="dialog" aria-modal="true" aria-label="Connexion">
              <div class="cx-feuille__fond" x-on:click="fermerConnexion()"></div>
              <div class="cx-feuille__boite">
                <div class="cx-feuille__bandeau">
                  <span class="cx-feuille__marque"><img src="/assets/logos/tchin_logo_blanc.svg" alt="Tchin"><span class="ac-puce">Playground</span></span>
                  <button type="button" class="cx-feuille__fermer" x-on:click="fermerConnexion()">Fermer</button>
                </div>
                <div class="cx-feuille__corps">{!! $etapes !!}</div>
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>
</header>

<main id="contenu">
  <section class="panneau panneau--nuit panneau--motif bandeau doc-bandeau" aria-labelledby="titre-page">
    <div class="bandeau__texte">
      <nav class="ariane" aria-label="Fil d’Ariane">
        <a href="https://tchin.tech/">Tchin</a><span aria-hidden="true">/</span><a href="https://doc.wintg.group/tchin/">Documentation</a><span aria-hidden="true">/</span><span aria-current="page">Playground</span>
      </nav>
      <h1 id="titre-page">Playground</h1>
      <p class="bandeau__chapeau">Essayez l'API de Tchin en direct, en mode test : de vrais appels, la vraie feuille de paiement, vos webhooks qui arrivent. Aucun argent réel ne bouge ici.</p>

      {{-- L'application qui signe les appels : une liste déroulante (la démonstration, puis les vôtres) --}}
      <div class="pg-barre">
        <div class="pg-liste-app" x-on:click.outside="choixApp = false" x-on:keydown.escape.stop="choixApp = false" x-on:keydown.down.prevent="deplacer(1)" x-on:keydown.up.prevent="deplacer(-1)">
          <button type="button" class="pg-app" x-ref="appBouton" x-on:click="basculerApps()" x-bind:aria-expanded="choixApp" aria-haspopup="listbox" x-bind:class="{ ouvert: choixApp }">
            <span class="pg-app__image">
              <template x-if="cfg.app && cfg.app.logo"><img x-bind:src="cfg.app.logo" alt="" x-on:error="$el.src = '/assets/logos/tchin_symbole_orange.svg'"></template>
              <template x-if="!cfg.app || !cfg.app.logo"><img src="/assets/logos/tchin_symbole_orange.svg" alt=""></template>
            </span>
            <span class="pg-app__texte"><small>Application</small><b x-text="cfg.app ? cfg.app.nom : 'Démo Tchin'"></b></span>
            <svg class="pg-app__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="pg-menu" x-show="choixApp" x-cloak role="listbox" aria-label="L’application qui signe vos appels"
               x-transition:enter="pg-menu--entre" x-transition:enter-start="pg-menu--depart" x-transition:leave="pg-menu--sort" x-transition:leave-end="pg-menu--depart">
            <p class="pg-menu__titre">Signer mes appels avec</p>
            <button type="button" role="option" class="pg-menu__item" x-bind:aria-selected="cfg.demo" x-on:click="choisirApp('demo')">
              <span class="pg-app__image"><img src="/assets/logos/tchin_symbole_orange.svg" alt=""></span>
              <span class="pg-menu__texte"><b>Démo Tchin</b><small>Sans compte · vous ne voyez que vos essais</small></span>
              <i class="pg-menu__coche" aria-hidden="true"></i>
            </button>
            <template x-if="cfg.apps.length">
              <p class="pg-menu__titre pg-menu__titre--suite">Vos applications</p>
            </template>
            <template x-for="a in cfg.apps" :key="a.id">
              <button type="button" role="option" class="pg-menu__item" x-bind:aria-selected="!cfg.demo && cfg.app && cfg.app.id === a.id" x-on:click="choisirApp(a.id)">
                <span class="pg-app__image">
                  <template x-if="a.logo"><img x-bind:src="a.logo" alt="" x-on:error="$el.src = '/assets/logos/tchin_symbole_orange.svg'"></template>
                  <template x-if="!a.logo"><img src="/assets/logos/tchin_symbole_orange.svg" alt=""></template>
                </span>
                <span class="pg-menu__texte"><b x-text="a.nom"></b><small>Vos clés restent sur le serveur de Tchin</small></span>
                <i class="pg-menu__coche" aria-hidden="true"></i>
              </button>
            </template>
            <div class="pg-menu__pied">
              <template x-if="!cfg.compte">
                <button type="button" class="pg-menu__lien" x-on:click.stop="choixApp = false; connecter()">Utiliser mes applications <span aria-hidden="true">→</span></button>
              </template>
              <template x-if="cfg.compte && !cfg.compte.verifie">
                <span class="pg-menu__note">Vérifiez votre identité sur tchin.tech pour créer vos applications.</span>
              </template>
              <template x-if="cfg.compte && cfg.compte.verifie">
                <a class="pg-menu__lien" href="https://tchin.tech/api" target="_blank" rel="noopener"><span x-text="cfg.apps.length ? 'Gérer mes applications' : 'Créer ma première application'"></span> <span aria-hidden="true">↗</span></a>
              </template>
            </div>
          </div>
        </div>
        <span class="pg-mode">Mode test · aucun argent réel</span>
      </div>
    </div>
    <svg class="etincelle bandeau__etincelle" viewBox="-106 -106 212 212" aria-hidden="true" focusable="false"><path d="M103.8 -3Q58.2 -11.1 34.6 -34.6Q11.1 -58.2 3 -103.8Q2 -106 0 -106Q-2 -106 -3 -103.8Q-11.1 -58.2 -34.6 -34.6Q-58.2 -11.1 -103.8 -3Q-106 -2 -106 0Q-106 2 -103.8 3Q-58.2 11.1 -34.6 34.6Q-11.1 58.2 -3 103.8Q-2 106 0 106Q2 106 3 103.8Q11.1 58.2 34.6 34.6Q58.2 11.1 103.8 3Q106 2 106 0Q106 -2 103.8 -3Z"/></svg>
  </section>

  <section class="section legal-page doc-page">
    {{-- Le sommaire : les appels, puis les outils --}}
    <details class="legal-page__sommaire doc-menu" open>
      <summary><span class="etiquette">Sommaire</span><b x-text="titreCourt()"></b><i aria-hidden="true">+</i></summary>
      <template x-for="g in groupes()" :key="g.nom">
        <div>
          <p class="doc-menu__groupe" x-text="g.nom"></p>
          <ol>
            <template x-for="a in g.appels" :key="a.cle">
              <li><a href="#" x-on:click.prevent="choisir(a.cle)" x-bind:aria-current="cle === a.cle ? 'page' : false">
                <span class="pg-menu-methode" x-bind:class="'pg-m-' + a.methode.toLowerCase()" x-text="a.methode"></span><em x-text="a.titre"></em>
              </a></li>
            </template>
          </ol>
        </div>
      </template>
      <p class="doc-menu__groupe">Outils</p>
      <ol>
        <template x-for="o in outils" :key="o.cle">
          <li><a href="#" x-on:click.prevent="choisir(o.cle)" x-bind:aria-current="cle === o.cle ? 'page' : false">
            <span class="pg-menu-methode pg-m-outil">•</span><em x-text="o.titre"></em><b class="pg-pastille" x-show="o.cle === 'boite' && nouveaux > 0" x-text="nouveaux"></b>
          </a></li>
        </template>
      </ol>
      <a class="bouton bouton--cacao doc-menu__cles" href="https://doc.wintg.group/tchin/" target="_blank" rel="noopener">Lire la documentation <span class="fleche" aria-hidden="true">→</span></a>
    </details>

    <article class="doc pg">
      {{-- 1. La console : un appel de l'API --}}
      <template x-if="appel()">
        <div>
          <span class="etiquette" x-text="appel().groupe"></span>
          <h2 id="requete" x-text="appel().titre"></h2>
          <p><span x-text="appel().texte"></span> <a x-bind:href="appel().doc" target="_blank" rel="noopener">Dans la documentation →</a></p>
          <div class="point"><span class="methode" x-bind:class="appel().methode === 'GET' ? 'm-get' : 'm-post'" x-text="appel().methode"></span><code x-text="'/api/v1' + appel().chemin"></code></div>

          <template x-if="appel().interdit">
            <div class="note note-attention"><strong>Argent réel</strong><div x-text="appel().interdit"></div></div>
          </template>

          <template x-if="!appel().interdit">
            <div>
              <template x-if="params().length || requeteCles().length">
                <div class="pg-champs">
                  <template x-for="p in params()" :key="'p' + p">
                    <label class="pg-champ"><span x-text="p"></span><input type="text" x-model="valeurs[p]" x-bind:placeholder="'le ' + p + ' rendu à la création'" autocomplete="off" spellcheck="false"></label>
                  </template>
                  <template x-for="q in requeteCles()" :key="'q' + q">
                    <label class="pg-champ"><span x-text="'?' + q"></span><input type="text" x-model="requete[q]" placeholder="facultatif" autocomplete="off" spellcheck="false"></label>
                  </template>
                </div>
              </template>

              <template x-if="appel().methode === 'POST'">
                <div class="pg-editeur">
                  <div class="pg-editeur__tete"><span>Corps de la requête (JSON)</span><button type="button" x-on:click="remettre()">Remettre l’exemple</button></div>
                  <textarea x-model="corps" spellcheck="false" autocomplete="off" x-bind:rows="lignesCorps()" aria-label="Corps de la requête en JSON"></textarea>
                  <template x-if="appel().creation">
                    <p class="pg-aide">Le playground ajoute toujours <code>"env": "test"</code> : rien n’est débité ni versé.</p>
                  </template>
                </div>
              </template>

              {{-- L'apparence de la feuille (4 nov. 2026) : les mêmes choix que TchinPay.open({ apparence }) --}}
              <template x-if="appel().feuille && appel().feuille[0] !== 'kyc'">
                <div class="pg-apparence">
                  <div class="pg-apparence__tete">
                    <div><strong>Apparence de la feuille</strong><span>Facultatif : n’importe quelle couleur, le texte posé dessus reste lisible.</span></div>
                    <button type="button" class="pg-apparence__remettre" x-on:click="remettreApparence()">Couleurs de Tchin</button>
                  </div>
                  <template x-for="c in [['couleur', 'Boutons'], ['accent', 'Accent'], ['panneau', 'Panneau']]" :key="c[0]">
                    <div class="pg-apparence__ligne">
                      <span class="pg-apparence__nom" x-text="c[1]"></span>
                      <div class="pg-apparence__nuances">
                        <template x-for="n in nuancier" :key="n">
                          <button type="button" x-bind:style="'background:' + n" x-bind:class="{ actif: apparence[c[0]] === n }" x-on:click="poserCouleur(c[0], n)" x-bind:aria-label="n"></button>
                        </template>
                      </div>
                      <label class="pg-apparence__hex">
                        <i x-bind:style="'background:' + (hexValide(apparence[c[0]]) ? apparence[c[0]] : 'transparent')"></i>
                        <input type="text" maxlength="7" placeholder="Tchin" spellcheck="false" autocomplete="off" x-bind:value="apparence[c[0]]" x-on:input="saisirCouleur(c[0], $event.target.value)" x-bind:aria-label="'Code de la couleur : ' + c[1]">
                      </label>
                    </div>
                  </template>
                  <div class="pg-apparence__ligne">
                    <span class="pg-apparence__nom">Logo</span>
                    <div class="pg-apparence__logos">
                      <template x-for="l in logos" :key="l[0]">
                        <button type="button" x-bind:class="{ actif: apparence.logo === l[0] }" x-on:click="poserLogo(l[0])" x-text="l[1]"></button>
                      </template>
                    </div>
                  </div>
                  <pre class="pg-apparence__code" x-text="codeApparence()"></pre>
                </div>
              </template>

              <div class="pg-actions">
                <button type="button" class="bouton bouton--principal" x-on:click="envoyer()" x-bind:disabled="envoi"><span x-text="envoi ? 'Envoi…' : 'Envoyer la requête'"></span> <span class="fleche" aria-hidden="true">→</span></button>
                <template x-if="peutOuvrirFeuille()">
                  <button type="button" class="bouton bouton--cacao" x-on:click="ouvrirFeuille()" x-text="texteFeuille()"></button>
                </template>
              </div>
              <p class="pg-erreur" x-show="erreur" x-text="erreur"></p>

              {{-- La réponse --}}
              <template x-if="reponse">
                <div class="pg-reponse">
                  <div class="pg-reponse__tete">
                    <span class="pg-statut" x-bind:class="classeStatut(reponse.statut)" x-text="reponse.statut"></span>
                    <span x-text="libelleStatut(reponse.statut)"></span>
                    <small x-text="reponse.duree + ' ms'"></small>
                    <button type="button" x-on:click="copier(jolie(reponse.reponse))">Copier</button>
                  </div>
                  <pre x-text="jolie(reponse.reponse)"></pre>
                </div>
              </template>

              {{-- Comment payer en test --}}
              <template x-if="appel().feuille && appel().feuille[0] !== 'kyc'">
                <div class="note note-astuce">
                  <strong>Payer en test</strong>
                  <div>
                    <template x-if="cfg.comptesTest && cfg.comptesTest.mobile_money">
                      <span>Mobile Money : pays Togo, le numéro <code x-text="cfg.comptesTest.mobile_money.numero_test"></code>, puis le mot de passe <code x-text="cfg.comptesTest.mobile_money.mot_de_passe"></code>. </span>
                    </template>
                    <span>Crypto : touchez « Simuler le paiement ». Compte Tchin : votre propre Tchin ID et votre Tchin PIN (rien ne bouge).</span>
                    <template x-if="!cfg.comptesTest"><span> Connectez votre compte vérifié pour voir aussi le compte test Mobile Money.</span></template>
                  </div>
                </div>
              </template>

              {{-- Le même appel, dans votre code --}}
              <h3>Le même appel dans votre code</h3>
              <div class="code">
                <div class="code-tete">
                  <div class="code-onglets">
                    <template x-for="l in langages" :key="l[0]">
                      <button type="button" class="code-onglet" x-bind:class="{ actif: lang === l[0] }" x-on:click="choisirLangage(l[0])" x-text="l[1]"></button>
                    </template>
                  </div>
                  <button type="button" class="code-copier" x-on:click="copier(codeDe(lang))">Copier</button>
                </div>
                <pre class="code-bloc actif"><code x-text="codeDe(lang)"></code></pre>
              </div>
              <p class="pg-aide">Vos clés restent sur votre serveur, dans des variables d’environnement : jamais dans une page ni une application.</p>

              {{-- Les derniers webhooks --}}
              <h3>Vos derniers webhooks</h3>
              <template x-if="!webhooks.length">
                <p>Rien pour l’instant. Les exemples envoient les webhooks à votre boîte : <code x-text="cfg.boiteUrl"></code>. Créez un paiement et payez-le : ils arrivent ici.</p>
              </template>
              <div class="pg-liste">
                <template x-for="w in webhooks.slice(0, 3)" :key="'d' + w.id">
                  <button type="button" class="pg-ligne" x-on:click="choisir('boite'); ouvert[w.id] = true">
                    <span class="pg-ligne__heure" x-text="heure(w.recu)"></span>
                    <span class="pg-ligne__quoi" x-text="resumeWebhook(w)"></span>
                    <span class="pg-signe" x-bind:class="classeSignature(w.signature)" x-text="texteSignature(w.signature)"></span>
                  </button>
                </template>
              </div>
            </div>
          </template>
        </div>
      </template>

      {{-- 2. La boîte à webhooks --}}
      <template x-if="cle === 'boite'">
        <div>
          <span class="etiquette">Outils</span>
          <h2 id="boite">Boîte à webhooks</h2>
          <p>Votre adresse de webhook, à vous seul. Les exemples de la console l’utilisent comme <code>callback_url</code> : chaque webhook de Tchin y arrive en direct, avec ses en-têtes, son contenu et sa signature vérifiée.</p>
          <div class="pg-url"><code x-text="cfg.boiteUrl"></code><button type="button" class="bouton bouton--cacao" x-on:click="copier(cfg.boiteUrl)">Copier</button></div>
          <div class="pg-actions">
            <button type="button" class="bouton bouton--contour" x-on:click="vider()" x-bind:disabled="!webhooks.length">Vider la boîte</button>
            <span class="pg-ecoute"><i></i>À l’écoute, toutes les 3 secondes</span>
          </div>
          <template x-if="!webhooks.length">
            <p>Aucun webhook pour l’instant. Créez un paiement dans la console, ouvrez la feuille et payez en test : le webhook arrive ici en quelques secondes.</p>
          </template>
          <div class="pg-liste">
            <template x-for="w in webhooks" :key="w.id">
              <div class="pg-webhook" x-bind:class="{ ouvert: ouvert[w.id] }">
                <button type="button" class="pg-ligne" x-on:click="ouvert[w.id] = !ouvert[w.id]">
                  <span class="pg-ligne__heure" x-text="heure(w.recu)"></span>
                  <span class="pg-ligne__quoi" x-text="resumeWebhook(w)"></span>
                  <span class="pg-signe" x-bind:class="classeSignature(w.signature)" x-text="texteSignature(w.signature)"></span>
                </button>
                <div class="pg-webhook__detail" x-show="ouvert[w.id]" x-cloak>
                  <p class="pg-petit">En-têtes</p>
                  <pre x-text="jolie(w.entetes)"></pre>
                  <p class="pg-petit">Le champ data</p>
                  <pre x-text="jolie(w.data)"></pre>
                  <div class="pg-actions"><button type="button" class="bouton bouton--contour" x-on:click="versSignature(w)">Vérifier cette signature moi-même</button></div>
                </div>
              </div>
            </template>
          </div>
        </div>
      </template>

      {{-- 3. Vérifier une signature, dans le navigateur --}}
      <template x-if="cle === 'signature'">
        <div>
          <span class="etiquette">Outils</span>
          <h2 id="signature">Vérifier une signature</h2>
          <p>Collez le champ <code>data</code> d’un webhook (en JSON) et la clé secrète qui l’a signé. Le calcul se fait <strong>dans votre navigateur</strong> : la clé n’est envoyée nulle part.</p>
          <div class="pg-editeur">
            <div class="pg-editeur__tete"><span>Le champ data (JSON)</span><button type="button" x-on:click="exempleSigne()">Un exemple signé</button></div>
            <textarea x-model="sig.data" rows="12" spellcheck="false" aria-label="Le champ data du webhook"></textarea>
          </div>
          <label class="pg-champ"><span>Clé secrète</span><input type="password" x-model="sig.cle" placeholder="tchin_sk_…" autocomplete="off" spellcheck="false"></label>
          <div class="pg-actions"><button type="button" class="bouton bouton--principal" x-on:click="verifierSignature()">Vérifier <span class="fleche" aria-hidden="true">→</span></button></div>
          <template x-if="sig.resultat">
            <div class="pg-verdict" x-bind:class="sig.resultat.ok ? 'bon' : 'faux'">
              <b x-text="sig.resultat.ok ? 'Signature bonne' : 'Signature fausse'"></b>
              <p class="pg-petit">La chaîne signée</p><pre x-text="sig.resultat.chaine"></pre>
              <p class="pg-petit">Attendue (HMAC-SHA256)</p><pre x-text="sig.resultat.attendue"></pre>
              <p class="pg-petit">Reçue</p><pre x-text="sig.resultat.recue || '(aucune)'"></pre>
              <p x-text="sig.resultat.age"></p>
            </div>
          </template>
          <div class="note"><strong>À savoir</strong><div>En démonstration, les webhooks de votre boîte sont signés par la clé de l’application de démonstration, que Tchin garde : la boîte les vérifie pour vous. Pour vous exercer ici, prenez « Un exemple signé » : il est signé avec la clé publique de démonstration <code x-text="cfg.secretDemo"></code>.</div></div>
        </div>
      </template>

      {{-- 4. Tester son serveur --}}
      <template x-if="cle === 'serveur'">
        <div>
          <span class="etiquette">Outils</span>
          <h2 id="serveur">Tester mon serveur</h2>
          <p>Le playground envoie un webhook de paiement à <strong>votre</strong> adresse, comme le ferait Tchin : même format, mêmes en-têtes, signé, avec <code>"mode": "test"</code>. Vous voyez ce que votre serveur répond.</p>
          <label class="pg-champ"><span>Votre adresse (HTTPS)</span><input type="url" x-model="serveur.url" placeholder="https://votre-site.com/webhook-tchin" autocomplete="off" spellcheck="false"></label>
          <div class="pg-choix" role="radiogroup" aria-label="Le webhook à envoyer">
            <button type="button" role="radio" x-bind:aria-checked="serveur.sorte === 'completed'" x-on:click="serveur.sorte = 'completed'">Paiement réussi</button>
            <button type="button" role="radio" x-bind:aria-checked="serveur.sorte === 'failed'" x-on:click="serveur.sorte = 'failed'">Paiement échoué</button>
          </div>
          <div class="pg-actions"><button type="button" class="bouton bouton--principal" x-on:click="testerServeur()" x-bind:disabled="serveur.envoi || !serveur.url.trim()"><span x-text="serveur.envoi ? 'Envoi…' : 'Envoyer le webhook'"></span> <span class="fleche" aria-hidden="true">→</span></button></div>
          <p class="pg-erreur" x-show="serveur.erreur" x-text="serveur.erreur"></p>
          <template x-if="serveur.resultat">
            <div class="pg-reponse">
              <div class="pg-reponse__tete">
                <span class="pg-statut" x-bind:class="classeStatut(serveur.resultat.statut)" x-text="serveur.resultat.statut || '-'"></span>
                <span x-text="serveur.resultat.statut && serveur.resultat.statut < 300 ? 'Votre serveur a bien répondu' : 'Votre serveur doit répondre 200, vite'"></span>
                <small x-text="serveur.resultat.duree + ' ms'"></small>
              </div>
              <p class="pg-petit">Sa réponse</p><pre x-text="serveur.resultat.extrait || '(vide)'"></pre>
              <p class="pg-petit">Le champ data envoyé</p><pre x-text="jolie(serveur.resultat.envoye)"></pre>
            </div>
          </template>
          <div class="note"><strong>La clé de signature</strong><div x-show="cfg.demo">En démonstration, le webhook est signé avec la clé publique <code x-text="cfg.secretDemo"></code> : mettez-la à la place de votre clé secrète le temps de l’essai. Connectez votre compte pour signer avec la vraie clé de votre application.</div><div x-show="!cfg.demo">Le webhook est signé avec la clé secrète de votre application <b x-text="cfg.app ? cfg.app.nom : ''"></b>, comme les vrais.</div></div>
        </div>
      </template>
    </article>
  </section>
</main>

{{-- Téléphone : la pastille et la feuille du sommaire --}}
<button type="button" class="doc-flottant" x-on:click="menuTel = true" aria-haspopup="dialog">
  <span class="doc-flottant__icone" aria-hidden="true"><i></i><i></i><i></i></span>
  <span class="doc-flottant__texte"><small>Playground</small><span x-text="titreCourt()"></span></span>
</button>
<div class="doc-feuille" x-show="menuTel" x-cloak>
  <div class="doc-feuille__voile" x-on:click="menuTel = false"></div>
  <div class="doc-feuille__boite" role="dialog" aria-modal="true" aria-label="Le sommaire du playground">
    <div class="doc-feuille__tete">
      <span class="doc-feuille__image"><img src="/assets/logos/tchin_symbole_orange.svg" alt=""></span>
      <span><strong>Playground Tchin</strong><small x-text="titreCourt()"></small></span>
    </div>
    <ol class="doc-feuille__liste">
      <template x-for="a in cfg.appels" :key="'t' + a.cle">
        <li><a href="#" x-on:click.prevent="choisir(a.cle); menuTel = false" x-bind:aria-current="cle === a.cle ? 'page' : false"><span x-text="a.methode"></span><em x-text="a.titre"></em></a></li>
      </template>
      <template x-for="o in outils" :key="'to' + o.cle">
        <li><a href="#" x-on:click.prevent="choisir(o.cle); menuTel = false" x-bind:aria-current="cle === o.cle ? 'page' : false"><span>•</span><em x-text="o.titre"></em></a></li>
      </template>
    </ol>
    <button type="button" class="doc-feuille__fermer" x-on:click="menuTel = false">Fermer</button>
  </div>
</div>

<div class="pg-toast" x-show="toastTexte" x-cloak x-transition.opacity x-text="toastTexte"></div>
</body>
</html>
