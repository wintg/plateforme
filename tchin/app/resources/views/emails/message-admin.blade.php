@extends('emails._layout')

@section('align', 'text-align:left;')

@section('contenu')
    <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">{{ $titre }}</p>

    {{-- Le prénom quand nous le connaissons, rien quand ce n'est qu'un
         identifiant tiré de l'adresse. Voir le trait Prenom. --}}
    <p style="margin:0 0 14px;color:#3A1C0A;font-size:15px;">Bonjour{{ $prenom ? ' '.$prenom : '' }},</p>

    {{-- Le corps est saisi par un administrateur : on l'échappe, puis on ne
         restitue que les sauts de ligne. Aucun HTML n'est interprété. --}}
    <div style="color:#3A1C0A;font-size:15px;line-height:1.7;">
        {!! nl2br(e($corps)) !!}
    </div>

    @if ($url)
        @include('emails._bouton', ['url' => $url, 'texte' => $urlTexte])
    @endif
@endsection
