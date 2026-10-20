{{-- Les étapes de connexion, partagées par la bulle (grand écran) et la feuille (téléphone).
     Habillage du kit Tchin v1.0 / wintg.group (17 oct. 2026) : étiquette à trait orange, titre Slabo,
     champs à filet, bouton orange au texte Cacao. Le fonctionnement ne change pas ($store.auth).
     Styles : classes « cx- », dans components/auth.blade.php. --}}

{{-- ===== L’adresse ===== --}}
<div x-show="$store.auth.step === 1" class="cx">
    <p class="cx-etiquette">Connexion · Inscription</p>
    <h2 class="cx-titre">Bienvenue.</h2>
    <p class="cx-texte">Votre adresse suffit, le compte se crée seul.</p>

    <form x-on:submit.prevent="$store.auth.requestCode()" class="cx-ligne">
        <div class="cx-champ-boite">
            <input type="email" x-model="$store.auth.email" x-ref="champEmail" required autocomplete="email"
                   x-on:input="$store.auth.faviconKo = false"
                   placeholder="vous@exemple.com" class="cx-champ cx-champ--email">

            {{-- La marque du domaine saisi : une faute de frappe dans le domaine se voit avant d'envoyer. --}}
            <span x-show="$store.auth.domaine" x-cloak class="cx-domaine">
                <span x-text="$store.auth.domaine.charAt(0)"></span>
                <img x-show="! $store.auth.faviconKo" x-bind:src="$store.auth.favicon" alt="" loading="lazy"
                     referrerpolicy="no-referrer" x-on:error="$store.auth.faviconKo = true">
            </span>
        </div>

        <button type="submit" x-bind:disabled="$store.auth.loading" class="cx-bouton">
            <span x-show="! $store.auth.loading">Recevoir le code <span aria-hidden="true">→</span></span>
            <span x-show="$store.auth.loading" x-cloak>Envoi…</span>
        </button>
    </form>

    <p x-show="$store.auth.error" x-cloak x-text="$store.auth.error" class="cx-erreur"></p>
</div>

{{-- ===== Le code ===== --}}
<div x-show="$store.auth.step === 2" x-cloak class="cx">
    <button type="button" x-on:click="$store.auth.retour()" class="cx-retour">← Changer d’adresse</button>

    <h2 class="cx-titre">Votre code.</h2>
    <p class="cx-texte cx-texte--adresse">
        <span>Six chiffres envoyés à</span>
        <span class="cx-adresse" x-text="$store.auth.emailMasque"></span>
    </p>

    <form x-on:submit.prevent="$store.auth.verify()" class="cx-ligne">
        <div class="cx-champ-boite">
            <input inputmode="numeric" maxlength="6" x-model="$store.auth.code" x-ref="champCode"
                   autocomplete="one-time-code" placeholder="••••••" class="cx-champ cx-champ--code">

            <button type="button" x-on:click="$store.auth.renvoyer()"
                    x-bind:disabled="$store.auth.loading || $store.auth.attente > 0" class="cx-renvoyer">
                <span x-show="$store.auth.attente <= 0">Renvoyer</span>
                <span x-show="$store.auth.attente > 0" x-cloak x-text="$store.auth.attente + ' s'"></span>
            </button>
        </div>

        <button type="submit" x-bind:disabled="$store.auth.loading" class="cx-bouton">
            <span x-show="! $store.auth.loading">Se connecter <span aria-hidden="true">→</span></span>
            <span x-show="$store.auth.loading" x-cloak>…</span>
        </button>
    </form>

    <p x-show="$store.auth.error" x-cloak x-text="$store.auth.error" class="cx-erreur"></p>
</div>

<p class="cx-legal">
    Vous acceptez nos <a href="{{ route('legal') }}" target="_blank" rel="noopener">conditions et politiques</a>.
</p>
