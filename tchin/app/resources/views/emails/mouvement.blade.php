@php
    use App\Http\Controllers\Admin\TransactionController as TC;

    $fmt   = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $pays  = collect(config('operators.countries'))->pluck('name', 'code');
    $moyen = $tx->method_name ?: (TC::TYPE_LABELS[$tx->type ?? 'payment'] ?? '-');
@endphp
@extends('emails._layout')

@section('align', 'text-align:left;')

@section('contenu')
    {{-- La somme d'abord : c'est la seule chose qu'on regarde vraiment. --}}
    <p class="wg-h1" style="margin:0 0 14px;color:#3A1C0A;font-size:30px;line-height:34px;letter-spacing:-.3px;">{{ $titre }}</p>
    <p style="margin:0 0 20px;color:#6E5846;font-size:14px;line-height:1.6;">{{ $phrase }}</p>

    <div style="background:#FDE8D4;border-radius:18px;padding:20px 22px;text-align:center;">
        <p style="margin:0 0 4px;color:#6E5846;font-size:12px;">
            {{ $reussi ? 'Montant' : 'Montant concerné' }}
        </p>
        <p style="margin:0;color:{{ $reussi ? '#3A1C0A' : '#6E5846' }};font-size:30px;line-height:1.1;">
            {{ $fmt($tx->amount) }} <span style="font-size:14px;color:#A84A08;">FCFA</span>
        </p>
        @if ($reussi && $tx->fee)
            <p style="margin:8px 0 0;color:#6E5846;font-size:12px;">
                Frais {{ $fmt($tx->fee) }} FCFA · Net {{ $fmt($tx->net) }} FCFA
            </p>
        @endif
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;font-size:14px;color:#3A1C0A;">
        @foreach ([
            ['Opération', TC::TYPE_LABELS[$tx->type ?? 'payment'] ?? 'Mouvement'],
            ['Moyen',     $moyen],
            ['Pays',      $tx->country ? ($pays[$tx->country] ?? $tx->country) : null],
            ['Client',    $tx->customer_name ?: $tx->customer_phone],
            ['Référence', $tx->provider_token],
            ['Date',      $tx->created_at?->format('d/m/Y à H:i')],
        ] as [$libelle, $valeur])
            @if ($valeur)
                <tr>
                    <td style="color:#6E5846;padding:7px 0;">{{ $libelle }}</td>
                    <td align="right" style="padding:7px 0;">{{ $valeur }}</td>
                </tr>
            @endif
        @endforeach
    </table>

    @if (! $reussi)
        <div style="margin-top:18px;background:#FEF6E7;border:1px solid #F6DDB0;border-radius:16px;padding:16px 18px;">
            <p style="margin:0;color:#7a5518;font-size:13px;line-height:1.6;">
                Un échec vient presque toujours du réseau du client : solde insuffisant, demande
                non validée à temps, ou opérateur momentanément indisponible. Il peut réessayer.
            </p>
        </div>
    @endif

    @include('emails._bouton', ['url' => route('transactions'), 'texte' => 'Voir mes transactions'])
@endsection

@section('pied')
    Vous recevez cet avis parce qu’un mouvement a eu lieu sur votre compte Tchin.
@endsection
