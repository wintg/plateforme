<div class="my-4 overflow-hidden rounded-2xl bg-ink" x-data="{ c: false }">
    <div class="flex items-center justify-between border-b border-white/10 px-4 py-2 text-[11px] text-brand-50/50">
        <span>{{ $lang ?? '' }}</span>
        <button type="button" x-on:click="navigator.clipboard.writeText($refs.code.innerText); c = true; setTimeout(() => c = false, 1200)">
            <span x-show="!c">Copier</span><span x-show="c" x-cloak class="text-green-400">Copié ✓</span>
        </button>
    </div>
    <pre class="overflow-x-auto px-4 py-4 text-xs leading-relaxed text-brand-50" x-ref="code"><code>{{ $code }}</code></pre>
</div>
