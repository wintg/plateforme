@extends('emails._layout')

@section('apercu', 'Votre code de connexion à Wintg Académie : '.$code)

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Votre code de connexion</div>
    <p style="margin:16px 0 0">Bonjour,</p>
    <p style="margin:10px 0 0">Saisissez ce code sur Wintg Académie pour vous connecter&nbsp;:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px"><tr>
        <td bgcolor="#FDE8D4" style="background:#FDE8D4;border-radius:12px;padding:16px 26px;font-family:'Slabo 27px', Georgia, serif;font-size:38px;line-height:44px;letter-spacing:8px;color:#3A1C0A">{{ trim(chunk_split((string) $code, 3, ' ')) }}</td>
    </tr></table>
    <p style="margin:20px 0 0">Ce code expire dans <span style="color:#A84A08">10&nbsp;minutes</span>. Il vous connecte aussi à votre compte Tchin.</p>
    <p style="margin:14px 0 0;font-size:14px;line-height:21px;color:#6E5846">Ne communiquez jamais ce code, même à quelqu’un qui dit travailler pour Wintg&nbsp;: nous ne vous le demanderons jamais. Si vous n’avez rien demandé, ignorez ce message.</p>
@endsection
