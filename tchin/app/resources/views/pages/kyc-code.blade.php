{{-- Le code de l'ordinateur (Profil > KYC) ne marche plus : il a déjà servi, ou ses
     10 minutes sont passées (KycController::ouvrir). Le téléphone l'apprend ici. --}}
@php
    $icone = \App\Models\Setting::get('favicon', config('tchin.favicon'));
@endphp
<x-layouts.base title="Code expiré">
    <main class="grid min-h-[100dvh] place-items-center px-4 py-10">
        <section class="w-full max-w-sm rounded-4xl border border-ink/10 bg-white p-7 text-center shadow-soft">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-50">
                @if ($icone)
                    <img src="{{ $icone }}" alt="Tchin" class="h-9 w-9 rounded-xl object-contain">
                @else
                    <svg viewBox="0 0 32 32" class="h-9 w-9" aria-label="Tchin"><circle cx="16" cy="16" r="15" fill="#161616"/><path d="M16 7a9 9 0 0 1 0 18z" fill="#F2A949"/></svg>
                @endif
            </span>
            <h1 class="mt-5 text-xl">Ce code ne marche plus</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink/60">
                Il a déjà servi, ou ses 10 minutes sont passées. Sur votre ordinateur, ouvrez
                Profil, puis l’onglet KYC : un nouveau code s’affiche. Scannez-le avec ce téléphone.
            </p>
            <a href="{{ route('home') }}" class="mt-6 block w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Aller à l’accueil</a>
        </section>
    </main>
</x-layouts.base>
