{{-- Bloc de code multi-langages à onglets. Usage :
     @include('doc._lang', ['tabs' => ['cURL' => $curl, 'PHP' => $php, 'Node.js' => $node, 'Python' => $py]]) --}}
<div class="my-4 overflow-hidden rounded-2xl bg-ink" x-data="{ t: 0, c: false }">
    <div class="flex items-center justify-between gap-2 border-b border-white/10 px-2 py-1.5">
        <div class="no-scrollbar flex gap-1 overflow-x-auto">
            @foreach (array_keys($tabs) as $i => $lang)
                <button type="button" x-on:click="t = {{ $i }}" x-bind:class="t === {{ $i }} ? 'bg-white/10 text-brand-50' : 'text-brand-50/50 hover:text-brand-50/80'" class="shrink-0 rounded-lg px-3 py-1 text-[11px] transition-colors">{{ $lang }}</button>
            @endforeach
        </div>
        <button type="button" x-on:click="navigator.clipboard.writeText($refs['c' + t].innerText); c = true; setTimeout(() => c = false, 1200)" class="shrink-0 px-2 text-[11px] text-brand-50/50 hover:text-brand-50">
            <span x-show="!c">Copier</span><span x-show="c" x-cloak class="text-green-400">Copié ✓</span>
        </button>
    </div>
    @foreach (array_values($tabs) as $i => $code)
        <pre @if ($i > 0) x-cloak @endif x-show="t === {{ $i }}" class="overflow-x-auto px-4 py-4 text-xs leading-relaxed text-brand-50"><code x-ref="c{{ $i }}">{{ $code }}</code></pre>
    @endforeach
</div>
