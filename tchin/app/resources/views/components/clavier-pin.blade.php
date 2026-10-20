{{-- Le clavier du Tchin PIN (ou la biométrie), 30 sept. 2026 ; composant depuis le 2 oct. 2026 :
     le même dans les fenêtres Retrait, Déplacer et Multi-envoi (l'état « rp » et les fonctions
     rp… du tableau de bord ; rp.sorte dit pour quoi). Pas encore de PIN : il le crée, deux fois. --}}
@props(['quand' => 'rp.ouvert', 'icone' => 'ui-retrait'])
<div x-show="{{ $quand }}" x-cloak {{ $attributes }}>
    <div class="flex items-center gap-3.5">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin :name="$icone" class="h-6 w-6" /></span>
        <div class="min-w-0">
            <h2 class="text-lg leading-snug" x-text="rp.mode === 'saisir' ? 'Tchin PIN' : (rp.etape === 1 ? 'Créez votre Tchin PIN' : 'Confirmez votre Tchin PIN')"></h2>
            <p class="text-[0.6667rem] text-ink/50" x-text="rp.mode === 'saisir' ? 'Tapez votre code pour confirmer ' + rpQuoi() : '6 chiffres qui confirmeront vos retraits et vos envois'"></p>
        </div>
    </div>
    <div x-show="rp.mode === 'saisir'" class="mt-4 flex justify-between gap-3 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
        <span class="text-ink/55" x-text="rpLibelle()"></span><span class="min-w-0 truncate text-right" x-text="rpResume()"></span>
    </div>
    <p x-show="rp.mode === 'creer'" class="mt-4 text-[0.7273rem] leading-relaxed text-ink/60"
       x-text="rp.etape === 1 ? 'Choisissez 6 chiffres faciles à retenir pour vous, difficiles à deviner pour les autres : pas de suite ni de chiffre répété.' : 'Tapez-les une deuxième fois.'"></p>
    <div class="mt-5 flex justify-center gap-[0.7273rem]" x-bind:class="{ 'rp-secoue': rp.secoue }">
        <template x-for="i in [1, 2, 3, 4, 5, 6]" :key="'rp' + i">
            <span class="h-[0.8485rem] w-[0.8485rem] rounded-full transition-colors"
                  x-bind:class="{ 'bg-red-500': rp.etat === 'erreur', 'bg-green-500': rp.etat === 'ok', 'bg-brand-500': !rp.etat && rp.code.length >= i, 'ring-[0.1212rem] ring-inset ring-ink/25': !rp.etat && rp.code.length < i }"></span>
        </template>
    </div>
    <p class="mt-2 min-h-[1.1515rem] text-center text-[0.7273rem]" x-bind:class="{ 'text-red-600': rp.etat === 'erreur', 'text-ink/55': rp.etat !== 'erreur' }"
       x-text="rp.message || (rp.attente ? (rp.mode === 'creer' && !rpCfg.defini ? 'Enregistrement…' : 'Vérification…') : '')"></p>
    <div class="mt-3 grid grid-cols-3 gap-2 transition-opacity" x-bind:class="{ 'pointer-events-none opacity-30': rp.attente || rp.etat }">
        <template x-for="k in ['1', '2', '3', '4', '5', '6', '7', '8', '9']" :key="'rpk' + k">
            <button type="button" x-on:click="rpTouche(k)" class="h-[3.0303rem] rounded-full bg-white text-xl ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95" x-text="k"></button>
        </template>
        <button type="button" x-show="rp.bio && rp.mode === 'saisir'" x-on:click="rpBio()" aria-label="Biométrie"
                class="grid h-[3.0303rem] place-items-center rounded-full bg-ink text-brand-50 transition hover:bg-coal active:scale-95">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-[1.4545rem] w-[1.4545rem]"><path d="M12 11v3m-4.5-5.5a5.5 5.5 0 0 1 9 0M5 12c0-3.9 3.1-7 7-7s7 3.1 7 7m-11 3.5c.3 1.3.8 2.5 1.5 3.5m5.5-6.5c0 2.6-.6 4.8-1.6 6.5M9 12a3 3 0 0 1 6 0" stroke-linecap="round"/></svg>
        </button>
        <span x-show="!(rp.bio && rp.mode === 'saisir')"></span>
        <button type="button" x-on:click="rpTouche('0')" class="h-[3.0303rem] rounded-full bg-white text-xl ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95">0</button>
        <button type="button" x-on:click="rpTouche('eff')" aria-label="Effacer" class="grid h-[3.0303rem] place-items-center rounded-full text-ink/60 transition hover:bg-white active:scale-95">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-[1.2121rem] w-[1.2121rem]"><path d="M9 6h11v12H9l-6-6 6-6zm3 3l5 6m0-6l-5 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </div>
    <button type="button" x-on:click="rpFermer()" x-bind:disabled="rp.attente" class="mt-4 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30 disabled:opacity-40">Retour</button>

</div>
