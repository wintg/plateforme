@php
    /** Espace fine insécable entre les tranches : 7 218, 86 616. */
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#F4F4F5;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F4F5;padding:32px 16px;">
<tr><td align="center">
<table role="presentation" width="520" cellpadding="0" cellspacing="0" style="width:100%;max-width:520px;background:#ffffff;border:1px solid #E4E4E7;border-radius:12px;">
<tr><td style="padding:34px 30px;">

    <p style="margin:0 0 20px;color:#18181B;font-size:15px;line-height:1.6;">
        Bonjour {{ $nom }},
    </p>

    <p style="margin:0 0 20px;color:#18181B;font-size:15px;line-height:1.6;">
        Votre {{ $service }} arrive à échéance dans {{ $delai }}.
    </p>

    <p style="margin:0 0 14px;color:#18181B;font-size:15px;line-height:1.6;">
        Afin d'assurer la continuité de vos services, un tarif préférentiel de
        renouvellement vous est réservé jusqu'au
        <strong>{{ $echeance }}</strong> :
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
           style="background:#FAFAFA;border:1px solid #E4E4E7;border-radius:8px;margin-bottom:20px;">
        <tr>
            <td style="padding:14px 18px;color:#52525B;font-size:14px;">Tarif mensuel</td>
            <td align="right" style="padding:14px 18px;color:#18181B;font-size:15px;font-weight:bold;white-space:nowrap;">
                {{ $fmt($mensuel) }} {{ $devise }}
            </td>
        </tr>
        <tr>
            <td style="padding:14px 18px;border-top:1px solid #E4E4E7;color:#52525B;font-size:14px;">Soit sur douze mois</td>
            <td align="right" style="padding:14px 18px;border-top:1px solid #E4E4E7;color:#18181B;font-size:15px;font-weight:bold;white-space:nowrap;">
                {{ $fmt($annuel) }} {{ $devise }}
            </td>
        </tr>
    </table>

    <p style="margin:0 0 20px;color:#18181B;font-size:15px;line-height:1.6;">
        Au-delà de cette date, le tarif applicable sera de
        <strong>{{ $fmt($mensuelApres) }} {{ $devise }} par mois</strong>.
    </p>

    <p style="margin:0;color:#18181B;font-size:15px;line-height:1.6;">
        Nous vous invitons à procéder au renouvellement avant le {{ $echeance }}
        afin de conserver ce tarif et d'éviter toute interruption de service.
    </p>

</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
