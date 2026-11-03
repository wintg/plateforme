@php
    /*
     * Informations légales de Tchin, v4 (23 oct. 2026) : ONZE documents sur une seule page, rédigés au complet comme
     * ceux des grandes plateformes de paiement : CGU, CGS, confidentialité, KYC, LCB-FT, sécurité des transactions,
     * remboursement, mentions légales, charte d'utilisation responsable, services et produits, retour/remboursement/
     * annulation. Chaque document est un fichier de resources/views/pages/legal/ ; ses articles sont numérotés « 3.4 ».
     * Les chiffres viennent du site (Tarifs, réglages, services) : rien n'est écrit en dur quand il existe une source.
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    $wa       = config('tchin.contact.whatsapp', '22873384990');
    $waDisp   = config('tchin.contact.whatsapp_display', '+228 73 38 49 90');
    $waUrl    = 'https://wa.me/'.$wa;
    $mail     = config('tchin.contact.email', 'contact@wintg.group');
    $site     = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $hote     = parse_url($site, PHP_URL_HOST);
    $resume   = \App\Support\Tarifs::resume();
    $crypto   = \App\Support\Tarifs::resume('crypto');
    $prixKyc  = number_format(\App\Services\VerificationsApi::prix(), 0, ',', "\u{202F}");
    $f        = fn ($n) => number_format((float) $n, 0, ',', "\u{202F}")."\u{00A0}F";
    $pays     = \App\Support\Pays::phrase('a');
    $retMin   = $f(\App\Services\RetraitsArgent::MINIMUM);
    $retMax   = $f(\App\Services\RetraitsArgent::MAXIMUM);
    $cofMin   = $f(\App\Services\Coffres::MINIMUM);
    $cofMax   = $f(\App\Services\Coffres::MAXIMUM);
    $cofPlaf  = $f(\App\Services\Coffres::PLAFOND_VERSEMENT);
    $version  = '4.1';
    $vigueur  = '1er novembre 2026';

    // Les onze documents, dans l'ordre demandé : [ancre, titre, ce qu'il règle].
    $documents = [
        ['cgu', 'Conditions générales d’utilisation', 'Le contrat qui vous lie à Tchin : compte, accès, obligations de chacun.'],
        ['cgs', 'Conditions générales de services', 'Chaque service en détail : encaisser, payer, envoyer, retirer, crypto, coffre, Letou, API.'],
        ['confidentialite', 'Politique de confidentialité', 'Les données que nous traitons, pourquoi, combien de temps, et vos droits.'],
        ['kyc', 'Politique KYC', 'Comment et pourquoi nous vérifions l’identité de nos utilisateurs.'],
        ['lcb-ft', 'Politique LCB-FT', 'Notre dispositif contre le blanchiment de capitaux et le financement du terrorisme.'],
        ['securite', 'Politique de sécurité des transactions', 'Comment chaque opération est protégée, de votre accord à son exécution.'],
        ['remboursement', 'Politique de remboursement', 'Quand et comment l’argent vous est rendu, et dans quels délais.'],
        ['mentions', 'Mentions légales', 'L’éditeur, le directeur de la publication, l’hébergeur et la propriété du site.'],
        ['charte', 'Charte d’utilisation responsable', 'Les bons usages, les usages interdits et ce qui arrive en cas d’abus.'],
        ['services-produits', 'Services et produits vendus', 'Ce que Tchin vend, ce que nos marchands peuvent vendre, et ce qui est exclu.'],
        ['retour', 'Conditions de retour, de remboursement et d’annulation', 'Annuler une opération, un abonnement, un coffre ; retourner un achat fait chez un marchand.'],
    ];

    // Ajoute les espaces insécables de la typographie française (avant : ; ? ! », après «) dans le texte des documents.
    $fr = fn (string $html) => preg_replace(['/ ([:;?!»])/u', '/« /u'], ["\u{202F}$1", "«\u{202F}"], $html);
@endphp

<x-layouts.vitrine title="Informations légales"
    description="Conditions générales d’utilisation et de services de Tchin, politique de confidentialité, KYC, LCB-FT, sécurité des transactions, remboursement, mentions légales, charte d’utilisation, services vendus et conditions d’annulation.">

    {{-- ===== La tête ===== --}}
    <section class="panneau panneau--nuit panneau--motif lg-tete" aria-labelledby="titre-legal">
        <nav class="lg-ariane entree" style="--i: 0" aria-label="Fil d’Ariane"><a href="{{ route('home') }}">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Informations légales</span></nav>
        <h1 id="titre-legal" class="entree" style="--i: 1">Informations légales.</h1>
        <p class="lg-tete__chapeau entree" style="--i: 2">Tous les textes qui encadrent Tchin, réunis sur une seule page : nos conditions, nos politiques et nos engagements, écrits pour être lus.</p>
        <ul class="lg-tete__faits entree" style="--i: 3">
            <li><strong>{{ count($documents) }}</strong><span>documents</span></li>
            <li><strong>{{ $version }}</strong><span>version en vigueur</span></li>
            <li><strong>{{ $vigueur }}</strong><span>dernière mise à jour</span></li>
        </ul>
    </section>

    <section class="section lg-page">
        {{-- Le sommaire : les onze documents ; celui qu'on lit s'allume, ses articles s'ouvrent dessous. --}}
        <nav class="lg-sommaire" aria-label="Les documents" data-lg-sommaire>
            <p class="etiquette">Les documents</p>
            <ol>
                @foreach ($documents as $i => [$id, $titre])
                    <li data-doc="{{ $id }}"><a href="#{{ $id }}"><span>{{ sprintf('%02d', $i + 1) }}</span>{{ $titre }}</a><ol class="lg-sommaire__articles"></ol></li>
                @endforeach
            </ol>
            <a class="lg-imprimer" href="{{ route('legal.pdf') }}">Télécharger en PDF</a>
        </nav>

        <div class="lg">
            @foreach ($documents as $i => [$id, $titre, $objet])
                <section class="lg-doc" id="{{ $id }}" aria-labelledby="titre-{{ $id }}">
                    <header class="lg-doc__tete">
                        <p class="lg-doc__numero">Document {{ sprintf('%02d', $i + 1) }}</p>
                        <h2 id="titre-{{ $id }}">{{ $titre }}</h2>
                        <p class="lg-doc__objet">{{ $objet }}</p>
                        <p class="lg-doc__meta">Version {{ $version }} · en vigueur le {{ $vigueur }} · éditée par Wintg</p>
                    </header>
                    @php $d = $i + 1; @endphp
                    {!! $fr(view('pages.legal.'.$id, compact('d', 'waDisp', 'waUrl', 'mail', 'site', 'hote', 'resume', 'crypto', 'prixKyc', 'f', 'pays', 'retMin', 'retMax', 'cofMin', 'cofMax', 'cofPlaf', 'version', 'vigueur'))->render()) !!}
                </section>
            @endforeach

            <aside class="lg-encadre">
                <strong>Une question sur l’un de ces textes ?</strong>
                <span>Écrivez-nous sur WhatsApp au <a href="{{ $waUrl }}" target="_blank" rel="noopener">{{ $waDisp }}</a> ou à <a href="mailto:{{ $mail }}">{{ $mail }}</a>. Nous ne vous demanderons jamais votre Tchin PIN ni un code de connexion reçu par courriel.</span>
            </aside>
        </div>
    </section>

    {{-- Téléphone (24 oct. 2026), comme la documentation : une pastille flottante ouvre une feuille pour choisir le document. --}}
    <button type="button" class="lg-flottant" data-lg-flottant aria-haspopup="dialog">
        <span class="lg-flottant__icone" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="lg-flottant__texte"><small data-lg-flottant-no>DOCUMENTS</small><b data-lg-flottant-titre>Informations légales</b></span>
    </button>
    <div class="lg-feuille" data-lg-feuille hidden>
        <div class="lg-feuille__voile" data-lg-feuille-fermer></div>
        <div class="lg-feuille__boite" role="dialog" aria-modal="true" aria-labelledby="lg-feuille-titre">
            <div class="lg-feuille__tete">
                <span class="lg-feuille__image"><img src="{{ asset('images/marque/tchin_symbole_orange.svg') }}" alt=""></span>
                <span><strong id="lg-feuille-titre">Informations légales</strong><small>Choisissez ce que vous voulez lire</small></span>
            </div>
            <ol class="lg-feuille__liste">
                @foreach ($documents as $i => [$id, $titre])
                    <li><a href="#{{ $id }}" data-lg-lien="{{ $id }}"><span>{{ sprintf('%02d', $i + 1) }}</span>{{ $titre }}</a></li>
                @endforeach
            </ol>
            <a class="lg-feuille__pdf" href="{{ route('legal.pdf') }}">Télécharger en PDF</a>
            <button type="button" class="lg-feuille__fermer" data-lg-feuille-fermer>Fermer</button>
        </div>
    </div>

    <style>
        .lg-flottant, .lg-feuille { display: none; }
        @media (max-width: 960px) {
            .vt .lg-sommaire { display: none !important; }
            .lg-flottant { position: fixed; z-index: 60; left: 50%; bottom: max(.875rem, env(safe-area-inset-bottom)); transform: translateX(-50%); display: flex; align-items: center; gap: .75rem; width: max-content; max-width: calc(100% - 2rem); box-sizing: border-box; padding: .5rem 1.25rem .5rem .5rem; border: 0; border-radius: 999rem; background: #171310; color: #FFF8EF; font: 400 1rem/1.2 "Slabo 27px", Georgia, serif; text-align: left; box-shadow: 0 .625rem 1.875rem rgba(23, 19, 16, .28); cursor: pointer; }
            .lg-flottant__icone { display: grid; place-content: center; gap: .25rem; flex: none; width: 2.5rem; height: 2.5rem; border-radius: 50%; background: #E67A1E; }
            .lg-flottant__icone i { display: block; width: 1rem; height: .125rem; border-radius: .125rem; background: #3A1C0A; }
            .lg-flottant__icone i:nth-child(2) { width: .6875rem; }
            .lg-flottant__texte { display: grid; min-width: 0; flex: 1; }
            .lg-flottant__texte small { font: 400 .6875rem/1.3 "Slabo 13px", Georgia, serif; letter-spacing: .14em; color: #E67A1E; }
            .lg-flottant__texte b { font-weight: 400; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .lg-feuille { position: fixed; inset: 0; z-index: 70; display: block; }
            .lg-feuille[hidden] { display: none; }
            .lg-feuille__voile { position: absolute; inset: 0; background: rgba(23, 19, 16, .55); }
            .lg-feuille__boite { position: absolute; left: .75rem; right: .75rem; box-sizing: border-box; overflow: hidden; bottom: max(.75rem, env(safe-area-inset-bottom)); max-height: 80vh; max-height: 80dvh; display: flex; flex-direction: column; gap: .5rem; padding: 1rem 1rem .875rem; border-radius: 1.5rem; background: #FFF8EF; animation: lg-monte .35s cubic-bezier(.2, .8, .2, 1); }
            @keyframes lg-monte { from { transform: translateY(1.5rem); opacity: 0; } to { transform: none; opacity: 1; } }
            .lg-feuille__tete { display: flex; align-items: center; gap: .75rem; }
            .lg-feuille__image { display: grid; place-items: center; flex: none; width: 2.5rem; height: 2.5rem; border-radius: 50%; background: #171310; }
            .lg-feuille__image img { width: 1.5rem; height: auto; }
            .lg-feuille__tete strong { display: block; color: #3A1C0A; font-size: 1.1875rem; font-weight: 400; line-height: 1.2; }
            .lg-feuille__tete small { display: block; color: #6E5846; font: 400 .8125rem/1.3 "Slabo 13px", Georgia, serif; }
            .lg-feuille__liste { list-style: none; display: grid; margin: 0 -.375rem; padding: 0; min-width: 0; min-height: 0; flex: 1 1 auto; overflow-y: auto; }
            .lg-feuille__liste li { min-width: 0; }
            .lg-feuille__liste a { display: grid; grid-template-columns: 1.75rem minmax(0, 1fr); align-items: baseline; padding: .375rem .5rem; border-radius: .625rem; color: #3A1C0A; font-size: .875rem; line-height: 1.25; text-decoration: none; }
            .lg-feuille__liste a span { font: 400 .75rem/1 "Slabo 13px", Georgia, serif; letter-spacing: .08em; color: #A84A08; }
            .lg-feuille__liste a.actif { background: #FDE8D4; color: #A84A08; }
            .lg-feuille__liste a.actif span { color: #E67A1E; }
            .lg-feuille__pdf { flex: none; align-self: center; color: #A84A08; font-size: .875rem; }
            .lg-feuille__fermer { flex: none; width: 100%; min-height: 2.75rem; border: 0; border-radius: 999rem; background: #171310; color: #FFF8EF; font: 400 1rem/1 "Slabo 27px", Georgia, serif; cursor: pointer; }
            html.lg-feuille-ouverte { overflow: hidden; }
            .vt .lg { padding-bottom: 4.5rem; }
        }
        @media print { .lg-flottant, .lg-feuille { display: none !important; } }

        .vt .lg-tete { display: grid; align-content: end; gap: 1.25rem; min-height: clamp(20rem, 46vh, 30rem); }
        .vt .lg-ariane { display: flex; gap: .6rem; font: 400 .8125rem/1 var(--petit); letter-spacing: .06em; color: var(--argile); }
        .vt .lg-ariane a { color: var(--argile); text-decoration: none; }
        .vt .lg-ariane a:hover, .vt .lg-ariane [aria-current] { color: var(--blanc); }
        .vt .lg-tete h1 { font-size: clamp(2.5rem, 5.4vw, 6rem); line-height: 1.05; letter-spacing: -.01em; }
        .vt .lg-tete__chapeau { max-width: 52ch; font-size: clamp(1.0625rem, 1.4vw, 1.375rem); color: var(--argile); }
        .vt .lg-tete__faits { display: flex; flex-wrap: wrap; gap: .75rem 3rem; margin: 1rem 0 0; padding: 1.5rem 0 0; list-style: none; border-top: var(--trait) solid var(--bordure-sombre); }
        .vt .lg-tete__faits li { display: grid; gap: .25rem; }
        .vt .lg-tete__faits strong { font-size: clamp(1.375rem, 2vw, 2rem); font-weight: 400; color: var(--orange); white-space: nowrap; }
        .vt .lg-tete__faits span { font: 400 .8125rem/1.3 var(--petit); color: var(--argile); }

        .vt .lg-page { display: grid; grid-template-columns: minmax(15rem, .38fr) minmax(0, 1fr); gap: clamp(2rem, 6vw, 7rem); align-items: start; }
        .vt .lg-sommaire { position: sticky; top: 6.5rem; max-height: calc(100vh - 8rem); overflow-y: auto; scrollbar-width: thin; }
        .vt .lg-sommaire > ol { display: grid; margin: 0; padding: 0; list-style: none; border-top: var(--trait) solid var(--filet); }
        .vt .lg-sommaire > ol > li { border-bottom: var(--trait) solid var(--filet); }
        .vt .lg-sommaire > ol > li > a { display: flex; gap: .875rem; padding: .75rem 0; color: var(--cacao); text-decoration: none; font-size: .9375rem; line-height: 1.35; transition: color .25s var(--mouvement); }
        .vt .lg-sommaire > ol > li > a span { flex: none; font: 400 .75rem/1.8 var(--petit); letter-spacing: .12em; color: var(--orange-profond); }
        .vt .lg-sommaire > ol > li > a:hover, .vt .lg-sommaire li.actif > a { color: var(--orange-profond); }
        .vt .lg-sommaire__articles { display: none; margin: 0 0 .75rem 2.125rem; padding: 0; list-style: none; }
        .vt .lg-sommaire li.actif .lg-sommaire__articles { display: grid; gap: .125rem; }
        .vt .lg-sommaire__articles a b { display: inline-block; min-width: 2.25rem; font: 400 .75rem/1 var(--petit); color: var(--orange-profond); }
        .vt .lg-sommaire__articles a { display: block; padding: .25rem 0; color: var(--taupe); text-decoration: none; font-size: .8125rem; line-height: 1.35; }
        .vt .lg-sommaire__articles a:hover, .vt .lg-sommaire__articles a.actif { color: var(--orange-profond); }
        .vt .lg-imprimer { display: inline-block; text-decoration: none; margin-top: 1.25rem; padding: .625rem 1.125rem; border-radius: 999rem; border: var(--trait) solid var(--filet); background: var(--blanc-pur); color: var(--cacao); font: 400 .875rem/1.2 var(--petit); cursor: pointer; }
        .vt .lg-imprimer:hover { border-color: var(--orange); }

        .vt .lg { max-width: 50rem; display: grid; gap: clamp(3.5rem, 7vw, 6rem); }
        .vt .lg-doc { scroll-margin-top: 6.5rem; }
        .vt .lg-doc__tete { padding: clamp(1.5rem, 3vw, 2.25rem); border-radius: var(--rayon); background: var(--nuit); color: var(--blanc); margin-bottom: clamp(1.5rem, 3vw, 2.5rem); }
        .vt .lg-doc__numero { font: 400 .75rem/1.3 var(--petit); letter-spacing: .16em; text-transform: uppercase; color: var(--orange); }
        .vt .lg-doc__tete h2 { margin-top: .75rem; font-size: clamp(1.75rem, 3vw, 2.75rem); line-height: 1.1; font-weight: 400; color: var(--blanc); }
        .vt .lg-doc__objet { margin-top: .875rem; color: var(--argile); max-width: 56ch; line-height: 1.55; }
        .vt .lg-doc__meta { margin-top: 1.25rem; padding-top: 1rem; border-top: var(--trait) solid var(--bordure-sombre); font: 400 .8125rem/1.4 var(--petit); color: var(--argile); }
        .vt .lg-doc article { scroll-margin-top: 6.5rem; padding: 1.5rem 0; border-top: var(--trait) solid var(--filet); }
        .vt .lg-doc article:first-of-type { border-top: 0; padding-top: 0; }
        .vt .lg-doc h3 { display: flex; align-items: baseline; gap: .875rem; margin: 0 0 .75rem; font-size: clamp(1.25rem, 1.7vw, 1.5rem); line-height: 1.3; font-weight: 400; color: var(--cacao); }
        .vt .lg-doc h3 span { flex: none; font: 400 .8125rem/1 var(--petit); letter-spacing: .08em; color: var(--orange-profond); }
        .vt .lg-doc h4 { margin: 1.125rem 0 .375rem; font-size: 1.0625rem; font-weight: 400; color: var(--cacao); }
        .vt .lg-doc p, .vt .lg-doc li, .vt .lg-doc dd { color: var(--taupe); line-height: 1.75; }
        .vt .lg-doc p + p, .vt .lg-doc ul + p, .vt .lg-doc ol + p, .vt .lg-doc dl + p, .vt .lg-doc p + ul, .vt .lg-doc p + ol, .vt .lg-doc p + dl { margin-top: .75rem; }
        .vt .lg-doc ul, .vt .lg-doc ol.lg-liste { display: grid; gap: .5rem; margin: .75rem 0 0; padding-left: 1.25em; }
        .vt .lg-doc ul { list-style: disc; }
        .vt .lg-doc ol.lg-liste { list-style: lower-alpha; }
        .vt .lg-doc li::marker { color: var(--orange); }
        .vt .lg-doc strong { color: var(--cacao); font-weight: 400; }
        .vt .lg-doc a { color: var(--orange-profond); }
        .vt .lg-doc dl { display: grid; grid-template-columns: minmax(8rem, max-content) minmax(0, 1fr); gap: .625rem 1.75rem; margin: .75rem 0 0; }
        .vt .lg-doc dt { padding-top: .25rem; font: 400 .75rem/1.6 var(--petit); letter-spacing: .1em; text-transform: uppercase; color: var(--cacao); }
        .vt .lg-doc dd { margin: 0; }
        .vt .lg-tableau { display: grid; margin-top: 1rem; border-top: var(--trait) solid var(--filet); }
        .vt .lg-tableau > div { display: grid; grid-template-columns: minmax(9rem, 13rem) minmax(0, 1fr); gap: .5rem 1.5rem; padding: 1.125rem 0; border-bottom: var(--trait) solid var(--filet); }
        .vt .lg-tableau > div > strong { font-size: 1.0625rem; line-height: 1.35; }
        .vt .lg-tableau > div > p { margin: 0; }
        .vt .lg-note { margin-top: 1rem; padding: 1rem 1.25rem; border-radius: 1rem; background: var(--orange-pale); color: var(--cacao) !important; }
        .vt .lg-encadre { display: grid; gap: .5rem; padding: clamp(1.5rem, 3vw, 2.25rem); border-radius: var(--rayon); background: var(--orange-pale); color: var(--cacao); line-height: 1.6; }
        .vt .lg-encadre strong { font-size: 1.25rem; font-weight: 400; }
        .vt .lg-encadre a { color: var(--orange-profond); }

        @media (max-width: 960px) {
            .vt .lg-page { grid-template-columns: minmax(0, 1fr); }
            .vt .lg-sommaire { position: static; max-height: none; overflow: visible; }
            .vt .lg-sommaire li.actif .lg-sommaire__articles { display: none; }
        }
        @media (max-width: 640px) {
            .vt .lg-doc dl, .vt .lg-tableau > div { grid-template-columns: minmax(0, 1fr); gap: .25rem; }
            .vt .lg-doc dd { margin-bottom: .5rem; }
        }
        @media print {
            .vt .entete, .vt .pied, .vt .lg-sommaire, .vt .lg-tete__faits { display: none !important; }
            .vt .lg-page { display: block; }
            .vt .lg-doc { break-before: page; }
            .vt .lg-doc__tete { background: none; color: #000; border: var(--trait) solid #000; }
            .vt .lg-doc__tete h2 { color: #000; }
        }
    </style>

    <script>
        (function () {
            // Le sommaire        (function () {
            // Téléphone : la pastille flottante et la feuille des documents.
            var bouton = document.querySelector('[data-lg-flottant]'), feuille = document.querySelector('[data-lg-feuille]');
            if (!bouton || !feuille) return;
            var basculer = function (oui) { feuille.hidden = !oui; document.documentElement.classList.toggle('lg-feuille-ouverte', oui); };
            bouton.addEventListener('click', function () { basculer(true); });
            feuille.addEventListener('click', function (e) { if (e.target.closest('[data-lg-feuille-fermer]') || e.target.closest('a')) basculer(false); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') basculer(false); });
            var docs = Array.prototype.slice.call(document.querySelectorAll('.lg-doc')), dernier = null, attente = false;
            var suivre = function () {
                attente = false;
                var actif = null;
                docs.forEach(function (d) { if (d.getBoundingClientRect().top <= window.innerHeight * .3) actif = d; });
                if (actif === dernier) return;
                dernier = actif;
                var lien = actif ? feuille.querySelector('[data-lg-lien="' + actif.id + '"]') : null;
                feuille.querySelectorAll('[data-lg-lien]').forEach(function (a) { a.classList.toggle('actif', a === lien); });
                document.querySelector('[data-lg-flottant-no]').textContent = lien ? 'DOCUMENT ' + lien.querySelector('span').textContent : 'DOCUMENTS';
                document.querySelector('[data-lg-flottant-titre]').textContent = lien ? lien.textContent.replace(/^\d+/, '').trim() : 'Informations légales';
            };
            window.addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(suivre); } }, { passive: true });
            suivre();
        })();

        (function () {
            // Le sommaire suit la lecture : le document lu s'allume, et la liste de ses articles s'ouvre dessous.
            var nav = document.querySelector('[data-lg-sommaire]');
            if (!nav) return;
            nav.querySelectorAll('li[data-doc]').forEach(function (li) {
                var doc = document.getElementById(li.dataset.doc);
                var liste = li.querySelector('.lg-sommaire__articles');
                if (!doc || !liste) return;
                doc.querySelectorAll('article[id]').forEach(function (a) {
                    var h = a.querySelector('h3');
                    if (!h) return;
                    var item = document.createElement('li');
                    var lien = document.createElement('a');
                    lien.href = '#' + a.id;
                    var no = h.querySelector('span');
                    var b = document.createElement('b');
                    b.textContent = no ? no.textContent : '';
                    lien.appendChild(b);
                    lien.appendChild(document.createTextNode(h.textContent.replace(b.textContent, '').replace(/\s+/g, ' ').trim()));
                    item.appendChild(lien);
                    liste.appendChild(item);
                });
            });
            var docs = Array.prototype.slice.call(document.querySelectorAll('.lg-doc'));
            var articles = Array.prototype.slice.call(document.querySelectorAll('.lg-doc article[id]'));
            var attente = false;
            var maj = function () {
                attente = false;
                var ligne = window.innerHeight * .3, docActif = null, artActif = null;
                docs.forEach(function (d) { if (d.getBoundingClientRect().top <= ligne) docActif = d.id; });
                articles.forEach(function (a) { if (a.getBoundingClientRect().top <= ligne) artActif = a.id; });
                nav.querySelectorAll('li[data-doc]').forEach(function (li) { li.classList.toggle('actif', li.dataset.doc === docActif); });
                nav.querySelectorAll('.lg-sommaire__articles a').forEach(function (a) { a.classList.toggle('actif', a.getAttribute('href') === '#' + artActif); });
                var lien = nav.querySelector('.lg-sommaire__articles a.actif');
                if (lien && window.innerWidth > 960) {
                    var r = lien.getBoundingClientRect(), n = nav.getBoundingClientRect();
                    if (r.top < n.top || r.bottom > n.bottom) nav.scrollTop += r.top - n.top - n.height / 2;
                }
            };
            window.addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(maj); } }, { passive: true });
            maj();
        })();
    </script>
</x-layouts.vitrine>
