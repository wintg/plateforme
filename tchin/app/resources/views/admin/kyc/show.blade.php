@php
    $badge = fn ($s) => [
        'pending'  => ['En attente', 'bg-amber-100 text-amber-700'],
        'approved' => ['Approuvée', 'bg-green-100 text-green-700'],
        'rejected' => ['Refusée', 'bg-red-100 text-red-700'],
    ][$s] ?? ['—', 'bg-ink/5 text-ink/50'];
    [$lbl, $cls] = $badge($kyc->status);
    $u = $kyc->user;
    $decided = $kyc->status !== 'pending';
    $reviewer = $kyc->reviewed_by ? \App\Models\Admin::find($kyc->reviewed_by) : null;
    $nouveau = (bool) $kyc->nom;   // dossier de la vérification refaite (onglet KYC du profil)
    $age = $kyc->date_naissance?->age;
    // [type route, libellé, champ modèle] — la vignette n'est rendue que si le fichier existe.
    $imgs = array_filter([
        ['recto', 'Recto', $kyc->doc_recto],
        ($kyc->doc_verso || $kyc->doc_type === 'cni') ? ['verso', 'Verso', $kyc->doc_verso] : null,
        ['selfie', 'Selfie', $kyc->selfie],
        $kyc->selfie_doc ? ['selfie_doc', 'Selfie + document', $kyc->selfie_doc] : null,
        $kyc->doc_entreprise ? ['entreprise', 'Document entreprise', $kyc->doc_entreprise] : null,
    ]);
    $rapport = $kyc->auto_rapport;
    $pastilleEtat = [
        'ok'     => ['bg-green-100 text-green-700', 'OK'],
        'alerte' => ['bg-amber-100 text-amber-700', 'À voir'],
        'echec'  => ['bg-red-100 text-red-700', 'Échec'],
        'ignore' => ['bg-ink/5 text-ink/45', '—'],
    ];
    $decisionAuto = [
        'approuver' => ['Approuver', 'bg-green-600 text-white'],
        'refuser'   => ['Refuser', 'bg-red-600 text-white'],
        'manuel'    => ['À l’équipe', 'bg-amber-500 text-white'],
    ];
