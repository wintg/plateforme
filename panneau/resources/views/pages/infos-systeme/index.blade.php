@extends('layouts.app')
@use('App\Support\Format')

@section('titre', 'Infos système - Wintg')
@section('titre-court', 'Infos système')

@section('contenu')
@php
    $m = $etat['machine'] ?? [];
    $cpu = $etat['processeur'] ?? [];
    $mem = $etat['memoire'] ?? [];
    $utiliseMem = ($mem['total'] ?? 0) - ($mem['disponible'] ?? 0);
@endphp
<div class="flex flex-col gap-4">

@include('partials.module', ['cle' => 'infos_systeme', 'etat' => $etat, 'icone' => 'information-circle', 'titre' => 'Infos système',
    'phrase' => 'La machine et les versions des logiciels du serveur.'])

@if ($etat && empty($etat['erreur']))
    {{-- Quatre cartes de même hauteur --}}
    <div class="grid grid-cols-4 gap-4">
        <section class="carte flex flex-col gap-3">
            <h2 class="flex items-center gap-2 text-[0.84rem] font-medium text-gris"><x-heroicon-o-server class="size-4" /> Machine</h2>
            <p class="font-mono text-[1.35rem] leading-none font-semibold">{{ $m['nom'] ?? '?' }}</p>
            <dl class="mt-auto flex flex-col gap-1 text-[0.78rem]">
                <div class="flex justify-between gap-3"><dt class="text-gris">Système</dt><dd class="truncate">{{ $m['systeme'] ?? '?' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gris">Noyau</dt><dd class="truncate font-mono">{{ $m['noyau'] ?? '?' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gris">Allumé depuis</dt><dd>{{ Format::duree($m['demarre_depuis_s'] ?? null) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gris">Fuseau</dt><dd>{{ $m['fuseau'] ?? '?' }}</dd></div>
            </dl>
            @if (! empty($m['redemarrage_attendu']))
                <span class="pastille pastille-alerte self-start">Redémarrage attendu (mises à jour)</span>
            @endif
        </section>
        <section class="carte flex flex-col gap-3">
            <h2 class="flex items-center gap-2 text-[0.84rem] font-medium text-gris"><x-heroicon-o-cpu-chip class="size-4" /> Processeur</h2>
            <p class="text-[1.35rem] leading-none font-semibold">{{ $cpu['coeurs'] ?? '?' }} cœurs</p>
            <p class="truncate text-[0.78rem] text-gris">{{ $cpu['modele'] ?? '?' }}</p>
            <dl class="mt-auto flex flex-col gap-1 text-[0.78rem]">
                <div class="flex justify-between gap-3"><dt class="text-gris">Charge (1 / 5 / 15 min)</dt><dd class="font-mono">{{ implode(' · ', $cpu['charge'] ?? []) }}</dd></div>
            </dl>
        </section>
        <section class="carte flex flex-col gap-3">
            <h2 class="flex items-center gap-2 text-[0.84rem] font-medium text-gris"><x-heroicon-o-square-3-stack-3d class="size-4" /> Mémoire</h2>
            <p class="text-[1.35rem] leading-none font-semibold">{{ Format::octets($mem['total'] ?? null) }}</p>
            <div class="h-1.5 overflow-hidden rounded-full bg-carte-2"><div x-data="jauge" data-pourcent="{{ Format::pourcent($utiliseMem, $mem['total'] ?? 0) }}" class="h-full rounded-full bg-texte"></div></div>
            <dl class="mt-auto flex flex-col gap-1 text-[0.78rem]">
                <div class="flex justify-between gap-3"><dt class="text-gris">Utilisée</dt><dd>{{ Format::octets($utiliseMem) }} ({{ Format::pourcent($utiliseMem, $mem['total'] ?? 0) }} %)</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gris">Échange (swap)</dt><dd>{{ Format::octets(($mem['echange_total'] ?? 0) - ($mem['echange_libre'] ?? 0)) }} / {{ Format::octets($mem['echange_total'] ?? 0) }}</dd></div>
            </dl>
        </section>
        <section class="carte flex flex-col gap-3">
            <h2 class="flex items-center gap-2 text-[0.84rem] font-medium text-gris"><x-heroicon-o-circle-stack class="size-4" /> Disques</h2>
            @foreach ($etat['disques'] ?? [] as $d)
                <div class="flex flex-col gap-1.5">
                    <div class="flex justify-between gap-3 text-[0.78rem]"><span class="font-mono">{{ $d['point'] }}</span><span class="text-gris">{{ Format::octets($d['utilise']) }} / {{ Format::octets($d['total']) }}</span></div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-carte-2"><div x-data="jauge" data-pourcent="{{ Format::pourcent($d['utilise'], $d['total']) }}" class="h-full rounded-full bg-texte"></div></div>
                </div>
            @endforeach
        </section>
    </div>

    <section class="carte flex flex-col p-0">
        <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-cube class="size-[1.1rem]" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Logiciels</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">Les versions installées sur ce serveur.</p>
            </div>
        </div>
        <div class="grid grid-cols-3">
            @foreach ($etat['logiciels'] ?? [] as $l)
                <div class="flex items-center justify-between gap-3 border-b border-bord px-5 py-3 text-[0.82rem]">
                    <span>{{ $l['nom'] }}</span>
                    @if ($l['version'])
                        <span class="font-mono text-gris">{{ $l['version'] }}</span>
                    @else
                        <span class="text-gris-2">pas installé</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif

</div>
@endsection
