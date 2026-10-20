{{-- ÉTAPE 3 : upload document --}}
            <div x-show="step===3" x-cloak class="rounded-4xl border border-ink/10 bg-white p-6 shadow-soft">
                <h2 class="text-base">Votre <span x-text="docLabels[docType] || 'document'"></span></h2>
                <p class="mt-1 text-sm text-ink/55">Photo nette, en PNG. <span x-show="needsVerso()">Recto et verso requis.</span></p>
                <div class="mt-4 space-y-3">
                    {{-- Recto --}}
                    <label x-on:dragover.prevent x-on:drop.prevent="onDrop($event,'recto','recto')"
                           class="block cursor-pointer rounded-3xl border-2 border-dashed border-ink/15 bg-brand-50/40 p-3 transition-colors hover:border-brand-300">
                        <input x-ref="recto" type="file" name="doc_recto" accept="image/*" class="hidden" x-on:change="onFile($event,'recto')">
                        <div x-show="!previews.recto" class="flex flex-col items-center gap-2 py-6 text-center">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-brand-500 shadow-soft"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-6 w-6"><path d="M12 16V5m0 0L8 9m4-4 4 4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            <p class="text-sm">Cliquez ou glissez le <b>recto</b></p>
                            <p class="text-xs text-ink/45">PNG / JPG · max 5 Mo</p>
                        </div>
                        <div x-show="previews.recto" x-cloak class="flex items-center gap-3 p-1">
                            <img x-bind:src="previews.recto" alt="" class="h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-ink/10">
                            <div class="min-w-0"><p class="text-sm">Recto ajouté ✓</p><p class="text-xs text-ink/45">Cliquez pour changer</p></div>
                        </div>
                    </label>

                    {{-- Verso (si CNI) --}}
                    <label x-show="needsVerso()" x-cloak x-on:dragover.prevent x-on:drop.prevent="onDrop($event,'verso','verso')"
                           class="block cursor-pointer rounded-3xl border-2 border-dashed border-ink/15 bg-brand-50/40 p-3 transition-colors hover:border-brand-300">
                        <input x-ref="verso" type="file" name="doc_verso" accept="image/*" class="hidden" x-on:change="onFile($event,'verso')">
                        <div x-show="!previews.verso" class="flex flex-col items-center gap-2 py-6 text-center">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-brand-500 shadow-soft"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-6 w-6"><path d="M12 16V5m0 0L8 9m4-4 4 4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            <p class="text-sm">Cliquez ou glissez le <b>verso</b></p>
                            <p class="text-xs text-ink/45">PNG / JPG · max 5 Mo</p>
                        </div>
                        <div x-show="previews.verso" x-cloak class="flex items-center gap-3 p-1">
                            <img x-bind:src="previews.verso" alt="" class="h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-ink/10">
                            <div class="min-w-0"><p class="text-sm">Verso ajouté ✓</p><p class="text-xs text-ink/45">Cliquez pour changer</p></div>
                        </div>
                    </label>
                </div>
                <div class="mt-5 flex gap-2">
                    <button type="button" x-on:click="prev()" class="rounded-full border border-ink/15 px-5 py-3 text-sm hover:bg-brand-50">Retour</button>
                    <button type="button" x-on:click="next()" class="flex-1 rounded-full bg-ink px-6 py-3 text-sm text-brand-50 hover:bg-coal">Suivant</button>
                </div>
            </div>

            {{-- ÉTAPE 4 : selfie live --}}
            <div x-show="step===4" x-cloak class="rounded-4xl border border-ink/10 bg-white p-6 shadow-soft">
                <h2 class="text-base">Selfie en direct</h2>
                <p class="mt-1 text-sm text-ink/55">Prenez une photo de vous maintenant (pas d'upload).</p>
                <div class="mt-4 overflow-hidden rounded-3xl bg-ink/5">
                    <video x-ref="video" x-show="!selfie" autoplay playsinline muted class="aspect-square w-full object-cover"></video>
                    <img x-show="selfie" x-cloak x-bind:src="selfie" alt="selfie" class="aspect-square w-full object-cover">
                </div>
                <canvas x-ref="canvas" class="hidden"></canvas>
                <div class="mt-4 flex gap-2">
                    <button type="button" x-show="!selfie" x-on:click="capture()" class="flex-1 rounded-full bg-ink px-6 py-3 text-sm text-brand-50 hover:bg-coal">📸 Capturer</button>
                    <button type="button" x-show="selfie" x-cloak x-on:click="retake()" class="flex-1 rounded-full border border-ink/15 px-6 py-3 text-sm hover:bg-brand-50">Reprendre</button>
                </div>
                <div class="mt-3 flex gap-2">
                    <button type="button" x-on:click="prev()" class="rounded-full border border-ink/15 px-5 py-3 text-sm hover:bg-brand-50">Retour</button>
                    <button type="button" x-on:click="next()" class="flex-1 rounded-full bg-ink px-6 py-3 text-sm text-brand-50 hover:bg-coal disabled:opacity-50" x-bind:disabled="!selfie">Suivant</button>
                </div>
            </div>

            {{-- ÉTAPE 5 : photo avec le document --}}
            <div x-show="step===5" x-cloak class="rounded-4xl border border-ink/10 bg-white p-6 shadow-soft">
                <h2 class="text-base">Photo de vous avec le document</h2>
                <p class="mt-1 text-sm text-ink/55">Tenez votre <span x-text="docLabels[docType] || 'document'"></span> près de votre visage. Vous pouvez l'uploader.</p>
                <label x-on:dragover.prevent x-on:drop.prevent="onDrop($event,'selfieDoc','selfieDoc')"
                       class="mt-4 block cursor-pointer rounded-3xl border-2 border-dashed border-ink/15 bg-brand-50/40 p-3 transition-colors hover:border-brand-300">
                    <input x-ref="selfieDoc" type="file" name="selfie_doc" accept="image/*" class="hidden" x-on:change="onFile($event,'selfieDoc')">
                    <div x-show="!previews.selfieDoc" class="flex flex-col items-center gap-2 py-6 text-center">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-brand-500 shadow-soft"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-6 w-6"><path d="M12 16V5m0 0L8 9m4-4 4 4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <p class="text-sm">Cliquez ou glissez votre photo</p>
                        <p class="text-xs text-ink/45">Vous + le document · PNG / JPG · max 5 Mo</p>
                    </div>
                    <div x-show="previews.selfieDoc" x-cloak class="flex items-center gap-3 p-1">
                        <img x-bind:src="previews.selfieDoc" alt="" class="h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-ink/10">
                        <div class="min-w-0"><p class="text-sm">Photo ajoutée ✓</p><p class="text-xs text-ink/45">Cliquez pour changer</p></div>
                    </div>
                </label>
                <div class="mt-5 flex gap-2">
                    <button type="button" x-on:click="prev()" class="rounded-full border border-ink/15 px-5 py-3 text-sm hover:bg-brand-50">Retour</button>
                    <button type="submit" class="flex-1 rounded-full bg-brand-500 px-6 py-3 text-sm text-white hover:brightness-110">Soumettre la vérification</button>
                </div>
                <p class="mt-3 text-center text-xs text-ink/45">Validation en 5 h maximum.</p>
            </div>
