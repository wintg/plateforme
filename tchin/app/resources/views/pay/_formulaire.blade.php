{{-- Le formulaire de paiement côté client (18 oct. 2026) : les questions du marchand, puis
     « Soumettre et payer » ouvre la feuille de paiement (Mobile Money ou crypto). --}}
@php $qs = array_values($link->formulaire ?: []); @endphp
<style>.fq-tete { padding-bottom: 3.25rem } @media (min-width: 1024px) { .fq-tete { padding-bottom: 1.25rem } .fq-grille { grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr) } }</style>
<div class="flex min-h-[100dvh] items-start justify-center px-3 pt-6 sm:px-6 lg:pt-10" style="padding-bottom: 4rem">
    <div class="fq-grille mx-auto w-full max-w-md lg:grid lg:max-w-4xl lg:items-start lg:gap-5">

        {{-- Ce que l'on paie --}}
        <div class="fq-tete relative overflow-hidden rounded-[1.75rem] bg-ink px-5 pt-5 text-brand-50 lg:sticky" style="top: 2rem">
            <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 40% auto repeat; opacity: .06"></span>
            <div class="relative flex items-center gap-3">
                @if ($avatar)
                    <img src="{{ $avatar }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
                @else
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-500 text-lg text-ink">{{ $initial }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate">{{ $seller }}</p>
                    <p class="truncate text-[0.7273rem] text-brand-50/55">{{ $verified ? 'Marchand vérifié' : 'Formulaire de paiement' }}</p>
                </div>
            </div>
            @if ($link->isSandbox())
                <p class="relative mt-4 rounded-2xl bg-amber-100 px-4 py-2 text-[0.7273rem] text-amber-800">Mode test : aucun argent réel ne circulera.</p>
            @endif
            <h1 class="relative mt-5 text-[1.3rem] leading-snug">{{ $itemTitle }}</h1>
            @if ($link->description)
                <p class="relative mt-2 text-sm leading-relaxed text-brand-50/65">{{ $link->description }}</p>
            @endif
            <p class="relative mt-5 leading-none"><span class="text-[2.25rem] tracking-tight">{{ number_format((int) $link->amount, 0, ',', "\u{202F}") }}</span> <span class="text-base text-brand-300">FCFA</span></p>
        </div>

        {{-- Les questions --}}
        <div class="relative z-10 -mt-6 rounded-[1.75rem] border border-ink/10 bg-white p-5 shadow-warm lg:mt-0">
            <div class="space-y-4">
                @foreach ($qs as $q)
                    @php $id = $q['id']; @endphp
                    <div id="fq-{{ $id }}">
                        @if ($q['type'] === 'texte')
                            <p class="text-sm leading-relaxed text-ink/70">{{ $q['label'] }}</p>
                            @continue
                        @endif
                        <p class="text-[0.9091rem]">{{ $q['label'] }}@if ($q['requis'])<span class="text-red-500"> *</span>@endif</p>
                        @if ($q['aide'])<p class="text-[0.7273rem] text-ink/50">{{ $q['aide'] }}</p>@endif
                        <div class="mt-1.5">
                            @switch($q['type'])
                                @case('long')
                                    <textarea x-model="rep['{{ $id }}']" rows="3" class="w-full rounded-3xl bg-brand-50 px-4 py-2.5 text-sm outline-none ring-1 ring-transparent focus:ring-ink/30"></textarea>
                                    @break
                                @case('choix')
                                    <div class="space-y-1.5">
                                        @foreach ($q['options'] as $o)
                                            <button type="button" x-on:click="rep['{{ $id }}'] = @js($o['id'])" class="flex w-full items-center gap-2.5 rounded-full px-3 py-2 text-left text-sm ring-1 transition"
                                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': rep['{{ $id }}'] === @js($o['id']), 'bg-brand-50 ring-transparent hover:ring-ink/20': rep['{{ $id }}'] !== @js($o['id']) }">
                                                <span class="h-3.5 w-3.5 shrink-0 rounded-full ring-1 ring-ink/40"></span>{{ $o['label'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                    @break
                                @case('cases')
                                    <div class="space-y-1.5">
                                        @foreach ($q['options'] as $o)
                                            <button type="button" x-on:click="basculerCase('{{ $id }}', @js($o['id']))" class="flex w-full items-center gap-2.5 rounded-full px-3 py-2 text-left text-sm ring-1 transition"
                                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': caseCochee('{{ $id }}', @js($o['id'])), 'bg-brand-50 ring-transparent hover:ring-ink/20': !caseCochee('{{ $id }}', @js($o['id'])) }">
                                                <span class="h-3.5 w-3.5 shrink-0 rounded ring-1 ring-ink/40"></span>{{ $o['label'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                    @break
                                @case('liste')
                                    {{-- Liste déroulante faite main --}}
                                    <div class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false">
                                        <button type="button" x-on:click="ouvert = !ouvert" class="flex w-full items-center justify-between gap-2 rounded-full bg-brand-50 px-4 py-2.5 text-left text-sm">
                                            <span class="truncate" x-text="(@js(collect($q['options'])->pluck('label', 'id')))[rep['{{ $id }}']] || 'Choisir…'"></span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </button>
                                        <div x-show="ouvert" x-cloak style="max-height: 16rem" class="absolute inset-x-0 top-full z-30 mt-1 overflow-y-auto rounded-3xl bg-ink p-1.5 text-brand-50 shadow-warm">
                                            @foreach ($q['options'] as $o)
                                                <button type="button" x-on:click="rep['{{ $id }}'] = @js($o['id']); ouvert = false" class="block w-full rounded-2xl px-3 py-2 text-left text-sm transition hover:bg-brand-50/10">{{ $o['label'] }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    @break
                                @case('ouinon')
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach (['oui' => 'Oui', 'non' => 'Non'] as $v => $t)
                                            <button type="button" x-on:click="rep['{{ $id }}'] = '{{ $v }}'" class="rounded-full py-2 text-sm ring-1 transition"
                                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': rep['{{ $id }}'] === '{{ $v }}', 'bg-brand-50 ring-transparent hover:ring-ink/20': rep['{{ $id }}'] !== '{{ $v }}' }">{{ $t }}</button>
                                        @endforeach
                                    </div>
                                    @break
                                @case('echelle')
                                    <div class="flex gap-1">
                                        @for ($n = $q['min'] ?? 1; $n <= ($q['max'] ?? 5); $n++)
                                            <button type="button" x-on:click="rep['{{ $id }}'] = {{ $n }}" class="min-w-0 flex-1 rounded-full py-2 text-sm ring-1 transition"
                                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': rep['{{ $id }}'] === {{ $n }}, 'bg-brand-50 ring-transparent hover:ring-ink/20': rep['{{ $id }}'] !== {{ $n }} }">{{ $n }}</button>
                                        @endfor
                                    </div>
                                    @if (($q['gauche'] ?? '') || ($q['droite'] ?? ''))
                                        <div class="mt-1 flex justify-between gap-3 text-[0.6667rem] text-ink/45"><span>{{ $q['gauche'] ?? '' }}</span><span class="text-right">{{ $q['droite'] ?? '' }}</span></div>
                                    @endif
                                    @break
                                @case('etoiles')
                                    <div class="flex gap-1">
                                        @for ($n = 1; $n <= ($q['max'] ?? 5); $n++)
                                            <button type="button" x-on:click="rep['{{ $id }}'] = {{ $n }}" aria-label="{{ $n }} étoile{{ $n > 1 ? 's' : '' }}" class="transition" x-bind:class="{ 'text-brand-500': (rep['{{ $id }}'] || 0) >= {{ $n }}, 'text-ink/20': (rep['{{ $id }}'] || 0) < {{ $n }} }">
                                                <svg viewBox="0 0 24 24" fill="currentColor" class="h-8 w-8"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/></svg>
                                            </button>
                                        @endfor
                                    </div>
                                    @break
                                @case('satisfaction')
                                    <div class="grid gap-1" style="grid-template-columns: repeat(5, minmax(0, 1fr))">
                                        @foreach ([1 => '😞', 2 => '🙁', 3 => '😐', 4 => '🙂', 5 => '😄'] as $n => $e)
                                            <button type="button" x-on:click="rep['{{ $id }}'] = {{ $n }}" title="{{ \App\Support\FormulairePaiement::SATISFACTION[$n] }}" class="rounded-2xl py-2 text-2xl ring-1 transition"
                                                    x-bind:class="{ 'bg-ink ring-ink': rep['{{ $id }}'] === {{ $n }}, 'bg-brand-50 ring-transparent hover:ring-ink/20': rep['{{ $id }}'] !== {{ $n }} }">{{ $e }}</button>
                                        @endforeach
                                    </div>
                                    @break
                                @case('nps')
                                    <div class="grid gap-1" style="grid-template-columns: repeat(11, minmax(0, 1fr))">
                                        @for ($n = 0; $n <= 10; $n++)
                                            <button type="button" x-on:click="rep['{{ $id }}'] = {{ $n }}" class="rounded-full py-1.5 text-[0.7273rem] ring-1 transition"
                                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': rep['{{ $id }}'] === {{ $n }}, 'bg-brand-50 ring-transparent hover:ring-ink/20': rep['{{ $id }}'] !== {{ $n }} }">{{ $n }}</button>
                                        @endfor
                                    </div>
                                    <div class="mt-1 flex justify-between gap-3 text-[0.6667rem] text-ink/45"><span>{{ $q['gauche'] ?? '' }}</span><span class="text-right">{{ $q['droite'] ?? '' }}</span></div>
                                    @break
                                @case('curseur')
                                    <div class="flex items-center gap-3">
                                        <input type="range" min="{{ $q['min'] ?? 0 }}" max="{{ $q['max'] ?? 100 }}" step="{{ $q['pas'] ?? 1 }}" x-model.number="rep['{{ $id }}']" x-init="if (rep['{{ $id }}'] === undefined) { rep['{{ $id }}'] = {{ $q['min'] ?? 0 }} }" class="min-w-0 flex-1 accent-orange-500">
                                        <span class="shrink-0 rounded-full bg-ink px-3 py-1 text-sm text-brand-50" x-text="(rep['{{ $id }}'] ?? {{ $q['min'] ?? 0 }}) + @js(($q['unite'] ?? '') ? ' '.$q['unite'] : '')"></span>
                                    </div>
                                    @break
                                @case('grille')
                                @case('grille_cases')
                                    <div class="space-y-2">
                                        @foreach ($q['lignes'] ?? [] as $l)
                                            <div class="rounded-3xl bg-brand-50 p-2.5">
                                                <p class="px-1 text-sm">{{ $l['label'] }}</p>
                                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                    @foreach ($q['colonnes'] ?? [] as $c)
                                                        @if ($q['type'] === 'grille')
                                                            <button type="button" x-on:click="rep['{{ $id }}'] = { ...(rep['{{ $id }}'] || {}), {{ $l['id'] }}: @js($c['id']) }" class="rounded-full px-3 py-1.5 text-[0.7879rem] ring-1 transition"
                                                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': (rep['{{ $id }}'] || {})['{{ $l['id'] }}'] === @js($c['id']), 'bg-white ring-ink/10': (rep['{{ $id }}'] || {})['{{ $l['id'] }}'] !== @js($c['id']) }">{{ $c['label'] }}</button>
                                                        @else
                                                            <button type="button" x-on:click="grilleCase('{{ $id }}', '{{ $l['id'] }}', @js($c['id']))" class="rounded-full px-3 py-1.5 text-[0.7879rem] ring-1 transition"
                                                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': grilleCochee('{{ $id }}', '{{ $l['id'] }}', @js($c['id'])), 'bg-white ring-ink/10': !grilleCochee('{{ $id }}', '{{ $l['id'] }}', @js($c['id'])) }">{{ $c['label'] }}</button>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    @break
                                @case('classement')
                                    {{-- Classer : les flèches montent / descendent ; l'ordre de départ compte comme une réponse. --}}
                                    <div class="space-y-1.5" x-init="if (!Array.isArray(rep['{{ $id }}'])) { rep['{{ $id }}'] = @js(collect($q['options'])->pluck('id')->all()) }">
                                        <template x-for="(oid, k) in (rep['{{ $id }}'] || [])" :key="oid">
                                            <div class="flex items-center gap-2 rounded-full bg-brand-50 py-1.5 pl-3 pr-1.5 text-sm">
                                                <span class="w-5 shrink-0 text-ink/40" x-text="(k + 1) + '.'"></span>
                                                <span class="min-w-0 flex-1 truncate" x-text="(@js(collect($q['options'])->pluck('label', 'id')))[oid]"></span>
                                                <button type="button" x-on:click="classer('{{ $id }}', k, -1)" x-bind:disabled="k === 0" aria-label="Monter" class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-white" x-bind:class="{ 'opacity-30': k === 0 }"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M6 15l6-6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                                                <button type="button" x-on:click="classer('{{ $id }}', k, 1)" x-bind:disabled="k === rep['{{ $id }}'].length - 1" aria-label="Descendre" class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-white" x-bind:class="{ 'opacity-30': k === rep['{{ $id }}'].length - 1 }"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                                            </div>
                                        </template>
                                    </div>
                                    @break
                                @case('fichier')
                                    @php [$fNom, $fExt] = \App\Support\FormulairePaiement::FICHIERS[$q['accepte'] ?? 'tout']; @endphp
                                    <label class="flex cursor-pointer items-center gap-3 rounded-full bg-brand-50 py-1.5 pl-1.5 pr-4 ring-1 ring-transparent transition hover:ring-ink/20">
                                        <input type="file" class="hidden" accept="{{ collect(explode(',', $fExt))->map(fn ($e) => '.'.$e)->implode(',') }}" x-on:change="joindre('{{ $id }}', $event)">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg></span>
                                        <span class="min-w-0 flex-1 truncate text-sm" x-text="fichiers['{{ $id }}'] || 'Choisir un fichier ({{ $fNom }})'"></span>
                                    </label>
                                    @break
                                @case('heure')
                                    <input x-model="rep['{{ $id }}']" type="time" class="w-full rounded-full bg-brand-50 px-4 py-2.5 text-sm outline-none ring-1 ring-transparent focus:ring-ink/30">
                                    @break
                                @default
                                    <input x-model="rep['{{ $id }}']"
                                           type="{{ ['email' => 'email', 'telephone' => 'tel', 'nombre' => 'number', 'date' => 'date'][$q['type']] ?? 'text' }}"
                                           @if ($q['type'] === 'email') autocomplete="email" inputmode="email" @elseif ($q['type'] === 'telephone') autocomplete="tel" inputmode="tel" @elseif ($q['type'] === 'nombre') inputmode="decimal" @endif
                                           class="w-full rounded-full bg-brand-50 px-4 py-2.5 text-sm outline-none ring-1 ring-transparent focus:ring-ink/30">
                            @endswitch
                        </div>
                        <p x-show="erreursF['{{ $id }}']" x-cloak class="mt-1 px-1 text-[0.7273rem] text-red-600" x-text="erreursF['{{ $id }}']"></p>
                    </div>
                @endforeach
            </div>
            <p x-show="messageF" x-cloak class="mt-4 rounded-2xl bg-red-50 px-4 py-2.5 text-sm text-red-600" x-text="messageF"></p>
            <button type="button" x-on:click="soumettreFormulaire()" x-bind:disabled="envoiF" class="mt-5 w-full rounded-full bg-ink py-3 text-sm text-brand-50 transition-colors hover:bg-coal"
                    x-text="envoiF ? 'Envoi…' : 'Soumettre et payer {{ number_format((int) $link->amount, 0, ',', ' ') }} F'"></button>
            @include('pay._signature')
        </div>
    </div>
</div>
