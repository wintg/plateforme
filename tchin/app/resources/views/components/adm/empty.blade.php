@props(['title' => 'Rien à afficher', 'sub' => null])

<div class="rounded-[1.5rem] border border-dashed border-ink/15 bg-white/50 px-6 py-14 text-center">
    <span class="mx-auto grid h-11 w-11 place-items-center rounded-2xl bg-ink/[0.04] text-ink/30">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><path d="M4 7h16M4 12h10M4 17h7" stroke-linecap="round"/></svg>
    </span>
    <p class="mt-3 text-sm text-ink/60">{{ $title }}</p>
    @if ($sub)<p class="mt-1 text-xs text-ink/40">{{ $sub }}</p>@endif
    {{ $slot }}
</div>
