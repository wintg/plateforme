@props(['label', 'value', 'sub' => null, 'tone' => 'ink', 'href' => null])
@php
    $tons = [
        'ink'    => 'text-ink',
        'brand'  => 'text-brand-500',
        'amber'  => 'text-amber-600',
        'red'    => 'text-red-500',
        'green'  => 'text-green-600',
        'muted'  => 'text-ink/40',
    ];
@endphp
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif
   {{ $attributes->merge(['class' => 'block rounded-[1.5rem] border border-ink/10 bg-white p-5 '.($href ? 'transition-colors hover:border-brand-300' : '')]) }}>
    <p class="text-xs text-ink/50">{{ $label }}</p>
    <p class="mt-1 text-2xl tracking-tight {{ $tons[$tone] ?? $tons['ink'] }}">{{ $value }}</p>
    @if ($sub)<p class="mt-0.5 text-xs text-ink/40">{{ $sub }}</p>@endif
</{{ $href ? 'a' : 'div' }}>
