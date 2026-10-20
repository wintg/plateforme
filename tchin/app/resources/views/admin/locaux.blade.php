<x-layouts.admin title="Locaux">
    <div class="mx-auto max-w-2xl pb-24">
        <x-adm.head title="Locaux"
                    :sub="'Adresse et heures d’ouverture affichées sur la page Contact'"
                    icon="M12 21s-6.5-5.36-6.5-11a6.5 6.5 0 0 1 13 0c0 5.64-6.5 11-6.5 11zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                Rien de ce qui est ici n’apparaît sur le site tant que <b>Afficher sur le site</b> est coupé :
                préparez tout à l’avance, puis activez le jour de l’ouverture.
                Ces heures sont celles du <b>lieu</b> — le contact en ligne reste annoncé 24h/24 et 7j/7.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.locaux.update') }}" class="mt-4 space-y-3">
            @csrf

            {{-- ---------- L'interrupteur ---------- --}}
            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <span class="min-w-0">
                    <span class="block text-sm">Afficher sur le site</span>
                    <span class="mt-0.5 block text-xs text-ink/50">
                        {{ $actif ? 'Visibles en ce moment sur la page Contact.' : 'Masqués : rien ne s’affiche pour l’instant.' }}
                    </span>
                </span>

                {{-- Le champ caché envoie « 0 » quand la case est décochée : sans
                     lui, une case décochée n'envoie rien du tout. --}}
                <input type="hidden" name="actif" value="0">
                <input type="checkbox" name="actif" value="1" class="peer sr-only" @checked(old('actif', $actif))>
                <span aria-hidden="true"
                      class="relative h-7 w-12 shrink-0 rounded-full bg-ink/15 transition-colors after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-soft after:transition-transform peer-checked:bg-brand-500 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/40"></span>
            </label>

            {{-- ---------- Le lieu ---------- --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <label for="adresse" class="block text-sm">Adresse</label>
                <p class="mt-0.5 text-xs text-ink/50">Telle qu’elle s’affichera, sur une ou plusieurs lignes.</p>
                <textarea id="adresse" name="adresse" rows="3" maxlength="500" placeholder="Rue, quartier&#10;Ville, pays"
                          class="mt-2 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">{{ old('adresse', $adresse) }}</textarea>
                @error('adresse')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror

                <label for="coordonnees" class="mt-5 block text-sm">Coordonnées GPS <span class="text-ink/40">· facultatif</span></label>
                <p class="mt-0.5 text-xs text-ink/50">
                    Pour placer le repère exactement sur la carte. Dans Google Maps, un appui long sur le lieu affiche ces deux nombres.
                    Sans eux, la carte cherche l’adresse.
                </p>
                <input id="coordonnees" name="coordonnees" value="{{ old('coordonnees', $coordonnees) }}"
                       placeholder="6.1319, 1.2228" inputmode="decimal" autocomplete="off" spellcheck="false"
                       class="mt-2 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                @error('coordonnees')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            {{-- ---------- Les heures ---------- --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-sm">Heures d’ouverture</p>
                <p class="mt-0.5 text-xs text-ink/50">Décochez un jour pour l’afficher « Fermé » : ses heures sont gardées pour plus tard.</p>

                <div class="mt-3 divide-y divide-ink/[.07]">
                    @foreach ($jours as $jour => $nom)
                        @php $h = $horaires[$jour]; @endphp

                        <div class="py-3" x-data="{ ouvert: @js((bool) old("horaires.$jour.ouvert", $h['ouvert'])) }">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <label class="flex w-28 shrink-0 cursor-pointer items-center gap-2.5 text-sm">
                                    <input type="hidden" name="horaires[{{ $jour }}][ouvert]" value="0">
                                    <input type="checkbox" name="horaires[{{ $jour }}][ouvert]" value="1" x-model="ouvert"
                                           class="h-4 w-4 accent-brand-500" @checked(old("horaires.$jour.ouvert", $h['ouvert']))>
                                    {{ $nom }}
                                </label>

                                {{-- Masqués, les champs partent quand même : un jour
                                     refermé garde ses heures. --}}
                                <div class="flex items-center gap-2" x-show="ouvert">
                                    <input type="time" name="horaires[{{ $jour }}][de]" value="{{ old("horaires.$jour.de", $h['de']) }}" aria-label="{{ $nom }} : ouverture"
                                           class="rounded-xl border border-ink/15 bg-brand-50 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500">
                                    <span class="text-sm text-ink/40">à</span>
                                    <input type="time" name="horaires[{{ $jour }}][a]" value="{{ old("horaires.$jour.a", $h['a']) }}" aria-label="{{ $nom }} : fermeture"
                                           class="rounded-xl border border-ink/15 bg-brand-50 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500">
                                </div>

                                <span x-show="! ouvert" x-cloak class="text-sm text-ink/40">Fermé</span>
                            </div>

                            @error("horaires.$jour.de")<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                            @error("horaires.$jour.a")<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                <a href="{{ route('contact') }}" target="_blank" rel="noopener" class="text-sm text-brand-500 hover:underline">Voir la page Contact</a>
            </div>
        </form>
    </div>
</x-layouts.admin>
