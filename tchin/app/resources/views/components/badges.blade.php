@props([
    // Ce que renvoie App\Support\Badges::pour($user).
    'badges',
    'taille' => 'h-4 w-4',
])

{{-- Les badges à côté du nom. Chacun ouvre la feuille qui dit pourquoi on le
     voit : elle vit dans le gabarit de l'espace connecté (variable « badge »). --}}
@foreach ($badges as $b)
    <button type="button" x-on:click.stop="badge = '{{ $b['cle'] }}'" aria-label="{{ $b['titre'] }}"
            class="grid shrink-0 place-items-center rounded-full p-0.5">
        @if ($b['type'] === 'drapeau')
            <img src="{{ $b['img'] }}" alt="" class="{{ $taille }} rounded-full object-cover">
        @else
            <x-badge :type="$b['type']" :class="$taille" />
        @endif
    </button>
@endforeach
