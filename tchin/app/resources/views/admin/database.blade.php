@php
    $poidsLisible = function ($o) {
        foreach ([['Go', 1073741824], ['Mo', 1048576], ['Ko', 1024]] as [$u, $s]) {
            if ($o >= $s) { return round($o / $s, 1).' '.$u; }
        }
        return $o.' o';
    };
@endphp
<x-layouts.admin title="Base de données">
<div x-data="{ vider: null }">

    <x-adm.head title="Base de données" :sub="count($tables).' tables · '.number_format($totalLignes, 0, ',', ' ').' lignes'"
        icon="M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zM4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3">
        <x-slot:actions>
            <a href="{{ route('admin.backups') }}" class="rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">Sauvegardes</a>
        </x-slot:actions>
    </x-adm.head>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <x-adm.stat label="Poids du fichier" :value="$poidsLisible($poids)" />
        <x-adm.stat label="Tables" :value="count($tables)" />
        <x-adm.stat label="Lignes au total" :value="number_format($totalLignes, 0, ',', ' ')" />
    </div>

    <div class="overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
        <div class="hidden items-center gap-4 border-b border-ink/10 bg-brand-50/60 px-6 py-3 text-xs text-ink/45 sm:flex">
            <span class="flex-1">Table</span>
            <span class="w-24 text-right">Lignes</span>
            <span class="w-24 text-right">Colonnes</span>
            <span class="w-56 text-right">Actions</span>
        </div>

        @foreach ($tables as $t)
            <div class="flex flex-wrap items-center gap-3 border-b border-ink/5 px-5 py-3.5 transition-colors last:border-0 hover:bg-brand-50/40 sm:gap-4 sm:px-6">
                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
                    </span>
                    <span class="min-w-0 truncate font-mono text-sm">{{ $t['nom'] }}</span>
                    @if ($t['protegee'])<x-adm.badge tone="brand">protégée</x-adm.badge>@endif
                </div>
                <span class="w-20 text-right text-sm sm:w-24 {{ $t['lignes'] ? '' : 'text-ink/30' }}">{{ number_format($t['lignes'], 0, ',', ' ') }}</span>
                <span class="hidden w-24 text-right text-sm text-ink/45 sm:block">{{ $t['colonnes'] }}</span>
                <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:w-56 sm:justify-end">
                    <a href="{{ route('admin.db.table', $t['nom']) }}" class="rounded-full bg-ink px-4 py-1.5 text-xs text-brand-50 transition-colors hover:bg-brand-500">Ouvrir</a>
                    <a href="{{ route('admin.db.export', $t['nom']) }}" class="rounded-full border border-ink/10 bg-white px-3 py-1.5 text-xs transition-colors hover:border-brand-300">CSV</a>
                    @unless ($t['protegee'])
                        <button type="button" x-on:click="vider = @js($t['nom'])" class="rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs text-red-600 transition-colors hover:bg-red-100">Vider</button>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>

    <p class="mt-3 text-xs text-ink/40">
        Les tables marquées « protégée » ne peuvent pas être vidées d'ici : on y perdrait les comptes, les réglages
        ou l'historique légal.
    </p>

    {{-- Vider une table : le nom doit être retapé. --}}
    <div x-show="vider !== null" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="vider = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="vider = null">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <h2 class="text-lg">Vider la table</h2>
                <p class="mt-1.5 text-sm text-ink/60">
                    Toutes les lignes de <b class="font-normal text-ink" x-text="vider"></b> seront supprimées.
                    C'est définitif : faites une sauvegarde avant.
                </p>
                <form method="POST" x-bind:action="@js(route('admin.db.truncate', ['table' => '__T__'])).replace('__T__', vider)" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="text-xs text-ink/55">Retapez le nom de la table</label>
                        <input name="confirmation" required autocomplete="off" x-bind:placeholder="vider"
                               class="mt-1 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 font-mono text-sm outline-none transition focus:border-red-400">
                    </div>
                    <div class="flex gap-2 pt-1">
                        <button type="button" x-on:click="vider = null" class="flex-1 rounded-full border border-ink/15 px-4 py-3 text-sm transition-colors hover:bg-white">Annuler</button>
                        <button class="flex-1 rounded-full bg-red-600 px-4 py-3 text-sm text-white transition-colors hover:bg-red-700">Vider</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</x-layouts.admin>
