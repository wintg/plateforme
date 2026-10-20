@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
@endphp
@extends('emails._layout')

@section('align', 'text-align:left;')

@section('contenu')
    <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">Votre relevé de {{ $r['mois'] }}</p>
    <p style="margin:0 0 20px;color:#6E5846;font-size:14px;line-height:1.6;">
        {{ $prenom ? 'Bonjour '.$prenom.', voici' : 'Voici' }} ce qui s’est passé sur votre compte Tchin le mois dernier :
        {{ $r['operations'] }} opération{{ $r['operations'] > 1 ? 's' : '' }} aboutie{{ $r['operations'] > 1 ? 's' : '' }}.
    </p>

    {{-- Ce qui est entré, ce qui est sorti. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FDE8D4;border-radius:18px;">
        <tr>
            <td style="padding:18px 20px;width:50%;">
                <p style="margin:0 0 4px;color:#6E5846;font-size:12px;">Entré</p>
                <p style="margin:0;color:#3A1C0A;font-size:22px;">{{ $fmt($r['entrees']) }} <span style="font-size:12px;color:#A84A08;">FCFA</span></p>
            </td>
            <td style="padding:18px 20px;width:50%;">
                <p style="margin:0 0 4px;color:#6E5846;font-size:12px;">Sorti</p>
                <p style="margin:0;color:#3A1C0A;font-size:22px;">{{ $fmt($r['sorties']) }} <span style="font-size:12px;color:#A84A08;">FCFA</span></p>
            </td>
        </tr>
    </table>
    @if ($r['frais'])
        <p style="margin:8px 0 0;color:#6E5846;font-size:12px;">Frais payés sur le mois : {{ $fmt($r['frais']) }} FCFA</p>
    @endif

    {{-- Pays par pays, avec le solde d'aujourd'hui. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;font-size:13px;color:#3A1C0A;">
        <tr>
            <td style="color:#6E5846;padding:6px 0;">Pays</td>
            <td align="right" style="color:#6E5846;padding:6px 0;">Entré</td>
            <td align="right" style="color:#6E5846;padding:6px 0;">Sorti</td>
            <td align="right" style="color:#6E5846;padding:6px 0;">Solde</td>
        </tr>
        @foreach ($r['pays'] as $p)
            <tr>
                <td style="padding:7px 0;border-top:1px solid #F1E8DC;">{{ $p['nom'] }}</td>
                <td align="right" style="padding:7px 0;border-top:1px solid #F1E8DC;">{{ $fmt($p['entrees']) }}</td>
                <td align="right" style="padding:7px 0;border-top:1px solid #F1E8DC;">{{ $fmt($p['sorties']) }}</td>
                <td align="right" style="padding:7px 0;border-top:1px solid #F1E8DC;">{{ $fmt($p['solde']) }}</td>
            </tr>
        @endforeach
    </table>

    @include('emails._bouton', ['url' => $url, 'texte' => 'Voir mes transactions'])
@endsection

@section('pied')
    Vous recevez ce relevé parce que vous l’avez activé dans vos paramètres Tchin. Vous pouvez le couper au même endroit.
@endsection
