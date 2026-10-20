@extends('emails._layout')

@section('contenu')
    <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">Bon week-end{{ $prenom ? ', '.$prenom : '' }}</p>
    <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.6;">
        La semaine est finie. Vos paiements, eux, continuent&nbsp;: Tchin encaisse
        samedi et dimanche comme les autres jours.
    </p>

    <div style="margin:22px 0 0;background:#FDE8D4;border-radius:16px;padding:22px;">
        <p style="margin:0;color:#3A1C0A;font-size:15px;line-height:1.7;">
            Reposez-vous bien. On garde la ligne ouverte.
        </p>
    </div>

    @include('emails._bouton', ['url' => $url, 'texte' => 'Voir mon tableau de bord'])
@endsection

@section('pied')
    Message hebdomadaire envoyé aux utilisateurs Tchin.
@endsection
