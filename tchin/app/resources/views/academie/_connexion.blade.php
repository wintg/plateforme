{{--
    La connexion à Wintg Académie (24 oct. 2026), au même dessin que celle de tchin.tech (components/auth*.blade.php) :
    ordinateur = bulle blanche à l'aplomb du bouton, sans voile ; téléphone = feuille détachée des bords, bandeau Nuit
    au motif avec le logo et « Fermer ». Mêmes étapes et mêmes classes « cx- » (copiées dans academie.css).
    Étape 0 (en plus) : les animations Wintg et Tchin pendant qu'on cherche le compte Tchin.
--}}
@php
    $etapes = <<<'HTML'
    <div class="cx" data-etape-bloc="chargement">
        <p class="cx-etiquette">Connexion · Inscription</p>
        <h2 class="cx-titre">Bienvenue.</h2>
        <p class="cx-texte">Nous cherchons votre compte Tchin…</p>
        <div class="ac-animations">
            <span class="ac-anim" data-lottie="/academie/lottie/wintg_orange.json" aria-hidden="true"></span>
            <i aria-hidden="true"></i>
            <span class="ac-anim" data-lottie="/images/chargement/tchin_orange_x1.json" aria-hidden="true"></span>
        </div>
    </div>

    <div class="cx" data-etape-bloc="email">
        <p class="cx-etiquette">Connexion · Inscription</p>
        <h2 class="cx-titre">Bienvenue.</h2>
        <p class="cx-texte">Votre adresse suffit : votre compte Tchin se crée seul et vous connecte partout.</p>
        <form class="cx-ligne" data-form-email novalidate>
            <div class="cx-champ-boite">
                <input type="email" name="email" required autocomplete="email" inputmode="email" placeholder="vous@exemple.com" class="cx-champ">
            </div>
            <button type="submit" class="cx-bouton"><span data-libelle>Recevoir le code <span aria-hidden="true">→</span></span></button>
        </form>
    </div>

    <div class="cx" data-etape-bloc="code">
        <button type="button" class="cx-retour" data-retour>← Changer d’adresse</button>
        <h2 class="cx-titre">Votre code.</h2>
        <p class="cx-texte cx-texte--adresse"><span>Six chiffres envoyés à</span> <span class="cx-adresse" data-email-vu></span></p>
        <form class="cx-ligne" data-form-code novalidate>
            <div class="cx-champ-boite">
                <input type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="••••••" class="cx-champ cx-champ--code">
                <button type="button" class="cx-renvoyer" data-renvoyer>Renvoyer</button>
            </div>
            <button type="submit" class="cx-bouton"><span data-libelle>Se connecter <span aria-hidden="true">→</span></span></button>
        </form>
    </div>

    <p class="cx-legal">Vous acceptez les <a href="https://tchin.tech/legal" target="_blank" rel="noopener">conditions et politiques</a> de Tchin.</p>
    HTML;
@endphp
<div class="ac-cx" data-connexion hidden data-etape="chargement">
    {{-- Ordinateur : la bulle --}}
    <div class="bulle-connexion" role="dialog" aria-label="Connexion">{!! $etapes !!}</div>

    {{-- Téléphone : la feuille --}}
    <div class="cx-feuille" role="dialog" aria-modal="true" aria-label="Connexion">
        <div class="cx-feuille__fond" data-connexion-fermer></div>
        <div class="cx-feuille__boite">
            <div class="cx-feuille__bandeau">
                <span class="cx-feuille__marque"><img src="/academie/static/img/wintg_logo_blanc_serre.svg" alt="Wintg"><span class="ac-puce">Académie</span></span>
                <button type="button" class="cx-feuille__fermer" data-connexion-fermer>Fermer</button>
            </div>
            <div class="cx-feuille__corps">{!! $etapes !!}</div>
        </div>
    </div>
</div>
