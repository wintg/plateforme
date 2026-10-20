@php
    /*
     * L'éditeur des formulaires de paiement (v2 du 18 oct. 2026, comme celui de l'espace Wintg) :
     * la toile montre le formulaire TEL QUE LE CLIENT LE VOIT ; toucher une question ouvre sa feuille
     * de réglages (type, texte, options, obligatoire, ordre) ; le « + » flottant ouvre la feuille
     * des types à ajouter. Pas de barre de navigation ici, pas d'aperçu séparé.
     * Types : App\Support\FormulairePaiement. Un formulaire a toujours un prix fixe.
     */
    $types = collect(\App\Support\FormulairePaiement::TYPES)->map(fn ($t, $k) => ['cle' => $k, 'nom' => $t[0], 'options' => \App\Support\FormulairePaiement::aOptions($k)])->values();
    $fichiers = collect(\App\Support\FormulairePaiement::FICHIERS)->map(fn ($f, $k) => ['cle' => $k, 'nom' => $f[0]])->values();
    $icones = [
        'court' => 'M5 9h14M5 15h9', 'long' => 'M5 7h14M5 12h14M5 17h9', 'email' => 'M4 7l8 6 8-6M4 6h16v12H4z',
        'telephone' => 'M8 3h8v18H8zM11 18h2', 'nombre' => 'M9 4 7 20M17 4l-2 16M4 9h16M3 15h16', 'date' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
        'choix' => 'M12 12m-3 0a3 3 0 1 0 6 0a3 3 0 1 0-6 0M12 12m-8 0a8 8 0 1 0 16 0a8 8 0 1 0-16 0', 'cases' => 'M4 4h16v16H4zM8 12l3 3 5-6',
        'liste' => 'M4 6h16v12H4zM14 11l2 2 2-2', 'ouinon' => 'M7 12h10M4 7h16v10H4z', 'texte' => 'M5 5h14M12 5v14',
        'echelle' => 'M4 12h16M6 9v6M12 9v6M18 9v6', 'etoiles' => 'M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z',
        'satisfaction' => 'M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0-18 0M8.5 14.5c1.8 2 5.2 2 7 0M9 9.5h.01M15 9.5h.01', 'nps' => 'M4 17h3v3H4zM10.5 12h3v8h-3zM17 6h3v14h-3z',
        'curseur' => 'M4 12h16M14 12m-2.5 0a2.5 2.5 0 1 0 5 0a2.5 2.5 0 1 0-5 0', 'heure' => 'M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0-18 0M12 7v5l3 2',
        'grille' => 'M4 4h16v16H4zM4 10h16M4 15h16M10 4v16', 'grille_cases' => 'M4 4h16v16H4zM4 12h16M12 4v16M7 7.5l1.2 1.2L10 6.5',
        'classement' => 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01', 'fichier' => 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M12 18v-6M9.5 14.5 12 12l2.5 2.5',
    ];
