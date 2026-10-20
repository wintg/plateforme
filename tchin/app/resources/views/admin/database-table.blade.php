<x-layouts.admin :title="$table">

    <x-adm.head :title="$table" :sub="number_format($lignes->total(), 0, ',', ' ').' ligne(s) · '.count($colonnes).' colonne(s)'"
        icon="M4 7h16M4 12h16M4 17h16">
        <x-slot:actions>
            <a href="{{ route('admin.db.export', $table) }}" class="rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">Exporter en CSV</a>
            <a href="{{ route('admin.db') }}" class="rounded-full bg-ink px-4 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Toutes les tables</a>
        </x-slot:actions>
    </x-adm.head>

    <form method="GET" class="mb-4">
        <div class="flex items-center gap-3 rounded-2xl border border-ink/10 bg-white px-5 focus-within:border-brand-500">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 shrink-0 text-ink/35"><path d="M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <input name="q" value="{{ $q }}" placeholder="Chercher dans toutes les colonnes…" class="w-full bg-transparent py-3.5 text-sm outline-none">
            @if ($tri)<input type="hidden" name="tri" value="{{ $tri }}"><input type="hidden" name="sens" value="{{ $sens }}">@endif
            @if ($q !== '')<a href="{{ route('admin.db.table', $table) }}" class="shrink-0 text-xs text-ink/45 hover:text-ink">Effacer</a>@endif
        </div>
    </form>

    @if ($lignes->count())
        <div class="overflow-x-auto rounded-[1.5rem] border border-ink/10 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-ink/10 bg-brand-50/60 text-left text-xs text-ink/45">
                    <tr>
                        @foreach ($colonnes as $c)
                            @php $inverse = ($tri === $c && $sens === 'desc') ? 'asc' : 'desc'; @endphp
                            <th class="whitespace-nowrap px-4 py-3 font-normal">
                                <a href="{{ request()->fullUrlWithQuery(['tri' => $c, 'sens' => $inverse, 'page' => null]) }}"
                                   class="inline-flex items-center gap-1 transition-colors hover:text-ink {{ $tri === $c ? 'text-ink' : '' }}">
                                    {{ $c }}
                                    @if ($tri === $c)<span class="text-brand-500">{{ $sens === 'asc' ? '↑' : '↓' }}</span>@endif
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lignes as $ligne)
                        <tr class="border-t border-ink/5 transition-colors hover:bg-brand-50/50">
                            @foreach ($colonnes as $c)
                                @php $v = $ligne->$c ?? null; @endphp
                                <td class="max-w-[280px] truncate px-4 py-2.5 {{ is_null($v) ? 'text-ink/25' : '' }}"
                                    title="{{ is_scalar($v) ? \Illuminate\Support\Str::limit((string) $v, 500) : '' }}">
                                    {{ is_null($v) ? '—' : \Illuminate\Support\Str::limit((string) $v, 80) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($lignes->hasPages())
            <div class="mt-5">{{ $lignes->onEachSide(1)->links() }}</div>
        @endif
    @else
        <x-adm.empty :title="$q !== '' ? 'Aucune ligne ne correspond.' : 'Cette table est vide.'" />
    @endif

</x-layouts.admin>
