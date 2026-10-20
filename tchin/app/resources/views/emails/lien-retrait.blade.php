@extends('emails._layout')

@php
    $de = $lien->user?->business_name ?: 'Un marchand Tchin';
    $ou = $lien->moyen === 'momo' ? 'sur votre Mobile Money (Togo, Bénin ou Burkina)' : 'sur votre portefeuille '.$lien->devise;
@endphp

@section('apercu', $de.' vous envoie '.$lien->montantTexte().' : retirez-les '.$ou.'.')

@section('contenu')
    <div class="wg-h1" style="font-size:30px;line-height:34px;letter-spacing:-.3px;color:#3A1C0A">Vous avez de l’argent à retirer</div>
    <p style="margin:16px 0 0">Bonjour,</p>
    <p style="margin:10px 0 0"><span style="color:#A84A08">{{ $de }}</span> vous envoie, par Tchin&nbsp;:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:16px"><tr>
        <td bgcolor="#FCE6CF" style="background:#FCE6CF;border-radius:12px;padding:14px 24px;font-family:'Slabo 27px', Georgia, serif;font-size:34px;line-height:40px;color:#3A1C0A">{{ $lien->montantTexte() }}</td>
    </tr></table>
    @if ($lien->titre)
        <p style="margin:16px 0 0;font-size:17px;color:#161616">{{ $lien->titre }}</p>
        @if ($lien->description)<p style="margin:4px 0 0;font-size:14px;line-height:21px;color:#6E5846">{{ $lien->description }}</p>@endif
    @endif
    @if ($lien->message)
        <p style="margin:16px 0 0;font-style:italic;color:#6E5846">« {{ $lien->message }} »</p>
    @endif
    <p style="margin:16px 0 0">Ouvrez le lien et indiquez où recevoir l’argent {{ $ou }}. Les frais du retrait sont déduits de ce montant.</p>
    @include('emails._bouton', ['url' => $lien->url(), 'texte' => 'Retirer mon argent'])
    @if ($lien->test())
        <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#A84A08">Ceci est un essai : aucun argent réel ne sera envoyé.</p>
    @endif
    <p style="margin:18px 0 0;font-size:14px;line-height:21px;color:#6E5846">Le lien ne sert qu’une fois. Vous ne connaissez pas {{ $de }}&nbsp;? Ignorez ce message.</p>
@endsection

@section('raison', 'Vous recevez ce message car '.$de.' a indiqué votre adresse pour vous envoyer de l’argent par Tchin.')
