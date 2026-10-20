@props(['title' => null, 'sub' => null, 'flush' => false])

{{-- Carte admin : bordure fine, en-tête optionnel séparé par un filet. --}}
<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink/10 px-5 py-4 sm:px-6">
            <div class="min-w-0">
                @if ($title)<h2 class="text-lg leading-snug">{{ $title }}</h2>@endif
                @if ($sub)<p class="mt-0.5 text-sm text-ink/50">{{ $sub }}</p>@endif
            </div>
            @isset($actions)<div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div class="{{ $flush ? '' : 'p-5 sm:p-6' }}">{{ $slot }}</div>
</div>
