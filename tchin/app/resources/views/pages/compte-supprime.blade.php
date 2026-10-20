{{-- Après la suppression d'un compte (Paramètres) : affichée une seule fois,
     juste après. Le texte reprend ce que la feuille de suppression annonçait. --}}
<x-layouts.public title="Compte supprimé" description="Votre compte Tchin est supprimé.">

    <section class="mx-auto w-[92%] max-w-xl py-16 text-center sm:py-24">
        <h1 class="text-balance text-[2rem] leading-[1.06] tracking-tight sm:text-[2.75rem]">
            Votre compte est supprimé.
        </h1>

        <p class="mx-auto mt-4 max-w-md text-pretty text-[0.9091rem] leading-relaxed text-ink/60">
            Merci d’avoir utilisé Tchin. Vos vérifications d’identité, vos transactions et vos contrats
            restent conservés {{ \App\Services\SuppressionCompte::CONSERVATION_ANS }} ans, puis sont effacés.
            Vous pouvez rouvrir un compte quand vous le souhaitez, avec la même adresse.
        </p>

        <a href="{{ route('home') }}" class="mt-8 inline-flex rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">
            Retour à l’accueil
        </a>
    </section>

</x-layouts.public>
