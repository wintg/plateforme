@php
    /*
     * La page « Trophées » (3 nov. 2026, dictée). Tchin envoie un vrai trophée en métal quand le total de ce qui ENTRE
     * sur un compte passe un cap : les paiements des clients (type payment) et l'argent reçu d'autres comptes Tchin
     * (transfer_in), réussis et en réel. Ce qui sort ne compte pas. Deux trophées : la Pile d'argent (10 000 000 F)
     * et la Pile d'or (100 000 000 F). Rendus 3D : travail/trophees/trophees.py (Blender).
     * Section 1 (d'après « Contests » de Higgsfield) : les deux trophées. Section 2 (d'après « Featured creators ») :
     * les lauréats, sans aucun montant affiché ; tant qu'il n'y en a pas, des cadres vides qui les attendent.
     */
    $paliers = [
        'argent' => ['nom' => 'Pile d’argent', 'cap' => 10_000_000, 'image' => '/images/trophees/argent.webp'],
        'or' => ['nom' => 'Pile d’or', 'cap' => 100_000_000, 'image' => '/images/trophees/or.webp'],
    ];
    $fcfa = fn (int $n) => number_format($n, 0, ',', ' ').' F';

    // Les lauréats (relus toutes les 10 minutes) : le total de ce qui est entré, du plus grand au plus petit.
    $laureats = \Illuminate\Support\Facades\Cache::remember('trophees.laureats.v1', 600, function () use ($paliers) {
        $totaux = \Illuminate\Support\Facades\DB::table('transactions')
            ->whereIn('type', ['payment', 'transfer_in'])->where('status', 'completed')
            ->where(fn ($q) => $q->where('env', 'live')->orWhereNull('env'))
            ->groupBy('user_id')->havingRaw('SUM(amount) >= ?', [$paliers['argent']['cap']])
            ->orderByDesc(\Illuminate\Support\Facades\DB::raw('SUM(amount)'))
            ->pluck(\Illuminate\Support\Facades\DB::raw('SUM(amount)'), 'user_id');
        $pays = \App\Support\Pays::actifs()->keyBy('code');

        return \App\Models\User::whereIn('id', $totaux->keys())->get()
            ->sortByDesc(fn ($u) => $totaux[$u->id])->values()
            ->map(fn ($u) => [
                'nom' => $u->business_name ?: $u->name,
                'photo' => $u->avatarUrl(),
                'pays' => $pays[strtoupper((string) $u->country)]['name'] ?? null,
                'palier' => $totaux[$u->id] >= $paliers['or']['cap'] ? 'or' : 'argent',
            ])->all();
    });

    // Un rameau de laurier (le gauche ; le droit est le même, retourné) : des feuilles le long d'une courbe.
    $rameau = function () {
        [$x0, $y0, $x1, $y1, $x2, $y2] = [30, 96, 2, 52, 24, 4];
        $svg = '<path d="M'.$x0.' '.$y0.'Q'.$x1.' '.$y1.' '.$x2.' '.$y2.'" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>';
        foreach (range(0, 6) as $i) {
            $t = .08 + $i * .135;
            $x = (1 - $t) ** 2 * $x0 + 2 * $t * (1 - $t) * $x1 + $t ** 2 * $x2;
            $y = (1 - $t) ** 2 * $y0 + 2 * $t * (1 - $t) * $y1 + $t ** 2 * $y2;
            $a = rad2deg(atan2(2 * (1 - $t) * ($y1 - $y0) + 2 * $t * ($y2 - $y1), 2 * (1 - $t) * ($x1 - $x0) + 2 * $t * ($x2 - $x1)));
            foreach ([-38, 38] as $k => $ecart) {
                $th = $a + $ecart;
                $l = $k ? 6.5 : 8;
                $svg .= sprintf('<ellipse rx="%.1f" ry="%.1f" fill="currentColor" transform="translate(%.1f %.1f) rotate(%.1f)"/>',
                    $k ? 2.6 : 3.2, $l, $x + $l * cos(deg2rad($th)), $y + $l * sin(deg2rad($th)), $th + 90);
            }
        }

        return $svg.sprintf('<ellipse rx="3" ry="7" fill="currentColor" transform="translate(%.1f %.1f) rotate(%.1f)"/>', $x2 + 3, $y2 - 4, 20);
    };
    $laurier = '<svg class="tr-laurier" viewBox="0 0 40 100" aria-hidden="true">'.$rameau().'</svg>';
    $laurierDroit = '<svg class="tr-laurier tr-laurier--droit" viewBox="0 0 40 100" aria-hidden="true">'.$rameau().'</svg>';
    $coupe = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4h8v5a4 4 0 0 1-8 0zM8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M12 13v4M9 20h6M10 17h4"/></svg>';
