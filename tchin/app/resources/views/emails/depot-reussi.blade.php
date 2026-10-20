@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $nbCrypto = fn ($n) => rtrim(rtrim(number_format((float) $n, 6, ',', ' '), '0'), ',');
@endphp
@extends('emails._layout')

@section('align', 'text-align:left;')

@section('contenu')
    <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">Dépôt réussi</p>
    <p style="margin:0 0 20px;color:#6E5846;font-size:14px;line-height:1.6;">Votre dépôt a été fait avec succès : l’argent est sur votre solde.</p>

    <div style="background:#FDE8D4;border-radius:18px;padding:20px 22px;text-align:center;">
        <p style="margin:0 0 4px;color:#6E5846;font-size:12px;">{{ $solde }}</p>
        <p style="margin:0;color:#3A1C0A;font-size:30px;line-height:1.1;">
            + {{ $crypto ? $nbCrypto($credite) : $fmt($credite) }} <span style="font-size:14px;color:#A84A08;">{{ $devise }}</span>
        </p>
        @if ($crypto && $xof)
            <p style="margin:8px 0 0;color:#6E5846;font-size:12px;">≈ {{ $fmt($xof) }} FCFA au cours du moment</p>
        @endif
    </div>

    @if ($tchin > 0)
        {{-- Le cashback : la carte cadeau, noire comme sur le site --}}
        <div style="margin-top:14px;background:#3A1C0A;border-radius:18px;padding:16px 20px;">
            <p style="margin:0;color:#FDF6EC;font-size:14px;line-height:1.5;">
                Une <span style="color:#F2A65A;">carte à gratter</span> vous attend dans Cashback : grattez-la pour découvrir vos Tchin
            </p>
            <p style="margin:4px 0 0;color:#6E5846;font-size:12px;">1 % de chaque dépôt vous revient · 1 000 Tchin = 10 FCFA</p>
        </div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;font-size:14px;color:#3A1C0A;">
        @foreach ([
            ['Moyen',     $moyen],
            ['Payé',      $crypto ? null : $fmt($paye).' FCFA'],
            ['Frais',     $frais > 0 ? ($crypto ? '≈ ' : '').$fmt($frais).' FCFA' : 'Aucun'],
            ['Référence', $tx->provider_token],
            ['Date',      $tx->created_at?->fuseau(\App\Support\Fuseau::de($tx->user))->format('d/m/Y à H:i')],
        ] as [$libelle, $valeur])
            @if ($valeur)
                <tr>
                    <td style="color:#6E5846;padding:7px 0;">{{ $libelle }}</td>
                    <td align="right" style="padding:7px 0;word-break:break-all;">{{ $valeur }}</td>
                </tr>
            @endif
        @endforeach
    </table>

    @include('emails._bouton', ['url' => route('dashboard'), 'texte' => 'Voir mon solde'])
@endsection

@section('pied')
    Vous recevez cet e-mail parce qu’un dépôt a été fait sur votre compte Tchin.
@endsection
