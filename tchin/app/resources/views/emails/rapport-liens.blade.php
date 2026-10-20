@extends('emails._layout')

@section('apercu', 'Le bilan de vos liens de paiement et les conseils de Letou.')

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Vos liens aujourd’hui</div>
    <p style="margin:16px 0 0">Bonsoir {{ $u->business_name ?: '' }},</p>
    <p style="margin:10px 0 0">{{ $d['total']['reussis'] }} paiement{{ $d['total']['reussis'] > 1 ? 's' : '' }} réussi{{ $d['total']['reussis'] > 1 ? 's' : '' }} sur {{ $d['total']['essais'] }} tenté{{ $d['total']['essais'] > 1 ? 's' : '' }}, pour <span style="color:#A84A08">{{ number_format($d['total']['encaisse'], 0, ',', ' ') }} F</span> encaissés ({{ number_format($d['total']['net'], 0, ',', ' ') }} F sur votre solde).</p>
    @if ($conseils)
        <p style="margin:18px 0 0;color:#3A1C0A">Les conseils de Letou&nbsp;:</p>
        <p style="margin:6px 0 0;white-space:pre-line;color:#6E5846">{{ $conseils }}</p>
    @endif
    <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#6E5846">Le détail est dans le PDF joint, et toutes les transactions du jour dans le fichier CSV.</p>
    @include('emails._bouton', ['url' => route('links'), 'texte' => 'Voir mes liens'])
@endsection

@section('raison', 'Vous recevez ce rapport car vos liens de paiement ont eu de l’activité aujourd’hui.')
