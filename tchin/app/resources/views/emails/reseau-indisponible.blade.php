@extends('emails._layout')

@section('contenu')
    @if ($retabli)
        <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">{{ $reseau }} refonctionne{{ $prenom ? ', '.$prenom : '' }}</p>
        <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.6;">
            L’interruption est terminée&nbsp;: {{ $quoi }} passent de nouveau normalement.
            Vous n’avez rien à faire, ce réseau est déjà réactivé sur votre compte.
        </p>
    @else
        <p style="margin:0 0 6px;color:#3A1C0A;font-size:18px;">{{ $reseau }} ne répond plus{{ $prenom ? ', '.$prenom : '' }}</p>
        <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.6;">
            Chez notre opérateur, <strong>{{ $quoi }}</strong> de ce réseau sont
            momentanément interrompus. Ce n’est pas un problème de votre compte&nbsp;:
            tous les marchands sont concernés.
        </p>

        <div style="margin:22px 0 0;background:#FDE8D4;border-radius:16px;padding:22px;">
            <p style="margin:0 0 10px;color:#3A1C0A;font-size:15px;">Ce que ça change pour vous</p>
            @if ($canal === 'out')
                <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.7;">
                    Vous pouvez continuer à encaisser sur ce réseau&nbsp;: seuls les
                    <strong>retraits vers un numéro de ce réseau</strong> sont bloqués.
                    Choisissez un autre réseau pour retirer, ou attendez le rétablissement.
                    Aucun argent n’est perdu&nbsp;: ce qui n’a pas pu partir reste sur votre solde.
                </p>
            @else
                <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.7;">
                    Vos clients ne peuvent pas payer avec ce réseau pour l’instant. Le
                    moyen est retiré de vos pages de paiement pour leur éviter des échecs&nbsp;;
                    les autres réseaux du pays restent disponibles. Aucun paiement en cours n’est perdu.
                </p>
            @endif
        </div>

        <p style="margin:18px 0 0;color:#6E5846;font-size:14px;line-height:1.6;">
            Nous surveillons le rétablissement et réactivons le réseau dès qu’il répond.
            Vous recevrez un second message à ce moment-là.
        </p>
    @endif

    @include('emails._bouton', ['url' => $url, 'texte' => 'Voir mon tableau de bord'])
@endsection

@section('pied')
    Message envoyé automatiquement aux marchands Tchin lors d’une interruption réseau.
@endsection
