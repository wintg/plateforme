<!doctype html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light only">
<meta name="supported-color-schemes" content="light only">
<title>Ton code letou</title>
{{-- Gabarit du kit letou v2.0 (kits/3_letou_kit_v2.0/email/letou_email_code.html). --}}
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;700&amp;family=JetBrains+Mono:wght@800&amp;display=swap" rel="stylesheet">
<style>
  body { margin:0; padding:0; background:#FFF4E3; }
  img { border:0; display:block; }
  a { color:#A84A08; }
  @media (max-width:480px) {
    .wg-out { padding:12px !important; }
    .wg-logo-c { width:200px !important; }
    .wg-logo { width:200px !important; height:auto !important; }
    .wg-pad { padding:22px 18px 18px 18px !important; }
    .wg-h1 { font-size:26px !important; line-height:30px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#FFF4E3">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#FFF4E3">Ton code letou&nbsp;: {{ $code }}. Il reste valable 10 minutes.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFF4E3" style="background:#FFF4E3">
<tr><td class="wg-out" align="center" style="padding:18px">
<table role="presentation" width="564" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:564px">

  <!-- le logo, le ruban du haut&nbsp;; à droite, le ruban qui descend -->
  <tr>
    <td colspan="2" valign="top" style="padding:0">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td class="wg-logo-c" width="280" valign="top" style="width:280px"><a href="https://wintg.group" style="text-decoration:none"><img class="wg-logo" src="{{ $images }}/letou_email_logo.png" width="280" height="43" alt="letou | Wintg" style="display:block;border:0"></a></td>
        <td width="14" style="width:14px;font-size:0;line-height:0">&nbsp;</td>
        <td valign="top"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td height="24" bgcolor="#E67A1E" style="background-color:#E67A1E;background-image:url({{ $images }}/letou_email_motif.png);background-repeat:repeat;background-position:right top;background-size:176px 176px;border-radius:8px 0 0 8px;font-size:0;line-height:0;height:24px">&nbsp;</td></tr></table></td>
      </tr></table>
    </td>
    <td rowspan="3" width="24" valign="top" bgcolor="#E67A1E" style="background-color:#E67A1E;background-image:url({{ $images }}/letou_email_motif.png);background-repeat:repeat;background-position:left top;background-size:176px 176px;border-radius:0 8px 8px 8px;font-size:0;line-height:0;width:24px">&nbsp;</td>
  </tr>
  <tr><td colspan="2" height="14" style="height:14px;font-size:0;line-height:0">&nbsp;</td></tr>

  <!-- le ruban de gauche, et le message -->
  <tr>
    <td rowspan="2" width="24" valign="top" bgcolor="#E67A1E" style="background-color:#E67A1E;background-image:url({{ $images }}/letou_email_motif.png);background-repeat:repeat;background-position:left bottom;background-size:176px 176px;border-radius:8px 8px 0 0;font-size:0;line-height:0;width:24px">&nbsp;</td>
    <td class="wg-pad" valign="top" style="padding:28px 30px 20px 30px;font-family:Figtree, 'Segoe UI', Arial, Helvetica, sans-serif;font-size:16px;line-height:25px;color:#3A1C0A">

      <!-- DÉBUT DU MESSAGE -->
      <img src="{{ $images }}/letou-salut.gif" width="64" height="64" alt="" style="display:block;border:0;margin:0 0 16px">
      <div class="wg-h1" style="font-family:'JetBrains Mono', Menlo, Consolas, monospace;font-weight:800;font-size:26px;line-height:31px;letter-spacing:-.4px;color:#3A1C0A">Ton code letou</div>
      <p style="margin:16px 0 0">{{ $prenom ? 'Bonjour '.$prenom.',' : 'Bonjour,' }}</p>
      <p style="margin:10px 0 0">Voici ton code pour te connecter à letou. Il reste valable 10 minutes.</p>
      <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px"><tr>
        <td bgcolor="#F2E8D9" style="background:#F2E8D9;border-radius:12px;padding:14px 26px;font-family:'JetBrains Mono', Menlo, Consolas, monospace;font-weight:800;font-size:34px;line-height:42px;letter-spacing:8px;color:#3A1C0A">{{ $code }}</td>
      </tr></table>
      <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#6E5846">Tu n’as rien demandé&nbsp;? Ignore cet e-mail&nbsp;: personne ne peut entrer sans ce code. Ne le donne à personne, même à quelqu’un qui dit travailler chez Wintg.</p>
      <p style="margin:18px 0 0">L’équipe letou</p>
      <!-- FIN DU MESSAGE -->

      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:34px"><tr><td style="border-top:1px solid #EADFD0;padding-top:12px;font-family:Figtree, 'Segoe UI', Arial, Helvetica, sans-serif;font-size:12.5px;line-height:20px;color:#6E5846">letou, une solution Wintg · Lomé - Togo · <a href="mailto:contact@wintg.group" style="color:#6E5846;text-decoration:none">contact@wintg.group</a><br>Tu reçois cet e-mail parce que quelqu’un a demandé à se connecter à letou avec cette adresse.</td></tr></table>
    </td>
  </tr>
  <tr><td height="14" style="height:14px;font-size:0;line-height:0">&nbsp;</td><td height="14" style="height:14px;font-size:0;line-height:0">&nbsp;</td></tr>

  <!-- le ruban du bas, puis l'adresse du site -->
  <tr>
    <td colspan="3" style="padding:0">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td height="24" bgcolor="#E67A1E" style="background-color:#E67A1E;background-image:url({{ $images }}/letou_email_motif.png);background-repeat:repeat;background-position:left top;background-size:176px 176px;border-radius:0 8px 8px 8px;font-size:0;line-height:0;height:24px">&nbsp;</td>
        <td width="14" style="width:14px;font-size:0;line-height:0">&nbsp;</td>
        <td width="124" align="right" valign="middle" style="width:124px;white-space:nowrap;font-family:Figtree, 'Segoe UI', Arial, Helvetica, sans-serif;font-size:15px;line-height:24px"><a href="https://wintg.group" style="color:#A84A08;text-decoration:none"><img src="{{ $images }}/letou_email_bille.png" width="16" height="16" alt="" style="display:inline-block;vertical-align:-3px;border:0;margin-right:6px">wintg.group</a></td>
      </tr></table>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body>
</html>
