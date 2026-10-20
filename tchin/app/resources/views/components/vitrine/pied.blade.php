@php
    // Les réseaux : chaîne WhatsApp, Telegram, Instagram, Facebook, YouTube (App\Support\Reseaux, réglés dans l'administration).
    $reseaux = \App\Support\Reseaux::actifs();
    $wintg = (array) config('tchin.wintg', []);
    // [libellé, adresse, externe]
    $colonnes = [
        'Tchin' => [
            ['Accueil', route('home'), false],
            ['Agent IA', route('agent-ia'), false],
            ['Tarifs', route('tarifs'), false],
            ['Contact', route('contact'), false],
        ],
        'Ressources' => [
            ['Documentation', \App\Support\Menu::DOCUMENTATION, true],
            ['Statut', $wintg['statut'] ?? 'https://statut.wintg.group', true],
            ['Event', $wintg['event'] ?? 'https://event.wintg.group', true],
            ['Wintg Chain', 'https://wintg.network', true],
        ],
        'Légal' => [
            ['Mentions légales', route('legal'), false],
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
                        <li><a href="{{ $url }}" @if ($externe) target="_blank" rel="noopener" @endif>{{ $libelle }}@if ($externe)<span class="pied__externe" aria-hidden="true">↗</span>@endif</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
    </div>

    <div class="pied__bas">
        <span>© {{ date('Y') }} Tchin, une solution Wintg · Lomé, Togo</span>
        <a class="pied__propulse" href="{{ $wintg['url'] ?? 'https://wintg.group' }}" target="_blank" rel="noopener" aria-label="Propulsé par Wintg">
            <img src="{{ asset('images/marque/wintg_propulse_par_logo_entier_blanc.svg') }}" alt="Propulsé par Wintg" loading="lazy">
        </a>
    </div>
</footer>
