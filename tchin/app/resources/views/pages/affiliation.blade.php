@php
    use App\Services\Referral;

    /*
     * Le programme d'affiliation v3 (23 oct. 2026) : inspiré de Tarifs (gabarit vitrine), mais sa propre page :
     * l'escalier des paliers, le partage d'une marge de 1 000 F (à choisir par palier), le parcours du lien
     * (étapes qui avancent seules avec leur barre de progression, l'écran de droite change avec elles), les réponses.
     * Pas d'exemple chiffré ni de bloc « Votre lien vous attend » (retirés à sa demande).
     * Les chiffres viennent de App\Services\Referral : rien n'est écrit en dur.
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    $paliers = Referral::PALIERS;
    $pc      = fn ($x) => (int) round($x * 100)."\u{00A0}%";
    $max     = $pc(end($paliers)[2]);
    $partF   = Referral::PART_FILLEUL;
    $jours   = Referral::JOURS_FILLEUL;
    $f       = fn ($n) => number_format((float) $n, 0, ',', "\u{202F}")."\u{00A0}F";

    $etapes = [
        ['Votre lien', 'Dans votre compte, page Parrainage : votre lien et votre code sont prêts.'],
        ['Vous le partagez', 'WhatsApp, réseaux, clients, amis commerçants. Le lien garde votre code 30 jours.'],
        ['Il s’inscrit', 'Votre filleul ouvre son compte avec votre lien et reçoit ses cartes cashback.'],
        ['Vous touchez', 'À chacune de ses opérations, votre part arrive sur votre compte Tchin, à vie.'],
    ];
    $reponses = [
        ['Qu’est-ce qu’un filleul actif ?', 'Un filleul qui a fait au moins une opération réelle réussie ces 30 derniers jours. Votre palier se recalcule tout seul.'],
        ['Sur quelles opérations ?', 'Encaissements, liens de paiement, paiements par API, recharges et retraits, en Mobile Money comme en crypto.'],
        ['Quand suis-je payé ?', 'Dès que l’opération est confirmée. Vous transférez vos gains sur un solde ou les retirez quand vous voulez.'],
        ['Qu’est-ce qui est interdit ?', 'Se parrainer soi-même, créer de faux comptes ou démarcher de façon abusive : les gains sont alors annulés.'],
    ];
@endphp

<x-layouts.vitrine title="Programme d’affiliation"
    description="Le programme d’affiliation de Tchin : recommandez Tchin et touchez jusqu’à {{ $max }} de notre marge sur les opérations de vos filleuls, à vie.">

    {{-- ===== La tête : le texte à gauche, l'escalier des paliers à droite ===== --}}
    <section class="panneau panneau--nuit panneau--motif af-tete" aria-labelledby="titre-affiliation">
        <div class="af-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Programme d’affiliation</p>
            <h1 id="titre-affiliation" class="entree" style="--i: 1">Partagez Tchin. Touchez <em>jusqu’à {{ $max }}</em>, à vie.</h1>
            <p class="af-tete__chapeau entree" style="--i: 2">Sur chaque opération de ceux qui s’inscrivent avec votre lien, une part de notre marge vous revient. Eux reçoivent des cartes cashback pour bien commencer.</p>
            <p class="actions af-tete__actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('parrainage') }}">Mon lien de parrainage <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="#partage">Combien je gagne</a>
            </p>
        </div>
        <div class="af-escalier" aria-label="Les paliers">
            @foreach ($paliers as $i => [$min, $nom, $part])
                <div class="af-marche" style="--i: {{ $i }}; --h: {{ 62 + $i * 19 }}%">
                    <span>{{ $nom }}</span>
                    <strong>{{ $pc($part) }}</strong>
                    <small>{{ $min ? 'dès '.$min.' filleuls actifs' : 'dès le 1er filleul' }}</small>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===== Le partage d'une marge de 1 000 F, palier par palier ===== --}}
    <section class="section af-partage" id="partage" aria-labelledby="titre-partage">
        <div class="af-partage__texte apparait">
            <p class="etiquette">Ce que vous gagnez</p>
            <h2 id="titre-partage" class="titre-section">Notre marge, partagée avec vous.</h2>
            <p>Vos pourcentages ne portent pas sur nos frais entiers : une partie va au réseau qui fait passer le paiement. Ils portent sur ce qui nous reste, notre marge. Plus vos filleuls sont actifs, plus votre part grandit.</p>
        </div>
        <div class="af-boite apparait" data-af-partage>
            <div class="af-choix" role="group" aria-label="Votre palier">
                @foreach ($paliers as $i => [$min, $nom, $part])
                    <button type="button" data-part="{{ $part }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $nom }}</button>
                @endforeach
            </div>
            <p class="af-total">Sur 1&nbsp;000&nbsp;F de marge</p>
            @php $p0 = $paliers[0][2]; @endphp
            <div class="af-barre" aria-hidden="true">
                <div class="af-vous" style="--l: {{ $p0 * 100 }}%"></div>
                <div class="af-lui" style="--l: {{ $partF * 100 }}%"></div>
            </div>
            <div class="af-legende">
                <div style="--c: var(--orange)"><strong data-af="vous">{{ $f(1000 * $p0) }}</strong><span>à vous, à vie</span></div>
                <div style="--c: var(--cacao)"><strong>{{ $f(1000 * $partF) }}</strong><span>au filleul, {{ $jours }} jours</span></div>
                <div style="--c: var(--filet)"><strong data-af="tchin">{{ $f(1000 * (1 - $p0 - $partF)) }}</strong><span>à Tchin</span></div>
            </div>
        </div>
    </section>

    {{-- ===== Le parcours : les étapes avancent seules (barre de progression), l'écran de droite change avec elles ===== --}}
    <section class="panneau panneau--nuit af-parcours" aria-labelledby="titre-parcours" data-af-parcours>
        <div class="af-parcours__gauche">
            <p class="etiquette etiquette--sombre">Comment ça marche</p>
            <h2 id="titre-parcours" class="titre-section">De votre lien à votre gain.</h2>
            <ol class="af-etapes">
                @foreach ($etapes as $n => [$titre, $texte])
                    <li @class(['actif' => $n === 0]) data-n="{{ $n }}">
                        <button type="button" aria-controls="af-ecran-{{ $n }}"><span>{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }}</span>{{ $titre }}</button>
                        <p>{{ $texte }}</p>
                        <i class="af-etapes__barre" aria-hidden="true"></i>
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="af-ecran" aria-hidden="true">
            <div class="af-ecran__vue actif" id="af-ecran-0">
                <p class="af-ecran__titre">Parrainage</p>
                <div class="af-ecran__champ"><span>tchin.tech/r/</span><b>AMA228</b></div>
                <span class="af-ecran__bouton">Copier mon lien</span>
            </div>
            <div class="af-ecran__vue" id="af-ecran-1">
                <p class="af-ecran__titre">Partager</p>
                <div class="af-ecran__bulle">Ouvre ton compte Tchin avec mon lien, tu reçois des cartes cashback : tchin.tech/r/AMA228</div>
                <div class="af-ecran__pastilles"><span class="vif">WhatsApp</span><span>Facebook</span><span>Telegram</span><span>SMS</span></div>
            </div>
            <div class="af-ecran__vue" id="af-ecran-2">
                <p class="af-ecran__titre">Mes filleuls</p>
                <div class="af-ecran__ligne"><b>K</b><div><strong>Kofi</strong><small>Inscrit à l’instant</small></div><em>Nouveau</em></div>
                <div class="af-ecran__ligne af-ecran__ligne--pale"><b>A</b><div><strong>Afi</strong><small>Actif</small></div></div>
            </div>
            <div class="af-ecran__vue" id="af-ecran-3">
                <p class="af-ecran__titre">Mon compte Tchin</p>
                <div class="af-ecran__gain"><span class="af-ecran__piece"></span><div><strong>Gain de parrainage</strong><small>Opération de Kofi, à l’instant</small></div></div>
                <div class="af-ecran__ligne af-ecran__ligne--pale"><b>A</b><div><strong>Gain de parrainage</strong><small>Opération d’Afi, hier</small></div></div>
            </div>
        </div>
    </section>

    {{-- ===== Les réponses, visibles ===== --}}
    <section class="section" aria-labelledby="titre-reponses">
        <p class="etiquette">Bon à savoir</p>
        <h2 id="titre-reponses" class="titre-section">Les questions qu’on nous pose.</h2>
        <div class="af-reponses">
            @foreach ($reponses as [$q, $r])
                <div class="apparait"><h3>{{ $q }}</h3><p>{{ $r }}</p></div>
            @endforeach
        </div>
    </section>

    <style>
        .vt .af-tete { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: clamp(2rem, 5vw, 5rem); align-items: end; }
        .vt .af-tete__texte { padding: clamp(2.5rem, 6vw, 6rem) 0 clamp(2rem, 4vw, 4rem); }
        .vt .af-tete h1 { font-size: clamp(2.4rem, 4.6vw, 5.5rem); line-height: 1.08; letter-spacing: -.01em; }
        .vt .af-tete h1 em { font-style: normal; color: var(--orange); }
        .vt .af-tete__chapeau { margin-top: 1.75rem; font-size: clamp(1.0625rem, 1.4vw, 1.375rem); color: var(--argile); max-width: 44ch; }
        .vt .af-tete__actions { margin-top: 2rem; }

        .vt .af-escalier { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: clamp(.5rem, 1vw, 1rem); align-items: end; height: clamp(17rem, 30vw, 26rem); }
        .vt .af-marche { display: flex; flex-direction: column; gap: .5rem; height: var(--h); padding: clamp(1rem, 1.6vw, 1.5rem); border-radius: calc(var(--rayon) - .25rem) calc(var(--rayon) - .25rem) 0 0; background: var(--surface); border: var(--trait) solid var(--bordure-sombre); border-bottom: 0; transform-origin: bottom; animation: af-monte 1s var(--mouvement) both; animation-delay: calc(.35s + var(--i) * .15s); }
        .vt .af-marche:last-child { background: var(--orange); border-color: var(--orange); }
        .vt .af-marche span { font: 400 .75rem/1.3 var(--petit); letter-spacing: .14em; text-transform: uppercase; color: var(--argile); }
        .vt .af-marche strong { font-size: clamp(2rem, 3.6vw, 3.75rem); font-weight: 400; line-height: 1; color: var(--orange); }
        .vt .af-marche small { font: 400 .875rem/1.35 var(--petit); color: var(--argile); }
        .vt .af-marche:last-child span, .vt .af-marche:last-child strong, .vt .af-marche:last-child small { color: var(--cacao); }
        @keyframes af-monte { from { transform: scaleY(0); opacity: 0; } to { transform: scaleY(1); opacity: 1; } }

        .vt .af-partage { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); gap: clamp(2rem, 5vw, 5rem); align-items: center; }
        .vt .af-partage__texte p:last-child { margin-top: 1.25rem; color: var(--taupe); font-size: clamp(1.0625rem, 1.3vw, 1.25rem); line-height: 1.5; max-width: 44ch; }
        .vt .af-boite { padding: clamp(1.75rem, 3.6vw, 3.25rem); border-radius: var(--rayon); background: var(--blanc-pur); border: var(--trait) solid var(--filet); }
        .vt .af-choix { display: inline-flex; gap: .25rem; padding: .3125rem; border-radius: 999rem; background: var(--blanc); border: var(--trait) solid var(--filet); }
        .vt .af-choix button { padding: .625rem 1.375rem; border: 0; border-radius: 999rem; background: transparent; color: var(--taupe); font: 400 .9375rem/1.2 var(--petit); cursor: pointer; transition: background .24s var(--mouvement), color .24s var(--mouvement); }
        .vt .af-choix button[aria-pressed="true"] { background: var(--cacao); color: var(--blanc); }
        .vt .af-total { margin-top: clamp(1.75rem, 3vw, 2.5rem); font: 400 .8125rem/1.3 var(--petit); letter-spacing: .14em; text-transform: uppercase; color: var(--orange-profond); }
        .vt .af-barre { display: flex; height: clamp(3.25rem, 5vw, 4.25rem); margin-top: 1rem; border-radius: 1rem; overflow: hidden; background: var(--filet); }
        .vt .af-barre div { flex: 0 0 var(--l); transition: flex-basis .6s var(--mouvement); }
        .vt .af-barre .af-vous { background: var(--orange); }
        .vt .af-barre .af-lui { background: var(--cacao); }
        .vt .af-legende { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: clamp(1rem, 2vw, 2rem); margin-top: clamp(1.75rem, 3vw, 2.5rem); }
        .vt .af-legende div { display: grid; gap: .625rem; padding: .25rem 0 .25rem 1.125rem; border-left: .25rem solid var(--c); }
        .vt .af-legende strong { font-size: clamp(1.5rem, 2.4vw, 2.25rem); font-weight: 400; line-height: 1; font-variant-numeric: tabular-nums; color: var(--cacao); }
        .vt .af-legende span { font: 400 .875rem/1.35 var(--petit); color: var(--taupe); }

        /* Le parcours : liste à gauche (l'étape en cours s'ouvre, sa barre se remplit), écran à droite. */
        .vt .af-parcours { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, .85fr); gap: clamp(2rem, 6vw, 6rem); align-items: center; }
        .vt .af-parcours .titre-section { color: var(--blanc); }
        .vt .af-etapes { margin: clamp(2rem, 4vw, 3rem) 0 0; padding: 0; list-style: none; }
        .vt .af-etapes li { position: relative; padding: 1.25rem 0 1.375rem; border-top: var(--trait) solid var(--bordure-sombre); }
        .vt .af-etapes button { display: flex; align-items: baseline; gap: 1rem; width: 100%; padding: 0; border: 0; background: none; text-align: left; cursor: pointer; font-family: var(--titre); font-size: clamp(1.25rem, 2vw, 1.875rem); color: var(--argile); transition: color .3s var(--mouvement); }
        .vt .af-etapes button span { font: 400 .875rem/1 var(--petit); letter-spacing: .1em; color: var(--argile); }
        .vt .af-etapes li.actif button, .vt .af-etapes button:hover { color: var(--blanc); }
        .vt .af-etapes li.actif button span { color: var(--orange); }
        .vt .af-etapes p { display: grid; grid-template-rows: 0fr; max-width: 40ch; color: var(--argile); line-height: 1.55; opacity: 0; overflow: hidden; max-height: 0; transition: max-height .5s var(--mouvement), opacity .5s var(--mouvement), margin .5s var(--mouvement); }
        .vt .af-etapes li.actif p { max-height: 8rem; opacity: 1; margin-top: .75rem; }
        .vt .af-etapes__barre { position: absolute; left: 0; top: calc(-1 * var(--trait)); height: .125rem; width: 100%; background: var(--orange); transform-origin: left; transform: scaleX(0); }
        .vt .af-etapes li.actif .af-etapes__barre { animation: af-avance var(--duree, 4.5s) linear forwards; }
        .vt .af-parcours.pause .af-etapes li.actif .af-etapes__barre { animation-play-state: paused; }
        @keyframes af-avance { to { transform: scaleX(1); } }

        .vt .af-ecran { position: relative; width: min(100%, 24rem); aspect-ratio: 9 / 13; justify-self: center; border-radius: 2rem; background: var(--blanc); border: .5rem solid var(--surface); overflow: hidden; }
        .vt .af-ecran__vue { position: absolute; inset: 0; display: flex; flex-direction: column; gap: 1rem; padding: 1.75rem 1.25rem; opacity: 0; transform: translateY(1.5rem) scale(.98); transition: opacity .5s var(--mouvement), transform .6s var(--mouvement); pointer-events: none; }
        .vt .af-ecran__vue.actif { opacity: 1; transform: none; }
        .vt .af-ecran__titre { font-size: 1.375rem; color: var(--cacao); }
        .vt .af-ecran__champ { display: flex; align-items: center; padding: .875rem 1rem; border-radius: 1rem; background: var(--blanc-pur); border: var(--trait) solid var(--filet); color: var(--taupe); white-space: nowrap; overflow: hidden; }
        .vt .af-ecran__champ b { font-weight: 400; color: var(--cacao); }
        .vt .af-ecran__vue.actif .af-ecran__champ b { display: inline-block; overflow: hidden; width: 0; border-right: .125rem solid var(--orange); animation: af-tape 1.4s steps(6) .3s forwards; }
        .vt .af-ecran__bouton { align-self: flex-start; padding: .75rem 1.25rem; border-radius: 999rem; background: var(--cacao); color: var(--blanc); font: 400 .9375rem/1 var(--petit); }
        .vt .af-ecran__vue.actif .af-ecran__bouton { animation: af-appui .5s var(--mouvement) 2s; }
        .vt .af-ecran__bulle { align-self: flex-end; max-width: 88%; padding: .875rem 1rem; border-radius: 1rem 1rem .25rem 1rem; background: var(--orange-pale); color: var(--cacao); line-height: 1.45; font-size: .9375rem; }
        .vt .af-ecran__vue.actif .af-ecran__bulle { animation: af-surgit .6s var(--mouvement) .4s both; }
        .vt .af-ecran__pastilles { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: auto; }
        .vt .af-ecran__pastilles span { padding: .5rem .875rem; border-radius: 999rem; border: var(--trait) solid var(--filet); font: 400 .8125rem/1 var(--petit); color: var(--taupe); }
        .vt .af-ecran__pastilles .vif { background: var(--orange); border-color: var(--orange); color: var(--cacao); }
        .vt .af-ecran__ligne, .vt .af-ecran__gain { display: flex; align-items: center; gap: .875rem; padding: .875rem 1rem; border-radius: 1rem; background: var(--blanc-pur); border: var(--trait) solid var(--filet); }
        .vt .af-ecran__ligne b { display: grid; place-items: center; flex: none; width: 2.5rem; height: 2.5rem; border-radius: 50%; background: var(--cacao); color: var(--blanc); font-weight: 400; }
        .vt .af-ecran__ligne div, .vt .af-ecran__gain div { display: grid; gap: .25rem; flex: 1; min-width: 0; }
        .vt .af-ecran__ligne strong, .vt .af-ecran__gain strong { font-weight: 400; color: var(--cacao); }
        .vt .af-ecran__ligne small, .vt .af-ecran__gain small { font: 400 .8125rem/1.2 var(--petit); color: var(--taupe); }
        .vt .af-ecran__ligne em { padding: .375rem .625rem; border-radius: 999rem; background: var(--orange); color: var(--cacao); font: 400 .75rem/1 var(--petit); font-style: normal; }
        .vt .af-ecran__ligne--pale { opacity: .55; }
        .vt .af-ecran__vue.actif > :nth-child(2) { animation: af-surgit .6s var(--mouvement) .35s both; }
        .vt .af-ecran__gain { background: var(--cacao); border-color: var(--cacao); }
        .vt .af-ecran__gain strong { color: var(--blanc); }
        .vt .af-ecran__gain small { color: var(--argile); }
        .vt .af-ecran__piece { flex: none; width: 2.5rem; height: 2.5rem; background: url("/images/chargement/tchin_orange_petit_x1.gif") center / contain no-repeat; }
        @keyframes af-tape { to { width: 6ch; } }
        @keyframes af-appui { 50% { transform: scale(.94); } }
        @keyframes af-surgit { from { opacity: 0; transform: translateY(1rem); } to { opacity: 1; transform: none; } }

        .vt .af-reponses { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 clamp(2rem, 5vw, 5rem); margin-top: clamp(1.5rem, 3vw, 2.5rem); }
        .vt .af-reponses div { padding: 1.5rem 0; border-top: var(--trait) solid var(--filet); }
        .vt .af-reponses h3 { font-size: clamp(1.125rem, 1.5vw, 1.375rem); font-weight: 400; color: var(--cacao); }
        .vt .af-reponses p { margin-top: .5rem; color: var(--taupe); line-height: 1.5; }

        @media (max-width: 900px) {
            .vt .af-tete, .vt .af-partage, .vt .af-parcours { grid-template-columns: minmax(0, 1fr); }
            .vt .af-tete__texte { padding-bottom: 0; }
            .vt .af-ecran { order: -1; width: min(100%, 20rem); aspect-ratio: 9 / 11; }
            .vt .af-parcours__gauche { order: -2; }
            .vt .af-reponses { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 600px) {
            .vt .af-legende { grid-template-columns: minmax(0, 1fr); gap: .875rem; }
            .vt .af-legende div { grid-template-columns: minmax(0, 1fr) auto; align-items: center; }
            .vt .af-legende span { grid-row: 1; }
            .vt .af-choix button { padding: .625rem 1.125rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .vt .af-marche { animation: none; }
            .vt .af-ecran__vue { transition: none; }
        }
    </style>

    <script>
        (function () {
            // Le partage de 1 000 F : la barre et les montants suivent le palier choisi.
            var boite = document.querySelector('[data-af-partage]');
            if (boite) {
                var lui = {{ $partF }};
                var fmt = function (n) { return Math.round(n).toLocaleString('fr-FR').replace(/\s/g, ' ') + ' F'; };
                boite.querySelectorAll('button[data-part]').forEach(function (b) {
                    b.addEventListener('click', function () {
                        var part = parseFloat(b.dataset.part);
                        boite.querySelectorAll('button[data-part]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
                        boite.querySelector('.af-vous').style.setProperty('--l', (part * 100) + '%');
                        boite.querySelector('[data-af="vous"]').textContent = fmt(1000 * part);
                        boite.querySelector('[data-af="tchin"]').textContent = fmt(1000 * (1 - part - lui));
                    });
                });
            }

            // Le parcours : chaque étape dure le temps de sa barre, puis passe à la suivante ; l'écran suit.
            // Démarre quand le bloc est visible, se met en pause au survol ; un clic choisit l'étape.
            var bloc = document.querySelector('[data-af-parcours]');
            if (!bloc) return;
            var etapes = bloc.querySelectorAll('.af-etapes li');
            var vues = bloc.querySelectorAll('.af-ecran__vue');
            var courant = 0;
            var montrer = function (n) {
                courant = (n + etapes.length) % etapes.length;
                etapes.forEach(function (li, i) {
                    li.classList.remove('actif');
                    if (i === courant) { void li.offsetWidth; li.classList.add('actif'); }
                });
                vues.forEach(function (v, i) { v.classList.toggle('actif', i === courant); });
            };
            etapes.forEach(function (li, i) {
                li.querySelector('button').addEventListener('click', function () { montrer(i); });
                li.querySelector('.af-etapes__barre').addEventListener('animationend', function () { montrer(courant + 1); });
            });
            bloc.addEventListener('mouseenter', function () { bloc.classList.add('pause'); });
            bloc.addEventListener('mouseleave', function () { bloc.classList.remove('pause'); });
            bloc.classList.add('pause');
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (e) {
                    if (e[0].isIntersecting) { bloc.classList.remove('pause'); montrer(courant); } else { bloc.classList.add('pause'); }
                }, { threshold: .4 }).observe(bloc);
            } else { bloc.classList.remove('pause'); }
        })();
    </script>
</x-layouts.vitrine>
