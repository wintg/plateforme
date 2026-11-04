{{-- Shopify (4 nov. 2026) : un message au client d'une boutique Shopify (paiement impossible, merci, attente).
     $actions : boutons [texte, adresse] (sinon « Retour à la boutique ») ; $recharger : la page se recharge (secondes). --}}
<x-layouts.public title="Paiement Tchin" description="Paiement d’une commande avec Tchin.">

    <section class="mx-auto w-[92%] max-w-xl py-16 text-center sm:py-24">
        <h1 class="text-balance text-[2rem] leading-[1.06] tracking-tight sm:text-[2.75rem]">
            {{ $titre ?? 'Le paiement ne peut pas s’ouvrir.' }}
        </h1>

        <p class="mx-auto mt-4 max-w-md text-pretty text-[0.9091rem] leading-relaxed text-ink/60">{{ $message }}</p>

        @if (! empty($actions))
            <div class="mt-8 flex flex-wrap justify-center gap-2">
                @foreach ($actions as $i => [$texte, $adresse])
                    @if ($adresse)
                        <a href="{{ $adresse }}" class="inline-flex rounded-full px-6 py-3 text-sm transition-colors {{ $i === 0 ? 'bg-ink text-brand-50 hover:bg-coal' : 'bg-white text-ink ring-1 ring-ink/15 hover:ring-ink/40' }}">{{ $texte }}</a>
                    @endif
                @endforeach
            </div>
        @elseif (isset($boutique) && empty($recharger))
            <a href="https://{{ $boutique->domaine }}" class="mt-8 inline-flex rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">
                Retour à {{ $boutique->nom ?: 'la boutique' }}
            </a>
        @endif
    </section>

    @if (! empty($recharger))
        <script>setTimeout(function () { location.reload(); }, {{ (int) $recharger * 1000 }});</script>
    @endif

</x-layouts.public>
