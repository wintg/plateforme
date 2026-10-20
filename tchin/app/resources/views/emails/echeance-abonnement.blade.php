@extends('emails._layout')

@php
    $de = $sub->apiApp?->name ?: ($sub->user?->business_name ?: 'Votre marchand');
    $prix = number_format((int) $sub->amount, 0, ',', ' ').' F';
    $moyen = ['tchin' => 'votre compte Tchin', 'crypto' => 'crypto', 'momo' => 'Mobile Money', 'lien' => 'Mobile Money'][$sub->moyen] ?? 'le moyen choisi';
@endphp

@section('apercu', 'Votre abonnement '.$sub->plan_name.' se renouvelle le '.$date.'.')

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Votre abonnement se renouvelle</div>
    <p style="margin:16px 0 0">Bonjour,</p>
    <p style="margin:10px 0 0">Votre abonnement <span style="color:#A84A08">{{ $sub->plan_name }}</span> chez {{ $de }} ({{ $prix }}, {{ mb_strtolower($sub->intervalLabel()) }}) arrive à échéance le <b style="font-weight:normal;color:#3A1C0A">{{ $date }}</b>.</p>
    @if ($url)
        <p style="margin:10px 0 0;color:#6E5846">Payez-le dès maintenant avec {{ $moyen }} : le montant exact vous est donné sur la page.@if (in_array($sub->moyen, ['momo', 'lien'], true)) Sinon, le {{ $date }}, vous recevrez la demande sur votre téléphone : validez-la avec votre code secret.@endif</p>
        @include('emails._bouton', ['url' => $url, 'texte' => 'Payer mon abonnement'])
    @else
        <p style="margin:10px 0 0;color:#6E5846">Ouvrez Tchin, puis <b style="font-weight:normal;color:#3A1C0A">Prélèvements</b> : la demande de paiement vous y attend. Vous pouvez aussi l’annuler.</p>
        @include('emails._bouton', ['url' => url('/prelevements'), 'texte' => 'Ouvrir mes prélèvements'])
    @endif
    <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#6E5846">Sans paiement d’ici le {{ $limite }}, l’abonnement s’arrête chez {{ $de }}.</p>
@endsection

@section('raison', 'Vous recevez ce message car vous êtes abonné à '.$sub->plan_name.' chez '.$de.'.')
