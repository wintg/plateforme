@php
    /*
     * La page des notifications (téléphone, et ordinateur si on y arrive par un
     * lien) : la liste vient de pages/_avis-liste, partagée avec le panneau de
     * droite que la cloche ouvre sur ordinateur (components/panneau-notifications).
     */
@endphp

<x-layouts.app title="Notifications">
{{-- Sur ordinateur (28 sept. 2026) : les mêmes cartes, en deux colonnes sur
     la largeur de l'écran. --}}
<div class="mx-auto w-full max-w-lg pb-4 lg:max-w-5xl"
     x-data="{ reste: {{ $avis->count() }} }"
     x-on:avis-retire="reste = Math.max(0, reste - 1)">

    {{-- Le titre. Plus de mode d'emploi : chaque notification a ses deux boutons. --}}
    <h1 class="text-[1.0909rem] lg:text-xl">Notifications</h1>

    @include('pages._avis-liste', ['deuxColonnes' => true])

</div>
</x-layouts.app>
