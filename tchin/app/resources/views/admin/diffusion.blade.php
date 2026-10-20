@php
    /** Code pays -> nom lisible, repris de la configuration des opérateurs. */
    $nomsPays = collect(config('operators.countries'))->pluck('name', 'code');
    $compteJs = \Illuminate\Support\Js::from($compte);
@endphp
<x-layouts.admin title="Diffusion">
    <x-adm.head title="Diffusion"
                sub="Écrire à un marchand ou à un groupe de marchands"
                icon="M3 5.5h18v13H3zM3 7l9 6 9-6" />

    @if (session('ok'))
        <div class="mb-5 rounded-2xl border border-green-200 bg-green-50 px-5 py-3.5 text-sm text-green-800">
            {{ session('ok') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm text-red-700">
            @foreach ($errors->all() as $e)<p class="m-0">{{ $e }}</p>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.diffusion.send') }}"
          x-data="{
              audience: '{{ old('audience', 'tous') }}',
              compte: {{ $compteJs }},
              get nombre() { return this.compte[this.audience] },
          }"
          class="space-y-5">
        @csrf

        {{-- 1 — À qui --}}
        <x-adm.card title="1 · À qui" sub="Les comptes bloqués sont toujours exclus">
            <div class="grid gap-2.5 p-5 sm:grid-cols-2 sm:p-6">
                @foreach ($audiences as $cle => $a)
                    <label x-bind:class="audience === '{{ $cle }}' ? 'border-brand-500 bg-brand-500/[0.07] ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300'"
                           class="flex cursor-pointer items-start gap-3 rounded-2xl border px-4 py-3.5 transition-colors">
                        <input type="radio" name="audience" value="{{ $cle }}" x-model="audience" class="mt-1 shrink-0 accent-brand-500">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate text-sm">{{ $a[0] }}</span>
                                @if ($compte[$cle] !== null)
                                    <span class="shrink-0 rounded-full bg-ink/5 px-2 py-0.5 text-[11px] text-ink/60">{{ $compte[$cle] }}</span>
                                @endif
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-ink/45">{{ $a[1] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            <div x-show="audience === 'pays'" x-cloak class="border-t border-ink/10 px-5 py-4 sm:px-6">
                <label class="mb-1.5 block text-xs text-ink/55">Pays</label>
                <select name="pays" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm focus:border-brand-500 focus:outline-none">
                    <option value="">Choisir…</option>
                    @foreach ($pays as $p)
                        <option value="{{ $p->country }}" @selected(old('pays') === $p->country)>
                            {{ $nomsPays[$p->country] ?? $p->country }} — {{ $p->n }} marchand(s)
                        </option>
                    @endforeach
                </select>
                @if ($pays->isEmpty())
                    <p class="mt-2 text-xs text-ink/45">Aucun marchand n’a de pays renseigné pour l’instant.</p>
                @endif
            </div>

            <div x-show="audience === 'un'" x-cloak class="border-t border-ink/10 px-5 py-4 sm:px-6">
                <label class="mb-1.5 block text-xs text-ink/55">Adresse du marchand</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="marchand@exemple.com"
                       class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm focus:border-brand-500 focus:outline-none">
            </div>
        </x-adm.card>

        {{-- 2 — Le message --}}
        <x-adm.card title="2 · Le message" sub="Habillage identique aux autres mails Tchin">
            <div class="space-y-4 p-5 sm:p-6">
                <div>
                    <label class="mb-1.5 block text-xs text-ink/55">Nature</label>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (['admin' => ['Message de Tchin', 'Information, maintenance, nouveauté'], 'promotion' => ['Promotion', 'Offre, réduction, concours']] as $cle => [$titreNature, $detailNature])
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-ink/10 bg-white px-4 py-3 transition-colors has-[:checked]:border-brand-500 has-[:checked]:ring-1 has-[:checked]:ring-brand-500">
                                <input type="radio" name="nature" value="{{ $cle }}" @checked(old('nature', 'admin') === $cle) class="mt-1 shrink-0 accent-brand-500">
                                <span class="min-w-0">
                                    <span class="block text-sm">{{ $titreNature }}</span>
                                    <span class="block text-xs text-ink/45">{{ $detailNature }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1.5 text-xs text-ink/45">
                        Les marchands qui ont coupé ce type dans leurs paramètres ne le reçoivent pas (sauf un envoi à un seul marchand).
                        Le message arrive aussi dans leur cloche, sur Tchin.
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs text-ink/55">Objet</label>
                    <input type="text" name="objet" value="{{ old('objet') }}" maxlength="150" required
                           placeholder="Maintenance prévue dimanche"
                           class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm focus:border-brand-500 focus:outline-none">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs text-ink/55">Texte</label>
                    <textarea name="message" rows="8" maxlength="5000" required
                              placeholder="Bonjour,&#10;&#10;Nous allons…"
                              class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm leading-relaxed focus:border-brand-500 focus:outline-none">{{ old('message') }}</textarea>
                    <p class="mt-1.5 text-xs text-ink/45">
                        Texte brut : les sauts de ligne sont conservés, le HTML n’est pas interprété.
                        Le prénom du marchand est ajouté automatiquement quand nous le connaissons.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-[1fr_auto]">
                    <div>
                        <label class="mb-1.5 block text-xs text-ink/55">Bouton — adresse (facultatif)</label>
                        <input type="url" name="url" value="{{ old('url') }}" placeholder="https://tchin.tech/…"
                               class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm focus:border-brand-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs text-ink/55">Libellé</label>
                        <input type="text" name="url_texte" value="{{ old('url_texte') }}" maxlength="40" placeholder="Ouvrir Tchin"
                               class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm focus:border-brand-500 focus:outline-none sm:w-44">
                    </div>
                </div>
            </div>
        </x-adm.card>

        {{-- 3 — Envoi --}}
        <x-adm.card title="3 · Envoi" sub="Toujours s’envoyer un test avant de diffuser">
            <div class="space-y-4 p-5 sm:p-6">
                <div class="grid gap-3 sm:grid-cols-[1fr_auto]">
                    <input type="email" name="test" value="{{ old('test') }}" placeholder="Adresse pour recevoir un test"
                           class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm focus:border-brand-500 focus:outline-none">
                    <button type="submit"
                            class="rounded-full border border-ink/15 bg-white px-5 py-3 text-sm transition-colors hover:border-brand-500">
                        Envoyer le test
                    </button>
                </div>
                <p class="text-xs text-ink/45">
                    Si ce champ est rempli, seul le test part — la diffusion n’a pas lieu.
                </p>

                <div class="flex flex-wrap items-center gap-3 border-t border-ink/10 pt-4">
                    <button type="submit" name="test" value=""
                            x-on:click="if (! confirm('Envoyer ce message à ' + (nombre ?? 'ces') + ' marchand(s) ?')) $event.preventDefault()"
                            class="rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-brand-500">
                        Diffuser
                        <span x-show="nombre !== null &amp;&amp; nombre !== undefined" x-cloak>à <span x-text="nombre"></span> marchand(s)</span>
                    </button>
                    <span class="text-xs text-ink/45">Envoi immédiat, un message par destinataire.</span>
                </div>
            </div>
        </x-adm.card>
    </form>
</x-layouts.admin>
