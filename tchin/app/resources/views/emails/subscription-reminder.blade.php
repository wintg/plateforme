@php
    $fmt  = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $date = $sub->next_charge_at?->format('d/m/Y');
@endphp
@extends('emails._layout')

@section('apercu', 'Votre abonnement '.$marchand.' sera prélevé dans '.$days.' jour'.($days > 1 ? 's' : '').'.')

@section('contenu')
    <p style="margin:0;font-size:14px;line-height:21px;color:#6E5846">Rappel · {{ $marchand }}</p>
    <div class="wg-h1" style="margin-top:6px;font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Votre abonnement sera prélevé dans {{ $days }} jour{{ $days > 1 ? 's' : '' }}.</div>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px"><tr>
        <td bgcolor="#FDE8D4" style="background:#FDE8D4;border-radius:12px;padding:16px 22px">
            <p style="margin:0;font-size:14px;line-height:20px;color:#6E5846">{{ $sub->plan_name }}</p>
            <p style="margin:4px 0 0;font-size:30px;line-height:34px;color:#3A1C0A">{{ $fmt($sub->amount) }}&nbsp;<span style="font-size:15px;color:#A84A08">F CFA</span></p>
            <p style="margin:2px 0 0;font-size:14px;line-height:20px;color:#6E5846">{{ $sub->intervalLabel() }}</p>
        </td>
    </tr></table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px;font-size:15px;line-height:22px">
        <tr>
            <td style="padding:7px 0;border-top:1px solid #EADFD0;color:#6E5846">Date du prélèvement</td>
            <td align="right" style="padding:7px 0;border-top:1px solid #EADFD0">{{ $date }}</td>
        </tr>
        <tr>
            <td style="padding:7px 0;border-top:1px solid #EADFD0;color:#6E5846">Numéro débité</td>
            <td align="right" style="padding:7px 0;border-top:1px solid #EADFD0">{{ $sub->customer_phone }}</td>
        </tr>
    </table>

    <p style="margin:20px 0 0">Le jour venu, une demande de confirmation arrivera sur ce numéro&nbsp;: validez-la avec votre code secret. Gardez le solde nécessaire d’ici là.</p>
    <p style="margin:12px 0 0;font-size:14px;line-height:21px;color:#6E5846">Pour arrêter cet abonnement, contactez {{ $marchand }}&nbsp;: c’est chez lui que vous l’avez souscrit.</p>
@endsection

@section('raison', 'Vous recevez ce message car vous avez souscrit un abonnement payé avec Tchin.')
