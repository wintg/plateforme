@php
    // Une adresse vide fait disparaître son icône. La règle vit dans
    // App\Support\Reseaux, partagée avec la page Contact.
    $reseaux = \App\Support\Reseaux::actifs();

    $wintg = (array) config('tchin.wintg', []);

    // [libellé, adresse, externe]
    $liens = [
        ['Documentation', config('tchin.docs_url', 'https://doc.wintg.group'), true],
        ['Contact',       route('contact'),                                  false],
        ['Légales',       route('legal'),                                    false],
        ['Statuts',       $wintg['statut'] ?? null,                          true],
        ['Event',         $wintg['event'] ?? null,                           true],
        ['Job',           $wintg['job'] ?? null,                             true],
    ];
    $liens = array_values(array_filter($liens, fn ($l) => filled($l[1])));
@endphp

{{-- L'écart du bas suit celui des côtés : la carte est détachée des bords,
     mais du même nombre de pixels partout, sinon elle paraît mal posée. --}}
<footer class="mx-auto w-[92%] shrink-0 pb-4 sm:pb-6 lg:pb-10">
    <div class="rounded-4xl bg-ink p-6 text-brand-50 sm:p-9">

        <div class="grid gap-9 lg:grid-cols-[minmax(0,1fr)_auto] lg:gap-16">

            {{-- ---------- La marque ---------- --}}
            <div class="max-w-sm">
                <x-brand.logo variant="light" />

                <p class="mt-5 text-lg leading-snug text-brand-500">L’évolution africaine entre nos mains.</p>

                @if ($reseaux->isNotEmpty())
                    <div class="mt-6 flex flex-wrap gap-2">
                        @foreach ($reseaux as $reseau)
                            <a href="{{ $reseau['url'] }}" target="_blank" rel="noopener"
                               aria-label="{{ $reseau['nom'] }}" title="{{ $reseau['nom'] }}"
                               class="grid h-10 w-10 place-items-center rounded-full border border-white/10 bg-white/[.06] text-brand-50/70 transition-colors hover:border-brand-300/50 hover:bg-brand-500 hover:text-white">
                                <svg viewBox="0 0 24 24" fill="currentColor" class="h-[1.0909rem] w-[1.0909rem]" aria-hidden="true"><path d="{{ $reseau['path'] }}"/></svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ---------- Les liens ---------- --}}
            <nav class="grid grid-cols-2 gap-x-10 gap-y-3 text-sm sm:gap-x-16" aria-label="Liens du pied de page">
                @foreach ($liens as [$libelle, $url, $externe])
                    <a href="{{ $url }}" @if ($externe) target="_blank" rel="noopener" @endif
                       class="inline-flex items-center gap-1.5 text-brand-50/55 transition-colors hover:text-brand-300">
                        {{ $libelle }}
                        @if ($externe)
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3 w-3 shrink-0 text-brand-50/25" aria-hidden="true"><path d="M7 17 17 7m0 0h-7m7 0v7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- ---------- Le bas de page ---------- --}}
        <div class="mt-9 flex flex-col gap-4 border-t border-white/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
            <span class="text-sm text-brand-50/40">© {{ date('Y') }} {{ config('tchin.name') }} — Tous droits réservés.</span>

            {{-- Tchin fait partie du groupe : la pastille le dit et y renvoie. --}}
            @if (! empty($wintg['url']))
                <a href="{{ $wintg['url'] }}" target="_blank" rel="noopener"
                   class="group inline-flex items-center justify-center gap-3 rounded-full border border-white/10 bg-white/[.06] py-2 pl-5 pr-5 transition-colors hover:border-brand-300/50 hover:bg-white/10">
                    <span class="text-sm text-brand-50/50 transition-colors group-hover:text-brand-50/80">Propulsé par</span>
                    <img src="{{ asset('images/wintg.png') }}" alt="{{ $wintg['name'] ?? 'WINTG' }}" class="h-5 w-auto" loading="lazy">
                </a>
            @endif
        </div>
    </div>
</footer>
