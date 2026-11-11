@extends('layouts.app')
@use('App\Support\Dns')
@use('Illuminate\Support\Carbon')

@section('titre', 'Administration DNS - Wintg')
@section('titre-court', 'Administration DNS')

@section('contenu')
<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-heroicon-o-globe-europe-africa class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Administration DNS</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                Zones chez Hostinger · {{ $domaines === null ? 'liste illisible' : count($domaines).' domaine(s)' }}
            </p>
        </div>
    </div>
    <span class="flex shrink-0 items-center gap-1.5 text-[0.72rem] text-gris">
        <x-heroicon-o-shield-check class="size-4" /> Hostinger vérifie chaque changement et garde une sauvegarde de la zone
    </span>
</div>

@if ($domaines === null)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" />
        Hostinger ne répond pas, ou le jeton Hostinger manque (volet Claude › Connecteurs).
    </div>
@else
    <section class="carte flex flex-col p-0" x-data="actions">
        <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                <x-heroicon-o-list-bullet class="size-[1.1rem]" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Domaines</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">Tous les domaines du compte Hostinger. Cliquez sur un domaine pour voir et modifier sa zone.</p>
            </div>
        </div>
        <div class="liste-dns tete">
            <span>Domaine</span><span>État</span><span>Serveurs DNS</span><span>Site hébergé</span><span>Expire</span><span></span>
        </div>
        @foreach ($domaines as $d)
            @php
                $hostinger = Dns::zoneActive($d['serveurs']);
                $fin = $d['expire'] ? Carbon::parse($d['expire']) : null;
                $jours = $fin ? (int) floor(now()->diffInDays($fin, false)) : null;
            @endphp
            @php
                $ici = in_array($ip, $d['adresses'], true);
                $sansSite = ! in_array($d['domaine'], $sitesIci, true);
            @endphp
            <div class="liste-dns ligne relative">
                {{-- Toute la ligne mène au domaine ; le bouton « Mettre ici » passe au-dessus --}}
                <a href="{{ route('dns.domaine', $d['domaine']) }}" class="absolute inset-0" aria-label="{{ Dns::lisible($d['domaine']) }}"></a>
                <span class="flex min-w-0 items-center gap-2">
                    <span class="truncate font-mono text-[0.88rem] font-medium">{{ Dns::lisible($d['domaine']) }}</span>
                    @if ($d['gratuit'])
                        <span class="badge-httpd">offert</span>
                    @endif
                </span>
                <span>
                    <span class="inline-flex items-center gap-1.5 text-[0.8rem] {{ $d['statut'] === 'active' ? 'text-texte' : 'text-[#e9a58c]' }}">
                        <span class="size-[0.45rem] rounded-full {{ $d['statut'] === 'active' ? 'bg-vert' : 'bg-[#e9a58c]' }}"></span>
                        {{ $d['statut'] === 'active' ? 'Actif' : 'En attente' }}
                    </span>
                </span>
                <span class="min-w-0 truncate text-[0.8rem] {{ $hostinger ? 'text-gris' : 'text-[#e9a58c]' }}">
                    {{ $hostinger ? (str_ends_with($d['serveurs'][0], '.dns-parking.com') ? 'Hostinger' : 'Nos serveurs') : ($d['serveurs'] ? 'Ailleurs : '.implode(', ', $d['serveurs']) : 'Aucun') }}
                </span>
                <span class="flex min-w-0 items-center gap-1.5 text-[0.8rem]">
                    @if ($ici)
                        <span class="size-[0.45rem] shrink-0 rounded-full bg-vert"></span><span class="truncate">Ce serveur</span>
                    @elseif ($d['adresses'])
                        <span class="size-[0.45rem] shrink-0 rounded-full bg-gris-2"></span><span class="truncate font-mono text-gris">{{ implode(', ', $d['adresses']) }}</span>
                    @else
                        <span class="text-gris-2">-</span>
                    @endif
                </span>
                <span class="flex items-center gap-2 text-[0.8rem]">
                    @if ($fin)
                        <span class="{{ $jours < 30 ? 'text-[#e9a58c]' : 'text-gris' }}">{{ $fin->locale('fr')->isoFormat('D MMM YYYY') }}</span>
                    @else
                        <span class="text-gris-2">-</span>
                    @endif
                </span>
                <span class="flex items-center justify-end gap-2 text-gris-2">
                    @if (! $ici && $hostinger && $d['statut'] === 'active')
                        <button type="button" class="bouton bouton-petit relative z-10" x-on:click="confirmer"
                                data-action="{{ route('dns.ceServeur', $d['domaine']) }}" data-methode="POST"
                                data-titre="Mettre {{ Dns::lisible($d['domaine']) }} sur ce serveur ?"
                                data-texte="{{ $sansSite ? 'Attention : aucun site n’existe encore pour ce domaine sur ce serveur, les visiteurs verront une erreur tant qu’il n’est pas créé. ' : '' }}Le site ({{ $d['domaine'] }}, www, et * s’il existe) pointera vers {{ $ip }} et son IPv6, TTL 5 min. Les e-mails ne changent pas, et Hostinger garde une sauvegarde de la zone."
                                data-bouton="Mettre sur ce serveur" @if ($sansSite) data-danger="1" @endif>
                            Mettre ici
                        </button>
                    @endif
                    <x-heroicon-o-chevron-right class="size-4" />
                </span>
            </div>
        @endforeach
    </section>
@endif
@endsection
