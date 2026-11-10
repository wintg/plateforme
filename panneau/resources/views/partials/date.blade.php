{{-- Une date à la française : « 10 nov. 2026 à 03:40 » (heure de Lomé = UTC). --}}
@if ($d){{ $d->locale('fr')->translatedFormat('j M Y \à H:i') }}@else-@endif
