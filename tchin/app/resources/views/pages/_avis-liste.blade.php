{{-- La liste des notifications — cartes par jour, et à droite de chacune deux
     boutons ronds (supprimer, ne plus recevoir) — partagée par la page Notifications (téléphone, et
     ordinateur en deux colonnes ; l'écran de droite de l'ordinateur large la montre en
     version téléphone, components/colonne-ecran) et par le panneau de droite de
     l'ordinateur (components/panneau-notifications, une colonne, 28 sept. 2026).
     Attend $avis, $nouvelles, $deuxColonnes, et un `reste` Alpine autour (le
     nombre de cartes qui restent). carteAvis et appelAvis viennent du panneau,
     chargé par le layout sur chaque page. --}}
@php
    /*
     * Les notifications, les plus récentes d'abord, en cartes regroupées par
     * jour (Aujourd'hui, Hier, Cette semaine, puis par mois, à l'heure du
     * marchand). Chaque genre a son icône ; les vérifications reprennent le
     * sceau des badges.
     *
     * À droite de chaque carte, deux boutons ronds (28 sept. 2026 ; les gestes
     * — glisser à gauche, à droite — ont été retirés : on ne les devinait pas) :
     *   - la corbeille : la carte s'efface, les autres remontent ;
     *   - la cloche barrée : son type est coupé (App\Support\Preferences) ; toutes
     *     les cartes du même type prennent l'étiquette « Coupé », le bouton passe
     *     au noir ; toucher de nouveau rallume le type.
     */
    $types = \App\Support\Preferences::TYPES;
    // Les types que le marchand reçoit encore : les autres sont « Coupé ».
    $recus = \App\Support\Preferences::choisis(auth()->user()->notif_types);
    // Les icônes, les groupes (Aujourd'hui, Hier…) et les heures : App\Support\AvisVue.
    $groupes = $avis->getCollection()->groupBy(fn ($a) => \App\Support\AvisVue::groupe($a->created_at));

    $trait = \App\Support\AvisVue::TRAIT;
    $corbeille = \App\Support\AvisVue::CORBEILLE;
    $clocheBarree = \App\Support\AvisVue::CLOCHE_BARREE;
    $cloche = \App\Support\AvisVue::CLOCHE;
