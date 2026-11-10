{{-- Le volet Claude : une seule discussion, partagée par tous les administrateurs, avec Claude sur le serveur wintg-fr1.
     Le fil est dessiné par resources/js/claude.js (aucun script dans la page). Les icônes servent de modèles au fil. --}}
<aside x-show="claude" x-cloak x-transition.opacity.duration.150ms
       class="sticky top-0 z-20 flex h-screen w-[30rem] shrink-0 flex-col border-l border-bord bg-surface">
    <div x-data="claudeVolet" class="relative flex min-h-0 flex-1 flex-col">
        <div class="flex h-14 shrink-0 items-center gap-3 border-b border-bord px-5">
            <img src="/img/claude-logo.svg" alt="Claude" class="h-[1.05rem] w-auto">
            <span x-bind:class="classeEtat" class="ml-1 flex items-center gap-1.5 rounded-full border border-bord px-2 py-0.5 text-[0.7rem] text-gris">
                <span x-bind:class="classePoint" class="size-1.5 rounded-full"></span><span x-text="libelleEtat"></span>
            </span>
            <button type="button" x-on:click="fermerClaude" aria-label="Fermer"
                    class="ml-auto grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
        </div>

        {{-- Le fil --}}
        <div x-ref="defile" x-on:scroll="defiler" class="cl-defile relative min-h-0 flex-1 overflow-y-auto">
            <div x-show="vide" class="flex h-full flex-col items-center justify-center gap-3 px-10 text-center">
                <img src="/img/claude-etincelle.svg" alt="" class="size-10">
                <p class="text-[1.05rem] font-semibold tracking-tight">Que fait-on sur le serveur ?</p>
                <p class="text-[0.8rem] text-gris">Claude lit librement. Chaque commande ou modification attend l'accord d'un administrateur. Tous les administrateurs voient cette discussion.</p>
            </div>
            <div x-ref="liste" class="flex flex-col gap-4 px-5 pt-5 pb-3"></div>
            <div x-show="reflechit" class="flex items-center gap-2 px-5 pb-4 text-[0.8rem] text-gris">
                <img src="/img/claude-etincelle.svg" alt="" class="cl-pulse size-4"> <span>Claude réfléchit…</span>
            </div>
        </div>
        <button type="button" x-show="boutonBas" x-cloak x-on:click="allerEnBas" aria-label="Aller en bas"
                class="absolute bottom-[9.5rem] left-1/2 z-10 grid size-8 -translate-x-1/2 place-items-center rounded-full border border-bord-fort bg-carte-2 text-gris shadow-lg transition hover:text-texte">
            <x-heroicon-o-arrow-down class="size-4" />
        </button>

        {{-- Sans clé ou service arrêté --}}
        <div x-show="sansCle" x-cloak class="mx-5 mb-3 flex items-center gap-3 rounded-xl border border-bord bg-carte p-3 text-[0.8rem]">
            <x-heroicon-o-key class="size-5 shrink-0 text-gris" />
            <span class="flex-1 text-gris">Ajoutez la clé API Claude dans la vue d'ensemble.</span>
            <a href="{{ route('tableau') }}" class="bouton bouton-petit">Ouvrir</a>
        </div>
        <div x-show="horsService" x-cloak class="mx-5 mb-3 flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1d0f0f] p-3 text-[0.8rem] text-red-200">
            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" />
            <span>Le service Claude ne répond pas sur le serveur.</span>
        </div>

        {{-- La saisie --}}
        <form x-on:submit.prevent="envoyer" class="shrink-0 px-4 pb-4">
            <div x-on:dragover.prevent="survol" x-on:dragleave="quitter" x-on:drop.prevent="deposer" x-bind:class="classeSaisie"
                 class="flex flex-col rounded-2xl border bg-carte transition">
                <div x-ref="apercus" class="flex flex-wrap gap-2 px-3 pt-3 empty:hidden"></div>
                <textarea x-ref="texte" x-on:input="ajuster" x-on:keydown="touche" x-on:paste="coller" rows="1" maxlength="20000"
                          placeholder="Écrire à Claude…" aria-label="Message pour Claude"
                          class="cl-texte-saisie max-h-[14rem] min-h-[2.9rem] w-full resize-none bg-transparent px-4 pt-3.5 pb-1 text-[0.88rem] leading-relaxed text-texte outline-none placeholder:text-gris-2"></textarea>
                <div class="flex items-center gap-2 px-2.5 pb-2.5">
                    <input x-ref="fichiers" x-on:change="choisir" type="file" accept="image/png,image/jpeg,image/gif,image/webp" multiple class="hidden">
                    <button type="button" x-on:click="parcourir" aria-label="Ajouter des images" title="Ajouter des images (5 au plus)"
                            class="grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte-2 hover:text-texte">
                        <x-heroicon-o-photo class="size-[1.15rem]" />
                    </button>
                    <span x-show="erreur" x-text="erreur" class="truncate text-[0.74rem] text-red-200"></span>
                    <span x-show="pasErreur" class="truncate text-[0.7rem] text-gris-2">Entrée pour envoyer, Maj + Entrée pour aller à la ligne</span>
                    <button type="button" x-show="occupe" x-on:click="arreter" aria-label="Arrêter" title="Arrêter Claude"
                            class="ml-auto grid size-8 shrink-0 place-items-center rounded-lg border border-bord-fort bg-carte-2 text-texte transition hover:bg-[#262626]">
                        <x-heroicon-s-stop class="size-4" />
                    </button>
                    <button type="submit" x-show="pasOccupe" x-bind:disabled="bloque" aria-label="Envoyer"
                            class="ml-auto grid size-8 shrink-0 place-items-center rounded-lg bg-[#d97757] text-white transition hover:bg-[#c96847] disabled:cursor-default disabled:opacity-35">
                        <x-heroicon-s-arrow-up class="size-4" />
                    </button>
                </div>
            </div>
        </form>

        {{-- Modèles d'icônes pour le fil (clonés par claude.js) --}}
        <template data-icone="commande"><x-heroicon-o-command-line class="size-4 shrink-0" /></template>
        <template data-icone="lire"><x-heroicon-o-document-text class="size-4 shrink-0" /></template>
        <template data-icone="modifier"><x-heroicon-o-pencil-square class="size-4 shrink-0" /></template>
        <template data-icone="chercher"><x-heroicon-o-magnifying-glass class="size-4 shrink-0" /></template>
        <template data-icone="web"><x-heroicon-o-globe-alt class="size-4 shrink-0" /></template>
        <template data-icone="liste"><x-heroicon-o-list-bullet class="size-4 shrink-0" /></template>
        <template data-icone="outil"><x-heroicon-o-wrench-screwdriver class="size-4 shrink-0" /></template>
        <template data-icone="bouclier"><x-heroicon-o-shield-exclamation class="size-[1.1rem] shrink-0" /></template>
        <template data-icone="question"><x-heroicon-o-chat-bubble-left-ellipsis class="size-[1.1rem] shrink-0" /></template>
        <template data-icone="ok"><x-heroicon-o-check-circle class="size-4 shrink-0" /></template>
        <template data-icone="non"><x-heroicon-o-x-circle class="size-4 shrink-0" /></template>
        <template data-icone="alerte"><x-heroicon-o-exclamation-triangle class="size-4 shrink-0" /></template>
        <template data-icone="arret"><x-heroicon-o-stop-circle class="size-4 shrink-0" /></template>
        <template data-icone="copier"><x-heroicon-o-clipboard-document class="size-3.5 shrink-0" /></template>
        <template data-icone="retirer"><x-heroicon-o-x-mark class="size-3 shrink-0" /></template>
    </div>
</aside>
