@extends('emails._layout')

@section('contenu')
    <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">Bon début {{ $duMois }}{{ $prenom ? ', '.$prenom : '' }}</p>
    <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.6;">
        Un nouveau mois commence. Qu’il vous apporte de beaux projets, et des
        encaissements qui arrivent sans accroc.
    </p>

    <div style="margin:22px 0 0;background:#FDE8D4;border-radius:16px;padding:22px;">
        <p style="margin:0;color:#3A1C0A;font-size:15px;line-height:1.7;">
            Bon mois {{ $duMois }} à vous et à tout ce que vous entreprenez.
        </p>
    </div>

    @include('emails._bouton', ['url' => $url, 'texte' => 'Voir mon tableau de bord'])
@endsection

@section('pied')
    Message mensuel envoyé aux utilisateurs Tchin.
@endsection
