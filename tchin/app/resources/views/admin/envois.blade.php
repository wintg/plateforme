@php
    use App\Models\Envoi;

    $fmt      = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $nomsPays = collect(config('operators.countries'))->pluck('name', 'code');
    $nomMoyen = collect(config('operators.methods'))->flatten(1)->pluck('name', 'code');

    /* La couleur dit l'urgence : rouge = de l'argent bloqué chez nous. */
    $tons = [
        Envoi::EN_ATTENTE   => 'muted',
        Envoi::PAYE         => 'amber',
        Envoi::VERSE        => 'amber',
        Envoi::TERMINE      => 'green',
        Envoi::ECHOUE       => 'muted',
        Envoi::A_REMBOURSER => 'red',
        Envoi::REMBOURSE    => 'green',
    ];
@endphp
<x-layouts.admin title="Envois d'argent">
    <x-adm.head title="Envois d’argent"
                sub="Transferts publics d’un mobile money vers un autre"
                icon="M4 12h16m0 0-5-5m5 5-5 5">
        <x-slot:actions>
            <a href="{{ route('admin.envois.export', request()->query()) }}"
               class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Exporter la sélection
            </a>
        </x-slot:actions>
    </x-adm.head>

    @if (session('ok'))
        <div class="mb-5 rounded-2xl border border-green-200 bg-green-50 px-5 py-3.5 text-sm text-green-800">{{ session('ok') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm text-red-700">
            @foreach ($errors->all() as $e)<p class="m-0">{{ $e }}</p>@endforeach
        </div>
    @endif

    {{-- ===== CHIFFRES ===== --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <x-adm.stat label="Envois" :value="$fmt($stats['total'])" />
        <x-adm.stat label="Volume abouti" :value="$fmt($stats['volume']).' F'" sub="versé ou en cours de versement" />
        <x-adm.stat label="Frais encaissés" :value="$fmt($stats['frais']).' F'" tone="brand" />
        <x-adm.stat label="En cours" :value="$fmt($stats['en_cours'])" tone="amber" />
        <x-adm.stat label="À rembourser" :value="$fmt($stats['a_rembourser'])"
                    :tone="$stats['a_rembourser'] > 0 ? 'red' : 'ink'"
                    sub="encaissé sans avoir pu verser" />
    </div>

    @if ($stats['a_rembourser'] > 0)
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            <strong>{{ $stats['a_rembourser'] }} envoi(s) encaissé(s) sans versement.</strong>
            L’argent est chez nous et quelqu’un l’attend : relancez le versement, ou remboursez et marquez-le.
        </div>
    @endif

    {{-- ===== PÉRIODE ===== --}}
    {{-- Mêmes bornes que le tableau de bord : les deux écrans doivent donner
         le même chiffre pour la même période, sinon on doute des deux. --}}
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <span class="text-xs text-ink/45">Période</span>
        @foreach ($periodes as $cle => $libelle)
            <a href="{{ route('admin.envois', array_merge(request()->except('page'), ['periode' => $cle])) }}"
               class="rounded-full border px-3.5 py-1.5 text-xs transition-colors {{ $periode === $cle ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white hover:border-brand-500' }}">
                {{ $libelle }}
            </a>
        @endforeach
    </div>

    {{-- ===== FILTRES ===== --}}
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="hidden" name="periode" value="{{ $periode }}">
        <input type="search" name="q" value="{{ $q }}" placeholder="Référence ou numéro"
               class="min-w-0 flex-1 rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none sm:max-w-xs">
        <a href="{{ route('admin.envois', ['periode' => $periode]) }}"
           class="rounded-full border px-3.5 py-2 text-xs transition-colors {{ $statut === '' ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white hover:border-brand-500' }}">
            Tous
        </a>
        @foreach (Envoi::LIBELLES as $cle => $libelle)
            <a href="{{ route('admin.envois', ['statut' => $cle, 'q' => $q ?: null, 'periode' => $periode]) }}"
               class="rounded-full border px-3.5 py-2 text-xs transition-colors {{ $statut === $cle ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white hover:border-brand-500' }}">
                {{ $libelle }}
                <span class="ml-1 opacity-50">{{ $compteurs[$cle] ?? 0 }}</span>
            </a>
        @endforeach
    </form>

    {{-- ===== LISTE ===== --}}
    @if ($liste->isEmpty())
        <x-adm.empty title="Aucun envoi" sub="Rien ne correspond à ce filtre." />
    @else
        <x-adm.card flush>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-ink/10 text-left text-xs text-ink/45">
                        <tr>
                            <th class="px-5 py-3 font-normal">Référence</th>
                            <th class="px-5 py-3 font-normal">De</th>
                            <th class="px-5 py-3 font-normal">Vers</th>
                            <th class="px-5 py-3 text-right font-normal">Envoyé</th>
                            <th class="px-5 py-3 text-right font-normal">Frais</th>
                            <th class="px-5 py-3 text-right font-normal">Reçu</th>
                            <th class="px-5 py-3 font-normal">État</th>
                            <th class="px-5 py-3 font-normal"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/[0.07]">
                        @foreach ($liste as $e)
                            <tr class="{{ $e->status === Envoi::A_REMBOURSER ? 'bg-red-50/40' : '' }}">
                                <td class="px-5 py-3.5 align-top">
                                    <a href="{{ route('admin.envois.show', $e) }}"
                                       class="whitespace-nowrap underline-offset-4 transition-colors hover:text-brand-500 hover:underline">{{ $e->reference }}</a>
                                    <p class="text-xs text-ink/45">{{ $e->created_at?->format('d/m/Y H:i') }}</p>
                                </td>
                                <td class="px-5 py-3.5 align-top">
                                    <p class="whitespace-nowrap">{{ $nomMoyen[$e->from_method] ?? $e->from_method }}</p>
                                    <p class="text-xs text-ink/45">{{ $nomsPays[$e->from_country] ?? $e->from_country }} · {{ $e->from_phone }}</p>
                                </td>
                                <td class="px-5 py-3.5 align-top">
                                    <p class="whitespace-nowrap">{{ $nomMoyen[$e->to_method] ?? $e->to_method }}</p>
                                    <p class="text-xs text-ink/45">{{ $nomsPays[$e->to_country] ?? $e->to_country }} · {{ $e->to_phone }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right align-top">{{ $fmt($e->amount) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right align-top text-ink/50">{{ $fmt($e->fee) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right align-top text-brand-500">{{ $fmt($e->net) }}</td>
                                <td class="px-5 py-3.5 align-top">
                                    <x-adm.badge :tone="$tons[$e->status] ?? 'muted'">{{ $e->libelle() }}</x-adm.badge>
                                    @if ($e->motif)
                                        <p class="mt-1 max-w-[16rem] text-xs leading-relaxed text-ink/45">{{ \Illuminate\Support\Str::limit($e->motif, 90) }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 align-top">
                                    @if ($e->status !== Envoi::A_REMBOURSER)
                                        <a href="{{ route('admin.envois.show', $e) }}"
                                           class="whitespace-nowrap rounded-full border border-ink/15 bg-white px-3.5 py-1.5 text-xs transition-colors hover:border-brand-500">
                                            Détail
                                        </a>
                                    @endif
                                    @if ($e->status === Envoi::A_REMBOURSER)
                                        <div class="flex flex-col gap-1.5">
                                            <form method="POST" action="{{ route('admin.envois.relancer', $e) }}">
                                                @csrf
                                                <button class="whitespace-nowrap rounded-full bg-ink px-3.5 py-1.5 text-xs text-brand-50 transition-colors hover:bg-brand-500">
                                                    Relancer le versement
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.envois.rembourser', $e) }}"
                                                  onsubmit="return confirm('Confirmer que {{ $e->reference }} a bien été remboursé ?')">
                                                @csrf
                                                <button class="whitespace-nowrap rounded-full border border-ink/15 bg-white px-3.5 py-1.5 text-xs transition-colors hover:border-brand-500">
                                                    Marquer remboursé
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-adm.card>

        <div class="mt-5">{{ $liste->links() }}</div>
    @endif
</x-layouts.admin>
