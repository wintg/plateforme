{{--
    Letou, la discussion (21 oct. 2026). Ni barre du bas ni barre latérale : la page est à Letou.
    En-tête : à gauche le retour à l'accueil, au centre le titre de la discussion (« Nouvelle discussion »
    tant que Letou ne l'a pas nommée), à droite le menu des discussions. Tout le comportement : js/letou.js.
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
    .lt-titre-page { flex: 1; min-width: 0; text-align: center; font-size: .95rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .lt-titre-page span { display: block; font-size: .62rem; color: rgba(22, 22, 22, .45); letter-spacing: .08em; text-transform: uppercase; }

    /* ---------- le fil ---------- */
    .lt-fil { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: .5rem 0 1rem; }
    .lt-accueil { min-height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 1rem 0 2rem; }
    .lt-accueil img { width: 8.5rem; height: 8.5rem; }
    .lt-accueil h1 { margin-top: .75rem; font-size: 1.45rem; line-height: 1.2; }
    .lt-accueil p { margin-top: .4rem; font-size: .8rem; color: rgba(22, 22, 22, .55); max-width: 22rem; }
    .lt-idees { margin-top: 1.4rem; display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; width: 100%; max-width: 30rem; }
    .lt-idee { text-align: left; padding: .75rem .85rem; border-radius: 1.1rem; background: #fff; border: 1px solid var(--trait); font-size: .74rem; line-height: 1.35; transition: border-color .2s, transform .2s; }
    .lt-idee:hover { border-color: var(--orange); transform: translateY(-.1rem); }
    .lt-idee b { display: block; font-weight: 400; color: var(--orange); font-size: .62rem; letter-spacing: .06em; text-transform: uppercase; margin-bottom: .2rem; }

    .lt-msg { display: flex; gap: .6rem; margin-top: 1.1rem; }
    .lt-msg--moi { justify-content: flex-end; }
    .lt-bulle { max-width: 82%; padding: .65rem .95rem; border-radius: 1.3rem 1.3rem .35rem 1.3rem; background: var(--ink); color: var(--creme); font-size: .86rem; line-height: 1.5; white-space: pre-wrap; word-wrap: break-word; }
    .lt-avatar { flex: none; width: 2rem; height: 2rem; margin-top: .1rem; }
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

    /* ---------- la barre de saisie ---------- */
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
    .lt-point { flex: none; width: .55rem; height: .55rem; border-radius: 999rem; background: #ef4444; animation: lt-clin 1s steps(2) infinite; }
    .lt-ondes { flex: 1; min-width: 0; display: flex; align-items: center; gap: .14rem; height: 2rem; }
    .lt-ondes i { flex: 1; border-radius: 999rem; background: var(--ink); min-height: .15rem; transition: height .08s; }

    /* questions, code, Tchin PIN dans la barre */
    .lt-q { padding: .35rem .35rem .2rem; }
    .lt-q p { font-size: .8rem; padding: 0 .3rem .55rem; }
    .lt-choix { display: flex; flex-direction: column; gap: .35rem; }
    .lt-choix button { display: flex; align-items: center; gap: .6rem; width: 100%; padding: .65rem .85rem; border-radius: 1rem; background: var(--creme); text-align: left; font-size: .82rem; transition: background .2s, color .2s; }
    .lt-choix button:hover, .lt-choix button.pris { background: var(--ink); color: var(--creme); }
    .lt-choix button i { flex: none; display: grid; place-items: center; width: 1.4rem; height: 1.4rem; border-radius: .45rem; background: #fff; color: var(--ink); font-style: normal; font-size: .68rem; }
    .lt-ligne-saisie { display: flex; align-items: center; gap: .4rem; margin-top: .4rem; padding: .25rem .25rem .25rem .85rem; border-radius: 999rem; border: 1px solid var(--trait); }
    .lt-ligne-saisie input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; font-size: 1rem; padding: .35rem 0; }
    .lt-actions { display: flex; gap: .4rem; margin-top: .5rem; }
    .lt-btn { flex: 1; padding: .75rem; border-radius: 999rem; font-size: .82rem; text-align: center; transition: background .2s, opacity .2s; }
    .lt-btn--noir { background: var(--ink); color: var(--creme); }
    .lt-btn--clair { background: rgba(22,22,22,.06); }
    .lt-btn:disabled { opacity: .4; }
    .lt-pin { position: relative; display: flex; justify-content: center; gap: .45rem; margin: .3rem 0 .2rem; }
    .lt-pin i { width: 2.6rem; height: 3rem; display: grid; place-items: center; border-radius: .8rem; background: var(--creme); border: 1px solid var(--trait); font-style: normal; font-size: 1.3rem; }
    .lt-pin i.plein::after { content: ''; width: .6rem; height: .6rem; border-radius: 999rem; background: var(--ink); }
    .lt-pin input { position: absolute; inset: 0; opacity: 0; width: 100%; font-size: 1rem; }
    .lt-pin-msg { text-align: center; font-size: .72rem; color: #b91c1c; min-height: 1rem; margin-top: .2rem; }
    .lt-bio { display: flex; align-items: center; justify-content: center; gap: .4rem; margin: .4rem auto 0; padding: .45rem .9rem; border-radius: 999rem; background: rgba(22,22,22,.05); font-size: .74rem; }
    .lt-bio svg { width: 1rem; height: 1rem; }

    /* ---------- la barre latérale des discussions ---------- */
    .lt-voile { position: fixed; inset: 0; z-index: 60; background: rgba(22, 22, 22, .45); backdrop-filter: blur(3px); }
    .lt-panneau { position: fixed; top: 0; right: 0; bottom: 0; z-index: 61; width: 86%; max-width: 22rem; display: flex; flex-direction: column; background: var(--creme); box-shadow: -1rem 0 3rem -1rem rgba(0,0,0,.3); padding-top: max(.8rem, env(safe-area-inset-top)); }
    .lt-panneau-tete { display: flex; align-items: center; gap: .6rem; padding: 0 1rem .8rem; }
    .lt-panneau-tete p { flex: 1; font-size: 1.05rem; }
    .lt-nouvelle { display: flex; align-items: center; gap: .5rem; margin: 0 1rem .6rem; padding: .7rem .9rem; border-radius: 999rem; background: var(--ink); color: var(--creme); font-size: .82rem; }
    .lt-nouvelle svg { width: 1rem; height: 1rem; }
    .lt-liste { flex: 1; overflow-y: auto; padding: 0 .6rem 1rem; }
    .lt-groupe { padding: .8rem .5rem .3rem; font-size: .6rem; letter-spacing: .1em; text-transform: uppercase; color: rgba(22,22,22,.4); }
    .lt-item { display: flex; align-items: center; gap: .3rem; border-radius: .9rem; transition: background .2s; }
    .lt-item:hover, .lt-item.actif { background: #fff; }
    .lt-item > button:first-child { flex: 1; min-width: 0; display: flex; align-items: center; gap: .45rem; padding: .62rem .5rem; text-align: left; font-size: .8rem; }
    .lt-item > button:first-child span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-item svg { flex: none; width: .9rem; height: .9rem; color: rgba(22,22,22,.45); }
    .lt-item .lt-plus { flex: none; display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 999rem; color: rgba(22,22,22,.5); }
    .lt-vide { padding: 2rem 1rem; text-align: center; font-size: .78rem; color: rgba(22,22,22,.45); }

    /* ---------- les feuilles (sans trait ni croix ; image et titre à gauche ; Fermer) ---------- */
    .lt-feuille-fond { position: fixed; inset: 0; z-index: 80; display: flex; align-items: flex-end; justify-content: center; padding: .75rem; background: rgba(22,22,22,.5); backdrop-filter: blur(3px); }
    @media (min-width: 640px) { .lt-feuille-fond { align-items: center; } }
    .lt-feuille { width: 100%; max-width: 24rem; max-height: 70vh; border-radius: 2rem; background: var(--creme); padding: 1.4rem; box-shadow: 0 1rem 3rem -1rem rgba(0,0,0,.4); }
    .lt-feuille-tete { display: flex; align-items: center; gap: .8rem; }
    .lt-feuille-tete img { width: 3rem; height: 3rem; flex: none; }
    .lt-feuille-tete p { font-size: 1.05rem; line-height: 1.2; min-width: 0; }
    .lt-feuille-tete span { display: block; font-size: .72rem; color: rgba(22,22,22,.5); margin-top: .15rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lt-menu { margin-top: 1rem; display: flex; flex-direction: column; gap: .35rem; }
    .lt-menu button { display: flex; align-items: center; gap: .7rem; padding: .8rem .95rem; border-radius: 1.1rem; background: #fff; font-size: .84rem; text-align: left; }
    .lt-menu button svg { width: 1.1rem; height: 1.1rem; color: rgba(22,22,22,.6); }
    .lt-menu button.rouge { color: #b91c1c; } .lt-menu button.rouge svg { color: #b91c1c; }
    .lt-champ { width: 100%; margin-top: 1rem; padding: .8rem 1rem; border-radius: 999rem; border: 1px solid var(--trait); background: #fff; outline: 0; font-size: 1rem; }
    .lt-texte-feuille { margin-top: .8rem; font-size: .8rem; line-height: 1.55; color: rgba(22,22,22,.65); }

    /* ---------- le mode live ---------- */
    .lt-live { position: fixed; inset: 0; z-index: 70; display: flex; flex-direction: column; align-items: center; background: var(--creme); padding: max(1rem, env(safe-area-inset-top)) 1rem max(1.2rem, env(safe-area-inset-bottom)); }
    .lt-live-titre { font-size: .7rem; letter-spacing: .12em; text-transform: uppercase; color: rgba(22,22,22,.45); }
    .lt-live-scene { flex: 1; min-height: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; }
    .lt-live-halo { position: relative; display: grid; place-items: center; width: 62vw; max-width: 17rem; aspect-ratio: 1; }
    .lt-live-halo::before { content: ''; position: absolute; inset: 8%; border-radius: 999rem; background: radial-gradient(circle, rgba(230,122,30,.22), rgba(230,122,30,0) 70%); transform: scale(var(--n, 1)); transition: transform .12s; }
    .lt-live-halo img { position: relative; width: 78%; height: 78%; transform: scale(var(--s, 1)); transition: transform .12s; }
    .lt-live-etat { margin-top: 1.4rem; font-size: 1.05rem; }
    .lt-live-sous { margin-top: .6rem; max-width: 24rem; min-height: 3rem; text-align: center; font-size: .82rem; line-height: 1.5; color: rgba(22,22,22,.55); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .lt-live-bas { display: flex; align-items: center; justify-content: center; gap: 1.2rem; }
    .lt-live-rond { display: grid; place-items: center; width: 4rem; height: 4rem; border-radius: 999rem; background: #fff; border: 1px solid var(--trait); color: var(--ink); }
    .lt-live-rond.coupe { background: #ef4444; color: #fff; border-color: #ef4444; }
    .lt-live-rond.fin { background: var(--ink); color: var(--creme); }
    .lt-live-rond svg { width: 1.4rem; height: 1.4rem; }
    .lt-live-legende { margin-top: .45rem; text-align: center; font-size: .62rem; color: rgba(22,22,22,.5); }
    .lt-live-carte { width: 100%; max-width: 24rem; margin-bottom: 1rem; }

    .lt-toasts { position: fixed; top: max(.75rem, env(safe-area-inset-top)); left: 0; right: 0; z-index: 250; display: flex; flex-direction: column; align-items: center; gap: .4rem; padding: 0 .75rem; pointer-events: none; }
    .lt-toast { pointer-events: auto; max-width: 24rem; width: 100%; padding: .75rem 1rem; border-radius: 1rem; background: var(--ink); color: var(--creme); font-size: .8rem; box-shadow: 0 .6rem 2rem -.8rem rgba(0,0,0,.5); }
    .lt-toast.erreur { border-left: .25rem solid #ef4444; } .lt-toast.ok { border-left: .25rem solid #22c55e; }
</style>
</x-slot:head>

<script src="{{ rtrim(config('tchin.url', 'https://tchin.tech'), '/') }}/js/letou.js?v={{ @filemtime(base_path('../public_html/js/letou.js')) ?: '1' }}"></script>

<div class="lt motif" x-data="letouPage(@js($cfg))"
     x-on:dragover.prevent="" x-on:drop.prevent="ajouter($event.dataTransfer.files)">

    {{-- Les messages courts (toasts) de la page --}}
    <div class="lt-toasts" x-data="{ l: [], n: 0, init() { window.toast = (t, g) => this.montrer(t, g) }, montrer(t, g) { t = String(t || '').trim(); if (!t) { return } const id = ++this.n; this.l.push({ id: id, t: t, g: g || 'ok' }); setTimeout(() => { this.l = this.l.filter((x) => x.id !== id) }, Math.min(9000, 2500 + t.length * 50)) } }">
        <template x-for="x in l" :key="x.id">
            <div class="lt-toast" x-bind:class="x.g" x-text="x.t" x-on:click="l = l.filter((y) => y.id !== x.id)"></div>
        </template>
    </div>

    {{-- ===== EN-TÊTE ===== --}}
    <header class="lt-tete">
        <div class="lt-col">
            <a href="{{ route('dashboard') }}" class="lt-rond" aria-label="Retour à l’accueil">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
            </a>
            <p class="lt-titre-page"><span>Letou</span><span style="font-size: .95rem; letter-spacing: 0; text-transform: none; color: inherit;" x-text="titre()"></span></p>
            <button type="button" class="lt-rond" x-on:click="panneau = true" aria-label="Mes discussions">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
            </button>
        </div>
    </header>

    {{-- ===== LE FIL ===== --}}
    <div class="lt-fil" x-ref="fil">
        <div class="lt-col" style="height: 100%">
            {{-- Une discussion neuve : Letou salue --}}
            <template x-if="!messages.length && !charge">
                <div class="lt-accueil">
                    <img x-bind:src="image('salut')" alt="" width="320" height="320">
                    <h1 x-text="bonjour()"></h1>
                    <p>Je suis Letou. Posez-moi vos questions d’argent, ou demandez-moi de le faire pour vous : liens, retraits, rapports, applications.</p>
                    <div class="lt-idees">
                        <button type="button" class="lt-idee" x-on:click="suggestion('Fais-moi le rapport de mon compte ce mois-ci.')"><b>Rapport</b>Le point sur mon compte ce mois-ci</button>
                        <button type="button" class="lt-idee" x-on:click="suggestion('Crée-moi un lien de paiement.')"><b>Lien</b>Créer un lien de paiement</button>
                        <button type="button" class="lt-idee" x-on:click="suggestion('Je veux envoyer de l’argent à un Tchin ID.')"><b>Envoi</b>Envoyer de l’argent à un Tchin ID</button>
                        <button type="button" class="lt-idee" x-on:click="suggestion('Comment mieux gérer la trésorerie de ma boutique ?')"><b>Conseil</b>Mieux gérer ma trésorerie</button>
                    </div>
                </div>
            </template>
            <template x-if="charge">
                <div class="lt-accueil"><img x-bind:src="image('reflexion')" alt="" width="320" height="320" style="width: 4rem; height: 4rem"></div>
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
                                <div class="lt-bulle" x-show="m.texte" x-text="m.texte" style="max-width: 100%"></div>
                            </div>
                        </div>
                    </template>

                    {{-- Letou --}}
                    <template x-if="m.role === 'letou'">
                        <div class="lt-msg">
                            <img class="lt-avatar" x-bind:src="image(i === messages.length - 1 && !pensee ? etat() : 'repos')" alt="" width="320" height="320">
                            <div class="lt-corps">
                                <span x-show="m.live" class="lt-live-tag">à voix haute</span>
                                <div x-html="md(affiche(m))" x-bind:class="{ 'lt-curseur': m.tape !== undefined }"></div>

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
                                        <template x-if="m.carte.resultat && m.carte.resultat.adresse">
                                            <div class="lt-adresse">
                                                <span x-text="m.carte.resultat.adresse"></span>
                                                <button type="button" class="lt-mini" x-on:click="copier(m.carte.resultat.adresse)">Copier</button>
                                                <button type="button" class="lt-mini" style="background: var(--orange)" x-on:click="partager(m.carte.resultat.adresse)">Partager</button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                {{-- Une question posée (la réponse se choisit dans la barre du bas) --}}
                                <template x-if="m.carte && (m.carte.type === 'question' || m.carte.type === 'code') && m.tape === undefined">
                                    <p style="margin-top: .5rem; font-size: .84rem;" x-text="m.carte.question"></p>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Letou réfléchit --}}
            <div class="lt-msg" x-show="pensee" x-cloak>
                <img class="lt-avatar" x-bind:src="image('reflexion')" alt="" width="320" height="320">
                <div class="lt-corps" style="padding-top: .3rem"><span class="lt-pense">Letou réfléchit…</span></div>
            </div>
        </div>
    </div>

    {{-- ===== LA BARRE DU BAS ===== --}}
    <footer class="lt-pied">
        <div class="lt-col">
            <p class="lt-erreur" x-show="erreur" x-cloak x-text="erreur"></p>
            <div class="lt-boite">

                {{-- 1. Écrire (avec pièces jointes, dictée, live) --}}
                <div x-show="mode() === 'texte'">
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
                        <textarea x-ref="saisie" x-model="texte" x-on:input="grandir()" x-on:keydown="touche($event)" rows="1" class="lt-saisie"
                                  x-bind:placeholder="dictee.envoi ? 'Letou écrit votre note…' : 'Écrivez à Letou'" x-bind:disabled="dictee.envoi"></textarea>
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
                            <button type="button" class="lt-live-bouton" x-show="!texte.trim() && !pieces.length" x-on:click="demarrerLive()" aria-label="Parler avec Letou">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 10v4M8 7v10M12 4v16M16 7v10M20 10v4"/></svg>
                                Live
                            </button>
                            <button type="button" class="lt-envoi" x-show="texte.trim() || pieces.length" x-cloak x-on:click="envoyer()" x-bind:disabled="!peutEnvoyer()" aria-label="Envoyer">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- La dictée en cours --}}
                    <div class="lt-dictee" x-show="dictee.actif" x-cloak>
                        <button type="button" class="lt-outil" x-on:click="finirDictee(false)" aria-label="Annuler la note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </button>
                        <span class="lt-point"></span>
                        <span style="font-size: .78rem; min-width: 2.2rem" x-text="chrono(dictee.duree)"></span>
                        <div class="lt-ondes"><template x-for="(b, k) in dictee.barres" :key="k"><i x-bind:style="{ height: Math.round(b * 100) + '%' }"></i></template></div>
                        <button type="button" class="lt-envoi" x-on:click="finirDictee(true)" aria-label="Écrire la note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                        </button>
                    </div>
                </div>

                {{-- 2. Une action à confirmer : un bouton, ou le Tchin PIN quand de l'argent sort --}}
                <template x-if="mode() === 'action'">
                    <div class="lt-q">
                        <p x-text="enAttente().pin ? 'Confirmez avec votre Tchin PIN' : 'Je le fais ?'"></p>
                        <template x-if="enAttente().pin">
                            <div>
                                <div class="lt-pin">
                                    <template x-for="k in 6" :key="k"><i x-bind:class="{ plein: pin.length >= k }"></i></template>
                                    <input x-ref="pinAction" x-model="pin" x-on:input="pinActionSaisi(enAttente())" type="password" inputmode="numeric" autocomplete="one-time-code" maxlength="6" aria-label="Tchin PIN">
                                </div>
                                <p class="lt-pin-msg" x-text="pinMsg"></p>
                                <button type="button" class="lt-bio" x-show="cfg.biometrie" x-on:click="bioAction(enAttente())">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 11v3M8.5 8.5A5 5 0 0 1 17 12v1M7 12a5 5 0 0 1 .3-1.7M7 15.5a11 11 0 0 0 .9 3M12 17.5c0 1.2.2 2.3.6 3.3M16.8 16a13 13 0 0 1-.6 3.4M4.5 9.5A8 8 0 0 1 19.5 9M4 13.5v-1.5"/></svg>
                                    Utiliser la biométrie
                                </button>
                                <div class="lt-actions"><button type="button" class="lt-btn lt-btn--clair" x-on:click="annuler(enAttente())" x-bind:disabled="actionEnvoi">Annuler</button></div>
                            </div>
                        </template>
                        <template x-if="!enAttente().pin">
                            <div class="lt-actions">
                                <button type="button" class="lt-btn lt-btn--clair" x-on:click="annuler(enAttente())" x-bind:disabled="actionEnvoi">Annuler</button>
                                <button type="button" class="lt-btn lt-btn--noir" x-on:click="confirmer(enAttente())" x-bind:disabled="actionEnvoi" x-text="actionEnvoi ? 'Un instant…' : 'Confirmer'"></button>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- 3. Une question : les réponses à toucher --}}
                <template x-if="mode() === 'question'">
                    <div class="lt-q">
                        <p x-text="enAttente().question"></p>
                        <div class="lt-choix">
                            <template x-for="(o, k) in enAttente().options" :key="o">
                                <button type="button" x-bind:class="{ pris: choix.includes(o) }"
                                        x-on:click="enAttente().plusieurs ? basculer(o) : repondre(enAttente(), o)" x-bind:disabled="actionEnvoi">
                                    <i x-text="k + 1"></i><span x-text="o"></span>
                                </button>
                            </template>
                        </div>
                        <div class="lt-ligne-saisie" x-show="enAttente().autre">
                            <input x-model="autreTexte" x-on:keydown.enter.prevent="repondre(enAttente(), autreTexte)" placeholder="Autre réponse" maxlength="300">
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
                <template x-if="mode() === 'code'">
                    <div class="lt-q">
                        <p x-text="enAttente().question"></p>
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
            <p class="lt-note">Letou peut se tromper : vérifiez avant de confirmer.</p>
        </div>
    </footer>

    {{-- ===== LA BARRE LATÉRALE : les discussions ===== --}}
    <div class="lt-voile" x-show="panneau" x-cloak x-transition.opacity x-on:click="panneau = false"></div>
    <aside class="lt-panneau" x-show="panneau" x-cloak
           x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="lt-panneau-tete">
            <p>Discussions</p>
            <button type="button" class="lt-rond" x-on:click="panneau = false" aria-label="Fermer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
        <button type="button" class="lt-nouvelle" x-on:click="nouvelle()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Nouvelle discussion
        </button>
        <div class="lt-liste">
            <p class="lt-vide" x-show="!discussions.length">Vos discussions avec Letou s’afficheront ici.</p>
            <template x-for="g in groupes()" :key="g[0]">
                <div>
                    <p class="lt-groupe" x-text="g[0]"></p>
                    <template x-for="x in g[1]" :key="x.id">
                        <div class="lt-item" x-bind:class="{ actif: d && d.id === x.id }">
                            <button type="button" x-on:click="ouvrir(x)">
                                <svg x-show="x.verrouillee" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                <span x-text="x.titre"></span>
                            </button>
                            <button type="button" class="lt-plus" x-on:click="menu(x)" aria-label="Options">
                                <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>
                            </button>
                        </div>
                    </template>
                </div>
            </template>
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
                    <button type="button" class="rouge" x-on:click="feuille = 'supprimer'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Supprimer
                    </button>
                </div>
                <div class="lt-actions" style="margin-top: 1rem"><button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button></div>
            </div>

            {{-- Renommer --}}
            <div x-show="feuille === 'renommer'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/sourire.webp') }}" alt="" width="320" height="320">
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
                    <img src="{{ asset('images/letou/attente.webp') }}" alt="" width="320" height="320">
                    <p>Supprimer ?<span x-text="cible ? cible.titre : ''"></span></p>
                </div>
                <p class="lt-texte-feuille">La discussion et ses pièces jointes seront effacées. Les liens et les opérations faits avec Letou restent dans votre compte.</p>
                <div class="lt-actions" style="margin-top: 1rem">
                    <button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button>
                    <button type="button" class="lt-btn lt-btn--noir" style="background: #b91c1c" x-on:click="supprimer()">Supprimer</button>
                </div>
            </div>

            {{-- Le Tchin PIN (ouvrir ou verrouiller une discussion) --}}
            <div x-show="feuille === 'pin'">
                <div class="lt-feuille-tete">
                    <img src="{{ asset('images/letou/attente.webp') }}" alt="" width="320" height="320">
                    <p x-text="pinPour && pinPour.genre === 'verrou' ? (pinPour.d.verrouillee ? 'Déverrouiller' : 'Verrouiller') : 'Discussion verrouillée'"></p>
                </div>
                <p class="lt-texte-feuille" x-text="pinPour && pinPour.genre === 'verrou' ? 'Confirmez avec votre Tchin PIN ou votre biométrie.' : 'Pour l’ouvrir : votre Tchin PIN ou votre biométrie.'"></p>
                <div class="lt-pin" style="margin-top: 1rem">
                    <template x-for="k in 6" :key="k"><i x-bind:class="{ plein: pin.length >= k }" style="background: #fff"></i></template>
                    <input x-ref="pinFeuille" x-model="pin" x-on:input="pinSaisi()" type="password" inputmode="numeric" autocomplete="one-time-code" maxlength="6" aria-label="Tchin PIN">
                </div>
                <p class="lt-pin-msg" x-text="pinMsg"></p>
                <button type="button" class="lt-bio" x-show="cfg.biometrie" x-on:click="pinBio()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 11v3M8.5 8.5A5 5 0 0 1 17 12v1M7 12a5 5 0 0 1 .3-1.7M7 15.5a11 11 0 0 0 .9 3M12 17.5c0 1.2.2 2.3.6 3.3M16.8 16a13 13 0 0 1-.6 3.4M4.5 9.5A8 8 0 0 1 19.5 9M4 13.5v-1.5"/></svg>
                    Utiliser la biométrie
                </button>
                <div class="lt-actions" style="margin-top: 1rem"><button type="button" class="lt-btn lt-btn--clair" x-on:click="feuille = null">Fermer</button></div>
            </div>
        </div>
    </div>

    {{-- ===== LE MODE LIVE : Letou parle, la barre de saisie disparaît ===== --}}
    <div class="lt-live" x-show="live.actif" x-cloak x-transition.opacity>
        <p class="lt-live-titre">Letou en direct</p>
        <div class="lt-live-scene">
            <div class="lt-live-halo" x-bind:style="{ '--s': live.etat === 'parle' ? (1 + live.niveau * 0.18).toFixed(3) : '1', '--n': live.etat === 'parle' ? (1 + live.niveau * 0.5).toFixed(3) : (live.etat === 'ecoute' ? '1.05' : '0.9') }">
                <img x-bind:src="image(etatLive())" alt="" width="320" height="320">
            </div>
            <p class="lt-live-etat" x-text="libelleLive()"></p>
            <p class="lt-live-sous" x-text="live.sousTitre"></p>
        </div>

        {{-- Une action demandée à voix haute : la confirmation à l'écran --}}
        <template x-if="live.carte">
            <div class="lt-live-carte">
                <div class="lt-carte" style="margin: 0">
                    <div class="lt-carte-tete"><span x-text="live.carte.titre"></span><em class="att">À confirmer</em></div>
                    <template x-for="l in live.carte.lignes" :key="l[0]"><div class="lt-ligne"><span x-text="l[0]"></span><span x-text="l[1]"></span></div></template>
                    <div style="padding: .5rem .9rem .9rem">
                        <template x-if="live.carte.pin">
                            <div>
                                <div class="lt-pin">
                                    <template x-for="k in 6" :key="k"><i x-bind:class="{ plein: live.pin.length >= k }"></i></template>
                                    <input x-model="live.pin" x-on:input="pinLiveSaisi()" type="password" inputmode="numeric" autocomplete="one-time-code" maxlength="6" aria-label="Tchin PIN">
                                </div>
                                <p class="lt-pin-msg" x-text="live.pinMsg"></p>
                                <button type="button" class="lt-bio" x-show="cfg.biometrie" x-on:click="bioLive()">Utiliser la biométrie</button>
                                <div class="lt-actions"><button type="button" class="lt-btn lt-btn--clair" x-on:click="annulerLive()">Annuler</button></div>
                            </div>
                        </template>
                        <template x-if="!live.carte.pin">
                            <div class="lt-actions">
                                <button type="button" class="lt-btn lt-btn--clair" x-on:click="annulerLive()">Annuler</button>
                                <button type="button" class="lt-btn lt-btn--noir" x-on:click="confirmerLive()" x-bind:disabled="live.envoi">Confirmer</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <div class="lt-live-bas">
            <div>
                <button type="button" class="lt-live-rond" x-bind:class="{ coupe: !live.micro }" x-on:click="micro()" x-bind:aria-label="live.micro ? 'Couper le micro' : 'Rallumer le micro'">
                    <svg x-show="live.micro" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
                    <svg x-show="!live.micro" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18M9 9v2a3 3 0 0 0 5.1 2.1M15 9.3V6a3 3 0 0 0-5.7-1.3M5 11a7 7 0 0 0 11.5 5.4M19 11a7 7 0 0 1-.4 2.3M12 18v3"/></svg>
                </button>
                <p class="lt-live-legende" x-text="live.micro ? 'Micro' : 'Coupé'"></p>
            </div>
            <div>
                <button type="button" class="lt-live-rond fin" x-on:click="couperLive()" aria-label="Revenir au chat">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H8l-4 4z"/></svg>
                </button>
                <p class="lt-live-legende">Chat</p>
            </div>
        </div>
    </div>
</div>
</x-layouts.base>
