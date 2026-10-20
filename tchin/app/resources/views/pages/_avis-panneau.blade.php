{{-- Le contenu du panneau des notifications (ordinateur) : chargé à son ouverture
     par components/panneau-notifications (NotificationController@index, ?panneau=1). --}}
<div x-data="{ reste: {{ $avis->count() }} }" x-on:avis-retire="reste = Math.max(0, reste - 1)">
    @include('pages._avis-liste', ['deuxColonnes' => false])
</div>
