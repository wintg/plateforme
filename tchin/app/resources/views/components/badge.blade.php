@props([
    // verifie (bleu), partenaire (doré), non_verifie (rouge)
    'type' => 'verifie',
    // Prise en « prop » et non fusionnée : la taille passée remplace celle-ci
    // au lieu de s'y ajouter (sinon c'est la feuille de style qui trancherait).
    'class' => 'h-4 w-4',
])

@php
    // Un dégradé par dessin : une définition partagée ne se peint plus quand le
    // premier dessin de la page est masqué (l'en-tête bureau, sur téléphone).
    $id = 'sceau-'.\Illuminate\Support\Str::random(8);
    $fond = ['verifie' => '#1D9BF0', 'non_verifie' => '#E5484D'][$type] ?? 'url(#'.$id.')';
@endphp

{{-- Le sceau des badges : une rosace à douze pointes arrondies, et dedans une
     coche (bleu, doré) ou un point d'exclamation (rouge). --}}
<svg viewBox="0 0 24 24" class="{{ $class }}" {{ $attributes }} aria-hidden="true">
    @if ($type === 'partenaire')
        <defs>
            <linearGradient id="{{ $id }}" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#F9DE83"/>
                <stop offset=".5" stop-color="#E2AE34"/>
                <stop offset="1" stop-color="#B7841B"/>
            </linearGradient>
        </defs>
    @endif
    <path d="M12 1.4L14.3 3.4 17.3 2.82 18.29 5.71 21.18 6.7 20.6 9.7 22.6 12 20.6 14.3 21.18 17.3 18.29 18.29 17.3 21.18 14.3 20.6 12 22.6 9.7 20.6 6.7 21.18 5.71 18.29 2.82 17.3 3.4 14.3 1.4 12 3.4 9.7 2.82 6.7 5.71 5.71 6.7 2.82 9.7 3.4Z"
          fill="{{ $fond }}" stroke="{{ $fond }}" stroke-width="1.6" stroke-linejoin="round"/>
    @if ($type === 'non_verifie')
        <path d="M12 7.3v5.4" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>
        <circle cx="12" cy="16.3" r="1.3" fill="#fff"/>
    @else
        <path d="M8 12.3l2.7 2.7 5.4-5.6" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
    @endif
</svg>
