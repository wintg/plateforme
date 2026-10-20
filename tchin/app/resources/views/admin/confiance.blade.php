<x-layouts.admin title="Ils nous font confiance">
    <div class="mx-auto max-w-2xl pb-24">
        <x-adm.head title="Ils nous font confiance"
                    :sub="'Les logos qui défilent sur la page d’accueil'"
                    icon="M12 21s-7-4.35-9.33-8.5A5.5 5.5 0 0 1 12 6.5a5.5 5.5 0 0 1 9.33 6C19 16.65 12 21 12 21z" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                Le bandeau défile en continu, même avec trois logos&nbsp;: la liste est répétée
                autant de fois qu’il faut pour remplir l’écran. Sans aucun logo, le bandeau
                disparaît de la page d’accueil — une rangée vide ne vaut rien.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.trust.update') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf

            {{-- Ajouter --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Ajouter des logos</p>
                <p class="mt-1.5 text-xs text-ink/50">Plusieurs fichiers à la fois. PNG, JPG, WEBP ou GIF, 2 Mo maximum chacun. Un fond transparent rend mieux.</p>
                <input type="file" name="logos[]" multiple accept="image/png,image/jpeg,image/webp,image/gif"
                       class="mt-3 w-full rounded-xl border border-dashed border-ink/20 bg-brand-50 px-3 py-3 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1.5 file:text-xs file:text-brand-50">
                @error('logos.*')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                @error('logos')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            {{-- La liste en place --}}
            @if (count($logos))
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-ink/50">{{ count($logos) }} logo{{ count($logos) > 1 ? 's' : '' }} en place</p>

                    <div class="mt-3 space-y-2">
                        @foreach ($logos as $i => $logo)
                            <div class="flex items-center gap-3 rounded-2xl border border-ink/10 p-2.5">
                                <span class="grid h-12 w-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-50">
                                    <img src="{{ $logo['url'] }}" alt="" class="h-8 w-auto max-w-[3.5rem] object-contain">
                                </span>
                                <input name="noms[{{ $i }}]" value="{{ $logo['nom'] ?? '' }}" maxlength="60"
                                       placeholder="Nom (facultatif)"
                                       class="min-w-0 flex-1 rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-ink/45">Le nom sert aux lecteurs d’écran, et à s’y retrouver quand la liste s’allonge.</p>
                </div>
            @endif

            <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
        </form>

        {{-- Le retrait est un formulaire à part : mêler une suppression au
             formulaire d'enregistrement ferait partir les deux d'un seul clic. --}}
        @if (count($logos))
            <div class="mt-6 rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Retirer un logo</p>
                <p class="mt-1.5 text-xs text-ink/50">Le fichier est supprimé du serveur en même temps.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($logos as $i => $logo)
                        <form method="POST" action="{{ route('admin.trust.destroy') }}"
                              onsubmit="return confirm('Retirer ce logo du bandeau ?')">
                            @csrf
                            <input type="hidden" name="index" value="{{ $i }}">
                            <button class="inline-flex items-center gap-2 rounded-full border border-ink/15 py-1.5 pl-2 pr-3 text-xs transition-colors hover:border-red-400 hover:bg-red-50 hover:text-red-700">
                                <img src="{{ $logo['url'] }}" alt="" class="h-5 w-8 object-contain">
                                <span>{{ $logo['nom'] ?: 'Logo '.($i + 1) }}</span>
                                <span aria-hidden="true">×</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
