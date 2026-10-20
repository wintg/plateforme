<x-layouts.admin title="Clients">
    <div x-data="{ mail: false }">
    <x-adm.head title="Clients" :sub="$total.' client(s) unique(s) ayant payé un marchand'" icon="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm0 2c-3.3 0-8 1.7-8 5v1h16v-1c0-3.3-4.7-5-8-5z">
        <x-slot:actions>
            <a href="{{ route('admin.export.clients') }}" class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Exporter
            </a>
            <button x-on:click="mail = true" class="inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Envoyer un email à tous
            </button>
        </x-slot:actions>
    </x-adm.head>

        {{-- Liste --}}
        <div class="mt-5 overflow-x-auto rounded-[1.5rem] border border-ink/10 bg-white">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="border-b border-ink/10 bg-brand-50/60 text-left text-xs text-ink/45">
                    <tr>
                        <th class="px-4 py-3 font-normal">Nom</th>
                        <th class="px-4 py-3 font-normal">Email</th>
                        <th class="px-4 py-3 font-normal">Numéro</th>
                        <th class="px-4 py-3 text-right font-normal">Paiements</th>
                        <th class="px-4 py-3 text-right font-normal">Volume dépensé</th>
                        <th class="px-4 py-3 font-normal">Dernier paiement</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $c)
                        <tr class="border-t border-ink/5 transition-colors hover:bg-brand-50/50">
                            <td class="px-4 py-2.5">{{ $c->customer_name ?: '—' }}</td>
                            <td class="px-4 py-2.5 text-ink/70">{{ $c->customer_email }}</td>
                            <td class="px-4 py-2.5 text-ink/70">{{ $c->customer_phone ?: '—' }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $c->tx }}</td>
                            <td class="px-4 py-2.5 text-right">{{ number_format($c->volume, 0, ',', ' ') }} FCFA</td>
                            <td class="px-4 py-2.5 text-ink/55">{{ \Illuminate\Support\Carbon::parse($c->last_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10">
                                <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mx-auto mb-3 h-8 w-8 text-ink/25"><path d="M16 3.13a4 4 0 0 1 0 7.75" stroke-linecap="round"/><path d="M21 21v-2a4 4 0 0 0-3-3.87" stroke-linecap="round"/><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    Aucun client pour le moment.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($clients->hasPages())
            <div class="mt-5">{{ $clients->onEachSide(1)->links() }}</div>
        @endif

        {{-- Modale : email à tous (HTML/CSS libre) --}}
        <div x-show="mail" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="mail = false"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="mail = false">
                <div class="mx-auto max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                    <h2 class="text-lg">Email à tous les clients</h2>
                    <p class="mt-1 text-sm text-ink/60">Collez le <b>HTML/CSS</b> de votre email. Il sera envoyé à tous les clients (en copie cachée).</p>
                    <form method="POST" action="{{ route('admin.clients.email') }}" class="mt-4 space-y-3" onsubmit="return confirm('Envoyer cet email à tous les clients ?')">
                        @csrf
                        <div>
                            <label class="text-xs text-ink/60">Objet</label>
                            <input name="subject" maxlength="150" required placeholder="Ex. Nouveauté chez Tchin"
                                   class="mt-1 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                        </div>
                        <div>
                            <label class="text-xs text-ink/60">Code HTML/CSS de l'email</label>
                            <textarea name="html" rows="10" required placeholder="<h1>Bonjour</h1><p>...</p>"
                                      class="mt-1 w-full rounded-xl border border-ink/15 bg-white px-4 py-3 font-mono text-xs outline-none focus:border-brand-500"></textarea>
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="button" x-on:click="mail = false" class="flex-1 rounded-full border border-ink/15 bg-white px-4 py-3 text-sm hover:bg-brand-50">Annuler</button>
                            <button class="flex-1 rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Envoyer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
