{{-- Shopify (4 nov. 2026) : « Payer avec Tchin » n'a pas pu ouvrir le paiement d'une commande ; le client revient à la boutique. --}}
<x-layouts.public title="Paiement Tchin" description="Paiement d’une commande avec Tchin.">

    <section class="mx-auto w-[92%] max-w-xl py-16 text-center sm:py-24">
        <h1 class="text-balance text-[2rem] leading-[1.06] tracking-tight sm:text-[2.75rem]">
            {{ $titre ?? 'Le paiement ne peut pas s’ouvrir.' }}
        </h1>

        <p class="mx-auto mt-4 max-w-md text-pretty text-[0.9091rem] leading-relaxed text-ink/60">{{ $message }}</p>

        @isset($boutique)
            <a href="https://{{ $boutique->domaine }}" class="mt-8 inline-flex rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">
                Retour à {{ $boutique->nom ?: 'la boutique' }}
            </a>
        @endisset
    </section>

</x-layouts.public>
