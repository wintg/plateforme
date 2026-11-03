@php
    /*
     * Le formulaire d'un lien de paiement (19 oct. 2026) : le dessin de form.wintg.group (panneau Nuit,
     * questions numérotées, cadre à poignées), aux couleurs de Tchin. À la fin, « Payer » flotte en bas ;
     * le toucher garde les réponses et ouvre la feuille de paiement (show.blade.php).
     * La structure de Tchin (liste plate : label, aide, requis) est traduite dans celle de Wintg (sections).
     */
    $questionsW = collect($link->formulaire ?: [])->map(fn ($q) => array_merge($q, [
        'titre' => $q['label'] ?? '', 'description' => $q['aide'] ?? '', 'obligatoire' => ! empty($q['requis']), 'options' => $q['options'] ?? [],
    ]))->values()->all();
    $structureW = ['sections' => [['id' => 's1', 'titre' => '', 'description' => '', 'questions' => $questionsW]]];
    $nbQ = collect($questionsW)->where('type', '!=', 'texte')->count();
    $minutes = max(1, (int) round($nbQ * 0.15));
    $prixF = number_format((int) $link->amount, 0, ',', ' ');
@endphp
<link rel="preload" href="/formulaire/Slabo27px-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/formulaire/form.css?v={{ @filemtime(base_path('../public_html/formulaire/form.css')) ?: 1 }}">
<style>
    :root { --accent: #E67A1E; --accent-texte: #3A1C0A; }
    /* Tchin : le prix dans le panneau, et « Payer » qui flotte en bas tant que le formulaire défile. */
    .f-prix { display: flex; align-items: baseline; gap: 0.5rem; margin-top: 0.25rem; }
    .f-prix b { font: 400 2.25rem/1 var(--titre); color: var(--blanc); font-variant-numeric: tabular-nums; }
    .f-prix span { color: var(--orange); font: 400 0.875rem/1 var(--petit); letter-spacing: .08em; }
    .f-prix small { margin-left: auto; color: var(--argile); font: 400 0.75rem/1.3 var(--petit); }
    .f-tchin { width: 5rem; }
    .f-contenu .navigation { position: sticky; bottom: 0; z-index: 30; margin: 0 -1.25rem; padding: 1.5rem 1.25rem 1rem; background: linear-gradient(to top, var(--blanc) 70%, transparent); }
    .f-contenu .navigation [data-envoyer]:not([hidden]) { width: 100%; animation: payer-vient .5s var(--mouvement); box-shadow: 0 0.75rem 2rem -0.75rem rgba(58, 28, 10, .45); }
    @keyframes payer-vient { from { opacity: 0; transform: translateY(1.5rem) scale(.96); } }
    @media (min-width: 960px) { .f-contenu .navigation { margin: 0 -4rem; padding: 1.5rem 4rem 1.5rem; } }
    .f-securite a { text-decoration: underline; }

    /* 21 oct. 2026 : la date et l'heure. Le titre du mois prenait le style rond des flèches (« Octobre » sur deux lignes),
       et le bouton « Payer » flottant recouvrait le calendrier. Sur téléphone, le calendrier et l'horloge s'ouvrent
       maintenant comme les listes : une feuille posée en bas, au-dessus de tout ; « Payer » s'efface tant qu'un choix est ouvert. */
    .calendrier__tete .calendrier__titre, .calendrier__tete b { width: auto; height: auto; padding: 0.375rem 0.875rem; border-radius: 999px; background: transparent; color: var(--blanc); font: 400 1.0625rem/1.2 var(--titre); white-space: nowrap; }
    .calendrier__tete .calendrier__titre:hover { background: var(--surface-2); }
    .f-contenu .navigation { transition: opacity .2s, transform .2s; }
    .f-contenu:has(.choix.est-ouvert) .navigation, html.liste-ouverte .f-contenu .navigation { opacity: 0; transform: translateY(1rem); pointer-events: none; }
    .choix__panneau { z-index: 45; }
    @media (max-width: 600px) {
        .choix.est-ouvert::before { content: ""; position: fixed; inset: 0; z-index: 79; background: rgba(23, 19, 16, .5); animation: voile-ouvre .25s ease; }
        .choix .choix__panneau { position: fixed; z-index: 80; top: auto; left: 0.75rem; right: 0.75rem; bottom: max(0.75rem, env(safe-area-inset-bottom)); width: auto; max-width: none; padding: 1.125rem 1rem 1rem; border-radius: 1.5rem; animation: feuille-monte .35s var(--mouvement); }
        .choix.vers-le-haut .choix__panneau { top: auto; bottom: max(0.75rem, env(safe-area-inset-bottom)); }
        .choix .calendrier { width: auto; max-width: none; }
        .choix .calendrier__date { font-size: 1rem; }
        .choix .horloge { width: auto; }
        .choix .horloge__col { max-height: 50vh; }
        .choix .horloge__col button { padding: 0.75rem 0; font-size: 1.0625rem; }
        html:has(.choix.est-ouvert) { overflow: hidden; }
    }
    /* Les émojis de satisfaction : le libellé tient sous l'émoji (il débordait et se coupait). */
    .emojis label span, .emojis button span, .emojis small { font-size: 0.625rem; line-height: 1.15; white-space: normal; overflow-wrap: anywhere; hyphens: auto; }
</style>
<script>
    /* Sur téléphone, toucher le voile derrière la feuille de la date ou de l'heure la ferme. */
    document.addEventListener('click', function (e) {
        var c = e.target;
        if (c && c.classList && c.classList.contains('choix') && c.classList.contains('est-ouvert')) {
            var b = c.querySelector('.choix__affiche'); if (b) { b.click(); }
        }
    });
</script>
<div class="f-ecran">
    <aside class="f-panneau">
        <div class="f-panneau__haut">
            <a class="f-logo" href="{{ $tchinUrl }}" target="_blank" rel="noopener"><img class="f-tchin" src="{{ asset('images/marque/tchin_logo_blanc.svg') }}" alt="Tchin"></a>
            <span class="f-puce">Formulaire</span>
            @if ($link->isSandbox())<span class="f-puce" style="background: #FDE68A">Mode test</span>@endif
        </div>
        @if ($avatar)
            <div class="f-couverture" style="background-image:url('{{ $avatar }}'); aspect-ratio: 16 / 7" role="img" aria-label="{{ $itemTitle }}"></div>
        @endif
        <p class="f-etiquette">{{ $nbQ }} question{{ $nbQ > 1 ? 's' : '' }} · environ {{ $minutes }} min · {{ $seller }}</p>
        <h1 class="f-titre">{{ $itemTitle }}</h1>
        @if ($link->description && $link->description !== $link->title)<p class="f-description">{!! nl2br(e($link->description)) !!}</p>@endif
        <div class="f-prix"><b>{{ $prixF }}</b><span>FCFA</span><small>{{ $link->fees_on_customer ? '+ frais de paiement' : 'à payer à la fin' }}</small></div>
        <div class="f-avancement" aria-live="polite">
            <p><b data-repondu>0</b><span>/ <span data-a-repondre>{{ $nbQ }}</span> réponses</span></p>
            <span class="f-avancement__piste"><i data-avancement></i></span>
        </div>
        <div class="f-panneau__bas">
            <a class="f-propulse" href="{{ $tchinUrl }}" target="_blank" rel="noopener">Paiement sécurisé par <img src="{{ asset('images/marque/tchin_logo_blanc.svg') }}" alt="Tchin"></a>
            <span>{{ $verified ? 'Marchand vérifié' : '' }}</span>
        </div>
    </aside>

    <main class="f-contenu">
        <form class="formulaire" action="#" method="post" novalidate data-formulaire
              data-url-reponses="{{ route('pay.reponses', $link->token) }}" data-url-fichier="{{ route('pay.fichier', $link->token) }}" data-jeton="{{ $reprise?->jeton }}">
            <script type="application/json" data-structure>@json($structureW)</script>
            @foreach ($structureW['sections'] as $si => $s)
                <div class="section" data-section="{{ $s['id'] }}">
                    @foreach ($s['questions'] as $q)
                        @php $id = $q['id']; $opts = $q['options'] ?? []; @endphp
                        <div class="question question--{{ $q['type'] }}" data-question="{{ $id }}" data-type="{{ $q['type'] }}" data-obligatoire="{{ $q['obligatoire'] ? '1' : '0' }}">
                            @if ($q['type'] === 'texte')
                                @if ($q['titre'])<h2 class="bloc__titre">{{ $q['titre'] }}</h2>@endif
                                @if ($q['description'])<p class="bloc__texte">{!! nl2br(e($q['description'])) !!}</p>@endif
                            @else
                                <p class="question__titre" id="t-{{ $id }}"><span class="question__num" data-num></span>{{ $q['titre'] ?: 'Question' }}@if ($q['obligatoire']) <b title="Obligatoire">*</b>@endif</p>
                                @if ($q['description'])<p class="question__desc">{!! nl2br(e($q['description'])) !!}</p>@endif

                                @switch($q['type'])
                                    @case('court')
                                        <input class="champ-texte" type="text" name="r[{{ $id }}]" maxlength="1000" placeholder="Votre réponse" aria-labelledby="t-{{ $id }}">
                                        @break
                                    @case('long')
                                        <textarea class="champ-texte champ-texte--long" name="r[{{ $id }}]" rows="3" maxlength="2000" placeholder="Votre réponse" aria-labelledby="t-{{ $id }}" data-auto></textarea>
                                        @break
                                    @case('email')
                                        <input class="champ-texte" type="email" name="r[{{ $id }}]" inputmode="email" autocomplete="email" maxlength="190" placeholder="nom@exemple.com" aria-labelledby="t-{{ $id }}">
                                        @break
                                    @case('telephone')
                                        <input class="champ-texte" type="text" name="r[{{ $id }}]" inputmode="tel" autocomplete="tel" maxlength="20" placeholder="+228 90 00 00 00" aria-labelledby="t-{{ $id }}">
                                        @break
                                    @case('nombre')
                                        <input class="champ-texte champ-texte--nombre" type="text" name="r[{{ $id }}]" inputmode="decimal" maxlength="20" placeholder="0" aria-labelledby="t-{{ $id }}">
                                        @break
                                    @case('choix')
                                        <div class="choix-liste" role="radiogroup" aria-labelledby="t-{{ $id }}">
                                            @foreach ($opts as $o)
                                                <label class="option"><input type="radio" name="r[{{ $id }}]" value="{{ $o['id'] }}"><i></i><span>{{ $o['label'] }}</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
                                            @endforeach
                                        </div>
                                        @break
                                    @case('cases')
                                        <div class="choix-liste" aria-labelledby="t-{{ $id }}">
                                            @foreach ($opts as $o)
                                                <label class="option option--case"><input type="checkbox" name="r[{{ $id }}][]" value="{{ $o['id'] }}"><i></i><span>{{ $o['label'] }}</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
                                            @endforeach
                                        </div>
                                        @break
                                    @case('liste')
                                        <div class="deroulant" data-deroulant>
                                            <input type="hidden" name="r[{{ $id }}]" value="">
                                            <button type="button" class="deroulant__bouton" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="t-{{ $id }}">
                                                <span class="deroulant__icone" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 7h14M5 12h14M5 17h9"/></svg></span>
                                                <span class="deroulant__texte" data-deroulant-texte>Choisir dans la liste</span>
                                                <svg class="deroulant__fleche" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                                            </button>
                                            <div class="deroulant__panneau" hidden>
                                                <div class="deroulant__tete"><p>{{ $q['titre'] ?: 'Choisissez' }}</p><small>{{ count($opts) }} choix</small></div>
                                                @if (count($opts) > 6)
                                                    <label class="deroulant__recherche"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg><input type="text" placeholder="Rechercher…" data-deroulant-recherche autocomplete="off"></label>
                                                @endif
                                                <div class="deroulant__liste" role="listbox">
                                                    @foreach ($opts as $o)
                                                        <button type="button" role="option" aria-selected="false" data-valeur="{{ $o['id'] }}"><i aria-hidden="true"></i><span>{{ $o['label'] }}</span></button>
                                                    @endforeach
                                                    <p class="deroulant__rien" hidden>Aucun choix ne correspond.</p>
                                                </div>
                                                <button type="button" class="deroulant__fermer" data-deroulant-fermer>Fermer</button>
                                            </div>
                                        </div>
                                        @break
                                    @case('ouinon')
                                        <div class="boutons-choix boutons-choix--ouinon" role="radiogroup" aria-labelledby="t-{{ $id }}">
                                            <label><input type="radio" name="r[{{ $id }}]" value="oui"><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7"/></svg>Oui</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
                                            <label><input type="radio" name="r[{{ $id }}]" value="non"><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>Non</span><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
                                        </div>
                                        @break
                                    @case('echelle')
                                        @php $mn = $q['min'] ?? 1; $mx = $q['max'] ?? 5; @endphp
                                        <div class="echelle" role="radiogroup" aria-labelledby="t-{{ $id }}" style="--n: {{ $mx - $mn + 1 }}">
                                            @for ($i = $mn; $i <= $mx; $i++)
                                                <label><input type="radio" name="r[{{ $id }}]" value="{{ $i }}"><span>{{ $i }}</span></label>
                                            @endfor
                                        </div>
                                        @if (($q['gauche'] ?? '') || ($q['droite'] ?? ''))<p class="echelle__libelles"><span>{{ $q['gauche'] ?? '' }}</span><span>{{ $q['droite'] ?? '' }}</span></p>@endif
                                        @break
                                    @case('nps')
                                        <div class="echelle echelle--nps" role="radiogroup" aria-labelledby="t-{{ $id }}" style="--n: 11">
                                            @for ($i = 0; $i <= 10; $i++)
                                                <label class="nps--{{ $i <= 6 ? 'bas' : ($i <= 8 ? 'moyen' : 'haut') }}"><input type="radio" name="r[{{ $id }}]" value="{{ $i }}"><span>{{ $i }}</span></label>
                                            @endfor
                                        </div>
                                        <p class="echelle__libelles"><span>{{ $q['gauche'] ?? '' }}</span><span>{{ $q['droite'] ?? '' }}</span></p>
                                        @break
                                    @case('etoiles')
                                        @php $mx = $q['max'] ?? 5; @endphp
                                        <div class="etoiles" role="radiogroup" aria-labelledby="t-{{ $id }}" data-etoiles style="--n: {{ $mx }}">
                                            <div class="etoiles__barre">
                                                @for ($i = 1; $i <= $mx; $i++)
                                                    <label title="{{ $i }} / {{ $mx }}"><input type="radio" name="r[{{ $id }}]" value="{{ $i }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2.8 2.8 5.7 6.3.9-4.6 4.4 1.1 6.2L12 17l-5.6 3 1.1-6.2-4.6-4.4 6.3-.9Z"/></svg><span class="lecteur">{{ $i }} étoile{{ $i > 1 ? 's' : '' }}</span></label>
                                                @endfor
                                            </div>
                                            <p class="etoiles__note"><b data-etoiles-chiffre>-</b><span>/ {{ $mx }}</span><em data-etoiles-mot>Touchez une étoile</em></p>
                                        </div>
                                        @break
                                    @case('satisfaction')
                                        <div class="emojis" role="radiogroup" aria-labelledby="t-{{ $id }}">
                                            @foreach (['😡', '🙁', '😐', '🙂', '😍'] as $i => $emoji)
                                                <label><input type="radio" name="r[{{ $id }}]" value="{{ $i + 1 }}"><span class="emojis__visage">{{ $emoji }}</span><small>{{ \App\Support\FormulairePaiement::SATISFACTION[$i + 1] }}</small><b class="poignees" aria-hidden="true"><i></i><i></i><i></i><i></i></b></label>
                                            @endforeach
                                        </div>
                                        @break
                                    @case('curseur')
                                        <div class="curseur" data-curseur data-min="{{ $q['min'] ?? 0 }}" data-max="{{ $q['max'] ?? 100 }}" data-pas="{{ $q['pas'] ?? 1 }}" data-unite="{{ $q['unite'] ?? '' }}">
                                            <input type="hidden" name="r[{{ $id }}]" value="">
                                            <p class="curseur__valeur" data-curseur-valeur>Glissez pour choisir</p>
                                            <div class="curseur__piste" data-curseur-piste role="slider" tabindex="0" aria-valuemin="{{ $q['min'] ?? 0 }}" aria-valuemax="{{ $q['max'] ?? 100 }}" aria-labelledby="t-{{ $id }}"><i data-curseur-rempli></i><b data-curseur-poignee></b></div>
                                            <p class="echelle__libelles"><span>{{ $q['min'] ?? 0 }} {{ $q['unite'] ?? '' }}</span><span>{{ $q['max'] ?? 100 }} {{ $q['unite'] ?? '' }}</span></p>
                                        </div>
                                        @break
                                    @case('date')
                                        <div class="choix" data-choix-date data-vide="Choisir une date"><input type="hidden" name="r[{{ $id }}]" value=""></div>
                                        @break
                                    @case('heure')
                                        <div class="choix" data-choix-heure data-vide="Choisir l’heure" data-pas="5"><input type="hidden" name="r[{{ $id }}]" value=""></div>
                                        @break
                                    @case('grille')
                                    @case('grille_cases')
                                        <div class="grille" style="--colonnes: {{ count($q['colonnes'] ?? []) }}">
                                            <div class="grille__tete"><span></span>@foreach ($q['colonnes'] ?? [] as $col)<span>{{ $col['label'] }}</span>@endforeach</div>
                                            @foreach ($q['lignes'] ?? [] as $l)
                                                <div class="grille__ligne" data-ligne="{{ $l['id'] }}">
                                                    <span class="grille__libelle">{{ $l['label'] }}</span>
                                                    @foreach ($q['colonnes'] ?? [] as $col)
                                                        <label title="{{ $col['label'] }}">
                                                            @if ($q['type'] === 'grille')
                                                                <input type="radio" name="r[{{ $id }}][{{ $l['id'] }}]" value="{{ $col['id'] }}">
                                                            @else
                                                                <input type="checkbox" name="r[{{ $id }}][{{ $l['id'] }}][]" value="{{ $col['id'] }}">
                                                            @endif
                                                            <i></i><small>{{ $col['label'] }}</small>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endforeach
                                        </div>
                                        @break
                                    @case('classement')
                                        <ol class="classement" data-classement>
                                            @foreach ($opts as $o)
                                                <li data-valeur="{{ $o['id'] }}">
                                                    <input type="hidden" name="r[{{ $id }}][]" value="{{ $o['id'] }}" disabled>
                                                    <b class="classement__rang"></b><span>{{ $o['label'] }}</span>
                                                    <button type="button" data-classer="-1" aria-label="Monter">↑</button><button type="button" data-classer="1" aria-label="Descendre">↓</button>
                                                </li>
                                            @endforeach
                                        </ol>
                                        <p class="question__aide">Classez du premier (le plus important) au dernier avec les flèches. <button type="button" class="lien-garder" data-garder-ordre>Garder cet ordre</button></p>
                                        @break
                                    @case('fichier')
                                        @php [$fNom, $fExt] = \App\Support\FormulairePaiement::FICHIERS[$q['accepte'] ?? 'tout']; @endphp
                                        <label class="depot-fichier" data-depot-fichier>
                                            <input type="file" name="f[{{ $id }}]" accept="{{ collect(explode(',', $fExt))->map(fn ($e) => '.'.$e)->implode(',') }}">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7.5 8.5 12 4l4.5 4.5M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3"/></svg>
                                            <span data-depot-texte>Choisir un fichier</span>
                                            <small>{{ $fNom }} · 10 Mo au plus</small>
                                        </label>
                                        @break
                                @endswitch
                                <p class="question__erreur" hidden></p>
                            @endif
                        </div>
                    @endforeach

                    <div class="navigation">
                        <button type="button" class="f-retour" data-precedent hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>Retour</button>
                        <button type="button" class="bouton" data-suivant hidden>Continuer <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6"/></svg></button>
                        <button type="submit" class="bouton" data-envoyer>Payer {{ $prixF }} FCFA <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13m-5-6 6 6-6 6"/></svg></button>
                    </div>
                </div>
            @endforeach
            <p class="formulaire__erreur" data-erreur-generale hidden></p>
        </form>
        <p class="f-securite">Ne communiquez jamais de mot de passe ni de code secret dans un formulaire. Le paiement se fait à l’étape suivante, sur Tchin.</p>
    </main>
</div>
<script src="/formulaire/champs.js?v={{ @filemtime(base_path('../public_html/formulaire/champs.js')) ?: 1 }}"></script>
<script src="/formulaire/formulaire-paiement.js?v={{ @filemtime(base_path('../public_html/formulaire/formulaire-paiement.js')) ?: 1 }}"></script>
