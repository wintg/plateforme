@props(['numero', 'affiche'])

{{-- Le bouton WhatsApp du site : l'icône, le numéro en clair, la flèche des
     boutons de l'accueil. La tuile e-mail reprend le même dessin : les
     restyler ensemble. --}}
@php
    // Le message déjà commencé évite la page blanche : on n'a plus qu'à préciser.
    $message = rawurlencode('Bonjour, j’ai une question sur Tchin.');
@endphp

<a href="https://wa.me/{{ $numero }}?text={{ $message }}" target="_blank" rel="noopener"
   aria-label="Écrire sur WhatsApp au {{ $affiche }}"
   {{ $attributes->merge(['class' => 'group flex items-center gap-3.5 rounded-3xl bg-brand-50 p-3 pr-4 text-ink transition-colors hover:bg-white']) }}>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-[#25D366] text-white">
        <x-public.icone-reseau class="h-6 w-6" />
    </span>

    <span class="min-w-0 flex-1">
        <span class="block whitespace-nowrap text-base leading-tight tracking-tight">{{ $affiche }}</span>
        <span class="mt-0.5 block text-[13px] text-ink/50">Écrire sur WhatsApp</span>
    </span>

    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink text-brand-50 transition-transform group-hover:rotate-45">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </span>
</a>