@endphp
<x-layouts.app title="{{ $lien ? 'Modifier le formulaire' : 'Nouveau formulaire' }}" mainPb="pb-28">
<x-slot:mobileBar></x-slot:mobileBar>
<div class="mx-auto w-full max-w-md pb-6 lg:max-w-2xl" x-data="editeurFormulaire(@js($donnees), @js($types))" x-on:keydown.escape.window="feuille = null">
    <form method="POST" action="{{ route('liens.formulaires.enregistrer') }}" enctype="multipart/form-data" x-on:submit="envoi = true">
        @csrf
        <input type="hidden" name="token" x-bind:value="f.token">
        <input type="hidden" name="questions" x-bind:value="JSON.stringify(f.questions)">
        <input type="hidden" name="payment_methods" x-bind:value="f.payment_methods">
        <input type="hidden" name="env" x-bind:value="f.env">

        {{-- En-tête --}}
        <div class="flex items-center gap-2">
            <a href="{{ route('links') }}" aria-label="Mes liens" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <h1 class="min-w-0 flex-1 truncate text-[1.0909rem] lg:text-xl">{{ $lien ? 'Modifier le formulaire' : 'Nouveau formulaire' }}</h1>
            <button type="submit" x-bind:disabled="!pret() || envoi" x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': pret() && !envoi, 'cursor-not-allowed bg-ink/20 text-ink/40': !pret() || envoi }"
                    class="h-9 shrink-0 rounded-full px-4 text-[0.7273rem] transition-colors" x-text="envoi ? 'Enregistrement…' : 'Enregistrer'"></button>
        </div>
        @if ($errors->any())<p class="mt-3 rounded-2xl bg-red-50 px-4 py-2.5 text-[0.7879rem] text-red-600">{{ $errors->first() }}</p>@endif

        <div class="mt-4 space-y-3">
            {{-- La tête : image, titre, description, prix, moyens, test/réel --}}
            <div class="overflow-hidden rounded-4xl bg-white ring-1 ring-ink/10">
                <div class="relative bg-ink px-4 pb-4 pt-4 text-brand-50">
                    <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 40% auto repeat; opacity: .06"></span>
                    <div class="relative flex items-center gap-3">
                        <label class="relative grid h-12 w-12 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-full bg-brand-50/10 ring-1 ring-brand-50/20 transition hover:ring-brand-50/50">
                            <input type="file" name="logo" accept="image/*" class="hidden" x-on:change="choisirImage($event)">
                            <img x-show="f.logo" x-cloak x-bind:src="f.logo" alt="" class="absolute inset-0 h-full w-full object-cover">
                            <svg x-show="!f.logo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5 text-brand-50/50"><path d="M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-1.5-1.5 1-1a2 2 0 0 1 2.8 0L20 14M5 19h14a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </label>
                        <input name="title" x-model="f.title" maxlength="80" placeholder="Titre du formulaire" class="min-w-0 flex-1 bg-transparent text-[1.0909rem] text-brand-50 outline-none placeholder:text-brand-50/35">
                    </div>
                    <textarea name="description" x-model="f.description" maxlength="255" rows="2" placeholder="Description : ce que paie le client" style="resize: none" class="relative mt-3 w-full rounded-3xl bg-brand-50/10 px-4 py-2.5 text-sm text-brand-50 outline-none placeholder:text-brand-50/35"></textarea>
                </div>
                <div class="p-4">
                    <div class="flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <span class="text-[0.6667rem] text-ink/55">Prix (fixe)</span>
                            <div class="flex items-baseline gap-2">
                                <input type="number" inputmode="numeric" name="amount" x-model="f.amount" min="100" placeholder="0" class="w-full bg-transparent text-2xl tracking-tight outline-none">
                                <span class="shrink-0 text-sm text-ink/45">FCFA</span>
                            </div>
                        </div>
                        <div class="grid shrink-0 grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
                            <button type="button" x-on:click="f.env = 'sandbox'" class="rounded-full px-3 py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-amber-100 text-amber-800': f.env === 'sandbox', 'text-ink/60': f.env !== 'sandbox' }">Test</button>
                            <button type="button" x-on:click="f.env = 'live'" class="rounded-full px-3 py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': f.env === 'live', 'text-ink/60': f.env !== 'live' }">Réel</button>
                        </div>
                    </div>
                    <div class="mt-3 flex gap-2">
                        <template x-for="m in [['momo', 'Mobile Money'], ['crypto', 'Crypto']]" :key="m[0]">
                            <button type="button" x-on:click="basculerMoyen(m[0])" class="flex flex-1 items-center justify-center gap-1.5 rounded-full py-2 text-[0.7273rem] ring-1 transition"
                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': moyenA(m[0]), 'bg-white ring-ink/15 hover:ring-ink/30': !moyenA(m[0]) }">
                                <svg x-show="moyenA(m[0])" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span x-text="m[1]"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Les questions, comme le client les voit ; un toucher ouvre leurs réglages. --}}
            <template x-for="(q, i) in f.questions" :key="q.id">
                <button type="button" x-on:click="editer(q.id)" class="block w-full rounded-4xl bg-white p-4 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                    <div class="flex items-start gap-2">
                        <span x-show="q.type !== 'texte'" class="mt-0.5 shrink-0 text-[0.7273rem] text-ink/35" x-text="numero(i) + '.'"></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[0.9091rem]" x-bind:class="{ 'text-ink/60': q.type === 'texte' }">
                                <span x-text="q.label || (q.type === 'texte' ? 'Votre texte' : 'Votre question')" x-bind:class="{ 'text-ink/35': !q.label }"></span><span x-show="q.requis" class="text-red-500"> *</span>
                            </p>
                            <p x-show="q.aide" class="text-[0.7273rem] text-ink/50" x-text="q.aide"></p>
                        </div>
                        <span class="flex shrink-0 items-center gap-1 rounded-full bg-ink/5 px-2 py-0.5 text-[0.6061rem] text-ink/55">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3"><path x-bind:d="icones[q.type]"/></svg>
                            <span x-text="nomType(q.type)"></span>
                        </span>
                    </div>
                    <div class="mt-2" x-show="q.type !== 'texte'">
                        <template x-if="['court', 'long', 'email', 'telephone', 'nombre', 'date', 'heure'].includes(q.type)"><div class="h-9 rounded-full bg-brand-50" x-bind:class="{ 'h-16 rounded-3xl': q.type === 'long' }"></div></template>
                        <template x-if="q.type === 'echelle'"><div><div class="flex gap-1"><template x-for="n in plage(q.min ?? 1, q.max ?? 5)" :key="'e' + n"><span class="min-w-0 flex-1 rounded-full bg-brand-50 py-1.5 text-center text-[0.7273rem]" x-text="n"></span></template></div><div class="mt-1 flex justify-between text-[0.6061rem] text-ink/45"><span x-text="q.gauche"></span><span x-text="q.droite"></span></div></div></template>
                        <template x-if="q.type === 'etoiles'"><div class="flex gap-1 text-ink/20"><template x-for="n in plage(1, q.max ?? 5)" :key="'s' + n"><svg viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/></svg></template></div></template>
                        <template x-if="q.type === 'satisfaction'"><div class="grid gap-1 text-center text-xl" style="grid-template-columns: repeat(5, minmax(0, 1fr))"><span>😞</span><span>🙁</span><span>😐</span><span>🙂</span><span>😄</span></div></template>
                        <template x-if="q.type === 'nps'"><div class="grid gap-0.5" style="grid-template-columns: repeat(11, minmax(0, 1fr))"><template x-for="n in plage(0, 10)" :key="'n' + n"><span class="rounded-full bg-brand-50 py-1 text-center text-[0.6061rem]" x-text="n"></span></template></div></template>
                        <template x-if="q.type === 'curseur'"><div class="flex items-center gap-2"><span class="h-1.5 min-w-0 flex-1 rounded-full bg-brand-500/40"></span><span class="shrink-0 text-[0.7273rem] text-ink/50" x-text="(q.min ?? 0) + ' à ' + (q.max ?? 100) + (q.unite ? ' ' + q.unite : '')"></span></div></template>
                        <template x-if="q.type === 'grille' || q.type === 'grille_cases'"><div class="space-y-1"><template x-for="l in (q.lignes || [])" :key="'gl' + l.id"><div class="flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1.5 text-[0.7273rem]"><span class="min-w-0 flex-1 truncate" x-text="l.label || 'Ligne'"></span><span class="shrink-0 truncate text-ink/40" x-text="(q.colonnes || []).map((c) => c.label).join(' · ')"></span></div></template></div></template>
                        <template x-if="q.type === 'classement'"><div class="space-y-1"><template x-for="(o, k) in q.options" :key="'cl' + o.id"><div class="flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1.5 text-sm"><span class="text-ink/40" x-text="(k + 1) + '.'"></span><span x-text="o.label || 'Élément'"></span></div></template></div></template>
                        <template x-if="q.type === 'fichier'"><div class="flex items-center gap-2 rounded-full bg-brand-50 px-3 py-2 text-[0.7879rem] text-ink/50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg><span x-text="'Choisir un fichier (' + nomFichier(q.accepte) + ')'"></span></div></template>
                        <template x-if="q.type === 'ouinon'"><div class="grid grid-cols-2 gap-2"><span class="rounded-full bg-brand-50 py-2 text-center text-sm">Oui</span><span class="rounded-full bg-brand-50 py-2 text-center text-sm">Non</span></div></template>
                        <template x-if="q.type === 'liste'"><div class="flex items-center justify-between rounded-full bg-brand-50 px-4 py-2 text-sm text-ink/50"><span>Choisir…</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></template>
                        <template x-if="q.type === 'choix' || q.type === 'cases'">
                            <div class="space-y-1.5">
                                <template x-for="o in q.options" :key="'p' + o.id">
                                    <div class="flex items-center gap-2.5 rounded-full bg-brand-50 px-3 py-2 text-sm">
                                        <span class="h-3.5 w-3.5 shrink-0 ring-1 ring-ink/40" x-bind:class="{ 'rounded-full': q.type === 'choix', 'rounded': q.type === 'cases' }"></span>
                                        <span x-text="o.label || 'Option'" x-bind:class="{ 'text-ink/35': !o.label }"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </button>
            </template>
            <p x-show="!f.questions.length" class="py-6 text-center text-sm text-ink/50">Ajoutez votre première question avec le bouton en bas.</p>
            {{-- Sur ordinateur, le bouton reste dans la page (le « + » flottant est pour le téléphone). --}}
            <button type="button" x-on:click="feuille = 'ajout'" class="hidden w-full items-center justify-center gap-2 rounded-4xl border border-dashed border-ink/25 py-3 text-sm transition hover:border-ink/50 lg:flex">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                Ajouter une question
            </button>
        </div>
    </form>

    {{-- Le « + » flottant : la feuille des types à ajouter. --}}
    <button type="button" x-on:click="feuille = 'ajout'"
            class="fixed flex items-center justify-center gap-2 rounded-full bg-brand-500 py-3.5 text-sm text-ink shadow-warm transition hover:brightness-105 lg:hidden" style="left: 4%; right: 4%; bottom: 1rem; z-index: 60">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
        Ajouter une question
    </button>

    {{-- Feuille : ajouter --}}
    <div x-show="feuille === 'ajout'" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="feuille = null">
            <div x-on:click.stop class="mx-auto flex w-full max-w-sm flex-col rounded-4xl border border-ink/10 bg-brand-50 p-4 shadow-warm" style="max-height: 70vh">
                <div class="flex shrink-0 items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-500 text-ink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg></span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Ajouter</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">Quel genre de question ?</p>
                    </div>
                </div>
                <div class="mt-3 grid min-h-0 flex-1 gap-1 overflow-y-auto" style="grid-template-columns: repeat(2, minmax(0, 1fr))">
                    <template x-for="t in types" :key="'a' + t.cle">
                        <button type="button" x-on:click="ajouter(t.cle)" class="flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-left ring-1 ring-ink/10 transition hover:ring-ink/30">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-ink/70"><path x-bind:d="icones[t.cle]"/></svg>
                            <span class="min-w-0 truncate text-[0.7273rem]" x-text="t.nom"></span>
                        </button>
                    </template>
                </div>
                <button type="button" x-on:click="feuille = null" class="mt-3 w-full shrink-0 rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Feuille : régler une question --}}
    <div x-show="feuille === 'question'" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="feuille = null">
            <div x-on:click.stop class="mx-auto w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" style="max-height: 70vh">
                <template x-if="q()">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path x-bind:d="icones[q().type]"/></svg></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-base leading-tight" x-text="q().type === 'texte' ? 'Le texte' : 'La question ' + numero(index())"></p>
                                <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50" x-text="nomType(q().type)"></p>
                            </div>
                        </div>

                        {{-- Le type --}}
                        <div class="mt-4 flex gap-1.5 overflow-x-auto pb-1">
                            <template x-for="t in types" :key="'t' + t.cle">
                                <button type="button" x-on:click="changerType(q(), t.cle)" class="flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-[0.7273rem] ring-1 transition"
                                        x-bind:class="{ 'bg-ink text-brand-50 ring-ink': q().type === t.cle, 'bg-white ring-ink/10 hover:ring-ink/30': q().type !== t.cle }">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path x-bind:d="icones[t.cle]"/></svg>
                                    <span x-text="t.nom"></span>
                                </button>
                            </template>
                        </div>

                        <div class="mt-2 space-y-2">
                            <input x-model="q().label" maxlength="200" x-bind:placeholder="q().type === 'texte' ? 'Votre texte' : 'La question'" class="w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                            <input x-show="q().type !== 'texte'" x-model="q().aide" maxlength="300" placeholder="Une précision (facultatif)" class="w-full rounded-full bg-white px-4 py-2.5 text-[0.7879rem] outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                        </div>

                        {{-- Les options --}}
                        <div x-show="aOptions(q())" class="mt-3 rounded-3xl bg-white p-3 ring-1 ring-ink/10">
                            <p class="px-1 text-[0.6667rem] text-ink/50">Les choix</p>
                            <div class="mt-1.5 space-y-1.5">
                                <template x-for="(o, j) in q().options" :key="o.id">
                                    <div class="flex items-center gap-2">
                                        <span class="h-3.5 w-3.5 shrink-0 ring-1 ring-ink/30" x-bind:class="{ 'rounded-full': q().type !== 'cases', 'rounded': q().type === 'cases' }"></span>
                                        <input x-model="o.label" maxlength="120" x-bind:placeholder="'Option ' + (j + 1)" class="min-w-0 flex-1 rounded-full bg-brand-50 px-3 py-1.5 text-[0.7879rem] outline-none">
                                        <button type="button" x-on:click="q().options.splice(j, 1)" aria-label="Retirer" class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-ink/40 hover:bg-ink/5"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3 w-3"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg></button>
                                    </div>
                                </template>
                            </div>
                            <button type="button" x-on:click="q().options.push({ id: nouvelId('o_'), label: '' })" class="mt-1.5 rounded-full px-2 py-1 text-[0.7273rem] text-brand-500 hover:bg-brand-50">+ Ajouter un choix</button>
                        </div>

                        {{-- Échelle, étoiles, recommandation, curseur, nombre --}}
                        <div x-show="q().type === 'echelle'" class="mt-3 space-y-2 rounded-3xl bg-white p-3 ring-1 ring-ink/10">
                            <div class="flex items-center gap-2 text-sm"><span class="text-ink/55">De</span>
                                <template x-for="n in [0, 1]" :key="'mi' + n"><button type="button" x-on:click="q().min = n" class="rounded-full px-3 py-1 ring-1" x-bind:class="{ 'bg-ink text-brand-50 ring-ink': q().min === n, 'ring-ink/15': q().min !== n }" x-text="n"></button></template>
                                <span class="ml-2 text-ink/55">à</span>
                                <input type="number" min="2" max="10" x-model.number="q().max" class="w-16 rounded-full bg-brand-50 px-3 py-1 text-center outline-none">
                            </div>
                            <input x-model="q().gauche" maxlength="60" placeholder="Texte à gauche (ex. Pas du tout)" class="w-full rounded-full bg-brand-50 px-3 py-1.5 text-[0.7879rem] outline-none">
                            <input x-model="q().droite" maxlength="60" placeholder="Texte à droite (ex. Tout à fait)" class="w-full rounded-full bg-brand-50 px-3 py-1.5 text-[0.7879rem] outline-none">
                        </div>
                        <div x-show="q().type === 'etoiles'" class="mt-3 flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm ring-1 ring-ink/10">
                            <span class="min-w-0 flex-1 text-ink/55">Nombre d’étoiles</span>
                            <input type="number" min="3" max="10" x-model.number="q().max" class="w-16 rounded-full bg-brand-50 px-3 py-1 text-center outline-none">
                        </div>
                        <div x-show="q().type === 'nps'" class="mt-3 space-y-2 rounded-3xl bg-white p-3 ring-1 ring-ink/10">
                            <input x-model="q().gauche" maxlength="60" placeholder="Sous le 0" class="w-full rounded-full bg-brand-50 px-3 py-1.5 text-[0.7879rem] outline-none">
                            <input x-model="q().droite" maxlength="60" placeholder="Sous le 10" class="w-full rounded-full bg-brand-50 px-3 py-1.5 text-[0.7879rem] outline-none">
                        </div>
                        <div x-show="q().type === 'curseur' || q().type === 'nombre'" class="mt-3 grid grid-cols-2 gap-2 rounded-3xl bg-white p-3 text-[0.7879rem] ring-1 ring-ink/10">
                            <label class="flex items-center gap-2"><span class="text-ink/55">Min</span><input type="number" x-model.number="q().min" class="min-w-0 flex-1 rounded-full bg-brand-50 px-3 py-1 outline-none"></label>
                            <label class="flex items-center gap-2"><span class="text-ink/55">Max</span><input type="number" x-model.number="q().max" class="min-w-0 flex-1 rounded-full bg-brand-50 px-3 py-1 outline-none"></label>
                            <label x-show="q().type === 'curseur'" class="flex items-center gap-2"><span class="text-ink/55">Pas</span><input type="number" min="1" x-model.number="q().pas" class="min-w-0 flex-1 rounded-full bg-brand-50 px-3 py-1 outline-none"></label>
                            <label x-show="q().type === 'curseur'" class="flex items-center gap-2"><span class="text-ink/55">Unité</span><input x-model="q().unite" maxlength="20" placeholder="kg, F…" class="min-w-0 flex-1 rounded-full bg-brand-50 px-3 py-1 outline-none"></label>
                        </div>

                        {{-- Grilles : lignes et colonnes --}}
                        <template x-for="part in (q().type === 'grille' || q().type === 'grille_cases' ? ['lignes', 'colonnes'] : [])" :key="'g' + part">
                            <div class="mt-3 rounded-3xl bg-white p-3 ring-1 ring-ink/10">
                                <p class="px-1 text-[0.6667rem] text-ink/50" x-text="part === 'lignes' ? 'Les lignes' : 'Les colonnes'"></p>
                                <div class="mt-1.5 space-y-1.5">
                                    <template x-for="(o, j) in (q()[part] || [])" :key="o.id">
                                        <div class="flex items-center gap-2">
                                            <input x-model="o.label" maxlength="120" x-bind:placeholder="(part === 'lignes' ? 'Ligne ' : 'Colonne ') + (j + 1)" class="min-w-0 flex-1 rounded-full bg-brand-50 px-3 py-1.5 text-[0.7879rem] outline-none">
                                            <button type="button" x-on:click="q()[part].splice(j, 1)" aria-label="Retirer" class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-ink/40 hover:bg-ink/5"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3 w-3"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg></button>
                                        </div>
                                    </template>
                                </div>
                                <button type="button" x-on:click="q()[part].push({ id: nouvelId(part === 'lignes' ? 'l_' : 'c_'), label: '' })" class="mt-1.5 rounded-full px-2 py-1 text-[0.7273rem] text-brand-500 hover:bg-brand-50" x-text="part === 'lignes' ? '+ Ajouter une ligne' : '+ Ajouter une colonne'"></button>
                            </div>
                        </template>

                        {{-- Fichier : ce qui est accepté --}}
                        <div x-show="q().type === 'fichier'" class="mt-3 flex flex-wrap gap-1.5">
                            <template x-for="t in fichiers" :key="'f' + t.cle">
                                <button type="button" x-on:click="q().accepte = t.cle" class="rounded-full px-3 py-1.5 text-[0.7273rem] ring-1 transition" x-bind:class="{ 'bg-ink text-brand-50 ring-ink': q().accepte === t.cle, 'bg-white ring-ink/10': q().accepte !== t.cle }" x-text="t.nom"></button>
                            </template>
                        </div>

                        {{-- Obligatoire --}}
                        <div x-show="q().type !== 'texte'" class="mt-3 flex items-center justify-between rounded-full bg-white px-4 py-2.5 ring-1 ring-ink/10">
                            <span class="text-sm">Obligatoire</span>
                            <button type="button" x-on:click="q().requis = !q().requis" class="relative h-5 w-9 shrink-0 rounded-full transition-colors" x-bind:class="{ 'bg-ink': q().requis, 'bg-ink/15': !q().requis }" role="switch" x-bind:aria-checked="q().requis">
                                <span class="absolute top-0.5 h-4 w-4 rounded-full bg-white transition-all" x-bind:style="{ left: q().requis ? '55%' : '6%' }"></span>
                            </button>
                        </div>

                        {{-- L'ordre, dupliquer, supprimer : des ronds, icônes seules. --}}
                        <div class="mt-4 flex items-center justify-center gap-3">
                            <button type="button" x-on:click="deplacer(index(), -1)" x-bind:disabled="index() === 0" aria-label="Monter" title="Monter" class="grid h-11 w-11 place-items-center rounded-full bg-white ring-1 ring-ink/10 transition hover:ring-ink/30" x-bind:class="{ 'opacity-30': index() === 0 }">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path d="M6 15l6-6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <button type="button" x-on:click="deplacer(index(), 1)" x-bind:disabled="index() === f.questions.length - 1" aria-label="Descendre" title="Descendre" class="grid h-11 w-11 place-items-center rounded-full bg-white ring-1 ring-ink/10 transition hover:ring-ink/30" x-bind:class="{ 'opacity-30': index() === f.questions.length - 1 }">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <button type="button" x-on:click="dupliquer(index())" aria-label="Dupliquer" title="Dupliquer" class="grid h-11 w-11 place-items-center rounded-full bg-white ring-1 ring-ink/10 transition hover:ring-ink/30">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10" stroke-linecap="round"/></svg>
                            </button>
                            <button type="button" x-on:click="supprimer(index())" aria-label="Supprimer" title="Supprimer" class="grid h-11 w-11 place-items-center rounded-full bg-red-50 text-red-600 ring-1 ring-red-200 transition hover:bg-red-100">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M4.5 6.5h15M9.5 6.5V5a1.5 1.5 0 0 1 1.5-1.5h2A1.5 1.5 0 0 1 14.5 5v1.5M6.5 6.5l.8 12a2 2 0 0 0 2 1.9h5.4a2 2 0 0 0 2-1.9l.8-12"/></svg>
                            </button>
                        </div>
                    </div>
                </template>
                <button type="button" x-on:click="feuille = null" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
    function editeurFormulaire(d, types) {
        return {
            f: { ...d, questions: (d.questions || []).map((q) => ({ aide: '', options: [], requis: false, ...q })) },
            types: types, actif: null, feuille: null, envoi: false,
            icones: @js($icones),
            nouvelId(p) { return p + Math.random().toString(36).slice(2, 10) },
            nomType(k) { const t = this.types.find((x) => x.cle === k); return t ? t.nom : k },
            aOptions(q) { const t = q && this.types.find((x) => x.cle === q.type); return !!(t && t.options) },
            q() { return this.f.questions.find((x) => x.id === this.actif) || null },
            index() { return this.f.questions.findIndex((x) => x.id === this.actif) },
            /* Le numéro d'une question (les blocs de texte ne comptent pas). */
            numero(i) { return this.f.questions.slice(0, i + 1).filter((x) => x.type !== 'texte').length },
            editer(id) { this.actif = id; this.feuille = 'question' },
            fichiers: @js($fichiers),
            plage(a, b) { const r = []; for (let n = Number(a); n <= Number(b); n++) { r.push(n) } return r },
            nomFichier(k) { const f = this.fichiers.find((x) => x.cle === (k || 'tout')); return f ? f.nom.toLowerCase() : 'tout fichier' },
            changerType(q, k) {
                q.type = k;
                if (this.aOptions(q) && !q.options.length) { q.options = [{ id: this.nouvelId('o_'), label: 'Option 1' }, { id: this.nouvelId('o_'), label: 'Option 2' }] }
                if (k === 'echelle') { q.min = q.min ?? 1; q.max = q.max && q.max <= 10 ? q.max : 5; q.gauche = q.gauche || ''; q.droite = q.droite || '' }
                if (k === 'etoiles') { q.max = q.max && q.max >= 3 && q.max <= 10 ? q.max : 5 }
                if (k === 'nps') { q.gauche = q.gauche || 'Pas du tout probable'; q.droite = q.droite || 'Très probable' }
                if (k === 'curseur') { q.min = q.min ?? 0; q.max = q.max ?? 100; q.pas = q.pas || 1; q.unite = q.unite || '' }
                if ((k === 'grille' || k === 'grille_cases') && !(q.lignes && q.lignes.length)) {
                    q.lignes = [{ id: this.nouvelId('l_'), label: 'Ligne 1' }, { id: this.nouvelId('l_'), label: 'Ligne 2' }];
                    q.colonnes = [{ id: this.nouvelId('c_'), label: 'Colonne 1' }, { id: this.nouvelId('c_'), label: 'Colonne 2' }];
                }
                if (k === 'fichier') { q.accepte = q.accepte || 'tout' }
                if (k === 'texte') { q.requis = false }
            },
            ajouter(k) {
                const q = { id: this.nouvelId('q_'), type: 'court', label: '', aide: '', requis: false, options: [] };
                this.changerType(q, k);
                this.f.questions.push(q);
                this.editer(q.id);
            },
            dupliquer(i) {
                const c = JSON.parse(JSON.stringify(this.f.questions[i]));
                c.id = this.nouvelId('q_'); c.options = c.options.map((o) => ({ ...o, id: this.nouvelId('o_') }));
                if (c.lignes) { c.lignes = c.lignes.map((o) => ({ ...o, id: this.nouvelId('l_') })) }
                if (c.colonnes) { c.colonnes = c.colonnes.map((o) => ({ ...o, id: this.nouvelId('c_') })) }
                this.f.questions.splice(i + 1, 0, c);
                this.actif = c.id;
            },
            supprimer(i) { this.f.questions.splice(i, 1); this.feuille = null; this.actif = null },
            deplacer(i, d) {
                const j = i + d;
                if (j < 0 || j >= this.f.questions.length) { return }
                const q = this.f.questions.splice(i, 1)[0];
                this.f.questions.splice(j, 0, q);
            },
            moyenA(m) { return this.f.payment_methods === m || this.f.payment_methods === 'both' },
            basculerMoyen(m) {
                const momo = m === 'momo' ? !this.moyenA('momo') : this.moyenA('momo');
                const crypto = m === 'crypto' ? !this.moyenA('crypto') : this.moyenA('crypto');
                if (!momo && !crypto) { return }
                this.f.payment_methods = momo && crypto ? 'both' : (momo ? 'momo' : 'crypto');
            },
            choisirImage(e) { const x = e.target.files && e.target.files[0]; if (x) { this.f.logo = URL.createObjectURL(x) } },
            pret() {
                return (this.f.title || '').trim().length > 0 && Number(this.f.amount) >= 100
                    && this.f.questions.some((q) => q.type !== 'texte' && (q.label || '').trim().length > 0);
            },
        };
    }
</script>
</x-layouts.app>
