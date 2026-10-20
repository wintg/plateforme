@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $country = collect(config('operators.countries'))->firstWhere('code', $tx->country)['name'] ?? $tx->country;
    $nom = trim((string) ($tx->user?->name ?? ''));
    $prenom = $nom !== '' ? explode(' ', $nom)[0] : null;
@endphp
@extends('emails._layout')

@section('apercu', 'Vous avez reçu '.$fmt($tx->net).' F CFA'.($tx->customer_name ? ' de '.$tx->customer_name : '').'.')

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Paiement reçu.</div>
    <p style="margin:16px 0 0">Bonjour{{ $prenom ? ' '.$prenom : '' }},</p>
    <p style="margin:10px 0 0">
        Vous avez reçu <span style="color:#A84A08">{{ $fmt($tx->net) }}&nbsp;F&nbsp;CFA</span>{{ $tx->customer_name ? ' de '.$tx->customer_name : '' }},
        par {{ $tx->method_name ?: 'Tchin' }}, le {{ $tx->created_at->format('d/m/Y') }} à {{ $tx->created_at->format('H') }}&nbsp;h&nbsp;{{ $tx->created_at->format('i') }}.
        Ils sont sur votre solde {{ $country }}.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px;font-size:15px;line-height:22px">
        @foreach ([
            ['Montant payé', $fmt($tx->amount).' F CFA'],
            ['Frais Tchin', '- '.$fmt($tx->fee).' F CFA'],
            ['Net reçu', $fmt($tx->net).' F CFA'],
            ['Moyen', ($tx->method_name ?: '-').' · '.$country],
        ] as [$libelle, $valeur])
            <tr>
                <td style="padding:7px 0;border-top:1px solid #EADFD0;color:#6E5846">{{ $libelle }}</td>
                <td align="right" style="padding:7px 0;border-top:1px solid #EADFD0;color:#3A1C0A">{{ $valeur }}</td>
            </tr>
        @endforeach
    </table>

    @include('emails._bouton', ['url' => route('dashboard'), 'texte' => 'Voir le paiement'])

    @if ($tx->provider_token)
        <p style="margin:24px 0 0;font-size:14px;line-height:21px;color:#6E5846">Référence&nbsp;: {{ $tx->provider_token }}</p>
    @endif
@endsection
