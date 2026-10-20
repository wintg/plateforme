@props(['adresse'])

{{-- La tuile e-mail de la page Contact, au dessin de la tuile WhatsApp :
     l'icône, l'adresse en clair, la flèche des boutons de l'accueil. Un clic
     ouvre la messagerie du visiteur, l'objet déjà rempli. --}}
@php
    $objet = rawurlencode('Question sur Tchin');
@endphp

<a href="mailto:{{ $adresse }}?subject={{ $objet }}"
   aria-label="Écrire par e-mail à {{ $adresse }}"
   {{ $attributes->merge(['class' => 'group flex items-center gap-3.5 rounded-3xl bg-brand-50 p-3 pr-4 text-ink transition-colors hover:bg-white']) }}>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-300 text-ink">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-6 w-6" aria-hidden="true">
            <rect x="3" y="5" width="18" height="14" rx="2.5"/>
            <path d="m4 7.5 8 5.5 8-5.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>

    <span class="min-w-0 flex-1">
        <span class="block truncate text-base leading-tight tracking-tight">{{ $adresse }}</span>
        <span class="mt-0.5 block text-[13px] text-ink/50">Écrire par e-mail</span>
    </span>

    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink text-brand-50 transition-transform group-hover:rotate-45">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </span>
</a>
