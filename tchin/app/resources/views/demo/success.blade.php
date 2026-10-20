@php $cancelled = in_array(request('status'), ['cancel', 'failed'], true); @endphp
<x-layouts.base title="{{ $cancelled ? 'Paiement annulé' : 'Merci' }} · Boutique Démo">
    <div class="flex min-h-screen items-center justify-center bg-brand-50 p-4">
        <div class="w-full max-w-sm rounded-4xl border border-ink/10 bg-white p-8 text-center shadow-warm">
            @if ($cancelled)
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-red-100">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-red-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-7 w-7"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg></span>
                </div>
                <h1 class="mt-5 text-xl tracking-tight">Paiement annulé</h1>
                <p class="mt-1 text-sm text-ink/55">Votre paiement a été annulé et n'a pas abouti. Aucune somme n'a été débitée.</p>
            @else
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-green-100">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-green-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-7 w-7"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </div>
                <h1 class="mt-5 text-xl tracking-tight">Commande confirmée</h1>
                <p class="mt-1 text-sm text-ink/55">Merci ! Votre paiement a bien été pris en compte. C'est exactement ce que verrait un vrai client.</p>
            @endif
            <a href="{{ route('demo') }}" class="mt-6 inline-block rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Retour à la boutique</a>
        </div>
    </div>
</x-layouts.base>
