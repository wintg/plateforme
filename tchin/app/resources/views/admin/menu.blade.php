<x-layouts.admin title="Menu du site">
    <div class="mx-auto max-w-3xl pb-24">
        <x-adm.head title="Menu du site"
                    :sub="'Les images des cartes mises en avant dans les méga-menus Produits et Développeurs'"
                    icon="M4 6h16M4 12h16M4 18h10" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                Chaque méga-menu montre, à droite des liens, des cartes avec une étiquette, un titre, une phrase et une
                image posée à droite. L’image rend mieux <b class="font-normal text-ink">sans fond</b> (PNG ou WEBP
                transparent), carrée, 600 px conseillés. Sans image, la carte s’affiche quand même.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.menu.update') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
            @csrf
            @error('images.*')<p class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror

            @foreach ($cartes as $c)
                <div class="flex flex-wrap items-center gap-4 rounded-[1.5rem] border border-ink/10 bg-white p-4">
                    <span class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-50">
                        @if ($c['image'])
                            <img src="{{ $c['image'] }}" alt="" class="max-h-16 w-auto max-w-[4.5rem] object-contain">
                        @else
                            <span class="text-[0.7rem] text-ink/35">Pas d’image</span>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs uppercase tracking-wide text-ink/45">{{ $c['groupe'] }} · {{ $c['etiquette'] }}</p>
                        <p class="mt-0.5 text-sm text-ink">{{ $c['titre'] }}</p>
                        <input type="file" name="images[{{ $c['cle'] }}]" accept="image/png,image/jpeg,image/webp,image/gif"
                               class="mt-2 w-full text-xs file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1.5 file:text-xs file:text-brand-50">
                    </div>
                </div>
            @endforeach

            <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer les images</button>
        </form>

        @php $avecImage = collect($cartes)->whereNotNull('image'); @endphp
        @if ($avecImage->isNotEmpty())
            <div class="mt-6 rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-xs uppercase tracking-wide text-ink/50">Retirer une image</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($avecImage as $c)
                        <form method="POST" action="{{ route('admin.menu.destroy') }}">
                            @csrf
                            <input type="hidden" name="cle" value="{{ $c['cle'] }}">
                            <button class="inline-flex items-center gap-2 rounded-full border border-ink/15 py-1.5 pl-2 pr-3 text-xs transition-colors hover:border-red-400 hover:bg-red-50 hover:text-red-700">
                                <img src="{{ $c['image'] }}" alt="" class="h-5 w-8 object-contain">
                                <span>{{ $c['titre'] }}</span>
                                <span aria-hidden="true">×</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
