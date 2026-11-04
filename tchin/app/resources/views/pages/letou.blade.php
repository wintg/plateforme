{{--
    Letou, la discussion (21 oct. 2026). Ni barre du bas ni barre latérale de Tchin : la page est à Letou.
    En-tête : à gauche le retour à l'accueil, au centre le titre de la discussion (« Nouvelle discussion »
    tant que Letou ne l'a pas nommée), à droite le menu des discussions. Tout le comportement : js/letou.js.
    Letou prend les états animés du kit Letou v2.0 (images/letou/) : salut, repos, réflexion, recherche, écrit,
    code, attente, chargement, écoute, parle, succès, erreur, incompris, hors ligne, et ses humeurs.
    Le mode live reste dans la page : il prend la place de la barre de saisie.
    Tailles en rem (la racine suit la largeur de l'écran), aucune classe Tailwind nouvelle : styles ci-dessous.
--}}
<x-layouts.base title="Letou">
<x-slot:head>
<style>
    .lt { --ink: #161616; --creme: #FDF6EC; --orange: #E67A1E; --cacao: #3A1C0A; --trait: rgba(22, 22, 22, .1);
          position: fixed; inset: 0; display: flex; flex-direction: column; color: var(--ink); }
    .lt button { -webkit-tap-highlight-color: transparent; }
    .lt-col { width: 100%; max-width: 46rem; margin: 0 auto; padding: 0 1rem; }

    /* ---------- en-tête ---------- */
    .lt-tete { flex: none; padding-top: max(.6rem, env(safe-area-inset-top)); }
    .lt-tete .lt-col { display: flex; align-items: center; gap: .6rem; height: 3.4rem; }
    .lt-rond { flex: none; display: grid; place-items: center; width: 2.6rem; height: 2.6rem; border-radius: 999rem; background: #fff; border: 1px solid var(--trait); color: var(--ink); transition: background .2s, color .2s; }
    .lt-rond:hover { background: var(--ink); color: var(--creme); }
    .lt-rond svg { width: 1.15rem; height: 1.15rem; }
    .lt-titre-page { flex: 1; min-width: 0; text-align: center; line-height: 1.15; }
    .lt-titre-page small { display: block; font-size: .6rem; color: rgba(22, 22, 22, .45); letter-spacing: .1em; text-transform: uppercase; }
    .lt-titre-page span { display: block; font-size: .95rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    /* ---------- le fil ---------- */
    .lt-fil { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: .5rem 0 1rem; }
    .lt-accueil { min-height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 1rem 0 2rem; }
    .lt-accueil > img { width: 8.5rem; height: 8.5rem; }
    .lt-accueil h1 { margin-top: .75rem; font-size: 1.45rem; line-height: 1.2; }
    .lt-accueil p { margin-top: .4rem; font-size: .8rem; color: rgba(22, 22, 22, .55); max-width: 22rem; }
    /* Les thèmes de l'accueil (3 nov. 2026) : des pastilles sur une ligne qui défile sur téléphone. */
    .lt-themes { display: flex; gap: .35rem; margin-top: 1.1rem; max-width: 100%; overflow-x: auto; padding: .1rem .2rem; scrollbar-width: none; }
    .lt-themes::-webkit-scrollbar { display: none; }
    .lt-theme { flex: none; padding: .42rem .85rem; border-radius: 999rem; background: #fff; border: 1px solid var(--trait); font-size: .76rem; color: rgba(22,22,22,.7); transition: background .2s, color .2s; }
    .lt-theme:hover { color: var(--ink); }
    .lt-theme.on { background: var(--ink); border-color: var(--ink); color: var(--creme); }
    /* Les propositions : une liste d'un seul bloc, une par ligne. */
    .lt-idees { margin-top: .8rem; width: 100%; max-width: 30rem; border-radius: 1.3rem; background: #fff; border: 1px solid var(--trait); overflow: hidden; text-align: left; }
    .lt-idee { display: flex; align-items: center; gap: .75rem; width: 100%; padding: .85rem 1rem; font-size: .8rem; line-height: 1.35; text-align: left; transition: background .2s; }
    .lt-idee + .lt-idee { border-top: 1px solid var(--trait); }
    .lt-idee:hover { background: var(--creme); }
    .lt-idee i { flex: none; display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: .7rem; background: var(--creme); color: var(--orange); font-style: normal; }
    .lt-idee i svg { width: 1rem; height: 1rem; }
    .lt-idee span { flex: 1; min-width: 0; }
    .lt-idee b { display: block; font-weight: 400; font-size: .6rem; letter-spacing: .08em; text-transform: uppercase; color: rgba(22,22,22,.45); margin-bottom: .1rem; }
    .lt-idee > svg { flex: none; width: .9rem; height: .9rem; color: rgba(22,22,22,.3); }

    .lt-msg { display: flex; gap: .6rem; margin-top: 1.1rem; }
    .lt-msg--moi { justify-content: flex-end; }
    .lt-bulle { padding: .65rem .95rem; border-radius: 1.3rem 1.3rem .35rem 1.3rem; background: var(--ink); color: var(--creme); font-size: .86rem; line-height: 1.5; white-space: pre-wrap; word-wrap: break-word; }
    .lt-avatar { flex: none; width: 2.1rem; height: 2.1rem; margin-top: .05rem; }
    .lt-corps { min-width: 0; flex: 1; font-size: .88rem; line-height: 1.6; word-wrap: break-word; }
    .lt-corps p { margin: 0; }
    .lt-corps p + p { margin-top: .5rem; }
    .lt-corps .lt-espace { height: .4rem; }
    .lt-corps ul, .lt-corps ol { margin: .4rem 0 .4rem 1.1rem; }
    .lt-corps ul { list-style: disc; } .lt-corps ol { list-style: decimal; }
    .lt-corps li { margin-top: .2rem; } .lt-corps li::marker { color: var(--orange); }
    .lt-corps strong { font-weight: 400; color: var(--cacao); background: rgba(230, 122, 30, .14); padding: 0 .15rem; border-radius: .2rem; }
    .lt-corps a { color: var(--orange); text-decoration: underline; text-underline-offset: .15rem; word-break: break-all; }
    .lt-corps code { font-size: .8rem; background: rgba(22, 22, 22, .06); padding: .05rem .3rem; border-radius: .35rem; }
    .lt-corps .lt-code { margin: .5rem 0; padding: .7rem .85rem; border-radius: .9rem; background: var(--ink); color: var(--creme); font-size: .74rem; overflow-x: auto; white-space: pre; }
    .lt-corps .lt-titre { font-size: .98rem; margin-top: .6rem; }
    .lt-live-tag { display: inline-flex; align-items: center; gap: .25rem; font-size: .6rem; color: rgba(22, 22, 22, .4); margin-bottom: .15rem; }
    .lt-pieces { display: flex; flex-wrap: wrap; gap: .35rem; justify-content: flex-end; margin-bottom: .35rem; }
    .lt-pj { display: flex; align-items: center; gap: .4rem; max-width: 12rem; padding: .3rem .6rem .3rem .3rem; border-radius: .8rem; background: #fff; border: 1px solid var(--trait); font-size: .68rem; }
    .lt-pj i { flex: none; display: grid; place-items: center; width: 1.8rem; height: 1.8rem; border-radius: .55rem; font-style: normal; font-size: .55rem; color: #fff; background: var(--cacao); text-transform: uppercase; }
    .lt-pj span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-vignette { width: 4.6rem; height: 4.6rem; border-radius: .9rem; object-fit: cover; border: 1px solid var(--trait); background: #fff; }
    /* Copier un message */
    .lt-outils-msg { display: flex; gap: .2rem; margin-top: .25rem; }
    .lt-msg--moi .lt-outils-msg { justify-content: flex-end; }
    .lt-copier { display: inline-flex; align-items: center; gap: .3rem; padding: .3rem .5rem; border-radius: 999rem; font-size: .66rem; color: rgba(22,22,22,.45); transition: background .2s, color .2s; }
    .lt-copier:hover { background: rgba(22,22,22,.06); color: var(--ink); }
    .lt-copier svg { width: .85rem; height: .85rem; }

    /* La réflexion visible : ce que Letou a fait pour répondre, à ouvrir d'un toucher. */
    .lt-etapes-bouton { display: inline-flex; align-items: center; gap: .35rem; margin-bottom: .35rem; padding: .25rem .6rem .25rem .45rem; border-radius: 999rem; background: rgba(22,22,22,.05); font-size: .7rem; color: rgba(22,22,22,.6); transition: background .2s; }
    .lt-etapes-bouton:hover { background: rgba(22,22,22,.09); }
    .lt-etapes-bouton svg { width: .8rem; height: .8rem; transition: transform .2s; }
    .lt-etapes { margin: 0 0 .6rem; padding: .2rem 0 .2rem .9rem; border-left: .12rem solid rgba(230, 122, 30, .35); }
    .lt-etape { display: flex; gap: .5rem; padding: .25rem 0; font-size: .74rem; line-height: 1.45; color: rgba(22,22,22,.62); }
    .lt-etape i { flex: none; display: grid; place-items: center; width: 1.25rem; height: 1.25rem; margin-top: .05rem; border-radius: 999rem; background: #fff; border: 1px solid var(--trait); color: var(--orange); font-style: normal; }
    .lt-etape i svg { width: .7rem; height: .7rem; }
    .lt-etape.pensee span { font-style: italic; }

    /* « Letou réfléchit » : le texte qui luit, comme une pensée en cours. */
    .lt-pense { display: inline-block; font-size: .84rem; background: linear-gradient(90deg, rgba(22,22,22,.35) 0%, rgba(22,22,22,.35) 40%, #E67A1E 50%, rgba(22,22,22,.35) 60%, rgba(22,22,22,.35) 100%); background-size: 250% 100%; -webkit-background-clip: text; background-clip: text; color: transparent; animation: lt-lueur 1.6s linear infinite; }
    @keyframes lt-lueur { from { background-position: 125% 0 } to { background-position: -125% 0 } }
    .lt-curseur::after { content: ''; display: inline-block; width: .45rem; height: .9rem; margin-left: .15rem; vertical-align: -.1rem; border-radius: .1rem; background: var(--orange); animation: lt-clin .8s steps(2) infinite; }
    @keyframes lt-clin { 50% { opacity: 0 } }

    /* ---------- la carte d'une action ---------- */
    .lt-carte { margin-top: .7rem; border-radius: 1.2rem; background: #fff; border: 1px solid var(--trait); overflow: hidden; }
    .lt-carte-tete { display: flex; align-items: center; gap: .55rem; padding: .7rem .9rem; border-bottom: 1px solid var(--trait); font-size: .82rem; }
    .lt-carte-tete em { margin-left: auto; font-style: normal; font-size: .62rem; padding: .15rem .5rem; border-radius: 999rem; background: rgba(22,22,22,.06); color: rgba(22,22,22,.6); white-space: nowrap; }
    .lt-carte-tete em.ok { background: rgba(34, 197, 94, .14); color: #15803d; }
    .lt-carte-tete em.non { background: rgba(239, 68, 68, .1); color: #b91c1c; }
    .lt-carte-tete em.att { background: rgba(230, 122, 30, .15); color: #a84a08; }
    .lt-ligne { display: flex; justify-content: space-between; gap: .8rem; padding: .45rem .9rem; font-size: .76rem; }
    .lt-ligne span:first-child { color: rgba(22,22,22,.5); flex: none; }
    .lt-ligne span:last-child { min-width: 0; text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-adresse { display: flex; align-items: center; gap: .4rem; margin: .3rem .6rem .7rem; padding: .35rem .35rem .35rem .8rem; border-radius: 999rem; background: var(--creme); font-size: .72rem; }
    .lt-adresse span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-mini { flex: none; padding: .35rem .7rem; border-radius: 999rem; background: var(--ink); color: var(--creme); font-size: .68rem; }

    /* ---------- la barre du bas ---------- */
    .lt-pied { flex: none; padding: .4rem 0 max(.7rem, env(safe-area-inset-bottom)); }
    .lt-boite { border-radius: 1.6rem; background: #fff; border: 1px solid var(--trait); box-shadow: 0 .6rem 2rem -1rem rgba(58, 28, 10, .35); padding: .55rem; }
    .lt-attaches { display: flex; gap: .4rem; overflow-x: auto; padding: .15rem .15rem .5rem; }
    .lt-attache { position: relative; flex: none; }
    .lt-attache .lt-pj { max-width: 10rem; }
    .lt-attache button { position: absolute; top: -.35rem; right: -.35rem; display: grid; place-items: center; width: 1.25rem; height: 1.25rem; border-radius: 999rem; background: var(--ink); color: var(--creme); }
    .lt-attache button svg { width: .6rem; height: .6rem; }
    .lt-barre-prog { position: absolute; left: .4rem; right: .4rem; bottom: .25rem; height: .18rem; border-radius: 999rem; background: rgba(22,22,22,.1); overflow: hidden; }
    .lt-barre-prog i { display: block; height: 100%; background: var(--orange); transition: width .2s; }
    .lt-saisie { display: block; width: 100%; resize: none; border: 0; outline: 0; background: transparent; font-size: 1rem; line-height: 1.45; padding: .35rem .5rem; max-height: 30vh; color: var(--ink); }
    .lt-saisie::placeholder { color: rgba(22,22,22,.4); }
    .lt-outils { display: flex; align-items: center; gap: .35rem; margin-top: .3rem; }
    .lt-outil { flex: none; display: grid; place-items: center; width: 2.4rem; height: 2.4rem; border-radius: 999rem; color: rgba(22,22,22,.7); transition: background .2s, color .2s; }
    .lt-outil:hover { background: rgba(22,22,22,.06); color: var(--ink); }
    .lt-outil svg { width: 1.2rem; height: 1.2rem; }
    .lt-live-bouton { display: flex; align-items: center; gap: .35rem; height: 2.4rem; padding: 0 .85rem; border-radius: 999rem; background: rgba(230, 122, 30, .12); color: #a84a08; font-size: .74rem; }
    .lt-live-bouton svg { width: 1.05rem; height: 1.05rem; }
    .lt-envoi { flex: none; display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: 999rem; background: var(--ink); color: var(--creme); transition: opacity .2s, transform .2s; }
    .lt-envoi:disabled { opacity: .25; }
    .lt-envoi svg { width: 1.1rem; height: 1.1rem; }
    .lt-note { margin-top: .4rem; text-align: center; font-size: .6rem; color: rgba(22,22,22,.38); }
    .lt-erreur { margin: .2rem .4rem .5rem; padding: .5rem .8rem; border-radius: .9rem; background: rgba(239, 68, 68, .08); color: #b91c1c; font-size: .74rem; }

    /* dictée */
    .lt-dictee { display: flex; align-items: center; gap: .5rem; height: 3rem; padding: 0 .3rem; }
    .lt-dictee > img { flex: none; width: 2.2rem; height: 2.2rem; }
    .lt-ondes { flex: 1; min-width: 0; display: flex; align-items: center; gap: .14rem; height: 2rem; }
    .lt-ondes i { flex: 1; border-radius: 999rem; background: var(--ink); min-height: .15rem; transition: height .08s; }

    /* questions, code, Tchin PIN dans la barre */
    .lt-q { padding: .35rem .35rem .2rem; }
    .lt-q-tete { display: flex; align-items: center; gap: .55rem; padding: 0 .2rem .6rem; font-size: .82rem; }
    .lt-q-tete img { flex: none; width: 1.9rem; height: 1.9rem; }
    .lt-choix { display: flex; flex-direction: column; border-radius: 1rem; overflow: hidden; background: var(--creme); }
    .lt-choix button { display: flex; align-items: center; gap: .6rem; width: 100%; padding: .7rem .85rem; text-align: left; font-size: .82rem; transition: background .2s, color .2s; }
    .lt-choix button + button { border-top: 1px solid var(--trait); }
    .lt-choix button:hover, .lt-choix button.pris { background: var(--ink); color: var(--creme); }
    .lt-choix button i { flex: none; display: grid; place-items: center; width: 1.4rem; height: 1.4rem; border-radius: .45rem; background: #fff; color: var(--ink); font-style: normal; font-size: .68rem; }
    .lt-ligne-saisie { display: flex; align-items: center; gap: .4rem; margin-top: .45rem; padding: .25rem .25rem .25rem .85rem; border-radius: 999rem; border: 1px solid var(--trait); }
    .lt-ligne-saisie input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; font-size: 1rem; padding: .35rem 0; }
    .lt-actions { display: flex; gap: .4rem; margin-top: .5rem; }
    .lt-btn { flex: 1; padding: .75rem; border-radius: 999rem; font-size: .82rem; text-align: center; transition: background .2s, opacity .2s; }
    .lt-btn--noir { background: var(--ink); color: var(--creme); }
    .lt-btn--clair { background: rgba(22,22,22,.06); }
    .lt-btn:disabled { opacity: .4; }

    /* l'action en entier dans la barre */
    .lt-q-detail { margin: .45rem 0 .2rem; padding: .55rem .8rem; border-radius: 1rem; background: rgba(22,22,22,.04); }
    .lt-q-detail > p { font-size: .84rem; margin-bottom: .2rem; }
    .lt-q-detail .lt-ligne { padding: .18rem 0; font-size: .76rem; }

    /* le clavier du Tchin PIN (pages/letou/clavier) */
    .lt-pin-points { display: flex; justify-content: center; gap: .75rem; padding: .3rem 0 .1rem; }
    .lt-pin-points i { width: .85rem; height: .85rem; border-radius: 999rem; box-shadow: inset 0 0 0 .12rem rgba(22,22,22,.25); transition: background .15s, box-shadow .15s; }
    .lt-pin-points i.plein { background: var(--orange); box-shadow: none; }
    .lt-secoue { animation: lt-secoue .4s; }
    @keyframes lt-secoue { 20%, 60% { transform: translateX(-.4rem) } 40%, 80% { transform: translateX(.4rem) } }
    .lt-pin-msg { text-align: center; font-size: .72rem; color: #b91c1c; min-height: 1.1rem; margin-top: .3rem; }
    .lt-clavier { display: grid; grid-template-columns: repeat(3, 1fr); gap: .45rem; margin-top: .3rem; transition: opacity .2s; }
    .lt-clavier.lt-occupe { opacity: .3; pointer-events: none; }
    .lt-clavier button { height: 2.9rem; border-radius: 999rem; background: #fff; box-shadow: inset 0 0 0 1px var(--trait); font-size: 1.1rem; user-select: none; transition: transform .1s, background .15s, color .15s; }
    .lt-clavier button:active { transform: scale(.95); background: var(--ink); color: var(--creme); }
    .lt-clavier .lt-touche-bio { display: grid; place-items: center; background: var(--ink); color: var(--creme); box-shadow: none; }
    .lt-clavier .lt-touche-eff { display: grid; place-items: center; background: transparent; box-shadow: none; color: rgba(22,22,22,.6); }
    .lt-clavier svg { width: 1.3rem; height: 1.3rem; }
    .lt-boite .lt-clavier button { background: var(--creme); }
    .lt-boite .lt-clavier .lt-touche-bio { background: var(--ink); }
    .lt-boite .lt-clavier .lt-touche-eff { background: transparent; }

    /* ---------- le mode live, dans la barre du bas ---------- */
    .lt-livebar { display: flex; align-items: center; gap: .6rem; padding: .2rem .2rem .2rem .3rem; }
    .lt-livebar > img { flex: none; width: 3.3rem; height: 3.3rem; transform: scale(var(--s, 1)); transition: transform .12s; }
    .lt-livebar-texte { flex: 1; min-width: 0; line-height: 1.3; }
    .lt-livebar-texte b { display: block; font-weight: 400; font-size: .82rem; }
    .lt-livebar-texte span { display: block; font-size: .7rem; color: rgba(22,22,22,.5); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .lt-livebar-rond { flex: none; display: grid; place-items: center; width: 2.9rem; height: 2.9rem; border-radius: 999rem; background: var(--creme); color: var(--ink); transition: background .2s, color .2s; }
    .lt-livebar-rond.coupe { background: #ef4444; color: #fff; }
    .lt-livebar-rond.fin { background: var(--ink); color: var(--creme); }
    .lt-livebar-rond svg { width: 1.2rem; height: 1.2rem; }

    /* ---------- la barre latérale des discussions ---------- */
    .lt-voile { position: fixed; inset: 0; z-index: 60; background: rgba(22, 22, 22, .45); backdrop-filter: blur(3px); }
    .lt-panneau { position: fixed; top: 0; right: 0; bottom: 0; z-index: 61; width: 86%; max-width: 22rem; display: flex; flex-direction: column; background: var(--creme); box-shadow: -1rem 0 3rem -1rem rgba(0,0,0,.3); padding-top: max(.8rem, env(safe-area-inset-top)); border-radius: 1.6rem 0 0 1.6rem; }
    .lt-panneau-tete { display: flex; align-items: center; gap: .6rem; padding: 0 1rem .8rem; }
    .lt-panneau-tete img { flex: none; width: 2.4rem; height: 2.4rem; }
    .lt-panneau-tete p { flex: 1; min-width: 0; font-size: 1.05rem; line-height: 1.15; }
    .lt-panneau-tete p span { display: block; font-size: .66rem; color: rgba(22,22,22,.45); }
    .lt-chercher { display: flex; align-items: center; gap: .5rem; margin: 0 1rem .5rem; padding: 0 .9rem; height: 2.6rem; border-radius: 999rem; background: #fff; border: 1px solid var(--trait); }
    .lt-chercher svg { flex: none; width: .95rem; height: .95rem; color: rgba(22,22,22,.4); }
    .lt-chercher input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; font-size: 1rem; }
    .lt-nouvelle { display: flex; align-items: center; gap: .55rem; margin: 0 1rem .4rem; padding: .7rem .9rem; border-radius: 999rem; background: var(--ink); color: var(--creme); font-size: .82rem; }
    .lt-nouvelle svg { width: 1rem; height: 1rem; }
    .lt-liste { flex: 1; overflow-y: auto; padding: 0 .6rem 1rem; }
    .lt-groupe { padding: .9rem .6rem .35rem; font-size: .6rem; letter-spacing: .1em; text-transform: uppercase; color: rgba(22,22,22,.4); }
    .lt-bloc { border-radius: 1.1rem; background: #fff; border: 1px solid var(--trait); overflow: hidden; }
    .lt-item { position: relative; display: flex; align-items: center; gap: .2rem; transition: background .2s; }
    .lt-item + .lt-item { border-top: 1px solid var(--trait); }
    .lt-item:hover { background: rgba(253, 246, 236, .7); }
    .lt-item.actif::before { content: ''; position: absolute; left: 0; top: .55rem; bottom: .55rem; width: .2rem; border-radius: 0 999rem 999rem 0; background: var(--orange); }
    .lt-item > button:first-child { flex: 1; min-width: 0; display: flex; align-items: center; gap: .5rem; padding: .7rem .4rem .7rem .85rem; text-align: left; font-size: .8rem; }
    .lt-item > button:first-child span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-item svg { flex: none; width: .85rem; height: .85rem; color: rgba(22,22,22,.45); }
    .lt-item .lt-plus { flex: none; display: grid; place-items: center; width: 2.2rem; height: 2.2rem; margin-right: .2rem; border-radius: 999rem; color: rgba(22,22,22,.5); }
    .lt-item .lt-plus:hover { background: var(--creme); }
    .lt-vide { padding: 2rem 1rem; text-align: center; font-size: .78rem; color: rgba(22,22,22,.45); }
    .lt-moi { display: flex; align-items: center; gap: .6rem; margin: 0 1rem; padding: .8rem 0 max(.9rem, env(safe-area-inset-bottom)); border-top: 1px solid var(--trait); font-size: .8rem; }
    .lt-moi i { flex: none; display: grid; place-items: center; width: 2.1rem; height: 2.1rem; border-radius: 999rem; background: var(--ink); color: var(--creme); font-style: normal; font-size: .8rem; text-transform: uppercase; }
    .lt-moi span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-moi span small { display: block; font-size: .64rem; color: rgba(22,22,22,.45); }

    /* ---------- les feuilles (sans trait ni croix ; image et titre à gauche ; Fermer) ---------- */
    .lt-feuille-fond { position: fixed; inset: 0; z-index: 80; display: flex; align-items: flex-end; justify-content: center; padding: .75rem; background: rgba(22,22,22,.5); backdrop-filter: blur(3px); }
    @media (min-width: 640px) { .lt-feuille-fond { align-items: center; } }
    .lt-feuille { width: 100%; max-width: 24rem; max-height: 70vh; border-radius: 2rem; background: var(--creme); padding: 1.4rem; box-shadow: 0 1rem 3rem -1rem rgba(0,0,0,.4); }
    .lt-feuille-tete { display: flex; align-items: center; gap: .8rem; }
    .lt-feuille-tete img { width: 3rem; height: 3rem; flex: none; }
    .lt-feuille-tete p { font-size: 1.05rem; line-height: 1.2; min-width: 0; }
    .lt-feuille-tete span { display: block; font-size: .72rem; color: rgba(22,22,22,.5); margin-top: .15rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-menu { margin-top: 1rem; display: flex; flex-direction: column; border-radius: 1.1rem; background: #fff; overflow: hidden; }
    .lt-menu button { display: flex; align-items: center; gap: .7rem; padding: .85rem .95rem; font-size: .84rem; text-align: left; }
    .lt-menu button + button { border-top: 1px solid var(--trait); }
    .lt-menu button svg { width: 1.1rem; height: 1.1rem; color: rgba(22,22,22,.6); }
    .lt-menu button.rouge { color: #b91c1c; } .lt-menu button.rouge svg { color: #b91c1c; }
    .lt-champ { width: 100%; margin-top: 1rem; padding: .8rem 1rem; border-radius: 999rem; border: 1px solid var(--trait); background: #fff; outline: 0; font-size: 1rem; }
    .lt-texte-feuille { margin-top: .8rem; font-size: .8rem; line-height: 1.55; color: rgba(22,22,22,.65); }

    /* ---------- v3 (21 oct. 2026) : ordinateur comme Claude, outils des messages, graphiques, fichiers, commandes ---------- */
    .lt-principal { flex: 1; min-width: 0; min-height: 0; display: flex; flex-direction: column; }
    @media (min-width: 1024px) {
        .lt { flex-direction: row-reverse; }
        .lt-seulement-tel { display: none !important; }
        .lt-panneau { position: relative; z-index: 1; width: 18.5rem; max-width: none; flex: none; border-radius: 0; box-shadow: none; border-right: 1px solid var(--trait); background: rgba(253, 246, 236, .85); padding-top: 1rem; }
        .lt-col { max-width: 48rem; padding: 0 2rem; }
        .lt-tete .lt-col { height: 4rem; }
        .lt-msg { margin-top: 1.4rem; }
    }
    .lt-outils-msg { flex-wrap: wrap; }
    .lt-copier.on { color: var(--orange); }
    .lt-icone { font-size: 0; gap: 0; padding: .4rem .5rem; }
    .lt-icone svg { width: .95rem; height: .95rem; }
    .lt-copier.lt-ecoute { color: var(--orange); }
    .lt-edition { width: 100%; min-width: 16rem; }
    .lt-edition textarea { width: 100%; padding: .7rem .9rem; border-radius: 1rem; border: 1px solid var(--orange); background: #fff; font-size: 1rem; line-height: 1.45; outline: 0; resize: vertical; }
    .lt-stop { background: var(--ink); }
    .lt-stop svg { width: .95rem; height: .95rem; }
    .lt-graphe { margin-top: .7rem; padding: .8rem .9rem .7rem; border-radius: 1.2rem; background: #fff; border: 1px solid var(--trait); }
    .lt-graphe-titre { font-size: .8rem; margin-bottom: .4rem; }
    .lt-graphe-titre small { color: rgba(22,22,22,.45); font-size: .66rem; }
    .lt-graphe > svg { width: 100%; height: auto; max-height: 16rem; display: block; }
    .lt-legendes { display: flex; flex-wrap: wrap; gap: .3rem .8rem; margin-top: .4rem; font-size: .66rem; color: rgba(22,22,22,.6); }
    .lt-legendes span { display: inline-flex; align-items: center; gap: .3rem; }
    .lt-legendes i, .lt-leg i { width: .55rem; height: .55rem; border-radius: .15rem; display: inline-block; flex: none; }
    .lt-graphe-rond { display: flex; align-items: center; gap: .9rem; }
    .lt-graphe-rond svg { width: 7.5rem; height: 7.5rem; flex: none; }
    .lt-graphe-rond > div { flex: 1; min-width: 0; }
    .lt-leg { display: flex; align-items: center; gap: .4rem; padding: .2rem 0; font-size: .7rem; }
    .lt-leg span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-leg b { font-weight: 400; color: rgba(22,22,22,.55); white-space: nowrap; }
    .lt-fichier { display: flex; align-items: center; gap: .7rem; margin-top: .7rem; padding: .7rem .9rem; border-radius: 1.1rem; background: #fff; border: 1px solid var(--trait); text-decoration: none !important; color: var(--ink) !important; transition: border-color .2s; }
    .lt-fichier:hover { border-color: var(--orange); }
    .lt-fichier i { flex: none; display: grid; place-items: center; width: 2.4rem; height: 2.4rem; border-radius: .7rem; background: var(--cacao); color: #fff; font-style: normal; font-size: .62rem; }
    .lt-fichier span { flex: 1; min-width: 0; }
    .lt-fichier b { display: block; font-weight: 400; font-size: .8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-fichier small { display: block; font-size: .64rem; color: rgba(22,22,22,.45); }
    .lt-fichier svg { flex: none; width: 1.1rem; height: 1.1rem; color: var(--orange); }
    .lt-retenu { display: inline-flex; align-items: center; gap: .4rem; margin-top: .6rem; padding: .3rem .7rem .3rem .3rem; border-radius: 999rem; background: rgba(230,122,30,.1); font-size: .7rem; color: #a84a08; }
    .lt-retenu img { width: 1.4rem; height: 1.4rem; }
    .lt-slash { display: flex; flex-direction: column; max-height: 16rem; overflow-y: auto; margin: 0 0 .45rem; border-radius: 1.1rem; background: var(--creme); }
    .lt-slash button { display: flex; align-items: center; gap: .6rem; padding: .55rem .8rem; text-align: left; font-size: .8rem; }
    .lt-slash button + button { border-top: 1px solid var(--trait); }
    .lt-slash button.actif, .lt-slash button:hover { background: var(--ink); color: var(--creme); }
    .lt-slash code { flex: none; min-width: 5.5rem; font-size: .74rem; color: var(--orange); }
    .lt-raccourcis { display: flex; gap: .4rem; margin: 0 1rem .6rem; }
    .lt-raccourcis button { flex: 1; display: flex; align-items: center; justify-content: center; gap: .4rem; padding: .6rem; border-radius: 999rem; background: #fff; border: 1px solid var(--trait); font-size: .76rem; }
    .lt-raccourcis svg { width: .95rem; height: .95rem; color: var(--orange); }
    .lt-menu-lien { display: flex; align-items: center; gap: .7rem; padding: .85rem .95rem; font-size: .84rem; border-top: 1px solid var(--trait); color: inherit; text-decoration: none; }
    .lt-menu-lien svg { width: 1.1rem; height: 1.1rem; color: rgba(22,22,22,.6); }
    .lt-liste-feuille { margin-top: 1rem; border-radius: 1.1rem; background: #fff; overflow: hidden; }
    .lt-liste-feuille > div { display: flex; align-items: center; gap: .6rem; padding: .7rem .9rem; font-size: .8rem; }
    .lt-liste-feuille > div + div { border-top: 1px solid var(--trait); }
    .lt-liste-feuille span { flex: 1; min-width: 0; }
    .lt-liste-feuille small { display: block; font-size: .64rem; color: rgba(22,22,22,.45); }
    .lt-liste-feuille button { flex: none; display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 999rem; color: #b91c1c; }
    .lt-liste-feuille button svg { width: 1rem; height: 1rem; }
    .lt-puces { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .7rem; }
    .lt-puce { padding: .45rem .75rem; border-radius: 999rem; background: #fff; border: 1px solid var(--trait); font-size: .74rem; transition: background .2s, color .2s; }
    .lt-puce.on { background: var(--ink); color: var(--creme); border-color: var(--ink); }
    .lt-zone { width: 100%; margin-top: .7rem; padding: .75rem 1rem; border-radius: 1.1rem; border: 1px solid var(--trait); background: #fff; outline: 0; font-size: 1rem; line-height: 1.45; resize: none; }
    .lt-etiquette { margin-top: .9rem; font-size: .66rem; letter-spacing: .08em; text-transform: uppercase; color: rgba(22,22,22,.45); }
    .lt-toasts { position: fixed; top: max(.75rem, env(safe-area-inset-top)); left: 0; right: 0; z-index: 250; display: flex; flex-direction: column; align-items: center; gap: .4rem; padding: 0 .75rem; pointer-events: none; }
    .lt-toast { pointer-events: auto; max-width: 24rem; width: 100%; padding: .75rem 1rem; border-radius: 1rem; background: var(--ink); color: var(--creme); font-size: .8rem; box-shadow: 0 .6rem 2rem -.8rem rgba(0,0,0,.5); }
    .lt-toast.erreur { border-left: .25rem solid #ef4444; } .lt-toast.ok { border-left: .25rem solid #22c55e; }
</style>
</x-slot:head>

<script src="{{ rtrim(config('tchin.url', 'https://tchin.tech'), '/') }}/js/letou.js?v={{ @filemtime(base_path('../public_html/js/letou.js')) ?: '1' }}"></script>

<div class="lt motif" x-data="letouPage(@js($cfg))" x-on:keydown.window="clavierPhysique($event)"
     x-init="grand = window.matchMedia('(min-width: 1024px)').matches; window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { grand = e.matches })"
     x-on:dragover.prevent="" x-on:drop.prevent="ajouter($event.dataTransfer.files)">

    {{-- Les notifications : le MÊME dessin que partout dans Tchin (components/layouts/app) : la pastille de couleur
         et le texte sur l'encre, qui tombent du haut ; on les touche pour les fermer. --}}
    <div x-data="{ liste: [], n: 0,
            init() { window.toast = (t, g, plus) => this.ajouter(t, g, plus) },
            ajouter(texte, genre, plus) {
                texte = String(texte ?? '').trim();
                if (!texte) { return }
                const id = ++this.n;
                plus = plus || {};
                this.liste.push({ id: id, texte: texte, genre: genre || 'ok', titre: plus.titre || '', vu: false, parti: false });
                setTimeout(() => { const t = this.liste.find((x) => x.id === id); if (t) { t.vu = true } }, 20);
                setTimeout(() => this.retirer(id), Math.min(10000, Math.max(4200, 1500 + texte.length * 55)));
            },
            retirer(id) {
                const t = this.liste.find((x) => x.id === id);
                if (!t || t.parti) { return }
                t.parti = true; t.vu = false;
                setTimeout(() => { this.liste = this.liste.filter((x) => x.id !== id) }, 300);
            } }"
         class="pointer-events-none fixed inset-x-0 top-0 z-[250] flex flex-col items-center gap-2 px-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
        <template x-for="t in liste" :key="t.id">
            <div role="status" x-on:click="retirer(t.id)"
                 x-bind:class="t.vu ? 'translate-y-0 opacity-100' : '-translate-y-6 opacity-0'"
                 class="pointer-events-auto flex w-full max-w-sm cursor-pointer select-none items-center gap-3 rounded-2xl bg-ink px-4 py-3 text-sm text-brand-50 shadow-warm transition duration-300">
                <span x-bind:class="{ 'bg-green-500': t.genre === 'ok', 'bg-red-500': t.genre === 'erreur', 'bg-brand-300': t.genre === 'info' }"
                      class="grid h-6 w-6 shrink-0 place-items-center rounded-full text-ink">
                    <svg x-show="t.genre === 'ok'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <svg x-show="t.genre === 'erreur'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg>
                    <svg x-show="t.genre === 'info'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M12 11v6M12 7.5v.5" stroke-linecap="round"/></svg>
                </span>
                <span class="min-w-0 flex-1 leading-snug">
                    <span x-show="t.titre" class="block text-[0.6667rem] text-brand-50/55" x-text="t.titre"></span>
                    <span class="block" x-text="t.texte"></span>
                </span>
            </div>
        </template>
    </div>

    <div class="lt-principal">
    {{-- ===== EN-TÊTE ===== --}}
    <header class="lt-tete">
        <div class="lt-col">
            <a href="{{ route('dashboard') }}" class="lt-rond" aria-label="Retour à l’accueil">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
            </a>
            <p class="lt-titre-page"><small x-text="qui()">Letou</small><span x-text="titre()"></span></p>
            <button type="button" class="lt-rond lt-seulement-tel" x-on:click="panneau = true" aria-label="Mes discussions">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
            </button>
        </div>
    </header>

    {{-- ===== LE FIL ===== --}}
    <div class="lt-fil" x-ref="fil">
        <div class="lt-col" style="height: 100%">
            {{-- Une discussion neuve : Letou salue, 3 propositions au hasard --}}
            <template x-if="!messages.length && !charge">
                <div class="lt-accueil">
                    <img x-bind:src="image(etat())" alt="" width="320" height="320">
                    <h1 x-text="bonjour()"></h1>
                    <p x-show="!cfg.suspendu">Je suis Letou. Posez-moi vos questions d’argent, ou demandez-moi de le faire pour vous.</p>
                    <p x-show="cfg.suspendu" x-cloak>Votre compte est suspendu. Je vous explique pourquoi et je vous aide à demander son déblocage : votre argent reste en sécurité.</p>
                    {{-- Les thèmes (3 nov. 2026) : un toucher change les idées --}}
                    <div class="lt-themes" x-show="!cfg.suspendu" role="tablist" aria-label="Thèmes">
                        <template x-for="g in themes" :key="g">
                            <button type="button" class="lt-theme" role="tab" x-bind:aria-selected="(theme === g).toString()" x-bind:class="{ on: theme === g }" x-on:click="choisirTheme(g)" x-text="g"></button>
                        </template>
                    </div>
                    <div class="lt-idees">
                        <template x-for="x in idees" :key="x.t">
                            <button type="button" class="lt-idee" x-on:click="suggestion(x.q)">
                                <i x-html="x.i"></i>
                                <span><b x-text="x.g"></b><span x-text="x.t"></span></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </template>
                    </div>
                </div>
            </template>
            <template x-if="charge">
                <div class="lt-accueil"><img x-bind:src="image('chargement')" alt="" width="320" height="320" style="width: 4rem; height: 4rem"></div>
            </template>

            <template x-for="(m, i) in messages" :key="m.id">
                <div>
                    {{-- Le marchand --}}
                    <template x-if="m.role === 'moi'">
                        <div class="lt-msg lt-msg--moi">
                            <div style="max-width: 82%; display: flex; flex-direction: column; align-items: flex-end;">
                                <div class="lt-pieces" x-show="m.pieces && m.pieces.length">
                                    <template x-for="p in m.pieces" :key="'p' + (p.id || p.nom)">
                                        <a x-bind:href="p.url" target="_blank" rel="noopener">
                                            <img x-show="p.genre === 'image'" x-bind:src="p.url" alt="" class="lt-vignette" loading="lazy">
                                            <span x-show="p.genre !== 'image'" class="lt-pj"><i x-text="p.genre === 'pdf' ? 'PDF' : (p.nom.split('.').pop() || 'doc').slice(0, 4)"></i><span x-text="p.nom"></span></span>
                                        </a>
                                    </template>
                                </div>
                                <span x-show="m.live" class="lt-live-tag">à voix haute</span>
                                <div class="lt-bulle" x-show="m.texte && !m.edition" x-text="m.texte"></div>
                                {{-- Modifier son dernier message : la suite repart de lui --}}
                                <template x-if="m.edition">
                                    <div class="lt-edition">
                                        <textarea data-edition x-model="m.brouillon" rows="3" x-on:keydown.enter.prevent="if (!$event.shiftKey) { validerEdition(m) }"></textarea>
                                        <div class="lt-actions" style="margin-top: .4rem">
                                            <button type="button" class="lt-btn lt-btn--clair" x-on:click="m.edition = false">Annuler</button>
                                            <button type="button" class="lt-btn lt-btn--noir" x-on:click="validerEdition(m)">Renvoyer</button>
                                        </div>
                                    </div>
                                </template>
                                <div class="lt-outils-msg" x-show="m.texte && !m.edition">
                                    <button type="button" class="lt-copier" x-on:click="copier(m.texte)" aria-label="Copier le message">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg>Copier
                                    </button>
                                    <button type="button" class="lt-copier" x-show="dernierMoi() === m && !envoi && !actionEnvoi" x-on:click="editer(m)" aria-label="Modifier le message">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3z"/></svg>Modifier
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Letou --}}
                    <template x-if="m.role === 'letou'">
                        <div class="lt-msg">
                            <img class="lt-avatar" x-bind:src="image(i === messages.length - 1 ? etat() : 'repos')" alt="" width="320" height="320">
                            <div class="lt-corps">
                                <span x-show="m.live" class="lt-live-tag">à voix haute</span>
                                {{-- La réflexion : ce qu'il a lu et fait, comme les étapes d'un assistant qui travaille --}}
                                <template x-if="m.etapes && m.etapes.length">
                                    <div>
                                        <button type="button" class="lt-etapes-bouton" x-on:click="m.ouvert = !m.ouvert" x-bind:aria-expanded="m.ouvert ? 'true' : 'false'">
                                            <img x-bind:src="image('reflexion')" alt="" width="320" height="320" style="width: 1.1rem; height: 1.1rem">
                                            <span x-text="'Réflexion · ' + m.etapes.length + ' étape' + (m.etapes.length > 1 ? 's' : '')"></span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" x-bind:style="{ transform: m.ouvert ? 'rotate(90deg)' : 'none' }"><path d="M9 5l7 7-7 7"/></svg>
                                        </button>
                                        <div class="lt-etapes" x-show="m.ouvert" x-cloak x-transition.opacity>
                                            <template x-for="(e, k) in m.etapes" :key="k">
                                                <div class="lt-etape" x-bind:class="e.genre">
                                                    <i x-html="iconeEtape(e.genre)"></i><span x-text="e.texte"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="m.direct && !m.texte"><span class="lt-pense" x-text="libellePensee()"></span></template>
                                <div x-html="md(affiche(m))" x-bind:class="{ 'lt-curseur': m.tape !== undefined || (m.direct && m.texte) }"></div>
                                {{-- Ses graphiques, ses fichiers, ce qu'il a retenu --}}
                                <template x-for="(v, k) in (m.visuels || [])" :key="'v' + k">
                                    <div>
                                        <div x-show="v.type === 'graphique'" x-html="v.type === 'graphique' ? graphique(v) : ''"></div>
                                        <a x-show="v.type === 'fichier'" class="lt-fichier" x-bind:href="v.url || '#'" x-bind:download="v.nom">
                                            <i x-text="(v.format || '').toUpperCase()"></i>
                                            <span><b x-text="v.nom"></b><small x-text="v.taille ? taille(v.taille) : ''"></small></span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14"/></svg>
                                        </a>
                                        <p x-show="v.type === 'memoire'" class="lt-retenu"><img x-bind:src="image('clin-doeil')" alt="" width="320" height="320"><span x-text="'Retenu : ' + v.texte"></span></p>
                                    </div>
                                </template>

                                {{-- Une action proposée --}}
                                <template x-if="m.carte && m.carte.type === 'action' && (m.tape === undefined)">
                                    <div class="lt-carte">
                                        <div class="lt-carte-tete">
                                            <span x-text="m.carte.titre"></span>
                                            <em x-bind:class="{ ok: m.carte.statut === 'fait', non: m.carte.statut === 'annule' || m.carte.statut === 'echoue', att: m.carte.statut === 'attente' }"
                                                x-text="({ attente: 'À confirmer', fait: 'Fait', annule: 'Annulé', echoue: 'Pas fait' })[m.carte.statut] || ''"></em>
                                        </div>
                                        <template x-for="l in m.carte.lignes" :key="l[0]">
                                            <div class="lt-ligne"><span x-text="l[0]"></span><span x-text="l[1]"></span></div>
                                        </template>
                                        <template x-if="m.carte.outil === 'montrer_cles' && m.carte.statut === 'fait'">
                                    <div class="lt-ligne" style="gap: .5rem; align-items: center">
                                        <span style="min-width: 0; word-break: break-all; font-family: ui-monospace, Menlo, monospace; font-size: .72rem" x-text="m.carte.secret || 'Clé secrète : touchez Afficher (une seule fois)'"></span>
                                        <button type="button" class="lt-mini" x-show="!m.carte.secret" x-on:click="voirCle(m.carte)">Afficher</button>
                                        <button type="button" class="lt-mini" x-show="m.carte.secret" x-on:click="copier(m.carte.secret)">Copier</button>
                                    </div>
                                </template>
                                <template x-if="m.carte.resultat && m.carte.resultat.adresse">
                                            <div class="lt-adresse">
                                                <span x-text="m.carte.resultat.adresse"></span>
                                                <button type="button" class="lt-mini" x-on:click="copier(m.carte.resultat.adresse)">Copier</button>
                                                <button type="button" class="lt-mini" style="background: var(--orange)" x-on:click="partager(m.carte.resultat.adresse)">Partager</button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                {{-- Une question posée (la réponse se donne dans la barre du bas) --}}
                                <template x-if="m.carte && (m.carte.type === 'question' || m.carte.type === 'code') && m.tape === undefined">
                                    <p style="margin-top: .5rem; font-size: .84rem;" x-text="m.carte.question"></p>
                                </template>
                                {{-- Sous la réponse : copier, utile ou pas, écouter, régénérer --}}
                                <div class="lt-outils-msg" x-show="m.texte && m.tape === undefined && !m.direct">
                                    <button type="button" class="lt-copier lt-icone" x-on:click="copier(m.texte)" aria-label="Copier la réponse">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg>Copier
                                    </button>
                                    <template x-if="typeof m.id === 'number'">
                                        <span style="display: contents">
                                            <button type="button" class="lt-copier lt-icone" x-bind:class="{ on: m.avis === 1 }" x-on:click="noter(m, 1)" aria-label="Réponse utile">
                                                <svg viewBox="0 0 24 24" x-bind:fill="m.avis === 1 ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11H4V10h3zm0 0 4-7a2 2 0 0 1 3 2l-1 5h6a2 2 0 0 1 2 2.3l-1.4 7A2 2 0 0 1 17.6 21H7"/></svg>
                                            </button>
                                            <button type="button" class="lt-copier lt-icone" x-bind:class="{ on: m.avis === -1 }" x-on:click="noter(m, -1)" aria-label="Réponse pas utile">
                                                <svg viewBox="0 0 24 24" x-bind:fill="m.avis === -1 ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 14V3h3v11h-3zm0 0-4 7a2 2 0 0 1-3-2l1-5H5a2 2 0 0 1-2-2.3l1.4-7A2 2 0 0 1 6.4 3H17"/></svg>
                                            </button>
                                            <button type="button" class="lt-copier lt-icone" x-bind:class="{ 'lt-ecoute': lecture && lecture.id === m.id }" x-on:click="ecouter(m)" x-bind:aria-label="lecture && lecture.id === m.id ? 'Arrêter la lecture' : 'Écouter la réponse'">
                                                <svg x-show="!(lecture && lecture.id === m.id)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H3v6h3l5 4V5zM15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                                                <svg x-show="lecture && lecture.id === m.id" viewBox="0 0 24 24" fill="currentColor"><rect x="7" y="7" width="10" height="10" rx="2"/></svg>
                                                <span x-text="lecture && lecture.id === m.id ? (lecture.charge ? 'Préparation…' : 'Arrêter') : 'Écouter'"></span>
                                            </button>
                                            <button type="button" class="lt-copier lt-icone" x-show="dernierLetou() === m && !envoi && !actionEnvoi" x-on:click="regenerer(m)" aria-label="Une autre réponse">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 0 0-14.9-3.5M4 4v4h4M4 13a8 8 0 0 0 14.9 3.5M20 20v-4h-4"/></svg>Régénérer
                                            </button>
                                        </span>
                                    </template>
                                </div>

                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Letou réfléchit (ou lit les documents), avant que sa réponse commence --}}
            <div class="lt-msg" x-show="pensee && !(messages.length && messages[messages.length - 1].direct)" x-cloak>
                <img class="lt-avatar" x-bind:src="image(etat())" alt="" width="320" height="320">
                <div class="lt-corps" style="padding-top: .3rem"><span class="lt-pense" x-text="libellePensee()"></span></div>
            </div>
        </div>
    </div>

    {{-- ===== LA BARRE DU BAS ===== --}}
    <footer class="lt-pied">
        <div class="lt-col">
            <p class="lt-erreur" x-show="erreur" x-cloak x-text="erreur"></p>
            <div class="lt-boite">

                {{-- 0. Le mode live : Letou qui écoute ou parle, le micro et le retour au chat, sur une ligne --}}
                <template x-if="live.actif">
                    <div>
                        {{-- Une action demandée à voix haute : la confirmation, ici --}}
                        <template x-if="live.carte">
                            <div class="lt-q">
                                <div class="lt-carte" style="margin: 0 0 .5rem">
                                    <div class="lt-carte-tete"><span x-text="live.carte.titre"></span><em class="att">À confirmer</em></div>
                                    <template x-for="l in live.carte.lignes" :key="l[0]"><div class="lt-ligne"><span x-text="l[0]"></span><span x-text="l[1]"></span></div></template>
                                </div>
                                <template x-if="live.carte.pin">
                                    <div>@include('pages.letou-clavier', ['cible' => 'live'])</div>
                                </template>
                                <div class="lt-actions">
                                    <button type="button" class="lt-btn lt-btn--clair" x-on:click="annulerLive()">Annuler</button>
                                    <button type="button" class="lt-btn lt-btn--noir" x-show="!live.carte.pin" x-on:click="confirmerLive()" x-bind:disabled="live.envoi">Confirmer</button>
                                </div>
                            </div>
                        </template>
                        <div class="lt-livebar">
                            <img x-bind:src="image(etatLive())" alt="" width="320" height="320" x-bind:style="{ '--s': live.etat === 'parle' ? (1 + live.niveau * 0.2).toFixed(3) : '1' }">
                            <div class="lt-livebar-texte">
                                <b x-text="libelleLive()"></b>
                                <span x-text="live.sousTitre || 'Parlez naturellement, en français'"></span>
                            </div>
                            <button type="button" class="lt-livebar-rond" x-bind:class="{ coupe: !live.micro }" x-on:click="micro()" x-bind:aria-label="live.micro ? 'Couper le micro' : 'Rallumer le micro'">
                                <svg x-show="live.micro" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
                                <svg x-show="!live.micro" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18M9 9v2a3 3 0 0 0 5.1 2.1M15 9.3V6a3 3 0 0 0-5.7-1.3M5 11a7 7 0 0 0 11.5 5.4M19 11a7 7 0 0 1-.4 2.3M12 18v3"/></svg>
                            </button>
                            <button type="button" class="lt-livebar-rond fin" x-on:click="couperLive()" aria-label="Revenir au chat">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H8l-4 4z"/></svg>
                            </button>
                        </div>
                    </div>
                </template>

                {{-- 1. Écrire (avec pièces jointes, dictée, live) --}}
                <div x-show="!live.actif && mode() === 'texte'">
                    {{-- Les commandes rapides : « / » --}}
                    <div class="lt-slash" x-show="slash().length" x-cloak>
                        <template x-for="(c, k) in slash()" :key="c.c">
                            <button type="button" x-on:click="choisirCommande(c)" x-bind:class="{ actif: k === slashIndex }">
                                <code x-text="'/' + c.c"></code><span x-text="c.t"></span>
                            </button>
                        </template>
                    </div>
                    {{-- « @ » : un lien, une application ou un contact (3 nov. 2026) --}}
                    <div class="lt-slash" x-show="mentionListe.length && !slash().length" x-cloak>
                        <template x-for="(o, k) in mentionListe" :key="o.type + o.id">
                            <button type="button" x-on:click="choisirMention(o)" x-bind:class="{ actif: k === mentionIndex }">
                                <code x-text="'@' + o.court"></code><span x-text="o.genre + ' · ' + o.nom"></span>
                            </button>
                        </template>
                    </div>
                    <div class="lt-attaches" x-show="pieces.length" x-cloak>
                        <template x-for="p in pieces" :key="p.cle">
                            <div class="lt-attache">
                                <img x-show="p.genre === 'image'" x-bind:src="p.apercu" alt="" class="lt-vignette" style="width: 3.6rem; height: 3.6rem">
                                <span x-show="p.genre !== 'image'" class="lt-pj"><i x-text="p.genre === 'pdf' ? 'PDF' : (p.nom.split('.').pop() || 'doc').slice(0, 4)"></i><span x-text="p.nom"></span></span>
                                <span class="lt-barre-prog" x-show="!p.id"><i x-bind:style="{ width: p.progres + '%' }"></i></span>
                                <button type="button" x-on:click="retirer(p)" aria-label="Retirer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
                            </div>
                        </template>
                    </div>

                    <div x-show="!dictee.actif">
                        <textarea x-ref="saisie" x-model="texte" x-on:input="grandir(); chercherMention()" x-on:keydown="touche_($event)" rows="1" class="lt-saisie"
                                  x-bind:placeholder="dictee.envoi ? 'Letou écrit ce que vous avez dit…' : (window.innerWidth < 640 ? 'Écrivez à Letou… (/ et @)' : 'Écrivez à Letou : / pour les commandes, @ pour un lien ou une app')" x-bind:disabled="dictee.envoi"></textarea>
                        <div class="lt-outils">
                            <input type="file" x-ref="fichiers" multiple hidden x-on:change="ajouter($event.target.files)"
                                   accept="image/jpeg,image/png,image/webp,image/gif,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.md,.ppt,.pptx,.odt,.ods,.odp,.rtf,.json">
                            <button type="button" class="lt-outil" x-on:click="choisir()" aria-label="Joindre des photos ou des documents">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5l-8.6 8.6a5 5 0 0 1-7.1-7.1l8.6-8.6a3.4 3.4 0 0 1 4.8 4.8l-8.6 8.6a1.7 1.7 0 0 1-2.4-2.4l7.9-7.9"/></svg>
                            </button>
                            <button type="button" class="lt-outil" x-on:click="dicter()" aria-label="Dicter un message">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
                            </button>
                            <span style="flex: 1"></span>
                            <button type="button" class="lt-envoi lt-stop" x-show="envoi || actionEnvoi" x-cloak x-on:click="arreter()" aria-label="Arrêter la réponse">
                                <svg viewBox="0 0 24 24" fill="currentColor"><rect x="7" y="7" width="10" height="10" rx="2"/></svg>
                            </button>
                            <button type="button" class="lt-live-bouton" x-show="!texte.trim() && !pieces.length && !envoi && !actionEnvoi" x-on:click="demarrerLive()" aria-label="Parler avec Letou">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 10v4M8 7v10M12 4v16M16 7v10M20 10v4"/></svg>
                                Live
                            </button>
                            <button type="button" class="lt-envoi" x-show="(texte.trim() || pieces.length) && !envoi && !actionEnvoi" x-cloak x-on:click="envoyer()" x-bind:disabled="!peutEnvoyer()" aria-label="Envoyer">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- La dictée en cours : Letou écoute --}}
                    <div class="lt-dictee" x-show="dictee.actif" x-cloak>
                        <button type="button" class="lt-outil" x-on:click="finirDictee(false)" aria-label="Annuler la note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </button>
                        <img x-bind:src="image('ecoute')" alt="" width="320" height="320">
                        <span style="font-size: .78rem; min-width: 2.2rem" x-text="chrono(dictee.duree)"></span>
                        <div class="lt-ondes"><template x-for="(b, k) in dictee.barres" :key="k"><i x-bind:style="{ height: Math.round(b * 100) + '%' }"></i></template></div>
                        <button type="button" class="lt-envoi" x-on:click="finirDictee(true)" aria-label="Écrire la note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                        </button>
                    </div>
                </div>

                {{-- 2. Une action à confirmer : un bouton, ou le clavier du Tchin PIN quand de l'argent sort --}}
                <template x-if="!live.actif && mode() === 'action'">
                    <div class="lt-q">
                        <div class="lt-q-tete">
                            <img x-bind:src="image(enAttente().pin || enAttente().outil === 'changer_tchin_pin' ? 'argent' : 'attente')" alt="" width="320" height="320">
                            <span x-text="enAttente().outil === 'changer_tchin_pin' ? etapeChangement() : (enAttente().pin ? 'Confirmez avec votre Tchin PIN' : 'Je le fais ?')"></span>
                        </div>
                        {{-- L'action en entier, dans la barre (comme Claude Code) --}}
                        <div class="lt-q-detail">
                            <p x-text="enAttente().titre"></p>
                            <template x-for="l in (enAttente().lignes || [])" :key="l[0]">
                                <div class="lt-ligne"><span x-text="l[0]"></span><span x-text="l[1]"></span></div>
                            </template>
                        </div>
                        <template x-if="enAttente().pin">
                            <div>
                                @include('pages.letou-clavier', ['cible' => 'action'])
                                <div class="lt-actions"><button type="button" class="lt-btn lt-btn--clair" x-on:click="annuler(enAttente())" x-bind:disabled="actionEnvoi">Annuler</button></div>
                            </div>
                        </template>
                        {{-- Changer son Tchin PIN : le clavier, trois fois (actuel, nouveau, encore) ; Letou ne voit rien --}}
                        <template x-if="enAttente().outil === 'changer_tchin_pin'">
                            <div>
                                @include('pages.letou-clavier', ['cible' => 'changement'])
                                <div class="lt-actions"><button type="button" class="lt-btn lt-btn--clair" x-on:click="annuler(enAttente())" x-bind:disabled="pinChg.envoi">Annuler</button></div>
                            </div>
                        </template>
                        <template x-if="!enAttente().pin && enAttente().outil !== 'changer_tchin_pin'">
                            <div class="lt-choix">
                                <button type="button" x-on:click="confirmer(enAttente())" x-bind:disabled="actionEnvoi"><i>1</i><span x-text="actionEnvoi ? 'Un instant…' : 'Oui, fais-le'"></span></button>
                                <button type="button" x-on:click="annuler(enAttente())" x-bind:disabled="actionEnvoi"><i>2</i><span>Non, annule</span></button>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- 3. Une question : les réponses à toucher, et/ou un champ pour écrire --}}
                <template x-if="!live.actif && mode() === 'question'">
                    <div class="lt-q">
                        <div class="lt-q-tete">
                            <img x-bind:src="image('attente')" alt="" width="320" height="320">
                            <span x-text="enAttente().question"></span>
                        </div>
                        <div class="lt-choix" x-show="enAttente().options.length">
                            <template x-for="(o, k) in enAttente().options" :key="o">
                                <button type="button" x-bind:class="{ pris: choix.includes(o) }"
                                        x-on:click="enAttente().plusieurs ? basculer(o) : repondre(enAttente(), o)" x-bind:disabled="actionEnvoi">
                                    <i x-text="k + 1"></i><span x-text="o"></span>
                                </button>
                            </template>
                        </div>
                        <div class="lt-ligne-saisie" x-show="enAttente().autre">
                            <input x-ref="autre" x-model="autreTexte" x-on:keydown.enter.prevent="repondre(enAttente(), autreTexte)" maxlength="300"
                                   x-bind:placeholder="enAttente().exemple ? 'Ex. ' + enAttente().exemple : (enAttente().options.length ? 'Autre réponse' : 'Votre réponse')">
                            <button type="button" class="lt-envoi" style="width: 2.2rem; height: 2.2rem" x-on:click="repondre(enAttente(), autreTexte)" x-bind:disabled="!autreTexte.trim()" aria-label="Envoyer">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                            </button>
                        </div>
                        <div class="lt-actions">
                            <button type="button" class="lt-btn lt-btn--clair" x-on:click="annuler(enAttente())" x-bind:disabled="actionEnvoi">Passer</button>
                            <button type="button" class="lt-btn lt-btn--noir" x-show="enAttente().plusieurs" x-on:click="repondre(enAttente(), choix.join(', '))" x-bind:disabled="!choix.length || actionEnvoi">Valider</button>
                        </div>
                    </div>
                </template>

                {{-- 4. Un code à taper --}}
                <template x-if="!live.actif && mode() === 'code'">
                    <div class="lt-q">
                        <div class="lt-q-tete">
                            <img x-bind:src="image('code')" alt="" width="320" height="320">
                            <span x-text="enAttente().question"></span>
                        </div>
                        <div class="lt-ligne-saisie">
                            <input x-ref="code" x-model="code" x-on:keydown.enter.prevent="repondre(enAttente(), code)" x-bind:inputmode="enAttente().chiffres ? 'numeric' : 'text'"
                                   autocomplete="one-time-code" placeholder="Tapez le code" maxlength="60" style="letter-spacing: .2em">
                            <button type="button" class="lt-envoi" style="width: 2.2rem; height: 2.2rem" x-on:click="repondre(enAttente(), code)" x-bind:disabled="!code.trim() || actionEnvoi" aria-label="Envoyer">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                            </button>
                        </div>
                        <div class="lt-actions"><button type="button" class="lt-btn lt-btn--clair" x-on:click="annuler(enAttente())" x-bind:disabled="actionEnvoi">Passer</button></div>
                    </div>
                </template>
            </div>
            <p class="lt-note" x-text="live.actif ? 'Letou vous écoute : parlez en français.' : 'Letou peut se tromper : vérifiez avant de confirmer.'"></p>
        </div>
    </footer>

    </div>

    {{-- ===== LA BARRE LATÉRALE : les discussions (toujours là sur ordinateur, comme Claude) ===== --}}
    <div class="lt-voile" x-show="panneau && !grand" x-cloak x-transition.opacity x-on:click="panneau = false"></div>
    <aside class="lt-panneau" x-show="panneau || grand" x-cloak
           x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="lt-panneau-tete">
            <img x-bind:src="image('repos')" alt="" width="320" height="320">
            <p>Discussions<span x-text="discussions.length ? discussions.length + ' discussion' + (discussions.length > 1 ? 's' : '') : 'Aucune pour le moment'"></span></p>
            <button type="button" class="lt-rond lt-seulement-tel" x-on:click="panneau = false" aria-label="Fermer la liste">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
        <button type="button" class="lt-nouvelle" x-on:click="nouvelle()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Nouvelle discussion
        </button>
        <label class="lt-chercher" x-show="discussions.length > 4">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input x-model="recherche" placeholder="Chercher une discussion">
        </label>
        <div class="lt-liste">
            <p class="lt-vide" x-show="!groupes().length" x-text="recherche ? 'Aucune discussion ne correspond.' : 'Vos discussions avec Letou s’afficheront ici.'"></p>
            <template x-for="g in groupes()" :key="g[0]">
                <div>
                    <p class="lt-groupe" x-text="g[0]"></p>
                    <div class="lt-bloc">
                        <template x-for="x in g[1]" :key="x.id">
                            <div class="lt-item" x-bind:class="{ actif: d && d.id === x.id }">
                                <button type="button" x-on:click="ouvrir(x)">
                                    <svg x-show="x.verrouillee" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                    <span x-text="x.titre"></span>
                                </button>
                                <button type="button" class="lt-plus" x-on:click="menu(x)" aria-label="Options de la discussion">
                                    <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
        <div class="lt-raccourcis">
            <button type="button" x-on:click="ouvrirMemoire()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.4 1 1.1 1 1.8V16h5v-.3c0-.7.4-1.4 1-1.8A6 6 0 0 0 12 3z"/></svg>Mémoire
            </button>
            <button type="button" x-on:click="ouvrirTaches()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/></svg>Tâches
            </button>
        </div>
        <div class="lt-moi">
            <i x-text="(cfg.prenom || 'T').charAt(0)"></i>
            <span><span x-text="cfg.prenom"></span><small x-text="cfg.tchinId"></small></span>
        </div>
    </aside>

    {{-- ===== LES FEUILLES ===== --}}
    <div class="lt-feuille-fond" x-show="feuille" x-cloak x-transition.opacity x-on:click.self="feuille = null">
        <div class="lt-feuille">
            {{-- Les options d'une discussion --}}
            <div x-show="feuille === 'menu'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/repos.webp') }}" alt="" width="320" height="320">
                    <p>Discussion<span x-text="cible ? cible.titre : ''"></span></p>
                </div>
                <div class="lt-menu">
                    <button type="button" x-on:click="feuille = 'renommer'; $nextTick(() => $refs.nom.focus())">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3z"/></svg>Renommer
                    </button>
                    <button type="button" x-on:click="verrouiller()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <span x-text="cible && cible.verrouillee ? 'Déverrouiller' : 'Verrouiller (Tchin PIN pour l’ouvrir)'"></span>
                    </button>
                    <a x-bind:href="lienPdf(cible)" class="lt-menu-lien">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6v18h12V7l-4-4zM14 3v4h4M9 13h6M9 17h4"/></svg>Exporter en PDF
                    </a>
                    <button type="button" class="rouge" x-on:click="feuille = 'supprimer'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Supprimer
                    </button>
                </div>
                <div class="lt-actions" style="margin-top: 1rem"><button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button></div>
            </div>

            {{-- Renommer --}}
            <div x-show="feuille === 'renommer'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/ecrit.webp') }}" alt="" width="320" height="320">
                    <p>Renommer<span>Le titre de la discussion</span></p>
                </div>
                <input x-ref="nom" x-model="nomTemp" x-on:keydown.enter.prevent="renommer()" class="lt-champ" maxlength="80" placeholder="Titre">
                <div class="lt-actions" style="margin-top: 1rem">
                    <button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button>
                    <button type="button" class="lt-btn lt-btn--noir" x-on:click="renommer()" x-bind:disabled="!nomTemp.trim()">Enregistrer</button>
                </div>
            </div>

            {{-- Supprimer --}}
            <div x-show="feuille === 'supprimer'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/triste.webp') }}" alt="" width="320" height="320">
                    <p>Supprimer ?<span x-text="cible ? cible.titre : ''"></span></p>
                </div>
                <p class="lt-texte-feuille">La discussion et ses pièces jointes seront effacées. Les liens et les opérations faits avec Letou restent dans votre compte.</p>
                <div class="lt-actions" style="margin-top: 1rem">
                    <button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button>
                    <button type="button" class="lt-btn lt-btn--noir" style="background: #b91c1c" x-on:click="supprimer()">Supprimer</button>
                </div>
            </div>

            {{-- Ce que Letou retient de vous --}}
            <div x-show="feuille === 'memoire'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/clin-doeil.webp') }}" alt="" width="320" height="320">
                    <p>Ce que Letou retient<span>Vos préférences, d’une discussion à l’autre</span></p>
                </div>
                <p class="lt-texte-feuille" x-show="memoires && !memoires.length">Rien pour le moment. Dites-lui par exemple « mon prix habituel est 5 000 F » ou « retiens que je travaille en mode test » : il s’en souviendra.</p>
                <p class="lt-texte-feuille" x-show="memoires === null">Un instant…</p>
                <div class="lt-liste-feuille" x-show="memoires && memoires.length">
                    <template x-for="x in (memoires || []).slice(0, 8)" :key="x.id">
                        <div><span x-text="x.texte"></span>
                            <button type="button" x-on:click="oublier(x)" aria-label="Oublier"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg></button>
                        </div>
                    </template>
                </div>
                <p class="lt-texte-feuille" x-show="memoires && memoires.length > 8" x-text="'Et ' + (memoires ? memoires.length - 8 : 0) + ' autre(s) : effacez les premières pour les voir.'"></p>
                <div class="lt-actions" style="margin-top: 1rem"><button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button></div>
            </div>

            {{-- Les tâches programmées et les alertes --}}
            <div x-show="feuille === 'taches'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/attente.webp') }}" alt="" width="320" height="320">
                    <p>Tâches programmées<span>Letou les fait seul et vous prévient</span></p>
                </div>
                <p class="lt-texte-feuille" x-show="taches && !taches.length">Aucune. Demandez par exemple « chaque lundi à 8 h, envoie-moi le rapport de la semaine » ou « préviens-moi si un paiement échoue ».</p>
                <p class="lt-texte-feuille" x-show="taches === null">Un instant…</p>
                <div class="lt-liste-feuille" x-show="taches && taches.length">
                    <template x-for="x in (taches || []).slice(0, 8)" :key="x.numero">
                        <div><span><span x-text="x.titre"></span><small x-text="x.rythme + (x.prochaine ? ' · prochaine le ' + x.prochaine : '')"></small></span>
                            <button type="button" x-on:click="arreterTache(x)" aria-label="Arrêter la tâche"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg></button>
                        </div>
                    </template>
                </div>
                <div class="lt-actions" style="margin-top: 1rem"><button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button></div>
            </div>

            {{-- Le Tchin PIN (ouvrir ou verrouiller une discussion) --}}
            <div x-show="feuille === 'pin'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/motus.webp') }}" alt="" width="320" height="320">
                    <p><span style="font-size: 1.05rem; color: inherit; margin: 0" x-text="pinPour && pinPour.genre === 'verrou' ? (pinPour.d.verrouillee ? 'Déverrouiller' : 'Verrouiller') : 'Discussion verrouillée'"></span>
                       <span>Votre Tchin PIN ou la biométrie</span></p>
                </div>
                <div style="margin-top: 1rem">@include('pages.letou-clavier', ['cible' => 'feuille'])</div>
                <div class="lt-actions" style="margin-top: .8rem"><button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button></div>
            </div>
        </div>
    </div>
</div>
@if (session('telegram_app'))
    {{-- Ouvert depuis la mini app Telegram (4 nov. 2026) : plein écran, et le haut de Telegram à la couleur de la page. --}}
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script>
        try {
            const tg = window.Telegram.WebApp;
            tg.ready();
            tg.expand();
            const c = (getComputedStyle(document.body).backgroundColor.match(/[\d.]+/g) || []).map(Number);
            const fond = c.length >= 3 && (c.length < 4 || c[3] > 0) ? '#' + c.slice(0, 3).map((x) => Math.round(x).toString(16).padStart(2, '0')).join('') : '#FFF8EF';
            tg.setHeaderColor(fond);
            tg.setBackgroundColor(fond);
        } catch (e) {}
    </script>
@endif
</x-layouts.base>
