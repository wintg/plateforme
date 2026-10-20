@php use App\Models\Faq; @endphp

<x-layouts.admin title="FAQ">
    <div class="mx-auto max-w-3xl pb-24">
        <x-adm.head title="FAQ"
                    :sub="'Les questions affichées sur la page FAQ du site public'"
                    icon="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .8-1 1.5v.7M12 17h.01" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                Les questions paraissent sur le site dans l’ordre de cette liste. Dans une réponse, ces mots entre
                accolades sont remplacés par leur valeur du moment : un tarif changé dans la configuration change aussi la FAQ.
            </p>
            <dl class="mt-3 grid gap-x-6 gap-y-1.5 text-xs sm:grid-cols-2">
                @foreach (Faq::variables() as $cle => $valeur)
                    <div class="flex min-w-0 items-baseline gap-2">
                        <dt class="shrink-0 font-mono text-ink">&#123;{{ $cle }}&#125;</dt>
                        <dd class="min-w-0 truncate text-ink/55" title="{{ $valeur }}">{{ $valeur }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- ---------- Ajouter ---------- --}}
        @php $ajoutEnErreur = old('_form') === 'ajout'; @endphp

        <div x-data="{ ouvert: @js($ajoutEnErreur) }" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <button type="button" x-on:click="ouvert = true" x-show="! ouvert"
                    class="inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-sm text-brand-50 transition-colors hover:bg-brand-500">
                <span aria-hidden="true">+</span> Ajouter une question
            </button>

            <form method="POST" action="{{ route('admin.faq.store') }}" x-show="ouvert" x-cloak class="space-y-3">
                @csrf
                <input type="hidden" name="_form" value="ajout">

                <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Nouvelle question</p>

                <input name="question" value="{{ $ajoutEnErreur ? old('question') : '' }}" maxlength="255" required
                       placeholder="La question, telle qu’un client la poserait"
                       class="w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                @if ($ajoutEnErreur)
                    @error('question')<p class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                @endif

                <textarea name="reponse" rows="4" maxlength="2000" required
                          placeholder="La réponse. Les retours à la ligne sont gardés."
                          class="w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm leading-relaxed outline-none focus:border-brand-500">{{ $ajoutEnErreur ? old('reponse') : '' }}</textarea>
                @if ($ajoutEnErreur)
                    @error('reponse')<p class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Ajouter en fin de liste</button>
                    <button type="button" x-on:click="ouvert = false" class="rounded-full border border-ink/15 px-5 py-2.5 text-sm transition-colors hover:border-ink/40">Annuler</button>
                </div>
            </form>
        </div>

        {{-- ---------- La liste ---------- --}}
        <p class="mt-8 text-xs font-medium uppercase tracking-wide text-ink/50">
            {{ $faqs->count() }} question{{ $faqs->count() > 1 ? 's' : '' }} en ligne
        </p>

        <div class="mt-3 space-y-3">
            @forelse ($faqs as $i => $faq)
                @php
                    $cible = 'faq-'.$faq->id;
                    $enErreur = old('_form') === $cible;
                @endphp

                <div x-data="{ edition: @js($enErreur) }" class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 w-7 shrink-0 text-[13px] tabular-nums text-ink/35">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>

                        <div class="min-w-0 flex-1" x-show="! edition">
                            <p class="text-sm">{{ $faq->question }}</p>
                            <p class="mt-1.5 line-clamp-3 whitespace-pre-line text-xs leading-relaxed text-ink/55">{{ $faq->reponse }}</p>
                        </div>

                        <form method="POST" action="{{ route('admin.faq.update', $faq) }}" x-show="edition" x-cloak class="min-w-0 flex-1 space-y-2">
                            @csrf
                            <input type="hidden" name="_form" value="{{ $cible }}">

                            <input name="question" value="{{ $enErreur ? old('question') : $faq->question }}" maxlength="255" required aria-label="Question"
                                   class="w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                            @if ($enErreur)
                                @error('question')<p class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif

                            <textarea name="reponse" rows="5" maxlength="2000" required aria-label="Réponse"
                                      class="w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm leading-relaxed outline-none focus:border-brand-500">{{ $enErreur ? old('reponse') : $faq->reponse }}</textarea>
                            @if ($enErreur)
                                @error('reponse')<p class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif

                            <div class="flex flex-wrap items-center gap-2">
                                <button class="rounded-full bg-ink px-4 py-2 text-xs text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                                <button type="button" x-on:click="edition = false" class="rounded-full border border-ink/15 px-4 py-2 text-xs transition-colors hover:border-ink/40">Annuler</button>
                            </div>
                        </form>
                    </div>

                    {{-- Chaque action est un formulaire à part : un clic ne peut
                         jamais en déclencher deux. --}}
                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-ink/[.07] pt-3" x-show="! edition">
                        <button type="button" x-on:click="edition = true"
                                class="rounded-full border border-ink/15 px-3 py-1.5 text-xs transition-colors hover:border-ink/40">Modifier</button>

                        <form method="POST" action="{{ route('admin.faq.move', $faq) }}">
                            @csrf
                            <input type="hidden" name="sens" value="haut">
                            <button @disabled($loop->first) class="rounded-full border border-ink/15 px-3 py-1.5 text-xs transition-colors hover:border-ink/40 disabled:cursor-not-allowed disabled:opacity-30">↑ Monter</button>
                        </form>

                        <form method="POST" action="{{ route('admin.faq.move', $faq) }}">
                            @csrf
                            <input type="hidden" name="sens" value="bas">
                            <button @disabled($loop->last) class="rounded-full border border-ink/15 px-3 py-1.5 text-xs transition-colors hover:border-ink/40 disabled:cursor-not-allowed disabled:opacity-30">↓ Descendre</button>
                        </form>

                        <form method="POST" action="{{ route('admin.faq.destroy', $faq) }}" class="ml-auto"
                              onsubmit="return confirm('Supprimer définitivement cette question ?')">
                            @csrf
                            <button class="rounded-full border border-ink/15 px-3 py-1.5 text-xs text-red-600 transition-colors hover:border-red-400 hover:bg-red-50">Supprimer</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="rounded-[1.5rem] border border-dashed border-ink/15 p-8 text-center text-sm text-ink/50">
                    Aucune question pour l’instant : la page FAQ affiche un message d’attente.
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.admin>
