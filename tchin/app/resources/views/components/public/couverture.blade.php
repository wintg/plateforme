@props([
    // Le bloc sert aussi aux fiches de fonctionnalité : elles lui donnent leur
    // propre titre et leur propre phrase. Quand le bloc est seul sur la page,
    // son titre en devient le titre (h1) — sans quoi la page n'en aurait pas.
    'titre' => null,
    'texte' => null,
    'balise' => 'h2',
    // Le tarif à côté de chaque famille. L'accueil ne le montre pas : il
    // renvoie à la page Tarifs.
    'tarifs' => false,
    // « entree » : ce que le marchand encaisse. « sortie » : ce qu'il verse.
    'sens' => 'entree',
])

@php
    use App\Support\Couverture;

    // Les pays où Tchin travaille : App\Support\Pays.
    $listePays = \App\Support\Pays::actifs();

    // Les pays et, si la carte ou la crypto est ouverte, le globe : voir
    // App\Support\Couverture.
    $donnees = Couverture::donnees();
    $monde   = $donnees[Couverture::MONDE] ?? null;

    $premier     = $listePays->first()['code'] ?? 'TG';
    // Autant de colonnes que de pastilles (les pays, puis le globe).
    $colonnes    = $listePays->count() + ($monde ? 1 : 0);
    $totalMoyens = Couverture::nombre();
    $familles    = collect($donnees)->flatMap(fn ($e) => collect($e['familles'])->pluck('libelle'))->unique()->values();
@endphp

