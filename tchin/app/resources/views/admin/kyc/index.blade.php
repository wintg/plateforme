@php
    $badge = fn ($s) => [
        'pending'  => ['En attente', 'bg-amber-100 text-amber-700'],
        'approved' => ['Approuvée', 'bg-green-100 text-green-700'],
        'rejected' => ['Refusée', 'bg-red-100 text-red-700'],
    ][$s] ?? ['—', 'bg-ink/5 text-ink/50'];
    $tabs = [null => 'Toutes', 'pending' => 'En attente', 'approved' => 'Approuvées', 'rejected' => 'Refusées'];
@endphp
<x-layouts.admin title="Vérifications">
    <div class="max-w-3xl">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h1 class="text-2xl tracking-tight">Vérifications d'identité</h1>
            <span class="text-sm text-ink/50">{{ $subs->total() }} demande(s)</span>
        </div>

        @if (session('ok'))
            <p class="mt-4 rounded-2xl bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('ok') }}</p>
        @endif

        {{-- La vérification automatique (scripts/kyc/verifier.py) --}}
        <form method="POST" action="{{ route('admin.kyc.auto') }}" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm">Vérification automatique</p>
                <span @class(['rounded-full px-2.5 py-0.5 text-[11px]', 'bg-green-100 text-green-700' => $moteur, 'bg-ink/5 text-ink/50' => ! $moteur])>{{ $moteur ? 'Moteur installé' : 'Moteur pas encore installé' }}</span>
            </div>
            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                @foreach (['automatique' => ['Automatique', 'Chaque dossier est approuvé ou refusé en quelques secondes, avec la raison.'], 'conseil' => ['Conseil', 'Le rapport s’affiche, l’équipe tranche.'], 'desactivee' => ['Désactivée', 'Aucun dossier n’est analysé.']] as $cle => [$titreMode, $detailMode])
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-2xl border border-ink/10 px-3.5 py-3 transition-colors has-[:checked]:border-brand-500 has-[:checked]:ring-1 has-[:checked]:ring-brand-500">
                        <input type="radio" name="mode" value="{{ $cle }}" @checked($mode === $cle) onchange="this.form.submit()" class="mt-1 shrink-0 accent-brand-500">
                        <span class="min-w-0">
                            <span class="block text-sm">{{ $titreMode }}</span>
                            <span class="block text-xs text-ink/45">{{ $detailMode }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </form>

        {{-- Filtres --}}
        <div class="no-scrollbar mt-4 flex gap-2 overflow-x-auto">
            @foreach ($tabs as $val => $lbl)
                <a href="{{ route('admin.kyc', array_filter(['filter' => $val])) }}"
                   class="shrink-0 rounded-full px-4 py-1.5 text-sm transition-colors {{ (string) $filter === (string) $val ? 'bg-ink text-brand-50' : 'border border-ink/15 bg-white text-ink/65 hover:bg-brand-50' }}">{{ $lbl }}</a>
            @endforeach
        </div>

        <div class="mt-6 space-y-3">
            @forelse ($subs as $s)
                @php [$lbl, $cls] = $badge($s->status); @endphp
                <a href="{{ route('admin.kyc.show', $s) }}" class="flex items-center justify-between gap-3 rounded-[1.5rem] border border-ink/10 bg-white p-5 transition-colors hover:border-brand-300">
                    <div class="min-w-0">
                        <p class="truncate text-base">{{ $s->nom ? $s->prenom.' '.$s->nom.' · '.$s->entreprise : ($s->user?->business_name ?: ($s->user?->email ?? 'Utilisateur')) }}</p>
                        <p class="mt-0.5 truncate text-xs text-ink/55">
                            {{ \App\Support\Kyc::COMPTES[$s->role][0] ?? ucfirst($s->role) }} · {{ $docLabels[$s->doc_type] ?? $s->doc_type }} · {{ $s->created_at->format('d/m/Y H:i') }}
                            @if ($s->auto_decision) · <span class="text-ink/70">auto : {{ ['approuver' => 'approuver', 'refuser' => 'refuser', 'manuel' => 'à l’équipe'][$s->auto_decision] ?? $s->auto_decision }}</span>@endif
                            @if ($s->decide_par === 'auto') · <span class="text-ink/70">tranché par l’automate</span>@endif
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-xs {{ $cls }}">{{ $lbl }}</span>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                    {{ $filter ? 'Aucune demande pour ce filtre.' : 'Aucune demande pour le moment.' }}
                    @if ($filter)<a href="{{ route('admin.kyc') }}" class="ml-1 text-brand-500 hover:underline">Réinitialiser</a>@endif
                </div>
            @endforelse
        </div>

        @if ($subs->hasPages())<div class="mt-5">{{ $subs->onEachSide(1)->links() }}</div>@endif
    </div>
</x-layouts.admin>
