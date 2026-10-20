<x-layouts.admin title="Bannières">
    <div class="mx-auto max-w-3xl pb-24">
        <x-adm.head title="Bannières"
                    :sub="'Les publicités des partenaires, sous la carte de solde de l’accueil'"
                    icon="M3 6h18v12H3zM3 14l5-4 4 3 3-2 6 4" />

        {{-- Le format --}}
        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm text-ink">Format : <b class="font-normal text-brand-500">1600 × 400 pixels</b> (largeur 4 fois la hauteur), JPG, PNG ou WebP, 5 Mo au plus.</p>
            <ul class="mt-2 space-y-1 text-sm leading-relaxed text-ink/70">
                <li>· Une image d’un autre format est recadrée au centre : ses bords sont coupés.</li>
                <li>· Une image sans fond (PNG transparent) garde sa transparence : ses bords vides sont retirés et elle est agrandie pour remplir le cadre, sans rien couper.</li>
                <li>· Les coins sont arrondis sur le téléphone : gardez textes et logos à 50 px des bords.</li>
                <li>· Sur un téléphone, la bannière fait environ 7 cm sur 2 : écrivez gros, très peu de mots.</li>
                <li>· Les bannières défilent une à une, toutes les 5 secondes, dans l’ordre ci-dessous.</li>
            </ul>
        </div>

        @if (session('ok'))
            <p class="mt-4 rounded-2xl bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('ok') }}</p>
        @endif
        @if ($errors->any())
            <p class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif

        {{-- Ajouter --}}
        <form method="POST" action="{{ route('admin.bannieres.store') }}" enctype="multipart/form-data"
              class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5" x-data="{ apercu: null }">
            @csrf
            <p class="text-sm">Ajouter une bannière</p>
            <label class="mt-3 block cursor-pointer overflow-hidden rounded-2xl border border-dashed border-ink/20 transition-colors hover:border-ink/40" style="aspect-ratio: 4 / 1">
                <template x-if="apercu"><img x-bind:src="apercu" alt="" class="h-full w-full object-cover"></template>
                <span x-show="!apercu" class="grid h-full place-items-center text-xs text-ink/45">Choisir l’image (1600 × 400)</span>
                <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="sr-only" required
                       x-on:change="apercu = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
            </label>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input type="text" name="titre" value="{{ old('titre') }}" maxlength="120" placeholder="Nom (ex. : Promo Canal+ septembre)"
                       class="rounded-full border border-ink/15 px-4 py-2.5 text-sm focus:border-ink/40 focus:outline-none">
                <input type="text" name="lien" value="{{ old('lien') }}" maxlength="500" placeholder="Lien au toucher (facultatif) : ecard.crezzuss.com"
                       class="rounded-full border border-ink/15 px-4 py-2.5 text-sm focus:border-ink/40 focus:outline-none">
            </div>
            <button class="mt-4 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Ajouter</button>
        </form>

        {{-- La liste, dans l'ordre de défilement --}}
        <div class="mt-4 space-y-3">
            @forelse ($bannieres as $b)
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4 {{ $b->actif ? '' : 'opacity-60' }}">
                    <div class="flex items-start gap-4">
                        <img src="{{ $b->url() }}" alt="" class="w-48 shrink-0 rounded-xl object-cover ring-1 ring-ink/10" style="aspect-ratio: 4 / 1">
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 text-xs text-ink/45">
                                N° {{ $loop->iteration }}
                                <span class="rounded-full px-2 py-0.5 {{ $b->actif ? 'bg-green-100 text-green-700' : 'bg-ink/10 text-ink/50' }}">{{ $b->actif ? 'Affichée' : 'Masquée' }}</span>
                            </p>
                            <form method="POST" action="{{ route('admin.bannieres.update', $b) }}" class="mt-2 space-y-2">
                                @csrf
                                <input type="text" name="titre" value="{{ $b->titre }}" maxlength="120" placeholder="Nom"
                                       class="w-full rounded-full border border-ink/15 px-3 py-1.5 text-sm focus:border-ink/40 focus:outline-none">
                                <div class="flex gap-2">
                                    <input type="text" name="lien" value="{{ $b->lien }}" maxlength="500" placeholder="Lien (facultatif)"
                                           class="min-w-0 flex-1 rounded-full border border-ink/15 px-3 py-1.5 text-sm focus:border-ink/40 focus:outline-none">
                                    <button class="rounded-full bg-ink px-3 py-1.5 text-xs text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                        @unless ($loop->first)
                            <form method="POST" action="{{ route('admin.bannieres.deplacer', $b) }}">@csrf<input type="hidden" name="sens" value="haut">
                                <button class="rounded-full border border-ink/15 px-3 py-1.5 text-xs text-ink/70 transition-colors hover:border-ink/40">↑ Monter</button>
                            </form>
                        @endunless
                        @unless ($loop->last)
                            <form method="POST" action="{{ route('admin.bannieres.deplacer', $b) }}">@csrf<input type="hidden" name="sens" value="bas">
                                <button class="rounded-full border border-ink/15 px-3 py-1.5 text-xs text-ink/70 transition-colors hover:border-ink/40">↓ Descendre</button>
                            </form>
                        @endunless
                        <form method="POST" action="{{ route('admin.bannieres.basculer', $b) }}">@csrf
                            <button class="rounded-full border border-ink/15 px-3 py-1.5 text-xs text-ink/70 transition-colors hover:border-ink/40">{{ $b->actif ? 'Masquer' : 'Afficher' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.bannieres.destroy', $b) }}" class="ml-auto"
                              onsubmit="return confirm('Supprimer cette bannière ? L’image est effacée.')">@csrf
                            <button class="rounded-full px-3 py-1.5 text-xs text-red-600 transition-colors hover:bg-red-50">Supprimer</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="rounded-[1.5rem] border border-dashed border-ink/15 px-5 py-8 text-center text-sm text-ink/45">Aucune bannière : l’accueil n’affiche rien sous la carte.</p>
            @endforelse
        </div>
    </div>
</x-layouts.admin>
