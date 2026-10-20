{{-- Le fil de Letou (ordinateur : panneau ; téléphone : feuille). --}}
<div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-3" x-ref="{{ $ref }}">
    <template x-for="(m, i) in fil" :key="i">
        <div x-bind:class="{ 'flex justify-end': m.role === 'user' }">
            <div class="rounded-3xl px-3.5 py-2 text-[0.7879rem] leading-snug" x-bind:class="{ 'bg-ink text-brand-50 rounded-br-md': m.role === 'user', 'bg-white text-ink rounded-bl-md ring-1 ring-ink/10': m.role !== 'user' }" style="max-width: 88%">
                <span x-text="m.texte" style="white-space: pre-line"></span>
                <span x-show="m.id && m.avis === undefined" class="mt-1.5 flex gap-1.5">
                    <button type="button" x-on:click="noter(m, true)" class="rounded-full bg-ink/5 px-2 py-0.5 text-[0.6667rem]">Utile</button>
                    <button type="button" x-on:click="noter(m, false)" class="rounded-full bg-ink/5 px-2 py-0.5 text-[0.6667rem]">Pas utile</button>
                </span>
            </div>
        </div>
    </template>
    <p x-show="attente" class="text-[0.7273rem] text-ink/45">Letou réfléchit…</p>
</div>
<form x-on:submit.prevent="envoyer()" class="flex items-center gap-2 border-t border-ink/10 p-2" x-show="cfgL.chat">
    <input x-model="question" maxlength="600" placeholder="Votre question sur le paiement" class="min-w-0 flex-1 rounded-full bg-white px-3.5 py-2 text-[0.7879rem] outline-none ring-1 ring-ink/10 focus:ring-ink/30">
    <button type="submit" x-bind:disabled="!question.trim() || attente" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
</form>
