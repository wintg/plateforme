@php
    // Les réseaux réellement branchés, comptés depuis la configuration : cette
    // pastille ne peut donc pas mentir sur ce que la plateforme couvre. Seuls
    // les pays où Tchin travaille comptent (App\Support\Pays).
    $parPays = collect(config('operators.methods', []))->only(\App\Support\Pays::codes());

    $methodes = $parPays
        ->flatMap(fn ($liste) => collect($liste)->where('active', true))
        ->values();

    $pays = $parPays
        ->filter(fn ($liste) => collect($liste)->where('active', true)->isNotEmpty())
        ->count();

    // Une image par opérateur distinct : plusieurs pays partagent le même logo,
    // et cinq ronds identiques ne diraient rien.
    $vignettes = $methodes->pluck('img')->filter()->unique()->take(5)->values();
    $reste = max(0, $methodes->pluck('img')->filter()->unique()->count() - $vignettes->count());
@endphp

{{-- Plus petite sur téléphone : à pleine taille elle occupait presque toute
     la largeur et pesait autant que le titre. --}}
<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 rounded-full border border-ink/15 py-1 pl-1 pr-3 sm:gap-3 sm:py-1.5 sm:pl-1.5 sm:pr-4']) }}>
    <div class="flex -space-x-2 sm:-space-x-2.5">
        @foreach ($vignettes as $img)
            <img src="{{ \App\Support\Logo::url($img) }}" alt="" loading="lazy" decoding="async"
                 class="h-6 w-6 rounded-full border-2 border-brand-50 bg-white object-cover sm:h-8 sm:w-8">
        @endforeach

        @if ($reste > 0)
            <span class="grid h-6 w-6 place-items-center rounded-full border-2 border-brand-50 bg-ink text-[0.5455rem] text-brand-50 sm:h-8 sm:w-8 sm:text-[0.6667rem]" aria-hidden="true">+{{ $reste }}</span>
        @endif
    </div>

    <span class="text-[0.6667rem] leading-none text-ink/60 sm:text-sm">{{ $methodes->count() }} opérateurs · {{ $pays }} pays</span>
</div>
