{{-- Navigation admin groupée par sections — le même bloc sert à la barre latérale
     de bureau et au tiroir mobile. Attend $groups (chaque item =
     [route, libellé, icône SVG path, badge?]) et $active. --}}
<nav class="space-y-6 text-sm" aria-label="Navigation administration">
    @foreach ($groups as $g)
        <div>
            @if (! empty($g['label']))
                <p class="mb-2 px-3 text-[10px] uppercase tracking-[0.16em] text-brand-50/30">{{ $g['label'] }}</p>
            @endif
            <div class="space-y-0.5">
                @foreach ($g['items'] as $it)
                    @php $on = $active($it[0]); @endphp
                    <a href="{{ route($it[0]) }}" @if ($on) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300/50 {{ $on ? 'bg-brand-300 text-ink' : 'text-brand-50/60 hover:bg-white/[0.07] hover:text-brand-50' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4.5 w-4.5 shrink-0"><path d="{{ $it[2] }}" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="min-w-0 flex-1 truncate">{{ $it[1] }}</span>
                        @if (! empty($it[3]))
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] {{ $on ? 'bg-ink text-brand-50' : 'bg-red-600 text-white' }}">{{ $it[3] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>