@endphp

<x-layouts.vitrine title="Trophées"
    description="Tchin envoie un vrai trophée en métal quand vos encaissements passent un cap : la Pile d’argent à 10 000 000 F, la Pile d’or à 100 000 000 F.">

    {{-- ===== Les trophées ===== --}}
    <section class="panneau panneau--nuit panneau--motif tr-tete" aria-labelledby="titre-tr">
        <div class="tr-entete entree" style="--i: 0">
            <span class="tr-entete__icone">{!! $laurier !!}{!! $laurierDroit !!}</span>
            <div>
                <h1 id="titre-tr">Trophées Tchin</h1>
                <p>Quand vos encaissements passent un cap, Tchin vous envoie un vrai trophée en métal, gravé au nom de votre boutique.</p>
            </div>
            <a class="bouton bouton--contour-clair tr-entete__bouton" href="#laureats">Les lauréats <span class="fleche" aria-hidden="true">→</span></a>
        </div>

        <div class="tr-grille entree" style="--i: 1">
            {{-- La grande carte pour la Pile d'or, la petite pour la Pile d'argent (demandé). --}}
            @foreach (array_reverse($paliers) as $cle => $p)
                <article @class(['tr-carte', 'tr-carte--'.$cle, 'tr-carte--grande' => $loop->first])>
                    <img class="tr-carte__image" src="{{ $p['image'] }}" alt="Le trophée {{ $p['nom'] }} : une pièce Tchin en {{ $cle === 'or' ? 'or' : 'argent' }} sur un socle noir gravé" width="800" height="1000" loading="lazy">
                    <div class="tr-carte__bas">
                        <p class="tr-carte__nom">{!! $laurier !!}<span>{{ $p['nom'] }}</span>{!! $laurierDroit !!}</p>
                        <div class="tr-carte__cap">
                            <span>Encaissés au total</span>
                            <b>{{ $fcfa($p['cap']) }}</b>
                        </div>
                        <a class="tr-carte__bouton" href="#laureats">Voir les lauréats <span aria-hidden="true">›</span></a>
                    </div>
                </article>
            @endforeach
        </div>

        <p class="tr-regle entree" style="--i: 2">On compte tout ce qui entre sur votre compte Tchin : les paiements de vos clients et l’argent reçu d’autres comptes Tchin. Ce qui sort ne compte pas.</p>
    </section>

    {{-- ===== Les lauréats ===== --}}
    <section id="laureats" class="panneau panneau--nuit tr-laureats" aria-labelledby="titre-laureats">
        <div class="tr-entete">
            <span class="tr-entete__icone tr-entete__icone--coupe">{!! $coupe !!}</span>
            <div>
                <h2 id="titre-laureats">Les lauréats</h2>
                <p>Les comptes Tchin qui ont encaissé plus de {{ $fcfa($paliers['argent']['cap']) }}.</p>
            </div>
        </div>

        @if (count($laureats))
            <ul class="tr-profils">
                @foreach ($laureats as $l)
                    <li @class(['tr-profil', 'tr-profil--'.$l['palier']])>
                        <span class="tr-profil__cadre">
                            @if ($l['photo'])
                                <img src="{{ $l['photo'] }}" alt="" loading="lazy">
                            @else
                                <span class="tr-profil__lettre">{{ mb_strtoupper(mb_substr($l['nom'], 0, 1)) }}</span>
                            @endif
                        </span>
                        <span class="tr-profil__puce">{!! $coupe !!}{{ $paliers[$l['palier']]['nom'] }}</span>
                        <span class="tr-profil__nom">{{ $l['nom'] }}</span>
                        @if ($l['pays'])
                            <span class="tr-profil__pays">{{ $l['pays'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="tr-profils tr-profils--vides" aria-hidden="true">
                @foreach (range(1, 5) as $i)
                    <li class="tr-profil tr-profil--vide">
                        <span class="tr-profil__cadre"><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="4"/><path d="M4.5 20.5c1.4-3.6 4.2-5.5 7.5-5.5s6.1 1.9 7.5 5.5"/></svg></span>
                        <span class="tr-profil__puce">{!! $coupe !!}Pile d’argent</span>
                        <span class="tr-profil__nom">Votre boutique</span>
                        <span class="tr-profil__pays">bientôt ici</span>
                    </li>
                @endforeach
            </ul>
            <p class="tr-vide">Personne n’a encore atteint {{ $fcfa($paliers['argent']['cap']) }}. Le premier lauréat s’affichera ici.</p>
        @endif
    </section>

    <style>
        /* L'en-tête d'une section (comme « Contests ») : le dessin, le titre et sa phrase, le bouton à droite */
        .vt .tr-tete, .vt .tr-laureats { display: grid; grid-template-columns: minmax(0, 1fr); gap: clamp(1.5rem, 3vw, 2.5rem); }
        .vt .tr-entete { display: flex; align-items: center; gap: clamp(1rem, 1.6vw, 1.5rem); }
        .vt .tr-entete__icone { display: flex; flex: none; align-items: center; justify-content: center; width: clamp(3.25rem, 4.6vw, 4.5rem); aspect-ratio: 1; color: var(--blanc); }
        .vt .tr-entete__icone .tr-laurier { width: 38%; }
        .vt .tr-entete__icone--coupe svg { width: 70%; height: 70%; fill: none; stroke: currentColor; stroke-width: 1.3; stroke-linecap: round; stroke-linejoin: round; }
        .vt .tr-entete h1, .vt .tr-entete h2 { margin: 0; font: 400 clamp(2rem, 3.6vw, 3.75rem)/1.05 var(--titre); letter-spacing: -.01em; }
        .vt .tr-entete h2 { font-size: clamp(1.75rem, 2.8vw, 3rem); }
        .vt .tr-entete p { margin: .5rem 0 0; max-width: 44rem; font: 400 clamp(1rem, 1.3vw, 1.1875rem)/1.5 var(--petit); color: var(--argile); }
        .vt .tr-entete__bouton { margin-left: auto; }
        .vt .tr-laurier { display: block; flex: none; height: auto; }
        .vt .tr-laurier--droit { transform: scaleX(-1); }

        /* Les deux trophées : une grande carte et une petite (comme les concours de Higgsfield) */
        .vt .tr-grille { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: var(--bord); }
        .vt .tr-carte { --metal: #D3D6DB; position: relative; display: flex; flex-direction: column; justify-content: space-between; gap: 1rem; min-height: clamp(26rem, 34vw, 32rem); padding: clamp(1.25rem, 2vw, 2rem); overflow: hidden; border: var(--trait) solid rgba(255, 248, 239, .12); border-radius: var(--rayon); background: #0E0C0A; }
        .vt .tr-carte--or { --metal: #EBC06A; }
        .vt .tr-profil__puce svg { flex: none; width: 1.0625rem; height: 1.0625rem; fill: none; stroke: var(--metal); stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
        .vt .tr-carte__image { display: block; align-self: center; width: min(56%, 12rem); height: auto; pointer-events: none; }
        .vt .tr-carte--grande .tr-carte__image { position: absolute; top: 4%; left: 72%; width: auto; height: min(92%, 28rem); translate: -50% 0; }
        .vt .tr-carte__bas { position: relative; z-index: 1; display: grid; margin-top: auto; justify-items: center; gap: 1rem; text-align: center; }
        .vt .tr-carte--grande .tr-carte__bas { grid-template-columns: auto auto 1fr; align-items: end; justify-items: start; gap: clamp(1.5rem, 3vw, 3rem); max-width: 58%; text-align: left; }
        .vt .tr-carte__nom { display: flex; align-items: center; gap: .5rem; margin: 0; color: var(--metal); }
        .vt .tr-carte__nom span { font: 400 clamp(1.75rem, 2.6vw, 2.75rem)/1 var(--titre); letter-spacing: -.01em; white-space: nowrap; }
        .vt .tr-carte__nom .tr-laurier { width: clamp(1.25rem, 1.6vw, 1.625rem); }
        .vt .tr-carte__cap { display: grid; gap: .35rem; }
        .vt .tr-carte__cap span { font: 400 .875rem/1.2 var(--petit); color: var(--argile); }
        .vt .tr-carte__cap b { font: 400 clamp(1.5rem, 2vw, 2rem)/1 var(--titre); color: var(--blanc); white-space: nowrap; }
        .vt .tr-carte__bouton { display: inline-flex; align-items: center; gap: .5rem; padding: .8rem 1.25rem; border-radius: .875rem; background: var(--blanc-pur); color: #161616; font: 400 1rem/1 var(--petit); text-decoration: none; white-space: nowrap; transition: background-color .2s var(--mouvement); }
        .vt .tr-carte__bouton:hover { background: var(--blanc); }
        .vt .tr-regle { margin: 0; max-width: 52rem; font: 400 clamp(.9375rem, 1.1vw, 1.0625rem)/1.55 var(--petit); color: var(--argile); }

        /* Les lauréats (comme « Featured creators ») : la photo dans un anneau du métal de son trophée */
        .vt .tr-laureats { scroll-margin-top: var(--bord); }
        .vt .tr-profils { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: var(--bord); margin: 0; padding: 0; list-style: none; }
        .vt .tr-profil { --metal: #D3D6DB; display: grid; justify-items: center; gap: .5rem; min-width: 0; text-align: center; }
        .vt .tr-profil--or { --metal: #EBC06A; }
        .vt .tr-profil__cadre { display: grid; place-items: center; width: min(100%, 12.5rem); aspect-ratio: 1; padding: 5%; overflow: hidden; border-radius: 50%; box-sizing: border-box;
            background: conic-gradient(from 200deg, #7E8186, #F2F3F5, #9EA1A7, #FFFFFF, #85888E, #E4E6E9, #7E8186); }
        .vt .tr-profil--or .tr-profil__cadre { background: conic-gradient(from 200deg, #9A6B1E, #F7DC97, #B88A35, #FFF0C4, #A3742A, #EBC06A, #9A6B1E); }
        .vt .tr-profil__cadre img, .vt .tr-profil__lettre { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; background: var(--surface); }
        .vt .tr-profil__lettre { display: grid; place-items: center; font: 400 clamp(2rem, 4vw, 3.5rem)/1 var(--titre); color: var(--blanc); }
        .vt .tr-profil__puce { display: inline-flex; align-items: center; gap: .375rem; margin-top: -1.6rem; padding: .35rem .75rem; border: var(--trait) solid rgba(255, 248, 239, .16); border-radius: 999rem; background: #1B1612; font: 400 .8125rem/1 var(--petit); color: var(--metal); white-space: nowrap; }
        .vt .tr-profil__nom { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font: 400 clamp(1rem, 1.3vw, 1.1875rem)/1.2 var(--titre); }
        .vt .tr-profil__pays { font: 400 .875rem/1.2 var(--petit); color: var(--argile); }
        .vt .tr-profil--vide .tr-profil__cadre { padding: 0; border: .125rem dashed rgba(255, 248, 239, .22); background: rgba(255, 248, 239, .03); }
        .vt .tr-profil--vide .tr-profil__cadre svg { width: 42%; height: 42%; fill: none; stroke: rgba(255, 248, 239, .3); stroke-width: 1.3; stroke-linecap: round; }
        .vt .tr-profil--vide .tr-profil__nom { color: rgba(255, 248, 239, .55); }
        .vt .tr-vide { margin: 0; text-align: center; font: 400 clamp(.9375rem, 1.1vw, 1.0625rem)/1.55 var(--petit); color: var(--argile); }

        @media (max-width: 62em) {
            .vt .tr-grille { grid-template-columns: minmax(0, 1fr); }
            .vt .tr-carte--grande .tr-carte__image { position: static; width: min(64%, 15rem); height: auto; translate: none; }
            .vt .tr-carte__image { width: min(64%, 15rem); }
            .vt .tr-carte--grande .tr-carte__bas { grid-template-columns: minmax(0, 1fr); justify-items: center; max-width: none; text-align: center; }
            .vt .tr-carte { min-height: 0; }
        }
        @media (max-width: 56.25em) {
            .vt .tr-entete { flex-wrap: wrap; }
            .vt .tr-entete__bouton { margin-left: 0; }
            .vt .tr-profils { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .vt .tr-profils--vides .tr-profil:nth-child(n + 4) { display: none; }
            .vt .tr-profil__puce { margin-top: -1.2rem; padding: .3rem .55rem; font-size: .6875rem; }
            .vt .tr-profil__puce svg { width: .875rem; height: .875rem; }
        }
    </style>
</x-layouts.vitrine>
