<x-layouts.admin title="Sauvegardes">

    <x-adm.head title="Sauvegardes" :sub="count($fichiers).' copie(s) · base courante '.$actuelle"
        icon="M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zM4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3">
        <x-slot:actions>
            <a href="{{ route('admin.backups.download') }}" class="rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">Télécharger la base</a>
            <form method="POST" action="{{ route('admin.backups.create') }}">
                @csrf
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Sauvegarder maintenant</button>
            </form>
        </x-slot:actions>
    </x-adm.head>

    <p class="mb-4 rounded-2xl border border-brand-300 bg-brand-100/60 px-5 py-4 text-sm leading-relaxed text-ink/70">
        Une sauvegarde est une copie du fichier de base, prise à l'instant, posée à côté de l'originale sur le
        serveur. Téléchargez-la avant toute opération lourde — vider une table, migrer, réinitialiser.
    </p>

    @if (count($fichiers))
        <div class="overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
            <div class="hidden items-center gap-4 border-b border-ink/10 bg-brand-50/60 px-6 py-3 text-xs text-ink/45 sm:flex">
                <span class="flex-1">Fichier</span>
                <span class="w-28 text-right">Poids</span>
                <span class="w-40 text-right">Créée le</span>
                <span class="w-52 text-right">Actions</span>
            </div>

            @foreach ($fichiers as $f)
                <div class="flex flex-wrap items-center gap-3 border-b border-ink/5 px-5 py-3.5 transition-colors last:border-0 hover:bg-brand-50/40 sm:gap-4 sm:px-6">
                    <div class="flex min-w-0 flex-1 items-center gap-2.5">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-500">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="min-w-0 truncate font-mono text-[13px]">{{ $f['nom'] }}</span>
                    </div>
                    <span class="w-24 text-right text-sm text-ink/55 sm:w-28">{{ $f['poids'] }}</span>
                    <span class="hidden w-40 text-right text-sm text-ink/45 sm:block">{{ $f['date'] }}</span>
                    <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:w-52 sm:justify-end">
                        <a href="{{ route('admin.backups.download', ['fichier' => $f['nom']]) }}"
                           class="rounded-full bg-ink px-4 py-1.5 text-xs text-brand-50 transition-colors hover:bg-brand-500">Télécharger</a>
                        <form method="POST" action="{{ route('admin.backups.delete') }}" onsubmit="return confirm('Supprimer cette sauvegarde ?')">
                            @csrf
                            <input type="hidden" name="fichier" value="{{ $f['nom'] }}">
                            <button class="rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs text-red-600 transition-colors hover:bg-red-100">Supprimer</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <x-adm.empty title="Aucune sauvegarde pour l'instant." sub="Le bouton en haut à droite en crée une en une seconde." />
    @endif

</x-layouts.admin>
