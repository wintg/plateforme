@props([
    // La clé du réseau dans config('tchin.socials') — la même liste qui sert au
    // pied de page. Un seul tracé pour tout le site : redessiner l'icône à la
    // main donnait quatre versions approximatives qui divergeaient.
    'cle' => 'whatsapp_url',
])
@php
    $trace = collect(config('tchin.socials', []))->firstWhere('cle', $cle)['path'] ?? null;
@endphp

@if ($trace)
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"
         {{ $attributes->merge(['class' => 'h-4 w-4']) }}><path d="{{ $trace }}"/></svg>
@endif
