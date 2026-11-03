{{-- Gabarit commun à tous les e-mails Tchin : celui du kit Tchin v1.0 (email/tchin_email_notification.html),
     le même cadre que Wintg. En tête « tchin | Wintg », des rubans de motif orange autour du message,
     « tchin.tech » en bas à droite. Pas de signature : personne n'écrit au nom de Tchin.
     Les images vivent sur https://tchin.tech/email/.

     Sections : contenu (obligatoire), pied (facultatif : une phrase au-dessus des mentions),
     raison (facultatif : pourquoi on reçoit ce message), apercu (facultatif : la ligne vue dans la boîte),
     align (facultatif, gardé pour les anciennes vues). Mise en page en tableaux et styles en ligne :
     c'est ce que lisent les messageries. --}}
@php
    $site = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $img  = $site.'/email';
    // Un autre site du groupe peut changer l'en-tête et le pied (24 oct. 2026 : Wintg Académie).
    $emailLogo = $emailLogo ?? 'tchin_email_logo.png';
    $emailLogoAlt = $emailLogoAlt ?? 'tchin | Wintg';
    $emailLien = $emailLien ?? $site;
    $emailSite = $emailSite ?? 'tchin.tech';
    $emailPile = $emailPile ?? 'tchin_email_pile.png';
    $emailSignature = $emailSignature ?? 'Tchin, une solution Wintg';
    $emailRaison = $emailRaison ?? 'Vous recevez ce message car vous avez un compte sur tchin.tech.';
    $ruban = "background-color:#E67A1E;background-image:url({$img}/tchin_email_motif.png);background-repeat:repeat;background-size:176px 176px;font-size:0;line-height:0;";
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light only">
<meta name="supported-color-schemes" content="light only">
<link href="https://fonts.googleapis.com/css2?family=Slabo+27px&amp;display=swap" rel="stylesheet">
<style>
  body { margin:0; padding:0; background:#FFF8EF; }
  img { border:0; display:block; }
  a { color:#A84A08; }
  @media (max-width:480px) {
    .wg-out { padding:12px !important; }
    .wg-logo-c { width:220px !important; }
    .wg-logo { width:220px !important; height:auto !important; }
    .wg-pad { padding:22px 18px 18px 18px !important; }
    .wg-h1 { font-size:26px !important; line-height:30px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#FFF8EF">
@hasSection('apercu')
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#FFF8EF">@yield('apercu')</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFF8EF" style="background:#FFF8EF">
<tr><td class="wg-out" align="center" style="padding:18px">
<table role="presentation" width="564" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:564px">

  <tr>
    <td colspan="2" valign="top" style="padding:0">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td class="wg-logo-c" width="300" valign="top" style="width:300px"><a href="{{ $emailLien }}" style="text-decoration:none"><img class="wg-logo" src="{{ $img }}/{{ $emailLogo }}" width="300" height="45" alt="{{ $emailLogoAlt }}" style="display:block;border:0"></a></td>
        <td width="14" style="width:14px;font-size:0;line-height:0">&nbsp;</td>
        <td valign="top"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td height="24" bgcolor="#E67A1E" style="{{ $ruban }}background-position:right top;border-radius:8px 0 0 8px;height:24px">&nbsp;</td></tr></table></td>
      </tr></table>
    </td>
    <td rowspan="3" width="24" valign="top" bgcolor="#E67A1E" style="{{ $ruban }}background-position:left top;border-radius:0 8px 8px 8px;width:24px">&nbsp;</td>
  </tr>
  <tr><td colspan="2" height="14" style="height:14px;font-size:0;line-height:0">&nbsp;</td></tr>

  <tr>
    <td rowspan="2" width="24" valign="top" bgcolor="#E67A1E" style="{{ $ruban }}background-position:left bottom;border-radius:8px 8px 0 0;width:24px">&nbsp;</td>
    <td class="wg-pad" valign="top" style="padding:28px 30px 20px 30px;font-family:'Slabo 27px', Georgia, 'Times New Roman', serif;font-size:16px;line-height:25px;color:#3A1C0A;text-align:left">

      @yield('contenu')

      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:34px"><tr><td style="border-top:1px solid #EADFD0;padding-top:12px;font-family:Georgia,'Times New Roman',serif;font-size:12.5px;line-height:20px;color:#6E5846">
        @hasSection('pied')@yield('pied')<br>@endif
        {{ $emailSignature }} · Lomé, Togo · <a href="mailto:contact@wintg.group" style="color:#6E5846;text-decoration:none">contact@wintg.group</a><br>
        @hasSection('raison')@yield('raison')@else {{ $emailRaison }}@endif
      </td></tr></table>
    </td>
  </tr>
  <tr><td height="14" style="height:14px;font-size:0;line-height:0">&nbsp;</td><td height="14" style="height:14px;font-size:0;line-height:0">&nbsp;</td></tr>

  <tr>
    <td colspan="3" style="padding:0">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td height="24" bgcolor="#E67A1E" style="{{ $ruban }}background-position:left top;border-radius:0 8px 8px 8px;height:24px">&nbsp;</td>
        <td width="14" style="width:14px;font-size:0;line-height:0">&nbsp;</td>
        <td width="124" align="right" valign="middle" style="width:124px;white-space:nowrap;font-family:'Slabo 27px', Georgia, 'Times New Roman', serif;font-size:15px;line-height:24px"><a href="{{ $emailLien }}" style="color:#A84A08;text-decoration:none">@if ($emailPile)<img src="{{ $img }}/{{ $emailPile }}" width="22" height="14" alt="" style="display:inline-block;vertical-align:-1px;border:0;margin-right:6px">@endif{{ $emailSite }}</a></td>
      </tr></table>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body>
</html>
