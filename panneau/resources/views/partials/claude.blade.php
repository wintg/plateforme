{{-- Le volet Claude : une seule discussion, partagée par tous les administrateurs, avec Claude sur le serveur wintg-fr1.
     Le fil, les feuilles et les demandes d'accord sont dessinés par resources/js/claude.js (aucun script dans la page). --}}
<aside x-show="claude" x-cloak x-transition.opacity.duration.150ms
       class="sticky top-0 z-20 flex h-screen w-[30rem] shrink-0 flex-col border-l border-bord bg-surface">
    <div x-data="claudeVolet" x-on:keydown.escape.window="echap" class="relative flex min-h-0 flex-1 flex-col">
        <div class="flex h-14 shrink-0 items-center gap-2 border-b border-bord pr-3 pl-5">
            <img src="/img/claude-logo.svg" alt="Claude" class="h-[1.05rem] w-auto">
            <span x-bind:class="classeEtat" class="ml-2 flex items-center gap-1.5 rounded-full border border-bord px-2 py-0.5 text-[0.7rem] whitespace-nowrap text-gris">
                <span x-bind:class="classePoint" class="size-1.5 rounded-full"></span><span x-text="libelleEtat"></span>
            </span>
            <div class="ml-auto flex items-center gap-0.5">
                <button type="button" x-on:click="ouvrirUtilisation" title="Utilisation" aria-label="Utilisation"
                        class="grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                    <x-heroicon-o-chart-bar class="size-[1.1rem]" />
                </button>
                <button type="button" x-on:click="ouvrirTaches" title="Tâches planifiées" aria-label="Tâches planifiées"
                        class="relative grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                    <x-heroicon-o-calendar-days class="size-[1.1rem]" />
                    <span x-show="tacheEnCours" x-cloak class="cl-pulse absolute top-1.5 right-1.5 size-1.5 rounded-full bg-[#d97757]"></span>
                </button>
                <button type="button" x-on:click="ouvrirConnecteurs" title="Connecteurs" aria-label="Connecteurs"
                        class="grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                    <x-heroicon-o-puzzle-piece class="size-[1.1rem]" />
                </button>
                <button type="button" x-on:click="ouvrirMemoire" title="Mémoire" aria-label="Mémoire"
                        class="grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                    <x-heroicon-o-light-bulb class="size-[1.1rem]" />
                </button>
                <button type="button" x-on:click="fermerClaude" aria-label="Fermer"
                        class="grid size-8 place-items-center rounded-lg text-gris transition hover:bg-carte hover:text-texte">
                    <x-heroicon-o-x-mark class="size-5" />
                </button>
            </div>
        </div>

        {{-- Le fil --}}
        <div x-ref="defile" x-on:scroll="defiler" class="cl-defile relative min-h-0 flex-1 overflow-y-auto">
            <div x-show="vide" class="flex h-full flex-col items-center justify-center gap-3 px-10 text-center">
                <img src="/img/claude-etincelle.svg" alt="" class="size-10">
                <p class="text-[1.05rem] font-semibold tracking-tight">Que fait-on sur le serveur ?</p>
                <p class="text-[0.8rem] text-gris">Tous les administrateurs voient cette discussion. Joignez des images ou des fichiers avec le « + ».</p>
            </div>
            <div x-ref="liste" class="flex flex-col gap-4 px-5 pt-5 pb-3"></div>
            <div x-show="reflechit" class="flex items-center gap-2 px-5 pb-4 text-[0.8rem] text-gris">
                <img src="/img/claude-etincelle.svg" alt="" class="cl-pulse size-4"> <span>Claude réfléchit…</span>
            </div>
        </div>
        <button type="button" x-show="boutonBas" x-cloak x-on:click="allerEnBas" aria-label="Aller en bas"
                class="absolute bottom-[10.5rem] left-1/2 z-10 grid size-8 -translate-x-1/2 place-items-center rounded-full border border-bord-fort bg-carte-2 text-gris shadow-lg transition hover:text-texte">
            <x-heroicon-o-arrow-down class="size-4" />
        </button>

        <div x-show="sansCle" x-cloak class="mx-5 mb-3 flex items-center gap-3 rounded-xl border border-bord bg-carte p-3 text-[0.8rem] text-gris">
            <x-heroicon-o-key class="size-5 shrink-0" />
            <span>La clé API Claude manque sur le serveur.</span>
        </div>
        <div x-show="horsService" x-cloak class="mx-5 mb-3 flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1d0f0f] p-3 text-[0.8rem] text-red-200">
            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" />
            <span>Le service Claude ne répond pas sur le serveur.</span>
        </div>

        {{-- Une demande d'accord : elle prend la place de la saisie (comme Claude Code) --}}
        <div x-show="accordOuvert" x-cloak class="shrink-0 px-4 pb-4">
            <div x-ref="accord" class="cl-accord"></div>
            <p x-show="erreur" x-text="erreur" class="mt-1.5 truncate px-1 text-[0.74rem] text-red-200"></p>
        </div>

        {{-- La saisie --}}
        <form x-show="pasAccord" x-on:submit.prevent="envoyer" class="shrink-0 px-4 pb-4">
            <div x-on:dragover.prevent="survol" x-on:dragleave="quitter" x-on:drop.prevent="deposer" x-bind:class="classeSaisie"
                 class="flex flex-col rounded-2xl border bg-carte transition">
                <div x-ref="apercus" class="flex flex-wrap gap-2 px-3 pt-3 empty:hidden"></div>
                <textarea x-ref="texte" x-on:input="ajuster" x-on:keydown="touche" x-on:paste="coller" rows="1" maxlength="20000"
                          placeholder="Écrire à Claude…" aria-label="Message pour Claude"
                          class="max-h-[14rem] min-h-[2.9rem] w-full resize-none bg-transparent px-4 pt-3.5 pb-1 text-[0.88rem] leading-relaxed text-texte outline-none placeholder:text-gris-2"></textarea>
                <div class="flex items-center gap-1 px-2.5 pb-2.5">
                    <input x-ref="images" x-on:change="choisir" type="file" accept="image/*" multiple class="hidden">
                    <input x-ref="fichiers" x-on:change="choisir" type="file" multiple class="hidden">
                    <button type="button" x-on:click="ouvrirAjout" aria-label="Joindre" title="Photo, images ou fichiers (10 au plus)"
                            class="grid size-8 shrink-0 place-items-center rounded-lg border border-bord text-gris transition hover:bg-carte-2 hover:text-texte">
                        <x-heroicon-o-plus class="size-[1.1rem]" />
                    </button>
                    <button type="button" x-on:click="ouvrirMode" title="Autorisations" class="cl-puce-bouton">
                        <x-heroicon-o-shield-check class="size-3.5 shrink-0" /><span x-text="libelleMode"></span><x-heroicon-o-chevron-up class="size-3 shrink-0" />
                    </button>
                    <button type="button" x-on:click="ouvrirModele" title="Modèle" class="cl-puce-bouton ml-auto min-w-0">
                        <span x-text="libelleModele" class="truncate"></span><x-heroicon-o-chevron-up class="size-3 shrink-0" />
                    </button>
                    <button type="button" x-on:click="ouvrirEffort" title="Effort" class="cl-puce-bouton">
                        <span x-text="libelleEffort"></span><x-heroicon-o-chevron-up class="size-3 shrink-0" />
                    </button>
                    <button type="button" x-show="occupe" x-on:click="arreter" aria-label="Arrêter" title="Arrêter Claude"
                            class="grid size-8 shrink-0 place-items-center rounded-lg border border-bord-fort bg-carte-2 text-texte transition hover:bg-[#262626]">
                        <x-heroicon-s-stop class="size-4" />
                    </button>
                    <button type="submit" x-show="pasOccupe" x-bind:disabled="bloque" aria-label="Envoyer"
                            class="grid size-8 shrink-0 place-items-center rounded-lg bg-[#d97757] text-white transition hover:bg-[#c96847] disabled:cursor-default disabled:opacity-35">
                        <x-heroicon-s-arrow-up class="size-4" />
                    </button>
                </div>
            </div>
            <p x-show="erreur" x-text="erreur" class="mt-1.5 truncate px-1 text-[0.74rem] text-red-200"></p>
        </form>

        {{-- Feuille (bas du volet) : Joindre, Autorisations, Modèle, Effort, Utilisation, Tâches, Mémoire, Photo --}}
        <div x-show="feuilleOuverte" x-cloak x-transition.opacity.duration.150ms x-on:click.self="fermerFeuille" class="cl-voile">
            <div class="cl-feuille">
                <div class="px-5 pt-4 pb-3">
                    <h2 x-text="titreFeuille" class="text-[1rem] font-semibold tracking-tight"></h2>
                </div>
                <div x-ref="feuille" class="cl-defile min-h-0 flex-1 overflow-y-auto px-5 pb-2"></div>
                <div class="px-5 pt-2 pb-4">
                    <button type="button" x-on:click="fermerFeuille" class="bouton w-full">Fermer</button>
                </div>
            </div>
        </div>

        {{-- Modèles d'icônes (Heroicons), clonés par claude.js --}}
        @foreach ([
            'commande' => 'command-line', 'lire' => 'document-text', 'modifier' => 'pencil-square', 'chercher' => 'magnifying-glass',
            'web' => 'globe-alt', 'liste' => 'list-bullet', 'outil' => 'wrench-screwdriver', 'navigateur' => 'window',
            'competence' => 'academic-cap', 'docs' => 'book-open', 'question' => 'chat-bubble-left-ellipsis', 'ok' => 'check-circle',
            'non' => 'x-circle', 'alerte' => 'exclamation-triangle', 'arret' => 'stop-circle', 'copier' => 'clipboard-document',
            'retirer' => 'x-mark', 'camera' => 'camera', 'image' => 'photo', 'trombone' => 'paper-clip', 'fichier' => 'document',
            'tableur' => 'table-cells', 'code' => 'code-bracket', 'archive' => 'archive-box', 'video' => 'film', 'son' => 'musical-note',
            'telecharger' => 'arrow-down-tray', 'ouvrir' => 'arrow-top-right-on-square', 'reglage' => 'adjustments-horizontal',
            'drapeau' => 'flag', 'ampoule' => 'light-bulb', 'horloge' => 'clock', 'jouer' => 'play', 'calendrier' => 'calendar-days',
            'coche' => 'check-circle', 'plan' => 'map', 'bouclier' => 'shield-exclamation', 'tache' => 'cpu-chip', 'main' => 'hand-raised',
            'eclair' => 'bolt', 'agent' => 'user-group', 'envoyer' => 'arrow-up', 'attente' => 'clock', 'cerveau' => 'light-bulb',
            'puce' => 'cpu-chip', 'etoile' => 'sparkles', 'fusee' => 'rocket-launch', 'feuille' => 'beaker', 'fleche' => 'chevron-right', 'prise' => 'puzzle-piece', 'cle' => 'key', 'navigateur2' => 'computer-desktop', 'serveur' => 'server-stack', 'github' => 'code-bracket-square',
        ] as $nom => $heroicone)
            <template data-icone="{{ $nom }}"><x-dynamic-component :component="'heroicon-o-'.$heroicone" class="size-4 shrink-0" /></template>
        @endforeach
    </div>
</aside>
