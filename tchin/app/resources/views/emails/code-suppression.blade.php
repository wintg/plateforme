@extends('emails._layout')

@section('apercu', 'Code de suppression de votre compte Tchin')

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Supprimer votre compte</div>
    <p style="margin:16px 0 0">Bonjour,</p>
    <p style="margin:10px 0 0">Saisissez ce code dans Tchin pour confirmer la suppression de votre compte&nbsp;:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px"><tr>
        <td bgcolor="#FBE2DC" style="background:#FBE2DC;border-radius:12px;padding:16px 26px;font-family:'Slabo 27px', Georgia, serif;font-size:38px;line-height:44px;letter-spacing:8px;color:#B32E1A">{{ trim(chunk_split((string) $code, 3, ' ')) }}</td>
    </tr></table>
    <p style="margin:20px 0 0">Ce code expire dans <span style="color:#A84A08">10&nbsp;minutes</span>.</p>
    <p style="margin:14px 0 0;font-size:14px;line-height:21px;color:#6E5846">Vous n’avez rien demandé&nbsp;? Ne communiquez ce code à personne&nbsp;: votre compte reste ouvert tant qu’il n’est pas saisi.</p>
@endsection
