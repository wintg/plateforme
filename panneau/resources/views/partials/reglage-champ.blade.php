{{-- Un réglage : libellé, case de même hauteur pour tous les types (2,75 rem), puis une ligne d'aide. Tous les champs
     ont la même forme : sur une même rangée de cartes, ils restent alignés ligne par ligne. --}}
@use('App\Support\Reglages')
@php
    $c = Reglages::CHAMPS[$cle];
    $val = old($cle, $v[$cle]);
    $faux = $errors->has($cle) ? 'faux' : '';
    $def = Reglages::defaut($cle);
    $defaut = match ($c['type']) {
        'oui' => $def ? 'oui' : 'non',
        'choix' => $c['choix'][$def],
        'entier' => $def.' '.$c['unite'],
        default => $def,
    };
    $aide = trim(($c['aide'] ?? '').(empty($c['sans_defaut']) ? ' Par défaut : '.$defaut.'.' : ''));
@endphp
<div class="flex min-w-0 flex-col gap-1.5 transition-opacity {{ $c['si'] ?? '' }}">
    <span class="truncate text-[0.78rem] text-gris">{{ $c['libelle'] }}</span>

    @switch($c['type'])
        @case('entier')
            <label class="champ-boite {{ $faux }}">
                <input type="text" name="{{ $cle }}" value="{{ $val }}" inputmode="numeric" maxlength="5" autocomplete="off" spellcheck="false" class="font-mono">
                <span class="shrink-0 text-[0.78rem] text-gris-2">{{ $c['unite'] }}</span>
            </label>
            @break

        @case('heure')
            <label class="champ-boite {{ $faux }}">
                <x-heroicon-o-clock class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="{{ $cle }}" value="{{ $val }}" inputmode="numeric" maxlength="5" placeholder="02:30" autocomplete="off" spellcheck="false" class="font-mono">
                <span class="shrink-0 text-[0.72rem] text-gris-2">{{ $v['fuseau'] === 'UTC' ? 'UTC' : str_replace('_', ' ', \Illuminate\Support\Str::afterLast($v['fuseau'], '/')) }}</span>
            </label>
            @break

        @case('nom')
            <label class="champ-boite {{ $faux }}">
                <x-dynamic-component :component="'heroicon-o-'.($c['icone'] ?? 'server-stack')" class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="{{ $cle }}" value="{{ $val }}" maxlength="253" autocomplete="off" spellcheck="false" class="font-mono">
            </label>
            @break

        @case('adresse')
            <label class="champ-boite {{ $faux }}">
                <x-heroicon-o-envelope class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="{{ $cle }}" value="{{ $val }}" inputmode="email" maxlength="254" placeholder="admin@exemple.com" autocomplete="off" spellcheck="false" class="font-mono placeholder:text-gris-2">
            </label>
            @break

        @case('fuseau')
            @php $choisi = collect($fuseaux)->firstWhere(0, $val) ?? [$val, str_replace('_', ' ', (string) $val), '']; @endphp
            <div x-data="listeFuseaux" x-on:keydown.escape="fermer" x-on:click.outside="fermer" class="relative">
                <input type="hidden" name="{{ $cle }}" value="{{ $choisi[0] }}" x-ref="valeur">
                <button type="button" x-on:click="basculer" x-bind:aria-expanded="ouvert" class="champ-boite w-full text-left {{ $faux }}">
                    <x-heroicon-o-globe-europe-africa class="size-[1.1rem] shrink-0 text-gris-2" />
                    <span x-ref="nom" class="min-w-0 flex-1 truncate font-mono text-[0.9rem]">{{ $choisi[1] }}</span>
                    <span x-ref="decalage" class="shrink-0 font-mono text-[0.72rem] text-gris-2">{{ $choisi[2] }}</span>
                    <x-heroicon-o-chevron-up-down class="size-4 shrink-0 text-gris-2" />
                </button>
                <div x-show="ouvert" x-cloak class="liste-fuseaux">
                    <label class="champ-boite h-9 shrink-0">
                        <x-heroicon-o-magnifying-glass class="size-4 shrink-0 text-gris-2" />
                        <input type="text" x-ref="recherche" x-on:input="filtrer" x-on:keydown.enter.prevent="premier" placeholder="Une ville : Lome, Paris, Abidjan…" autocomplete="off" spellcheck="false">
                    </label>
                    {{-- La liste est construite à la première ouverture (environ 420 fuseaux : la page reste légère) --}}
                    <div x-ref="liste" x-on:click="choisir" class="cl-defile flex max-h-[15rem] flex-col gap-0.5 overflow-y-auto"
                         data-fuseaux="{{ json_encode(array_map(fn ($f) => [$f[0], $f[2]], $fuseaux), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"></div>
                    <p x-ref="vide" class="hidden px-2.5 py-3 text-[0.78rem] text-gris-2">Aucun fuseau ne correspond.</p>
                </div>
            </div>
            @break

        @case('choix')
            <div class="reglage-choix {{ $faux }}" role="radiogroup" aria-label="{{ $c['libelle'] }}">
                @foreach ($c['choix'] as $valeur => $libelle)
                    <label>
                        <input type="radio" name="{{ $cle }}" value="{{ $valeur }}" @checked((string) $val === (string) $valeur)>
                        <span class="truncate px-1">{{ $libelle }}</span>
                    </label>
                @endforeach
            </div>
            @break

        @case('oui')
            <label class="reglage-oui {{ $faux }}">
                <span class="truncate">{{ $c['texte'] }}</span>
                <input type="hidden" name="{{ $cle }}" value="0">
                <input type="checkbox" name="{{ $cle }}" value="1" class="interrupteur" @checked(filter_var($val, FILTER_VALIDATE_BOOLEAN))>
            </label>
            @break
    @endswitch

    <span class="truncate text-[0.72rem] text-gris-2">{{ $aide }}</span>
</div>
