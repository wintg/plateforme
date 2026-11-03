@php
    use App\Support\Menu;

    /*
     * Le plan du site v2 (23 oct. 2026) : un index, groupe par groupe (numéro et titre à gauche, pages à droite, une ligne
     * par page avec sa phrase), et une recherche dans la tête qui filtre tout en direct. Les pages Produits et
     * Développeurs viennent du menu (Menu::lien), les documents légaux de leurs ancres sur /legal.
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    $w = rtrim(config('tchin.wintg.url', 'https://wintg.group'), '/');
    $menu = fn (string $g) => collect(Menu::cles($g))->map(fn ($k) => [Menu::lien($g, $k)['titre'] ?? $k, Menu::lien($g, $k)['texte'] ?? '', route($g === 'produits' ? 'produit' : 'developpeurs', $k), false])->all();
    $legal = [
        ['cgu', 'Conditions générales d’utilisation', 'Le contrat qui vous lie à Tchin.'],
        ['cgs', 'Conditions générales de services', 'Chaque service en détail.'],
        ['confidentialite', 'Politique de confidentialité', 'Vos données et vos droits.'],
        ['kyc', 'Politique KYC', 'La vérification d’identité.'],
        ['lcb-ft', 'Politique LCB-FT', 'La lutte contre le blanchiment.'],
        ['securite', 'Sécurité des transactions', 'Comment chaque opération est protégée.'],
        ['remboursement', 'Politique de remboursement', 'Quand et comment l’argent est rendu.'],
        ['mentions', 'Mentions légales', 'L’éditeur et l’hébergeur.'],
        ['charte', 'Charte d’utilisation responsable', 'Les bons usages et les interdits.'],
        ['services-produits', 'Services et produits vendus', 'Ce qui se vend sur Tchin.'],
        ['retour', 'Retour, remboursement et annulation', 'Annuler, retourner, se faire rembourser.'],
    ];

    // [titre du groupe, [[titre, phrase, adresse (null = bientôt), externe], ...]]
    $groupes = [
        ['Découvrir Tchin', [
            ['Accueil', 'Encaissez par Mobile Money et en crypto.', route('home'), false],
            ['Tarifs', 'Un seul tarif par moyen de paiement.', route('tarifs'), false],
            ['Agent IA : Letou', 'Votre assistant qui répond avec vos chiffres.', route('agent-ia'), false],
            ['Partenaires', 'Ceux qui travaillent avec nous.', route('partenaires'), false],
            ['Programme d’affiliation', 'Recommandez Tchin, touchez votre part.', route('affiliation'), false],
            ['Trophées', 'Un vrai trophée en métal à 10 et à 100 millions encaissés.', route('trophees'), false],
            ['Contact', 'WhatsApp, e-mail, réseaux.', route('contact'), false],
        ]],
        ['Produits', $menu('produits')],
        ['Développeurs', array_merge(
            [['Documentation', 'Guides, API et exemples.', Menu::DOCUMENTATION.'/tchin/', true], ['Statut du service', 'L’état de Tchin en direct.', 'https://statut.wintg.group/tchin/', true]],
            $menu('developpeurs')
        )],
        ['Informations légales', array_merge(
            array_map(fn ($d) => [$d[1], $d[2], route('legal').'#'.$d[0], false], $legal),
            [['Télécharger en PDF', 'Tous les documents, au format du kit Tchin.', route('legal.pdf'), false], ['Gérer les cookies', 'Changer votre choix à tout moment.', '#cookies', false]]
        )],
        ['Outils', [
            ['Écran client de caisse', 'L’écran que vos clients voient en boutique.', route('caisse.ecran'), false],
        ]],
        ['Groupe Wintg', [
            ['Wintg', 'Le groupe derrière Tchin.', $w, true],
            ['Letou', 'L’intelligence artificielle de Wintg.', 'https://xn--ltou-5oa.dev', true],
            ['Wintg Chain', 'La blockchain du groupe.', 'https://wintg.network', true],
            ['Wintg Event', 'Billetterie et événements.', 'https://event.wintg.group', true],
            ['Wintg Meet', 'Réunions en ligne.', 'https://meet.wintg.group', true],
            ['Carrières', 'Rejoindre l’équipe.', $w.'/carrieres', true],
            ['Investisseurs', 'Investir dans Wintg.', $w.'/investisseurs', true],
            ['Actionnaires', 'L’espace des actionnaires.', $w.'/actionnaires', true],
            ['Presse et médias', 'Logos, couleurs et visuels officiels.', 'https://press.wintg.group/tchin/', true],
            ['Académie', 'Se former avec Wintg.', 'https://etude.wintg.group', true],
        ]],
    ];
    $total = collect($groupes)->sum(fn ($g) => count($g[1]));
    $domaine = fn (?string $u) => $u ? preg_replace('/^xn--ltou-5oa\.dev$/', 'lètou.dev', (string) parse_url($u, PHP_URL_HOST)) : '';
@endphp
<x-layouts.vitrine title="Plan du site" description="Toutes les pages de Tchin et des sites du groupe Wintg, sur une seule page.">

    <section class="panneau panneau--nuit panneau--motif pl-tete" aria-labelledby="titre-plan">
        <div>
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Plan du site</p>
            <h1 id="titre-plan" class="entree" style="--i: 1">Tout Tchin, sur une seule page.</h1>
        </div>
        <div class="pl-recherche entree" style="--i: 2">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
            <input type="search" placeholder="Chercher une page" aria-label="Chercher une page" data-pl-cherche autocomplete="off">
            <span data-pl-compte>{{ $total }} pages</span>
        </div>
    </section>

    <section class="section pl-index" aria-label="Toutes les pages">
        @foreach ($groupes as $i => [$titre, $liens])
            <div class="pl-groupe" data-pl-groupe>
                <header class="pl-groupe__tete">
                    <span>{{ sprintf('%02d', $i + 1) }}</span>
                    <h2>{{ $titre }}</h2>
                    <small><b data-pl-n>{{ count($liens) }}</b> <i data-pl-mot>{{ count($liens) > 1 ? 'pages' : 'page' }}</i></small>
                </header>
                <ul class="pl-liens">
                    @foreach ($liens as [$nom, $texte, $url, $externe])
                        <li data-pl-ligne data-cherche="{{ mb_strtolower($nom.' '.$texte.' '.$titre) }}">
                            @if ($url === null)
                                <span class="pl-lien pl-lien--bientot"><strong>{{ $nom }}</strong><span>{{ $texte }}</span><em>Bientôt</em></span>
                            @else
                                <a class="pl-lien" href="{{ $url }}" @if ($externe) target="_blank" rel="noopener" @endif>
                                    <strong>{{ $nom }}</strong>
                                    <span>{{ $texte }}</span>
                                    <em>@if ($externe){{ $domaine($url) }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>@else<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>@endif</em>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <p class="pl-vide" data-pl-vide hidden>Aucune page ne correspond. <a href="{{ route('contact') }}">Écrivez-nous</a>, nous vous orientons.</p>
    </section>

    <style>
        .vt .pl-tete { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 26rem); gap: 2rem clamp(2rem, 5vw, 5rem); align-items: end; min-height: clamp(18rem, 42vh, 28rem); }
        .vt .pl-tete h1 { font-size: clamp(2.5rem, 5.2vw, 5.75rem); line-height: 1.05; letter-spacing: -.01em; max-width: 14ch; }
        .vt .pl-recherche { display: flex; align-items: center; gap: .75rem; padding: .875rem 1.25rem; border-radius: 999rem; background: var(--surface); border: var(--trait) solid var(--bordure-sombre); transition: border-color .25s var(--mouvement); }
        .vt .pl-recherche:focus-within { border-color: var(--orange); }
        .vt .pl-recherche svg { flex: none; width: 1.25rem; height: 1.25rem; fill: none; stroke: var(--argile); stroke-width: 2; stroke-linecap: round; }
        .vt .pl-recherche input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--blanc); font: 400 1.0625rem/1.3 var(--titre); }
        .vt .pl-recherche input::placeholder { color: var(--argile); }
        .vt .pl-recherche input::-webkit-search-cancel-button { display: none; }
        .vt .pl-recherche span { flex: none; font: 400 .8125rem/1 var(--petit); color: var(--orange); white-space: nowrap; }

        .vt .pl-index { display: grid; gap: 0; }
        .vt .pl-groupe { display: grid; grid-template-columns: minmax(12rem, .32fr) minmax(0, 1fr); gap: 1.5rem clamp(2rem, 5vw, 5rem); padding: clamp(2rem, 4vw, 3.25rem) 0; border-top: var(--trait) solid var(--filet); }
        .vt .pl-groupe:first-child { border-top: 0; padding-top: 0; }
        .vt .pl-groupe[hidden] { display: none; }
        .vt .pl-groupe__tete { position: sticky; top: 7rem; align-self: start; display: grid; gap: .5rem; }
        .vt .pl-groupe__tete > span { font: 400 .8125rem/1 var(--petit); letter-spacing: .14em; color: var(--orange-profond); }
        .vt .pl-groupe__tete h2 { font-size: clamp(1.75rem, 2.6vw, 2.5rem); line-height: 1.1; font-weight: 400; color: var(--cacao); }
        .vt .pl-groupe__tete small { font: 400 .875rem/1.3 var(--petit); color: var(--taupe); }
        .vt .pl-groupe__tete small b, .vt .pl-groupe__tete small i { font-weight: 400; font-style: normal; }
        .vt .pl-liens { display: grid; margin: 0; padding: 0; list-style: none; border-top: var(--trait) solid var(--filet); }
        .vt .pl-liens li[hidden] { display: none; }
        .vt .pl-lien { display: grid; grid-template-columns: minmax(10rem, .42fr) minmax(0, 1fr) auto; align-items: center; gap: .375rem 1.5rem; padding: 1.125rem 0; border-bottom: var(--trait) solid var(--filet); color: var(--cacao); text-decoration: none; transition: padding .3s var(--mouvement), background .3s var(--mouvement); }
        .vt a.pl-lien:hover { padding-inline: 1rem; background: var(--blanc-pur); }
        .vt .pl-lien strong { font-size: clamp(1.125rem, 1.5vw, 1.375rem); font-weight: 400; line-height: 1.25; }
        .vt .pl-lien > span { color: var(--taupe); line-height: 1.45; }
        .vt .pl-lien em { display: inline-flex; align-items: center; gap: .5rem; font: 400 .8125rem/1 var(--petit); font-style: normal; color: var(--taupe); white-space: nowrap; }
        .vt .pl-lien em svg { width: 1.125rem; height: 1.125rem; fill: none; stroke: var(--orange-profond); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; transition: transform .3s var(--mouvement); }
        .vt a.pl-lien:hover em svg { transform: translateX(.25rem); }
        .vt .pl-lien--bientot { color: var(--taupe); }
        .vt .pl-lien--bientot em { padding: .375rem .625rem; border-radius: 999rem; background: var(--orange-pale); color: var(--orange-profond); letter-spacing: .08em; text-transform: uppercase; font-size: .6875rem; }
        .vt .pl-vide { padding: 2rem 0; color: var(--taupe); font-size: 1.125rem; }
        .vt .pl-vide a { color: var(--orange-profond); }

        @media (max-width: 900px) {
            .vt .pl-tete { grid-template-columns: minmax(0, 1fr); }
            .vt .pl-groupe { grid-template-columns: minmax(0, 1fr); }
            .vt .pl-groupe__tete { position: static; grid-template-columns: auto 1fr auto; align-items: baseline; gap: .875rem; }
            .vt .pl-lien { grid-template-columns: minmax(0, 1fr) auto; }
            .vt .pl-lien > span { grid-column: 1; grid-row: 2; font-size: .9375rem; }
            .vt .pl-lien em { grid-column: 2; grid-row: 1 / span 2; }
            .vt a.pl-lien em { font-size: 0; gap: 0; }
        }
    </style>

    <script>
        (function () {
            var champ = document.querySelector('[data-pl-cherche]');
            if (!champ) return;
            var compte = document.querySelector('[data-pl-compte]'), vide = document.querySelector('[data-pl-vide]');
            var sans = function (t) { return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
            champ.addEventListener('input', function () {
                var q = sans(champ.value.trim()), total = 0;
                document.querySelectorAll('[data-pl-groupe]').forEach(function (g) {
                    var n = 0;
                    g.querySelectorAll('[data-pl-ligne]').forEach(function (li) {
                        var ok = !q || sans(li.dataset.cherche).indexOf(q) !== -1;
                        li.hidden = !ok; if (ok) n++;
                    });
                    g.hidden = n === 0; g.querySelector('[data-pl-n]').textContent = n; g.querySelector('[data-pl-mot]').textContent = n > 1 ? 'pages' : 'page'; total += n;
                });
                compte.textContent = total + (total > 1 ? ' pages' : ' page');
                vide.hidden = total !== 0;
            });
        })();
    </script>
</x-layouts.vitrine>
