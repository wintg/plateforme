@extends('emails._layout')

@section('contenu')
    <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">
        {{ $prenom ? $prenom.', v' : 'V' }}otre compte n'est pas encore actif
    </p>

    @if ($raison === 'kyc')
        <p style="margin:0 0 4px;color:#6E5846;font-size:14px;line-height:1.6;">
            Votre vérification d'identité n'est pas terminée. Tant qu'elle ne l'est pas,
            votre compte ne peut encaisser aucun paiement.
        </p>
        <div style="margin:22px 0 0;background:#FDE8D4;border-radius:16px;padding:20px 22px;text-align:left;">
            <p style="margin:0 0 10px;color:#3A1C0A;font-size:14px;">Il vous reste à :</p>
            <p style="margin:0 0 6px;color:#6E5846;font-size:14px;line-height:1.6;">1. Envoyer une pièce d'identité en cours de validité</p>
            <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.6;">2. Attendre la validation - elle prend moins de 24&nbsp;heures</p>
        </div>
        @include('emails._bouton', ['url' => $url, 'texte' => 'Terminer ma vérification'])
    @else
        <p style="margin:0 0 4px;color:#6E5846;font-size:14px;line-height:1.6;">
            Votre compte est vérifié, mais aucun paiement n'y transite encore.
            Il ne manque qu'une application pour obtenir vos clés et commencer à encaisser.
        </p>
        <div style="margin:22px 0 0;background:#FDE8D4;border-radius:16px;padding:20px 22px;text-align:left;">
            <p style="margin:0 0 10px;color:#3A1C0A;font-size:14px;">Trois minutes suffisent :</p>
            <p style="margin:0 0 6px;color:#6E5846;font-size:14px;line-height:1.6;">1. Créez une application pour obtenir vos clés</p>
            <p style="margin:0 0 6px;color:#6E5846;font-size:14px;line-height:1.6;">2. Testez en Sandbox, sans risque</p>
            <p style="margin:0;color:#6E5846;font-size:14px;line-height:1.6;">3. Passez en Live quand vous êtes prêt</p>
        </div>
        @include('emails._bouton', ['url' => $url, 'texte' => 'Créer mon application'])
    @endif

    <p style="margin:20px 0 0;color:#6E5846;font-size:13px;line-height:1.6;">
        Un blocage&nbsp;? Répondez simplement à cet email, nous vous répondons.
    </p>
@endsection

@section('pied')
    Vous recevez ce rappel parce que votre inscription sur Tchin n'est pas finalisée.
    Il s'arrête dès que votre compte est actif.
@endsection