@endphp
<x-layouts.admin title="Vérification">
    <div class="max-w-3xl" x-data="{ editing: {{ $decided ? 'false' : 'true' }}, rejecting: false }">
        <a href="{{ route('admin.kyc') }}" class="text-sm text-ink/55 hover:text-ink">← Toutes les demandes</a>

        <div class="mt-3 flex items-center justify-between gap-3">
            <h1 class="truncate text-2xl tracking-tight">{{ $nouveau ? $kyc->prenom.' '.$kyc->nom : ($u?->business_name ?: ($u?->email ?? 'Utilisateur')) }}</h1>
            <span class="shrink-0 rounded-full px-3 py-1 text-xs {{ $cls }}">{{ $lbl }}</span>
        </div>

        {{-- Ce que le marchand a déclaré --}}
        <div class="mt-5 grid gap-3 rounded-4xl border border-ink/10 bg-white p-6 text-sm shadow-soft sm:grid-cols-2">
            @if ($nouveau)
                <div><span class="text-ink/50">Nom, prénom</span><br>{{ $kyc->nom }} {{ $kyc->prenom }}</div>
                <div><span class="text-ink/50">Date de naissance</span><br>{{ $kyc->date_naissance?->format('d/m/Y') }} @if ($age !== null)<span class="text-ink/45">· {{ $age }} ans</span>@endif</div>
                <div><span class="text-ink/50">Entreprise</span><br>{{ $kyc->entreprise }}</div>
                <div><span class="text-ink/50">Type de compte</span><br>{{ \App\Support\Kyc::COMPTES[$kyc->role][0] ?? ucfirst($kyc->role) }}</div>
                <div><span class="text-ink/50">Pièce</span><br>{{ $docLabels[$kyc->doc_type] ?? $kyc->doc_type }}</div>
                <div><span class="text-ink/50">Numéro de la pièce</span><br><span class="font-mono">{{ $kyc->doc_numero }}</span></div>
                <div><span class="text-ink/50">Expire le</span><br>{{ $kyc->doc_expiration?->format('d/m/Y') ?? '—' }}</div>
                <div><span class="text-ink/50">Vivacité (selfie)</span><br>{{ $kyc->vivacite && $kyc->vivacite !== 'non' ? str_replace(['gauche', 'droite', 'bouche', ','], ['tête à gauche', 'tête à droite', 'bouche ouverte', ', '], $kyc->vivacite) : 'non contrôlée' }}</div>
            @else
                <div><span class="text-ink/50">Entreprise</span><br>{{ $u?->business_name ?: '—' }}</div>
                <div><span class="text-ink/50">Rôle</span><br>{{ ucfirst($kyc->role) }}</div>
                <div><span class="text-ink/50">Document</span><br>{{ $docLabels[$kyc->doc_type] ?? $kyc->doc_type }}</div>
            @endif
            <div><span class="text-ink/50">Email</span><br>{{ $u?->email }}</div>
            <div>
                <span class="text-ink/50">Compte marchand</span><br>
                @if ($u)<a href="{{ route('admin.merchants.show', $u->id) }}" class="text-brand-500 hover:underline">Voir la fiche →</a>@else—@endif
            </div>
            <div><span class="text-ink/50">Soumis le</span><br>{{ $kyc->created_at->format('d/m/Y H:i') }}</div>
        </div>

        {{-- La vérification automatique --}}
        <div class="mt-4 rounded-4xl border border-ink/10 bg-white p-6 text-sm shadow-soft">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base">Vérification automatique</h2>
                @if ($kyc->auto_decision && isset($decisionAuto[$kyc->auto_decision]))
                    <span class="rounded-full px-3 py-1 text-xs {{ $decisionAuto[$kyc->auto_decision][1] }}">
                        Proposition : {{ $decisionAuto[$kyc->auto_decision][0] }}@if (isset($rapport['score'])) · score {{ $rapport['score'] }}/100 @endif
                    </span>
                @endif
            </div>

            @if (! $rapport)
                <p class="mt-2 text-ink/50">{{ $kyc->status === 'pending' ? 'Pas encore passé : l’automate vérifie les dossiers en attente chaque minute.' : 'Ce dossier n’est pas passé par l’automate.' }}</p>
            @elseif (isset($rapport['erreur']))
                <p class="mt-2 text-red-600">Vérification impossible : {{ $rapport['erreur'] }}</p>
            @else
                @if ($rapport['motif'] ?? null)<p class="mt-2 text-ink/60">{{ ucfirst($rapport['motif']) }}.</p>@endif
                <ul class="mt-3 divide-y divide-ink/[0.07]">
                    @foreach ($rapport['controles'] ?? [] as $c)
                        @php [$pc, $pl] = $pastilleEtat[$c['etat']] ?? $pastilleEtat['ignore']; @endphp
                        <li class="flex items-center gap-3 py-2">
                            <span class="w-16 shrink-0 rounded-full px-2 py-0.5 text-center text-[11px] {{ $pc }}">{{ $pl }}</span>
                            <span class="min-w-0 flex-1">{{ $c['libelle'] }}</span>
                            <span class="max-w-[45%] shrink-0 truncate text-right text-xs text-ink/45" title="{{ $c['detail'] }}">{{ $c['detail'] }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-[11px] text-ink/40">Passé le {{ $kyc->auto_verifie_le?->format('d/m/Y à H:i') }}.</p>
            @endif
        </div>

        {{-- Décision (si déjà tranchée) --}}
        @if ($decided)
            <div class="mt-4 rounded-2xl border border-ink/10 bg-white p-5 text-sm shadow-soft">
                <div class="flex items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-xs {{ $cls }}">{{ $lbl }}</span>
                    <span class="text-ink/60">
                        @if ($kyc->decide_par === 'auto')
                            par <b class="text-ink/80">la vérification automatique</b>
                        @else
                            par <b class="text-ink/80">{{ $reviewer?->username ?? ('admin #'.$kyc->reviewed_by) }}</b>
                        @endif
                        @if ($kyc->reviewed_at) · {{ $kyc->reviewed_at->format('d/m/Y H:i') }} @endif
                    </span>
                </div>
                @if ($kyc->review_note)<p class="mt-2 text-ink/70">Motif : {{ $kyc->review_note }}</p>@endif
            </div>
        @endif

        <h2 class="mt-6 text-sm text-ink/60">Documents (cliquer pour agrandir)</h2>
        <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($imgs as [$type, $label, $has])
                @if (! $has)
                    <div class="grid aspect-square w-full place-items-center rounded-2xl border border-dashed border-ink/15 bg-brand-50/50 text-center text-[11px] text-ink/40">{{ $label }}<br>absent</div>
                @elseif (str_ends_with(strtolower($has), '.pdf'))
                    <a href="{{ route('admin.kyc.file', [$kyc, $type]) }}" target="_blank" rel="noopener"
                       class="grid aspect-square w-full place-items-center rounded-2xl border border-ink/10 bg-brand-50 text-center text-xs text-ink/60 hover:border-brand-300">
                        <span>PDF<br>{{ $label }}<br><span class="text-brand-500">Ouvrir →</span></span>
                    </a>
                @else
                    <a href="{{ route('admin.kyc.file', [$kyc, $type]) }}" target="_blank" rel="noopener" class="block">
                        <img src="{{ route('admin.kyc.file', [$kyc, $type]) }}" alt="{{ $label }}" loading="lazy" class="aspect-square w-full rounded-2xl border border-ink/10 bg-brand-50 object-cover">
                        <p class="mt-1 text-center text-xs text-ink/55">{{ $label }}</p>
                    </a>
                @endif
            @endforeach
        </div>

        {{-- Actions --}}
        <div class="mt-6">
            @if ($decided)
                <button type="button" x-show="! editing" x-on:click="editing = true" class="rounded-full border border-ink/15 bg-white px-5 py-2.5 text-sm text-ink/70 hover:bg-brand-50">Modifier la décision</button>
            @endif
            <div x-show="editing" @if ($decided) x-cloak @endif>
                <div class="flex gap-3">
                    <form method="POST" action="{{ route('admin.kyc.approve', $kyc) }}" class="flex-1">
                        @csrf
                        <button class="w-full rounded-full bg-green-600 px-6 py-3 text-sm text-white transition hover:brightness-110">Approuver</button>
                    </form>
                    <button type="button" x-on:click="rejecting = ! rejecting" class="flex-1 rounded-full bg-red-600 px-6 py-3 text-sm text-white transition hover:brightness-110">Rejeter…</button>
                </div>
                <form method="POST" action="{{ route('admin.kyc.reject', $kyc) }}" x-show="rejecting" x-cloak class="mt-3 space-y-2 rounded-2xl border border-ink/10 bg-white p-4">
                    @csrf
                    <label class="text-xs text-ink/55">Motif du rejet (communiqué au marchand)</label>
                    <input name="reason" maxlength="200" value="{{ $kyc->auto_decision === 'refuser' ? ucfirst($rapport['motif'] ?? '') : '' }}" placeholder="Ex. Document illisible, selfie non conforme…" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500">
                    <button class="w-full rounded-full bg-red-600 px-6 py-3 text-sm text-white transition hover:brightness-110">Confirmer le rejet</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
