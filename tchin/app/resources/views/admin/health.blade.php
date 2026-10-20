@php
    $gestes = [
        ['cache',    'Vider le cache applicatif', 'Les valeurs mises de côté sont recalculées au prochain passage.'],
        ['vues',     'Recompiler les vues',       'Utile après une modification de gabarit.'],
        ['config',   'Relire la configuration',   'À faire après un changement de fichier de configuration.'],
        ['sessions', 'Fermer les sessions expirées', 'Déconnecte ce qui traîne au-delà de la durée de vie.'],
        ['ranger',   'Ranger la base',            'Compacte le fichier et libère la place des lignes supprimées.'],
        ['echecs',   'Effacer les tâches en échec', 'Vide la liste des traitements qui ont échoué.'],
    ];
@endphp
<x-layouts.admin title="Santé du système">

    <x-adm.head title="Santé du système" sub="L'état de la machine, des traitements et des fichiers"
        icon="M3 12h4l2.5-6 4 12L16 12h5" />

    {{-- ===== Les relevés ===== --}}
    <div class="grid gap-4 lg:grid-cols-3">
        @foreach ($sante as $groupe => $lignes)
            <x-adm.card :title="$groupe" flush>
                <div>
                    @foreach ($lignes as [$libelle, $valeur])
                        @php $alerte = in_array((string) $valeur, ['MANQUANT'], true) || str_contains((string) $valeur, 'ACTIVÉ —'); @endphp
                        <div class="flex items-center justify-between gap-3 border-b border-ink/5 px-5 py-3 text-sm last:border-0 sm:px-6">
                            <span class="min-w-0 text-ink/50">{{ $libelle }}</span>
                            <span class="shrink-0 text-right {{ $alerte ? 'text-red-500' : '' }}">{{ $valeur }}</span>
                        </div>
                    @endforeach
                </div>
            </x-adm.card>
        @endforeach
    </div>

    {{-- ===== Les rendez-vous automatiques ===== --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-adm.card title="Traitements planifiés" sub="Ce que la plateforme fait toute seule" flush>
            <div>
                @forelse ($taches as $t)
                    <div class="flex items-center justify-between gap-3 border-b border-ink/5 px-5 py-3.5 text-sm last:border-0 sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate font-mono text-[13px]">{{ $t['commande'] }}</p>
                            <p class="text-xs text-ink/40">{{ $t['expression'] }}</p>
                        </div>
                        <span class="shrink-0 text-xs text-ink/45">{{ $t['prochaine'] ?: '—' }}</span>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-ink/45">Aucun traitement planifié.</p>
                @endforelse
            </div>
        </x-adm.card>

        <x-adm.card title="Dernières erreurs" sub="Relevées dans le journal applicatif" flush>
            <div>
                @forelse ($erreurs as $e)
                    <div class="border-b border-ink/5 px-5 py-3.5 last:border-0 sm:px-6">
                        <div class="flex items-center gap-2">
                            <x-adm.badge :tone="$e['niveau'] === 'ERROR' ? 'red' : 'amber'">{{ $e['niveau'] }}</x-adm.badge>
                            <span class="text-xs text-ink/40">{{ $e['date'] }}</span>
                        </div>
                        <p class="mt-1.5 break-words text-xs leading-relaxed text-ink/60">{{ $e['message'] }}</p>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-ink/45">Aucune erreur récente. Tout va bien.</p>
                @endforelse
            </div>
        </x-adm.card>
    </div>

    {{-- ===== L'entretien ===== --}}
    <div class="mt-4">
        <x-adm.card title="Entretien" sub="Gestes sans danger pour les données">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($gestes as [$cle, $titre, $texte])
                    <form method="POST" action="{{ route('admin.system.maintenance') }}" class="rounded-2xl border border-ink/10 bg-brand-50/60 p-4">
                        @csrf
                        <input type="hidden" name="geste" value="{{ $cle }}">
                        <p class="text-sm">{{ $titre }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink/50">{{ $texte }}</p>
                        <button class="mt-3 w-full rounded-full bg-ink px-4 py-2.5 text-xs text-brand-50 transition-colors hover:bg-brand-500">Lancer</button>
                    </form>
                @endforeach
            </div>
        </x-adm.card>
    </div>

</x-layouts.admin>
