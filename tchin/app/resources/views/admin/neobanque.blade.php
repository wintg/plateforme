<x-layouts.admin title="Néobanque">
    <div class="mx-auto max-w-2xl pb-24">
        <x-adm.head title="Néobanque"
                    :sub="'La banque (le coffre) : la proposer ou non'"
                    icon="M3 10h18M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18M12 3l9 5H3z" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                <b>Désactivée</b>, le coffre n’apparaît nulle part sur le site, et seuls les testeurs ci-dessous entrent dans la banque.
                <b>Activée</b>, la banque s’ouvre à tous les marchands et le coffre est présenté sur la page Tarifs (dépôt et retrait par Mobile Money, aux frais des paiements).
                L’épargne et le prêt ont été retirés le 20 oct. 2026.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.neobanque.update') }}" class="mt-4 space-y-3">
            @csrf

            {{-- ---------- L'interrupteur ---------- --}}
            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <span class="min-w-0">
                    <span class="block text-sm">Néobanque activée</span>
                    <span class="mt-0.5 block text-xs text-ink/50">
                        {{ $active ? 'Proposée en ce moment à tous les marchands.' : 'Désactivée : rien n’est proposé sur le site.' }}
                    </span>
                </span>

                {{-- Le champ caché envoie « 0 » quand la case est décochée : sans
                     lui, une case décochée n'envoie rien du tout. --}}
                <input type="hidden" name="active" value="0">
                <input type="checkbox" name="active" value="1" class="peer sr-only" @checked(old('active', $active))>
                <span aria-hidden="true"
                      class="relative h-7 w-12 shrink-0 rounded-full bg-ink/15 transition-colors after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-soft after:transition-transform peer-checked:bg-brand-500 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/40"></span>
            </label>

            {{-- L'épargne et le prêt sont retirés (20 oct. 2026) : leurs taux restent enregistrés tels quels. --}}
            <input type="hidden" name="epargne" value="{{ $epargne }}">
            <input type="hidden" name="pret" value="{{ $pret }}">

            {{-- ---------- Les testeurs ---------- --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-sm">Testeurs</p>
                <p class="mt-0.5 text-xs text-ink/50">
                    Ils entrent dans la banque même quand elle est désactivée. La liste se modifie dans la configuration (<code>tchin.bank_testers</code>).
                </p>
                <ul class="mt-3 space-y-1 text-sm">
                    @forelse ($testeurs as $email)
                        <li>{{ $email }}</li>
                    @empty
                        <li class="text-ink/45">Aucun testeur.</li>
                    @endforelse
                </ul>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                <a href="{{ route('tarifs') }}" target="_blank" rel="noopener" class="text-sm text-brand-500 hover:underline">Voir la page Tarifs</a>
            </div>
        </form>
    </div>
</x-layouts.admin>
