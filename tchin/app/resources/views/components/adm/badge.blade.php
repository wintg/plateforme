@props(['tone' => 'muted'])
@php
    $tons = [
        'green' => 'bg-green-100 text-green-700',
        'amber' => 'bg-amber-100 text-amber-700',
        'red'   => 'bg-red-100 text-red-600',
        'brand' => 'bg-brand-100 text-brand-500',
        'ink'   => 'bg-ink text-brand-50',
        'muted' => 'bg-ink/[0.06] text-ink/55',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] '.($tons[$tone] ?? $tons['muted'])]) }}>{{ $slot }}</span>
