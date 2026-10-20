@php
    use App\Models\Setting;

    $logos = collect(json_decode((string) Setting::get('trust_logos', '[]'), true) ?: [])
        ->filter(fn ($l) => filled($l['url'] ?? null))
        ->values();

    /*
     * Combien de fois répéter la liste pour qu'une moitié de piste dépasse
     * largement l'écran. Avec trois logos, une seule passe laisserait un trou
     * béant entre la fin et la reprise ; on répète donc jusqu'à une douzaine
     * d'éléments avant de dupliquer.
     */
    $passes = $logos->isEmpty() ? 0 : (int) max(1, ceil(12 / $logos->count()));
@endphp

@if ($logos->isNotEmpty())
    {{-- Pas de titre : les logos se suffisent, et une ligne de plus au-dessus
         ne dirait rien que la rangée ne dise déjà. --}}
    <section class="pb-10 pt-4 lg:pb-14 lg:pt-6" aria-label="Ils nous font confiance">
        {{-- Aucun fond propre : le bandeau se pose sur le motif du site, et
             traverse l'écran d'un bord à l'autre sans conteneur centré. --}}
        <div class="defile-cadre overflow-hidden">
            <div class="defile flex w-max items-center gap-10 sm:gap-14">
                {{-- Deux moitiés identiques : la seconde prend le relais quand
                     la première sort du cadre, ce qui rend la boucle invisible. --}}
                @foreach ([1, 2] as $moitie)
                    @for ($i = 0; $i < $passes; $i++)
                        @foreach ($logos as $logo)
                            <img src="{{ $logo['url'] }}" alt="{{ $moitie === 1 && $i === 0 ? ($logo['nom'] ?? '') : '' }}"
                                 loading="lazy" decoding="async"
                                 class="h-8 w-auto shrink-0 object-contain opacity-55 transition-opacity hover:opacity-100 sm:h-10"
                                 @if ($moitie === 2 || $i > 0) aria-hidden="true" @endif>
                        @endforeach
                    @endfor
                @endforeach
            </div>
        </div>
    </section>
@endif
