@props([
    'variant' => 'dark',   // dark | light
    'href'    => null,
])
@php
    $href = $href ?? route('home');
    $logo = \App\Models\Setting::get('logo', config('tchin.logo')); // géré dans l'admin (Identité)
    // Sur fond sombre, la version blanche du kit Tchin v1.0 (« on prend celle qui se détache le mieux du fond »).
    if ($variant === 'light') {
        $logo = asset('images/marque/tchin_logo_blanc.svg');
    }
    $word = $variant === 'light' ? 'text-brand-50' : 'text-ink';
@endphp
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }} aria-label="Tchin — accueil">
    @if ($logo)
        <img src="{{ $logo }}" alt="Tchin" class="h-7 w-auto">
    @else
        {{-- Placeholder : pastille noire + demi-lune or (motif demi-cercle) --}}
        <span class="grid h-8 w-8 place-items-center rounded-full bg-ink">
            <svg viewBox="0 0 32 32" class="h-8 w-8" aria-hidden="true"><circle cx="16" cy="16" r="15" fill="#161616"/><path d="M16 7a9 9 0 0 1 0 18z" fill="#F2A949"/></svg>
        </span>
        <span class="text-xl leading-none tracking-tight {{ $word }}">Tchin</span>
    @endif
</a>
