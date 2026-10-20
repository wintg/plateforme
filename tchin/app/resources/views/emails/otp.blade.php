@extends('emails._layout')

@section('apercu', 'Votre code de connexion Tchin : '.$code)

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Votre code de connexion</div>
    <p style="margin:16px 0 0">Bonjour,</p>
    <p style="margin:10px 0 0">Saisissez ce code dans Tchin pour vous connecter&nbsp;:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px"><tr>
        <td bgcolor="#FDE8D4" style="background:#FDE8D4;border-radius:12px;padding:16px 26px;font-family:'Slabo 27px', Georgia, serif;font-size:38px;line-height:44px;letter-spacing:8px;color:#3A1C0A">{{ trim(chunk_split((string) $code, 3, ' ')) }}</td>
    </tr></table>
    <p style="margin:20px 0 0">Ce code expire dans <span style="color:#A84A08">10&nbsp;minutes</span>.</p>
    <p style="margin:14px 0 0;font-size:14px;line-height:21px;color:#6E5846">Ne communiquez jamais ce code, même à quelqu’un qui dit travailler pour Tchin&nbsp;: nous ne vous le demanderons jamais. Si vous n’avez rien demandé, ignorez ce message.</p>
@endsection
