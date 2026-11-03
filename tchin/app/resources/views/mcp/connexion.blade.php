{{-- La connexion à Tchin dans les pages des IA : les mêmes étapes que la bulle et la feuille du site (components/auth-steps),
     l'adresse puis le code reçu par e-mail (/auth/otp/request, /auth/otp/verify) ; le script est dans mcp/cadre, la page
     se recharge connectée. Paramètres : $texteConnexion (la phrase sous « Bienvenue. »). --}}
<div class="cx" data-connexion>
    <div data-etape="1">
        <p class="cx-etiquette">Connexion · Inscription</p>
        <h2 class="cx-titre" id="ia-titre">Bienvenue.</h2>
        <p class="cx-texte">{{ $texteConnexion ?? 'Connectez-vous à votre compte Tchin : votre adresse suffit.' }}</p>
        <form class="cx-ligne" data-form="1" novalidate>
            <div class="cx-champ-boite">
                <input class="cx-champ cx-champ--email" type="email" required autocomplete="email" placeholder="vous@exemple.com" aria-label="Votre adresse e-mail" data-email>
                <span class="cx-domaine" hidden data-domaine><span data-initiale></span><img alt="" referrerpolicy="no-referrer" loading="lazy" hidden data-favicon></span>
            </div>
            <button type="submit" class="cx-bouton" data-bouton>Recevoir le code <span aria-hidden="true">→</span></button>
        </form>
    </div>
    <div data-etape="2" hidden>
        <button type="button" class="cx-retour" data-retour>← Changer d’adresse</button>
        <h2 class="cx-titre">Votre code.</h2>
        <p class="cx-texte cx-texte--adresse"><span>Six chiffres envoyés à</span> <span class="cx-adresse" data-masque></span></p>
        <form class="cx-ligne" data-form="2" novalidate>
            <div class="cx-champ-boite">
                <input class="cx-champ cx-champ--code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="••••••" aria-label="Le code reçu" data-code>
                <button type="button" class="cx-renvoyer" data-renvoyer>Renvoyer</button>
            </div>
            <button type="submit" class="cx-bouton" data-bouton>Se connecter <span aria-hidden="true">→</span></button>
        </form>
    </div>
    <p class="cx-erreur" hidden data-erreur></p>
    @if (\App\Support\Relecture::ouverte())
        {{-- Le compte de relecture des annuaires (OpenAI, Anthropic) : e-mail + mot de passe, pages des IA seulement. --}}
        <details class="ia-relecture">
            <summary>Compte de relecture des annuaires</summary>
            <form class="cx-ligne" data-form-relecture novalidate>
                <input class="cx-champ" type="email" autocomplete="username" placeholder="E-mail du compte de relecture" aria-label="E-mail du compte de relecture" data-relecture-email>
                <input class="cx-champ" type="password" autocomplete="current-password" placeholder="Mot de passe" aria-label="Mot de passe" data-relecture-mdp>
                <button type="submit" class="cx-bouton" data-bouton>Entrer <span aria-hidden="true">→</span></button>
            </form>
        </details>
    @endif
    <p class="cx-legal">Vous acceptez nos <a href="{{ route('legal') }}" target="_blank" rel="noopener">conditions et politiques</a>.</p>
</div>
