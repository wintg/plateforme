@php
    $in  = in_array($tx->type ?? 'payment', $incoming, true);
    [$rowLabel, $rowClass] = $txBadge[$tx->status] ?? ['—', 'text-ink/40'];
    $rowFlag = $tx->country ? ($flags[$tx->country] ?? null) : null;
@endphp
<button type="button" x-on:click="t = @js($txData($tx)); txOpen = true"
        class="flex w-full items-center gap-3 rounded-[1.25rem] border bg-white p-3 text-left transition-colors"
        x-bind:class="txOpen && t.token === @js($tx->provider_token ?: '—') ? 'border-brand-500 ring-1 ring-brand-500' : 'border-ink/10 hover:border-brand-300'">

    <span class="relative grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $in ? 'bg-green-100 text-green-700' : 'bg-ink/5 text-ink/60' }}">
        @if ($in)
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 5v14M6 13l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 19V5M6 11l6-6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        @endif
        @if ($rowFlag)
            <img src="{{ asset('images/country/'.$rowFlag) }}" alt="" class="absolute -bottom-0.5 -right-0.5 h-4 w-4 rounded-full object-cover ring-2 ring-white">
        @endif
    </span>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm">{{ $tx->method_name ?: $typeName($tx->type) }}</p>
        <p class="truncate text-xs text-ink/45">{{ $tx->created_at->fuseau()->format('H:i') }} · {{ $typeName($tx->type) }}</p>
    </div>

    <div class="shrink-0 text-right">
        <p class="text-sm tabular-nums">{{ $in ? '+' : '−' }} {{ $fmt($tx->net) }}</p>
        <span class="text-xs {{ $rowClass }}">{{ $rowLabel }}</span>
    </div>
</button>