<section class="mx-auto w-[92%] py-10 lg:py-16"
         x-data="{
            pays: @js($premier),
            donnees: @js($donnees),
            tarifs: @js((bool) $tarifs),
            sortie: @js($sens === 'sortie'),

            /* La liste du sens demandé : ce qui encaisse, ou ce qui verse. */
            listes(code) {
                const d = this.donnees[code];
                return (this.sortie ? d?.sortie : d?.familles) ?? [];
            },
            petit: false,
            abrege: false,
            choisir(code) {
                this.pays = code;
                this.mesurer();
                this.$refs.carte.querySelectorAll('[data-pays]').forEach(
                    el => el.classList.toggle('actif', el.dataset.pays === code)
                );
            },

            /*
             * Même carte, deux cadrages.
             *
             * Sur grand écran elle sert de fond et montre le monde. Sur
             * téléphone, la bande est trop courte : nos pays y tiendraient
             * dans quelques pixels. On la lit donc par une fenêtre resserrée
             * sur eux, et un peu de leurs voisins — rien n'est redessiné,
             * seul le `viewBox` change.
             */
            cadrer() {
                const petit = window.innerWidth < 640;

                const svg = this.$refs.carte.querySelector('svg');
                if (svg) {
                    svg.setAttribute('viewBox', petit ? this.fenetre(svg) : '0 0 1600 1024');
                }

                this.petit = petit;
                this.mesurer();
            },

            /*
             * La fenêtre du téléphone, calculée plutôt qu'écrite : elle suit la
             * liste des pays allumés (App\Support\Pays). Le rectangle qui les
             * contient, élargi pour qu'ils prennent environ 45 % de la largeur,
             * aux proportions du cadre.
             */
            fenetre(svg) {
                const allumes = [...svg.querySelectorAll('.carte-pays')];
                if (! allumes.length) {
                    return '820 330 380 260';
                }
                let x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
                allumes.forEach(p => {
                    const b = p.getBBox();
                    x0 = Math.min(x0, b.x); y0 = Math.min(y0, b.y);
                    x1 = Math.max(x1, b.x + b.width); y1 = Math.max(y1, b.y + b.height);
                });
                const cadre = this.$refs.carte.getBoundingClientRect();
                const ratio = cadre.width && cadre.height ? cadre.width / cadre.height : 1.6;
                const l = Math.max((x1 - x0) / 0.45, (y1 - y0) / 0.62 * ratio);
                const h = l / ratio;
                return [(x0 + x1 - l) / 2, (y0 + y1 - h) / 2, l, h].map(v => v.toFixed(1)).join(' ');
            },

            /*
             * Noms complets ou abrégés ?
             *
             * Tous les logos sont toujours montrés. Ce sont les noms qui
             * cèdent : complets d'abord (« Mobile Money »), et abrégés
             * (« Mobile ») seulement si la ligne déborde. On mesure après
             * rendu : les familles passent-elles sur une seule ligne ?
             */
            mesurer() {
                const cadre = this.$refs.familles;
                if (! cadre) {
                    return;
                }

                this.abrege = false;
                this.$nextTick(() => {
                    const lignes = new Set([...cadre.children]
                        .filter(e => e.offsetParent !== null)
                        .map(e => e.offsetTop));
                    this.abrege = lignes.size > 1;
                });
            },
         }"
         x-init="choisir(pays); cadrer(); $nextTick(() => mesurer())"
         x-on:resize.window.debounce.150ms="cadrer()">

    <div class="relative overflow-hidden rounded-4xl bg-ink text-brand-50">

        {{-- Le conteneur n'est PAS positionné : c'est ce qui permet à la carte,
             une fois en `absolute`, de se caler sur le bloc entier et non sur
             la zone de texte. --}}
        <div class="flex flex-col p-6 sm:block sm:p-9 lg:p-12">

            {{-- ---------- La carte ----------
                 Écrite en premier : une fois positionnée, elle se peint sous
                 les éléments qui la suivent. `order-2` la redescend entre les
                 chiffres et le panneau sur téléphone. --}}
            <div class="relative order-2 -mx-6 mt-7 h-52 overflow-hidden sm:absolute sm:inset-0 sm:m-0 sm:h-auto"
                 x-ref="carte"
                 x-on:click="const c = $event.target.closest('[data-pays]'); if (c) choisir(c.dataset.pays)">
                <x-public.carte-afrique :pays="$listePays->pluck('code')->all()" />
            </div>

            {{-- Un texte posé sur une image ne se lit que si on lui prépare le
                 fond. Inutile sur téléphone : là, rien n'est écrit par-dessus. --}}
            <div class="pointer-events-none absolute inset-0 hidden bg-gradient-to-r from-ink/95 via-ink/40 to-transparent sm:block"></div>

            {{-- ---------- Titre et chiffres ---------- --}}
            <div class="relative order-1 flex flex-col gap-7 lg:flex-row lg:items-start lg:justify-between lg:gap-12">
                <div>
                    <{{ $balise }} class="max-w-lg text-balance text-[1.7rem] leading-[1.15] tracking-tight sm:text-4xl lg:text-[2.6rem]">
                        {{ $titre ?? 'Une couverture pensée pour l’Afrique de l’Ouest' }}
                    </{{ $balise }}>

                    @if ($texte)
                        <p class="mt-4 max-w-md text-pretty text-[0.9091rem] leading-relaxed text-brand-50/60">{{ $texte }}</p>
                    @endif
                </div>

                <div class="flex shrink-0 gap-8 lg:flex-col lg:gap-6 lg:text-right">
                    <div>
                        <p class="text-3xl tracking-tight text-brand-300 sm:text-4xl">{{ str_pad($listePays->count(), 2, '0', STR_PAD_LEFT) }}</p>
                        <p class="text-sm text-brand-50/80">pays couverts</p>
                        <p class="mt-1 max-w-[15rem] text-[0.7273rem] leading-relaxed text-brand-50/45 lg:ml-auto">{{ $listePays->pluck('name')->join(', ') }}</p>
                    </div>
                    <div>
                        <p class="text-3xl tracking-tight text-brand-300 sm:text-4xl">{{ $totalMoyens }}</p>
                        <p class="text-sm text-brand-50/80">moyens de paiement</p>
                        <p class="mt-1 max-w-[15rem] text-[0.7273rem] leading-relaxed text-brand-50/45 lg:ml-auto">{{ $familles->join(', ') }}</p>
                    </div>
                </div>
            </div>

            {{-- ---------- Le panneau ---------- --}}
            <div class="relative order-3 mt-7 w-full max-w-lg rounded-4xl bg-white p-5 text-ink sm:mt-14 sm:p-6">

                {{-- Les drapeaux, sur une seule ligne. Ce sont des fanions
                     découpés sur fond transparent : les enfermer dans un rond
                     ou un carré les ampute, donc on ne les enferme dans rien.

                     Sur téléphone, une grille d'autant de colonnes qu'il y a de
                     pastilles : elles se partagent la largeur du cadre, donc
                     elles y tiennent toujours, quel que soit l'écran. À partir
                     du format tablette, elles reprennent leur taille. Une pastille
                     ne dépasse jamais 2,5 rem : avec peu de pays, les colonnes
                     sont larges, et un drapeau étiré écraserait le panneau. --}}
                <div class="grid items-end gap-1.5 sm:flex sm:flex-wrap sm:justify-start sm:gap-2"
                     style="grid-template-columns: repeat({{ $colonnes }}, minmax(0, 1fr))">
                    @foreach ($listePays as $p)
                        <button type="button" x-on:click="choisir(@js($p['code']))"
                                x-bind:class="pays === @js($p['code'])
                                    ? 'scale-110 opacity-100'
                                    : 'opacity-60 hover:opacity-100'"
                                class="shrink-0 transition duration-200" title="{{ $p['name'] }}" aria-label="{{ $p['name'] }}">
                            <img src="{{ asset('images/country/'.$p['flag']) }}" alt=""
                                 class="block h-auto w-full max-w-[2.5rem] sm:h-10 sm:w-auto sm:max-w-none" loading="lazy">
                        </button>
                    @endforeach

                    {{-- Le globe : la carte et la crypto n'ont pas de pays. Il
                         n'existe que si l'une des deux est ouverte. --}}
                    @if ($monde)
                        <button type="button" x-on:click="choisir(@js(Couverture::MONDE))"
                                x-bind:class="pays === @js(Couverture::MONDE)
                                    ? 'scale-110 opacity-100'
                                    : 'opacity-60 hover:opacity-100'"
                                class="shrink-0 transition duration-200" title="International" aria-label="Paiements internationaux">
                            <svg viewBox="0 0 40 40" class="block h-auto w-full max-w-[2.5rem] sm:h-10 sm:w-10 sm:max-w-none" aria-hidden="true">
                                <circle cx="20" cy="20" r="19.5" fill="#161616"/>
                                <g fill="none" stroke="#F2A949" stroke-width="1.7">
                                    <circle cx="20" cy="20" r="12.5"/>
                                    <ellipse cx="20" cy="20" rx="5.5" ry="12.5"/>
                                    <path d="M7.5 20h25M9.6 13.8h20.8M9.6 26.2h20.8"/>
                                </g>
                            </svg>
                        </button>
                    @endif
                </div>

                <p class="mt-5 text-[0.9091rem]">
                    <span class="text-ink" x-text="donnees[pays]?.intro"></span>,
                    <span x-text="sortie ? 'vous pouvez envoyer de l\u2019argent vers\u00a0:' : 'vous pouvez recevoir des paiements\u00a0:'"></span>
                </p>

                {{-- Les familles côte à côte, chacune à la largeur de ses logos :
                     on les montre TOUS, jamais de « +2 ». Les noms s'abrègent si
                     la ligne déborde ; sur un écran très étroit, la ligne passe à
                     la suivante plutôt que de cacher un logo. --}}
                <div class="mt-3 flex flex-wrap gap-x-3 gap-y-3 rounded-3xl bg-ink/[.04] p-3.5 sm:gap-x-6 sm:p-4"
                     x-ref="familles">
                    <template x-for="f in listes(pays)" :key="f.cle">
                        <div>
                            <p class="whitespace-nowrap text-[0.6061rem] text-ink/45 sm:text-[0.6667rem] sm:uppercase sm:tracking-wider">
                                <span x-text="abrege ? f.court : f.libelle"></span>
                                <template x-if="tarifs && f.taux">
                                    <span class="text-brand-500" x-text="' · ' + f.taux"></span>
                                </template>
                            </p>

                            {{-- Ils se chevauchent, séparés par un liseré blanc :
                                 un tiers de place gagné sans rien rapetisser. --}}
                            <div class="mt-1.5 flex -space-x-2 sm:-space-x-2.5">
                                <template x-for="m in f.moyens" :key="m.nom">
                                    <span class="grid h-6 w-6 shrink-0 place-items-center overflow-hidden rounded-full bg-white ring-2 ring-white sm:h-9 sm:w-9"
                                          :title="m.nom">
                                        <template x-if="m.img">
                                            {{-- Tous les logos sont des tuiles carrées à fond
                                                 plein : elles remplissent le rond, aucune
                                                 exception à traiter. --}}
                                            <img :src="m.img" :alt="m.nom" class="h-full w-full object-cover">
                                        </template>
                                        <template x-if="! m.img">
                                            <span class="text-[0.5455rem] text-ink/45" x-text="m.nom.charAt(0)"></span>
                                        </template>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>

                    <p x-show="! listes(pays).length" x-cloak class="text-[0.7879rem] text-ink/45"
                       x-text="sortie ? 'Aucun versement possible ici pour l\u2019instant.' : 'Aucun moyen d\u2019encaissement ouvert ici pour l\u2019instant.'"></p>
                </div>

                {{-- Devise et versements : deux faits courts, côte à côte. --}}
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-3xl bg-ink/[.04] p-4">
                        <p class="text-[0.7273rem] uppercase tracking-wider text-ink/45">Devise</p>
                        <p class="mt-1 text-[0.9091rem]" x-text="donnees[pays]?.devise"></p>
                    </div>
                    <div class="rounded-3xl bg-ink/[.04] p-4">
                        <p class="text-[0.7273rem] uppercase tracking-wider text-ink/45" x-text="sortie ? 'Encaissements depuis' : 'Versements vers'"></p>
                        <p class="mt-1 text-[0.9091rem]"
                           x-text="((sortie ? donnees[pays]?.encaisse : donnees[pays]?.versement) ?? []).join(', ') || 'aucun pour l\u2019instant'"></p>
                    </div>
                </div>

                {{-- Cette note n'a d'objet que si une carte est montrée : elle
                     paraît et disparaît avec la famille. --}}
                <p x-show="! sortie && (donnees[pays]?.familles ?? []).some(f => f.cle === 'card')" x-cloak
                   class="mt-4 text-[0.7273rem] leading-relaxed text-ink/45">
                    Une carte encaisse mais ne verse jamais : aucun réseau de carte ne reverse vers un porteur.
                </p>
            </div>
        </div>
    </div>
</section>
