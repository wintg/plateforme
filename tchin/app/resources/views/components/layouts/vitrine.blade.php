@props([
    'title' => null,
    'description' => null,
])
{{-- Gabarit « vitrine » (octobre 2026) : le site public sur le modèle de wintg.group, avec le kit Tchin v1.0
     (couleurs, police et motif de Wintg). En-tête sombre posé sur le premier panneau, pied Nuit.
     Les pages publiques y passent une à une ; l'accueil en premier. --}}
@php $assetsV = rtrim(config('tchin.url', 'https://tchin.tech'), '/'); @endphp
<x-layouts.base :title="$title" :description="$description">
    <x-slot:head>
        <link rel="stylesheet" href="{{ $assetsV }}/css/vitrine.css?v={{ @filemtime(base_path('../public_html/css/vitrine.css')) ?: '1' }}">
        <script>document.documentElement.classList.add('js')</script>
    </x-slot:head>

    <div class="vt">
        <x-vitrine.entete />

        <main>
            {{ $slot }}
        </main>

        <x-vitrine.pied />

        {{-- Le consentement aux cookies (23 oct. 2026). --}}
        <x-vitrine.cookies />
    </div>

    @push('scripts')
        <script defer src="{{ $assetsV }}/js/vitrine.js?v={{ @filemtime(base_path('../public_html/js/vitrine.js')) ?: '1' }}"></script>
    @endpush
</x-layouts.base>
