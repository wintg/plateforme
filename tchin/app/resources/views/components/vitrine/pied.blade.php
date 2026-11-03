@php
    // Les réseaux : chaîne WhatsApp, Telegram, Instagram, Facebook, YouTube (App\Support\Reseaux, réglés dans l'administration).
    $reseaux = \App\Support\Reseaux::actifs();
    $wintg = (array) config('tchin.wintg', []);
    // [libellé, adresse, externe]
    // 23 oct. 2026 (v2) : quatre groupes. [libellé, adresse (null = pas encore en ligne), externe].
    $w = rtrim($wintg['url'] ?? 'https://wintg.group', '/');
    $colonnes = [
        'Entreprise' => [
            ['Wintg', $w, true],
            ['Partenariat', $w.'/partenaires', true],
            ['Carrières', $w.'/carrieres', true],
            ['Investisseurs', $w.'/investisseurs', true],
            ['Actionnaires', $w.'/actionnaires', true],
        ],
        'Écosystème' => [
            ['Letou', 'https://xn--ltou-5oa.dev', true],
            ['Wintg Chain', 'https://wintg.network', true],
            ['Event', $wintg['event'] ?? 'https://event.wintg.group', true],
            ['Meet', 'https://meet.wintg.group', true],
            ['Académie', 'https://etude.wintg.group', true],
        ],
        'Ressources' => [
            ['Documentation', \App\Support\Menu::DOCUMENTATION.'/tchin/', true],
            ['Statut', ($wintg['statut'] ?? 'https://statut.wintg.group').'/tchin/', true],
            ['Presse et médias', 'https://press.wintg.group/tchin/', true],
            ['Plan du site', route('plan'), false],
        ],
        'Aide' => [
            ['Contact', route('contact'), false],
            ['Programme d’affiliation', route('affiliation'), false],
            ['Trophées', route('trophees'), false],
            ['Mentions légales', route('legal').'#mentions', false],
            ['Gérer les cookies', '#cookies', false],
        ],
    ];
@endphp

{{-- Le pied, modèle wintg.group (17 oct. 2026) : la marque, ses réseaux juste dessous, la lettre WhatsApp de Wintg
     (numéros enregistrés chez Wintg, App\Support\LettreWintg), puis les liens et la signature « Propulsé par Wintg ». --}}
<footer class="pied" id="pied">
    <div class="pied__haut">
        <div class="pied__marque">
            <a href="{{ route('home') }}" aria-label="Tchin - accueil" style="display:inline-block">
                <img class="pied__logo" src="{{ asset('images/marque/tchin_logo_blanc.svg') }}" alt="Tchin" loading="lazy">
            </a>
            <p>Encaissez partout, payez qui vous voulez. Le Mobile Money du Togo, du Bénin et du Burkina Faso, et la crypto, sur un seul compte.</p>
            @if ($reseaux->isNotEmpty())
                <ul class="pied__reseaux" aria-label="Nos réseaux">
                    @foreach ($reseaux as $r)
                        <li><a href="{{ $r['url'] }}" target="_blank" rel="noopener" aria-label="{{ $r['nom'] === 'WhatsApp' ? 'Notre chaîne WhatsApp' : $r['nom'] }}" title="{{ $r['nom'] === 'WhatsApp' ? 'Chaîne WhatsApp' : $r['nom'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $r['path'] }}"/></svg></a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <form class="pied__lettre" action="{{ route('lettre.whatsapp') }}" method="post" data-lettre novalidate>
            @csrf
            <h2>Nos nouvelles, sur WhatsApp.</h2>
            <p>Laissez votre numéro&nbsp;: Wintg vous écrit quand Tchin lance quelque chose de nouveau. Pas d’e-mail, pas de publicité. <a class="pied__desabonner" href="https://wintg.group/confidentialite?demande=desabonnement#vos-droits" target="_blank" rel="noopener">Se désabonner</a></p>
            <div class="pied__lettre-champ">
                <label class="pied__indicatif"><span aria-hidden="true">+</span><input name="indicatif" type="text" inputmode="numeric" maxlength="4" autocomplete="tel-country-code" placeholder="228" aria-label="Indicatif du pays"></label>
                <input class="pied__numero" type="tel" name="numero" inputmode="tel" autocomplete="tel-national" placeholder="Votre numéro WhatsApp" maxlength="20" aria-label="Numéro WhatsApp" required>
                <button type="submit"><span>S’abonner</span><span class="fleche" aria-hidden="true">→</span></button>
            </div>
            <input type="text" name="site_web" class="pied__piege" tabindex="-1" autocomplete="off" aria-hidden="true">
            <p class="pied__lettre-retour" data-lettre-retour aria-live="polite"></p>
        </form>
    </div>

    <div class="pied__liens">
        @foreach ($colonnes as $titre => $liens)
            <nav class="pied__colonne" aria-label="{{ $titre }}">
                <h2>{{ $titre }}</h2>
                <ul>
                    @foreach ($liens as [$libelle, $url, $externe])
                        <li>
                            @if ($url === null)
                                {{-- Pas encore en ligne : le nom, et « Bientôt ». --}}
                                <span class="pied__bientot"><span>{{ $libelle }}</span><em>Bientôt</em></span>
                            @else
                                <a href="{{ $url }}" @if ($externe) target="_blank" rel="noopener" @endif>{{ $libelle }}@if ($externe)<svg class="pied__externe" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg><span class="sr-only"> (nouvel onglet)</span>@endif</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
    </div>

    <div class="pied__bas">
        <span>© {{ date('Y') }} Tchin, une solution Wintg · Lomé, Togo</span>
        <a class="pied__propulse" href="{{ $wintg['url'] ?? 'https://wintg.group' }}" target="_blank" rel="noopener" aria-label="Propulsé par Wintg">
            <img src="{{ asset('images/marque/wintg_propulse_par_blanc.svg') }}" alt="Propulsé par Wintg" loading="lazy">
        </a>
    </div>
</footer>
