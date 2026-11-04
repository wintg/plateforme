@extends('emails._layout')

@php
    // Shopify (4 nov. 2026) : le lien « Payer avec Tchin » renvoyé au client d'une commande pas encore payée.
    $b = $commande->boutique;
    $boutique = $b?->nom ?: ($b?->domaine ?? 'la boutique');
    $url = route('shopify.payer', ['shop' => $b?->domaine, 'commande' => $commande->commande_id]);
    $montant = number_format((int) $commande->montant, 0, ',', ' ').' F CFA';
    $quand = $limite ? $limite->copy()->timezone('Africa/Lome')->locale('fr')->isoFormat('dddd D MMMM [à] HH[h]mm') : null;
@endphp

@section('apercu', 'Votre commande '.$commande->nom.' chez '.$boutique.' attend son paiement : '.$montant.', par Mobile Money ou en crypto.')

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Votre commande attend son paiement</div>
    <p style="margin:16px 0 0">Bonjour,</p>
    <p style="margin:10px 0 0">Vous avez passé la commande <b style="font-weight:normal;color:#A84A08">{{ $commande->nom }}</b> chez <span style="color:#A84A08">{{ $boutique }}</span> et choisi de payer avec Tchin. Le paiement n’est pas encore arrivé&nbsp;:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:16px"><tr>
        <td bgcolor="#FCE6CF" style="background:#FCE6CF;border-radius:12px;padding:14px 24px;font-family:'Slabo 27px', Georgia, serif;font-size:34px;line-height:40px;color:#3A1C0A">{{ $montant }}</td>
    </tr></table>
    <p style="margin:16px 0 0">Payez par Mobile Money, en crypto ou avec votre compte Tchin, en quelques secondes. Vous validez vous-même, sur votre téléphone.</p>
    @include('emails._bouton', ['url' => $url, 'texte' => 'Payer '.$montant])
    @if ($quand)
        <p style="margin:18px 0 0;font-size:15px;line-height:22px;color:#161616">Sans paiement, la commande sera annulée {{ $quand }} (heure de Lomé).</p>
    @endif
    @if ($commande->mode !== 'live')
        <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#A84A08">Ceci est un essai : aucun argent réel ne sera prélevé.</p>
    @endif
    <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#6E5846">Déjà payé, ou vous ne voulez plus de cette commande&nbsp;? Ignorez ce message.</p>
@endsection

@section('raison', 'Vous recevez ce message car vous avez passé cette commande sur la boutique '.$boutique.' et choisi de payer avec Tchin.')
