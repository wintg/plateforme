@props(['title', 'sub' => null, 'icon' => null])

{{-- En-tête de page admin : titre à gauche, actions à droite. --}}
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="flex min-w-0 items-start gap-3.5">
        @if ($icon)
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-ink text-brand-300">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path d="{{ $icon }}" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        @endif
        <div class="min-w-0">
            <h1 class="text-2xl tracking-tight">{{ $title }}</h1>
            @if ($sub)<p class="mt-1 text-sm text-ink/50">{{ $sub }}</p>@endif
        </div>
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
