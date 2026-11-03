<x-layouts.admin title="IA">
    @php
        $f = fn ($n) => number_format((float) $n, 0, ',', ' ');
        $mcp = $parSource['mcp'] ?? null;
        $letou = $parSource['letou'] ?? null;
    @endphp
    <div class="mx-auto max-w-4xl pb-24">
        <x-adm.head title="IA"
                    :sub="'Serveur MCP et Letou : traces, garde-fous, évaluations, routeur'"
                    icon="M9 3h6M12 3v3M5 9a7 7 0 0 1 14 0v4a7 7 0 0 1-14 0zM9 12h.01M15 12h.01M9.5 16a3.5 3.5 0 0 0 5 0" />

        <div class="mt-6 flex flex-wrap gap-2 text-sm">
            @foreach ([1 => '24 heures', 7 => '7 jours', 30 => '30 jours'] as $j => $l)
                <a href="?jours={{ $j }}" @class(['rounded-full px-4 py-2', 'bg-ink text-brand-50' => $jours === $j, 'border border-ink/15 bg-white' => $jours !== $j])>{{ $l }}</a>
            @endforeach
        </div>

        {{-- ---------- Les chiffres ---------- --}}
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                ['Appels MCP', $f($mcp->n ?? 0), ($mcp ? $f($mcp->erreurs) : 0).' erreur(s) · '.($mcp ? $f($mcp->refus) : 0).' refus'],
                ['Réponses de Letou', $f($letou->n ?? 0), ($letou ? $f($letou->caches) : 0).' depuis le cache'],
                ['Latence (p95)', $f($p95).' ms', 'moyenne MCP '.$f($mcp->moyenne ?? 0).' ms'],
                ['Garde-fous', $f(($mcp->garde ?? 0) + ($letou->garde ?? 0)), 'textes masqués (consignes cachées)'],
            ] as [$t, $v, $s])
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                    <p class="text-xs text-ink/50">{{ $t }}</p>
                    <p class="mt-1 text-2xl">{{ $v }}</p>
                    <p class="mt-1 text-xs text-ink/50">{{ $s }}</p>
                </div>
            @endforeach
        </div>
        @if ($letou)
            <p class="mt-3 text-xs text-ink/50">Letou : {{ $f($letou->je) }} jetons lus, {{ $f($letou->js) }} jetons écrits.</p>
        @endif

        {{-- ---------- Par outil ---------- --}}
        <div class="mt-6 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <p class="text-sm">Par outil</p>
            <table class="mt-3 w-full text-sm">
                <thead class="text-left text-xs text-ink/50"><tr><th class="py-1">Source</th><th>Outil ou modèle</th><th class="text-right">Appels</th><th class="text-right">Erreurs</th><th class="text-right">Cache</th><th class="text-right">Moyenne</th><th class="text-right">Pire</th></tr></thead>
                <tbody>
                    @forelse ($outils as $o)
                        <tr class="border-t border-ink/5"><td class="py-1.5">{{ $o->source }}</td><td>{{ $o->quoi }}</td><td class="text-right">{{ $f($o->n) }}</td><td class="text-right">{{ $f($o->erreurs) }}</td><td class="text-right">{{ $f($o->caches) }}</td><td class="text-right">{{ $f($o->moyenne) }} ms</td><td class="text-right">{{ $f($o->pire) }} ms</td></tr>
                    @empty
                        <tr><td colspan="7" class="py-3 text-ink/45">Aucun appel sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ---------- Les dernières erreurs ---------- --}}
        @if ($erreurs->isNotEmpty())
            <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-sm">Dernières erreurs et refus</p>
                <ul class="mt-3 space-y-1 text-xs text-ink/70">
                    @foreach ($erreurs as $e)
                        <li>{{ \Illuminate\Support\Carbon::parse($e->created_at)->fuseau()->format('d/m H:i') }} · {{ $e->source }} · {{ $e->quoi }} · {{ $e->statut }} · compte {{ $e->user_id ?? '-' }} · trace {{ $e->trace }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ---------- Les évaluations ---------- --}}
        <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <div class="flex items-center justify-between gap-4">
                <p class="text-sm">Évaluations {{ $lot ? '· lot '.$lot : '' }}</p>
                <form method="POST" action="{{ route('admin.ia.evaluer') }}">@csrf<button class="rounded-full bg-ink px-4 py-2 text-xs text-brand-50 hover:bg-brand-500">Lancer maintenant</button></form>
            </div>
            <p class="mt-1 text-xs text-ink/50">Chaque jour à 6 h. Les vraies questions à Letou (payantes) : <code>php artisan tchin:evals-ia --letou</code>.</p>
            <ul class="mt-3 space-y-1 text-sm">
                @forelse ($evals as $e)
                    <li class="flex gap-2"><span @class(['text-green-700' => $e->ok, 'text-red-600' => ! $e->ok])>{{ $e->ok ? '✓' : '✗' }}</span><span><b class="font-normal">{{ $e->suite }}</b> · {{ $e->cas }} <span class="text-xs text-ink/45">{{ \Illuminate\Support\Str::limit($e->detail, 140) }}</span></span></li>
                @empty
                    <li class="text-ink/45">Pas encore d’évaluation.</li>
                @endforelse
            </ul>
        </div>

        {{-- ---------- Le routeur et le cache de Letou ---------- --}}
        <form method="POST" action="{{ route('admin.ia.reglages') }}" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            @csrf
            <p class="text-sm">Routeur de Letou</p>
            <p class="mt-0.5 text-xs text-ink/50">Les questions simples vont au petit modèle (rapide), les difficiles (analyse, calcul, code, droit, pièces jointes) au grand, avec plus de réflexion.
                @if ($difficileKo) <span class="text-red-600">Le grand modèle a refusé récemment : Letou utilise le petit pendant une heure.</span> @endif</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <label class="text-xs text-ink/60">Questions simples<input name="simple" value="{{ old('simple', $simple) }}" class="mt-1 w-full rounded-full border border-ink/15 px-4 py-2.5 font-mono text-sm outline-none focus:border-brand-500"></label>
                <label class="text-xs text-ink/60">Questions difficiles<input name="difficile" value="{{ old('difficile', $difficile) }}" class="mt-1 w-full rounded-full border border-ink/15 px-4 py-2.5 font-mono text-sm outline-none focus:border-brand-500"></label>
            </div>
            @error('simple')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            @error('difficile')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            @if ($niveaux->isNotEmpty())
                <p class="mt-3 text-xs text-ink/50">Sur la période : @foreach ($niveaux as $n){{ $n->niveau ?? 'cache' }} ({{ $n->modele ?? '-' }}) {{ $f($n->n) }} fois, {{ $f($n->moyenne) }} ms en moyenne{{ $loop->last ? '' : ' · ' }}@endforeach</p>
            @endif
            <label class="mt-4 flex cursor-pointer items-center justify-between gap-4">
                <span class="min-w-0"><span class="block text-sm">Cache des questions qui reviennent</span><span class="mt-0.5 block text-xs text-ink/50">Une question générale déjà posée reçoit la réponse déjà faite (24 h), seulement si elle n’a lu aucun compte et ne contient rien de personnel.</span></span>
                <input type="hidden" name="cache" value="0">
                <input type="checkbox" name="cache" value="1" class="peer sr-only" @checked($cache)>
                <span aria-hidden="true" class="relative h-7 w-12 shrink-0 rounded-full bg-ink/15 transition-colors after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-soft after:transition-transform peer-checked:bg-brand-500 peer-checked:after:translate-x-5"></span>
            </label>
            <button class="mt-4 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
        </form>
    </div>
</x-layouts.admin>
