<x-layouts.admin title="Académie">
    @php $f = $edit; @endphp
    <div class="mx-auto max-w-3xl pb-24" x-data="{ ouvert: {{ $f || $errors->any() ? 'true' : 'false' }}, produit: '{{ old('produit', $f->produit ?? 'tchin') }}' }">
        <x-adm.head title="Wintg Académie"
                    :sub="'Les formations publiées sur ' . \App\Http\Controllers\AcademieController::domaine()"
                    icon="M12 4 2 9l10 5 10-5-10-5zM6 11v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5" />

        <div class="mt-6 flex items-center justify-between gap-3">
            <p class="text-sm text-ink/60">{{ $formations->count() }} formation(s), {{ $formations->where('publiee', true)->count() }} publiée(s)</p>
            <div class="flex gap-2">
                <a href="https://{{ \App\Http\Controllers\AcademieController::domaine() }}" target="_blank" rel="noopener" class="rounded-full border border-ink/15 px-4 py-2 text-sm">Voir le site</a>
                @unless ($f)<button type="button" x-on:click="ouvert = !ouvert" class="rounded-full bg-ink px-4 py-2 text-sm text-brand-50">Nouvelle formation</button>@endunless
            </div>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-[1.5rem] border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <form x-show="ouvert" x-cloak method="POST" enctype="multipart/form-data"
              action="{{ $f ? route('admin.academie.modifier', $f) : route('admin.academie.ajouter') }}"
              class="mt-4 space-y-3 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            @csrf
            <p class="text-sm">{{ $f ? 'Modifier « '.$f->titre.' »' : 'Nouvelle formation' }}</p>
            <input name="titre" required maxlength="160" placeholder="Titre de la formation" value="{{ old('titre', $f->titre ?? '') }}"
                   class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-ink/40">

            <div>
                <p class="mb-1.5 text-xs text-ink/50">Produit</p>
                <input type="hidden" name="produit" x-bind:value="produit">
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Models\Formation::PRODUITS as $cle => $nom)
                        <button type="button" x-on:click="produit = '{{ $cle }}'" class="rounded-full border px-4 py-2 text-sm"
                                x-bind:class="{ 'bg-ink text-brand-50 border-ink': produit === '{{ $cle }}', 'border-ink/15': produit !== '{{ $cle }}' }">{{ $nom }}</button>
                    @endforeach
                </div>
            </div>

            <textarea name="resume" rows="2" maxlength="400" placeholder="Résumé (une ou deux phrases, sur la carte)"
                      class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-ink/40">{{ old('resume', $f->resume ?? '') }}</textarea>
            <div class="grid grid-cols-2 gap-3">
                <input name="duree" maxlength="40" placeholder="Durée (ex. 12 min)" value="{{ old('duree', $f->duree ?? '') }}"
                       class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-ink/40">
                <input name="ordre" type="number" min="0" placeholder="Ordre (0 = en premier)" value="{{ old('ordre', $f->ordre ?? 0) }}"
                       class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-ink/40">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <input name="niveau" maxlength="40" placeholder="Niveau (ex. Débutant)" value="{{ old('niveau', $f->niveau ?? '') }}"
                       class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-ink/40">
            </div>
            <textarea name="objectifs" rows="3" maxlength="2000" placeholder="Ce que l’on saura faire (un objectif par ligne)"
                      class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-ink/40">{{ old('objectifs', $f->objectifs ?? '') }}</textarea>

            <div>
                <p class="mb-1.5 text-xs text-ink/50">Couverture : format d’une miniature YouTube (16:9). L’image est recadrée au centre en 1280 × 720.</p>
                @if ($f && $f->urlCouverture())<img src="{{ $f->urlCouverture() }}" alt="" class="mb-2 w-64 rounded-xl">@endif
                <input type="file" name="couverture" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm">
            </div>

            <textarea name="contenu" rows="8" placeholder="Introduction de la formation (les leçons s’écrivent dans « Leçons »)"
                      class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-ink/40">{{ old('contenu', $f->contenu ?? '') }}</textarea>

            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="publiee" value="1" @checked(old('publiee', $f->publiee ?? false))> Publiée sur le site</label>

            <div class="flex gap-2">
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50">Enregistrer</button>
                @if ($f)<a href="{{ route('admin.academie') }}" class="rounded-full border border-ink/15 px-5 py-2.5 text-sm">Annuler</a>@endif
            </div>
        </form>

        <div class="mt-6 space-y-3">
            @forelse ($formations as $x)
                <div class="flex items-center gap-4 rounded-[1.5rem] border border-ink/10 bg-white p-3">
                    <div class="aspect-video w-32 shrink-0 overflow-hidden rounded-xl bg-ink">@if ($x->urlCouverture())<img src="{{ $x->urlCouverture() }}" alt="" class="h-full w-full object-cover">@endif</div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm">{{ $x->titre }}</p>
                        <p class="mt-0.5 text-xs text-ink/50">{{ $x->nomProduit() }}@if ($x->duree) · {{ $x->duree }}@endif · {{ $x->publiee ? 'Publiée' : 'Brouillon' }}</p>
                    </div>
                    <a href="{{ route('admin.academie.lecons', $x) }}" class="rounded-full bg-ink px-3 py-1.5 text-xs text-brand-50">Leçons ({{ $x->lecons()->count() }})</a>
                    <a href="{{ route('admin.academie', ['modifier' => $x->id]) }}" class="rounded-full border border-ink/15 px-3 py-1.5 text-xs">Modifier</a>
                    <form method="POST" action="{{ route('admin.academie.supprimer', $x) }}" x-data x-on:submit.prevent="if ($el.dataset.ok) { $el.submit() } else { $el.dataset.ok = 1; $el.querySelector('button').textContent = 'Confirmer' }">
                        @csrf<button class="rounded-full border border-red-200 px-3 py-1.5 text-xs text-red-700">Supprimer</button>
                    </form>
                </div>
            @empty
                <p class="rounded-[1.5rem] border border-dashed border-ink/15 p-6 text-center text-sm text-ink/50">Aucune formation pour l’instant.</p>
            @endforelse
        </div>
    </div>
</x-layouts.admin>
