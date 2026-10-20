<x-layouts.admin title="Réseaux sociaux">
    <div class="mx-auto max-w-2xl pb-24">
        <x-adm.head title="Réseaux sociaux"
                    :sub="'Les adresses citées en pied de page du site public'"
                    icon="M18 8a3 3 0 1 0-2.83-4H15a3 3 0 0 0 .17 1L8.83 8.5A3 3 0 1 0 9 15.5l6.17 3.5a3 3 0 1 0 .83-1.75L9.83 13.8a3 3 0 0 0 0-3.6L16 6.7A3 3 0 0 0 18 8z" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                Une adresse laissée <b>vide</b> fait disparaître son icône du pied de page.
                C’est la façon de retirer un réseau — mieux vaut quatre logos qui mènent
                quelque part que cinq dont un tombe dans le vide.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.social.update') }}" class="mt-4 space-y-3">
            @csrf

            @foreach ($reseaux as $r)
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                    <label class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                            <svg viewBox="0 0 24 24" fill="currentColor" class="h-[18px] w-[18px]" aria-hidden="true"><path d="{{ $r['path'] }}"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm">{{ $r['nom'] }}</span>
                            <input type="url" name="{{ $r['cle'] }}" value="{{ old($r['cle'], $r['url']) }}"
                                   placeholder="https://…" autocomplete="off" spellcheck="false"
                                   class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                        </span>
                    </label>
                    @error($r['cle'])<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
        </form>

        {{-- Les sites du groupe ne changent pas au gré des campagnes : ils
             restent dans la configuration, et sont rappelés ici pour qu'on
             sache où ils pointent sans ouvrir le code. --}}
        <div class="mt-8 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Sites du groupe, en pied de page</p>
            <p class="mt-1.5 text-xs text-ink/50">Fixes, définis dans la configuration. Dites-le si vous voulez les rendre modifiables ici.</p>
            <dl class="mt-3 space-y-2 text-sm">
                @foreach ([['Propulsé par', $wintg['url'] ?? null], ['Statuts', $wintg['statut'] ?? null], ['Event', $wintg['event'] ?? null], ['Job', $wintg['job'] ?? null]] as [$nom, $url])
                    @if ($url)
                        <div class="flex items-center justify-between gap-3 border-b border-ink/[.07] pb-2 last:border-0 last:pb-0">
                            <dt class="text-ink/60">{{ $nom }}</dt>
                            <dd class="min-w-0 truncate"><a href="{{ $url }}" target="_blank" rel="noopener" class="text-brand-500 hover:underline">{{ $url }}</a></dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>
    </div>
</x-layouts.admin>
