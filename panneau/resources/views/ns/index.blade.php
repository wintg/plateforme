@extends('layouts.app')
@use('Illuminate\Support\Carbon')

@section('titre', 'Serveurs de noms - Wintg')
@section('titre-court', 'Serveurs de noms')

@section('contenu')
@php
    $nos = collect($serveurs ?? [])->where('notre', true)->values();
    $autres = collect($serveurs ?? [])->where('notre', false)->values();
    $zonesIci = count($pdns['zones'] ?? []);
    $total = $copie['total'] ?? null;
    $quand = ! empty($copie['le']) ? Carbon::createFromTimestamp($copie['le'])->locale('fr')->diffForHumans() : null;
    $badges = ['Wintg' => 'border-bord bg-carte text-texte', 'Hostinger' => 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]', 'Cloudflare' => 'border-bord text-texte', 'Autre' => 'border-[#d97757]/40 text-[#e9a58c]', '?' => 'border-bord text-gris-2'];
@endphp

<div class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-heroicon-o-server class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Serveurs de noms</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                {{ $serveurs === null ? 'liste illisible' : $nos->count().' à nous · '.$autres->count().' utilisés par les domaines' }}
            </p>
        </div>
    </div>
    <span class="flex shrink-0 items-center gap-1.5 text-[0.72rem] text-gris">
        <x-heroicon-o-signal class="size-4" /> Chaque serveur est interrogé en direct (toutes les 5 min)
    </span>
</div>

@if ($serveurs === null)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" />
        Hostinger ne répond pas, ou le jeton Hostinger manque (volet Claude › Connecteurs).
    </div>
@else
    @foreach ([['Nos serveurs de noms', 'Sur ce serveur, avec une copie de chaque zone. Pas encore utilisés : on les choisit dans la page d’un domaine.', $nos, true],
               ['Utilisés par nos domaines', 'Ceux déclarés aujourd’hui pour chaque domaine. Chez Hostinger, chaque domaine n’est connu que de sa paire.', $autres, false]] as [$titre, $phrase, $lignes, $notres])
        <section class="carte flex flex-col p-0">
            <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    @if ($notres) <x-heroicon-o-server-stack class="size-[1.1rem]" /> @else <x-heroicon-o-building-office class="size-[1.1rem]" /> @endif
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">{{ $titre }}</h2>
                    <p class="mt-0.5 truncate text-[0.78rem] text-gris">{{ $phrase }}</p>
                </div>
                @if ($notres)
                    <div class="flex shrink-0 items-center gap-2">
                        @if (! $installe)
                            <span class="badge-httpd text-[#e9a58c]">Pas installés</span>
                        @elseif ($pdns === null)
                            <span class="badge-httpd text-red-200">PowerDNS ne répond pas</span>
                        @else
                            <span class="badge-httpd">{{ $zonesIci }}{{ $total ? '/'.$total : '' }} zones copiées{{ $quand ? ' · '.$quand : '' }}</span>
                            <form method="post" action="{{ route('ns.copier') }}" x-data="envoi" x-on:submit="envoyer">
                                @csrf
                                <button type="submit" x-bind:disabled="envoi" class="bouton bouton-petit">
                                    <span x-show="pasEnvoi" class="flex items-center gap-1.5"><x-heroicon-o-arrow-path class="size-3.5" /> Copier maintenant</span>
                                    <span x-show="envoi" x-cloak class="flex items-center gap-1.5"><x-heroicon-o-arrow-path class="size-3.5 animate-tourne" /> Copie…</span>
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
            <div class="liste-ns tete"><span>Serveur de noms</span><span>Adresses IP</span><span>État</span><span>Domaines</span><span>Géré par</span></div>
            @forelse ($lignes as $s)
                <div class="liste-ns ligne">
                    <span class="truncate font-mono text-[0.86rem] font-medium">{{ $s['nom'] }}</span>
                    <span class="flex min-w-0 flex-col gap-0.5 font-mono text-[0.76rem] text-gris">
                        @forelse (array_merge($s['ip4'], $s['ip6']) as $ip)
                            <span class="truncate">{{ $ip }}</span>
                        @empty
                            <span class="text-gris-2">-</span>
                        @endforelse
                        @unless ($s['publie'])
                            <span class="truncate font-sans text-[0.7rem] text-[#e9a58c]">nom pas encore publié</span>
                        @endunless
                    </span>
                    <span class="flex items-center gap-1.5 text-[0.78rem]">
                        @if ($s['etat'] === true)
                            <span class="size-[0.45rem] shrink-0 rounded-full bg-vert"></span> Répond
                        @elseif ($s['etat'] === false)
                            <span class="size-[0.45rem] shrink-0 rounded-full bg-[#e9a58c]"></span>
                            <span class="truncate text-[#e9a58c]">{{ $s['notre'] ? 'Zones pas copiées' : 'Zone inconnue' }}</span>
                        @else
                            <span class="size-[0.45rem] shrink-0 rounded-full bg-rouge"></span> <span class="text-red-200">Injoignable</span>
                        @endif
                    </span>
                    <span class="truncate text-[0.8rem] {{ $s['domaines'] ? 'text-texte' : 'text-gris-2' }}" @if ($s['domaines']) title="{{ implode(', ', $s['domaines']) }}" @endif>
                        {{ $s['domaines'] ? count($s['domaines']).' domaine'.(count($s['domaines']) > 1 ? 's' : '') : 'Aucun' }}
                    </span>
                    <span><span class="inline-flex rounded-full border px-2.5 py-1 text-[0.72rem] {{ $badges[$s['fournisseur']] ?? $badges['?'] }}">{{ $s['fournisseur'] === '?' ? '-' : $s['fournisseur'] }}</span></span>
                </div>
            @empty
                <p class="px-5 py-4 text-[0.82rem] text-gris-2">Aucun.</p>
            @endforelse
        </section>
    @endforeach
@endif

</div>
@endsection