@endphp

    {{-- Vide : dès l'arrivée, ou une fois la dernière supprimée. --}}
    <div x-show="reste === 0" @unless ($avis->isEmpty()) x-cloak @endunless
         class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white px-6 py-12 text-center {{ $deuxColonnes ? 'lg:py-20' : '' }}">
        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-brand-50 text-ink">
            <x-fin name="notification" class="h-6 w-6" />
        </span>
        <p class="mt-4 text-[0.9091rem]">Aucune notification</p>
        <p class="mx-auto mt-1 max-w-xs text-[0.7879rem] leading-relaxed text-ink/50">Vos paiements, vos retraits et les nouvelles de votre compte s'afficheront ici.</p>
    </div>

    @unless ($avis->isEmpty())
        <div x-show="reste > 0">
            @foreach ($groupes as $nomGroupe => $liste)
                <section class="mt-5" x-data="{ n: {{ $liste->count() }} }" x-on:avis-retire="n--" x-show="n > 0">
                    <h2 class="px-1 text-[0.7273rem] uppercase tracking-wider text-ink/45">{{ $nomGroupe }}</h2>

                    {{-- La carte qu'on glisse ne sort pas de la liste (sinon toute la
                         page se décalait sur le côté) ; la marge garde l'ombre. Sur
                         ordinateur, deux colonnes : les cartes d'une rangée prennent
                         la même hauteur. --}}
                    <div class="-mx-3 mt-2 flex flex-col gap-2 overflow-x-clip px-3 {{ $deuxColonnes ? 'lg:grid lg:grid-cols-2 lg:gap-3' : '' }}">
                        @foreach ($liste as $a)
                            @php
                                $d = $a->data;
                                $g = \App\Support\AvisVue::genre($d);
                                $nouvelle = in_array($a->id, $nouvelles, true);
                                $lien = $d['lien'] ?? null;
                                $type = \App\Notifications\Avis::typeDe($d);
                                $type = isset($types[$type]) ? $type : null;
                                $cfg = [
                                    'supprimer' => route('notifications.supprimer', $a->id),
                                    'couper'    => route('notifications.couper'),
                                    'rallumer'  => route('notifications.rallumer'),
                                    'type'      => $type,
                                    'coupe'     => $type && ! in_array($type, $recus, true),
                                ];
                            @endphp
                            {{-- La carte, et à sa droite, DÉTACHÉS d'elle, deux boutons ronds — comme la
                                 colonne de l'ordinateur (28 sept. 2026) : supprimer en haut, ne plus
                                 recevoir (ou recevoir de nouveau) en bas. Plus de gestes à deviner. --}}
                            <div class="flex items-stretch gap-2" x-data="carteAvis(@js($cfg))" x-show="!partie"
                                 x-on:type-avis.window="if ($event.detail.type === cfg.type) { coupe = $event.detail.coupe }">
                                <div x-bind:style="styleCarte()"
                                     @class([
                                         'relative min-w-0 flex-1 rounded-3xl border shadow-soft',
                                         'border-brand-300/40 bg-[#fefbf8]' => $nouvelle,
                                         'border-ink/10 bg-white' => ! $nouvelle,
                                     ])>
                                    <{{ $lien ? 'a' : 'div' }} @if ($lien) href="{{ $lien }}" @endif
                                        class="flex items-start gap-3 p-4">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $g['fond'] }}">
                                            @if ($g['sceau'] ?? false)
                                                <x-badge :type="$g['sceau']" class="h-5 w-5" />
                                            @elseif ($g['icone'])
                                                <x-fin :name="$g['icone']" class="h-[1.0909rem] w-[1.0909rem]" />
                                            @else
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M7 7l10 10M17 7 7 17" stroke-linecap="round"/></svg>
                                            @endif
                                        </span>

                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-baseline justify-between gap-3">
                                                <span class="flex min-w-0 items-center gap-1.5">
                                                    @if ($nouvelle)
                                                        <span class="h-2 w-2 shrink-0 rounded-full bg-red-600" aria-label="Nouvelle"></span>
                                                    @endif
                                                    <span class="truncate text-[0.9091rem]">{{ $d['titre'] ?? 'Notification' }}</span>
                                                </span>
                                                <span class="shrink-0 text-[0.6667rem] text-ink/40">{{ \App\Support\AvisVue::heure($a->created_at) }}</span>
                                            </span>
                                            <span class="mt-0.5 block text-[0.7879rem] leading-snug text-ink/60">{{ $d['texte'] ?? '' }}</span>

                                            {{-- Le montant, et l'étiquette « Coupé » si ce type n'arrive plus. --}}
                                            @if (($d['montant'] ?? null) !== null || $type)
                                            <span class="mt-2 flex flex-wrap items-center gap-1.5">
                                                @if (($d['montant'] ?? null) !== null)
                                                    <span @class([
                                                        'rounded-full px-2.5 py-0.5 text-[0.7273rem]',
                                                        'bg-green-50 text-green-700' => ($d['sens'] ?? '') === '+',
                                                        'bg-ink/[0.05] text-ink' => ($d['sens'] ?? '') === '-',
                                                        'bg-ink/[0.04] text-ink/40' => ($d['sens'] ?? '') === '',
                                                    ])>{{ ['+' => '+', '-' => '−'][$d['sens'] ?? ''] ?? '' }}{{ number_format((int) $d['montant'], 0, ',', ' ') }}&nbsp;FCFA</span>
                                                @endif
                                                @if ($type)
                                                    <span x-show="coupe" @unless ($cfg['coupe']) x-cloak @endunless
                                                          class="inline-flex items-center gap-1 rounded-full bg-ink px-2.5 py-0.5 text-[0.6667rem] text-brand-50">
                                                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-3 w-3">{!! $clocheBarree !!}</svg>
                                                        Coupé
                                                    </span>
                                                @endif
                                            </span>
                                            @endif
                                        </span>
                                    </{{ $lien ? 'a' : 'div' }}>
                                </div>

                                <div class="flex shrink-0 flex-col gap-1.5 pt-1">
                                    <button type="button" x-on:click="supprimer()" x-bind:disabled="occupe" title="Supprimer" aria-label="Supprimer"
                                            class="grid h-9 w-9 place-items-center rounded-full bg-white text-red-600 ring-1 ring-ink/10 transition-colors hover:bg-red-600 hover:text-white disabled:opacity-40">
                                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4">{!! $corbeille !!}</svg>
                                    </button>
                                    @if ($type)
                                        <button type="button" x-on:click="basculer()" x-bind:disabled="occupe"
                                                x-bind:title="coupe ? 'Recevoir de nouveau' : 'Ne plus recevoir'"
                                                x-bind:aria-label="coupe ? 'Recevoir de nouveau' : 'Ne plus recevoir'"
                                                x-bind:class="{ 'bg-ink text-brand-50 ring-ink': coupe, 'bg-white text-ink/60 ring-ink/10 hover:bg-ink hover:text-brand-50': !coupe }"
                                                class="grid h-9 w-9 place-items-center rounded-full ring-1 transition-colors disabled:opacity-40">
                                            <svg x-show="!coupe" viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4">{!! $clocheBarree !!}</svg>
                                            <svg x-show="coupe" x-cloak viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4">{!! $cloche !!}</svg>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            @if ($avis->hasMorePages() || ! $avis->onFirstPage())
                <div class="mt-5 flex items-center justify-center gap-2 text-sm">
                    @unless ($avis->onFirstPage())
                        <a href="{{ $avis->previousPageUrl() }}" data-panneau-lien class="rounded-full border border-ink/15 bg-white px-4 py-2 transition-colors hover:border-ink/40">Plus récentes</a>
                    @endunless
                    @if ($avis->hasMorePages())
                        <a href="{{ $avis->nextPageUrl() }}" data-panneau-lien class="rounded-full border border-ink/15 bg-white px-4 py-2 transition-colors hover:border-ink/40">Plus anciennes</a>
                    @endif
                </div>
            @endif
        </div>
    @endunless
