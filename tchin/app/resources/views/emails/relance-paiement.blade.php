@extends('emails._layout')

@php
    $de = $lien->user?->business_name ?: 'Votre marchand';
    $pct = rtrim(rtrim(number_format($taux * 100, 2, ',', ''), '0'), ',');
    $prix = $lien->is_fixed && $lien->amount ? number_format((int) $lien->amount, 0, ',', ' ').' F' : null;
@endphp

@section('apercu', $sorte === 'echec' ? 'Rien n’a été prélevé : vous pouvez réessayer en un instant.' : 'Votre commande vous attend : '.$lien->title)

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">{{ $sorte === 'echec' ? 'Le paiement n’a pas abouti' : 'Il ne manque que le paiement' }}</div>
    <p style="margin:16px 0 0">Bonjour,</p>
    @if ($sorte === 'echec')
        <p style="margin:10px 0 0">Votre paiement pour <span style="color:#A84A08">{{ $lien->title }}</span>{{ $prix ? ' ('.$prix.')' : '' }} chez {{ $de }} n’est pas passé.</p>
        <p style="margin:10px 0 0;color:#6E5846">{{ \App\Services\Relances::raison($tx) }}</p>
    @else
        <p style="margin:10px 0 0">Vous avez commencé à commander <span style="color:#A84A08">{{ $lien->title }}</span>{{ $prix ? ' ('.$prix.')' : '' }} chez {{ $de }}, sans aller jusqu’au paiement. {{ $lien->kind === 'formulaire' ? 'Vos réponses sont gardées : il' : 'Il' }} ne reste qu’à payer.</p>
    @endif
    @if ($taux > 0)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px"><tr>
            <td bgcolor="#FCE6CF" style="background:#FCE6CF;border-radius:12px;padding:12px 20px;color:#3A1C0A">Tchin vous offre <b>{{ $pct }} %</b> sur ce paiement en Mobile Money, pendant 3 jours.</td>
        </tr></table>
    @endif
    @include('emails._bouton', ['url' => $url, 'texte' => $sorte === 'echec' ? 'Réessayer le paiement' : 'Terminer mon paiement'])
    <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#6E5846">Votre moyen de paiement habituel sera proposé en premier.</p>
@endsection

@section('raison', 'Vous recevez ce message car vous avez commencé un paiement à '.$de.' avec cette adresse.')
