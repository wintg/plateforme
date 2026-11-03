<x-layouts.admin title="Leçons">
    {{-- Wintg Académie v2 (24 oct. 2026) : les leçons d'une formation, chacune faite de blocs. --}}
    <div class="mx-auto max-w-3xl pb-24">
        <x-adm.head :title="$f->titre" :sub="'Leçons de la formation · ' . $f->nomProduit()"
                    icon="M12 4 2 9l10 5 10-5-10-5zM6 11v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5" />

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.academie') }}" class="text-sm text-ink/60">← Toutes les formations</a>
            <a href="https://{{ \App\Http\Controllers\AcademieController::domaine() }}/formation/{{ $f->slug }}" target="_blank" rel="noopener" class="rounded-full border border-ink/15 px-4 py-2 text-sm">Voir la formation</a>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-[1.5rem] border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <div class="mt-6 space-y-4">
            @foreach ($lecons->concat([null]) as $i => $l)
                @php
                    $blocs = $l ? ($l->blocs ?? []) : [];
                    $action = $l ? route('admin.academie.lecon.modifier', [$f, $l]) : route('admin.academie.lecon.ajouter', $f);
                @endphp
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5"
                     x-data="editeurLecon(@js($blocs), {{ $l ? 'false' : 'true' }}, @js(route('admin.academie.media', $f)))">
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-ink/40">{{ $l ? 'Leçon '.($i + 1) : 'Nouvelle leçon' }}</span>
                        <p class="min-w-0 flex-1 truncate text-sm">{{ $l?->titre }}</p>
                        @if ($l)
                            <form method="POST" action="{{ route('admin.academie.lecon.deplacer', [$f, $l]) }}">@csrf<input type="hidden" name="sens" value="haut"><button class="rounded-full border border-ink/15 px-2.5 py-1 text-xs">↑</button></form>
                            <form method="POST" action="{{ route('admin.academie.lecon.deplacer', [$f, $l]) }}">@csrf<input type="hidden" name="sens" value="bas"><button class="rounded-full border border-ink/15 px-2.5 py-1 text-xs">↓</button></form>
                        @endif
                        <button type="button" x-on:click="ouvert = !ouvert" class="rounded-full border border-ink/15 px-3 py-1 text-xs" x-text="ouvert ? 'Replier' : 'Modifier'"></button>
                    </div>

                    <form x-show="ouvert" x-cloak method="POST" action="{{ $action }}" class="mt-4 space-y-3" x-on:submit="$refs.json.value = JSON.stringify(blocs)">
                        @csrf
                        <input type="hidden" name="blocs" x-ref="json">
                        <div class="grid grid-cols-3 gap-2">
                            <input name="titre" required maxlength="160" placeholder="Titre de la leçon" value="{{ $l?->titre }}" class="col-span-2 rounded-full border border-ink/15 px-4 py-2.5 text-sm outline-none focus:border-ink/40">
                            <input name="duree" maxlength="40" placeholder="Durée (ex. 4 min)" value="{{ $l?->duree }}" class="rounded-full border border-ink/15 px-4 py-2.5 text-sm outline-none focus:border-ink/40">
                        </div>

                        <template x-for="(b, n) in blocs" x-bind:key="n">
                            <div class="rounded-2xl border border-ink/10 bg-brand-50/50 p-3">
                                <div class="mb-2 flex items-center gap-2">
                                    <span class="text-xs uppercase tracking-wide text-ink/50" x-text="types[b.type]"></span>
                                    <span class="flex-1"></span>
                                    <button type="button" x-on:click="monter(n)" class="rounded-full border border-ink/15 px-2 py-0.5 text-xs">↑</button>
                                    <button type="button" x-on:click="descendre(n)" class="rounded-full border border-ink/15 px-2 py-0.5 text-xs">↓</button>
                                    <button type="button" x-on:click="blocs.splice(n, 1)" class="rounded-full border border-red-200 px-2 py-0.5 text-xs text-red-700">Retirer</button>
                                </div>
                                <template x-if="b.type === 'texte' || b.type === 'astuce'">
                                    <textarea x-model="b.texte" rows="6" placeholder="## Un titre&#10;Un paragraphe avec du **gras** et un [lien](https://tchin.tech).&#10;- un point de liste" class="w-full rounded-xl border border-ink/15 bg-white px-3 py-2 text-sm"></textarea>
                                </template>
                                <template x-if="b.type === 'image' || b.type === 'video'">
                                    <div class="space-y-2">
                                        <div class="flex items-center gap-2">
                                            <input type="file" x-bind:accept="b.type === 'image' ? 'image/*' : 'video/mp4,video/webm,video/quicktime'" x-on:change="envoyer($event, b, 'chemin')" class="text-xs">
                                            <span class="text-xs text-ink/50" x-text="b.chemin || 'Aucun fichier'"></span>
                                        </div>
                                        <template x-if="b.type === 'video'">
                                            <div class="flex items-center gap-2"><span class="text-xs text-ink/50">Image d’affiche :</span><input type="file" accept="image/*" x-on:change="envoyer($event, b, 'affiche')" class="text-xs"><span class="text-xs text-ink/50" x-text="b.affiche"></span></div>
                                        </template>
                                        <input x-model="b.legende" placeholder="Légende (facultatif)" class="w-full rounded-full border border-ink/15 bg-white px-3 py-2 text-sm">
                                    </div>
                                </template>
                                <template x-if="b.type === 'quiz'">
                                    <div class="space-y-2">
                                        <input x-model="b.question" placeholder="La question" class="w-full rounded-full border border-ink/15 bg-white px-3 py-2 text-sm">
                                        <template x-for="(c, k) in b.choix" x-bind:key="k">
                                            <div class="flex items-center gap-2">
                                                <button type="button" x-on:click="b.bonne = k" class="h-6 w-6 shrink-0 rounded-full border text-xs" x-bind:class="{ 'bg-ink text-brand-50 border-ink': b.bonne === k, 'border-ink/20': b.bonne !== k }">✓</button>
                                                <input x-model="b.choix[k]" placeholder="Une réponse" class="flex-1 rounded-full border border-ink/15 bg-white px-3 py-1.5 text-sm">
                                                <button type="button" x-on:click="b.choix.splice(k, 1)" class="text-xs text-red-700">×</button>
                                            </div>
                                        </template>
                                        <button type="button" x-on:click="b.choix.push('')" class="text-xs text-ink/60">+ Ajouter une réponse</button>
                                        <textarea x-model="b.explication" rows="2" placeholder="Explication, montrée après la réponse" class="w-full rounded-xl border border-ink/15 bg-white px-3 py-2 text-sm"></textarea>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="flex flex-wrap gap-2">
                            <template x-for="(nom, t) in types" x-bind:key="t">
                                <button type="button" x-on:click="ajouter(t)" class="rounded-full border border-ink/15 px-3 py-1.5 text-xs" x-text="'+ ' + nom"></button>
                            </template>
                        </div>
                        <p x-show="envoi" x-cloak class="text-xs text-ink/50">Envoi du fichier…</p>
                        <div class="flex gap-2">
                            <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50">Enregistrer la leçon</button>
                        </div>
                    </form>
                    @if ($l)
                        <form x-show="ouvert" x-cloak method="POST" action="{{ route('admin.academie.lecon.supprimer', [$f, $l]) }}" class="mt-2"
                              x-on:submit.prevent="if ($el.dataset.ok) { $el.submit() } else { $el.dataset.ok = 1; $el.querySelector('button').textContent = 'Confirmer la suppression' }">
                            @csrf<button class="text-xs text-red-700">Supprimer la leçon</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <script>
        function editeurLecon(blocs, ouvert, urlMedia) {
            return {
                blocs: blocs || [], ouvert: ouvert, envoi: false,
                types: { texte: 'Texte', image: 'Image', video: 'Vidéo', astuce: 'Astuce', quiz: 'Quiz' },
                ajouter(t) {
                    const vide = { texte: { type: 'texte', texte: '' }, astuce: { type: 'astuce', texte: '' }, image: { type: 'image', chemin: '', legende: '' },
                        video: { type: 'video', chemin: '', affiche: '', legende: '' }, quiz: { type: 'quiz', question: '', choix: ['', ''], bonne: 0, explication: '' } };
                    this.blocs.push(JSON.parse(JSON.stringify(vide[t])));
                },
                monter(n) { if (n > 0) { const b = this.blocs.splice(n, 1)[0]; this.blocs.splice(n - 1, 0, b); } },
                descendre(n) { if (n < this.blocs.length - 1) { const b = this.blocs.splice(n, 1)[0]; this.blocs.splice(n + 1, 0, b); } },
                async envoyer(e, b, champ) {
                    const f = e.target.files[0]; if (!f) return;
                    const d = new FormData(); d.append('fichier', f);
                    this.envoi = true;
                    const r = await fetch(urlMedia, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }, body: d });
                    const j = await r.json().catch(() => ({}));
                    this.envoi = false;
                    if (j.ok) { b[champ] = j.chemin; } else { e.target.value = ''; }
                },
            };
        }
    </script>
</x-layouts.admin>
