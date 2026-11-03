@extends('emails._layout')

@php
    // Le lien de paiement envoyé par Letou au nom du marchand (3 nov. 2026), même dessin que le lien de retrait.
    $de = $lien->user?->business_name ?: 'Un marchand Tchin';
    $url = rtrim((string) config('tchin.url', 'https://tchin.tech'), '/').'/pay/'.$lien->token;
    $montant = $lien->is_fixed && $lien->amount ? number_format((int) $lien->amount, 0, ',', ' ').' F CFA' : null;
@endphp

@section('apercu', $de.' vous envoie une demande de paiement'.($montant ? ' de '.$montant : '').' : payez par Mobile Money ou en crypto.')

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Une demande de paiement</div>
    <p style="margin:16px 0 0">Bonjour{{ $client !== '' ? ' '.$client : '' }},</p>
    <p style="margin:10px 0 0"><span style="color:#A84A08">{{ $de }}</span> vous envoie une demande de paiement, par Tchin&nbsp;:</p>
    @if ($montant)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:16px"><tr>
            <td bgcolor="#FCE6CF" style="background:#FCE6CF;border-radius:12px;padding:14px 24px;font-family:'Slabo 27px', Georgia, serif;font-size:34px;line-height:40px;color:#3A1C0A">{{ $montant }}</td>
        </tr></table>
    @endif
    <p style="margin:16px 0 0;font-size:17px;color:#161616">{{ $lien->title }}</p>
    @if ($lien->description && $lien->description !== $lien->title)
        <p style="margin:4px 0 0;font-size:14px;line-height:21px;color:#6E5846">{{ $lien->description }}</p>
    @endif
    @if ($mot !== '')
        <p style="margin:16px 0 0;font-style:italic;color:#6E5846">« {{ $mot }} »</p>
    @endif
    <p style="margin:16px 0 0">Ouvrez le lien et payez par Mobile Money, en crypto ou avec votre compte Tchin, en quelques secondes. Vous validez vous-même, sur votre téléphone.</p>
    @include('emails._bouton', ['url' => $url, 'texte' => $montant ? 'Payer '.$montant : 'Payer'])
    @if ($lien->env !== 'live')
        <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#A84A08">Ceci est un essai : aucun argent réel ne sera prélevé.</p>
    @endif
    <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#6E5846">Vous ne connaissez pas {{ $de }}&nbsp;? Ignorez ce message, rien ne sera prélevé.</p>
@endsection

@section('raison', 'Vous recevez ce message car '.$de.' a indiqué votre adresse pour vous envoyer une demande de paiement par Tchin.')
