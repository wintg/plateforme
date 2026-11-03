<x-layouts.admin title="Annuaires IA">
    <div class="mx-auto max-w-2xl pb-24">
        <x-adm.head title="Annuaires IA"
                    :sub="'ChatGPT, Claude : le compte de relecture et la vérification du domaine'"
                    icon="M12 3l2.5 5.5L20 9l-4 4 1 6-5-3-5 3 1-6-4-4 5.5-.5z" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                Les annuaires reçoivent l’<b>édition annuaire</b> du serveur MCP : <code>https://tchin.tech/mcp/app</code> (sans envois, retraits ni déplacements d’argent, le paiement s’ouvre sur tchin.tech).
                <code>https://tchin.tech/mcp</code> garde tout, pour les connecteurs ajoutés à la main.
                Leurs relecteurs ont besoin d’un compte de test avec un identifiant et un mot de passe : c’est le <b>compte de relecture</b> ci-dessous, fictif, tout en mode test, sans aucune sortie d’argent possible.
            </p>
        </div>

        {{-- ---------- Le compte de relecture ---------- --}}
        <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <p class="text-sm">Compte de relecture</p>
            @if ($compte)
                <p class="mt-0.5 text-xs text-ink/50">
                    {{ $compte->business_name }} · {{ $compte->email }} · {{ $compte->tchinId() }} · {{ $operations }} opérations de test ·
                    connexion {{ $ouverte ? 'ouverte' : 'fermée (pas de mot de passe)' }}
                </p>
                <form method="POST" action="{{ route('admin.annuaires.mdp') }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="password" name="mdp" autocomplete="new-password" placeholder="Nouveau mot de passe (12 caractères au moins)"
                           class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                    <input type="password" name="mdp_confirmation" autocomplete="new-password" placeholder="Le même, encore une fois"
                           class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                    @error('mdp')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer le mot de passe</button>
                </form>
                @if ($ouverte)
                    <form method="POST" action="{{ route('admin.annuaires.fermer') }}" class="mt-3">
                        @csrf
                        <button class="text-sm text-red-600 hover:underline">Fermer la connexion de relecture</button>
                    </form>
                @endif
                <p class="mt-4 text-xs leading-relaxed text-ink/50">
                    À donner aux annuaires, dans leur formulaire sécurisé : l’e-mail ci-dessus et ce mot de passe. Sur la page d’autorisation de Tchin,
                    le relecteur touche « Compte de relecture des annuaires ». Ce compte n’ouvre que les pages des IA, jamais le site connecté.
                    Fermez la connexion quand les relectures sont finies.
                </p>
            @else
                <p class="mt-0.5 text-xs text-ink/50">Pas encore créé : « Boutique démo » ({{ \App\Support\Relecture::EMAIL }}), avec 3 liens et 46 opérations de test sur 90 jours.</p>
                <form method="POST" action="{{ route('admin.annuaires.creer') }}" class="mt-4">
                    @csrf
                    <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Créer le compte de relecture</button>
                </form>
            @endif
        </div>

        {{-- ---------- Le jeton d'OpenAI ---------- --}}
        <form method="POST" action="{{ route('admin.annuaires.jeton') }}" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            @csrf
            <p class="text-sm">Vérification du domaine pour OpenAI</p>
            <p class="mt-0.5 text-xs text-ink/50">Collez le jeton que le portail d’OpenAI donne ; il est servi tel quel à <code>https://tchin.tech/.well-known/openai-apps-challenge</code>.</p>
            <input type="text" name="jeton" value="{{ old('jeton', $jeton) }}" autocomplete="off" spellcheck="false"
                   class="mt-3 w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 font-mono text-sm outline-none focus:border-brand-500">
            @error('jeton')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            <button class="mt-3 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer le jeton</button>
        </form>
    </div>
</x-layouts.admin>
